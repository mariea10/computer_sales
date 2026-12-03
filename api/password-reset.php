<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/turnstile.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function password_reset_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    password_reset_respond(405, ['error' => 'Method not allowed.']);
}

if (!app_csrf_token_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    password_reset_respond(403, ['error' => 'Your session has expired. Refresh the page and try again.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    password_reset_respond(400, ['error' => 'Invalid request body.']);
}

$action = $payload['action'] ?? '';
if (!is_string($action) || !in_array($action, ['request', 'reset'], true)) {
    password_reset_respond(400, ['error' => 'Invalid password recovery action.']);
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('Password recovery database connection failed.');
    password_reset_respond(503, ['error' => 'Password recovery is temporarily unavailable.']);
}

if ($action === 'request') {
    try {
        if (!app_turnstile_is_configured()) {
            password_reset_respond(503, ['error' => 'CAPTCHA is not configured. Contact the system administrator.']);
        }
        if (!app_verify_turnstile($payload['captcha_token'] ?? null)) {
            password_reset_respond(422, ['error' => 'Complete the CAPTCHA check and try again.']);
        }
    } catch (RuntimeException $exception) {
        error_log('Password recovery CAPTCHA verification failed.');
        password_reset_respond(503, ['error' => 'CAPTCHA verification is temporarily unavailable.']);
    }

    $email = $payload['email'] ?? null;
    if (!is_string($email) || strlen($email) > 254 || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
        password_reset_respond(422, ['error' => 'Enter a valid email address.']);
    }

    $userId = null;
    $rawToken = bin2hex(random_bytes(32));

    try {
        $pdo->beginTransaction();
        $userStatement = $pdo->prepare(
            'SELECT user_id
             FROM users
             WHERE email = :email AND is_active = 1
             LIMIT 1
             FOR UPDATE'
        );
        $userStatement->execute(['email' => strtolower(trim($email))]);
        $userIdValue = $userStatement->fetchColumn();

        if ($userIdValue !== false) {
            $userId = (int) $userIdValue;
            $recentStatement = $pdo->prepare(
                'SELECT created_at
                 FROM password_reset_tokens
                 WHERE user_id = :user_id
                   AND created_at > DATE_SUB(NOW(), INTERVAL 60 SECOND)
                 LIMIT 1'
            );
            $recentStatement->execute(['user_id' => $userId]);

            if ($recentStatement->fetchColumn() === false) {
                $tokenStatement = $pdo->prepare(
                    'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
                     VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))
                     ON DUPLICATE KEY UPDATE
                        token_hash = VALUES(token_hash),
                        expires_at = VALUES(expires_at),
                        created_at = CURRENT_TIMESTAMP'
                );
                $tokenStatement->execute([
                    'user_id' => $userId,
                    'token_hash' => hash('sha256', $rawToken),
                ]);
            } else {
                $userId = null;
            }
        }

        $pdo->commit();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Password recovery request could not be stored.');
        password_reset_respond(503, ['error' => 'Password recovery is temporarily unavailable.']);
    }

    if ($userId !== null) {
        $config = require __DIR__ . '/../config/app.php';
        $baseUrl = rtrim($config['base_url'], '/');
        $mailFrom = $config['mail_from'];
        $baseParts = parse_url($baseUrl);
        $allowedBaseScheme = is_array($baseParts)
            && (
                ($baseParts['scheme'] ?? '') === 'https' ||
                (($baseParts['scheme'] ?? '') === 'http' && in_array($baseParts['host'] ?? '', ['localhost', '127.0.0.1'], true))
            );

        if (
            $baseUrl !== '' &&
            $allowedBaseScheme &&
            filter_var($baseUrl, FILTER_VALIDATE_URL) !== false &&
            filter_var($mailFrom, FILTER_VALIDATE_EMAIL) !== false &&
            preg_match('/[\r\n]/', $config['mail_from_name']) !== 1
        ) {
            $resetUrl = $baseUrl . '/reset-password.php?token=' . rawurlencode($rawToken);
            $subject = 'Computer Sales password reset';
            $message = "A password reset was requested for your account.\r\n\r\n"
                . "Use this link within 30 minutes:\r\n{$resetUrl}\r\n\r\n"
                . "If you did not request this, you can ignore this email.";
            $headers = [
                'From: ' . $config['mail_from_name'] . ' <' . $mailFrom . '>',
                'Content-Type: text/plain; charset=UTF-8',
                'X-Mailer: PHP/' . PHP_VERSION,
            ];
            $mailError = null;
            set_error_handler(static function (int $severity, string $error) use (&$mailError): bool {
                $mailError = $error;
                return true;
            }, E_WARNING);
            $sent = mail(trim($email), $subject, $message, implode("\r\n", $headers));
            restore_error_handler();

            if (!$sent || $mailError !== null) {
                error_log('Password recovery email delivery failed. Check local mail relay settings.');
            }
        } else {
            error_log('Password recovery email configuration is incomplete.');
        }
    }

    password_reset_respond(200, [
        'message' => 'If an active account uses that email, password reset instructions will be sent.',
    ]);
}

$token = $payload['token'] ?? null;
$password = $payload['password'] ?? null;
$confirmation = $payload['password_confirmation'] ?? null;
if (
    !is_string($token) ||
    preg_match('/\A[a-f0-9]{64}\z/', $token) !== 1 ||
    !is_string($password) ||
    strlen($password) < 12 ||
    strlen($password) > 4096 ||
    !is_string($confirmation) ||
    !hash_equals($password, $confirmation)
) {
    password_reset_respond(422, ['error' => 'Use a valid reset link and matching passwords of at least 12 characters.']);
}

try {
    $pdo->beginTransaction();
    $tokenStatement = $pdo->prepare(
        'SELECT user_id
         FROM password_reset_tokens
         WHERE token_hash = :token_hash AND expires_at > NOW()
         LIMIT 1
         FOR UPDATE'
    );
    $tokenStatement->execute(['token_hash' => hash('sha256', $token)]);
    $userId = $tokenStatement->fetchColumn();

    if ($userId === false) {
        $pdo->rollBack();
        password_reset_respond(400, ['error' => 'This reset link is invalid or has expired. Request a new link.']);
    }

    $updateStatement = $pdo->prepare(
        'UPDATE users
         SET password_hash = :password_hash, auth_version = auth_version + 1
         WHERE user_id = :user_id AND is_active = 1'
    );
    $updateStatement->execute([
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'user_id' => (int) $userId,
    ]);
    if ($updateStatement->rowCount() !== 1) {
        $pdo->rollBack();
        password_reset_respond(400, ['error' => 'This reset link is invalid or has expired. Request a new link.']);
    }

    $deleteRemember = $pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
    $deleteRemember->execute(['user_id' => (int) $userId]);
    $deleteReset = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id');
    $deleteReset->execute(['user_id' => (int) $userId]);
    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Password reset database operation failed.');
    password_reset_respond(500, ['error' => 'The password could not be changed. Please try again.']);
}

app_clear_remember_cookie();
password_reset_respond(200, ['message' => 'Your password has been updated. You can now sign in.']);
