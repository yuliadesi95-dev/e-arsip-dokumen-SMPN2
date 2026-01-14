<?php
require_once '../config/functions.php';
requireRole('admin');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_kategori'])) {
        $nama_kategori = sanitize($_POST['nama_kategori']);
        $deskripsi = sanitize($_POST['deskripsi']);
        
        $insertQuery = "INSERT INTO kategori (nama_kategori, deskripsi) 
                       VALUES (:nama, :deskripsi)";
        $insertStmt = $db->prepare($insertQuery);
        $insertStmt->bindParam(':nama', $nama_kategori);
        $insertStmt->bindParam(':deskripsi', $deskripsi);
        
        if ($insertStmt->execute()) {
            // Log activity
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                        VALUES (:user_id, :aktivitas)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $_SESSION['user_id']);
            $logStmt->bindValue(':aktivitas', "Menambah kategori: $nama_kategori");
            $logStmt->execute();
            
            showMessage('success', 'Kategori berhasil ditambahkan!');
        } else {
            showMessage('error', 'Gagal menambahkan kategori!');
        }
    }
    
    if (isset($_POST['update_kategori'])) {
        $id = $_POST['id'];
        $nama_kategori = sanitize($_POST['nama_kategori']);
        $deskripsi = sanitize($_POST['deskripsi']);
        
        $updateQuery = "UPDATE kategori SET 
                       nama_kategori = :nama,
                       deskripsi = :deskripsi
                       WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':nama', $nama_kategori);
        $updateStmt->bindParam(':deskripsi', $deskripsi);
        $updateStmt->bindParam(':id', $id);
        
        if ($updateStmt->execute()) {
            // Log activity
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                        VALUES (:user_id, :aktivitas)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $_SESSION['user_id']);
            $logStmt->bindValue(':aktivitas', "Memperbarui kategori: $nama_kategori");
            $logStmt->execute();
            
            showMessage('success', 'Kategori berhasil diperbarui!');
        } else {
            showMessage('error', 'Gagal memperbarui kategori!');
        }
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Check if category is used
    $checkQuery = "SELECT COUNT(*) as total FROM arsip WHERE kategori_id = :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':id', $id);
    $checkStmt->execute();
    $result = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result['total'] > 0) {
        showMessage('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh arsip!');
    } else {
        $deleteQuery = "DELETE FROM kategori WHERE id = :id";
        $deleteStmt = $db->prepare($deleteQuery);
        $deleteStmt->bindParam(':id', $id);
        
        if ($deleteStmt->execute()) {
            // Log activity
            $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                        VALUES (:user_id, :aktivitas)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $_SESSION['user_id']);
            $logStmt->bindValue(':aktivitas', "Menghapus kategori ID: $id");
            $logStmt->execute();
            
            showMessage('success', 'Kategori berhasil dihapus!');
        } else {
            showMessage('error', 'Gagal menghapus kategori!');
        }
    }
    redirect('kategori.php');
}

// Get all categories with document count
$query = "SELECT k.*, 
          (SELECT COUNT(*) FROM arsip WHERE kategori_id = k.id) as total_arsip
          FROM kategori k 
          ORDER BY k.nama_kategori";
$stmt = $db->query($query);
$kategories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Kategori - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Manajemen Kategori</h1>
                <p>Kelola kategori dokumen arsip</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Add Category Button -->
            <div class="content-card">
                <div class="card-header">
                    <h2>Data Kategori</h2>
                    <button class="btn-primary" onclick="openModal('addKategoriModal')">
                        + Tambah Kategori
                    </button>
                </div>
                
                <!-- Categories Grid -->
                <div class="categories-grid">
                    <?php foreach ($kategories as $kategori): ?>
                    <div class="category-card">
                        <div class="category-header">
                            <h3><?php echo $kategori['nama_kategori']; ?></h3>
                            <div class="category-actions">
                                <button class="btn-edit-small" 
                                        onclick="editKategori(<?php echo htmlspecialchars(json_encode($kategori)); ?>)">
                                    Edit
                                </button>
                                <button class="btn-delete-small" 
                                        onclick="confirmDelete('kategori <?php echo $kategori['nama_kategori']; ?>', 
                                                '?delete=<?php echo $kategori['id']; ?>')">
                                    Hapus
                                </button>
                            </div>
                        </div>
                        
                        <div class="category-body">
                            <p><?php echo $kategori['deskripsi'] ?: 'Tidak ada deskripsi'; ?></p>
                            
                            <div class="category-stats">
                                <span class="stat-badge">
                                    <i>📁</i> <?php echo $kategori['total_arsip']; ?> Dokumen
                                </span>
                                <span class="stat-date">
                                    Dibuat: <?php echo date('d/m/Y', strtotime($kategori['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($kategories)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📂</div>
                        <h3>Belum ada kategori</h3>
                        <p>Mulai dengan menambahkan kategori pertama</p>
                        <button class="btn-primary" onclick="openModal('addKategoriModal')">
                            + Tambah Kategori
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Add Category Modal -->
    <div class="modal" id="addKategoriModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Kategori Baru</h3>
                <button class="btn-close" onclick="closeModal('addKategoriModal')">&times;</button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nama_kategori">Nama Kategori *</label>
                        <input type="text" id="nama_kategori" name="nama_kategori" required 
                               placeholder="Contoh: Surat Masuk, SK, Nilai">
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" 
                                  placeholder="Deskripsi kategori (opsional)"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" 
                            onclick="closeModal('addKategoriModal')">
                        Batal
                    </button>
                    <button type="submit" name="add_kategori" class="btn-primary">
                        Simpan Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div class="modal" id="editKategoriModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Kategori</h3>
                <button class="btn-close" onclick="closeModal('editKategoriModal')">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_kategori_id" name="id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_nama_kategori">Nama Kategori *</label>
                        <input type="text" id="edit_nama_kategori" name="nama_kategori" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_deskripsi">Deskripsi</label>
                        <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" 
                            onclick="closeModal('editKategoriModal')">
                        Batal
                    </button>
                    <button type="submit" name="update_kategori" class="btn-primary">
                        Update Kategori
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
    function editKategori(kategori) {
        document.getElementById('edit_kategori_id').value = kategori.id;
        document.getElementById('edit_nama_kategori').value = kategori.nama_kategori;
        document.getElementById('edit_deskripsi').value = kategori.deskripsi || '';
        openModal('editKategoriModal');
    }
    
    function confirmDelete(item, url) {
        if (confirm(`Apakah Anda yakin ingin menghapus ${item}?`)) {
            window.location.href = url;
        }
    }
    </script>
</body>
</html>