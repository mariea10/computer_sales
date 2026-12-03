<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
app_require_roles(['admin']);

$pageTitle = 'User Management';
$pageHeading = 'User management';
$pageBreadcrumb = 'Administration';
$pageClass = 'users-page';
$assetRoot = '../';
$activePage = 'users';
$extraStyles = ['assets/css/dashboard.css', 'assets/css/users.css'];
$pageScripts = ['../assets/js/users.js'];
require __DIR__ . '/../includes/header.php';
?>
<section class="users-content">
    <div class="users-heading">
        <div>
            <p class="eyebrow">ACCESS CONTROL</p>
            <h2>Manage user accounts</h2>
            <p class="subheading">Create accounts, assign roles, and approve staff access.</p>
        </div>
        <button id="add-user-button" class="user-primary" type="button"><i data-lucide="user-plus" aria-hidden="true"></i> Add user</button>
    </div>
    <div id="users-message" class="users-message" role="status" aria-live="polite" hidden></div>
    <section class="users-panel" aria-label="User accounts">
        <div class="users-toolbar">
            <label class="users-search" for="user-search"><i data-lucide="search" aria-hidden="true"></i><input id="user-search" type="search" maxlength="100" placeholder="Search name, username or email" autocomplete="off"></label>
            <span id="users-count" class="users-count">Loading accounts...</span>
        </div>
        <div class="users-table-scroll">
            <table class="users-table">
                <thead><tr><th scope="col">User</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody id="users-table-body"><tr><td class="users-state" colspan="6">Loading accounts...</td></tr></tbody>
            </table>
        </div>
    </section>
    <footer class="dashboard-footer">Password hashes are never displayed or returned by the user API.</footer>
</section>

<dialog id="user-modal" class="user-modal" aria-labelledby="user-modal-title">
    <form id="user-form" class="user-form">
        <div class="user-modal-heading">
            <div><p class="chart-kicker">ACCOUNT ACCESS</p><h2 id="user-modal-title">Add user</h2></div>
            <button id="user-modal-close" class="user-modal-close" type="button" aria-label="Close dialog">×</button>
        </div>
        <label for="user-full-name">Full name</label>
        <input id="user-full-name" name="full_name" type="text" maxlength="120" required>
        <label for="user-username">Username</label>
        <input id="user-username" name="username" type="text" maxlength="60" pattern="[A-Za-z0-9_.\-]{3,60}" required>
        <label for="user-email">Email address</label>
        <input id="user-email" name="email" type="email" maxlength="254" required>
        <div class="user-form-grid">
            <div><label for="user-role">Role</label><select id="user-role" name="role" required><option value="staff">Staff</option><option value="manager">Manager</option><option value="admin">Admin</option></select></div>
            <div><label for="user-status">Status</label><select id="user-status" name="is_active" required><option value="1">Active</option><option value="0">Inactive</option></select></div>
        </div>
        <label for="user-password">Password <span id="password-hint">(at least 12 characters)</span></label>
        <input id="user-password" name="password" type="password" minlength="12" maxlength="4096" autocomplete="new-password">
        <p id="user-modal-error" class="user-modal-error" role="alert" aria-live="polite" hidden></p>
        <div class="user-modal-actions">
            <button id="user-cancel" class="user-secondary" type="button">Cancel</button>
            <button id="user-save" class="user-primary" type="submit">Create account</button>
        </div>
    </form>
</dialog>
<?php require __DIR__ . '/../includes/footer.php'; ?>
