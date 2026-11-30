<?php
requireAuth($pdo, 'manage_users');
require_once __DIR__ . '/../includes/header.php';

$isSuperAdmin = ($_SESSION['role_name'] === 'Super Admin');

$lmsEnabled = isModuleEnabled($pdo, 'lms');
$accEnabled = isModuleEnabled($pdo, 'accounting');

// Build a list of roles to hide based on user level & active modules
$excludedRoles = [];
if (!$isSuperAdmin) {
    $excludedRoles[] = 'Super Admin';
}
if (!$lmsEnabled) {
    $excludedRoles[] = 'Loan Officer';
}
if (!$accEnabled) {
    $excludedRoles[] = 'Accountant';
}

// Fetch only the roles allowed for the current user and availed package
if (empty($excludedRoles)) {
    $roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();
} else {
    $placeholders = implode(',', array_fill(0, count($excludedRoles), '?'));
    $stmt = $pdo->prepare("SELECT * FROM roles WHERE name NOT IN ($placeholders) ORDER BY id");
    $stmt->execute($excludedRoles);
    $roles = $stmt->fetchAll();
}

// Fetch active clients for Super Admin's assignment dropdown
$clients = [];
if ($isSuperAdmin) {
    $clients = $pdo->query("
        SELECT id, company_name, enable_lms, enable_accounting
        FROM clients
        WHERE status = 'active'
        ORDER BY company_name ASC
    ")->fetchAll();
}

// Fetch user list (Super Admin sees everyone + client name; Client Admin sees ONLY their own client's staff)
if ($isSuperAdmin) {
    $users = $pdo->query("
        SELECT u.*, r.name AS role_name, c.company_name AS client_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        LEFT JOIN clients c ON u.client_id = c.id
        ORDER BY u.id DESC
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT u.*, r.name AS role_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        WHERE r.name != 'Super Admin'
          AND u.client_id = ?
        ORDER BY u.id DESC
    ");
    $stmt->execute([(int)$_SESSION['client_id']]);
    $users = $stmt->fetchAll();
}
?>

<div class="users-page">
    <header class="users-heading">
        <span class="users-mark" aria-hidden="true">U</span>
        <div>
            <p class="users-eyebrow">Access management</p>
            <h1>Users &amp; Roles</h1>
            <p class="users-intro">Create accounts, assign access, and manage account status.</p>
        </div>
    </header>

    <section class="card user-create-card" aria-labelledby="create-user-heading">
        <div class="user-section-heading">
            <div>
                <h2 id="create-user-heading">Register a user</h2>
                <p>Add a user and assign their organization and role.</p>
            </div>
        </div>

        <form method="POST" action="portal.php?action=user_create" class="user-create-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="user-fields">
                <div class="user-field">
                    <label for="new_full_name">Full Name</label>
                    <input id="new_full_name" type="text" name="full_name" required>
                </div>

                <div class="user-field">
                    <label for="new_email">Email</label>
                    <input id="new_email" type="email" name="email" required>
                </div>

                <div class="user-field">
                    <label for="new_password">Password (at least 8 characters)</label>
                    <div class="user-password-wrapper">
                        <input
                            id="new_password"
                            type="password"
                            name="password"
                            minlength="8"
                            pattern="(?=.*[A-Za-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}"
                            title="Use at least 8 characters, including a letter, a number, and a special character."
                            required
                        >
                        <button type="button" class="user-password-toggle" id="toggleNewPassword" aria-label="Show password" aria-controls="new_password">
                            <svg id="newPasswordEyeIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                    <small>Use at least 8 characters with a letter, a number, and a special character.</small>
                </div>

                <div class="user-field">
                    <label for="new_role_id">Role</label>
                    <select id="new_role_id" name="role_id" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($isSuperAdmin): ?>
                    <div class="user-field user-field-wide">
                        <label for="new_client_id">Assign to Client Company</label>
                        <select id="new_client_id" name="client_id">
                            <option value="">-- iSynergies (Vendor / Super Admin Only) --</option>
                            <?php foreach ($clients as $c): ?>
                                <?php
                                if ($c['enable_lms'] && $c['enable_accounting']) {
                                    $pkgLabel = 'LMS + Accounting';
                                } elseif ($c['enable_lms']) {
                                    $pkgLabel = 'LMS Only';
                                } else {
                                    $pkgLabel = 'Accounting Only';
                                }
                                ?>
                                <option value="<?= (int)$c['id'] ?>">
                                    <?= e($c['company_name']) ?> (<?= $pkgLabel ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="user-field">
                        <label for="is_trial">Account Type</label>
                        <select name="is_trial" id="is_trial">
                            <option value="0">Standard Account</option>
                            <option value="1">Trial Account</option>
                        </select>
                    </div>

                    <div class="user-field">
                        <label for="trial_expires_at">Trial Expiration Date</label>
                        <input
                            type="datetime-local"
                            name="trial_expires_at"
                            id="trial_expires_at"
                            min="<?= date('Y-m-d\TH:i') ?>"
                            disabled
                        >
                        <small>Required only for trial accounts.</small>
                    </div>

                    <script>
                        // Initialize trial-date field behavior when the user form is loaded.
                        (function () {
                            const trialSelect = document.getElementById('is_trial');
                            const expiresInput = document.getElementById('trial_expires_at');

                            // Format the current local time for a datetime-local input.
                            function getNowLocalIso() {
                                const now = new Date();
                                now.setSeconds(0, 0);
                                const offsetMs = now.getTimezoneOffset() * 60000;
                                return new Date(now.getTime() - offsetMs).toISOString().slice(0, 16);
                            }

                            // Enable and validate the expiration date only for trial accounts.
                            function syncTrialInput() {
                                const isTrial = trialSelect.value === '1';
                                expiresInput.disabled = !isTrial;
                                expiresInput.required = isTrial;

                                if (isTrial) {
                                    expiresInput.min = getNowLocalIso();
                                } else {
                                    expiresInput.value = '';
                                }
                            }

                            trialSelect.addEventListener('change', syncTrialInput);
                            syncTrialInput();
                        })();
                    </script>
                <?php endif; ?>
            </div>

            <div class="user-form-actions">
                <button type="submit">Create User</button>
            </div>
        </form>
    </section>

    <section class="card user-list-card" aria-labelledby="user-list-heading">
        <div class="user-section-heading">
            <div>
                <h2 id="user-list-heading">Registered users</h2>
                <p>Review user roles, client assignments, and account status.</p>
            </div>
            <span class="user-count"><?= count($users) ?> total</span>
        </div>

        <table class="users-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <?php if ($isSuperAdmin): ?>
                    <th>Client Company</th>
                <?php endif; ?>
                <th>Role</th>
                <th>Account Type</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr>
                    <td class="users-empty" colspan="<?= $isSuperAdmin ? 6 : 5 ?>">No users are registered yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <?php if ($isSuperAdmin): ?>
                        <td>
                            <?php if ($u['role_name'] === 'Super Admin'): ?>
                                <span class="user-tenant-label">iSynergies (Vendor)</span>
                            <?php else: ?>
                                <form method="POST" action="portal.php?action=user_assign_client" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">

                                    <select name="client_id" required>
                                        <option value="">-- Unassigned --</option>
                                        <?php foreach ($clients as $c): ?>
                                            <option value="<?= (int)$c['id'] ?>" <?= (int)$u['client_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                                                <?= e($c['company_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit">Save</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>

                    <td><?= e($u['role_name']) ?></td>
                    <td>
                        <?php if ($u['is_trial']): ?>
                            <?php if (verifyTrialAccount($u)): ?>
                                <span class="account-badge is-trial">Trial until <?= e($u['trial_expires_at']) ?></span>
                                <?php if ($isSuperAdmin): ?>
                                    <form method="POST" action="portal.php?action=user_renew_trial" class="table-action-form" onsubmit="return confirm('Convert this trial user to a permanent Standard account?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <input type="hidden" name="mode" value="convert_standard">
                                        <button type="submit" class="table-button-success">Convert to Standard</button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <strong class="trial-expired account-badge">Trial expired</strong>
                                <?php if ($isSuperAdmin): ?>
                                    <div class="trial-actions">
                                        <form method="POST" action="portal.php?action=user_renew_trial" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="mode" value="renew">

                                            <input
                                                type="datetime-local"
                                                name="trial_expires_at"
                                                min="<?= date('Y-m-d\TH:i') ?>"
                                                value="<?= date('Y-m-d\TH:i', strtotime('+7 days')) ?>"
                                                required
                                            >

                                            <button type="submit">Renew Trial</button>
                                        </form>

                                        <form method="POST" action="portal.php?action=user_renew_trial" class="table-action-form" onsubmit="return confirm('Convert this expired trial user to a permanent Standard account?');">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="mode" value="convert_standard">
                                            <button type="submit" class="table-button-success">Convert to Standard</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="account-badge is-standard">Standard</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="user-status <?= $u['status'] === 'active' ? 'is-active' : 'is-inactive' ?>">
                            <?= e($u['status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        </table>
    </section>
</div>

<script>
    const newPasswordToggle = document.getElementById('toggleNewPassword');
    const newPasswordInput = document.getElementById('new_password');
    const newPasswordEyeIcon = document.getElementById('newPasswordEyeIcon');

    // Toggle visibility of the new-password field and update its accessible label.
    newPasswordToggle.addEventListener('click', () => {
        const isPassword = newPasswordInput.type === 'password';
        newPasswordInput.type = isPassword ? 'text' : 'password';
        newPasswordToggle.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        newPasswordEyeIcon.innerHTML = isPassword
            ? '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>'
            : '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>';
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>