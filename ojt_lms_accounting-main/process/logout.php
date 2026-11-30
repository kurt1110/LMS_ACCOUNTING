<?php
requireAuth($pdo);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('405 Method Not Allowed');
}

verifyCsrf(postString('csrf_token', '', false));
logAudit($pdo, (int)$_SESSION['user_id'], 'LOGOUT', 'users', (int)$_SESSION['user_id'], 'User logged out');

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: portal.php?page=login');
exit;