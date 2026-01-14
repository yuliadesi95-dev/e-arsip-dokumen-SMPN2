<?php
require_once '../config/functions.php';
requireRole('guru');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update profile (nama_lengkap)
    if (isset($_POST['update_profile'])) {
        $nama_lengkap = sanitize($_POST['nama_lengkap'] ?? '');

        $updateQuery = "UPDATE users SET nama_lengkap = :nama WHERE id = :id";
        $stmt = $db->prepare($updateQuery);
        $stmt->bindParam(':nama', $nama_lengkap);
        $stmt->bindParam(':id', $user_id);

        if ($stmt->execute()) {
            $_SESSION['nama_lengkap'] = $nama_lengkap;
            $log = $db->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (:user_id, :aktivitas)");
            $log->bindParam(':user_id', $user_id);
            $log->bindValue(':aktivitas', 'Memperbarui profil pengguna');
            $log->execute();
            showMessage('success', 'Profil berhasil diperbarui.');
        } else {
            showMessage('error', 'Gagal memperbarui profil.');
        }
    }

    // Change password
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // Fetch current hash
        $q = $db->prepare("SELECT password FROM users WHERE id = :id");
        $q->bindParam(':id', $user_id);
        $q->execute();
        $row = $q->fetch(PDO::FETCH_ASSOC);

        if (!$row || !verifyPassword($current, $row['password'])) {
            showMessage('error', 'Password saat ini tidak cocok.');
        } elseif ($new !== $confirm) {
            showMessage('error', 'Konfirmasi password tidak cocok.');
        } elseif (strlen($new) < 6) {
            showMessage('error', 'Password baru minimal 6 karakter.');
        } else {
            $hashed = hashPassword($new);
            $up = $db->prepare("UPDATE users SET password = :password WHERE id = :id");
            $up->bindParam(':password', $hashed);
            $up->bindParam(':id', $user_id);
            if ($up->execute()) {
                $log = $db->prepare("INSERT INTO log_aktivitas (user_id, aktivitas) VALUES (:user_id, :aktivitas)");
                $log->bindParam(':user_id', $user_id);
                $log->bindValue(':aktivitas', 'Mengubah password akun');
                $log->execute();
                showMessage('success', 'Password berhasil diperbarui.');
            } else {
                showMessage('error', 'Gagal memperbarui password.');
            }
        }
    }
}

// Load user data
$stmt = $db->prepare("SELECT id, username, nama_lengkap, role, status, created_at FROM users WHERE id = :id LIMIT 1");
$stmt->bindParam(':id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Profil Saya</h1>
                <p>Kelola informasi akun Anda</p>
            </div>

            <?php displayMessage(); ?>

            <div class="content-card grid-2">
                <div>
                    <h3>Informasi Akun</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="nama_lengkap">Nama Lengkap</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" required
                                   value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>">
                        </div>

                        <div class="form-group">
                            <label>Role</label>
                            <input type="text" value="<?php echo ucfirst($user['role']); ?>" readonly>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn-primary">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>

                <div>
                    <h3>Ubah Password</h3>
                    <form method="POST">
                        <div class="form-group">
                            <label for="current_password">Password Saat Ini</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>

                        <div class="form-group">
                            <label for="new_password">Password Baru</label>
                            <input type="password" id="new_password" name="new_password" required>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Konfirmasi Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="change_password" class="btn-primary">Ubah Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <?php include '../includes/footer.php'; ?>
    <style>
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
    .form-group { margin-bottom: 12px; }
    .form-group label { display:block; margin-bottom:6px; font-weight:600; }
    .form-group input { width:100%; padding:8px; border:1px solid #ddd; border-radius:6px; }
    .form-actions { margin-top:12px; }
    </style>
</body>
</html>
