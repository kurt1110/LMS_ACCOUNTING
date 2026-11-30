<?php
requireAuth($pdo, 'manage_settings');
require_once __DIR__ . '/../includes/header.php';

// Super Admin edits platform settings; other admins edit their own company profile.
$isSuperAdmin = ($_SESSION['role_name'] === 'Super Admin');
$canManageBranding = $isSuperAdmin || $_SESSION['role_name'] === 'Administrator';
$brandLogoPath = '';
$brandLogoShape = 'rounded';
$brandLogoSize = 40;
$clients = [];
$selectedClientId = null;
$selectedClient = null;
$currentPackage = 'accounting_only';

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

$brandLogoPath = $s['brand_logo_path'] ?? '';
if (
    !is_string($brandLogoPath)
    || !preg_match('#\Auploads/branding/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $brandLogoPath)
) {
    $brandLogoPath = '';
}
$requestedLogoShape = $s['brand_logo_shape'] ?? 'rounded';
if (is_string($requestedLogoShape) && in_array($requestedLogoShape, ['rounded', 'square', 'circle'], true)) {
    $brandLogoShape = $requestedLogoShape;
}
$requestedLogoSize = filter_var(
    $s['brand_logo_size'] ?? 40,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 32, 'max_range' => 64]]
);
if ($requestedLogoSize !== false && in_array($requestedLogoSize, [32, 40, 48, 56, 64], true)) {
    $brandLogoSize = $requestedLogoSize;
}
$brandLogoRadii = ['rounded' => '11px', 'square' => '0', 'circle' => '50%'];
$brandLogoPreviewStyle = sprintf(
    'width:%dpx;height:%dpx;flex-basis:%dpx;border-radius:%s;%s',
    $brandLogoSize,
    $brandLogoSize,
    $brandLogoSize,
    $brandLogoRadii[$brandLogoShape],
    $brandLogoPath !== '' ? 'background:transparent;' : ''
);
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

    <?php if ($canManageBranding): ?>
        <section class="settings-card branding-card" aria-labelledby="branding-heading">
            <div class="settings-section-heading">
                <span class="settings-step" aria-hidden="true"><?= $isSuperAdmin ? '02' : '03' ?></span>
                <div>
                    <h2 id="branding-heading"><?= $isSuperAdmin ? 'Platform logo and frame' : 'Company logo and frame' ?></h2>
                    <p><?= $isSuperAdmin ? 'The platform logo and frame apply to all users without a company.' : 'The logo and frame apply to users in ' . e($s['company_name'] ?? 'your company') . '.' ?></p>
                </div>
            </div>

            <form method="POST" action="portal.php?action=settings" enctype="multipart/form-data" class="settings-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="settings_action" value="update_branding">

                <div class="settings-fields">
                    <div class="settings-field settings-field-wide">
                        <label><?= $isSuperAdmin ? 'Platform logo' : 'Company logo' ?></label>
                        <div class="branding-logo-row">
                            <label class="branding-logo-picker" for="brand_logo">
                                <span class="branding-logo-preview" id="branding-logo-preview" style="<?= e($brandLogoPreviewStyle) ?>">
                                    <?php if ($brandLogoPath !== ''): ?>
                                        <img src="<?= e($brandLogoPath) ?>" alt="">
                                    <?php else: ?>
                                        M
                                    <?php endif; ?>
                                </span>
                                <span class="branding-logo-picker-copy">
                                    <strong>Click to upload or change logo</strong>
                                    <small>JPG, PNG, or WebP. Maximum file size: 2 MB.</small>
                                </span>
                                <input
                                    id="brand_logo"
                                    class="branding-file-input"
                                    type="file"
                                    name="brand_logo"
                                    accept="image/jpeg,image/png,image/webp"
                                >
                            </label>
                        </div>
                    </div>

                    <div class="settings-field">
                        <label for="brand_logo_shape">Frame shape</label>
                        <select id="brand_logo_shape" name="brand_logo_shape">
                            <option value="rounded" <?= $brandLogoShape === 'rounded' ? 'selected' : '' ?>>Rounded square</option>
                            <option value="square" <?= $brandLogoShape === 'square' ? 'selected' : '' ?>>Square</option>
                            <option value="circle" <?= $brandLogoShape === 'circle' ? 'selected' : '' ?>>Circle</option>
                        </select>
                    </div>
                    <div class="settings-field">
                        <label for="brand_logo_size">Frame size</label>
                        <select id="brand_logo_size" name="brand_logo_size">
                            <?php foreach ([32, 40, 48, 56, 64] as $logoSize): ?>
                                <option value="<?= $logoSize ?>" <?= $brandLogoSize === $logoSize ? 'selected' : '' ?>>
                                    <?= $logoSize ?> px
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="settings-actions">
                    <button type="submit">Save Branding</button>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($isSuperAdmin): ?>
        <section class="settings-card package-card" aria-labelledby="package-heading">
            <div class="settings-section-heading">
                <span class="settings-step" aria-hidden="true">03</span>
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

<?php if ($canManageBranding): ?>
    <script>
        const brandingPreview = document.getElementById('branding-logo-preview');
        const brandingShape = document.getElementById('brand_logo_shape');
        const brandingSize = document.getElementById('brand_logo_size');
        const brandingFile = document.getElementById('brand_logo');
        let brandingPreviewUrl = null;

        // Apply the selected logo frame shape and size to the live preview.
        function updateBrandingPreview() {
            const radii = { rounded: '11px', square: '0', circle: '50%' };
            const size = Number(brandingSize.value);
            brandingPreview.style.width = `${size}px`;
            brandingPreview.style.height = `${size}px`;
            brandingPreview.style.flexBasis = `${size}px`;
            brandingPreview.style.borderRadius = radii[brandingShape.value] || radii.rounded;
        }

        brandingShape.addEventListener('change', updateBrandingPreview);
        brandingSize.addEventListener('change', updateBrandingPreview);
        // Load a valid selected logo into the live preview.
        brandingFile.addEventListener('change', () => {
            const file = brandingFile.files[0];
            if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                return;
            }

            if (brandingPreviewUrl) {
                URL.revokeObjectURL(brandingPreviewUrl);
            }
            const previewUrl = URL.createObjectURL(file);
            brandingPreviewUrl = previewUrl;
            brandingPreview.style.background = 'transparent';
            let image = brandingPreview.querySelector('img');
            if (!image) {
                image = document.createElement('img');
                image.alt = '';
                brandingPreview.replaceChildren(image);
            }
            // Release the temporary image URL after the preview has loaded or failed.
            const releasePreviewUrl = () => {
                URL.revokeObjectURL(previewUrl);
                if (brandingPreviewUrl === previewUrl) {
                    brandingPreviewUrl = null;
                }
            };
            image.onload = releasePreviewUrl;
            image.onerror = releasePreviewUrl;
            image.src = previewUrl;
        });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>