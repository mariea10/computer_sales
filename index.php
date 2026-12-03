<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';

header('Location: ' . app_base_path() . '/dashboard.php');
exit;
