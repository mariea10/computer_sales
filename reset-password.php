<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

$token = $_GET['token'] ?? '';
$safeToken = is_string($token) && preg_match('/\A[a-f0-9]{64}\z/', $token) === 1
    ? htmlspecialchars($token, ENT_QUOTES, 'UTF-8')
    : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <meta name="referrer" content="no-referrer">
    <title>Choose a new password | Computer Sales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-layout auth-layout-compact">
        <section class="auth-brand" aria-label="Computer Sales">
            <div class="brand-mark" aria-hidden="true"><i data-lucide="shield-check"></i></div>
            <p class="eyebrow">ACCOUNT SECURITY</p>
            <h1>Choose a strong new password.</h1>
            <p class="brand-copy">Your password is stored as a secure hash and never shown to administrators.</p>
            <div class="brand-note"><span class="status-dot"></span> Reset link is single-use</div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <p class="eyebrow">PASSWORD RESET</p>
                <h2>Set a new password</h2>
                <p class="muted">Use at least 12 characters. Your remembered sessions will be revoked.</p>
                <form id="reset-form" class="auth-form" data-action="reset" data-endpoint="api/password-reset.php" data-success-url="login.php">
                    <input type="hidden" name="token" value="<?= $safeToken ?>">
                    <label for="password">New password</label>
                    <div class="password-field">
                        <input id="password" name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password"><i data-lucide="eye" aria-hidden="true"></i></button>
                    </div>
                    <label for="password-confirmation">Confirm new password</label>
                    <div class="password-field">
                        <input id="password-confirmation" name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password-confirmation"><i data-lucide="eye" aria-hidden="true"></i></button>
                    </div>
                    <p id="form-message" class="form-message" role="alert" aria-live="polite"></p>
                    <button id="submit-button" class="button button-primary" type="submit"><span>Update password</span><i data-lucide="arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="auth-switch"><a class="text-link" href="login.php">Back to sign in</a></p>
            </div>
            <footer class="auth-footer">Computer Sales Management <span>·</span> Secure access</footer>
        </section>
    </main>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="assets/js/auth.js" defer></script>
</body>
</html>
