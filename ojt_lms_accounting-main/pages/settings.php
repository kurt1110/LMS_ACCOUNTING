<?php
requireAuth($pdo, 'manage_settings');
require_once __DIR__ . '/../includes/header.php';

// Super Admin edits platform settings; other admins edit their own company profile.
$isSuperAdmin = ($_SESSION['role_name'] === 'Super Admin');

if ($isSuperAdmin) {
    $s = getSettings($pdo);
    $clients = $pdo->query("
        SELECT id, company_name, enable_lms, enable_accounting
        FROM clients
        ORDER BY company_name ASC
    ")->fetchAll();
    $selectedClientId = filter_var(
        $_GET['client_id'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $selectedClient = null;
    foreach ($clients as $client) {
        if ((int)$client['id'] === $selectedClientId) {
            $selectedClient = $client;
            break;
        }
    }
} else {
    $clientId = (int)($_SESSION['client_id'] ?? 0);
    $s = getClientSettings($pdo, $clientId) ?? [];

    $lmsOn = (int)($s['enable_lms'] ?? 0) === 1;
    $accOn = (int)($s['enable_accounting'] ?? 0) === 1;

    if ($lmsOn && $accOn) {
        $currentPackage = 'both';
    } elseif ($lmsOn) {
        $currentPackage = 'lms_only';
    } else {
        $currentPackage = 'accounting_only';
    }
}
?>

<div class="settings-page">
    <header class="settings-heading">
        <span class="settings-mark" aria-hidden="true">S</span>
        <div>
            <p class="settings-eyebrow">Workspace configuration</p>
            <h1><?= $isSuperAdmin ? 'Platform Settings' : 'Company Settings' ?></h1>
            <p class="settings-intro">Manage organization details and review your enabled package.</p>
        </div>
    </header>

    <form method="POST" action="portal.php?action=settings" class="settings-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <section class="settings-card" aria-labelledby="organization-heading">
            <div class="settings-section-heading">
                <span class="settings-step" aria-hidden="true">01</span>
                <div>
                    <h2 id="organization-heading">Organization profile</h2>
                    <p>These details are used to identify your organization across the system.</p>
                </div>
            </div>

            <div class="settings-fields">
                <div class="settings-field">
                    <label for="company_name">Company Name</label>
                    <input id="company_name" type="text" name="company_name" value="<?= e($s['company_name'] ?? '') ?>" maxlength="150" required>
                </div>

                <div class="settings-field">
                    <label for="company_tin">Company TIN</label>
                    <input id="company_tin" type="text" name="company_tin" value="<?= e($s['company_tin'] ?? '') ?>" maxlength="50" required>
                </div>

                <div class="settings-field settings-field-wide">
                    <label for="company_address">Company Address</label>
                    <input id="company_address" type="text" name="company_address" value="<?= e($s['company_address'] ?? '') ?>" maxlength="255" required>
                </div>

                <div class="settings-field">
                    <label for="fiscal_year_start">Fiscal Year Start (MM-DD)</label>
                    <input id="fiscal_year_start" type="text" name="fiscal_year_start" value="<?= e($s['fiscal_year_start'] ?? '01-01') ?>" inputmode="numeric" pattern="[0-9]{2}-[0-9]{2}" maxlength="5" title="Use MM-DD format, for example 01-01." required>
                </div>

                <div class="settings-field">
                    <label for="default_currency">Default Currency</label>
                    <input id="default_currency" type="text" name="default_currency" value="<?= e($s['default_currency'] ?? 'PHP') ?>" readonly>
                    <small>Currency is managed by the platform.</small>
                </div>
            </div>
        </section>

        <?php if (!$isSuperAdmin): ?>
        <section class="settings-card package-card" aria-labelledby="package-heading">
            <div class="settings-section-heading">
                <span class="settings-step" aria-hidden="true">02</span>
                <div>
                    <h2 id="package-heading">Enabled package</h2>
                    <p>Package access is assigned to each organization.</p>
                </div>
            </div>

            <?php if ($isSuperAdmin): ?>
                <div class="package-notice">
                    <p>Manage LMS and Accounting access per client company. Changing one client's package does not affect others.</p>
                    <a href="portal.php?page=clients" class="settings-link">Manage client packages <span aria-hidden="true">&rarr;</span></a>
                </div>
            <?php else: ?>
                <div class="package-status">
                    <span class="package-status-label">Your active package</span>
                    <span class="badge">
                        <?php
                        if ($currentPackage === 'both') {
                            echo 'LMS + Accounting (Integrated)';
                        } elseif ($currentPackage === 'lms_only') {
                            echo 'LMS Only';
                        } else {
                            echo 'Accounting Only';
                        }
                        ?>
                    </span>
                </div>
                <p class="package-help">To change your package, contact iSynergies.</p>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <div class="settings-actions">
            <button type="submit">Save Settings</button>
        </div>
    </form>

    <?php if ($isSuperAdmin): ?>
        <section class="settings-card package-card" aria-labelledby="package-heading">
            <div class="settings-section-heading">
                <span class="settings-step" aria-hidden="true">02</span>
                <div>
                    <h2 id="package-heading">Client module access</h2>
                    <p>Choose a company and assign the modules included in its website package.</p>
                </div>
            </div>

            <?php if ($clients): ?>
                <form method="GET" action="portal.php" class="client-package-selector">
                    <input type="hidden" name="page" value="settings">
                    <div class="settings-field">
                        <label for="settings_client_id">Client company</label>
                        <select id="settings_client_id" name="client_id" required>
                            <option value="">Select a company</option>
                            <?php foreach ($clients as $client): ?>
                                <option
                                    value="<?= (int)$client['id'] ?>"
                                    <?= $selectedClientId === (int)$client['id'] ? 'selected' : '' ?>
                                ><?= e($client['company_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit">Load Company</button>
                </form>

                <?php if ($selectedClient): ?>
                    <form method="POST" action="portal.php?action=settings" class="client-module-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="settings_action" value="update_client_modules">
                        <input type="hidden" name="client_id" value="<?= (int)$selectedClient['id'] ?>">

                        <p class="selected-client-name">Package access for <strong><?= e($selectedClient['company_name']) ?></strong></p>
                        <div class="module-toggle-list">
                            <label class="module-toggle">
                                <input
                                    type="checkbox"
                                    name="enable_lms"
                                    value="1"
                                    <?= (int)$selectedClient['enable_lms'] === 1 ? 'checked' : '' ?>
                                >
                                <span>
                                    <strong>Loan Management (LMS)</strong>
                                    <small>Enable loan workflows and LMS screens for this company.</small>
                                </span>
                            </label>
                            <label class="module-toggle">
                                <input
                                    type="checkbox"
                                    name="enable_accounting"
                                    value="1"
                                    <?= (int)$selectedClient['enable_accounting'] === 1 ? 'checked' : '' ?>
                                >
                                <span>
                                    <strong>Accounting</strong>
                                    <small>Enable accounting screens and features for this company.</small>
                                </span>
                            </label>
                        </div>
                        <div class="settings-actions">
                            <button type="submit">Save Module Access</button>
                        </div>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="package-notice">
                    <p>No client companies are registered yet. Register a company before assigning module access.</p>
                    <a href="portal.php?page=clients" class="settings-link">Register a client company <span aria-hidden="true">&rarr;</span></a>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>