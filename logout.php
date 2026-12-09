<?php
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/auth.php';

rememberMeRevokeCurrent($db);

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $sessionCookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $sessionCookie['path'] ?: '/',
        'domain' => $sessionCookie['domain'],
        'secure' => $sessionCookie['secure'],
        'httponly' => $sessionCookie['httponly'],
        'samesite' => $sessionCookie['samesite'] ?? 'Lax',
    ]);
}

session_destroy();

header('Location: form.php');
exit;
?>
