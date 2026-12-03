<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/turnstile.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function send_auth_response(int $status, array $response): void
{
    http_response_code($status);
    echo json_encode($response, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    send_auth_response(405, ['error' => 'Method not allowed.']);
}

if (!app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    send_auth_response(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

$action = $_GET['action'] ?? '';
if (!is_string($action)) {
    send_auth_response(400, ['error' => 'Invalid authentication action.']);
}

if ($action === 'logout') {
    if (!app_is_authenticated()) {
        send_auth_response(401, ['error' => 'Please sign in before logging out.']);
    }

    $rememberToken = $_COOKIE[app_remember_cookie_name()] ?? '';
    if (is_string($rememberToken) && preg_match('/\A[a-f0-9]{64}\z/', $rememberToken) === 1) {
        try {
            $pdo = require __DIR__ . '/../config/database.php';
            $statement = $pdo->prepare('DELETE FROM remember_tokens WHERE token_hash = :token_hash');
            $statement->execute(['token_hash' => hash('sha256', $rememberToken)]);
        } catch (PDOException | RuntimeException $exception) {
            error_log('Remember token revocation failed during logout.');
        }
    }
    app_clear_remember_cookie();
    $_SESSION = [];
    $cookieParameters = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookieParameters['path'],
        'domain' => $cookieParameters['domain'],
        'secure' => $cookieParameters['secure'],
        'httponly' => $cookieParameters['httponly'],
        'samesite' => $cookieParameters['samesite'],
    ]);
    session_destroy();
    send_auth_response(200, ['message' => 'You have been logged out.']);
}

if (!in_array($action, ['login', 'register'], true)) {
    send_auth_response(404, ['error' => 'Unknown authentication action.']);
}

$payload = json_decode(file_get_contents('php://input'), true);

if (!is_array($payload)) {
    send_auth_response(400, ['error' => 'Invalid request body.']);
}

$captchaToken = $payload['captcha_token'] ?? null;
try {
    $turnstileConfigured = app_turnstile_is_configured();
    if (!$turnstileConfigured && $action === 'register') {
        send_auth_response(503, ['error' => 'CAPTCHA is not configured. Contact the system administrator.']);
    }
    if ($turnstileConfigured && !app_verify_turnstile($captchaToken)) {
        send_auth_response(422, ['error' => 'Complete the CAPTCHA check and try again.']);
    }
} catch (RuntimeException $exception) {
    error_log('CAPTCHA verification is unavailable. Check local application settings and network access.');
    send_auth_response(503, ['error' => 'CAPTCHA verification is temporarily unavailable.']);
}

if ($action === 'register') {
    $fullName = $payload['full_name'] ?? null;
    $username = $payload['username'] ?? null;
    $email = $payload['email'] ?? null;
    $password = $payload['password'] ?? null;
    $passwordConfirmation = $payload['password_confirmation'] ?? null;

    if (
        !is_string($fullName) ||
        ($fullName = trim($fullName)) === '' ||
        strlen($fullName) > 480 ||
        preg_match('/\A[^\p{C}]{1,120}\z/u', $fullName) !== 1 ||
        !is_string($username) ||
        preg_match('/\A[A-Za-z0-9_.-]{3,60}\z/', trim($username)) !== 1 ||
        !is_string($email) ||
        strlen($email) > 254 ||
        filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false ||
        !is_string($password) ||
        strlen($password) < 12 ||
        strlen($password) > 4096 ||
        !is_string($passwordConfirmation) ||
        !hash_equals($password, $passwordConfirmation)
    ) {
        send_auth_response(422, ['error' => 'Enter valid account details and matching passwords of at least 12 characters.']);
    }

    try {
        $pdo = require __DIR__ . '/../config/database.php';
        $statement = $pdo->prepare(
            'INSERT INTO users (full_name, username, email, password_hash, role, is_active)
             VALUES (:full_name, :username, :email, :password_hash, :role, 0)'
        );
        $statement->execute([
            'full_name' => $fullName,
            'username' => trim($username),
            'email' => strtolower(trim($email)),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'staff',
        ]);
    } catch (PDOException $exception) {
        if (isset($exception->errorInfo[1]) && (int) $exception->errorInfo[1] === 1062) {
            send_auth_response(409, ['error' => 'That username or email is already in use.']);
        }
        error_log('Account registration failed. Check the local database settings and auth schema.');
        send_auth_response(503, ['error' => 'Registration is temporarily unavailable.']);
    } catch (RuntimeException $exception) {
        error_log('Account registration database connection failed.');
        send_auth_response(503, ['error' => 'Registration is temporarily unavailable.']);
    }

    send_auth_response(201, ['message' => 'Account created. An administrator must activate it before you can sign in.']);
}

$username = $payload['username'] ?? null;
$password = $payload['password'] ?? null;
$rememberMe = $payload['remember_me'] ?? false;

if (
    !is_string($username) ||
    !is_string($password) ||
    preg_match('/\A[A-Za-z0-9_.-]{3,60}\z/', trim($username)) !== 1 ||
    $password === '' ||
    strlen($password) > 4096 ||
    !is_bool($rememberMe)
) {
    send_auth_response(422, ['error' => 'Enter a valid username and password.']);
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
    $statement = $pdo->prepare(
        'SELECT user_id, full_name, username, email, password_hash, role, is_active, auth_version
         FROM users
         WHERE username = :username
         LIMIT 1'
    );
    $statement->execute(['username' => trim($username)]);
    $user = $statement->fetch();
} catch (PDOException | RuntimeException $exception) {
    error_log('Authentication database error. Check the local database settings and PHP configuration.');
    send_auth_response(500, ['error' => 'Authentication is temporarily unavailable.']);
}

if (
    !$user ||
    !in_array($user['role'], ['admin', 'manager', 'staff'], true) ||
    !password_verify($password, $user['password_hash'])
) {
    send_auth_response(401, ['error' => 'Invalid username or password.']);
}

if ((int) $user['is_active'] !== 1) {
    $message = $user['role'] === 'staff'
        ? 'Your staff account is pending administrator approval.'
        : 'Your account is inactive. Contact an administrator.';
    send_auth_response(403, ['error' => $message]);
}

$oldRememberToken = $_COOKIE[app_remember_cookie_name()] ?? '';
if (is_string($oldRememberToken) && preg_match('/\A[a-f0-9]{64}\z/', $oldRememberToken) === 1) {
    try {
        $deleteOldToken = $pdo->prepare('DELETE FROM remember_tokens WHERE token_hash = :token_hash');
        $deleteOldToken->execute(['token_hash' => hash('sha256', $oldRememberToken)]);
    } catch (PDOException $exception) {
        error_log('Previous remember-me token could not be revoked during login.');
        send_auth_response(503, ['error' => 'Could not safely replace the persistent session. Please try again.']);
    }
}
app_clear_remember_cookie();

if ($rememberMe) {
    try {
        $token = bin2hex(random_bytes(32));
        $expiresAt = (new DateTimeImmutable('+30 days'))->format('Y-m-d H:i:s');
        $tokenStatement = $pdo->prepare(
            'INSERT INTO remember_tokens (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $tokenStatement->execute([
            'user_id' => (int) $user['user_id'],
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt,
        ]);
        $basePath = app_base_path();
        setcookie(app_remember_cookie_name(), $token, [
            'expires' => time() + 30 * 24 * 60 * 60,
            'path' => $basePath === '' ? '/' : $basePath . '/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } catch (PDOException $exception) {
        error_log('Remember-me token could not be stored.');
        send_auth_response(503, ['error' => 'Could not create a persistent session. Please try again or uncheck Remember Me.']);
    }
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'user_id' => (int) $user['user_id'],
    'full_name' => $user['full_name'],
    'username' => $user['username'],
    'email' => $user['email'],
    'role' => $user['role'],
    'auth_version' => (int) $user['auth_version'],
];
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

send_auth_response(200, ['message' => 'Login successful.']);
