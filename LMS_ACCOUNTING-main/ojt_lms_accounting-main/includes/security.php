<?php
// includes/security.php

// Start a session and set safer cookie options.
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,      // The cookie ends when the browser closes.
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,   // Prevent JavaScript from reading the cookie.
        'samesite' => 'Lax',  // Help stop unwanted form requests.
    ]);
    session_start();
}

/* =========================================================
1. Safe page text and one-time messages
   ========================================================= */

// Make text safe to show on a page.
function e(?string $val): string {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

// Get text sent by a form, or use the default if it is missing.
function postString(string $key, string $default = '', bool $trim = true): string {
    $value = $_POST[$key] ?? $default;
    if (!is_string($value)) {
        return $default;
    }

    return $trim ? trim($value) : $value;
}

// Check that the fiscal-year start date is a real date in MM-DD format.
function isValidFiscalYearStart(string $value): bool {
    if (!preg_match('/^(\d{2})-(\d{2})$/', $value, $matches)) {
        return false;
    }

    return checkdate((int)$matches[1], (int)$matches[2], 2000);
}

// Read a form date and time; return null if it is not valid.
function parseLocalDateTime(string $value): ?DateTimeImmutable {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
    $errors = DateTimeImmutable::getLastErrors();

    if (
        !$date
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d\TH:i') !== $value
    ) {
        return null;
    }

    return $date;
}

// Check that a password has at least 8 characters, a letter, a number, and a symbol.
function isStrongPassword(string $password): bool {
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[^A-Za-z0-9]/', $password);
}

// Check that an uploaded picture is an allowed type and size.
function inspectImageUpload(array $upload, int $maxBytes = 2097152): array {
    $uploadError = $upload['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK) {
        $message = $uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
            ? 'The image must not exceed 2 MB.'
            : 'The image could not be uploaded. Please try again.';
        throw new InvalidArgumentException($message);
    }

    $temporaryPath = $upload['tmp_name'] ?? '';
    $fileSize = $upload['size'] ?? 0;
    if (
        !is_string($temporaryPath)
        || !is_uploaded_file($temporaryPath)
        || !is_int($fileSize)
        || $fileSize < 1
        || $fileSize > $maxBytes
    ) {
        throw new InvalidArgumentException('Choose a valid image that is no larger than 2 MB.');
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $imageInfo = @getimagesize($temporaryPath);
    $extensionsByMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (
        !is_string($mimeType)
        || !isset($extensionsByMime[$mimeType])
        || !is_array($imageInfo)
        || ($imageInfo['mime'] ?? '') !== $mimeType
        || (int)($imageInfo[0] ?? 0) < 1
        || (int)($imageInfo[1] ?? 0) < 1
        || (int)$imageInfo[0] > 5000
        || (int)$imageInfo[1] > 5000
        || (int)$imageInfo[0] * (int)$imageInfo[1] > 20000000
    ) {
        throw new InvalidArgumentException('Upload a valid JPG, PNG, or WebP image with dimensions up to 5000 by 5000 pixels.');
    }

    return [
        'tmp_name' => $temporaryPath,
        'extension' => $extensionsByMime[$mimeType],
    ];
}

// Save a message to show after the next page loads.
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Get the saved message, then remove it so it only appears once.
function getFlash(): ?array {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* =========================================================
2. Form request checks
   ========================================================= */

// Get the session's form token, creating one if needed.
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Stop the request if its form token is missing or incorrect.
function verifyCsrf(?string $token): void {
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('403 Security Error: Invalid or missing CSRF token. Please go back and refresh.');
    }
}

/* =========================================================
3. Trial and permission checks
   ========================================================= */

// Check that a trial account has not expired.
function verifyTrialAccount(array $user): bool {
    if ((int)($user['is_trial'] ?? 0) === 0) {
        return true; // Non-trial accounts do not expire here.
    }
    if (empty($user['trial_expires_at'])) {
        return false; // A trial needs an expiration date.
    }
    return strtotime($user['trial_expires_at']) > time();
}

// Check whether the signed-in user's role has a permission.
function hasPermission(PDO $pdo, string $permKey): bool {
    if (empty($_SESSION['role_id'])) {
        return false;
    }

    // Keep permissions for this page so the database is not queried again.
    static $cachedRoleId = null;
    static $cachedPerms = [];

    if ($cachedRoleId !== $_SESSION['role_id']) {
        $stmt = $pdo->prepare("
            SELECT p.perm_key
            FROM role_permissions rp
            JOIN permissions p ON rp.permission_id = p.id
            WHERE rp.role_id = ?
        ");
        $stmt->execute([$_SESSION['role_id']]);
        $cachedPerms = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $cachedRoleId = $_SESSION['role_id'];
    }

    return in_array($permKey, $cachedPerms, true);
}

// Check sign-in, account status, and access before showing a protected page.
function requireAuth(PDO $pdo, ?string $requiredPermission = null): void {
    $configuredTimeout = filter_var($_ENV['SESSION_TIMEOUT'] ?? 1800, FILTER_VALIDATE_INT);
    $timeout = ($configuredTimeout !== false && $configuredTimeout > 0) ? $configuredTimeout : 1800;

    // Make sure the user is signed in.
    if (empty($_SESSION['user_id'])) {
        header('Location: portal.php?page=login');
        exit;
    }

    // Sign out the user if the session has been idle too long.
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        session_start();
        setFlash('error', 'Your session expired due to inactivity. Please log in again.');
        header('Location: portal.php?page=login');
        exit;
    }
    $_SESSION['last_activity'] = time();

    // Check that the user's account, company, and trial are still active.
    $stmt = $pdo->prepare("
        SELECT u.status, u.is_trial, u.trial_expires_at, u.client_id,
               u.full_name, u.email, u.profile_picture,
               r.name AS role_name, c.status AS client_status
        FROM users u
        JOIN roles r ON u.role_id = r.id
        LEFT JOIN clients c ON u.client_id = c.id
        WHERE u.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    $clientInactive = ($user && $user['role_name'] !== 'Super Admin')
        && (empty($user['client_id']) || $user['client_status'] !== 'active');

    if (!$user || $user['status'] !== 'active' || !verifyTrialAccount($user) || $clientInactive) {
        session_unset();
        session_destroy();
        session_start();
        setFlash('error', 'Your account or company subscription is inactive, or your trial period has expired.');
        header('Location: portal.php?page=login');
        exit;
    }
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['profile_picture'] = $user['profile_picture'];
    // Check that the user has the permission needed for this page.
    if ($requiredPermission !== null && !hasPermission($pdo, $requiredPermission)) {
        http_response_code(403);
        die('403 Forbidden: You do not have permission to access this page.');
    }
}

/* =========================================================
4. Activity records and attempt limits
   ========================================================= */

// Save an activity record, finding the user's company if needed.
function logAudit(
    PDO $pdo,
    ?int $userId,
    string $action,
    ?string $table = null,
    ?int $recordId = null,
    string $details = '',
    ?int $clientId = null
): void {
    // Find the user's company from the session or database.
    if ($clientId === null && $userId !== null) {
        if (isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === $userId && array_key_exists('client_id', $_SESSION)) {
            $clientId = !empty($_SESSION['client_id']) ? (int)$_SESSION['client_id'] : null;
        } else {
            $cStmt = $pdo->prepare("SELECT client_id FROM users WHERE id = ? LIMIT 1");
            $cStmt->execute([$userId]);
            $fetchedClientId = $cStmt->fetchColumn();
            $clientId = $fetchedClientId ? (int)$fetchedClientId : null;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO audit_logs (user_id, client_id, action, target_table, record_id, details, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $clientId,
        $action,
        $table,
        $recordId,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
    ]);
}

// Return true if the action is still within its allowed attempt limit.
function checkRateLimit(
    PDO $pdo,
    string $identifier,
    string $action,
    int $maxAttempts = 5,
    int $windowSeconds = 300
): bool {
    $cutoff = date('Y-m-d H:i:s', time() - $windowSeconds);
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM rate_limits
        WHERE identifier = ? AND action = ? AND attempted_at >= ?
    ");
    $stmt->execute([$identifier, $action, $cutoff]);
    return (int)$stmt->fetchColumn() < $maxAttempts;
}

// Save an attempt and delete attempt records older than one day.
function recordRateLimit(PDO $pdo, string $identifier, string $action): void {
    $stmt = $pdo->prepare("INSERT INTO rate_limits (identifier, action) VALUES (?, ?)");
    $stmt->execute([$identifier, $action]);

    $cleanup = $pdo->prepare("
        DELETE FROM rate_limits
        WHERE attempted_at < ?
    ");
    $cleanup->execute([date('Y-m-d H:i:s', time() - 86400)]);
}

/* =========================================================
5. System and company settings
   ========================================================= */

// Get system settings, loading them from the database only when needed.
function getSettings(PDO $pdo, bool $forceRefresh = false): array {
    static $settings = null;
    if ($settings === null || $forceRefresh) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $settings;
}

// Get a company's settings and save them in memory for this page.
function getClientSettings(PDO $pdo, int $clientId, bool $forceRefresh = false): ?array {
    static $cache = [];
    if (!array_key_exists($clientId, $cache) || $forceRefresh) {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
        $stmt->execute([$clientId]);
        $cache[$clientId] = $stmt->fetch() ?: null;
    }
    return $cache[$clientId];
}

// Check whether a company can use the LMS or Accounting module.
function isModuleEnabled(PDO $pdo, string $module): bool {
    if (!in_array($module, ['lms', 'accounting'], true)) {
        return false;
    }

    // Super Admin can always use both modules.
    if (($_SESSION['role_name'] ?? '') === 'Super Admin') {
        return true;
    }

    $clientId = $_SESSION['client_id'] ?? null;
    if (!$clientId) {
        return false;
    }

    $client = getClientSettings($pdo, (int)$clientId);
    if (!$client || $client['status'] !== 'active') {
        return false;
    }

    return (int)($client['enable_' . $module] ?? 0) === 1;
}
// Stop access if the company's plan does not include this module.
function requireModule(PDO $pdo, string $module): void {
    if (!isModuleEnabled($pdo, $module)) {
        http_response_code(403);
        $label = ($module === 'lms') ? 'Loan Management (LMS)' : 'Accounting';
        die("403 Access Denied: The {$label} module is not included in your availed package. Contact iSynergies to upgrade.");
    }
}