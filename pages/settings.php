<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';

$user = $_SESSION['user'];
$pageTitle = 'Settings';
$pageHeading = 'Settings';
$pageBreadcrumb = 'Account';
$pageClass = 'settings-page';
$assetRoot = '../';
$activePage = 'settings';
$extraStyles = ['assets/css/dashboard.css', 'assets/css/settings.css'];
$pageScripts = ['../assets/js/settings.js'];
require __DIR__ . '/../includes/header.php';
?>
<section class="settings-content">
    <div class="settings-heading">
        <div>
            <p class="eyebrow">ACCOUNT PREFERENCES</p>
            <h2>Profile & security</h2>
            <p class="subheading">Keep your account details current and protect access with a strong password.</p>
        </div>
    </div>
    <div class="settings-layout">
        <section class="settings-card" aria-labelledby="profile-title">
            <div class="settings-card-heading">
                <div class="settings-icon"><i data-lucide="user-round" aria-hidden="true"></i></div>
                <div><h3 id="profile-title">Profile details</h3><p>Used for account recovery and workspace identification.</p></div>
            </div>
            <div id="profile-message" class="settings-message" role="status" aria-live="polite" hidden></div>
            <form id="profile-form" class="settings-form">
                <label for="profile-full-name">Full name</label>
                <input id="profile-full-name" name="full_name" type="text" maxlength="120" value="<?= htmlspecialchars($user['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                <label for="profile-email">Email address</label>
                <input id="profile-email" name="email" type="email" maxlength="254" value="<?= htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                <label for="profile-current-password">Current password to confirm</label>
                <input id="profile-current-password" name="current_password" type="password" maxlength="4096" autocomplete="current-password" required>
                <button class="settings-primary" type="submit">Save profile</button>
            </form>
        </section>
        <section class="settings-card" aria-labelledby="password-title">
            <div class="settings-card-heading">
                <div class="settings-icon settings-icon-pink"><i data-lucide="shield-check" aria-hidden="true"></i></div>
                <div><h3 id="password-title">Change password</h3><p>At least 12 characters. Remembered sessions will be revoked.</p></div>
            </div>
            <div id="password-message" class="settings-message" role="status" aria-live="polite" hidden></div>
            <form id="password-form" class="settings-form">
                <label for="password-current">Current password</label>
                <input id="password-current" name="current_password" type="password" maxlength="4096" autocomplete="current-password" required>
                <label for="password-new">New password</label>
                <input id="password-new" name="new_password" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
                <label for="password-confirm">Confirm new password</label>
                <input id="password-confirm" name="password_confirmation" type="password" minlength="12" maxlength="4096" autocomplete="new-password" required>
                <button class="settings-primary" type="submit">Update password</button>
            </form>
        </section>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
