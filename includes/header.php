<?php
declare(strict_types=1);

$assetRoot = $assetRoot ?? '';
$pageTitle = $pageTitle ?? 'Computer Sales';
$pageHeading = $pageHeading ?? $pageTitle;
$pageBreadcrumb = $pageBreadcrumb ?? 'Workspace';
$pageClass = $pageClass ?? '';
$extraStyles = $extraStyles ?? [];
$topbarControl = $topbarControl ?? '';
$user = $_SESSION['user'];
$safeUserName = htmlspecialchars($user['full_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safeUserRole = htmlspecialchars(ucfirst($user['role']), ENT_QUOTES, 'UTF-8');
$safeUserInitial = htmlspecialchars(strtoupper(substr($user['full_name'], 0, 1)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$safePageClass = htmlspecialchars($pageClass, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
    <meta name="theme-color" content="#f8f6fc">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> | Computer Sales</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php foreach ($extraStyles as $stylesheet): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($assetRoot . $stylesheet, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= htmlspecialchars($assetRoot . 'assets/css/style.css', ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="dashboard-page <?= $safePageClass ?>">
    <div class="dashboard-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button id="sidebar-toggle" class="icon-button mobile-menu" type="button" aria-label="Toggle navigation" aria-expanded="false">
                        <i data-lucide="menu" aria-hidden="true"></i>
                    </button>
                    <div>
                        <p class="breadcrumb">Workspace <span>/</span> <?= htmlspecialchars($pageBreadcrumb, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                        <h1><?= htmlspecialchars($pageHeading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
                    </div>
                </div>
                <div class="topbar-actions">
                    <?= $topbarControl ?>
                    <div class="user-menu">
                        <span class="avatar"><?= $safeUserInitial ?></span>
                        <span class="user-details"><strong><?= $safeUserName ?></strong><small><?= $safeUserRole ?></small></span>
                    </div>
                    <button class="logout-button" data-logout-button data-auth-endpoint="<?= htmlspecialchars($assetRoot . 'api/auth.php', ENT_QUOTES, 'UTF-8') ?>" data-login-url="<?= htmlspecialchars($assetRoot . 'login.php', ENT_QUOTES, 'UTF-8') ?>" type="button" title="Sign out">
                        <i data-lucide="log-out" aria-hidden="true"></i><span>Sign out</span>
                    </button>
                </div>
            </header>
            <div id="auth-message" class="auth-toast" role="alert" aria-live="polite" hidden></div>
