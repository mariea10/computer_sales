<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function profile_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (!app_is_authenticated()) {
    profile_respond(401, ['error' => 'Please sign in to update your profile.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    profile_respond(405, ['error' => 'Method not allowed.']);
}
if (!app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    profile_respond(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    profile_respond(400, ['error' => 'Invalid request body.']);
}

$userId = (int) $_SESSION['user']['user_id'];
$action = $payload['action'] ?? '';
if (!is_string($action) || !in_array($action, ['update_profile', 'change_password'], true)) {
    profile_respond(400, ['error' => 'Invalid profile action.']);
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
    $currentStatement = $pdo->prepare(
        'SELECT password_hash FROM users WHERE user_id = :user_id AND is_active = 1'
    );
    $currentStatement->execute(['user_id' => $userId]);
    $currentHash = $currentStatement->fetchColumn();
} catch (PDOException | RuntimeException $exception) {
    error_log('Profile database connection failed.');
    profile_respond(503, ['error' => 'Profile settings are temporarily unavailable.']);
}

if (!is_string($currentHash)) {
    profile_respond(401, ['error' => 'Your account is no longer active. Sign in again.']);
}

$currentPassword = $payload['current_password'] ?? null;
if (!is_string($currentPassword) || !password_verify($currentPassword, $currentHash)) {
    profile_respond(403, ['error' => 'Enter your current password to confirm this change.']);
}

if ($action === 'update_profile') {
    $fullName = $payload['full_name'] ?? null;
    $email = $payload['email'] ?? null;
    if (
        !is_string($fullName) ||
        ($fullName = trim($fullName)) === '' ||
        strlen($fullName) > 480 ||
        preg_match('/\A[^\p{C}]{1,120}\z/u', $fullName) !== 1 ||
        !is_string($email) ||
        strlen($email) > 254 ||
        filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
    ) {
        profile_respond(422, ['error' => 'Enter a valid name and email address.']);
    }

    try {
        $statement = $pdo->prepare(
            'UPDATE users SET full_name = :full_name, email = :email WHERE user_id = :user_id'
        );
        $statement->execute([
            'full_name' => $fullName,
            'email' => strtolower(trim($email)),
            'user_id' => $userId,
        ]);
    } catch (PDOException $exception) {
        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
            profile_respond(409, ['error' => 'That email address is already associated with another account.']);
        }
        error_log('Profile update query failed.');
        profile_respond(500, ['error' => 'Could not update your profile.']);
    }

    $_SESSION['user']['full_name'] = $fullName;
    $_SESSION['user']['email'] = strtolower(trim($email));
    profile_respond(200, ['message' => 'Profile updated successfully.']);
}

$newPassword = $payload['new_password'] ?? null;
$confirmation = $payload['password_confirmation'] ?? null;
if (
    !is_string($newPassword) ||
    strlen($newPassword) < 12 ||
    strlen($newPassword) > 4096 ||
    !is_string($confirmation) ||
    !hash_equals($newPassword, $confirmation)
) {
    profile_respond(422, ['error' => 'Use matching new passwords of at least 12 characters.']);
}

try {
    $pdo->beginTransaction();
    $update = $pdo->prepare(
        'UPDATE users
         SET password_hash = :password_hash, auth_version = auth_version + 1
         WHERE user_id = :user_id AND is_active = 1'
    );
    $update->execute([
        'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
        'user_id' => $userId,
    ]);
    if ($update->rowCount() !== 1) {
        $pdo->rollBack();
        profile_respond(401, ['error' => 'Your account is no longer active. Sign in again.']);
    }
    $deleteTokens = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
    $deleteTokens->execute(['user_id' => $userId]);
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Password change query failed.');
    profile_respond(500, ['error' => 'Could not change your password.']);
}

app_clear_remember_cookie();
$_SESSION['user']['auth_version']++;
session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
profile_respond(200, ['message' => 'Password changed. Other remembered sessions have been revoked.']);
