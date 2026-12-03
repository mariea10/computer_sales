<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

header('Cache-Control: no-store');

$remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteAddress, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('First administrator setup is available only from this computer.');
}

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

try {
    $pdo = require __DIR__ . '/config/database.php';
} catch (PDOException | RuntimeException $exception) {
    error_log('First administrator setup database connection failed.');
    http_response_code(503);
    exit('Database connection is unavailable. Check the local configuration and PHP error log.');
}

$setupError = '';
$setupComplete = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!app_csrf_token_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Your session has expired. Refresh the page and try again.');
    }

    $fullNameValue = $_POST['full_name'] ?? '';
    $usernameValue = $_POST['username'] ?? '';
    $passwordValue = $_POST['password'] ?? '';
    $confirmationValue = $_POST['password_confirmation'] ?? '';
    $validTextInput = is_string($fullNameValue)
        && is_string($usernameValue)
        && is_string($passwordValue)
        && is_string($confirmationValue);

    $fullName = $validTextInput ? trim($fullNameValue) : '';
    $username = $validTextInput ? trim($usernameValue) : '';
    $password = $validTextInput ? $passwordValue : '';
    $passwordConfirmation = $validTextInput ? $confirmationValue : '';

    if (!$validTextInput) {
        $setupError = 'Complete all fields using valid text.';
    } elseif ($fullName === '' || strlen($fullName) > 480) {
        $setupError = 'Enter a name of up to 120 characters.';
    } elseif (!preg_match('/\A[A-Za-z0-9_.-]{3,60}\z/', $username)) {
        $setupError = 'Use 3–60 letters, numbers, dots, dashes or underscores for the username.';
    } elseif (strlen($password) < 12 || strlen($password) > 4096) {
        $setupError = 'Choose a password between 12 and 4096 characters.';
    } elseif (!hash_equals($password, $passwordConfirmation)) {
        $setupError = 'The passwords do not match.';
    } else {
        $lockStatement = $pdo->query("SELECT GET_LOCK('computer_sales_db_first_admin', 5)");
        $lockAcquired = (int) $lockStatement->fetchColumn() === 1;

        if (!$lockAcquired) {
            $setupError = 'First administrator setup is busy. Please try again.';
        } else {
            try {
                $adminExists = (int) $pdo
                    ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
                    ->fetchColumn() > 0;

                if ($adminExists) {
                    $setupError = 'An administrator already exists. First-time setup is disabled.';
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO users (full_name, username, password_hash, role, is_active)
                         VALUES (:full_name, :username, :password_hash, :role, 1)'
                    );
                    $insert->execute([
                        'full_name' => $fullName,
                        'username' => $username,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => 'admin',
                    ]);
                    $setupComplete = true;
                }
            } catch (PDOException $exception) {
                if ((string) $exception->getCode() === '23000') {
                    $setupError = 'That username is already in use.';
                } else {
                    error_log('First administrator setup database operation failed.');
                    $setupError = 'Setup could not be completed. Check the PHP error log and try again.';
                }
            } finally {
                $pdo->query("SELECT RELEASE_LOCK('computer_sales_db_first_admin')");
            }
        }
    }
}

$adminExists = (int) $pdo
    ->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")
    ->fetchColumn() > 0;

function setup_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= setup_escape($_SESSION['csrf_token']) ?>">
    <title>First administrator setup | Computer Sales</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-layout auth-layout-compact">
        <section class="auth-brand">
            <div class="brand-mark" aria-hidden="true">CS</div>
            <p class="eyebrow">ONE-TIME SETUP</p>
            <h1>Start with a secure administrator account.</h1>
            <p class="brand-copy">Setup is available only from this computer and closes after an administrator is created.</p>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <?php if ($setupComplete): ?>
                    <p class="eyebrow">SETUP COMPLETE</p>
                    <h2>Administrator created</h2>
                    <p class="muted">Your account is ready. Sign in to continue.</p>
                    <p class="form-message is-error" role="alert">
                        For security, delete <code>setup-admin.php</code> from the server immediately.
                    </p>
                    <a class="button button-primary button-link" href="login.php">Go to sign in <span aria-hidden="true">→</span></a>
                <?php elseif ($adminExists): ?>
                    <p class="eyebrow">SETUP CLOSED</p>
                    <h2>An administrator already exists</h2>
                    <p class="muted">For security, first-administrator setup can only be used before an admin account exists.</p>
                    <a class="text-link" href="login.php">Return to sign in</a>
                <?php else: ?>
                    <p class="eyebrow">FIRST-TIME SETUP</p>
                    <h2>Create administrator</h2>
                    <p class="muted">Choose a unique username and a strong password of at least 12 characters.</p>
                    <form method="post" class="auth-form">
                        <input type="hidden" name="csrf_token" value="<?= setup_escape($_SESSION['csrf_token']) ?>">
                        <label for="full_name">Full name</label>
                        <input id="full_name" name="full_name" type="text" maxlength="120" autocomplete="name" required>

                        <label for="username">Username</label>
                        <input id="username" name="username" type="text" maxlength="60" pattern="[A-Za-z0-9_.-]{3,60}" autocomplete="username" required>

                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>

                        <label for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>

                        <?php if ($setupError !== ''): ?>
                            <p class="form-message is-error" role="alert"><?= setup_escape($setupError) ?></p>
                        <?php endif; ?>
                        <button class="button button-primary" type="submit"><span>Create administrator</span><span aria-hidden="true">→</span></button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>
</html>
