<?php
require_once __DIR__ . '/auth.php';

if (!isset($_SESSION['user_id'], $_SESSION['id_role'])) {
    rememberMeRestoreSession();
}

if (isset($_SESSION['user_id'], $_SESSION['id_role'])) {
    $dashboardUrl = dashboardUrlForRole((int) $_SESSION['id_role']);

    if ($dashboardUrl !== null) {
        header('Location: ' . $dashboardUrl);
        exit;
    }

    header('Location: form.php');
    exit;
}

header('Location: pages/dashboardUser.php');
exit;
