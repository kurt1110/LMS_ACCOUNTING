<?php
requireAuth($pdo, 'manage_users');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=users');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

if ($_SESSION['role_name'] !== 'Super Admin') {
    http_response_code(403);
    die('403 Forbidden: Only Super Admin (iSynergies) can manage trial accounts.');
}

$userId = filter_var(
    postString('user_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$mode = postString('mode', 'renew');

if ($userId === false) {
    setFlash('error', 'Invalid user selected.');
    header('Location: portal.php?page=users');
    exit;
}

// Verify user exists and is currently a trial account
$stmt = $pdo->prepare("
    SELECT id, email, is_trial
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    setFlash('error', 'User not found.');
    header('Location: portal.php?page=users');
    exit;
}

if ((int)$targetUser['is_trial'] !== 1) {
    setFlash('error', 'This user is already a Standard account.');
    header('Location: portal.php?page=users');
    exit;
}

if ($mode === 'convert_standard') {
    $update = $pdo->prepare("
        UPDATE users
        SET is_trial = 0,
            trial_expires_at = NULL,
            status = 'active'
        WHERE id = ?
    ");
    $update->execute([$userId]);

    logAudit(
        $pdo,
        $_SESSION['user_id'],
        'UPDATE',
        'users',
        $userId,
        "Converted trial account {$targetUser['email']} to a Standard (permanent) account"
    );

    setFlash('success', "{$targetUser['email']} has been converted to a Standard account.");
    header('Location: portal.php?page=users');
    exit;
}

if ($mode === 'renew') {
    $rawExpires = postString('trial_expires_at');
    if ($rawExpires === '') {
        setFlash('error', 'Please choose a new trial expiration date.');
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
        setFlash('error', 'New trial expiration date must be in the future.');
        header('Location: portal.php?page=users');
        exit;
    }

    $newExpires = $parsedDate->format('Y-m-d H:i:s');

    $update = $pdo->prepare("
        UPDATE users
        SET trial_expires_at = ?,
            status = 'active'
        WHERE id = ?
    ");
    $update->execute([$newExpires, $userId]);

    logAudit(
        $pdo,
        $_SESSION['user_id'],
        'UPDATE',
        'users',
        $userId,
        "Renewed trial for {$targetUser['email']} until {$newExpires}"
    );

    setFlash('success', "Trial renewed for {$targetUser['email']} until {$newExpires}.");
    header('Location: portal.php?page=users');
    exit;
}

setFlash('error', 'Invalid trial action.');
header('Location: portal.php?page=users');
exit;