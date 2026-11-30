<?php
requireAuth($pdo, 'view_audit_logs');
require_once __DIR__ . '/../includes/header.php';

$isSuperAdmin = ($_SESSION['role_name'] === 'Super Admin');
$canFilterRole = $isSuperAdmin || $_SESSION['role_name'] === 'Administrator';
$clients = [];
$clientFilter = 'all';
$roleOptions = [];
$roleFilter = 'all';
$startDate = '';
$endDate = '';
$whereClauses = [];
$queryParams = [];
$perPageOptions = [10, 25, 50, 100];
$perPage = 50;

if ($canFilterRole) {
    $requestedPerPage = filter_var(
        $_GET['per_page'] ?? $perPage,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    // Restrict page sizes before inserting the value into the SQL LIMIT.
    if ($requestedPerPage !== false && in_array($requestedPerPage, $perPageOptions, true)) {
        $perPage = $requestedPerPage;
    }
}

if (isset($_GET['start_date']) && is_string($_GET['start_date'])) {
    $candidate = trim($_GET['start_date']);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $candidate) && (strtotime($candidate) !== false)) {
        $startDate = $candidate;
    }
}
if (isset($_GET['end_date']) && is_string($_GET['end_date'])) {
    $candidate = trim($_GET['end_date']);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $candidate) && (strtotime($candidate) !== false)) {
        $endDate = $candidate;
    }
}

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $swappedDate = $startDate;
    $startDate = $endDate;
    $endDate = $swappedDate;
}

if ($startDate !== '') {
    $whereClauses[] = 'DATE(a.created_at) >= ?';
    $queryParams[] = $startDate;
}
if ($endDate !== '') {
    $whereClauses[] = 'DATE(a.created_at) <= ?';
    $queryParams[] = $endDate;
}

if ($isSuperAdmin) {
    // Load clients for Super Admin filter dropdown
    $clients = $pdo->query("
        SELECT id, company_name, enable_lms, enable_accounting
        FROM clients
        ORDER BY company_name ASC
    ")->fetchAll();

    $rawClientFilter = $_GET['client_filter'] ?? 'all';
    if (is_string($rawClientFilter) && $rawClientFilter === 'vendor') {
        $clientFilter = 'vendor';
    } elseif (is_string($rawClientFilter) && ctype_digit($rawClientFilter) && (int)$rawClientFilter > 0) {
        foreach ($clients as $client) {
            if ((int)$client['id'] === (int)$rawClientFilter) {
                $clientFilter = (string)(int)$rawClientFilter;
                break;
            }
        }
    }

    if ($clientFilter === 'vendor') {
        $whereClauses[] = 'a.client_id IS NULL';
    } elseif ($clientFilter !== 'all') {
        $whereClauses[] = 'a.client_id = ?';
        $queryParams[] = (int)$clientFilter;
    }
} else {
    // Client Admin sees ONLY logs belonging to their own client_id
    $clientId = (int)($_SESSION['client_id'] ?? 0);
    if ($clientId > 0) {
        $whereClauses[] = 'a.client_id = ?';
        $queryParams[] = $clientId;
    } else {
        $whereClauses[] = '1 = 0';
    }
}

if ($canFilterRole) {
    $moduleAccess = ['lms' => false, 'accounting' => false];

    if ($isSuperAdmin && $clientFilter === 'vendor') {
        $availableRoleNames = ['Super Admin'];
    } else {
        if ($isSuperAdmin && $clientFilter !== 'all') {
            foreach ($clients as $client) {
                if ((int)$client['id'] === (int)$clientFilter) {
                    $moduleAccess['lms'] = (int)($client['enable_lms'] ?? 0) === 1;
                    $moduleAccess['accounting'] = (int)($client['enable_accounting'] ?? 0) === 1;
                    break;
                }
            }
        } elseif ($isSuperAdmin) {
            foreach ($clients as $client) {
                $moduleAccess['lms'] = $moduleAccess['lms'] || (int)($client['enable_lms'] ?? 0) === 1;
                $moduleAccess['accounting'] = $moduleAccess['accounting'] || (int)($client['enable_accounting'] ?? 0) === 1;
            }
        } else {
            $clientId = (int)($_SESSION['client_id'] ?? 0);
            $client = $clientId > 0 ? getClientSettings($pdo, $clientId) : null;
            $moduleAccess['lms'] = $client && (int)$client['enable_lms'] === 1;
            $moduleAccess['accounting'] = $client && (int)$client['enable_accounting'] === 1;
        }

        $availableRoleNames = ['Administrator', 'Viewer'];
        if ($moduleAccess['lms']) {
            $availableRoleNames[] = 'Loan Officer';
        }
        if ($moduleAccess['accounting']) {
            $availableRoleNames[] = 'Accountant';
        }
        if ($isSuperAdmin && $clientFilter === 'all') {
            $availableRoleNames[] = 'Super Admin';
        }
    }

    $placeholders = implode(', ', array_fill(0, count($availableRoleNames), '?'));
    $roleStmt = $pdo->prepare("
        SELECT id, name
        FROM roles
        WHERE name IN ({$placeholders})
        ORDER BY name ASC
    ");
    $roleStmt->execute($availableRoleNames);
    $roleOptions = $roleStmt->fetchAll();

    $rawRoleFilter = $_GET['role_filter'] ?? 'all';
    if (is_string($rawRoleFilter) && ctype_digit($rawRoleFilter) && (int)$rawRoleFilter > 0) {
        $requestedRoleId = (int)$rawRoleFilter;
        foreach ($roleOptions as $roleOption) {
            if ((int)$roleOption['id'] === $requestedRoleId) {
                $roleFilter = (string)$requestedRoleId;
                $whereClauses[] = 'u.role_id = ?';
                $queryParams[] = $requestedRoleId;
                break;
            }
        }
    }
}

$whereSql = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    {$whereSql}
");
$countStmt->execute($queryParams);
$totalLogs = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalLogs / $perPage));
$requestedPage = filter_var(
    $_GET['log_page'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$logPage = $requestedPage === false ? 1 : min($requestedPage, $totalPages);
$offset = ($logPage - 1) * $perPage;

$logSql = "
    SELECT a.*, u.full_name, r.name AS role_name, c.company_name AS client_name
    FROM audit_logs a
    LEFT JOIN users u ON a.user_id = u.id
    LEFT JOIN roles r ON u.role_id = r.id
    LEFT JOIN clients c ON a.client_id = c.id
    {$whereSql}
    ORDER BY a.created_at DESC, a.id DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$logsStmt = $pdo->prepare($logSql);
$logsStmt->execute($queryParams);
$logs = $logsStmt->fetchAll();
$firstLog = $totalLogs === 0 ? 0 : $offset + 1;
$lastLog = min($offset + $perPage, $totalLogs);
?>

<div class="audit-page">
    <header class="audit-heading">
        <span class="audit-mark" aria-hidden="true">A</span>
        <div>
            <p class="audit-eyebrow">System activity</p>
            <h1>Audit Logs</h1>
            <p class="audit-intro">Review recent actions recorded for your organization.</p>
        </div>
    </header>

    <section class="card audit-card" aria-labelledby="audit-list-heading">
        <div class="audit-toolbar">
            <div class="audit-section-heading">
                <h2 id="audit-list-heading">Recent activity</h2>
                <p>Showing entries <?= $firstLog ?>–<?= $lastLog ?> of <?= $totalLogs ?>. Logout events are included.</p>
            </div>
            <span class="audit-count"><?= count($logs) ?> entries</span>
        </div>

        <form method="GET" action="portal.php" class="audit-filter">
                <input type="hidden" name="page" value="audit_logs">
                <div class="audit-filter-controls">
                    <?php if ($isSuperAdmin): ?>
                        <div class="audit-filter-field">
                            <label for="client_filter">Filter by company</label>
                            <select id="client_filter" name="client_filter">
                                <option value="all" <?= $clientFilter === 'all' ? 'selected' : '' ?>>All Companies &amp; Vendor</option>
                                <option value="vendor" <?= $clientFilter === 'vendor' ? 'selected' : '' ?>>iSynergies (Vendor / System)</option>
                                <?php foreach ($clients as $c): ?>
                                    <option value="<?= (int)$c['id'] ?>" <?= (string)$clientFilter === (string)$c['id'] ? 'selected' : '' ?>>
                                        <?= e($c['company_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="audit-filter-field">
                        <label for="role_filter">Filter by role</label>
                        <select id="role_filter" name="role_filter">
                            <option value="all">All roles</option>
                            <?php foreach ($roleOptions as $role): ?>
                                <option value="<?= (int)$role['id'] ?>" <?= $roleFilter === (string)$role['id'] ? 'selected' : '' ?>>
                                    <?= e($role['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="audit-filter-field">
                        <label for="start_date">Start date</label>
                        <input type="date" id="start_date" name="start_date" value="<?= e($startDate) ?>">
                    </div>
                    <div class="audit-filter-field">
                        <label for="end_date">End date</label>
                        <input type="date" id="end_date" name="end_date" value="<?= e($endDate) ?>" min="<?= e($startDate) ?>">
                    </div>
                    <button type="submit">Apply Filter</button>
                </div>
        </form>

        <table class="audit-table">
        <thead>
            <tr>
                <th>Timestamp</th>
                <?php if ($isSuperAdmin): ?>
                    <th>Client Company</th>
                <?php endif; ?>
                <th>User</th>
                <th>Role</th>
                <th>Action</th>
                <th>Table</th>
                <th>Details</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr>
                    <td class="audit-empty" colspan="<?= $isSuperAdmin ? 8 : 7 ?>">No audit logs found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="audit-timestamp" data-label="Timestamp"><?= e($log['created_at']) ?></td>
                        <?php if ($isSuperAdmin): ?>
                            <td data-label="Client Company"><?= e($log['client_name'] ?? 'iSynergies (Vendor)') ?></td>
                        <?php endif; ?>
                        <td data-label="User"><?= e($log['full_name'] ?? 'Guest / System') ?></td>
                        <td data-label="Role"><?= e($log['role_name'] ?? '—') ?></td>
                        <td data-label="Action"><span class="audit-action"><?= e($log['action']) ?></span></td>
                        <td data-label="Table"><?= e($log['target_table'] ?? '-') ?></td>
                        <td class="audit-details" data-label="Details"><?= e($log['details'] ?? '-') ?></td>
                        <td class="audit-ip" data-label="IP"><?= e($log['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        </table>

        <?php if ($totalPages > 1 || $canFilterRole): ?>
            <?php
            $paginationParams = ['page' => 'audit_logs'];
            if ($isSuperAdmin && $clientFilter !== 'all') {
                $paginationParams['client_filter'] = $clientFilter;
            }
            if ($canFilterRole && $roleFilter !== 'all') {
                $paginationParams['role_filter'] = $roleFilter;
            }
            if ($startDate !== '') {
                $paginationParams['start_date'] = $startDate;
            }
            if ($endDate !== '') {
                $paginationParams['end_date'] = $endDate;
            }
            if ($canFilterRole) {
                $paginationParams['per_page'] = $perPage;
            }
            ?>
            <nav class="audit-pagination" aria-label="Audit log pages">
                <?php if ($canFilterRole): ?>
                    <!-- Place the row-count selector below the table beside the pagination controls. -->
                    <form method="GET" action="portal.php" class="audit-page-size">
                        <?php foreach ($paginationParams as $paramName => $paramValue): ?>
                            <?php if ($paramName !== 'per_page'): ?>
                                <input type="hidden" name="<?= e($paramName) ?>" value="<?= e((string)$paramValue) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <input type="hidden" name="log_page" value="1">
                        <label for="per_page">Rows per page</label>
                        <select id="per_page" name="per_page" data-current-value="<?= $perPage ?>">
                            <?php foreach ($perPageOptions as $pageSize): ?>
                                <option value="<?= $pageSize ?>" <?= $perPage === $pageSize ? 'selected' : '' ?>>
                                    <?= $pageSize ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                <?php endif; ?>
                <?php if ($logPage > 1): ?>
                    <a href="portal.php?<?= e(http_build_query($paginationParams + ['log_page' => $logPage - 1])) ?>">Previous</a>
                <?php else: ?>
                    <span class="is-disabled">Previous</span>
                <?php endif; ?>
                <span>Page <?= $logPage ?> of <?= $totalPages ?></span>
                <?php if ($logPage < $totalPages): ?>
                    <a href="portal.php?<?= e(http_build_query($paginationParams + ['log_page' => $logPage + 1])) ?>">Next</a>
                <?php else: ?>
                    <span class="is-disabled">Next</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
        <p id="audit-update-status" class="audit-update-status" role="status" aria-live="polite"></p>
    </section>
</div>

<?php if ($canFilterRole): ?>
    <script>
        // Update audit results asynchronously when the rows-per-page value changes.
        document.addEventListener('change', async (event) => {
            const select = event.target;
            if (!(select instanceof HTMLSelectElement) || select.id !== 'per_page') {
                return;
            }

            const form = select.form;
            const status = document.getElementById('audit-update-status');
            if (!form) {
                return;
            }

            const requestUrl = `${form.action}?${new URLSearchParams(new FormData(form)).toString()}`;
            const previousValue = select.dataset.currentValue;
            select.disabled = true;
            if (status) {
                status.textContent = 'Updating audit logs...';
            }

            try {
                const response = await fetch(requestUrl, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) {
                    throw new Error(`Audit log request failed with status ${response.status}.`);
                }

                const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
                const nextTable = responseDocument.querySelector('.audit-table');
                const nextPagination = responseDocument.querySelector('.audit-pagination');
                const nextSummary = responseDocument.querySelector('.audit-section-heading p');
                const nextCount = responseDocument.querySelector('.audit-count');
                const currentTable = document.querySelector('.audit-table');
                const currentPagination = document.querySelector('.audit-pagination');
                const currentSummary = document.querySelector('.audit-section-heading p');
                const currentCount = document.querySelector('.audit-count');

                if (!nextTable || !nextPagination || !nextSummary || !nextCount
                    || !currentTable || !currentPagination || !currentSummary || !currentCount) {
                    throw new Error('The audit log response was missing required page content.');
                }

                currentTable.replaceWith(nextTable);
                currentPagination.replaceWith(nextPagination);
                currentSummary.textContent = nextSummary.textContent;
                currentCount.textContent = nextCount.textContent;
                window.history.replaceState(null, '', requestUrl);
                if (status) {
                    status.textContent = '';
                }
            } catch (error) {
                console.error('Unable to update audit logs.', error);
                select.disabled = false;
                select.value = previousValue;
                if (status) {
                    status.textContent = 'Could not update audit logs. Please try again.';
                }
            }
        });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>