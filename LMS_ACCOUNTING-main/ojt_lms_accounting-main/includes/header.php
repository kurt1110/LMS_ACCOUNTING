<?php
// includes/header.php
$settings = getSettings($pdo);
// Use tenant branding when available, otherwise show the platform company name.
$currentClient = !empty($_SESSION['client_id'])
    ? getClientSettings($pdo, (int)$_SESSION['client_id'])
    : null;
$displayCompanyName = $currentClient['company_name'] ?? ($settings['company_name'] ?? 'LMS & Accounting');
$brandSettings = $currentClient ?? $settings;
$logoShapes = ['rounded' => '11px', 'square' => '0', 'circle' => '50%'];
$brandLogoShape = $brandSettings['brand_logo_shape'] ?? 'rounded';
if (!isset($logoShapes[$brandLogoShape])) {
    $brandLogoShape = 'rounded';
}
$brandLogoSize = filter_var(
    $brandSettings['brand_logo_size'] ?? 40,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 32, 'max_range' => 64]]
);
if ($brandLogoSize === false || !in_array($brandLogoSize, [32, 40, 48, 56, 64], true)) {
    $brandLogoSize = 40;
}
$brandLogoPath = $brandSettings['brand_logo_path'] ?? '';
if (
    !is_string($brandLogoPath)
    || !preg_match('#\Auploads/branding/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $brandLogoPath)
) {
    $brandLogoPath = '';
}
$brandLogoStyle = sprintf(
    'width:%dpx;height:%dpx;flex-basis:%dpx;border-radius:%s;%s',
    $brandLogoSize,
    $brandLogoSize,
    $brandLogoSize,
    $logoShapes[$brandLogoShape],
    $brandLogoPath !== '' ? 'background:transparent;' : ''
);
$flash = getFlash();
$currentPage = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($displayCompanyName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <!-- Header and navigation styles are maintained separately from page content. -->
    <link rel="stylesheet" href="assets/header.css">
    <!-- Keep dashboard-specific presentation in its own stylesheet. -->
    <?php if ($currentPage === 'dashboard'): ?>
        <link rel="stylesheet" href="assets/dashboard.css">
    <?php endif; ?>
    <!-- Settings-specific form layout lives outside the PHP template. -->
    <?php if ($currentPage === 'settings'): ?>
        <link rel="stylesheet" href="assets/settings.css">
    <?php endif; ?>
    <?php if ($currentPage === 'account'): ?>
        <link rel="stylesheet" href="assets/account.css">
    <?php endif; ?>
    <!-- Each management page keeps its layout rules beside its own stylesheet. -->
    <?php if ($currentPage === 'users'): ?>
        <link rel="stylesheet" href="assets/users.css">
    <?php elseif ($currentPage === 'clients'): ?>
        <link rel="stylesheet" href="assets/clients.css">
    <?php elseif ($currentPage === 'audit_logs'): ?>
        <link rel="stylesheet" href="assets/audit_logs.css">
    <?php endif; ?>
</head>
<body>
<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark" aria-hidden="true" style="<?= e($brandLogoStyle) ?>">
                <?php if ($brandLogoPath !== ''): ?>
                    <img src="<?= e($brandLogoPath) ?>" alt="">
                <?php else: ?>
                    M
                <?php endif; ?>
            </span>
            <span class="brand-copy">
                <strong><?= e($displayCompanyName) ?></strong>
                <small>Management Portal</small>
            </span>
        </div>

        <div class="user-profile">
            <span class="user-avatar" aria-hidden="true">
                <?php if (!empty($_SESSION['profile_picture'])): ?>
                    <img src="<?= e($_SESSION['profile_picture']) ?>" alt="">
                <?php else: ?>
                    <?= e(strtoupper(substr((string)($_SESSION['full_name'] ?? 'U'), 0, 1))) ?>
                <?php endif; ?>
            </span>
            <span class="user-meta">
                <strong><?= e($_SESSION['full_name'] ?? '') ?></strong>
                <small><?= e($_SESSION['role_name'] ?? '') ?></small>
            </span>
        </div>

        <nav class="sidebar-nav" aria-label="Primary navigation">
            <div class="nav-group">
                <a class="nav-link" href="portal.php?page=dashboard" <?= $currentPage === 'dashboard' ? 'aria-current="page"' : '' ?>>
                    <span>Dashboard</span>
                </a>
            </div>

            <?php if (isModuleEnabled($pdo, 'lms') && hasPermission($pdo, 'access_lms')): ?>
                <div class="nav-group">
                    <p class="nav-section">Loan Management</p>
                    <a class="nav-link nav-link-placeholder" href="#" onclick="alert('Ready for Phase 3!')">Clients / Borrowers</a>
                    <a class="nav-link nav-link-placeholder" href="#" onclick="alert('Ready for Phase 3!')">Loan Products</a>
                    <a class="nav-link nav-link-placeholder" href="#" onclick="alert('Ready for Phase 3!')">Loans &amp; Payments</a>
                </div>
            <?php endif; ?>

            <?php if (isModuleEnabled($pdo, 'accounting') && hasPermission($pdo, 'access_accounting')): ?>
                <div class="nav-group">
                    <p class="nav-section">Accounting</p>
                    <a class="nav-link nav-link-placeholder" href="#" onclick="alert('Ready for Phase 2!')">Chart of Accounts</a>
                    <a class="nav-link nav-link-placeholder" href="#" onclick="alert('Ready for Phase 2!')">Journal Entries</a>
                    <a class="nav-link nav-link-placeholder" href="#" onclick="alert('Ready for Phase 2!')">Ledgers &amp; Financial Reports</a>
                </div>
            <?php endif; ?>

            <?php if (hasPermission($pdo, 'manage_modules') || hasPermission($pdo, 'manage_users') || hasPermission($pdo, 'manage_settings') || hasPermission($pdo, 'view_audit_logs')): ?>
                <div class="nav-group">
                    <p class="nav-section">Administration</p>
                    <?php if (hasPermission($pdo, 'manage_modules')): ?>
                        <a class="nav-link" href="portal.php?page=clients" <?= $currentPage === 'clients' ? 'aria-current="page"' : '' ?>>Client Companies</a>
                    <?php endif; ?>
                    <?php if (hasPermission($pdo, 'manage_users')): ?>
                        <a class="nav-link" href="portal.php?page=users" <?= $currentPage === 'users' ? 'aria-current="page"' : '' ?>>Users &amp; Roles</a>
                    <?php endif; ?>
                    <?php if (hasPermission($pdo, 'manage_settings')): ?>
                        <a class="nav-link" href="portal.php?page=settings" <?= $currentPage === 'settings' ? 'aria-current="page"' : '' ?>>System Settings</a>
                    <?php endif; ?>
                    <?php if (hasPermission($pdo, 'view_audit_logs')): ?>
                        <a class="nav-link" href="portal.php?page=audit_logs" <?= $currentPage === 'audit_logs' ? 'aria-current="page"' : '' ?>>Audit Logs</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <p class="nav-section">Account</p>
            <a class="nav-link" href="portal.php?page=account" <?= $currentPage === 'account' ? 'aria-current="page"' : '' ?>>Account Settings</a>
            <form method="POST" action="portal.php?action=logout" class="logout-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <button type="submit" class="nav-link nav-link-logout">Log out</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <?php if ($flash): ?>
            <div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>