<?php
requireAuth($pdo, 'manage_users');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=users');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

if ($_SESSION['role_name'] !== 'Super Admin') {
    http_response_code(403);
    die('403 Forbidden: Only Super Admin (iSynergies) can assign users to client companies.');
}

$userId = filter_var(
    postString('user_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$clientId = filter_var(
    postString('client_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($userId === false || $clientId === false) {
    setFlash('error', 'Please select a valid user and client company.');
    header('Location: portal.php?page=users');
    exit;
}

// Fetch target user and their role
$stmt = $pdo->prepare("
    SELECT u.id, u.email, r.name AS role_name
    FROM users u
    JOIN roles r ON u.role_id = r.id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    setFlash('error', 'User not found.');
    header('Location: portal.php?page=users');
    exit;
}

if ($targetUser['role_name'] === 'Super Admin') {
    setFlash('error', 'Super Admin accounts belong to iSynergies and cannot be assigned to a client company.');
    header('Location: portal.php?page=users');
    exit;
}

// Verify target client exists and is active
$targetClient = getClientSettings($pdo, $clientId);
if (!$targetClient || $targetClient['status'] !== 'active') {
    setFlash('error', 'Selected client company is invalid or inactive.');
    header('Location: portal.php?page=users');
    exit;
}

// Ensure the user's role matches the client's availed package
if ($targetUser['role_name'] === 'Loan Officer' && (int)$targetClient['enable_lms'] !== 1) {
    setFlash('error', "Cannot assign Loan Officer to {$targetClient['company_name']} (LMS module not availed).");
    header('Location: portal.php?page=users');
    exit;
}

if ($targetUser['role_name'] === 'Accountant' && (int)$targetClient['enable_accounting'] !== 1) {
    setFlash('error', "Cannot assign Accountant to {$targetClient['company_name']} (Accounting module not availed).");
    header('Location: portal.php?page=users');
    exit;
}

$update = $pdo->prepare("UPDATE users SET client_id = ? WHERE id = ?");
$update->execute([$clientId, $userId]);

logAudit(
    $pdo,
    $_SESSION['user_id'],
    'UPDATE',
    'users',
    $userId,
    "Assigned {$targetUser['email']} ({$targetUser['role_name']}) to client '{$targetClient['company_name']}' (#{$clientId})"
);

setFlash('success', "Assigned {$targetUser['email']} to {$targetClient['company_name']}.");
header('Location: portal.php?page=users');
exit;