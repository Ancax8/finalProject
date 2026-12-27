<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (($_SESSION['user_id'] ?? null) === 'dev') {
    unset(
        $_SESSION['user_id'],
        $_SESSION['id_role'],
        $_SESSION['role_name'],
        $_SESSION['username'],
        $_SESSION['nama'],
        $_SESSION['gambar']
    );
}

if (!defined('DEVELOPMENT_MODE')) {
    define('DEVELOPMENT_MODE', false);
}

if (!defined('REMEMBER_COOKIE_NAME')) {
    define('REMEMBER_COOKIE_NAME', 'remember_me');
}

require_once __DIR__ . '/classes/Auth.php';

function authService(): Auth
{
    static $auth = null;
    if (!$auth instanceof Auth) {
        $auth = new Auth($GLOBALS['db'] ?? null);
    }
    return $auth;
}

// Keep the existing function names available to page and action entry points.
function rememberCookieIsSecure(): bool
{
    return authService()->rememberCookieIsSecure();
}

function rememberCookieOptions(int $expires): array
{
    return authService()->rememberCookieOptions($expires);
}

function rememberCookieClear(): void
{
    authService()->clearRememberCookie();
}

function rememberTokenHashFromCookie(): ?string
{
    return authService()->rememberTokenHashFromCookie();
}

function rememberMeRevokeCurrent(mysqli $db): void
{
    authService()->revokeRememberMe($db);
}

function rememberMeIssue(mysqli $db, int $idUser): bool
{
    return authService()->issueRememberMe($db, $idUser);
}

function rememberMeSetUserSession(array $user): void
{
    authService()->setUserSession($user);
}

function rememberMeRestoreSession(): bool
{
    return authService()->restoreRememberSession();
}

function dashboardUrlForRole(int $roleId): ?string
{
    return authService()->dashboardUrlForRole($roleId);
}

function wajibLogin(array $roleDiizinkan): void
{
    authService()->requireLogin($roleDiizinkan);
}
