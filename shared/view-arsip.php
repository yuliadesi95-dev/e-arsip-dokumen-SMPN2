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

// Check permission to view document
if (!canViewDocument($arsip_id)) {
    showMessage('error', 'Anda tidak memiliki akses untuk melihat dokumen ini.');
    header('Location: arsip.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get document details
try {
    $query = "SELECT 
        a.*, 
        u.nama_lengkap as uploader_name,
        u.role as uploader_role,
        k.nama_kategori,
        k.deskripsi as kategori_deskripsi
        FROM arsip a
        JOIN users u ON a.uploader_id = u.id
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

// Get similar documents
$similar = [];
try {
    $similarQuery = "SELECT a.id, a.judul, a.file_name, k.nama_kategori
                     FROM arsip a
                     JOIN kategori k ON a.kategori_id = k.id
                     WHERE a.kategori_id = :kategori_id 
                     AND a.id != :arsip_id 
                     ORDER BY a.tanggal_upload DESC
                     LIMIT 5";
    $similarStmt = $db->prepare($similarQuery);
    $similarStmt->bindParam(':kategori_id', $document['kategori_id']);
    $similarStmt->bindParam(':arsip_id', $arsip_id);
    $similarStmt->execute();
    $similar = $similarStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Similar documents query error: " . $e->getMessage());
}



// Handle download request
if (isset($_GET['download'])) {
    if (!canViewDocument($arsip_id)) {
        showMessage('error', 'Anda tidak memiliki akses untuk mengunduh dokumen ini.');
        header("Location: view-arsip.php?id=$arsip_id");
        exit();
    }
    
    $file_path = "../uploads/documents/" . $document['file_name'];
    
    if (file_exists($file_path)) {
        // Log download activity
        logUserActivity('Mengunduh dokumen', "Arsip ID: $arsip_id - {$document['judul']}");
        
        // Set headers for download
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($document['file_name']) . '"');
        header('Content-Length: ' . filesize($file_path));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        
        // Clear output buffer
        ob_clean();
        flush();
        
        // Read file
        readfile($file_path);
        exit();
    } else {
        showMessage('error', 'File tidak ditemukan di server.');
    }
}

// Format file size
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

// Get file icon
function getFileIcon($file_name) {
    $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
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
    return $icons[$extension] ?? '📄';
}

// Get file type description
function getFileType($file_name) {
    $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $types = [
        'pdf' => 'PDF Document',
        'doc' => 'Microsoft Word Document',
        'docx' => 'Microsoft Word Document',
        'xls' => 'Microsoft Excel Spreadsheet',
        'xlsx' => 'Microsoft Excel Spreadsheet',
        'jpg' => 'JPEG Image',
        'jpeg' => 'JPEG Image',
        'png' => 'PNG Image',
        'gif' => 'GIF Image'
    ];
    return $types[$extension] ?? 'Unknown File Type';
}

// Log view activity
logUserActivity('Melihat dokumen', "Arsip ID: $arsip_id - {$document['judul']}");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($document['judul']); ?> - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <!-- PDF.js for PDF preview -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.16.105/pdf.min.js"></script>
    <style>
    #pdf-canvas {
        border: 1px solid #ddd;
        margin-bottom: 10px;
    }
    </style>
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
                <span class="current"><?php echo htmlspecialchars(mb_strimwidth($document['judul'], 0, 30, '...')); ?></span>
            </nav>
            
            <div class="page-header">
                <div class="header-left">
                    <h1><?php echo htmlspecialchars($document['judul']); ?></h1>
                    <div class="document-meta-header">
                        <span class="meta-item">
                            <span class="meta-icon">📂</span>
                            <?php echo htmlspecialchars($document['nama_kategori']); ?>
                        </span>
                        <span class="meta-item">
                            <span class="meta-icon">📅</span>
                            <?php echo date('d/m/Y H:i', strtotime($document['tanggal_upload'])); ?>
                        </span>
                        <?php if ($document['tanggal_dokumen']): ?>
                        <span class="meta-item">
                            <span class="meta-icon">📋</span>
                            Dokumen: <?php echo date('d/m/Y', strtotime($document['tanggal_dokumen'])); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="header-right">
                    <div class="action-buttons">
                        <a href="?id=<?php echo $arsip_id; ?>&download=1" class="btn-primary">
                            <span class="btn-icon">⬇️</span> Download
                        </a>
                        
                        <?php if (canEditDocument($arsip_id)): ?>
                        <a href="edit-arsip.php?id=<?php echo $arsip_id; ?>" class="btn-secondary">
                            <span class="btn-icon">✏️</span> Edit
                        </a>
                        <?php endif; ?>
                        
                        <?php if (canDeleteDocument($arsip_id)): ?>
                        <a href="#" class="btn-danger" 
                           onclick="confirmDelete('<?php echo addslashes($document['judul']); ?>', 
                                    'delete-arsip.php?id=<?php echo $arsip_id; ?>')">
                            <span class="btn-icon">🗑️</span> Hapus
                        </a>
                        <?php endif; ?>
                        

                    </div>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <div class="document-detail-container">
                <!-- Left Column: Document Info -->
                <div class="document-info-column">
                    <div class="content-card">
                        <div class="document-preview">
                            <div class="preview-header">
                                <div class="file-icon-large">
                                    <?php echo getFileIcon($document['file_name']); ?>
                                </div>
                                <div class="file-info">
                                    <h3><?php echo htmlspecialchars($document['judul']); ?></h3>
                                    <div class="file-details">
                                        <span class="file-type"><?php echo getFileType($document['file_name']); ?></span>
                                        <span class="file-size">• <?php echo formatFileSize($document['file_size']); ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- File Preview -->
                            <div class="preview-content">
                                <?php if (strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION)) === 'pdf'): ?>
                                <div id="pdf-preview">
                                    <canvas id="pdf-canvas"></canvas>
                                    <div class="pdf-controls">
                                        <button id="prev-page" class="btn-secondary">← Sebelumnya</button>
                                        <span id="page-info">Halaman: <span id="page-num"></span> / <span id="page-count"></span></span>
                                        <button id="next-page" class="btn-secondary">Selanjutnya →</button>
                                    </div>
                                </div>
                                <?php elseif (in_array(strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                                <div class="image-preview">
                                    <img src="../uploads/documents/<?php echo htmlspecialchars($document['file_name']); ?>" 
                                         alt="<?php echo htmlspecialchars($document['judul']); ?>"
                                         class="preview-image">
                                </div>
                                <?php else: ?>
                                <div class="generic-preview">
                                    <div class="generic-icon">📄</div>
                                    <p>Preview tidak tersedia untuk tipe file ini.</p>
                                    <a href="?id=<?php echo $arsip_id; ?>&download=1" class="btn-primary">
                                        <span class="btn-icon">⬇️</span> Download untuk melihat
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Quick Actions -->
                            <div class="quick-actions-preview">
                                <a href="?id=<?php echo $arsip_id; ?>&download=1" class="quick-action">
                                    <span class="action-icon">⬇️</span>
                                    <span class="action-text">Download</span>
                                </a>
                                <a href="#" class="quick-action" onclick="window.print()">
                                    <span class="action-icon">🖨️</span>
                                    <span class="action-text">Cetak</span>
                                </a>
                                <a href="#" class="quick-action" onclick="shareDocument()">
                                    <span class="action-icon">📤</span>
                                    <span class="action-text">Bagikan</span>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Document Details -->
                    <div class="content-card">
                        <h3>Detail Dokumen</h3>
                        
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-label">Judul</span>
                                <span class="detail-value"><?php echo htmlspecialchars($document['judul']); ?></span>
                            </div>
                            
                            <?php if ($document['deskripsi']): ?>
                            <div class="detail-item">
                                <span class="detail-label">Deskripsi</span>
                                <span class="detail-value"><?php echo nl2br(htmlspecialchars($document['deskripsi'])); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="detail-item">
                                <span class="detail-label">Kategori</span>
                                <span class="detail-value">
                                    <span class="category-badge"><?php echo htmlspecialchars($document['nama_kategori']); ?></span>
                                    <?php if ($document['kategori_deskripsi']): ?>
                                    <small class="category-description"><?php echo htmlspecialchars($document['kategori_deskripsi']); ?></small>
                                    <?php endif; ?>
                                </span>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Nama File</span>
                                <span class="detail-value file-name">
                                    <code><?php echo htmlspecialchars($document['file_name']); ?></code>
                                </span>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Ukuran File</span>
                                <span class="detail-value"><?php echo formatFileSize($document['file_size']); ?></span>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Tipe File</span>
                                <span class="detail-value"><?php echo $document['file_type']; ?></span>
                            </div>
                            
                            <div class="detail-item">
                                <span class="detail-label">Tanggal Upload</span>
                                <span class="detail-value"><?php echo date('d/m/Y H:i:s', strtotime($document['tanggal_upload'])); ?></span>
                            </div>
                            
                            <?php if ($document['tanggal_dokumen']): ?>
                            <div class="detail-item">
                                <span class="detail-label">Tanggal Dokumen</span>
                                <span class="detail-value"><?php echo date('d/m/Y', strtotime($document['tanggal_dokumen'])); ?></span>
                            </div>
                            <?php endif; ?>
                            

                        </div>
                    </div>
                </div>
                
                <!-- Right Column: Metadata & Actions -->
                <div class="document-meta-column">
                    <!-- Uploader Info -->
                    <div class="content-card">
                        <h3>Informasi Pengunggah</h3>
                        <div class="uploader-card">
                            <div class="uploader-avatar-large">
                                <?php echo strtoupper(substr($document['uploader_name'], 0, 1)); ?>
                            </div>
                            <div class="uploader-details-large">
                                <h4><?php echo htmlspecialchars($document['uploader_name']); ?></h4>
                                <p class="uploader-role">
                                    <?php 
                                    $roleNames = [
                                        'admin' => 'Administrator',
                                        'guru' => 'Guru',
                                        'kepsek' => 'Kepala Sekolah'
                                    ];
                                    echo $roleNames[$document['uploader_role']] ?? $document['uploader_role'];
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="uploader-stats">
                            <div class="stat-item">
                                <span class="stat-label">Total Upload</span>
                                <span class="stat-value">
                                    <?php 
                                    try {
                                        $uploadCountQuery = "SELECT COUNT(*) as count FROM arsip WHERE uploader_id = :uploader_id AND deleted_at IS NULL";
                                        $uploadCountStmt = $db->prepare($uploadCountQuery);
                                        $uploadCountStmt->bindParam(':uploader_id', $document['uploader_id']);
                                        $uploadCountStmt->execute();
                                        $uploadCount = $uploadCountStmt->fetch(PDO::FETCH_ASSOC)['count'];
                                        echo $uploadCount;
                                    } catch (PDOException $e) {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Bergabung</span>
                                <span class="stat-value">
                                    <?php 
                                    try {
                                        $joinDateQuery = "SELECT DATE(created_at) as join_date FROM users WHERE id = :uploader_id";
                                        $joinDateStmt = $db->prepare($joinDateQuery);
                                        $joinDateStmt->bindParam(':uploader_id', $document['uploader_id']);
                                        $joinDateStmt->execute();
                                        $joinDate = $joinDateStmt->fetch(PDO::FETCH_ASSOC)['join_date'];
                                        echo date('d/m/Y', strtotime($joinDate));
                                    } catch (PDOException $e) {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                        
                        <?php if ($_SESSION['role'] === 'admin' || $_SESSION['user_id'] === $document['uploader_id']): ?>
                        <div class="uploader-actions">
                            <a href="../guru/my-arsip.php?user=<?php echo $document['uploader_id']; ?>" class="btn-secondary">
                                <span class="btn-icon">📁</span> Lihat Arsip Lainnya
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Tags -->
                    <?php if (!empty($tags)): ?>
                    <div class="content-card">
                        <h3>Tag</h3>
                        <div class="tags-container">
                            <?php foreach ($tags as $tag): ?>
                            <span class="tag" style="background: <?php echo $tag['color']; ?>;">
                                <?php echo htmlspecialchars($tag['name']); ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Quick Stats -->
                    <div class="content-card">
                        <h3>Statistik</h3>
                        <div class="document-stats">
                            <div class="stat-item">
                                <span class="stat-label">Dilihat</span>
                                <span class="stat-value">
                                    <?php 
                                    try {
                                        $viewCountQuery = "SELECT COUNT(*) as count FROM log_aktivitas 
                                                          WHERE aktivitas LIKE '%Melihat dokumen%' 
                                                          AND details LIKE '%Arsip ID: $arsip_id%'";
                                        $viewCountStmt = $db->query($viewCountQuery);
                                        $viewCount = $viewCountStmt->fetch(PDO::FETCH_ASSOC)['count'];
                                        echo $viewCount;
                                    } catch (PDOException $e) {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Diunduh</span>
                                <span class="stat-value">
                                    <?php 
                                    try {
                                        $downloadCountQuery = "SELECT COUNT(*) as count FROM log_aktivitas 
                                                              WHERE aktivitas LIKE '%Mengunduh dokumen%' 
                                                              AND details LIKE '%Arsip ID: $arsip_id%'";
                                        $downloadCountStmt = $db->query($downloadCountQuery);
                                        $downloadCount = $downloadCountStmt->fetch(PDO::FETCH_ASSOC)['count'];
                                        echo $downloadCount;
                                    } catch (PDOException $e) {
                                        echo '-';
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="stat-item">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Share Options -->
                    <div class="content-card">
                        <h3>Bagikan</h3>
                        <div class="share-options">
                            <button class="share-btn" onclick="copyLink()" title="Salin tautan">
                                <span class="share-icon">🔗</span>
                                <span class="share-text">Salin Tautan</span>
                            </button>
                            <button class="share-btn" onclick="shareEmail()" title="Bagikan via Email">
                                <span class="share-icon">📧</span>
                                <span class="share-text">Email</span>
                            </button>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <button class="share-btn" onclick="generateQR()" title="Generate QR Code">
                                <span class="share-icon">📱</span>
                                <span class="share-text">QR Code</span>
                            </button>
                            <?php endif; ?>
                        </div>
                        
                        <div id="qr-code-container" style="display: none; margin-top: 15px; text-align: center;">
                            <div id="qrcode"></div>
                            <button onclick="downloadQR()" class="btn-secondary" style="margin-top: 10px;">
                                Download QR
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Versions History -->
            <?php if (!empty($versions)): ?>
            <div class="content-card" id="versions">
                <h3>Riwayat Versi</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Versi</th>
                                <th>File</th>
                                <th>Pengunggah</th>
                                <th>Tanggal</th>
                                <th>Catatan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($versions as $version): ?>
                            <tr>
                                <td>v<?php echo $version['version']; ?></td>
                                <td>
                                    <div class="file-info-small">
                                        <span class="file-icon"><?php echo getFileIcon($version['file_name']); ?></span>
                                        <span class="file-name"><?php echo htmlspecialchars($version['file_name']); ?></span>
                                        <span class="file-size">(<?php echo formatFileSize($version['file_size']); ?>)</span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($version['nama_lengkap']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($version['created_at'])); ?></td>
                                <td><?php echo $version['notes'] ? htmlspecialchars($version['notes']) : '-'; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if (file_exists("../uploads/documents/" . $version['file_name'])): ?>
                                        <a href="../uploads/documents/<?php echo $version['file_name']; ?>" 
                                           class="btn-download" download title="Download versi ini">
                                            ⬇️
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <!-- Current version -->
                            <tr class="current-version">
                                <td>v<?php echo count($versions) + 1; ?> (Saat ini)</td>
                                <td>
                                    <div class="file-info-small">
                                        <span class="file-icon"><?php echo getFileIcon($document['file_name']); ?></span>
                                        <span class="file-name"><?php echo htmlspecialchars($document['file_name']); ?></span>
                                        <span class="file-size">(<?php echo formatFileSize($document['file_size']); ?>)</span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($document['uploader_name']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($document['tanggal_upload'])); ?></td>
                                <td>Versi saat ini</td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?id=<?php echo $arsip_id; ?>&download=1" class="btn-download" title="Download">
                                            ⬇️
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Similar Documents -->
            <?php if (!empty($similar)): ?>
            <div class="content-card">
                <h3>Dokumen Serupa</h3>
                <div class="similar-documents">
                    <?php foreach ($similar as $doc): ?>
                    <a href="view-arsip.php?id=<?php echo $doc['id']; ?>" class="similar-doc">
                        <div class="doc-icon"><?php echo getFileIcon($doc['file_name']); ?></div>
                        <div class="doc-info">
                            <h4><?php echo htmlspecialchars(mb_strimwidth($doc['judul'], 0, 40, '...')); ?></h4>
                            <p class="doc-category"><?php echo htmlspecialchars($doc['nama_kategori']); ?></p>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <!-- QR Code library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // PDF Preview
        <?php if (strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION)) === 'pdf'): ?>
        const pdfUrl = '../uploads/documents/<?php echo addslashes($document['file_name']); ?>';
        let pdfDoc = null;
        let pageNum = 1;
        let pageRendering = false;
        let pageNumPending = null;
        const scale = 1.5;
        const canvas = document.getElementById('pdf-canvas');
        const ctx = canvas.getContext('2d');
        
        // Render the page
        function renderPage(num) {
            pageRendering = true;
            
            pdfDoc.getPage(num).then(function(page) {
                const viewport = page.getViewport({scale: scale});
                canvas.height = viewport.height;
                canvas.width = viewport.width;
                
                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };
                
                const renderTask = page.render(renderContext);
                
                renderTask.promise.then(function() {
                    pageRendering = false;
                    if (pageNumPending !== null) {
                        renderPage(pageNumPending);
                        pageNumPending = null;
                    }
                });
                
                document.getElementById('page-num').textContent = num;
            });
            
            document.getElementById('page-count').textContent = pdfDoc.numPages;
        }
        
        // Queue rendering of the next page
        function queueRenderPage(num) {
            if (pageRendering) {
                pageNumPending = num;
            } else {
                renderPage(num);
            }
        }
        
        // Previous page
        document.getElementById('prev-page').addEventListener('click', function() {
            if (pageNum <= 1) return;
            pageNum--;
            queueRenderPage(pageNum);
        });
        
        // Next page
        document.getElementById('next-page').addEventListener('click', function() {
            if (pageNum >= pdfDoc.numPages) return;
            pageNum++;
            queueRenderPage(pageNum);
        });
        
        // Load PDF
        pdfjsLib.getDocument(pdfUrl).promise.then(function(pdfDoc_) {
            pdfDoc = pdfDoc_;
            document.getElementById('page-count').textContent = pdfDoc.numPages;
            renderPage(pageNum);
        }).catch(function(error) {
            console.error('Error loading PDF:', error);
            document.getElementById('pdf-preview').innerHTML = 
                '<div class="pdf-error"><p>Gagal memuat preview PDF. Silakan download file untuk melihat.</p></div>';
        });
        <?php endif; ?>
        
        // Image preview zoom
        const previewImage = document.querySelector('.preview-image');
        if (previewImage) {
            previewImage.addEventListener('click', function() {
                this.classList.toggle('zoomed');
            });
        }
    });
    
    function confirmDelete(itemName, deleteUrl) {
        if (confirm(`Apakah Anda yakin ingin menghapus "${itemName}"?`)) {
            window.location.href = deleteUrl;
        }
        return false;
    }
    
    function copyLink() {
        const url = window.location.href;
        navigator.clipboard.writeText(url).then(function() {
            alert('Tautan berhasil disalin!');
        }).catch(function(err) {
            console.error('Failed to copy: ', err);
            alert('Gagal menyalin tautan.');
        });
    }
    
    function shareEmail() {
        const subject = 'Dokumen: <?php echo addslashes($document['judul']); ?>';
        const body = `Saya ingin berbagi dokumen dengan Anda:\n\nJudul: <?php echo addslashes($document['judul']); ?>\nKategori: <?php echo addslashes($document['nama_kategori']); ?>\nTautan: ${window.location.href}\n\nDikirim dari E-Arsip SMPN 2 Kualuh Leidong`;
        window.location.href = `mailto:?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
    }
    
    function shareDocument() {
        if (navigator.share) {
            navigator.share({
                title: '<?php echo addslashes($document['judul']); ?>',
                text: 'Dokumen dari E-Arsip SMPN 2 Kualuh Leidong',
                url: window.location.href,
            }).then(() => {
                console.log('Thanks for sharing!');
            }).catch(console.error);
        } else {
            copyLink();
        }
    }
    
    function generateQR() {
        const container = document.getElementById('qr-code-container');
        const qrcodeDiv = document.getElementById('qrcode');
        
        if (container.style.display === 'none') {
            // Clear previous QR code
            qrcodeDiv.innerHTML = '';
            
            // Generate new QR code
            const url = window.location.href;
            QRCode.toCanvas(qrcodeDiv, url, {
                width: 200,
                margin: 1,
                color: {
                    dark: '#1E293B',
                    light: '#FFFFFF'
                }
            }, function(error) {
                if (error) {
                    console.error(error);
                    alert('Gagal generate QR code.');
                }
            });
            
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    }
    
    function downloadQR() {
        const canvas = document.querySelector('#qrcode canvas');
        if (canvas) {
            const link = document.createElement('a');
            link.download = 'qrcode-<?php echo $arsip_id; ?>.png';
            link.href = canvas.toDataURL('image/png');
            link.click();
        }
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
    
    /* Page Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }
    
    .header-left h1 {
        margin-bottom: 10px;
        font-size: 24px;
        color: var(--primary);
        line-height: 1.3;
    }
    
    .document-meta-header {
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
    
    .action-buttons {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .btn-primary, .btn-secondary, .btn-danger {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 8px 16px;
        border-radius: 6px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s;
        border: none;
        cursor: pointer;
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
    
    .btn-danger {
        background: var(--danger);
        color: white;
    }
    
    .btn-danger:hover {
        background: #DC2626;
    }
    
    .btn-icon {
        font-size: 14px;
    }
    
    .favorite-form {
        display: inline;
    }
    
    .favorite-btn-header {
        background: none;
        border: none;
        cursor: pointer;
        padding: 8px;
        border-radius: 50%;
        transition: background 0.3s;
    }
    
    .favorite-btn-header:hover {
        background: rgba(0,0,0,0.05);
    }
    
    .favorite-icon-header {
        font-size: 20px;
        color: #ccc;
        transition: color 0.3s;
    }
    
    .favorite-icon-header.favorited {
        color: #FFD700;
    }
    
    /* Document Detail Container */
    .document-detail-container {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 30px;
        margin-bottom: 30px;
    }
    
    @media (max-width: 992px) {
        .document-detail-container {
            grid-template-columns: 1fr;
        }
    }
    
    /* Document Preview */
    .document-preview {
        background: white;
        border-radius: 10px;
        overflow: hidden;
    }
    
    .preview-header {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 20px;
        background: var(--light);
        border-bottom: 1px solid var(--light-gray);
    }
    
    .file-icon-large {
        font-size: 48px;
    }
    
    .file-info h3 {
        margin: 0 0 5px 0;
        font-size: 18px;
        color: var(--dark);
    }
    
    .file-details {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 13px;
        color: var(--gray);
    }
    
    .preview-content {
        padding: 20px;
        min-height: 400px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    #pdf-preview {
        width: 100%;
        text-align: center;
    }
    
    #pdf-canvas {
        max-width: 100%;
        height: auto;
    }
    
    .pdf-controls {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 15px;
        margin-top: 15px;
    }
    
    .pdf-controls button {
        padding: 8px 12px;
        font-size: 13px;
    }
    
    #page-info {
        font-size: 13px;
        color: var(--gray);
    }
    
    .image-preview {
        max-width: 100%;
        text-align: center;
    }
    
    .preview-image {
        max-width: 100%;
        max-height: 400px;
        border-radius: 8px;
        cursor: zoom-in;
        transition: transform 0.3s;
    }
    
    .preview-image.zoomed {
        transform: scale(1.5);
        cursor: zoom-out;
    }
    
    .generic-preview {
        text-align: center;
        padding: 40px 20px;
    }
    
    .generic-icon {
        font-size: 64px;
        margin-bottom: 20px;
        color: var(--gray);
    }
    
    .generic-preview p {
        color: var(--gray);
        margin-bottom: 20px;
    }
    
    .quick-actions-preview {
        display: flex;
        justify-content: center;
        gap: 20px;
        padding: 20px;
        border-top: 1px solid var(--light-gray);
        background: var(--light);
    }
    
    .quick-action {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        text-decoration: none;
        color: var(--dark);
        padding: 10px 15px;
        border-radius: 8px;
        transition: all 0.3s;
    }
    
    .quick-action:hover {
        background: white;
        transform: translateY(-2px);
    }
    
    .action-icon {
        font-size: 20px;
    }
    
    .action-text {
        font-size: 12px;
        font-weight: 500;
    }
    
    /* Detail Grid */
    .detail-grid {
        display: grid;
        gap: 15px;
    }
    
    .detail-item {
        display: grid;
        grid-template-columns: 120px 1fr;
        gap: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .detail-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    
    .detail-label {
        font-weight: 600;
        color: var(--gray);
        font-size: 13px;
    }
    
    .detail-value {
        color: var(--dark);
        font-size: 14px;
        line-height: 1.5;
    }
    
    .category-badge {
        display: inline-block;
        background: var(--light);
        color: var(--dark);
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 500;
        margin-bottom: 5px;
    }
    
    .category-description {
        display: block;
        font-size: 12px;
        color: var(--gray);
        margin-top: 5px;
    }
    
    .file-name code {
        background: var(--light);
        padding: 4px 8px;
        border-radius: 4px;
        font-family: monospace;
        font-size: 12px;
    }
    
    .view-versions {
        font-size: 12px;
        color: var(--secondary);
        text-decoration: none;
        margin-left: 10px;
    }
    
    .view-versions:hover {
        text-decoration: underline;
    }
    
    /* Uploader Card */
    .uploader-card {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .uploader-avatar-large {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--secondary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 24px;
    }
    
    .uploader-details-large h4 {
        margin: 0 0 5px 0;
        font-size: 16px;
        color: var(--dark);
    }
    
    .uploader-role {
        margin: 0 0 5px 0;
        font-size: 13px;
        color: var(--gray);
    }
    
    .uploader-email {
        margin: 0;
        font-size: 13px;
        color: var(--gray);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .email-icon {
        font-size: 12px;
    }
    
    .uploader-stats {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .uploader-stats .stat-item {
        background: var(--light);
        padding: 10px;
        border-radius: 8px;
    }
    
    .stat-label {
        display: block;
        font-size: 11px;
        color: var(--gray);
        margin-bottom: 5px;
    }
    
    .stat-value {
        display: block;
        font-size: 14px;
        font-weight: 600;
        color: var(--dark);
    }
    
    .uploader-actions {
        text-align: center;
    }
    
    /* Tags */
    .tags-container {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    
    .tag {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 12px;
        font-weight: 500;
        color: white;
    }
    
    /* Document Stats */
    .document-stats {
        display: grid;
        gap: 10px;
    }
    
    .document-stats .stat-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .document-stats .stat-item:last-child {
        border-bottom: none;
    }
    
    /* Share Options */
    .share-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
        gap: 10px;
    }
    
    .share-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
        padding: 12px 8px;
        background: var(--light);
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .share-btn:hover {
        background: var(--light-gray);
        transform: translateY(-2px);
    }
    
    .share-icon {
        font-size: 20px;
    }
    
    .share-text {
        font-size: 11px;
        font-weight: 500;
    }
    
    /* Versions Table */
    .current-version {
        background: #F0F9FF;
    }
    
    .file-info-small {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .file-info-small .file-icon {
        font-size: 16px;
    }
    
    .file-info-small .file-name {
        font-size: 13px;
    }
    
    .file-info-small .file-size {
        font-size: 11px;
        color: var(--gray);
    }
    
    /* Similar Documents */
    .similar-documents {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 15px;
    }
    
    .similar-doc {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: var(--light);
        border-radius: 8px;
        text-decoration: none;
        color: inherit;
        transition: all 0.3s;
        border: 1px solid transparent;
    }
    
    .similar-doc:hover {
        background: white;
        border-color: var(--secondary);
        transform: translateY(-2px);
    }
    
    .doc-icon {
        font-size: 24px;
    }
    
    .doc-info h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
        color: var(--dark);
        line-height: 1.4;
    }
    
    .doc-category {
        margin: 0;
        font-size: 12px;
        color: var(--gray);
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
        }
        
        .header-left, .header-right {
            width: 100%;
        }
        
        .detail-item {
            grid-template-columns: 1fr;
            gap: 5px;
        }
        
        .similar-documents {
            grid-template-columns: 1fr;
        }
    }
    </style>
</body>
</html>