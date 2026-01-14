<?php
require_once '../config/functions.php';
requireRole('guru');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get categories for dropdown
$catQuery = "SELECT * FROM kategori ORDER BY nama_kategori";
$catStmt = $db->query($catQuery);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = sanitize($_POST['judul']);
    $deskripsi = sanitize($_POST['deskripsi']);
    $kategori_id = $_POST['kategori_id'];
    $tanggal_dokumen = $_POST['tanggal_dokumen'];
    
    // File upload validation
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
            showMessage('error', 'Tipe file tidak diizinkan! Hanya PDF, DOC, XLS, JPG, PNG.');
        } else {
            // Check file size (max 10MB)
            $maxSize = 10 * 1024 * 1024; // 10MB
            if ($file['size'] > $maxSize) {
                showMessage('error', 'Ukuran file terlalu besar! Maksimal 10MB.');
            } else {
                // Generate unique filename
                $extension = $allowedTypes[$fileType];
                $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $judul) . '.' . $extension;
                $uploadPath = '../uploads/documents/' . $filename;
                
                // Create uploads directory if not exists
                if (!is_dir('../uploads/documents')) {
                    mkdir('../uploads/documents', 0755, true);
                }
                
                // Move uploaded file
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Insert into database
                    $insertQuery = "INSERT INTO arsip (judul, deskripsi, kategori_id, file_name, 
                                        file_size, file_type, uploader_id, tanggal_dokumen) 
                                   VALUES (:judul, :deskripsi, :kategori, :filename, 
                                        :filesize, :filetype, :uploader, :tanggal)";
                    $insertStmt = $db->prepare($insertQuery);
                    $insertStmt->bindParam(':judul', $judul);
                    $insertStmt->bindParam(':deskripsi', $deskripsi);
                    $insertStmt->bindParam(':kategori', $kategori_id);
                    $insertStmt->bindParam(':filename', $filename);
                    $insertStmt->bindParam(':filesize', $file['size']);
                    $insertStmt->bindParam(':filetype', $fileType);
                    $insertStmt->bindParam(':uploader', $_SESSION['user_id']);
                    $insertStmt->bindParam(':tanggal', $tanggal_dokumen);
                    
                    if ($insertStmt->execute()) {
                        // Log activity
                        $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                                    VALUES (:user_id, :aktivitas)";
                        $logStmt = $db->prepare($logQuery);
                        $logStmt->bindParam(':user_id', $_SESSION['user_id']);
                        $logStmt->bindValue(':aktivitas', "Mengupload dokumen: $judul");
                        $logStmt->execute();
                        
                        showMessage('success', 'Dokumen berhasil diupload!');
                        
                        // Clear form
                        $_POST = array();
                    } else {
                        // Delete uploaded file if database insert failed
                        unlink($uploadPath);
                        showMessage('error', 'Gagal menyimpan data ke database!');
                    }
                } else {
                    showMessage('error', 'Gagal mengupload file!');
                }
            }
        }
    } else {
        showMessage('error', 'Silakan pilih file untuk diupload!');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Dokumen - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Upload Dokumen</h1>
                <p>Unggah dokumen baru ke sistem arsip</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="content-card">
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="judul">Judul Dokumen *</label>
                            <input type="text" id="judul" name="judul" required 
                                   value="<?php echo $_POST['judul'] ?? ''; ?>"
                                   placeholder="Contoh: SK Pembagian Tugas Mengajar">
                        </div>
                        
                        <div class="form-group">
                            <label for="kategori_id">Kategori *</label>
                            <select id="kategori_id" name="kategori_id" required>
                                <option value="">Pilih Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo ($_POST['kategori_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo $cat['nama_kategori']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="deskripsi">Deskripsi Dokumen</label>
                        <textarea id="deskripsi" name="deskripsi" rows="3" 
                                  placeholder="Deskripsi singkat tentang dokumen (opsional)"><?php echo $_POST['deskripsi'] ?? ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tanggal_dokumen">Tanggal Dokumen *</label>
                            <input type="date" id="tanggal_dokumen" name="tanggal_dokumen" required 
                                   value="<?php echo $_POST['tanggal_dokumen'] ?? date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="file_dokumen">File Dokumen *</label>
                            <input type="file" id="file_dokumen" name="file_dokumen" required 
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif"
                                   onchange="previewFile()">
                            <small class="form-text">Format: PDF, DOC, XLS, JPG, PNG (Max: 10MB)</small>
                            <div id="filePreview" class="file-preview"></div>
                            <div id="fileInfo" class="file-info"></div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" class="btn-secondary" onclick="resetForm()">
                            Reset Form
                        </button>
                        <button type="submit" class="btn-primary">
                            <i>📤</i> Upload Dokumen
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Upload Guidelines -->
            <div class="content-card">
                <h3>Panduan Upload</h3>
                <div class="guidelines">
                    <div class="guideline-item">
                        <div class="guideline-icon">✅</div>
                        <div class="guideline-content">
                            <h4>Format File yang Diizinkan</h4>
                            <p>PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, GIF</p>
                        </div>
                    </div>
                    
                    <div class="guideline-item">
                        <div class="guideline-icon">📏</div>
                        <div class="guideline-content">
                            <h4>Ukuran Maksimal</h4>
                            <p>10 MB per file</p>
                        </div>
                    </div>
                    
                    <div class="guideline-item">
                        <div class="guideline-icon">📝</div>
                        <div class="guideline-content">
                            <h4>Penamaan File</h4>
                            <p>Gunakan judul yang deskriptif dan jelas</p>
                        </div>
                    </div>
                    
                    <div class="guideline-item">
                        <div class="guideline-icon">🔒</div>
                        <div class="guideline-content">
                            <h4>Keamanan Data</h4>
                            <p>Dokumen hanya dapat diakses oleh pengguna terotorisasi</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
    function previewFile() {
        const fileInput = document.getElementById('file_dokumen');
        const filePreview = document.getElementById('filePreview');
        const fileInfo = document.getElementById('fileInfo');
        
        filePreview.innerHTML = '';
        fileInfo.innerHTML = '';
        
        if (fileInput.files && fileInput.files[0]) {
            const file = fileInput.files[0];
            const fileSize = (file.size / (1024*1024)).toFixed(2);
            const fileName = file.name;
            
            // Show file info
            fileInfo.innerHTML = `
                <div class="file-info-card">
                    <div class="file-icon">📄</div>
                    <div class="file-details">
                        <h4>${fileName}</h4>
                        <p>${fileSize} MB • ${file.type}</p>
                    </div>
                </div>
            `;
            
            // Preview for images
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    filePreview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview" class="file-preview-image">
                    `;
                }
                reader.readAsDataURL(file);
            }
            
            // Preview for PDF
            else if (file.type === 'application/pdf') {
                filePreview.innerHTML = `
                    <div class="pdf-preview">
                        <div class="pdf-icon">📕</div>
                        <p>Dokumen PDF</p>
                    </div>
                `;
            }
            
            // Preview for Word
            else if (file.type.includes('word') || file.type.includes('document')) {
                filePreview.innerHTML = `
                    <div class="doc-preview">
                        <div class="doc-icon">📝</div>
                        <p>Dokumen Word</p>
                    </div>
                `;
            }
            
            // Preview for Excel
            else if (file.type.includes('excel') || file.type.includes('spreadsheet')) {
                filePreview.innerHTML = `
                    <div class="xls-preview">
                        <div class="xls-icon">📊</div>
                        <p>Dokumen Excel</p>
                    </div>
                `;
            }
        }
    }
    
    function resetForm() {
        if (confirm('Reset semua data form?')) {
            document.getElementById('uploadForm').reset();
            document.getElementById('filePreview').innerHTML = '';
            document.getElementById('fileInfo').innerHTML = '';
        }
    }
    
    // Validate file size before upload
    document.getElementById('uploadForm').addEventListener('submit', function(e) {
        const fileInput = document.getElementById('file_dokumen');
        
        if (fileInput.files && fileInput.files[0]) {
            const fileSize = fileInput.files[0].size;
            const maxSize = 10 * 1024 * 1024; // 10MB
            
            if (fileSize > maxSize) {
                e.preventDefault();
                alert('Ukuran file terlalu besar! Maksimal 10MB.');
                return false;
            }
        }
        
        return true;
    });
    
    // Set max date to today
    document.addEventListener('DOMContentLoaded', function() {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('tanggal_dokumen').max = today;
    });
    </script>
</body>
</html>