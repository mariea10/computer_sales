<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function users_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function users_valid_id($value): ?int
{
    if ((!is_int($value) && !is_string($value)) || preg_match('/\A[1-9][0-9]{0,9}\z/', (string) $value) !== 1) {
        return null;
    }

    $id = filter_var((string) $value, FILTER_VALIDATE_INT);
    return $id !== false && $id <= 4294967295 ? $id : null;
}

function users_valid_name($value): ?string
{
    if (!is_string($value) || ($value = trim($value)) === '' || strlen($value) > 480) {
        return null;
    }

    return preg_match('/\A[^\p{C}]{1,120}\z/u', $value) === 1 ? $value : null;
}

function users_valid_email($value): ?string
{
    if (!is_string($value) || strlen($value) > 254 || filter_var(trim($value), FILTER_VALIDATE_EMAIL) === false) {
        return null;
    }

    return strtolower(trim($value));
}

function users_valid_username($value): ?string
{
    if (!is_string($value)) {
        return null;
    }

    $value = trim($value);
    return preg_match('/\A[A-Za-z0-9_.-]{3,60}\z/', $value) === 1 ? $value : null;
}

if (!app_is_authenticated()) {
    users_respond(401, ['error' => 'Please sign in to manage users.']);
}
if (!app_user_has_role(['admin'])) {
    users_respond(403, ['error' => 'Only administrators can manage users.']);
}

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    users_respond(405, ['error' => 'Method not allowed.']);
}
if ($method === 'POST' && !app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    users_respond(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('User-management database connection failed.');
    users_respond(503, ['error' => 'User data is temporarily unavailable.']);
}

if ($method === 'GET') {
    $search = $_GET['search'] ?? '';
    if (!is_string($search) || strlen($search) > 400) {
        users_respond(422, ['error' => 'Search must be 100 characters or fewer.']);
    }

    try {
        $statement = $pdo->prepare(
            'SELECT user_id, full_name, username, email, role, is_active, created_at
             FROM users
             WHERE full_name LIKE :name_search
                OR username LIKE :username_search
                OR email LIKE :email_search
             ORDER BY created_at DESC, user_id DESC'
        );
        $searchTerm = '%' . trim($search) . '%';
        $statement->execute([
            'name_search' => $searchTerm,
            'username_search' => $searchTerm,
            'email_search' => $searchTerm,
        ]);
        $users = $statement->fetchAll();
    } catch (PDOException $exception) {
        error_log('User-management list query failed.');
        users_respond(500, ['error' => 'Could not load user accounts.']);
    }

    foreach ($users as &$user) {
        $user['user_id'] = (int) $user['user_id'];
        $user['is_active'] = (int) $user['is_active'];
    }
    unset($user);

    users_respond(200, ['users' => $users, 'count' => count($users)]);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    users_respond(400, ['error' => 'Invalid request body.']);
}

$action = $payload['action'] ?? '';
if (!is_string($action) || !in_array($action, ['create', 'update', 'set_active'], true)) {
    users_respond(400, ['error' => 'Invalid user-management action.']);
}

$currentUserId = (int) $_SESSION['user']['user_id'];
$id = users_valid_id($payload['id'] ?? null);
if ($action !== 'create' && $id === null) {
    users_respond(422, ['error' => 'A valid user ID is required.']);
}

if ($action === 'set_active') {
    $active = $payload['is_active'] ?? null;
    if ((!is_int($active) && !is_string($active)) || !in_array((string) $active, ['0', '1'], true)) {
        users_respond(422, ['error' => 'Choose a valid account status.']);
    }
    if ($id === $currentUserId) {
        users_respond(422, ['error' => 'You cannot deactivate your own account.']);
    }

    try {
        $pdo->beginTransaction();
        $targetStatement = $pdo->prepare(
            'SELECT role, is_active FROM users WHERE user_id = :user_id FOR UPDATE'
        );
        $targetStatement->execute(['user_id' => $id]);
        $target = $targetStatement->fetch();
        if (!$target) {
            $pdo->rollBack();
            users_respond(404, ['error' => 'The user account was not found.']);
        }

        if ((int) $active === 0 && $target['role'] === 'admin' && (int) $target['is_active'] === 1) {
            $admins = $pdo->query(
                "SELECT user_id FROM users WHERE role = 'admin' AND is_active = 1 FOR UPDATE"
            )->fetchAll();
            if (count($admins) <= 1) {
                $pdo->rollBack();
                users_respond(409, ['error' => 'The last active administrator cannot be deactivated.']);
            }
        }

        $updateStatement = $pdo->prepare(
            'UPDATE users SET is_active = :is_active, auth_version = auth_version + 1 WHERE user_id = :user_id'
        );
        $updateStatement->execute(['is_active' => (int) $active, 'user_id' => $id]);
        if ((int) $active === 0) {
            $deleteTokens = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
            $deleteTokens->execute(['user_id' => $id]);
            $deleteResetTokens = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id');
            $deleteResetTokens->execute(['user_id' => $id]);
        }
        $pdo->commit();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('User account status update failed.');
        users_respond(500, ['error' => 'Could not update the account status.']);
    }

    users_respond(200, ['message' => (int) $active === 1 ? 'Account activated.' : 'Account deactivated.']);
}

$fullName = users_valid_name($payload['full_name'] ?? null);
$username = users_valid_username($payload['username'] ?? null);
$email = users_valid_email($payload['email'] ?? null);
$role = $payload['role'] ?? null;
$active = $payload['is_active'] ?? null;
$password = $payload['password'] ?? '';

if (
    $fullName === null ||
    $username === null ||
    $email === null ||
    !is_string($role) ||
    !in_array($role, ['admin', 'manager', 'staff'], true) ||
    (!is_int($active) && !is_string($active)) ||
    !in_array((string) $active, ['0', '1'], true) ||
    !is_string($password) ||
    ($action === 'create' && (strlen($password) < 12 || strlen($password) > 4096)) ||
    ($action === 'update' && $password !== '' && (strlen($password) < 12 || strlen($password) > 4096))
) {
    users_respond(422, ['error' => 'Enter valid name, username, email, role, status, and a password of at least 12 characters for new accounts.']);
}

if ($action === 'update' && $id === $currentUserId) {
    users_respond(422, ['error' => 'Edit your own profile from Settings.']);
}

try {
    $pdo->beginTransaction();
    if ($action === 'create') {
        $statement = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, password_hash, role, is_active)
             VALUES (:full_name, :username, :email, :password_hash, :role, :is_active)'
        );
        $statement->execute([
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'is_active' => (int) $active,
        ]);
    } else {
        $targetStatement = $pdo->prepare(
            'SELECT role, is_active FROM users WHERE user_id = :user_id FOR UPDATE'
        );
        $targetStatement->execute(['user_id' => $id]);
        $target = $targetStatement->fetch();
        if (!$target) {
            $pdo->rollBack();
            users_respond(404, ['error' => 'The user account was not found.']);
        }

        if (
            $target['role'] === 'admin' &&
            (int) $target['is_active'] === 1 &&
            ($role !== 'admin' || (int) $active !== 1)
        ) {
            $admins = $pdo->query(
                "SELECT user_id FROM users WHERE role = 'admin' AND is_active = 1 FOR UPDATE"
            )->fetchAll();
            if (count($admins) <= 1) {
                $pdo->rollBack();
                users_respond(409, ['error' => 'The last active administrator cannot be demoted or deactivated.']);
            }
        }

        $sql = 'UPDATE users
                SET full_name = :full_name, username = :username, email = :email,
                    role = :role, is_active = :is_active, auth_version = auth_version + 1';
        $parameters = [
            'full_name' => $fullName,
            'username' => $username,
            'email' => $email,
            'role' => $role,
            'is_active' => (int) $active,
            'user_id' => $id,
        ];
        if ($password !== '') {
            $sql .= ', password_hash = :password_hash';
            $parameters['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE user_id = :user_id';
        $statement = $pdo->prepare($sql);
        $statement->execute($parameters);

        if ($password !== '' || (int) $active === 0 || $role !== $target['role'] || (int) $active !== (int) $target['is_active']) {
            $deleteTokens = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
            $deleteTokens->execute(['user_id' => $id]);
        }
        if ((int) $active === 0) {
            $deleteResetTokens = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id');
            $deleteResetTokens->execute(['user_id' => $id]);
        }
    }
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
        users_respond(409, ['error' => 'That username or email is already in use.']);
    }
    error_log('User account save failed.');
    users_respond(500, ['error' => 'Could not save the user account.']);
}

users_respond(200, ['message' => $action === 'create' ? 'User account created.' : 'User account updated.']);
