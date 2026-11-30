<?php
requireAuth($pdo, 'manage_modules'); // Super Admin (iSynergies) only
require_once __DIR__ . '/../includes/header.php';

$clients = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM users u WHERE u.client_id = c.id) AS user_count
    FROM clients c
    ORDER BY c.id DESC
")->fetchAll();
?>

<div class="clients-page">
    <header class="clients-heading">
        <span class="clients-mark" aria-hidden="true">C</span>
        <div>
            <p class="clients-eyebrow">Organization management</p>
            <h1>Client Companies</h1>
            <p class="clients-intro">Register organizations and manage their package access.</p>
        </div>
    </header>

    <section class="card client-create-card" aria-labelledby="create-client-heading">
        <div class="client-section-heading">
            <div>
                <h2 id="create-client-heading">Register a company</h2>
                <p>Add the organization profile and choose its initial package.</p>
            </div>
        </div>
        <form method="POST" action="portal.php?action=client_save" class="client-create-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="mode" value="create">

            <div class="client-fields">
                <div class="client-field">
                    <label for="company_name">Company Name</label>
                    <input id="company_name" type="text" name="company_name" maxlength="150" required>
                </div>

                <div class="client-field">
                    <label for="company_tin">Company TIN</label>
                    <input id="company_tin" type="text" name="company_tin" maxlength="50" required>
                </div>

                <div class="client-field client-field-wide">
                    <label for="company_address">Company Address</label>
                    <input id="company_address" type="text" name="company_address" maxlength="255" required>
                </div>

                <div class="client-field">
                    <label for="fiscal_year_start">Fiscal Year Start (MM-DD)</label>
                    <input id="fiscal_year_start" type="text" name="fiscal_year_start" value="01-01" inputmode="numeric" pattern="[0-9]{2}-[0-9]{2}" maxlength="5" title="Use MM-DD format, for example 01-01." required>
                </div>

                <div class="client-field">
                    <label for="availed_package">Availed System Package</label>
                    <select id="availed_package" name="availed_package" required>
                        <option value="lms_only">LMS Only</option>
                        <option value="accounting_only">Accounting Only</option>
                        <option value="both" selected>Both (LMS + Accounting Integrated)</option>
                    </select>
                </div>
            </div>

            <div class="client-form-actions">
                <button type="submit">Add Client Company</button>
            </div>
        </form>
    </section>

    <section class="card client-list-card" aria-labelledby="client-list-heading">
        <div class="client-section-heading">
            <div>
                <h2 id="client-list-heading">Registered companies</h2>
                <p>Review organization details and update package or account status.</p>
            </div>
            <span class="client-count"><?= count($clients) ?> total</span>
        </div>

        <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Company Name</th>
                <th>TIN</th>
                <th>Users</th>
                <th>Current Package</th>
                <th>Status</th>
                <th>Manage Package &amp; Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($clients)): ?>
                <tr>
                    <td class="client-empty" colspan="7">No client companies registered yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($clients as $c): ?>
                    <?php
                    $lmsOn = (int)$c['enable_lms'] === 1;
                    $accOn = (int)$c['enable_accounting'] === 1;

                    if ($lmsOn && $accOn) {
                        $pkgValue = 'both';
                        $pkgLabel = 'LMS + Accounting';
                    } elseif ($lmsOn) {
                        $pkgValue = 'lms_only';
                        $pkgLabel = 'LMS Only';
                    } else {
                        $pkgValue = 'accounting_only';
                        $pkgLabel = 'Accounting Only';
                    }
                    ?>
                    <tr>
                        <td>#<?= (int)$c['id'] ?></td>
                        <td>
                            <strong><?= e($c['company_name']) ?></strong><br>
                            <small class="client-address"><?= e($c['company_address']) ?></small>
                        </td>
                        <td><?= e($c['company_tin']) ?></td>
                        <td><?= (int)$c['user_count'] ?></td>
                        <td><span class="badge"><?= $pkgLabel ?></span></td>
                        <td>
                            <span class="client-status <?= $c['status'] === 'active' ? 'is-active' : 'is-inactive' ?>">
                                <?= e($c['status']) ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="portal.php?action=client_save" class="inline-form client-update-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="mode" value="update">
                                <input type="hidden" name="client_id" value="<?= (int)$c['id'] ?>">

                                <select name="availed_package" required>
                                    <option value="lms_only" <?= $pkgValue === 'lms_only' ? 'selected' : '' ?>>LMS Only</option>
                                    <option value="accounting_only" <?= $pkgValue === 'accounting_only' ? 'selected' : '' ?>>Accounting Only</option>
                                    <option value="both" <?= $pkgValue === 'both' ? 'selected' : '' ?>>Both (LMS + Acc)</option>
                                </select>

                                <select name="status" required>
                                    <option value="active" <?= $c['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="inactive" <?= $c['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                </select>

                                <button type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        </table>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>