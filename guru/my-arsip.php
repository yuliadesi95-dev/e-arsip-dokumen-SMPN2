<?php
require_once '../config/functions.php';
require_once '../includes/auth-check.php';
requireRole('guru');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Initialize variables
$search = $_GET['search'] ?? '';
$kategori_id = $_GET['kategori'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$sort = $_GET['sort'] ?? 'tanggal_upload_desc';
$view = $_GET['view'] ?? 'grid';
$page = $_GET['page'] ?? 1;

// Validate and sanitize inputs
$page = max(1, intval($page));
$limit = 15;
$offset = ($page - 1) * $limit;

// Build base query for user's documents
$query = "SELECT 
    a.*, 
    k.nama_kategori,
    0 as is_favorite,
    0 as download_count
    FROM arsip a
    JOIN kategori k ON a.kategori_id = k.id
    WHERE a.uploader_id = :user_id";

$countQuery = "SELECT COUNT(*) as total 
    FROM arsip a
    JOIN kategori k ON a.kategori_id = k.id
    WHERE a.uploader_id = :user_id";

$params = [':user_id' => $user_id];
$countParams = [':user_id' => $user_id];

// Apply filters
if (!empty($search)) {
    $query .= " AND (a.judul LIKE :search OR a.deskripsi LIKE :search)";
    $countQuery .= " AND (a.judul LIKE :search OR a.deskripsi LIKE :search)";
    $searchParam = "%$search%";
    $params[':search'] = $searchParam;
    $countParams[':search'] = $searchParam;
}

if (!empty($kategori_id) && is_numeric($kategori_id)) {
    $query .= " AND a.kategori_id = :kategori_id";
    $countQuery .= " AND a.kategori_id = :kategori_id";
    $params[':kategori_id'] = $kategori_id;
    $countParams[':kategori_id'] = $kategori_id;
}

if (!empty($start_date)) {
    $query .= " AND DATE(a.tanggal_upload) >= :start_date";
    $countQuery .= " AND DATE(a.tanggal_upload) >= :start_date";
    $params[':start_date'] = $start_date;
    $countParams[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $query .= " AND DATE(a.tanggal_upload) <= :end_date";
    $countQuery .= " AND DATE(a.tanggal_upload) <= :end_date";
    $params[':end_date'] = $end_date;
    $countParams[':end_date'] = $end_date;
}

// Apply sorting
$sortOptions = [
    'tanggal_upload_desc' => 'a.tanggal_upload DESC',
    'tanggal_upload_asc' => 'a.tanggal_upload ASC',
    'judul_asc' => 'a.judul ASC',
    'judul_desc' => 'a.judul DESC',
    'file_size_desc' => 'a.file_size DESC',
    'download_count_desc' => 'download_count DESC'
];

$orderBy = $sortOptions[$sort] ?? 'a.tanggal_upload DESC';
$query .= " ORDER BY $orderBy LIMIT :limit OFFSET :offset";

// Get total count
try {
    $countStmt = $db->prepare($countQuery);
    foreach ($countParams as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $totalResult = $countStmt->fetch(PDO::FETCH_ASSOC);
    $totalItems = $totalResult['total'];
    $totalPages = ceil($totalItems / $limit);
} catch (PDOException $e) {
    error_log("Count query error: " . $e->getMessage());
    $totalItems = 0;
    $totalPages = 1;
}

// Get documents
$documents = [];
try {
    $stmt = $db->prepare($query);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        if ($key === ':limit' || $key === ':offset') {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue($key, $value);
        }
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Query error: " . $e->getMessage());
    showMessage('error', 'Terjadi kesalahan saat mengambil data.');
}

// Get categories for filter
$categories = [];
try {
    // Get only categories that user has documents in
    $catQuery = "SELECT DISTINCT k.id, k.nama_kategori 
                FROM kategori k
                JOIN arsip a ON k.id = a.kategori_id
                WHERE a.uploader_id = :user_id
                ORDER BY k.nama_kategori";
    $catStmt = $db->prepare($catQuery);
    $catStmt->bindParam(':user_id', $user_id);
    $catStmt->execute();
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Categories query error: " . $e->getMessage());
}

// Get user statistics
$user_stats = [];
try {
    $statsQuery = "SELECT 
        COUNT(*) as total_documents,
        COALESCE(SUM(file_size), 0) as total_storage,
        COUNT(DISTINCT kategori_id) as categories_used,
        (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id AND DATE(tanggal_upload) = CURDATE()) as today_uploads,
        (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id AND YEAR(tanggal_upload) = YEAR(CURDATE())) as year_uploads
        FROM arsip 
        WHERE uploader_id = :user_id";
    
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->bindParam(':user_id', $user_id);
    $statsStmt->execute();
    $user_stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("User stats query error: " . $e->getMessage());
}

// Get recent activity
$recent_activity = [];
try {
    $activityQuery = "SELECT aktivitas, waktu, details 
                     FROM log_aktivitas 
                     WHERE user_id = :user_id 
                     ORDER BY waktu DESC 
                     LIMIT 10";
    $activityStmt = $db->prepare($activityQuery);
    $activityStmt->bindParam(':user_id', $user_id);
    $activityStmt->execute();
    $recent_activity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Activity query error: " . $e->getMessage());
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['bulk_action']) && !empty($_POST['selected_docs'])) {
        $bulk_action = $_POST['bulk_action'];
        $selected_docs = $_POST['selected_docs'];
        
        // CSRF protection
        requireCSRF();
        
        // Rate limiting
        requireRateLimit('bulk_action', 5, 60);
        
        try {
            $db->beginTransaction();
            
            foreach ($selected_docs as $doc_id) {
                // Verify ownership
                $verifyQuery = "SELECT id FROM arsip WHERE id = :doc_id AND uploader_id = :user_id";
                $verifyStmt = $db->prepare($verifyQuery);
                $verifyStmt->bindParam(':doc_id', $doc_id);
                $verifyStmt->bindParam(':user_id', $user_id);
                $verifyStmt->execute();
                
                if ($verifyStmt->rowCount() > 0) {
                    switch ($bulk_action) {
                        case 'delete':
                            // Delete document
                            $deleteQuery = "DELETE FROM arsip WHERE id = :doc_id";
                            $deleteStmt = $db->prepare($deleteQuery);
                            $deleteStmt->bindParam(':doc_id', $doc_id);
                            $deleteStmt->execute();
                            logUserActivity('Menghapus dokumen (bulk)', "Arsip ID: $doc_id");
                            break;
                    }
                }
            }
            
            $db->commit();
            showMessage('success', 'Aksi berhasil diterapkan pada dokumen terpilih.');
            
            // Refresh page
            header("Location: my-arsip.php?" . $_SERVER['QUERY_STRING']);
            exit();
            
        } catch (PDOException $e) {
            $db->rollBack();
            error_log("Bulk action error: " . $e->getMessage());
            showMessage('error', 'Terjadi kesalahan saat memproses aksi.');
        }
    }
}

// Format file size
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 1) . ' ' . $sizes[$i];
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arsip Saya - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="header-left">
                    <h1>Arsip Saya</h1>
                    <p>Kelola semua dokumen yang Anda unggah</p>
                </div>
                <div class="header-right">
                    <a href="upload.php" class="btn-primary">
                        <span class="btn-icon">📤</span> Upload Baru
                    </a>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- User Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        <i>📄</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $user_stats['total_documents'] ?? 0; ?></h3>
                        <p>Total Dokumen</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        <i>💾</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatFileSize($user_stats['total_storage'] ?? 0); ?></h3>
                        <p>Penyimpanan Terpakai</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #8B5CF6;">
                        <i>📂</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $user_stats['categories_used'] ?? 0; ?></h3>
                        <p>Kategori Digunakan</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        <i>📈</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $user_stats['today_uploads'] ?? 0; ?></h3>
                        <p>Upload Hari Ini</p>
                    </div>
                </div>
            </div>
            
            <!-- Filter Section -->
            <div class="content-card">
                <div class="filter-section">
                    <h3>Filter & Pencarian</h3>
                    <form method="GET" class="filter-form" id="filterForm">
                        <div class="filter-grid">
                            <div class="filter-group">
                                <label for="search">Cari Dokumen</label>
                                <input type="text" 
                                       id="search" 
                                       name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Judul atau deskripsi...">
                            </div>
                            
                            <div class="filter-group">
                                <label for="kategori">Kategori</label>
                                <select id="kategori" name="kategori">
                                    <option value="">Semua Kategori</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo $kategori_id == $cat['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['nama_kategori']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="start_date">Tanggal Upload Dari</label>
                                <input type="date" 
                                       id="start_date" 
                                       name="start_date" 
                                       value="<?php echo htmlspecialchars($start_date); ?>">
                            </div>
                            
                            <div class="filter-group">
                                <label for="end_date">Sampai</label>
                                <input type="date" 
                                       id="end_date" 
                                       name="end_date" 
                                       value="<?php echo htmlspecialchars($end_date); ?>">
                            </div>
                            
                            <div class="filter-group">
                                <label for="sort">Urutkan Berdasarkan</label>
                                <select id="sort" name="sort">
                                    <option value="tanggal_upload_desc" <?php echo $sort == 'tanggal_upload_desc' ? 'selected' : ''; ?>>
                                        Tanggal Upload (Terbaru)
                                    </option>
                                    <option value="tanggal_upload_asc" <?php echo $sort == 'tanggal_upload_asc' ? 'selected' : ''; ?>>
                                        Tanggal Upload (Terlama)
                                    </option>
                                    <option value="judul_asc" <?php echo $sort == 'judul_asc' ? 'selected' : ''; ?>>
                                        Judul (A-Z)
                                    </option>
                                    <option value="judul_desc" <?php echo $sort == 'judul_desc' ? 'selected' : ''; ?>>
                                        Judul (Z-A)
                                    </option>
                                    <option value="file_size_desc" <?php echo $sort == 'file_size_desc' ? 'selected' : ''; ?>>
                                        Ukuran File (Terbesar)
                                    </option>
                                    <option value="download_count_desc" <?php echo $sort == 'download_count_desc' ? 'selected' : ''; ?>>
                                        Populer (Download Terbanyak)
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn-primary">
                                <span class="btn-icon">🔍</span> Terapkan Filter
                            </button>
                            <button type="button" class="btn-secondary" onclick="resetFilters()">
                                <span class="btn-icon">🔄</span> Reset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Bulk Actions -->
            <?php if (!empty($documents)): ?>
            <div class="content-card">
                <form method="POST" id="bulkForm">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="bulk-actions-bar">
                        <div class="bulk-select">
                            <input type="checkbox" id="selectAll">
                            <label for="selectAll">Pilih Semua</label>
                            <span class="selected-count" id="selectedCount">0 dokumen terpilih</span>
                        </div>
                        
                        <div class="bulk-actions">
                            <select name="bulk_action" id="bulkAction" required>
                                <option value="">Pilih Aksi...</option>
                                <option value="delete">Hapus Dokumen</option>
                            </select>
                            <button type="submit" class="btn-secondary" id="applyBulkAction">
                                Terapkan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Documents -->
            <div class="content-card">
                <div class="view-controls">
                    <div class="view-toggle">
                        <button class="view-btn <?php echo $view === 'grid' ? 'active' : ''; ?>" 
                                data-view="grid" title="Grid View" onclick="changeView('grid')">
                            <span class="view-icon">⏹️</span>
                        </button>
                        <button class="view-btn <?php echo $view === 'list' ? 'active' : ''; ?>" 
                                data-view="list" title="List View" onclick="changeView('list')">
                            <span class="view-icon">📋</span>
                        </button>
                        <button class="view-btn <?php echo $view === 'table' ? 'active' : ''; ?>" 
                                data-view="table" title="Table View" onclick="changeView('table')">
                            <span class="view-icon">📊</span>
                        </button>
                    </div>
                    
                    <div class="view-info">
                        <span class="info-text">
                            Menampilkan <?php echo count($documents); ?> dari <?php echo number_format($totalItems); ?> dokumen
                        </span>
                    </div>
                </div>
                
                <?php if (empty($documents)): ?>
                <div class="empty-state">
                    <div class="empty-icon">📄</div>
                    <h3>Belum ada dokumen</h3>
                    <p><?php echo !empty($search) || !empty($kategori_id) ? 
                        'Tidak ada dokumen yang sesuai dengan filter.' : 
                        'Mulai dengan mengupload dokumen pertama Anda.'; ?></p>
                    
                    <a href="upload.php" class="btn-primary">
                        <span class="btn-icon">📤</span> Upload Dokumen Pertama
                    </a>
                </div>
                <?php else: ?>
                
                <!-- Grid View -->
                <div class="documents-grid view-content" id="gridView" style="display: <?php echo $view === 'grid' ? 'grid' : 'none'; ?>;">
                    <?php foreach ($documents as $doc): ?>
                    <div class="document-card">
                        <div class="document-header">
                            <div class="document-check">
                                <input type="checkbox" 
                                       name="selected_docs[]" 
                                       value="<?php echo $doc['id']; ?>" 
                                       class="doc-checkbox"
                                       data-doc-id="<?php echo $doc['id']; ?>">
                            </div>
                            <div class="document-icon">
                                <?php echo getFileIcon($doc['file_name']); ?>
                            </div>
                            <div class="document-actions">
                                <div class="dropdown">
                                    <button class="more-btn" title="Lainnya">⋮</button>
                                    <div class="dropdown-menu">
                                        <a href="../shared/view-arsip.php?id=<?php echo $doc['id']; ?>" class="dropdown-item">
                                            <span class="item-icon">👁️</span> Lihat Detail
                                        </a>
                                        <a href="../shared/download.php?id=<?php echo $doc['id']; ?>" class="dropdown-item">
                                            <span class="item-icon">⬇️</span> Download
                                        </a>
                                        <a href="../shared/edit-arsip.php?id=<?php echo $doc['id']; ?>" class="dropdown-item">
                                            <span class="item-icon">✏️</span> Edit
                                        </a>
                                        <a href="#" class="dropdown-item delete-item" 
                                           onclick="confirmDelete('<?php echo addslashes($doc['judul']); ?>', 
                                                    '../shared/delete-arsip.php?id=<?php echo $doc['id']; ?>')">
                                            <span class="item-icon">🗑️</span> Hapus
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="document-body">
                            <h3 class="document-title" title="<?php echo htmlspecialchars($doc['judul']); ?>">
                                <a href="../shared/view-arsip.php?id=<?php echo $doc['id']; ?>">
                                    <?php echo htmlspecialchars(mb_strimwidth($doc['judul'], 0, 40, '...')); ?>
                                </a>
                            </h3>
                            
                            <?php if ($doc['deskripsi']): ?>
                            <p class="document-description">
                                <?php echo htmlspecialchars(mb_strimwidth($doc['deskripsi'], 0, 80, '...')); ?>
                            </p>
                            <?php endif; ?>
                            
                            <div class="document-meta">
                                <span class="meta-item category-badge">
                                    <?php echo htmlspecialchars($doc['nama_kategori']); ?>
                                </span>
                                <span class="meta-item">
                                    <span class="meta-icon">📏</span>
                                    <?php echo formatFileSize($doc['file_size']); ?>
                                </span>
                                <?php if ($doc['download_count'] > 0): ?>
                                <span class="meta-item">
                                    <span class="meta-icon">⬇️</span>
                                    <?php echo $doc['download_count']; ?>x
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="document-footer">
                            <div class="document-date">
                                <?php echo date('d/m/Y', strtotime($doc['tanggal_upload'])); ?>
                            </div>
                            
                            <div class="document-status">
                                <?php if ($doc['is_favorite']): ?>
                                <span class="favorite-badge" title="Favorit">⭐</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- List View -->
                <div class="documents-list view-content" id="listView" style="display: <?php echo $view === 'list' ? 'block' : 'none'; ?>;">
                    <?php foreach ($documents as $doc): ?>
                    <div class="list-item">
                        <div class="list-check">
                            <input type="checkbox" 
                                   name="selected_docs[]" 
                                   value="<?php echo $doc['id']; ?>" 
                                   class="doc-checkbox"
                                   data-doc-id="<?php echo $doc['id']; ?>">
                        </div>
                        
                        <div class="list-icon">
                            <?php echo getFileIcon($doc['file_name']); ?>
                        </div>
                        
                        <div class="list-content">
                            <div class="list-header">
                                <h3>
                                    <a href="../shared/view-arsip.php?id=<?php echo $doc['id']; ?>">
                                        <?php echo htmlspecialchars($doc['judul']); ?>
                                    </a>
                                </h3>
                                <div class="list-actions">
                                    <a href="../shared/edit-arsip.php?id=<?php echo $doc['id']; ?>" class="action-btn" title="Edit">
                                        ✏️
                                    </a>
                                    <a href="../shared/download.php?id=<?php echo $doc['id']; ?>" class="action-btn" title="Download">
                                        ⬇️
                                    </a>
                                    <a href="#" class="action-btn delete-btn" title="Hapus"
                                       onclick="confirmDelete('<?php echo addslashes($doc['judul']); ?>', 
                                                '../shared/delete-arsip.php?id=<?php echo $doc['id']; ?>')">
                                        🗑️
                                    </a>
                                </div>
                            </div>
                            
                            <div class="list-details">
                                <?php if ($doc['deskripsi']): ?>
                                <p class="list-description">
                                    <?php echo htmlspecialchars(mb_strimwidth($doc['deskripsi'], 0, 120, '...')); ?>
                                </p>
                                <?php endif; ?>
                                
                                <div class="list-meta">
                                    <span class="meta-item">
                                        <span class="meta-icon">📂</span>
                                        <?php echo htmlspecialchars($doc['nama_kategori']); ?>
                                    </span>
                                    <span class="meta-item">
                                        <span class="meta-icon">📏</span>
                                        <?php echo formatFileSize($doc['file_size']); ?>
                                    </span>
                                    <span class="meta-item">
                                        <span class="meta-icon">📅</span>
                                        <?php echo date('d/m/Y', strtotime($doc['tanggal_upload'])); ?>
                                    </span>
                                    <?php if ($doc['download_count'] > 0): ?>
                                    <span class="meta-item">
                                        <span class="meta-icon">⬇️</span>
                                        <?php echo $doc['download_count']; ?> download
                                    </span>
                                    <?php endif; ?>
                                    <?php if ($doc['is_favorite']): ?>
                                    <span class="meta-item favorite">
                                        <span class="meta-icon">⭐</span> Favorit
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Table View -->
                <div class="documents-table view-content" id="tableView" style="display: <?php echo $view === 'table' ? 'block' : 'none'; ?>;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th width="30px">
                                        <input type="checkbox" id="selectAllTable">
                                    </th>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Ukuran</th>
                                    <th>Tanggal Upload</th>
                                    <th>Download</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" 
                                               name="selected_docs[]" 
                                               value="<?php echo $doc['id']; ?>" 
                                               class="doc-checkbox"
                                               data-doc-id="<?php echo $doc['id']; ?>">
                                    </td>
                                    <td>
                                        <div class="table-doc-info">
                                            <div class="doc-icon-small">
                                                <?php echo getFileIcon($doc['file_name']); ?>
                                            </div>
                                            <div>
                                                <a href="../shared/view-arsip.php?id=<?php echo $doc['id']; ?>" class="doc-title">
                                                    <?php echo htmlspecialchars(mb_strimwidth($doc['judul'], 0, 50, '...')); ?>
                                                </a>
                                                <?php if ($doc['deskripsi']): ?>
                                                <div class="doc-description-small">
                                                    <?php echo htmlspecialchars(mb_strimwidth($doc['deskripsi'], 0, 60, '...')); ?>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="category-badge">
                                            <?php echo htmlspecialchars($doc['nama_kategori']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo formatFileSize($doc['file_size']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($doc['tanggal_upload'])); ?></td>
                                    <td class="text-center"><?php echo $doc['download_count']; ?></td>
                                    <td>
                                        <?php if ($doc['is_favorite']): ?>
                                        <span class="status-badge favorite">⭐ Favorit</span>
                                        <?php else: ?>
                                        <span class="status-badge">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="../shared/view-arsip.php?id=<?php echo $doc['id']; ?>" class="action-btn" title="Lihat">
                                                👁️
                                            </a>
                                            <a href="../shared/edit-arsip.php?id=<?php echo $doc['id']; ?>" class="action-btn" title="Edit">
                                                ✏️
                                            </a>
                                            <a href="../shared/download.php?id=<?php echo $doc['id']; ?>" class="action-btn" title="Download">
                                                ⬇️
                                            </a>
                                            <a href="#" class="action-btn delete-btn" title="Hapus"
                                               onclick="confirmDelete('<?php echo addslashes($doc['judul']); ?>', 
                                                        '../shared/delete-arsip.php?id=<?php echo $doc['id']; ?>')">
                                                🗑️
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" 
                       class="page-link prev">
                        ← Sebelumnya
                    </a>
                    <?php endif; ?>
                    
                    <div class="page-numbers">
                        <?php 
                        $startPage = max(1, $page - 2);
                        $endPage = min($totalPages, $page + 2);
                        
                        if ($startPage > 1) {
                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '" class="page-link">1</a>';
                            if ($startPage > 2) echo '<span class="page-dots">...</span>';
                        }
                        
                        for ($i = $startPage; $i <= $endPage; $i++): 
                        ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>
                        
                        if ($endPage < $totalPages) {
                            if ($endPage < $totalPages - 1) echo '<span class="page-dots">...</span>';
                            echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $totalPages])) . '" class="page-link">' . $totalPages . '</a>';
                        }
                        ?>
                    </div>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" 
                       class="page-link next">
                        Selanjutnya →
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <?php endif; ?>
            </div>
            
            <!-- Recent Activity -->
            <?php if (!empty($recent_activity)): ?>
            <div class="content-card">
                <h3>Aktivitas Terkini</h3>
                <div class="activity-timeline">
                    <?php foreach ($recent_activity as $activity): ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <?php 
                            $icon = '📝';
                            if (strpos($activity['aktivitas'], 'upload') !== false) $icon = '📤';
                            if (strpos($activity['aktivitas'], 'edit') !== false) $icon = '✏️';
                            if (strpos($activity['aktivitas'], 'hapus') !== false) $icon = '🗑️';
                            if (strpos($activity['aktivitas'], 'download') !== false) $icon = '⬇️';
                            echo $icon;
                            ?>
                        </div>
                        <div class="activity-content">
                            <div class="activity-text">
                                <?php echo htmlspecialchars($activity['aktivitas']); ?>
                                <?php if ($activity['details']): ?>
                                <div class="activity-details">
                                    <?php echo htmlspecialchars(mb_strimwidth($activity['details'], 0, 80, '...')); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="activity-time">
                                <?php echo date('d/m/Y H:i', strtotime($activity['waktu'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // View toggle
        const viewParam = '<?php echo $view; ?>';
        localStorage.setItem('myArsipView', viewParam);
        
        // Bulk selection
        const selectAll = document.getElementById('selectAll');
        const selectAllTable = document.getElementById('selectAllTable');
        const docCheckboxes = document.querySelectorAll('.doc-checkbox');
        const selectedCount = document.getElementById('selectedCount');
        const applyBulkBtn = document.getElementById('applyBulkAction');
        const bulkAction = document.getElementById('bulkAction');
        const bulkForm = document.getElementById('bulkForm');
        
        function updateSelection() {
            const checked = document.querySelectorAll('.doc-checkbox:checked');
            selectedCount.textContent = checked.length + ' dokumen terpilih';
            
            // Enable/disable bulk action button
            if (checked.length > 0 && bulkAction.value) {
                applyBulkBtn.disabled = false;
            } else {
                applyBulkBtn.disabled = true;
            }
        }
        
        // Select all checkboxes
        if (selectAll) {
            selectAll.addEventListener('change', function() {
                const isChecked = this.checked;
                docCheckboxes.forEach(cb => {
                    cb.checked = isChecked;
                });
                updateSelection();
            });
        }
        
        if (selectAllTable) {
            selectAllTable.addEventListener('change', function() {
                const isChecked = this.checked;
                docCheckboxes.forEach(cb => {
                    cb.checked = isChecked;
                });
                updateSelection();
            });
        }
        
        // Individual checkbox change
        docCheckboxes.forEach(cb => {
            cb.addEventListener('change', updateSelection);
        });
        
        // Bulk action change
        if (bulkAction) {
            bulkAction.addEventListener('change', function() {
                const checked = document.querySelectorAll('.doc-checkbox:checked');
                applyBulkBtn.disabled = checked.length === 0 || !this.value;
            });
        }
        
        // Bulk form submission
        if (bulkForm) {
            bulkForm.addEventListener('submit', function(e) {
                const checked = document.querySelectorAll('.doc-checkbox:checked');
                if (checked.length === 0) {
                    e.preventDefault();
                    alert('Pilih minimal satu dokumen.');
                    return false;
                }
                
                if (!bulkAction.value) {
                    e.preventDefault();
                    alert('Pilih aksi yang ingin dilakukan.');
                    return false;
                }
                
                // Confirm for delete action
                if (bulkAction.value === 'delete') {
                    if (!confirm(`Anda yakin ingin menghapus ${checked.length} dokumen terpilih?`)) {
                        e.preventDefault();
                        return false;
                    }
                }
                
                return true;
            });
        }
        
        // Date validation
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');
        
        if (startDate && endDate) {
            const today = new Date().toISOString().split('T')[0];
            startDate.max = endDate.value || today;
            endDate.min = startDate.value;
            endDate.max = today;
            
            startDate.addEventListener('change', function() {
                endDate.min = this.value;
                endDate.max = today;
            });
            
            endDate.addEventListener('change', function() {
                startDate.max = this.value;
            });
        }
        
        // Initialize selection count
        updateSelection();
    });
    
    function changeView(view) {
        // Update URL without reloading page
        const url = new URL(window.location);
        url.searchParams.set('view', view);
        window.history.replaceState({}, '', url);
        
        // Show/hide views
        document.getElementById('gridView').style.display = view === 'grid' ? 'grid' : 'none';
        document.getElementById('listView').style.display = view === 'list' ? 'block' : 'none';
        document.getElementById('tableView').style.display = view === 'table' ? 'block' : 'none';
        
        // Update active button
        document.querySelectorAll('.view-btn').forEach(btn => {
            btn.classList.remove('active');
            if (btn.dataset.view === view) {
                btn.classList.add('active');
            }
        });
        
        // Save preference
        localStorage.setItem('myArsipView', view);
    }
    
    function resetFilters() {
        const form = document.getElementById('filterForm');
        form.reset();
        form.submit();
    }
    
    function confirmDelete(itemName, deleteUrl) {
        if (confirm(`Apakah Anda yakin ingin menghapus "${itemName}"?`)) {
            window.location.href = deleteUrl;
        }
        return false;
    }
    </script>
    
    <style>
    /* Page Header */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        flex-wrap: wrap;
        gap: 20px;
    }
    
    .header-left h1 {
        margin-bottom: 5px;
        font-size: 24px;
        color: var(--primary);
    }
    
    .header-left p {
        color: var(--gray);
        margin: 0;
    }
    
    .btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        background: var(--secondary);
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: 500;
        transition: background 0.3s;
    }
    
    .btn-primary:hover {
        background: #0284C7;
    }
    
    .btn-icon {
        font-size: 14px;
    }
    
    /* Filter Section */
    .filter-section {
        margin-bottom: 0;
    }
    
    .filter-section h3 {
        margin-top: 0;
        margin-bottom: 20px;
        color: var(--primary);
    }
    
    .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }
    
    .filter-group label {
        display: block;
        margin-bottom: 5px;
        font-size: 12px;
        font-weight: 600;
        color: var(--gray);
    }
    
    .filter-group input,
    .filter-group select {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
        font-size: 14px;
    }
    
    .filter-actions {
        display: flex;
        gap: 10px;
        padding-top: 20px;
        border-top: 1px solid var(--light-gray);
    }
    
    .btn-secondary {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: var(--light);
        color: var(--dark);
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        transition: background 0.3s;
    }
    
    .btn-secondary:hover {
        background: var(--light-gray);
    }
    
    /* Bulk Actions */
    .bulk-actions-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        padding: 15px;
        background: var(--light);
        border-radius: 8px;
    }
    
    .bulk-select {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .bulk-select input[type="checkbox"] {
        width: 18px;
        height: 18px;
    }
    
    .bulk-select label {
        font-weight: 500;
        cursor: pointer;
    }
    
    .selected-count {
        font-size: 13px;
        color: var(--gray);
        background: white;
        padding: 4px 10px;
        border-radius: 15px;
    }
    
    .bulk-actions {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .bulk-actions select {
        padding: 8px 12px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
        min-width: 200px;
    }
    
    /* View Controls */
    .view-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .view-toggle {
        display: flex;
        gap: 5px;
        background: var(--light);
        padding: 4px;
        border-radius: 8px;
    }
    
    .view-btn {
        background: none;
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 6px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s;
    }
    
    .view-btn:hover {
        background: white;
    }
    
    .view-btn.active {
        background: white;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .view-icon {
        font-size: 16px;
    }
    
    .view-info .info-text {
        font-size: 14px;
        color: var(--gray);
    }
    
    /* Grid View */
    .documents-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .document-card {
        background: white;
        border: 1px solid var(--light-gray);
        border-radius: 10px;
        overflow: hidden;
        transition: all 0.3s;
        display: flex;
        flex-direction: column;
    }
    
    .document-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        border-color: var(--secondary);
    }
    
    .document-header {
        padding: 15px;
        background: var(--light);
        border-bottom: 1px solid var(--light-gray);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .document-check {
        flex-shrink: 0;
    }
    
    .document-check input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
    }
    
    .document-icon {
        font-size: 24px;
        margin: 0 10px;
    }
    
    .document-actions {
        position: relative;
    }
    
    .more-btn {
        background: none;
        border: none;
        font-size: 20px;
        cursor: pointer;
        padding: 0 5px;
        color: var(--gray);
        transition: color 0.3s;
    }
    
    .more-btn:hover {
        color: var(--dark);
    }
    
    .dropdown {
        position: relative;
    }
    
    .dropdown-menu {
        position: absolute;
        top: 100%;
        right: 0;
        background: white;
        border-radius: 8px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        min-width: 160px;
        display: none;
        z-index: 100;
    }
    
    .dropdown-menu.show {
        display: block;
    }
    
    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 15px;
        text-decoration: none;
        color: var(--dark);
        transition: background 0.3s;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .dropdown-item:last-child {
        border-bottom: none;
    }
    
    .dropdown-item:hover {
        background: var(--light);
    }
    
    .dropdown-item.delete-item {
        color: var(--danger);
    }
    
    .item-icon {
        font-size: 14px;
        width: 20px;
        text-align: center;
    }
    
    .document-body {
        padding: 15px;
        flex: 1;
    }
    
    .document-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--dark);
        margin: 0 0 10px 0;
        line-height: 1.4;
    }
    
    .document-title a {
        color: inherit;
        text-decoration: none;
    }
    
    .document-title a:hover {
        color: var(--secondary);
    }
    
    .document-description {
        font-size: 13px;
        color: var(--gray);
        line-height: 1.5;
        margin: 0 0 15px 0;
    }
    
    .document-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    
    .category-badge {
        background: var(--light);
        color: var(--dark);
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 500;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        color: var(--gray);
    }
    
    .meta-icon {
        font-size: 10px;
    }
    
    .document-footer {
        padding: 12px 15px;
        border-top: 1px solid var(--light-gray);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--light);
    }
    
    .document-date {
        font-size: 12px;
        color: var(--gray);
    }
    
    .favorite-badge {
        color: #FFD700;
        font-size: 14px;
    }
    
    /* List View */
    .documents-list {
        margin-bottom: 30px;
    }
    
    .list-item {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        padding: 15px;
        border-bottom: 1px solid var(--light-gray);
        transition: background 0.3s;
    }
    
    .list-item:hover {
        background: var(--light);
    }
    
    .list-item:last-child {
        border-bottom: none;
    }
    
    .list-check {
        flex-shrink: 0;
        padding-top: 3px;
    }
    
    .list-check input[type="checkbox"] {
        width: 18px;
        height: 18px;
    }
    
    .list-icon {
        font-size: 24px;
        flex-shrink: 0;
        margin-top: 3px;
    }
    
    .list-content {
        flex: 1;
    }
    
    .list-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 10px;
    }
    
    .list-header h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
    }
    
    .list-header h3 a {
        color: var(--dark);
        text-decoration: none;
    }
    
    .list-header h3 a:hover {
        color: var(--secondary);
    }
    
    .list-actions {
        display: flex;
        gap: 5px;
    }
    
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        background: var(--light);
        color: var(--dark);
        text-decoration: none;
        transition: all 0.3s;
        font-size: 14px;
    }
    
    .action-btn:hover {
        background: var(--light-gray);
        transform: translateY(-2px);
    }
    
    .delete-btn:hover {
        background: var(--danger);
        color: white;
    }
    
    .list-description {
        font-size: 13px;
        color: var(--gray);
        line-height: 1.5;
        margin: 0 0 10px 0;
    }
    
    .list-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
    }
    
    .list-meta .meta-item {
        font-size: 12px;
    }
    
    .list-meta .favorite {
        color: #D97706;
        font-weight: 500;
    }
    
    /* Table View */
    .table-responsive {
        overflow-x: auto;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
    }
    
    .data-table th {
        background: var(--light);
        padding: 12px 15px;
        text-align: left;
        font-weight: 600;
        color: var(--dark);
        border-bottom: 2px solid var(--light-gray);
        white-space: nowrap;
    }
    
    .data-table td {
        padding: 12px 15px;
        border-bottom: 1px solid var(--light-gray);
        vertical-align: top;
    }
    
    .data-table tbody tr:hover {
        background: var(--light);
    }
    
    .data-table input[type="checkbox"] {
        width: 18px;
        height: 18px;
    }
    
    .table-doc-info {
        display: flex;
        gap: 10px;
        align-items: flex-start;
    }
    
    .doc-icon-small {
        font-size: 20px;
        flex-shrink: 0;
        margin-top: 2px;
    }
    
    .doc-title {
        display: block;
        font-weight: 500;
        color: var(--dark);
        text-decoration: none;
        margin-bottom: 5px;
    }
    
    .doc-title:hover {
        color: var(--secondary);
    }
    
    .doc-description-small {
        font-size: 12px;
        color: var(--gray);
        line-height: 1.4;
    }
    
    .text-center {
        text-align: center;
    }
    
    .status-badge {
        display: inline-block;
        padding: 4px 10px;
        background: var(--light);
        color: var(--dark);
        border-radius: 15px;
        font-size: 11px;
        font-weight: 500;
    }
    
    .status-badge.favorite {
        background: #FEF3C7;
        color: #92400E;
    }
    
    .table-actions {
        display: flex;
        gap: 5px;
    }
    
    /* Activity Timeline */
    .activity-timeline {
        margin-top: 20px;
    }
    
    .activity-item {
        display: flex;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .activity-item:last-child {
        border-bottom: none;
    }
    
    .activity-icon {
        font-size: 20px;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--light);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    
    .activity-content {
        flex: 1;
    }
    
    .activity-text {
        font-weight: 500;
        color: var(--dark);
        margin-bottom: 5px;
    }
    
    .activity-details {
        font-size: 13px;
        color: var(--gray);
        margin-top: 5px;
        line-height: 1.4;
    }
    
    .activity-time {
        font-size: 12px;
        color: var(--gray);
    }
    
    /* Pagination */
    .pagination {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid var(--light-gray);
    }
    
    .page-link {
        padding: 8px 12px;
        background: var(--light);
        color: var(--dark);
        text-decoration: none;
        border-radius: 6px;
        font-size: 14px;
        transition: all 0.3s;
    }
    
    .page-link:hover {
        background: var(--light-gray);
    }
    
    .page-link.active {
        background: var(--secondary);
        color: white;
    }
    
    .page-numbers {
        display: flex;
        gap: 5px;
        align-items: center;
    }
    
    .page-dots {
        color: var(--gray);
        padding: 0 5px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .filter-grid {
            grid-template-columns: 1fr;
        }
        
        .bulk-actions-bar {
            flex-direction: column;
            align-items: stretch;
        }
        
        .bulk-select, .bulk-actions {
            width: 100%;
        }
        
        .bulk-actions select {
            min-width: 0;
            flex: 1;
        }
        
        .documents-grid {
            grid-template-columns: 1fr;
        }
        
        .list-header {
            flex-direction: column;
            gap: 10px;
        }
        
        .list-actions {
            align-self: flex-end;
        }
        
        .pagination {
            flex-direction: column;
            gap: 15px;
        }
        
        .page-numbers {
            order: -1;
        }
    }
    </style>
</body>
</html>