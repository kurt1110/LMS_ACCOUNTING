<?php
requireAuth($pdo, 'manage_modules'); // Super Admin (iSynergies) only

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=clients');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

$mode    = postString('mode');
$package = postString('availed_package');

if ($package === 'lms_only') {
    $enableLms = 1;
    $enableAcc = 0;
} elseif ($package === 'accounting_only') {
    $enableLms = 0;
    $enableAcc = 1;
} elseif ($package === 'both') {
    $enableLms = 1;
    $enableAcc = 1;
} else {
    setFlash('error', 'Invalid system package selected.');
    header('Location: portal.php?page=clients');
    exit;
}

if ($mode === 'create') {
    $companyName     = postString('company_name');
    $companyAddress  = postString('company_address');
    $companyTin      = postString('company_tin');
    $fiscalYearStart = postString('fiscal_year_start', '01-01');

    if (
        $companyName === ''
        || $companyAddress === ''
        || $companyTin === ''
        || mb_strlen($companyName, 'UTF-8') > 150
        || mb_strlen($companyAddress, 'UTF-8') > 255
        || mb_strlen($companyTin, 'UTF-8') > 50
        || !isValidFiscalYearStart($fiscalYearStart)
    ) {
        setFlash('error', 'Enter a company name (max 150 characters), address (max 255), TIN (max 50), and a valid fiscal year start in MM-DD format.');
        header('Location: portal.php?page=clients');
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO clients (
            company_name, company_address, company_tin,
            fiscal_year_start, default_currency,
            enable_lms, enable_accounting, status
        ) VALUES (?, ?, ?, ?, 'PHP', ?, ?, 'active')
    ");
    $stmt->execute([
        $companyName,
        $companyAddress,
        $companyTin,
        $fiscalYearStart,
        $enableLms,
        $enableAcc,
    ]);

    $newId = (int)$pdo->lastInsertId();
    logAudit(
        $pdo,
        $_SESSION['user_id'],
        'CREATE',
        'clients',
        $newId,
        "Created client '{$companyName}' with package: {$package}"
    );
    setFlash('success', "Client company '{$companyName}' added successfully.");
} elseif ($mode === 'update') {
    $clientId = filter_var(
        postString('client_id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $status = postString('status');

    if ($clientId === false || !in_array($status, ['active', 'inactive'], true)) {
        setFlash('error', 'Select a valid client and status.');
        header('Location: portal.php?page=clients');
        exit;
    }

    $existsStmt = $pdo->prepare("SELECT id FROM clients WHERE id = ? LIMIT 1");
    $existsStmt->execute([$clientId]);
    if (!$existsStmt->fetchColumn()) {
        setFlash('error', 'The selected client company could not be found.');
        header('Location: portal.php?page=clients');
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE clients
        SET enable_lms = ?,
            enable_accounting = ?,
            status = ?
        WHERE id = ?
    ");
    $stmt->execute([$enableLms, $enableAcc, $status, $clientId]);

    logAudit(
        $pdo,
        $_SESSION['user_id'],
        'UPDATE',
        'clients',
        $clientId,
        "Updated client #{$clientId} -> package: {$package}, status: {$status}"
    );
    setFlash('success', 'Client package and status updated successfully.');
} else {
    setFlash('error', 'Invalid action.');
}

header('Location: portal.php?page=clients');
exit;