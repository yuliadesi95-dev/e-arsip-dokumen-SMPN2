<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

if (!function_exists('requireRole')) {
    function requireRole($role) {
        requireLogin();
        if ($_SESSION['role'] != $role) {
            header("Location: ../index.php");
            exit();
        }
    }
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($location) {
    header("Location: " . $location);
    exit();
}

function showMessage($type, $message) {
    $_SESSION['message'] = [
        'type' => $type,
        'text' => $message
    ];
}

function displayMessage() {
    if (isset($_SESSION['message'])) {
        $msg = $_SESSION['message'];
        $alertClass = $msg['type'] == 'success' ? 'alert-success' : 'alert-danger';
        
        echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                ' . $msg['text'] . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
        
        unset($_SESSION['message']);
    }
}
?>