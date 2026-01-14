<?php
session_start();

// Log logout activity if user was logged in
if (isset($_SESSION['user_id'])) {
    require_once '../config/database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) 
                VALUES (:user_id, :aktivitas, :ip)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $logStmt->bindValue(':aktivitas', 'Logout dari sistem');
    $logStmt->bindValue(':ip', $_SERVER['REMOTE_ADDR']);
    $logStmt->execute();
}

// Destroy session
session_destroy();

// Redirect to login page
header("Location: ../login.php");
exit();
?>