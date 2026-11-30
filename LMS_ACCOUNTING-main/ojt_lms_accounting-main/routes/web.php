<?php
// routes/web.php

// Allowed backend form handlers (?action=...)
$actionRoutes = [
    'login'       => __DIR__ . '/../process/login_process.php',
    'logout'      => __DIR__ . '/../process/logout.php',
    'user_create' => __DIR__ . '/../process/user_create_process.php',
    'user_assign_client' => __DIR__ . '/../process/user_assign_client_process.php', // <-- ADDED
    'user_renew_trial'   => __DIR__ . '/../process/user_renew_trial_process.php',
    'settings'    => __DIR__ . '/../process/settings_process.php',
    'account_update' => __DIR__ . '/../process/account_update_process.php',
    'account_password_update' => __DIR__ . '/../process/account_password_update_process.php',
    // ===== ADDED =====
    'client_save' => __DIR__ . '/../process/client_process.php',
];

// Allowed frontend pages (?page=...)
$pageRoutes = [
    'login'      => __DIR__ . '/../pages/login.php',
    'dashboard'  => __DIR__ . '/../pages/dashboard.php',
    'users'      => __DIR__ . '/../pages/users.php',
    'settings'   => __DIR__ . '/../pages/settings.php',
    'account'    => __DIR__ . '/../pages/account.php',
    'audit_logs' => __DIR__ . '/../pages/audit_logs.php',
    // ===== ADDED =====
    'clients'    => __DIR__ . '/../pages/clients.php',
    'loans'      => __DIR__ . '/../pages/loans.php',
    'accounting' => __DIR__ . '/../pages/accounting.php',
];

// Route form actions first
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    if (array_key_exists($action, $actionRoutes)) {
        require $actionRoutes[$action];
        exit;
    }
    http_response_code(404);
    die('404: Action not found.');
}

// Route pages (default to dashboard)
$page = $_GET['page'] ?? 'dashboard';
if (array_key_exists($page, $pageRoutes)) {
    require $pageRoutes[$page];
    exit;
}

http_response_code(404);
die('404: Page not found.');