<?php
require_once __DIR__ . '/connect.php';
require_once __DIR__ . '/auth.php';

if (!isset($_SESSION['user_id'], $_SESSION['id_role'])) {
    rememberMeRestoreSession();
}

if (isset($_SESSION['user_id'], $_SESSION['id_role'])) {
    header('Location: ' . dashboardUrlForRole((int) $_SESSION['id_role']));
    exit;
}

header('Location: pages/dashboardUser.php');
exit;
