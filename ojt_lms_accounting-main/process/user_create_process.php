<?php
requireAuth($pdo, 'manage_users');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=users');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

$isSuperAdmin = ($_SESSION['role_name'] === 'Super Admin');

$fullName = postString('full_name');
$email    = filter_var(postString('email'), FILTER_VALIDATE_EMAIL);
$password = postString('password', '', false);
$roleId   = filter_var(
    postString('role_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if (
    $fullName === ''
    || mb_strlen($fullName, 'UTF-8') > 100
    || !$email
    || mb_strlen($email, 'UTF-8') > 120
    || strlen($password) < 8
    || $roleId === false
) {
    setFlash('error', 'Please fill out all required fields properly (password min 8 chars).');
    header('Location: portal.php?page=users');
    exit;
}

if (
    !preg_match('/[A-Za-z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^A-Za-z0-9]/', $password)
) {
    setFlash('error', 'Password must be at least 8 characters and include a letter, a number, and a special character.');
    header('Location: portal.php?page=users');
    exit;
}

// Verify the requested role exists
$roleStmt = $pdo->prepare("SELECT name FROM roles WHERE id = ?");
$roleStmt->execute([$roleId]);
$targetRoleName = $roleStmt->fetchColumn();

if (!$targetRoleName) {
    setFlash('error', 'Invalid role selected.');
    header('Location: portal.php?page=users');
    exit;
}

// SERVER-SIDE PRIVILEGE ESCALATION GUARD
if (!$isSuperAdmin && $targetRoleName === 'Super Admin') {
    logAudit(
        $pdo, $_SESSION['user_id'], 'SECURITY_BLOCKED', 'users', null,
        "Blocked attempt by {$_SESSION['role_name']} to create a Super Admin account ({$email})"
    );
    http_response_code(403);
    die('403 Forbidden: Only Super Admin (iSynergies) can create Super Admin accounts.');
}

// ===== START OF CHANGED PART 1: DETERMINE & VALIDATE TARGET CLIENT =====
$targetClientId = null;
$targetClient   = null;

if ($targetRoleName === 'Super Admin') {
    // Vendor accounts never belong to a client company
    $targetClientId = null;
} else {
    // Super Admin chooses the client; Client Admin is strictly locked to their own client_id
    if ($isSuperAdmin) {
        $rawClientId = postString('client_id');
        $targetClientId = $rawClientId === ''
            ? null
            : filter_var($rawClientId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    } else {
        $targetClientId = !empty($_SESSION['client_id']) ? (int)$_SESSION['client_id'] : null;
    }

    if ($targetClientId === false || !$targetClientId) {
        setFlash('error', 'Please select a Client Company for this user.');
        header('Location: portal.php?page=users');
        exit;
    }

    $targetClient = getClientSettings($pdo, $targetClientId);
    if (!$targetClient || $targetClient['status'] !== 'active') {
        setFlash('error', 'The selected Client Company is invalid or inactive.');
        header('Location: portal.php?page=users');
        exit;
    }

    // Block creating staff roles for modules the TARGET client did not avail
    if ($targetRoleName === 'Loan Officer' && (int)$targetClient['enable_lms'] !== 1) {
        setFlash('error', "Cannot assign Loan Officer role because {$targetClient['company_name']} did not avail the LMS module.");
        header('Location: portal.php?page=users');
        exit;
    }

    if ($targetRoleName === 'Accountant' && (int)$targetClient['enable_accounting'] !== 1) {
        setFlash('error', "Cannot assign Accountant role because {$targetClient['company_name']} did not avail the Accounting module.");
        header('Location: portal.php?page=users');
        exit;
    }
}
// ===== END OF CHANGED PART 1 =====

// Only Super Admin can set trial flags/expiration
$isTrial = 0;
$expires = null;
if ($isSuperAdmin) {
    $rawIsTrial = postString('is_trial', '0');
    if (!in_array($rawIsTrial, ['0', '1'], true)) {
        setFlash('error', 'Select a valid account type.');
        header('Location: portal.php?page=users');
        exit;
    }
    $isTrial = $rawIsTrial === '1' ? 1 : 0;

    if ($isTrial === 1) {
        $rawExpires = postString('trial_expires_at');
        if ($rawExpires === '') {
            setFlash('error', 'Trial accounts must have an expiration date.');
            header('Location: portal.php?page=users');
            exit;
        }

        $parsedDate = parseLocalDateTime($rawExpires);
        if ($parsedDate === null) {
            setFlash('error', 'Invalid trial expiration date format.');
            header('Location: portal.php?page=users');
            exit;
        }

        if ($parsedDate->getTimestamp() <= time()) {
            setFlash('error', 'Trial expiration date must be in the future.');
            header('Location: portal.php?page=users');
            exit;
        }

        $expires = $parsedDate->format('Y-m-d H:i:s');
    }
}
try {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // ===== START OF CHANGED PART 2: INCLUDE client_id IN INSERT =====
    $stmt = $pdo->prepare("
        INSERT INTO users (role_id, client_id, full_name, email, password_hash, is_trial, trial_expires_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $roleId,
        $targetClientId,
        $fullName,
        $email,
        $hash,
        $isTrial,
        $isTrial ? $expires : null,
    ]);
    // ===== END OF CHANGED PART 2 =====
    $newId = (int)$pdo->lastInsertId();

    $clientNote = $targetClient ? " for client '{$targetClient['company_name']}' (#{$targetClientId})" : ' (iSynergies Vendor)';
    logAudit($pdo, $_SESSION['user_id'], 'CREATE', 'users', $newId, "Created {$targetRoleName}: {$email}{$clientNote}");
    setFlash('success', "User created successfully as {$targetRoleName}.");
} catch (PDOException $e) {
    setFlash('error', 'Could not create user. Email may already exist.');
}

header('Location: portal.php?page=users');
exit;