<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

if (!app_is_authenticated()) {
    unset($_SESSION['user']);
    header('Location: ' . app_base_path() . '/login.php');
    exit;
}

function app_require_roles(array $allowedRoles): void
{
    if (app_user_has_role($allowedRoles)) {
        return;
    }

    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    $dashboardUrl = htmlspecialchars(app_base_path() . '/dashboard.php', ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Access denied</title><body><main><h1>403 — Access denied</h1>'
        . '<p>Your account does not have permission to view this page.</p>'
        . '<a href="' . $dashboardUrl . '">Return to dashboard</a></main></body></html>';
    exit;
}
