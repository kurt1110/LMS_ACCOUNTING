<?php
requireAuth($pdo, 'view_dashboard');
require_once __DIR__ . '/../includes/header.php';

$lmsOn = isModuleEnabled($pdo, 'lms');
$accountingOn = isModuleEnabled($pdo, 'accounting');
// Prefer the signed-in tenant's profile; Super Admin falls back to platform settings.
$dashboardSettings = $currentClient ?? $settings;

$companyName = trim((string)($dashboardSettings['company_name'] ?? ''));
$companyTin = trim((string)($dashboardSettings['company_tin'] ?? ''));
$currency = trim((string)($dashboardSettings['default_currency'] ?? ''));

if ($lmsOn && $accountingOn) {
    $mode = 'Integrated Mode (LMS + Accounting)';
    $modeClass = 'badge-success';
} elseif ($lmsOn) {
    $mode = 'LMS-Only Mode';
    $modeClass = 'badge-info';
} elseif ($accountingOn) {
    $mode = 'Accounting-Only Mode';
    $modeClass = 'badge-info';
} else {
    $mode = 'Core Admin Only (Modules Disabled)';
    $modeClass = 'badge-muted';
}

// Keep shortcuts limited to destinations available to the current role.
$quickLinks = [];
if (hasPermission($pdo, 'manage_modules')) {
    $quickLinks[] = [
        'href' => 'portal.php?page=clients',
        'title' => 'Client Companies',
        'description' => 'Manage client organizations and packages',
    ];
}
if (hasPermission($pdo, 'manage_users')) {
    $quickLinks[] = [
        'href' => 'portal.php?page=users',
        'title' => 'Users & Roles',
        'description' => 'Manage user access and account status',
    ];
}
if (hasPermission($pdo, 'view_audit_logs')) {
    $quickLinks[] = [
        'href' => 'portal.php?page=audit_logs',
        'title' => 'Audit Logs',
        'description' => 'Review recorded system activity',
    ];
}
if (hasPermission($pdo, 'manage_settings')) {
    $quickLinks[] = [
        'href' => 'portal.php?page=settings',
        'title' => 'System Settings',
        'description' => 'Manage organization details',
    ];
}
?>

<div class="dash-header">
    <div>
        <p class="dash-phase-label">Phase 1: Foundation &amp; Security</p>
        <h1>Dashboard</h1>
        <p class="dash-subtitle">Your organization profile and enabled system modules.</p>
    </div>
    <div class="dash-mode-pill">
        <span class="status-dot <?= ($lmsOn || $accountingOn) ? 'is-active' : 'is-off' ?>"></span>
        <span class="badge <?= $modeClass ?>"><?= e($mode) ?></span>
    </div>
</div>

<section class="stats-grid" aria-label="Company Summary">
    <div class="stat-card">
        <span class="stat-label">Organization</span>
        <strong class="stat-value"><?= e($companyName !== '' ? $companyName : 'Not Set') ?></strong>
        <span class="stat-hint">Company profile name</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Tax Identification Number</span>
        <strong class="stat-value mono"><?= e($companyTin !== '' ? $companyTin : '—') ?></strong>
        <span class="stat-hint">Organization tax record</span>
    </div>

    <div class="stat-card">
        <span class="stat-label">Default Currency</span>
        <strong class="stat-value"><?= e($currency !== '' ? $currency : 'PHP') ?></strong>
        <span class="stat-hint">Base accounting currency</span>
    </div>
</section>

<section class="modules-grid" aria-label="System Modules">
    <div class="card module-card <?= $lmsOn ? 'is-enabled' : 'is-disabled' ?>">
        <div class="module-top">
            <div class="module-title-wrap">
                <span class="module-icon" aria-hidden="true">L</span>
                <div>
                    <h3>Loan Management</h3>
                    <p class="module-desc">Manage lending workflows included in your package.</p>
                </div>
            </div>
            <span class="badge <?= $lmsOn ? 'badge-success' : 'badge-muted' ?>">
                <?= $lmsOn ? 'Active' : 'Disabled' ?>
            </span>
        </div>
    </div>

    <div class="card module-card <?= $accountingOn ? 'is-enabled' : 'is-disabled' ?>">
        <div class="module-top">
            <div class="module-title-wrap">
                <span class="module-icon" aria-hidden="true">A</span>
                <div>
                    <h3>Accounting &amp; Ledgers</h3>
                    <p class="module-desc">Access accounting features enabled for your organization.</p>
                </div>
            </div>
            <span class="badge <?= $accountingOn ? 'badge-success' : 'badge-muted' ?>">
                <?= $accountingOn ? 'Active' : 'Disabled' ?>
            </span>
        </div>
    </div>
</section>

<?php if ($quickLinks): ?>
    <section class="card quick-admin" aria-labelledby="quick-admin-title">
        <div class="section-head">
            <div>
                <h2 id="quick-admin-title">Quick Administration</h2>
                <p class="section-description">Shortcuts to the pages available to your role.</p>
            </div>
        </div>

        <div class="quick-links">
            <?php foreach ($quickLinks as $link): ?>
                <a href="<?= e($link['href']) ?>" class="quick-link-item">
                    <span class="ql-title"><?= e($link['title']) ?></span>
                    <span class="ql-sub"><?= e($link['description']) ?></span>
                    <span class="ql-arrow" aria-hidden="true">&rarr;</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>