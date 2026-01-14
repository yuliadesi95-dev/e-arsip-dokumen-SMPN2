<?php
require_once '../config/functions.php';
requireRole('admin');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_user'])) {
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        $nama_lengkap = sanitize($_POST['nama_lengkap']);
        $role = sanitize($_POST['role']);
        
        // Check if username exists
        $checkQuery = "SELECT id FROM users WHERE username = :username";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':username', $username);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            showMessage('error', 'Username sudah digunakan!');
        } else {
            $hashedPassword = hashPassword($password);
            
            $insertQuery = "INSERT INTO users (username, password, nama_lengkap, role) 
                           VALUES (:username, :password, :nama, :role)";
            $insertStmt = $db->prepare($insertQuery);
            $insertStmt->bindParam(':username', $username);
            $insertStmt->bindParam(':password', $hashedPassword);
            $insertStmt->bindParam(':nama', $nama_lengkap);
            $insertStmt->bindParam(':role', $role);
            
            if ($insertStmt->execute()) {
                // Log activity
                $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                            VALUES (:user_id, :aktivitas)";
                $logStmt = $db->prepare($logQuery);
                $logStmt->bindParam(':user_id', $_SESSION['user_id']);
                $logStmt->bindValue(':aktivitas', "Menambah pengguna baru: $username ($role)");
                $logStmt->execute();
                
                showMessage('success', 'Pengguna berhasil ditambahkan!');
            } else {
                showMessage('error', 'Gagal menambahkan pengguna!');
            }
        }
    }
    
    if (isset($_POST['update_user'])) {
        $id = $_POST['id'];
        $nama_lengkap = sanitize($_POST['nama_lengkap']);
        $role = sanitize($_POST['role']);
        $status = sanitize($_POST['status']);
        
        $updateQuery = "UPDATE users SET 
                       nama_lengkap = :nama,
                       role = :role,
                       status = :status
                       WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':nama', $nama_lengkap);
        $updateStmt->bindParam(':role', $role);
        $updateStmt->bindParam(':status', $status);
        $updateStmt->bindParam(':id', $id);
        
        if ($updateStmt->execute()) {
            // Log activity
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                        VALUES (:user_id, :aktivitas)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $_SESSION['user_id']);
            $logStmt->bindValue(':aktivitas', "Memperbarui data pengguna ID: $id");
            $logStmt->execute();
            
            showMessage('success', 'Data pengguna berhasil diperbarui!');
        } else {
            showMessage('error', 'Gagal memperbarui data pengguna!');
        }
    }
    
    if (isset($_POST['reset_password'])) {
        $id = $_POST['id'];
        $new_password = "smpn2kualuh123"; // Default password
        $hashedPassword = hashPassword($new_password);
        
        $resetQuery = "UPDATE users SET password = :password WHERE id = :id";
        $resetStmt = $db->prepare($resetQuery);
        $resetStmt->bindParam(':password', $hashedPassword);
        $resetStmt->bindParam(':id', $id);
        
        if ($resetStmt->execute()) {
            // Log activity
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                        VALUES (:user_id, :aktivitas)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $_SESSION['user_id']);
            $logStmt->bindValue(':aktivitas', "Reset password pengguna ID: $id");
            $logStmt->execute();
            
            showMessage('success', 'Password berhasil direset ke default!');
        } else {
            showMessage('error', 'Gagal reset password!');
        }
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Prevent deleting yourself
    if ($id == $_SESSION['user_id']) {
        showMessage('error', 'Tidak dapat menghapus akun sendiri!');
    } else {
        $deleteQuery = "DELETE FROM users WHERE id = :id";
        $deleteStmt = $db->prepare($deleteQuery);
        $deleteStmt->bindParam(':id', $id);
        
        if ($deleteStmt->execute()) {
            // Log activity
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                        VALUES (:user_id, :aktivitas)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $_SESSION['user_id']);
            $logStmt->bindValue(':aktivitas', "Menghapus pengguna ID: $id");
            $logStmt->execute();
            
            showMessage('success', 'Pengguna berhasil dihapus!');
        } else {
            showMessage('error', 'Gagal menghapus pengguna!');
        }
    }
    redirect('users.php');
}

// Get all users
$query = "SELECT * FROM users ORDER BY role, nama_lengkap";
$stmt = $db->query($query);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count by role
$countQuery = "SELECT role, COUNT(*) as total FROM users WHERE status = 'active' GROUP BY role";
$countStmt = $db->query($countQuery);
$roleCounts = $countStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Manajemen Pengguna</h1>
                <p>Kelola data pengguna sistem E-Arsip</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Role Statistics -->
            <div class="stats-grid">
                <?php foreach ($roleCounts as $count): 
                    $colors = [
                        'admin' => '#0EA5E9',
                        'guru' => '#22C55E',
                        'kepsek' => '#8B5CF6'
                    ];
                    $icons = [
                        'admin' => '🛡️',
                        'guru' => '👨‍🏫',
                        'kepsek' => '👨‍💼'
                    ];
                ?>
                <div class="stat-card">
                    <div class="stat-icon" style="background: <?php echo $colors[$count['role']]; ?>;">
                        <?php echo $icons[$count['role']]; ?>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $count['total']; ?></h3>
                        <p><?php echo ucfirst($count['role']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        👥
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count($users); ?></h3>
                        <p>Total Pengguna</p>
                    </div>
                </div>
            </div>
            
            <!-- Add User Button -->
            <div class="content-card">
                <div class="card-header">
                    <h2>Data Pengguna</h2>
                    <button class="btn-primary" onclick="openModal('addUserModal')">
                        + Tambah Pengguna
                    </button>
                </div>
                
                <!-- Users Table -->
                <div class="table-responsive">
                    <table class="data-table" id="usersTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Tanggal Bergabung</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar-small">
                                            <?php echo strtoupper(substr($user['nama_lengkap'], 0, 1)); ?>
                                        </div>
                                        <?php echo $user['username']; ?>
                                    </div>
                                </td>
                                <td><?php echo $user['nama_lengkap']; ?></td>
                                <td>
                                    <span class="badge" style="background: 
                                        <?php echo $user['role'] == 'admin' ? '#0EA5E9' : 
                                               ($user['role'] == 'guru' ? '#22C55E' : '#8B5CF6'); ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge" style="background: 
                                        <?php echo $user['status'] == 'active' ? '#22C55E' : '#EF4444'; ?>">
                                        <?php echo $user['status'] == 'active' ? 'Aktif' : 'Nonaktif'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" 
                                                onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                            Edit
                                        </button>
                                        
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <button class="btn-secondary" 
                                                onclick="resetPassword(<?php echo $user['id']; ?>)">
                                            Reset Pass
                                        </button>
                                        
                                        <button class="btn-delete" 
                                                onclick="confirmDelete('pengguna <?php echo $user['nama_lengkap']; ?>', 
                                                        '?delete=<?php echo $user['id']; ?>')">
                                            Hapus
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add User Modal -->
    <div class="modal" id="addUserModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Pengguna Baru</h3>
                <button class="btn-close" onclick="closeModal('addUserModal')">&times;</button>
            </div>
            <form method="POST" onsubmit="return validateUserForm()">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="new_username">Username *</label>
                        <input type="text" id="new_username" name="username" required 
                               placeholder="Username untuk login">
                    </div>
                    
                    <div class="form-group">
                        <label for="new_password">Password *</label>
                        <input type="password" id="new_password" name="password" required 
                               placeholder="Password minimal 6 karakter">
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password *</label>
                        <input type="password" id="confirm_password" required 
                               placeholder="Ketik ulang password">
                    </div>
                    
                    <div class="form-group">
                        <label for="nama_lengkap">Nama Lengkap *</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" required 
                               placeholder="Nama lengkap pengguna">
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="">Pilih Role</option>
                            <option value="admin">Admin</option>
                            <option value="guru">Guru</option>
                            <option value="kepsek">Kepala Sekolah</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" 
                            onclick="closeModal('addUserModal')">
                        Batal
                    </button>
                    <button type="submit" name="add_user" class="btn-primary">
                        Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal" id="editUserModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Data Pengguna</h3>
                <button class="btn-close" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_id" name="id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_nama">Nama Lengkap *</label>
                        <input type="text" id="edit_nama" name="nama_lengkap" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_role">Role *</label>
                        <select id="edit_role" name="role" required>
                            <option value="admin">Admin</option>
                            <option value="guru">Guru</option>
                            <option value="kepsek">Kepala Sekolah</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Status *</label>
                        <select id="edit_status" name="status" required>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" 
                            onclick="closeModal('editUserModal')">
                        Batal
                    </button>
                    <button type="submit" name="update_user" class="btn-primary">
                        Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Reset Password Form -->
    <form id="resetPasswordForm" method="POST" style="display: none;">
        <input type="hidden" id="reset_id" name="id">
        <input type="hidden" name="reset_password" value="1">
    </form>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
    function validateUserForm() {
        const password = document.getElementById('new_password');
        const confirmPass = document.getElementById('confirm_password');
        
        if (password.value.length < 6) {
            alert('Password minimal 6 karakter!');
            password.focus();
            return false;
        }
        
        if (password.value !== confirmPass.value) {
            alert('Password dan konfirmasi password tidak sama!');
            confirmPass.focus();
            return false;
        }
        
        return true;
    }
    
    function editUser(user) {
        document.getElementById('edit_id').value = user.id;
        document.getElementById('edit_nama').value = user.nama_lengkap;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_status').value = user.status;
        openModal('editUserModal');
    }
    
    function resetPassword(userId) {
        if (confirm('Reset password pengguna ini ke default (smpn2kualuh123)?')) {
            document.getElementById('reset_id').value = userId;
            document.getElementById('resetPasswordForm').submit();
        }
    }
    
    function confirmDelete(item, url) {
        if (confirm(`Apakah Anda yakin ingin menghapus ${item}?`)) {
            window.location.href = url;
        }
    }
    
    // Initialize live search
    document.addEventListener('DOMContentLoaded', function() {
        EArsip.setupLiveSearch('searchUsers', 'usersTable');
    });
    </script>
</body>
</html>