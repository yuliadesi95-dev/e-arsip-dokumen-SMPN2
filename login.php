<?php
require_once 'config/functions.php';

if (isLoggedIn()) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once 'config/database.php';
    
    $database = new Database();
    $db = $database->getConnection();
    
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role']);
    
    $query = "SELECT * FROM users WHERE username = :username AND role = :role AND status = 'active'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':role', $role);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (verifyPassword($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            
            // Log aktivitas
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) 
                        VALUES (:user_id, :aktivitas, :ip)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $user['id']);
            $logStmt->bindValue(':aktivitas', 'Login ke sistem');
            $logStmt->bindValue(':ip', $_SERVER['REMOTE_ADDR']);
            $logStmt->execute();
            
            showMessage('success', 'Login berhasil!');
            
            // Redirect berdasarkan role
            switch ($user['role']) {
                case 'admin':
                    redirect('admin/dashboard.php');
                    break;
                case 'guru':
                    redirect('guru/dashboard.php');
                    break;
                case 'kepsek':
                    redirect('kepsek/dashboard.php');
                    break;
            }
        } else {
            showMessage('error', 'Password salah!');
        }
    } else {
        showMessage('error', 'Username tidak ditemukan!');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Arsip SMPN 2 Kualuh Leidong</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <img src="assets/images/logo.png" alt="Logo Sekolah" class="logo">
                <h1>E-Arsip</h1>
                <p>SMP Negeri 2 Kualuh Leidong</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required 
                           placeholder="Masukkan username">
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required 
                           placeholder="Masukkan password">
                </div>
                
                <div class="form-group">
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="">Pilih Role</option>
                        <option value="admin">Admin</option>
                        <option value="guru">Guru</option>
                        <option value="kepsek">Kepala Sekolah</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-login">Login</button>
            </form>
        </div>
    </div>
</body>
</html>s