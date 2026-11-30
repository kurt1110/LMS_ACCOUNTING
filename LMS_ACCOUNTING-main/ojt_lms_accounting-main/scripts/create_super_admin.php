<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/db.php';

// Read one response from the command line, supporting readline and standard input.
function ask(string $prompt): string
{
    if (function_exists('readline')) {
        $answer = readline($prompt);
    } else {
        fwrite(STDOUT, $prompt);
        $answer = fgets(STDIN);
    }

    return rtrim((string)$answer, "\r\n");
}

$existingAdmin = $pdo->query("
    SELECT COUNT(*)
    FROM users u
    JOIN roles r ON r.id = u.role_id
    WHERE r.name = 'Super Admin'
")->fetchColumn();

if ((int)$existingAdmin > 0) {
    fwrite(STDERR, "A Super Admin account already exists; no account was created.\n");
    exit(1);
}

$fullName = trim(ask('Super Admin full name: '));
$email = filter_var(trim(ask('Super Admin email: ')), FILTER_VALIDATE_EMAIL);
$password = ask('Password (input is visible in this terminal): ');
$passwordConfirmation = ask('Confirm password: ');

if ($fullName === '' || !$email) {
    fwrite(STDERR, "Enter a name and a valid email address.\n");
    exit(1);
}

if (
    strlen($password) < 8
    || !preg_match('/[A-Za-z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[^A-Za-z0-9]/', $password)
) {
    fwrite(STDERR, "Password must be at least 8 characters and include a letter, a number, and a special character.\n");
    exit(1);
}

if (!hash_equals($password, $passwordConfirmation)) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

$roleStmt = $pdo->prepare("SELECT id FROM roles WHERE name = ? LIMIT 1");
$roleStmt->execute(['Super Admin']);
$roleId = $roleStmt->fetchColumn();

if (!$roleId) {
    fwrite(STDERR, "Super Admin role is missing. Import database/schema.sql first.\n");
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    throw new RuntimeException('Could not securely hash the password.');
}

$pdo->beginTransaction();
try {
    $userStmt = $pdo->prepare("
        INSERT INTO users (role_id, client_id, full_name, email, password_hash)
        VALUES (?, NULL, ?, ?, ?)
    ");
    $userStmt->execute([(int)$roleId, $fullName, $email, $passwordHash]);
    $userId = (int)$pdo->lastInsertId();

    $auditStmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, client_id, action, target_table, record_id, details, ip_address)
        VALUES (?, NULL, 'CREATE', 'users', ?, 'Created initial Super Admin using CLI setup', '127.0.0.1')
    ");
    $auditStmt->execute([$userId, $userId]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $e;
}

fwrite(STDOUT, "Super Admin account created successfully.\n");
