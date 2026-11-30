<?php
requireAuth($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=account');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

$currentPassword = postString('current_password', '', false);
$newPassword = postString('new_password', '', false);
$confirmPassword = postString('confirm_password', '', false);

if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
    setFlash('error', 'Fill in all password fields to change your password.');
    header('Location: portal.php?page=account');
    exit;
}

if (!isStrongPassword($newPassword)) {
    setFlash('error', 'New password must be at least 8 characters and include a letter, a number, and a special character.');
    header('Location: portal.php?page=account');
    exit;
}

if ($newPassword !== $confirmPassword) {
    setFlash('error', 'New password and confirmation do not match.');
    header('Location: portal.php?page=account');
    exit;
}

$userId = (int)$_SESSION['user_id'];
$passwordStmt = $pdo->prepare("
    SELECT password_hash
    FROM users
    WHERE id = ?
    LIMIT 1
");
$passwordStmt->execute([$userId]);
$passwordHash = $passwordStmt->fetchColumn();

if (!is_string($passwordHash)) {
    http_response_code(404);
    die('Account not found.');
}

if (!password_verify($currentPassword, $passwordHash)) {
    setFlash('error', 'Current password is incorrect.');
    header('Location: portal.php?page=account');
    exit;
}

if (password_verify($newPassword, $passwordHash)) {
    setFlash('error', 'Choose a new password that is different from your current password.');
    header('Location: portal.php?page=account');
    exit;
}

$newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    $pdo->beginTransaction();
    $updateStmt = $pdo->prepare("
        UPDATE users
        SET password_hash = ?
        WHERE id = ?
    ");
    $updateStmt->execute([$newPasswordHash, $userId]);
    logAudit($pdo, $userId, 'UPDATE', 'users', $userId, 'Changed own account password');
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Account password update failed: ' . $e->getMessage());
    setFlash('error', 'Your password could not be changed. Please try again.');
    header('Location: portal.php?page=account');
    exit;
}

session_regenerate_id(true);
setFlash('success', 'Your password has been changed.');
header('Location: portal.php?page=account');
exit;
