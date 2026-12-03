<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

$appConfig = require __DIR__ . '/config/app.php';
$turnstileSiteKey = htmlspecialchars($appConfig['turnstile_site_key'], ENT_QUOTES, 'UTF-8');
$turnstileConfigured = $appConfig['turnstile_site_key'] !== '' && $appConfig['turnstile_secret_key'] !== '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <title>Reset password | Computer Sales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-layout auth-layout-compact">
        <section class="auth-brand" aria-label="Computer Sales">
            <div class="brand-mark" aria-hidden="true"><i data-lucide="key-round"></i></div>
            <p class="eyebrow">ACCOUNT RECOVERY</p>
            <h1>Back to business, securely.</h1>
            <p class="brand-copy">We’ll send a one-time reset link if the address belongs to an active account.</p>
            <div class="brand-note"><span class="status-dot"></span> Reset links expire after 30 minutes</div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <p class="eyebrow">FORGOT PASSWORD</p>
                <h2>Reset your password</h2>
                <p class="muted">Enter the email address saved on your account.</p>
                <form id="forgot-form" class="auth-form" data-action="request" data-endpoint="api/password-reset.php">
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" maxlength="254" autocomplete="email" required>
                    <?php if ($turnstileConfigured): ?>
                        <div class="cf-turnstile" data-sitekey="<?= $turnstileSiteKey ?>" data-theme="light"></div>
                    <?php else: ?>
                        <p class="configuration-notice" role="status">CAPTCHA is not configured. Contact the system administrator.</p>
                    <?php endif; ?>
                    <p id="form-message" class="form-message" role="alert" aria-live="polite"></p>
                    <button id="submit-button" class="button button-primary" type="submit"<?= $turnstileConfigured ? '' : ' disabled' ?>><span>Send reset link</span><i data-lucide="send" aria-hidden="true"></i></button>
                </form>
                <p class="auth-switch"><a class="text-link" href="login.php">Back to sign in</a></p>
            </div>
            <footer class="auth-footer">Computer Sales Management <span>·</span> Secure access</footer>
        </section>
    </main>
    <?php if ($turnstileConfigured): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="assets/js/auth.js" defer></script>
</body>
</html>
