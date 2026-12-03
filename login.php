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
    <title>Sign in | Computer Sales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <section class="auth-brand" aria-label="Computer Sales">
            <div class="brand-mark" aria-hidden="true"><i data-lucide="sparkles"></i></div>
            <p class="eyebrow">SALES MANAGEMENT</p>
            <h1>Everything in its right place.</h1>
            <p class="brand-copy">A clear view of your products, branches and sales starts here.</p>
            <div class="brand-note"><span class="status-dot"></span> Secure workspace</div>
        </section>

        <section class="auth-panel">
            <div class="auth-card">
                <p class="eyebrow">WELCOME BACK</p>
                <h2>Sign in to your account</h2>
                <p class="muted">Enter your credentials to continue.</p>

                <form id="login-form" class="auth-form" data-action="login" data-endpoint="api/auth.php" data-success-url="dashboard.php">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" autocomplete="username" maxlength="60" pattern="[A-Za-z0-9_.\-]{3,60}" required autofocus>

                    <div class="label-row">
                        <label for="password">Password</label>
                        <a class="text-link" href="forgot-password.php">Forgot password?</a>
                    </div>
                    <div class="password-field">
                        <input id="password" name="password" type="password" autocomplete="current-password" maxlength="4096" required>
                        <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" data-password-toggle="password"><i data-lucide="eye" aria-hidden="true"></i></button>
                    </div>

                    <label class="remember-option" for="remember-me">
                        <input id="remember-me" name="remember_me" type="checkbox">
                        <span>Remember me for 30 days</span>
                    </label>

                    <?php if ($turnstileConfigured): ?>
                        <div class="cf-turnstile" data-sitekey="<?= $turnstileSiteKey ?>" data-theme="light"></div>
                    <?php else: ?>
                        <p class="configuration-notice" role="status">CAPTCHA is not configured. Sign-in remains available; public registration requires administrator setup.</p>
                    <?php endif; ?>

                    <p id="form-message" class="form-message" role="alert" aria-live="polite"></p>
                    <button id="submit-button" class="button button-primary" type="submit">
                        <span>Sign in</span><i data-lucide="arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
                <p class="auth-switch">New to the system? <a class="text-link" href="register.php">Create an account</a></p>
            </div>
            <footer class="auth-footer">Computer Sales Management <span>·</span> Secure access</footer>
        </section>
    </main>
    <?php if ($turnstileConfigured): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="assets/js/auth.js" defer></script>
</body>
</html>
