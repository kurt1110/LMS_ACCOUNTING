<?php
requireAuth($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=account');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

$userId = (int)$_SESSION['user_id'];
$fullName = postString('full_name');
$email = filter_var(postString('email'), FILTER_VALIDATE_EMAIL);

if (
    $fullName === ''
    || mb_strlen($fullName, 'UTF-8') > 100
    || !$email
    || mb_strlen($email, 'UTF-8') > 120
) {
    setFlash('error', 'Enter a name of up to 100 characters and a valid email address of up to 120 characters.');
    header('Location: portal.php?page=account');
    exit;
}

$accountStmt = $pdo->prepare("
    SELECT full_name, email, profile_picture
    FROM users
    WHERE id = ?
    LIMIT 1
");
$accountStmt->execute([$userId]);
$account = $accountStmt->fetch();

if (!$account) {
    http_response_code(404);
    die('Account not found.');
}

$duplicateEmailStmt = $pdo->prepare("
    SELECT id
    FROM users
    WHERE email = ? AND id <> ?
    LIMIT 1
");
$duplicateEmailStmt->execute([$email, $userId]);
if ($duplicateEmailStmt->fetchColumn()) {
    setFlash('error', 'That email address is already in use.');
    header('Location: portal.php?page=account');
    exit;
}

$profilePicture = $account['profile_picture'];
$newPicturePath = null;
$newPictureAbsolutePath = null;
$upload = $_FILES['profile_picture'] ?? null;

if (is_array($upload)) {
    $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($uploadError !== UPLOAD_ERR_NO_FILE) {
        try {
            $validatedImage = inspectImageUpload($upload);
        } catch (InvalidArgumentException $e) {
            setFlash('error', $e->getMessage());
            header('Location: portal.php?page=account');
            exit;
        }

        $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
            . DIRECTORY_SEPARATOR . 'profile-pictures';
        if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
            error_log('Profile picture upload directory is missing or not writable.');
            setFlash('error', 'Profile picture uploads are temporarily unavailable.');
            header('Location: portal.php?page=account');
            exit;
        }

        $fileName = bin2hex(random_bytes(16)) . '.' . $validatedImage['extension'];
        $newPictureAbsolutePath = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($validatedImage['tmp_name'], $newPictureAbsolutePath)) {
            setFlash('error', 'The profile picture could not be saved. Please try again.');
            header('Location: portal.php?page=account');
            exit;
        }

        $newPicturePath = 'uploads/profile-pictures/' . $fileName;
        $profilePicture = $newPicturePath;
    }
}

try {
    $pdo->beginTransaction();
    $updateStmt = $pdo->prepare("
        UPDATE users
        SET full_name = ?, email = ?, profile_picture = ?
        WHERE id = ?
    ");
    $updateStmt->execute([$fullName, $email, $profilePicture, $userId]);
    logAudit($pdo, $userId, 'UPDATE', 'users', $userId, 'Updated own account profile');
    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newPictureAbsolutePath !== null && is_file($newPictureAbsolutePath)) {
        unlink($newPictureAbsolutePath);
    }
    error_log('Account profile update failed: ' . $e->getMessage());
    setFlash('error', 'Your account settings could not be saved. Please try again.');
    header('Location: portal.php?page=account');
    exit;
}

if (
    $newPicturePath !== null
    && is_string($account['profile_picture'])
    && preg_match('#\Auploads/profile-pictures/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $account['profile_picture'])
) {
    $oldPictureAbsolutePath = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $account['profile_picture']);
    if (is_file($oldPictureAbsolutePath) && !unlink($oldPictureAbsolutePath)) {
        error_log('Unable to remove the previous account profile picture.');
    }
}

$_SESSION['full_name'] = $fullName;
$_SESSION['email'] = $email;
$_SESSION['profile_picture'] = $profilePicture;
setFlash('success', 'Your account settings have been updated.');
header('Location: portal.php?page=account');
exit;
