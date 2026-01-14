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

// Check permission to edit
if (!canEditDocument($arsip_id)) {
    showMessage('error', 'Anda tidak memiliki izin untuk mengedit dokumen ini.');
    header('Location: arsip.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get document details
try {
    $query = "SELECT a.*, k.nama_kategori 
              FROM arsip a
              JOIN kategori k ON a.kategori_id = k.id
              WHERE a.id = :arsip_id";
    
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

// Get categories for dropdown
$categories = [];
try {
    $catQuery = "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori";
    $catStmt = $db->query($catQuery);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Categories query error: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    requireCSRF();
    
    // Rate limiting
    requireRateLimit('edit_document', 10, 60);
    
    $judul = sanitize($_POST['judul']);
    $deskripsi = sanitize($_POST['deskripsi']);
    $kategori_id = $_POST['kategori_id'];
    $tanggal_dokumen = $_POST['tanggal_dokumen'];
    
    // Validate inputs
    $errors = [];
    
    if (empty($judul)) {
        $errors[] = 'Judul dokumen wajib diisi.';
    }
    
    if (strlen($judul) > 200) {
        $errors[] = 'Judul maksimal 200 karakter.';
    }
    
    if (empty($kategori_id) || !is_numeric($kategori_id)) {
        $errors[] = 'Kategori wajib dipilih.';
    }
    
    // File upload (optional)
    $file_updated = false;
    $new_file_name = $document['file_name'];
    $new_file_size = $document['file_size'];
    $new_file_type = $document['file_type'];
    
    if (isset($_FILES['file_dokumen']) && $_FILES['file_dokumen']['error'] == 0) {
        $file = $_FILES['file_dokumen'];
        
        // Allowed file types
        $allowedTypes = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif'
        ];
        
        // Check file type
        $fileType = mime_content_type($file['tmp_name']);
        if (!array_key_exists($fileType, $allowedTypes)) {
            $errors[] = 'Tipe file tidak diizinkan! Hanya PDF, DOC, XLS, JPG, PNG.';
        } else {
            // Check file size (max 10MB)
            $maxSize = 10 * 1024 * 1024; // 10MB
            if ($file['size'] > $maxSize) {
                $errors[] = 'Ukuran file terlalu besar! Maksimal 10MB.';
            } else {
                // Generate unique filename
                $extension = $allowedTypes[$fileType];
                $new_file_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $judul) . '.' . $extension;
                $uploadPath = '../uploads/documents/' . $new_file_name;
                
                // Move uploaded file
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Delete old file if it's different
                    if ($new_file_name !== $document['file_name']) {
                        $old_file_path = '../uploads/documents/' . $document['file_name'];
                        if (file_exists($old_file_path)) {
                            unlink($old_file_path);
                        }
                    }
                    
                    $file_updated = true;
                    $new_file_size = $file['size'];
                    $new_file_type = $fileType;
                } else {
                    $errors[] = 'Gagal mengupload file baru.';
                }
            }
        }
    }
    
    // If no errors, update document
    if (empty($errors)) {
        try {
            // Start transaction
            $db->beginTransaction();
            
            // Update document
            $updateQuery = "UPDATE arsip SET 
                           judul = :judul,
                           deskripsi = :deskripsi,
                           kategori_id = :kategori_id,
                           file_name = :file_name,
                           file_size = :file_size,
                           file_type = :file_type,
                           tanggal_dokumen = :tanggal_dokumen
                           WHERE id = :id";
            
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':judul', $judul);
            $updateStmt->bindParam(':deskripsi', $deskripsi);
            $updateStmt->bindParam(':kategori_id', $kategori_id);
            $updateStmt->bindParam(':file_name', $new_file_name);
            $updateStmt->bindParam(':file_size', $new_file_size);
            $updateStmt->bindParam(':file_type', $new_file_type);
            $updateStmt->bindParam(':tanggal_dokumen', $tanggal_dokumen);
            $updateStmt->bindParam(':id', $arsip_id);
            
            $updateStmt->execute();
            
            // Commit transaction
            $db->commit();
            
            // Log activity
            logUserActivity('Mengedit dokumen', "Arsip ID: $arsip_id - $judul");
            
            showMessage('success', 'Dokumen berhasil diperbarui!');
            
            // Redirect to view page
            header("Location: view-arsip.php?id=$arsip_id");
            exit();
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Update document error: " . $e->getMessage());
            $errors[] = 'Terjadi kesalahan saat menyimpan perubahan.';
        }
    }
    
    // Display errors if any
    if (!empty($errors)) {
        foreach ($errors as $error) {
            showMessage('error', $error);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Dokumen - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="<?php echo getDashboardUrl(); ?>">Dashboard</a>
                <span>›</span>
                <a href="arsip.php">Arsip</a>
                <span>›</span>
                <a href="view-arsip.php?id=<?php echo $arsip_id; ?>"><?php echo htmlspecialchars(mb_strimwidth($document['judul'], 0, 20, '...')); ?></a>
                <span>›</span>
                <span class="current">Edit</span>
            </nav>
            
            <div class="page-header">
                <h1>Edit Dokumen</h1>
                <p>Perbarui informasi dokumen</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="content-card">
                <form method="POST" enctype="multipart/form-data" id="editForm">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-grid">
                        <!-- Left Column: Document Info -->
                        <div class="form-column">
                            <div class="form-group">
                                <label for="judul">Judul Dokumen *</label>
                                <input type="text" 
                                       id="judul" 
                                       name="judul" 
                                       value="<?php echo htmlspecialchars($document['judul']); ?>" 
                                       required 
                                       maxlength="200"
                                       placeholder="Masukkan judul dokumen">
                                <small class="form-help">Maksimal 200 karakter</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="deskripsi">Deskripsi</label>
                                <textarea id="deskripsi" 
                                          name="deskripsi" 
                                          rows="5"
                                          placeholder="Deskripsi singkat tentang dokumen (opsional)"><?php echo htmlspecialchars($document['deskripsi']); ?></textarea>
                                <small class="form-help">Deskripsi akan membantu pencarian</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="kategori_id">Kategori *</label>
                                <select id="kategori_id" name="kategori_id" required>
                                    <option value="">Pilih Kategori</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $document['kategori_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nama_kategori']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="tanggal_dokumen">Tanggal Dokumen</label>
                                <input type="date" 
                                       id="tanggal_dokumen" 
                                       name="tanggal_dokumen" 
                                       value="<?php echo $document['tanggal_dokumen'] ? date('Y-m-d', strtotime($document['tanggal_dokumen'])) : ''; ?>">
                                <small class="form-help">Tanggal pada dokumen (jika berbeda dengan tanggal upload)</small>
                            </div>
                        </div>
                        
                        <!-- Right Column: File & Tags -->
                        <div class="form-column">
                            <!-- Current File Info -->
                            <div class="current-file-info">
                                <h4>File Saat Ini</h4>
                                <div class="file-card">
                                    <div class="file-icon">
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
                                    <div class="file-details">
                                        <div class="file-name"><?php echo htmlspecialchars($document['file_name']); ?></div>
                                        <div class="file-meta">
                                            <span class="file-size">
                                                <?php
                                                function formatSize($bytes) {
                                                    if ($bytes == 0) return '0 Bytes';
                                                    $k = 1024;
                                                    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
                                                    $i = floor(log($bytes) / log($k));
                                                    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
                                                }
                                                echo formatSize($document['file_size']);
                                                ?>
                                            </span>
                                            <span class="file-type">• <?php echo $document['file_type']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- New File Upload -->
                            <div class="form-group">
                                <label for="file_dokumen">Ubah File (Opsional)</label>
                                <input type="file" 
                                       id="file_dokumen" 
                                       name="file_dokumen"
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif"
                                       onchange="previewNewFile()">
                                <small class="form-help">Biarkan kosong jika tidak ingin mengubah file. Format: PDF, DOC, XLS, JPG, PNG (Max: 10MB)</small>
                                <div id="filePreview" class="file-preview"></div>
                            </div>
                            
                            <!-- Document Info -->
                            <div class="document-info-box">
                                <h4>Informasi Dokumen</h4>
                                <div class="info-grid">
                                    <div class="info-item">
                                        <span class="info-label">ID Dokumen:</span>
                                        <span class="info-value"><?php echo $document['id']; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Tanggal Upload:</span>
                                        <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($document['tanggal_upload'])); ?></span>
                                    </div>
                                    <div class="info-item">
                                        <span class="info-label">Diunggah oleh:</span>
                                        <span class="info-value"><?php echo htmlspecialchars($document['nama_lengkap'] ?? 'Unknown'); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <a href="view-arsip.php?id=<?php echo $arsip_id; ?>" class="btn-secondary">
                            <span class="btn-icon">←</span> Batal
                        </a>
                        <button type="submit" class="btn-primary">
                            <span class="btn-icon">💾</span> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Danger Zone -->
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="content-card danger-zone">
                <h3 class="danger-title">💀 Zona Bahaya</h3>
                
                <div class="danger-actions">
                    <!-- Versi Baru -->
                    <div class="danger-action">
                        <h4>Unggah Versi Baru</h4>
                        <p>Unggah file baru yang akan menggantikan file saat ini. File lama akan disimpan sebagai versi sebelumnya.</p>
                        <form method="POST" action="upload-version.php" enctype="multipart/form-data" class="inline-form">
                            <input type="hidden" name="arsip_id" value="<?php echo $arsip_id; ?>">
                            <input type="file" name="new_version" required 
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif">
                            <input type="text" name="version_notes" placeholder="Catatan versi (opsional)">
                            <button type="submit" class="btn-warning">
                                <span class="btn-icon">🔄</span> Unggah Versi Baru
                            </button>
                        </form>
                    </div>
                    
                    <!-- Hapus Dokumen -->
                    <div class="danger-action">
                        <h4>Hapus Dokumen</h4>
                        <p>Dokumen akan dihapus permanen dari sistem. Tindakan ini tidak dapat dibatalkan.</p>
                        <button type="button" class="btn-danger" 
                                onclick="confirmDelete('<?php echo addslashes($document['judul']); ?>', 
                                        'delete-arsip.php?id=<?php echo $arsip_id; ?>')">
                            <span class="btn-icon">🗑️</span> Hapus Permanen
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Character counter for title
        const titleInput = document.getElementById('judul');
        const charCount = document.createElement('div');
        charCount.className = 'char-count';
        titleInput.parentNode.appendChild(charCount);
        
        function updateCharCount() {
            const count = titleInput.value.length;
            charCount.textContent = `${count}/200 karakter`;
            charCount.style.color = count > 200 ? 'var(--danger)' : 'var(--gray)';
        }
        
        titleInput.addEventListener('input', updateCharCount);
        updateCharCount(); // Initial count
        
        // Date validation
        const tanggalDokumen = document.getElementById('tanggal_dokumen');
        if (tanggalDokumen) {
            const today = new Date().toISOString().split('T')[0];
            tanggalDokumen.max = today;
        }
        
        // Form validation
        const form = document.getElementById('editForm');
        form.addEventListener('submit', function(e) {
            const fileInput = document.getElementById('file_dokumen');
            
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                const maxSize = 10 * 1024 * 1024; // 10MB
                
                if (file.size > maxSize) {
                    e.preventDefault();
                    alert('Ukuran file terlalu besar! Maksimal 10MB.');
                    return false;
                }
                
                const allowedTypes = [
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'application/vnd.ms-excel',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'image/jpeg',
                    'image/png',
                    'image/gif'
                ];
                
                if (!allowedTypes.includes(file.type)) {
                    e.preventDefault();
                    alert('Tipe file tidak diizinkan! Hanya PDF, DOC, XLS, JPG, PNG.');
                    return false;
                }
            }
            
            return true;
        });
    });
    
    function previewNewFile() {
        const fileInput = document.getElementById('file_dokumen');
        const preview = document.getElementById('filePreview');
        
        preview.innerHTML = '';
        
        if (fileInput.files && fileInput.files[0]) {
            const file = fileInput.files[0];
            const fileSize = (file.size / (1024*1024)).toFixed(2);
            const fileName = file.name;
            
            // Show file info
            const infoCard = document.createElement('div');
            infoCard.className = 'file-info-card';
            infoCard.innerHTML = `
                <div class="file-icon">📄</div>
                <div class="file-details">
                    <h4>${fileName}</h4>
                    <p>${fileSize} MB • ${file.type}</p>
                </div>
            `;
            preview.appendChild(infoCard);
            
            // Preview for images
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Preview';
                    img.className = 'file-preview-image';
                    preview.appendChild(img);
                }
                reader.readAsDataURL(file);
            }
        }
    }
    
    function confirmDelete(itemName, deleteUrl) {
        if (confirm(`Apakah Anda yakin ingin menghapus "${itemName}" secara permanen? Tindakan ini tidak dapat dibatalkan!`)) {
            window.location.href = deleteUrl;
        }
        return false;
    }
    </script>
    
    <style>
    /* Breadcrumb */
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: var(--gray);
        margin-bottom: 20px;
    }
    
    .breadcrumb a {
        color: var(--secondary);
        text-decoration: none;
    }
    
    .breadcrumb a:hover {
        text-decoration: underline;
    }
    
    .breadcrumb .current {
        color: var(--dark);
        font-weight: 500;
    }
    
    /* Form Grid */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 30px;
        margin-bottom: 30px;
    }
    
    @media (max-width: 992px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
    }
    
    .form-column {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: var(--dark);
    }
    
    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px 15px;
        border: 2px solid var(--light-gray);
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s;
    }
    
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--secondary);
    }
    
    .form-help {
        display: block;
        margin-top: 5px;
        font-size: 12px;
        color: var(--gray);
    }
    
    .char-count {
        font-size: 12px;
        color: var(--gray);
        text-align: right;
        margin-top: 5px;
    }
    
    /* Current File Info */
    .current-file-info h4 {
        margin-top: 0;
        margin-bottom: 15px;
        color: var(--primary);
    }
    
    .file-card {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: var(--light);
        border-radius: 8px;
        border: 1px solid var(--light-gray);
    }
    
    .file-card .file-icon {
        font-size: 32px;
    }
    
    .file-details {
        flex: 1;
    }
    
    .file-name {
        font-weight: 500;
        margin-bottom: 5px;
        word-break: break-all;
    }
    
    .file-meta {
        font-size: 12px;
        color: var(--gray);
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    /* File Preview */
    .file-preview {
        margin-top: 15px;
    }
    
    .file-info-card {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: var(--light);
        border-radius: 8px;
        border: 1px solid var(--light-gray);
        margin-bottom: 10px;
    }
    
    .file-info-card .file-icon {
        font-size: 24px;
    }
    
    .file-info-card .file-details h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
        color: var(--dark);
    }
    
    .file-info-card .file-details p {
        margin: 0;
        font-size: 12px;
        color: var(--gray);
    }
    
    .file-preview-image {
        max-width: 100%;
        max-height: 200px;
        border-radius: 8px;
        border: 2px solid var(--light-gray);
    }
    
    /* Tags Selector */
    .tags-selector {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 10px;
    }
    
    .tag-option {
        display: flex;
        align-items: center;
        cursor: pointer;
    }
    
    .tag-option input[type="checkbox"] {
        display: none;
    }
    
    .tag-label {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 500;
        color: white;
        transition: all 0.3s;
        opacity: 0.7;
    }
    
    .tag-option input[type="checkbox"]:checked + .tag-label {
        opacity: 1;
        transform: scale(1.05);
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }
    
    /* Document Info Box */
    .document-info-box {
        background: var(--light);
        border-radius: 8px;
        padding: 20px;
        border: 1px solid var(--light-gray);
    }
    
    .document-info-box h4 {
        margin-top: 0;
        margin-bottom: 15px;
        color: var(--primary);
    }
    
    .info-grid {
        display: grid;
        gap: 10px;
    }
    
    .info-item {
        display: flex;
        justify-content: space-between;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .info-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .info-label {
        font-weight: 500;
        color: var(--gray);
        font-size: 13px;
    }
    
    .info-value {
        font-weight: 600;
        color: var(--dark);
        font-size: 13px;
    }
    
    /* Form Actions */
    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 15px;
        padding-top: 25px;
        border-top: 1px solid var(--light-gray);
        margin-top: 20px;
    }
    
    .btn-primary, .btn-secondary, .btn-warning, .btn-danger {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        text-decoration: none;
        border: none;
        transition: all 0.3s;
    }
    
    .btn-primary {
        background: var(--secondary);
        color: white;
    }
    
    .btn-primary:hover {
        background: #0284C7;
    }
    
    .btn-secondary {
        background: var(--light);
        color: var(--dark);
    }
    
    .btn-secondary:hover {
        background: var(--light-gray);
    }
    
    .btn-icon {
        font-size: 14px;
    }
    
    /* Danger Zone */
    .danger-zone {
        border: 2px solid var(--danger);
        background: #FEF2F2;
    }
    
    .danger-title {
        color: var(--danger);
        margin-top: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .danger-actions {
        display: grid;
        gap: 25px;
    }
    
    .danger-action h4 {
        margin-top: 0;
        margin-bottom: 10px;
        color: var(--dark);
    }
    
    .danger-action p {
        margin: 0 0 15px 0;
        color: var(--gray);
        font-size: 14px;
    }
    
    .inline-form {
        display: flex;
        gap: 10px;
        align-items: flex-end;
        flex-wrap: wrap;
    }
    
    .inline-form input[type="file"],
    .inline-form input[type="text"] {
        flex: 1;
        min-width: 200px;
        padding: 10px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
    }
    
    .btn-warning {
        background: var(--warning);
        color: white;
    }
    
    .btn-warning:hover {
        background: #D97706;
    }
    
    .btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .btn-danger:hover {
        background: #DC2626;
    }
    </style>
</body>
</html>