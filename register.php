<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';

if (app_is_authenticated()) {
    header('Location: ' . app_base_path() . '/dashboard.php');
    exit;
}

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
    <title>Create account | Computer Sales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-layout auth-layout-compact">
        <section class="auth-brand" aria-label="Computer Sales">
            <div class="brand-mark" aria-hidden="true"><i data-lucide="sparkles"></i></div>
            <p class="eyebrow">SALES MANAGEMENT</p>
            <h1>One workspace. A clearer picture.</h1>
            <p class="brand-copy">Create an account to request access to the Computer Sales workspace.</p>
            <div class="brand-note"><span class="status-dot"></span> New accounts require administrator activation</div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <p class="eyebrow">REQUEST ACCESS</p>
                <h2>Create your account</h2>
                <p class="muted">Your account will be created as inactive staff until an administrator approves it.</p>
                <form id="register-form" class="auth-form" data-action="register" data-endpoint="api/auth.php">
                    <label for="full-name">Full name</label>
                    <input id="full-name" name="full_name" type="text" maxlength="120" autocomplete="name" required>
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" maxlength="60" pattern="[A-Za-z0-9_.\-]{3,60}" autocomplete="username" required>
                    <label for="email">Email address</label>
                    <input id="email" name="email" type="email" maxlength="254" autocomplete="email" required>
                    <label for="password">Password (at least 12 characters)</label>
                    <div class="password-field">
                        <input id="password" name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password"><i data-lucide="eye" aria-hidden="true"></i></button>
                    </div>
                    <label for="password-confirmation">Confirm password</label>
                    <div class="password-field">
                        <input id="password-confirmation" name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
                        <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password-confirmation"><i data-lucide="eye" aria-hidden="true"></i></button>
                    </div>
                    <?php if ($turnstileConfigured): ?>
                        <div class="cf-turnstile" data-sitekey="<?= $turnstileSiteKey ?>" data-theme="light"></div>
                    <?php else: ?>
                        <p class="configuration-notice" role="status">CAPTCHA is not configured. Contact the system administrator.</p>
                    <?php endif; ?>
                    <p id="form-message" class="form-message" role="alert" aria-live="polite"></p>
                    <button id="submit-button" class="button button-primary" type="submit"<?= $turnstileConfigured ? '' : ' disabled' ?>><span>Create account</span><i data-lucide="arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="auth-switch">Already have an account? <a class="text-link" href="login.php">Sign in</a></p>
            </div>
            <footer class="auth-footer">Computer Sales Management <span>·</span> Secure access</footer>
        </section>
    </main>
    <?php if ($turnstileConfigured): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="assets/js/auth.js" defer></script>
</body>
</html>
