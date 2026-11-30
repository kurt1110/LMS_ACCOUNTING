<?php
requireAuth($pdo, 'manage_settings');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=settings');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

$isSuperAdmin = ($_SESSION['role_name'] === 'Super Admin');

if (postString('settings_action') === 'update_branding') {
    if (!$isSuperAdmin && ($_SESSION['role_name'] ?? '') !== 'Administrator') {
        http_response_code(403);
        die('403 Forbidden: Only administrators can change branding.');
    }

    $logoShape = postString('brand_logo_shape');
    $logoSize = filter_var(postString('brand_logo_size'), FILTER_VALIDATE_INT);
    if (
        !in_array($logoShape, ['rounded', 'square', 'circle'], true)
        || $logoSize === false
        || !in_array($logoSize, [32, 40, 48, 56, 64], true)
    ) {
        setFlash('error', 'Choose a valid logo frame shape and size.');
        header('Location: portal.php?page=settings');
        exit;
    }

    $clientId = (int)($_SESSION['client_id'] ?? 0);
    if (!$isSuperAdmin && $clientId <= 0) {
        setFlash('error', 'No client company is associated with your account.');
        header('Location: portal.php?page=settings');
        exit;
    }

    $currentSettings = $isSuperAdmin
        ? getSettings($pdo, true)
        : getClientSettings($pdo, $clientId, true);
    if (!$currentSettings) {
        setFlash('error', 'The company settings could not be found.');
        header('Location: portal.php?page=settings');
        exit;
    }
    $currentLogoPath = $currentSettings['brand_logo_path'] ?? '';
    if (
        !is_string($currentLogoPath)
        || !preg_match('#\Auploads/branding/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $currentLogoPath)
    ) {
        $currentLogoPath = '';
    }
    $logoPath = $currentLogoPath;
    $newLogoPath = null;
    $newLogoAbsolutePath = null;
    $logoUpload = $_FILES['brand_logo'] ?? null;

    if (isset($_FILES['brand_logo']) && !is_array($logoUpload)) {
        setFlash('error', 'The platform logo upload was invalid.');
        header('Location: portal.php?page=settings');
        exit;
    }

    if (is_array($logoUpload) && ($logoUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $validatedImage = inspectImageUpload($logoUpload);
        } catch (InvalidArgumentException $e) {
            setFlash('error', $e->getMessage());
            header('Location: portal.php?page=settings');
            exit;
        }

        $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'branding';
        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            error_log('Branding upload directory is missing or not writable.');
            setFlash('error', 'Logo uploads are temporarily unavailable.');
            header('Location: portal.php?page=settings');
            exit;
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $validatedImage['extension'];
        $newLogoAbsolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($validatedImage['tmp_name'], $newLogoAbsolutePath)) {
            setFlash('error', 'The logo could not be saved. Please try again.');
            header('Location: portal.php?page=settings');
            exit;
        }

        $newLogoPath = 'uploads/branding/' . $fileName;
        $logoPath = $newLogoPath;
    }

    try {
        $pdo->beginTransaction();
        if ($isSuperAdmin) {
            $saveSettingStmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
            ");
            foreach ([
                'brand_logo_path' => $logoPath,
                'brand_logo_shape' => $logoShape,
                'brand_logo_size' => (string)$logoSize,
            ] as $key => $value) {
                $saveSettingStmt->execute([$key, $value]);
            }
            logAudit(
                $pdo,
                (int)$_SESSION['user_id'],
                'UPDATE',
                'settings',
                null,
                'Updated global platform logo and frame'
            );
        } else {
            $updateClientBranding = $pdo->prepare("
                UPDATE clients
                SET brand_logo_path = ?, brand_logo_shape = ?, brand_logo_size = ?
                WHERE id = ?
            ");
            $updateClientBranding->execute([$logoPath, $logoShape, $logoSize, $clientId]);
            logAudit(
                $pdo,
                (int)$_SESSION['user_id'],
                'UPDATE',
                'clients',
                $clientId,
                'Updated company logo and frame'
            );
        }
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($newLogoAbsolutePath !== null && is_file($newLogoAbsolutePath)) {
            unlink($newLogoAbsolutePath);
        }
        error_log('Branding update failed: ' . $e->getMessage());
        setFlash('error', 'Logo and frame settings could not be saved. Please try again.');
        header('Location: portal.php?page=settings');
        exit;
    }

    if (
        $newLogoPath !== null
        && preg_match('#\Auploads/branding/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $currentLogoPath)
    ) {
        $oldLogoAbsolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $currentLogoPath);
        if (is_file($oldLogoAbsolutePath) && !unlink($oldLogoAbsolutePath)) {
            error_log('Unable to remove the previous platform logo.');
        }
    }

    setFlash('success', 'Logo and frame settings saved.');
    header('Location: portal.php?page=settings');
    exit;
}

if (postString('settings_action') === 'update_client_modules') {
    if (!$isSuperAdmin) {
        http_response_code(403);
        die('403 Forbidden: Only Super Admin can manage client module access.');
    }

    $clientId = filter_var(
        postString('client_id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $enableLms = filter_var(postString('enable_lms', '0'), FILTER_VALIDATE_INT);
    $enableAccounting = filter_var(postString('enable_accounting', '0'), FILTER_VALIDATE_INT);

    if (
        $clientId === false
        || !in_array($enableLms, [0, 1], true)
        || !in_array($enableAccounting, [0, 1], true)
    ) {
        setFlash('error', 'Please select a valid company and module access setting.');
        header('Location: portal.php?page=settings');
        exit;
    }

    $clientStmt = $pdo->prepare("
        SELECT company_name, enable_lms, enable_accounting
        FROM clients
        WHERE id = ?
        LIMIT 1
    ");
    $clientStmt->execute([$clientId]);
    $client = $clientStmt->fetch();

    if (!$client) {
        setFlash('error', 'The selected client company could not be found.');
        header('Location: portal.php?page=settings');
        exit;
    }

    $pdo->beginTransaction();
    try {
        $updateStmt = $pdo->prepare("
            UPDATE clients
            SET enable_lms = ?, enable_accounting = ?
            WHERE id = ?
        ");
        $updateStmt->execute([$enableLms, $enableAccounting, $clientId]);

        $oldModules = sprintf(
            'LMS %s, Accounting %s',
            (int)$client['enable_lms'] === 1 ? 'enabled' : 'disabled',
            (int)$client['enable_accounting'] === 1 ? 'enabled' : 'disabled'
        );
        $newModules = sprintf(
            'LMS %s, Accounting %s',
            $enableLms === 1 ? 'enabled' : 'disabled',
            $enableAccounting === 1 ? 'enabled' : 'disabled'
        );
        logAudit(
            $pdo,
            (int)$_SESSION['user_id'],
            'UPDATE',
            'clients',
            $clientId,
            "Updated module access for {$client['company_name']}: {$oldModules} -> {$newModules}"
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    setFlash('success', "Module access updated for {$client['company_name']}.");
    header('Location: portal.php?page=settings&client_id=' . $clientId);
    exit;
}

$companyName     = postString('company_name');
$companyAddress  = postString('company_address');
$companyTin      = postString('company_tin');
$fiscalYearStart = postString('fiscal_year_start', '01-01');

if (
    $companyName === ''
    || mb_strlen($companyName, 'UTF-8') > 150
    || mb_strlen($companyAddress, 'UTF-8') > 255
    || mb_strlen($companyTin, 'UTF-8') > 50
    || $companyAddress === ''
    || $companyTin === ''
    || !isValidFiscalYearStart($fiscalYearStart)
) {
    setFlash('error', 'Enter a company name (max 150 characters), address (max 255), TIN (max 50), and a valid fiscal year start in MM-DD format.');
    header('Location: portal.php?page=settings');
    exit;
}

if ($isSuperAdmin) {
    // Super Admin updates ONLY the global vendor (iSynergies) profile
    $allowedKeys = [
        'company_name'      => $companyName,
        'company_address'   => $companyAddress,
        'company_tin'       => $companyTin,
        'fiscal_year_start' => $fiscalYearStart,
    ];

    $stmt = $pdo->prepare("
        INSERT INTO settings (setting_key, setting_value)
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
    ");

    foreach ($allowedKeys as $key => $val) {
        $stmt->execute([$key, $val]);
    }

    logAudit($pdo, $_SESSION['user_id'], 'UPDATE', 'settings', null, 'Updated platform/vendor settings');
} else {
    // Client Admin updates ONLY their own row in the clients table (packages remain locked to Super Admin)
    $clientId = (int)($_SESSION['client_id'] ?? 0);
    if ($clientId <= 0) {
        setFlash('error', 'No client company is associated with your account.');
        header('Location: portal.php?page=settings');
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE clients
        SET company_name = ?,
            company_address = ?,
            company_tin = ?,
            fiscal_year_start = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $companyName,
        $companyAddress,
        $companyTin,
        $fiscalYearStart,
        $clientId,
    ]);

    logAudit(
        $pdo,
        $_SESSION['user_id'],
        'UPDATE',
        'clients',
        $clientId,
        "Updated company settings for client #{$clientId} ({$companyName})"
    );
}

setFlash('success', 'Settings saved successfully.');
header('Location: portal.php?page=settings');
exit;