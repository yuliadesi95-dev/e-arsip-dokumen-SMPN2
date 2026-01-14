<?php
require_once 'config/functions.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

// Redirect based on role
switch ($_SESSION['role']) {
    case 'admin':
        header("Location: admin/dashboard.php");
        break;
    case 'guru':
        header("Location: guru/dashboard.php");
        break;
    case 'kepsek':
        header("Location: kepsek/dashboard.php");
        break;
    default:
        header("Location: login.php");
        break;
}
exit();
?>