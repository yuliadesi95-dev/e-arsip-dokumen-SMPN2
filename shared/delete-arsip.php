<?php
require_once '../config/functions.php';
require_once '../includes/auth-check.php';
require_once '../config/database.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    showMessage('error', 'ID dokumen tidak valid.');
    header('Location: arsip.php');
    exit();
}

$arsip_id = $_GET['id'];

// Check permission to delete
if (!canDeleteDocument($arsip_id)) {
    showMessage('error', 'Anda tidak memiliki izin untuk menghapus dokumen ini.');
    header('Location: arsip.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get document details
try {
    $query = "SELECT a.*, u.nama_lengkap 
              FROM arsip a
              JOIN users u ON a.uploader_id = u.id
              WHERE a.id = :arsip_id AND a.deleted_at IS NULL";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':arsip_id', $arsip_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        showMessage('error', 'Dokumen tidak ditemukan.');
        header('Location: arsip.php');
        exit();
    }
    
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Document query error: " . $e->getMessage());
    showMessage('error', 'Terjadi kesalahan saat mengambil data dokumen.');
    header('Location: arsip.php');
    exit();
}

// Handle deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    requireCSRF();
    
    $confirm = $_POST['confirm'] ?? '';
    
    if ($confirm === 'DELETE') {
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Soft delete - mark as deleted
            $deleteQuery = "UPDATE arsip SET 
                           deleted_at = NOW(),
                           deleted_by = :deleted_by
                           WHERE id = :id";
            
            $deleteStmt = $db->prepare($deleteQuery);
            $deleteStmt->bindParam(':deleted_by', $_SESSION['user_id']);
            $deleteStmt->bindParam(':id', $arsip_id);
            $deleteStmt->execute();
            
            // Move file to trash folder (optional - for safety)
            $file_path = "../uploads/documents/" . $document['file_name'];
            $trash_path = "../uploads/trash/" . $document['file_name'];
            
            if (file_exists($file_path)) {
                // Create trash directory if not exists
                if (!is_dir('../uploads/trash')) {
                    mkdir('../uploads/trash', 0755, true);
                }
                
                // Move file to trash
                rename($file_path, $trash_path);
            }
            
            // Log activity
            logUserActivity('Menghapus dokumen', "Arsip ID: $arsip_id - {$document['judul']}");
            
            // Commit transaction
            $db->commit();
            
            showMessage('success', 'Dokumen berhasil dihapus!');
            
            // Redirect based on user role
            if ($_SESSION['role'] === 'guru') {
                header('Location: ../guru/my-arsip.php');
            } else {
                header('Location: arsip.php');
            }
            exit();
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Delete document error: " . $e->getMessage());
            showMessage('error', 'Terjadi kesalahan saat menghapus dokumen.');
        }
    } else {
        showMessage('error', 'Konfirmasi penghapusan tidak valid.');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Dokumen - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Hapus Dokumen</h1>
                <p>Konfirmasi penghapusan dokumen</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="content-card danger-card">
                <div class="warning-icon">⚠️</div>
                
                <h2 class="danger-title">Konfirmasi Penghapusan</h2>
                
                <div class="document-to-delete">
                    <div class="document-info">
                        <div class="document-icon">
                            <?php
                            $extension = strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION));
                            $icons = [
                                'pdf' => '📕',
                                'doc' => '📝',
                                'docx' => '📝',
                                'xls' => '📊',
                                'xlsx' => '📊',
                                'jpg' => '🖼️',
                                'jpeg' => '🖼️',
                                'png' => '🖼️',
                                'gif' => '🖼️'
                            ];
                            echo $icons[$extension] ?? '📄';
                            ?>
                        </div>
                        <div class="document-details">
                            <h3><?php echo htmlspecialchars($document['judul']); ?></h3>
                            <div class="document-meta">
                                <span class="meta-item">
                                    <span class="meta-icon">📄</span>
                                    <?php echo htmlspecialchars($document['file_name']); ?>
                                </span>
                                <span class="meta-item">
                                    <span class="meta-icon">📅</span>
                                    <?php echo date('d/m/Y', strtotime($document['tanggal_upload'])); ?>
                                </span>
                                <span class="meta-item">
                                    <span class="meta-icon">👤</span>
                                    <?php echo htmlspecialchars($document['nama_lengkap']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="warning-message">
                    <h4>Apakah Anda yakin ingin menghapus dokumen ini?</h4>
                    <p>Tindakan ini akan:</p>
                    <ul class="warning-list">
                        <li>Menghapus dokumen dari daftar arsip</li>
                        <li>Memindahkan file ke folder trash (dapat dipulihkan oleh admin)</li>
                        <li>Menghapus semua tag yang terkait dengan dokumen</li>
                        <li>Menghapus dari daftar favorit pengguna</li>
                    </ul>
                    <p class="warning-note">
                        <strong>Note:</strong> Tindakan ini tidak dapat dibatalkan. 
                        Data statistik dan riwayat versi akan tetap tersimpan.
                    </p>
                </div>
                
                <form method="POST" class="delete-form">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="confirmation-input">
                        <label for="confirm">
                            Ketik <strong>DELETE</strong> untuk konfirmasi penghapusan:
                        </label>
                        <input type="text" 
                               id="confirm" 
                               name="confirm" 
                               required
                               placeholder="Ketik DELETE di sini"
                               autocomplete="off">
                    </div>
                    
                    <div class="delete-actions">
                        <a href="view-arsip.php?id=<?php echo $arsip_id; ?>" class="btn-secondary">
                            <span class="btn-icon">←</span> Batalkan
                        </a>
                        <button type="submit" class="btn-danger" id="deleteBtn" disabled>
                            <span class="btn-icon">🗑️</span> Hapus Permanen
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Safety Information -->
            <div class="content-card">
                <h3>Informasi Keamanan</h3>
                <div class="safety-info">
                    <div class="safety-item">
                        <div class="safety-icon">🔄</div>
                        <div class="safety-content">
                            <h4>File Backup</h4>
                            <p>File akan dipindahkan ke folder trash dan dapat dipulihkan oleh administrator sistem dalam waktu 30 hari.</p>
                        </div>
                    </div>
                    
                    <div class="safety-item">
                        <div class="safety-icon">📊</div>
                        <div class="safety-content">
                            <h4>Data Statistik</h4>
                            <p>Statistik download dan riwayat aktivitas akan tetap tersimpan untuk keperluan laporan.</p>
                        </div>
                    </div>
                    
                    <div class="safety-item">
                        <div class="safety-icon">📝</div>
                        <div class="safety-content">
                            <h4>Log Aktivitas</h4>
                            <p>Penghapusan akan tercatat dalam log aktivitas sistem dengan detail waktu dan pengguna.</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const confirmInput = document.getElementById('confirm');
        const deleteBtn = document.getElementById('deleteBtn');
        
        confirmInput.addEventListener('input', function() {
            deleteBtn.disabled = this.value !== 'DELETE';
        });
        
        // Double confirmation
        deleteBtn.addEventListener('click', function(e) {
            if (!confirm('Anda yakin ingin menghapus dokumen ini secara permanen?')) {
                e.preventDefault();
            }
        });
        
        // Prevent form submission on Enter
        const form = document.querySelector('.delete-form');
        form.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && deleteBtn.disabled) {
                e.preventDefault();
            }
        });
    });
    </script>
    
    <style>
    /* Danger Card */
    .danger-card {
        text-align: center;
        border: 2px solid var(--danger);
        background: #FEF2F2;
    }
    
    .warning-icon {
        font-size: 64px;
        margin-bottom: 20px;
    }
    
    .danger-title {
        color: var(--danger);
        margin-top: 0;
        margin-bottom: 30px;
    }
    
    /* Document to Delete */
    .document-to-delete {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 30px;
        border: 1px solid var(--light-gray);
        text-align: left;
    }
    
    .document-info {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .document-icon {
        font-size: 48px;
    }
    
    .document-details h3 {
        margin: 0 0 10px 0;
        color: var(--dark);
    }
    
    .document-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 13px;
        color: var(--gray);
    }
    
    .meta-icon {
        font-size: 12px;
    }
    
    /* Warning Message */
    .warning-message {
        text-align: left;
        margin-bottom: 30px;
    }
    
    .warning-message h4 {
        color: var(--danger);
        margin-top: 0;
    }
    
    .warning-list {
        padding-left: 20px;
        margin: 15px 0;
    }
    
    .warning-list li {
        margin-bottom: 8px;
        color: var(--dark);
    }
    
    .warning-note {
        background: #FEE2E2;
        border-left: 4px solid var(--danger);
        padding: 15px;
        border-radius: 4px;
        margin: 20px 0 0 0;
    }
    
    /* Confirmation Input */
    .confirmation-input {
        margin-bottom: 30px;
    }
    
    .confirmation-input label {
        display: block;
        margin-bottom: 10px;
        font-weight: 600;
        color: var(--dark);
    }
    
    .confirmation-input input {
        width: 100%;
        max-width: 300px;
        padding: 12px 15px;
        border: 2px solid var(--light-gray);
        border-radius: 8px;
        font-size: 16px;
        text-align: center;
        font-weight: 600;
        letter-spacing: 1px;
        transition: all 0.3s;
    }
    
    .confirmation-input input:focus {
        outline: none;
        border-color: var(--danger);
    }
    
    .confirmation-input input:valid {
        border-color: var(--danger);
        background: #FEE2E2;
    }
    
    /* Delete Actions */
    .delete-actions {
        display: flex;
        justify-content: center;
        gap: 20px;
    }
    
    .btn-secondary, .btn-danger {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        border: none;
        transition: all 0.3s;
        min-width: 150px;
        justify-content: center;
    }
    
    .btn-secondary {
        background: var(--light);
        color: var(--dark);
    }
    
    .btn-secondary:hover {
        background: var(--light-gray);
    }
    
    .btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .btn-danger:hover:not(:disabled) {
        background: #DC2626;
    }
    
    .btn-danger:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    
    .btn-icon {
        font-size: 16px;
    }
    
    /* Safety Information */
    .safety-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .safety-item {
        display: flex;
        align-items: flex-start;
        gap: 15px;
    }
    
    .safety-icon {
        font-size: 24px;
        color: var(--secondary);
    }
    
    .safety-content h4 {
        margin: 0 0 10px 0;
        font-size: 16px;
        color: var(--dark);
    }
    
    .safety-content p {
        margin: 0;
        font-size: 13px;
        color: var(--gray);
        line-height: 1.5;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .document-info {
            flex-direction: column;
            text-align: center;
        }
        
        .document-meta {
            justify-content: center;
        }
        
        .delete-actions {
            flex-direction: column;
        }
        
        .btn-secondary, .btn-danger {
            width: 100%;
        }
        
        .safety-info {
            grid-template-columns: 1fr;
        }
    }
    </style>
</body>
</html>