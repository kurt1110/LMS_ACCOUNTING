<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: portal.php?page=login');
    exit;
}

verifyCsrf(postString('csrf_token', '', false));

$email    = filter_var(postString('email'), FILTER_VALIDATE_EMAIL);
$password = postString('password', '', false);
$ip       = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

// Rate limit: max 5 failed attempts in 5 minutes per IP or email
if (!checkRateLimit($pdo, $ip, 'login') || ($email && !checkRateLimit($pdo, $email, 'login'))) {
    setFlash('error', 'Too many failed attempts. Please wait 5 minutes.');
    header('Location: portal.php?page=login');
    exit;
}

if (!$email || $password === '') {
    setFlash('error', 'Please enter both a valid email and password.');
    header('Location: portal.php?page=login');
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.*, r.name AS role_name
    FROM users u
    JOIN roles r ON u.role_id = r.id
    WHERE u.email = ? LIMIT 1
");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
    recordRateLimit($pdo, $ip, 'login');
    recordRateLimit($pdo, $email, 'login');
    logAudit($pdo, null, 'LOGIN_FAILED', 'users', null, "Failed attempt for {$email}");
    setFlash('error', 'Invalid email or password.');
    header('Location: portal.php?page=login');
    exit;
}

// Centralized trial check
if (!verifyTrialAccount($user)) {
    logAudit($pdo, $user['id'], 'LOGIN_BLOCKED_TRIAL', 'users', $user['id'], 'Expired trial account');
    setFlash('error', 'Your trial account has expired. Contact your administrator.');
    header('Location: portal.php?page=login');
    exit;
}

// Prevent session fixation
session_regenerate_id(true);
$_SESSION['user_id']       = $user['id'];
$_SESSION['client_id'] = $user['client_id'] ? (int)$user['client_id'] : null;
$_SESSION['full_name']     = $user['full_name'];
$_SESSION['email']         = $user['email'];
$_SESSION['profile_picture'] = $user['profile_picture'];
$_SESSION['role_id']       = $user['role_id'];
$_SESSION['role_name']     = $user['role_name'];
$_SESSION['last_activity'] = time();

logAudit($pdo, $user['id'], 'LOGIN', 'users', $user['id'], 'User logged in');
header('Location: portal.php?page=dashboard');
exit;