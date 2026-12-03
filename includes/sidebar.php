<?php
declare(strict_types=1);

$assetRoot = $assetRoot ?? '';
$activePage = $activePage ?? '';
$role = $_SESSION['user']['role'];
$navigation = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => $assetRoot . 'dashboard.php', 'roles' => ['admin', 'manager']],
    ['key' => 'products', 'label' => 'Products', 'icon' => 'package', 'href' => $assetRoot . 'pages/products.php', 'roles' => ['admin', 'manager']],
    ['key' => 'inventory', 'label' => 'Inventory', 'icon' => 'boxes', 'href' => $assetRoot . 'pages/products.php#inventory-summary', 'roles' => ['admin', 'manager']],
    ['key' => 'pos', 'label' => 'Point of Sale', 'icon' => 'shopping-cart', 'href' => $assetRoot . 'pages/sales.php#checkout-title', 'roles' => ['admin', 'manager', 'staff']],
    ['key' => 'transactions', 'label' => 'Sales Transactions', 'icon' => 'receipt-text', 'href' => $assetRoot . 'pages/sales.php#history-title', 'roles' => ['admin', 'manager', 'staff']],
    ['key' => 'reports', 'label' => 'Reports & Analytics', 'icon' => 'chart-no-axes-combined', 'href' => $assetRoot . 'pages/reports.php', 'roles' => ['admin', 'manager']],
];
$referenceNavigation = [
    ['key' => 'categories', 'label' => 'Categories', 'icon' => 'tags'],
    ['key' => 'brands', 'label' => 'Brands', 'icon' => 'badge'],
    ['key' => 'branches', 'label' => 'Branches', 'icon' => 'store'],
    ['key' => 'salespersons', 'label' => 'Salespersons', 'icon' => 'users-round'],
    ['key' => 'payment_methods', 'label' => 'Payment Methods', 'icon' => 'credit-card'],
];
?>
<aside id="sidebar" class="sidebar">
    <a class="sidebar-brand" href="<?= htmlspecialchars($assetRoot . 'dashboard.php', ENT_QUOTES, 'UTF-8') ?>" aria-label="Computer Sales dashboard">
        <span class="brand-mark"><i data-lucide="sparkles" aria-hidden="true"></i></span>
        <span><strong>Computer Sales</strong><small>Management System</small></span>
    </a>
    <p class="sidebar-label">WORKSPACE</p>
    <nav class="sidebar-nav" aria-label="Main navigation">
        <?php foreach ($navigation as $item): ?>
            <?php if (in_array($role, $item['roles'], true)): ?>
                <?php $isActive = $activePage === $item['key'] || ($item['key'] === 'products' && $activePage === 'inventory') || ($item['key'] === 'pos' && $activePage === 'sales') || ($item['key'] === 'transactions' && $activePage === 'sales-history'); ?>
                <a class="nav-link<?= $isActive ? ' is-active' : '' ?>" href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                    <i class="nav-icon" data-lucide="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    <span class="nav-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($role === 'admin'): ?>
            <p class="sidebar-label sidebar-label-group">MANAGEMENT</p>
            <?php foreach ($referenceNavigation as $item): ?>
                <?php $isActive = $activePage === $item['key']; ?>
                <a class="nav-link<?= $isActive ? ' is-active' : '' ?>" href="<?= htmlspecialchars($assetRoot . 'pages/references.php?entity=' . rawurlencode($item['key']), ENT_QUOTES, 'UTF-8') ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                    <i class="nav-icon" data-lucide="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    <span class="nav-label"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
            <a class="nav-link<?= $activePage === 'users' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($assetRoot . 'pages/users.php', ENT_QUOTES, 'UTF-8') ?>"<?= $activePage === 'users' ? ' aria-current="page"' : '' ?>>
                <i class="nav-icon" data-lucide="user-cog" aria-hidden="true"></i><span class="nav-label">User Management</span>
            </a>
        <?php endif; ?>

        <a class="nav-link<?= $activePage === 'settings' ? ' is-active' : '' ?>" href="<?= htmlspecialchars($assetRoot . 'pages/settings.php', ENT_QUOTES, 'UTF-8') ?>"<?= $activePage === 'settings' ? ' aria-current="page"' : '' ?>>
            <i class="nav-icon" data-lucide="settings-2" aria-hidden="true"></i><span class="nav-label">Settings</span>
        </a>
        <button class="nav-link nav-logout" data-logout-button data-auth-endpoint="<?= htmlspecialchars($assetRoot . 'api/auth.php', ENT_QUOTES, 'UTF-8') ?>" data-login-url="<?= htmlspecialchars($assetRoot . 'login.php', ENT_QUOTES, 'UTF-8') ?>" type="button">
            <i class="nav-icon" data-lucide="log-out" aria-hidden="true"></i><span class="nav-label">Logout</span>
        </button>
    </nav>
    <div class="sidebar-bottom">
        <span class="sidebar-status"><span class="status-dot"></span> Secure workspace</span>
        <span class="sidebar-version">Computer Sales Management</span>
    </div>
</aside>
