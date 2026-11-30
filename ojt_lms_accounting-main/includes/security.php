<?php
// includes/security.php

// Start session safely with hardened cookie flags
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,      // Expires when browser closes
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,   // JavaScript cannot read the session cookie
        'samesite' => 'Lax',  // Helps protect against CSRF
    ]);
    session_start();
}

/* =========================================================
1. XSS ESCAPING & ONE-TIME FLASH MESSAGES
   ========================================================= */

// Always wrap printed variables in e($var) to prevent XSS attacks
function e(?string $val): string {
    return htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8');
}

function postString(string $key, string $default = '', bool $trim = true): string {
    $value = $_POST[$key] ?? $default;
    if (!is_string($value)) {
        return $default;
    }

    return $trim ? trim($value) : $value;
}

function isValidFiscalYearStart(string $value): bool {
    if (!preg_match('/^(\d{2})-(\d{2})$/', $value, $matches)) {
        return false;
    }

    return checkdate((int)$matches[1], (int)$matches[2], 2000);
}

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

// Store a temporary success/error message before redirecting
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Read and immediately delete the temporary message
function getFlash(): ?array {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* =========================================================
2. CSRF PROTECTION (FOR ALL POST FORMS)
   ========================================================= */

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): void {
    if (!$token || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die('403 Security Error: Invalid or missing CSRF token. Please go back and refresh.');
    }
}

/* =========================================================
3. CENTRALIZED TRIAL CHECK & ROLE-BASED ACCESS CONTROL
   ========================================================= */

// Centralized function to verify validity and expiration of trial accounts
function verifyTrialAccount(array $user): bool {
    if ((int)($user['is_trial'] ?? 0) === 0) {
        return true; // Regular non-trial account
    }
    if (empty($user['trial_expires_at'])) {
        return false; // Trial account with no date set is invalid
    }
    return strtotime($user['trial_expires_at']) > time();
}

// Check if the logged-in user's role has a specific permission key
function hasPermission(PDO $pdo, string $permKey): bool {
    if (empty($_SESSION['role_id'])) {
        return false;
    }

    // Cache permissions for the current page load so we only query MySQL once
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

// Master guard: call this at the top of every protected page and process file
function requireAuth(PDO $pdo, ?string $requiredPermission = null): void {
    $configuredTimeout = filter_var($_ENV['SESSION_TIMEOUT'] ?? 1800, FILTER_VALIDATE_INT);
    $timeout = ($configuredTimeout !== false && $configuredTimeout > 0) ? $configuredTimeout : 1800;

    // Check 1: Is the user logged in?
    if (empty($_SESSION['user_id'])) {
        header('Location: portal.php?page=login');
        exit;
    }

    // Check 2: Has the session timed out from inactivity?
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        session_start();
        setFlash('error', 'Your session expired due to inactivity. Please log in again.');
        header('Location: portal.php?page=login');
        exit;
    }
    $_SESSION['last_activity'] = time();

    // ===== START OF CHANGED PART 1 =====
    // Check 3: Is the user AND their client company still active (and trial not expired)?
    $stmt = $pdo->prepare("
        SELECT u.status, u.is_trial, u.trial_expires_at, u.client_id,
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
    // ===== END OF CHANGED PART 1 =====

    // Check 4: Does the user's role have the required permission?
    if ($requiredPermission !== null && !hasPermission($pdo, $requiredPermission)) {
        http_response_code(403);
        die('403 Forbidden: You do not have permission to access this page.');
    }
}

/* =========================================================
4. IMMUTABLE AUDIT LOGS & RATE LIMITING
   ========================================================= */

function logAudit(
    PDO $pdo,
    ?int $userId,
    string $action,
    ?string $table = null,
    ?int $recordId = null,
    string $details = '',
    ?int $clientId = null
): void {
    // Auto-resolve client_id from session (or DB if logging pre-session events like login)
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

// Returns TRUE if allowed, FALSE if rate limit has been reached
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
5. SYSTEM SETTINGS & DYNAMIC MODULE TOGGLES
   ========================================================= */

function getSettings(PDO $pdo, bool $forceRefresh = false): array {
    static $settings = null;
    if ($settings === null || $forceRefresh) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $settings;
}

// ===== START OF CHANGED PART 2 =====
// Fetch a specific client's settings & package row (cached per page load)
function getClientSettings(PDO $pdo, int $clientId, bool $forceRefresh = false): ?array {
    static $cache = [];
    if (!array_key_exists($clientId, $cache) || $forceRefresh) {
        $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ? LIMIT 1");
        $stmt->execute([$clientId]);
        $cache[$clientId] = $stmt->fetch() ?: null;
    }
    return $cache[$clientId];
}

// Usage: isModuleEnabled($pdo, 'lms') or isModuleEnabled($pdo, 'accounting')
function isModuleEnabled(PDO $pdo, string $module): bool {
    if (!in_array($module, ['lms', 'accounting'], true)) {
        return false;
    }

    // Super Admin (iSynergies) always keeps vendor-level access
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
// ===== END OF CHANGED PART 2 =====

// Hard lock: blocks direct URL access if Super Admin did not enable the module
function requireModule(PDO $pdo, string $module): void {
    if (!isModuleEnabled($pdo, $module)) {
        http_response_code(403);
        $label = ($module === 'lms') ? 'Loan Management (LMS)' : 'Accounting';
        die("403 Access Denied: The {$label} module is not included in your availed package. Contact iSynergies to upgrade.");
    }
}