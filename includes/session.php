<?php
declare(strict_types=1);

function app_base_path(): string
{
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $applicationRoot = realpath(dirname(__DIR__));

    if ($documentRoot === false || $applicationRoot === false) {
        return '';
    }

    $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $applicationRoot = str_replace('\\', '/', $applicationRoot);

    if (strncasecmp($applicationRoot, $documentRoot, strlen($documentRoot)) !== 0) {
        return '';
    }

    $relativePath = trim(substr($applicationRoot, strlen($documentRoot)), '/');

    return $relativePath === '' ? '' : '/' . $relativePath;
}

function app_is_authenticated(): bool
{
    $user = $_SESSION['user'] ?? null;
    if (
        !is_array($user) ||
        !isset($user['user_id'], $user['role'], $user['auth_version']) ||
        !is_int($user['user_id']) ||
        $user['user_id'] < 1 ||
        !is_string($user['role']) ||
        !in_array($user['role'], ['admin', 'manager', 'staff'], true) ||
        !is_int($user['auth_version'])
    ) {
        return false;
    }

    static $verification = [];
    if (array_key_exists($user['user_id'], $verification)) {
        return $verification[$user['user_id']];
    }

    try {
        $pdo = require __DIR__ . '/../config/database.php';
        $statement = $pdo->prepare(
            'SELECT role, is_active, auth_version FROM users WHERE user_id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $user['user_id']]);
        $current = $statement->fetch();
        $verification[$user['user_id']] = is_array($current)
            && (int) $current['is_active'] === 1
            && $current['role'] === $user['role']
            && (int) $current['auth_version'] === $user['auth_version'];

        return $verification[$user['user_id']];
    } catch (PDOException | RuntimeException $exception) {
        error_log('Authenticated session verification failed. Check local database settings.');
        $verification[$user['user_id']] = false;
        return false;
    }
}

function app_user_has_role(array $allowedRoles): bool
{
    return app_is_authenticated()
        && in_array($_SESSION['user']['role'], $allowedRoles, true);
}

function app_remember_cookie_name(): string
{
    return 'computer_sales_remember';
}

function app_clear_remember_cookie(): void
{
    $basePath = app_base_path();
    setcookie(app_remember_cookie_name(), '', [
        'expires' => time() - 3600,
        'path' => $basePath === '' ? '/' : $basePath . '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[app_remember_cookie_name()]);
}

function app_restore_remembered_session(): void
{
    if (app_is_authenticated()) {
        return;
    }

    $token = $_COOKIE[app_remember_cookie_name()] ?? '';
    if (!is_string($token) || preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1) {
        if ($token !== '') {
            app_clear_remember_cookie();
        }
        return;
    }

    try {
        $pdo = require __DIR__ . '/../config/database.php';
        $statement = $pdo->prepare(
            'SELECT u.user_id, u.full_name, u.username, u.email, u.role, u.auth_version
             FROM remember_tokens rt
             INNER JOIN users u ON u.user_id = rt.user_id
             WHERE rt.token_hash = :token_hash
               AND rt.expires_at > NOW()
               AND u.is_active = 1
             LIMIT 1'
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $user = $statement->fetch();
    } catch (PDOException | RuntimeException $exception) {
        error_log('Remembered session lookup failed. Check local database settings and auth schema.');
        return;
    }

    if (!$user || !in_array($user['role'], ['admin', 'manager', 'staff'], true)) {
        app_clear_remember_cookie();
        return;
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
}

function start_app_session(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    ini_set('session.cookie_httponly', '1');
    session_name('computer_sales_session');

    $basePath = app_base_path();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $basePath === '' ? '/' : $basePath . '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    app_restore_remembered_session();
}

function app_csrf_token_is_valid(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

start_app_session();
