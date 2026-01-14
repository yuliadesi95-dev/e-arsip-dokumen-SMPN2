<?php
require_once '../config/functions.php';
require_once '../includes/auth-check.php';
require_once '../config/database.php';

// Check permission
if (!hasPermission('search_docs') && !hasPermission('view_all_docs') && !hasPermission('manage_all_docs')) {
    showMessage('error', 'Anda tidak memiliki akses ke halaman ini.');
    header('Location: ' . getDashboardUrl());
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Initialize variables
$search = $_GET['search'] ?? '';
$kategori_id = $_GET['kategori'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$uploader_id = $_GET['uploader'] ?? '';
$sort = $_GET['sort'] ?? 'tanggal_upload_desc';
$page = $_GET['page'] ?? 1;

// Validate and sanitize inputs
$page = max(1, intval($page));
$limit = 20;
$offset = ($page - 1) * $limit;

// Build base query
$query = "SELECT 
    a.*, 
    u.nama_lengkap as uploader_name,
    u.role as uploader_role,
    k.nama_kategori
    FROM arsip a
    JOIN users u ON a.uploader_id = u.id
    JOIN kategori k ON a.kategori_id = k.id
    WHERE 1=1";

$countQuery = "SELECT COUNT(*) as total 
    FROM arsip a
    JOIN users u ON a.uploader_id = u.id
    JOIN kategori k ON a.kategori_id = k.id
    WHERE 1=1";

$params = [];
$countParams = [];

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

if (!empty($uploader_id) && is_numeric($uploader_id)) {
    $query .= " AND a.uploader_id = :uploader_id";
    $countQuery .= " AND a.uploader_id = :uploader_id";
    $params[':uploader_id'] = $uploader_id;
    $countParams[':uploader_id'] = $uploader_id;
}

// Apply sorting
$sortOptions = [
    'tanggal_upload_desc' => 'a.tanggal_upload DESC',
    'tanggal_upload_asc' => 'a.tanggal_upload ASC',
    'judul_asc' => 'a.judul ASC',
    'judul_desc' => 'a.judul DESC',
    'kategori_asc' => 'k.nama_kategori ASC',
    'file_size_desc' => 'a.file_size DESC'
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
    $catQuery = "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori";
    $catStmt = $db->query($catQuery);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Categories query error: " . $e->getMessage());
}

// Get uploaders for filter
$uploaders = [];
if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'kepsek') {
    try {
        $uploaderQuery = "SELECT id, nama_lengkap, role FROM users WHERE status = 'active' ORDER BY nama_lengkap";
        $uploaderStmt = $db->query($uploaderQuery);
        $uploaders = $uploaderStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Uploaders query error: " . $e->getMessage());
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
function getFileIcon($file_type) {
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
    
    $extension = pathinfo($file_type, PATHINFO_EXTENSION);
    return $icons[strtolower($extension)] ?? '📄';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Arsip Dokumen - E-Arsip</title>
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
                    <h1>Arsip Dokumen</h1>
                    <p>Kelola dan telusuri semua dokumen arsip</p>
                </div>
                <div class="header-right">
                    <div class="stat-badge">
                        <span class="stat-icon">📄</span>
                        <span class="stat-text"><?php echo number_format($totalItems); ?> Dokumen</span>
                    </div>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Filter Section -->
            <div class="content-card">
                <div class="filter-section">
                    <h3>Filter & Pencarian</h3>
                    <form method="GET" class="filter-form" id="filterForm">
                        <div class="filter-grid">
                            <!-- Search -->
                            <div class="filter-group">
                                <label for="search">Cari Dokumen</label>
                                <input type="text" 
                                       id="search" 
                                       name="search" 
                                       value="<?php echo htmlspecialchars($search); ?>" 
                                       placeholder="Kata kunci judul/deskripsi...">
                            </div>
                            
                            <!-- Category -->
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
                            
                            <!-- Date Range -->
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
                            
                            <!-- Uploader (Admin & Kepsek only) -->
                            <?php if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'kepsek'): ?>
                            <div class="filter-group">
                                <label for="uploader">Pengunggah</label>
                                <select id="uploader" name="uploader">
                                    <option value="">Semua Pengguna</option>
                                    <?php foreach ($uploaders as $uploader): ?>
                                    <option value="<?php echo $uploader['id']; ?>" 
                                        <?php echo $uploader_id == $uploader['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($uploader['nama_lengkap']); ?> 
                                        (<?php echo $uploader['role']; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Sort -->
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
                                    <option value="kategori_asc" <?php echo $sort == 'kategori_asc' ? 'selected' : ''; ?>>
                                        Kategori (A-Z)
                                    </option>
                                    <option value="file_size_desc" <?php echo $sort == 'file_size_desc' ? 'selected' : ''; ?>>
                                        Ukuran File (Terbesar)
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn-primary">
                                <span class="btn-icon">🔍</span> Terapkan Filter
                            </button>
                            <button type="button" class="btn-secondary" onclick="resetFilters()">
                                <span class="btn-icon">🔄</span> Reset Filter
                            </button>
                            <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="admin/kategori.php" class="btn-secondary">
                                <span class="btn-icon">📂</span> Kelola Kategori
                            </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Documents Grid/List View -->
            <div class="content-card">
                <div class="view-controls">
                    <div class="view-toggle">
                        <button class="view-btn active" data-view="grid" title="Grid View">
                            <span class="view-icon">⏹️</span>
                        </button>
                        <button class="view-btn" data-view="list" title="List View">
                            <span class="view-icon">📋</span>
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
                    <h3>Tidak ada dokumen ditemukan</h3>
                    <p><?php echo !empty($search) || !empty($kategori_id) || !empty($start_date) ? 
                        'Coba ubah filter pencarian Anda.' : 
                        'Belum ada dokumen yang diupload ke sistem.'; ?></p>
                    
                    <?php if ($_SESSION['role'] === 'guru' || $_SESSION['role'] === 'admin'): ?>
                    <a href="../guru/upload.php" class="btn-primary">
                        <span class="btn-icon">📤</span> Upload Dokumen Pertama
                    </a>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                
                <!-- Grid View -->
                <div class="documents-grid view-content" id="gridView">
                    <?php foreach ($documents as $doc): ?>
                    <div class="document-card">
                        <div class="document-header">
                            <div class="document-icon">
                                <?php echo getFileIcon($doc['file_name']); ?>
                            </div>
                            <div class="document-actions">
                                

                                <div class="dropdown">
                                    <button class="more-btn" title="Lainnya">⋮</button>
                                    <div class="dropdown-menu">
                                        <a href="view-arsip.php?id=<?php echo $doc['id']; ?>" class="dropdown-item">
                                            <span class="item-icon">👁️</span> Lihat Detail
                                        </a>
                                        <a href="download.php?id=<?php echo $doc['id']; ?>" class="dropdown-item">
                                            <span class="item-icon">⬇️</span> Download
                                        </a>
                                        
                                        <?php if (canEditDocument($doc['id'])): ?>
                                        <a href="edit-arsip.php?id=<?php echo $doc['id']; ?>" class="dropdown-item">
                                            <span class="item-icon">✏️</span> Edit
                                        </a>
                                        <?php endif; ?>
                                        
                                        <?php if (canDeleteDocument($doc['id'])): ?>
                                        <a href="#" class="dropdown-item delete-item" 
                                           onclick="confirmDelete('<?php echo addslashes($doc['judul']); ?>', 
                                                    'delete-arsip.php?id=<?php echo $doc['id']; ?>')">
                                            <span class="item-icon">🗑️</span> Hapus
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="document-body">
                            <h3 class="document-title" title="<?php echo htmlspecialchars($doc['judul']); ?>">
                                <?php echo htmlspecialchars(mb_strimwidth($doc['judul'], 0, 50, '...')); ?>
                            </h3>
                            
                            <?php if ($doc['deskripsi']): ?>
                            <p class="document-description">
                                <?php echo htmlspecialchars(mb_strimwidth($doc['deskripsi'], 0, 100, '...')); ?>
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
                            </div>
                        </div>
                        
                        <div class="document-footer">
                            <div class="uploader-info">
                                <div class="uploader-avatar">
                                    <?php echo strtoupper(substr($doc['uploader_name'], 0, 1)); ?>
                                </div>
                                <div class="uploader-details">
                                    <span class="uploader-name"><?php echo htmlspecialchars($doc['uploader_name']); ?></span>
                                    <span class="upload-date"><?php echo date('d/m/Y', strtotime($doc['tanggal_upload'])); ?></span>
                                </div>
                            </div>
                            
                            <a href="view-arsip.php?id=<?php echo $doc['id']; ?>" class="btn-view">
                                <span class="btn-icon">👁️</span> Lihat
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- List View -->
                <div class="documents-list view-content" id="listView" style="display: none;">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th width="50px"></th>
                                    <th>Judul Dokumen</th>
                                    <th>Kategori</th>
                                    <th>Pengunggah</th>
                                    <th>Tanggal</th>
                                    <th>Ukuran</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td>
                                        <div class="document-title-sm">
                                            <a href="view-arsip.php?id=<?php echo $doc['id']; ?>">
                                                <?php echo htmlspecialchars($doc['judul']); ?>
                                            </a>
                                        </div>
                                        <?php if ($doc['deskripsi']): ?>
                                        <div class="document-description-sm">
                                            <?php echo htmlspecialchars(mb_strimwidth($doc['deskripsi'], 0, 80, '...')); ?>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="category-badge">
                                            <?php echo htmlspecialchars($doc['nama_kategori']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="uploader-info-sm">
                                            <div class="uploader-avatar-sm">
                                                <?php echo strtoupper(substr($doc['uploader_name'], 0, 1)); ?>
                                            </div>
                                            <span class="uploader-name-sm"><?php echo htmlspecialchars($doc['uploader_name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($doc['tanggal_upload'])); ?></td>
                                    <td><?php echo formatFileSize($doc['file_size']); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="view-arsip.php?id=<?php echo $doc['id']; ?>" class="btn-view" title="Lihat">
                                                👁️
                                            </a>
                                            <a href="download.php?id=<?php echo $doc['id']; ?>" class="btn-download" title="Download">
                                                ⬇️
                                            </a>
                                            
                                            <?php if (canEditDocument($doc['id'])): ?>
                                            <a href="edit-arsip.php?id=<?php echo $doc['id']; ?>" class="btn-edit" title="Edit">
                                                ✏️
                                            </a>
                                            <?php endif; ?>
                                            
                                            <?php if (canDeleteDocument($doc['id'])): ?>
                                            <a href="#" class="btn-delete" title="Hapus"
                                               onclick="confirmDelete('<?php echo addslashes($doc['judul']); ?>', 
                                                        'delete-arsip.php?id=<?php echo $doc['id']; ?>')">
                                                🗑️
                                            </a>
                                            <?php endif; ?>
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
                        
                        <?php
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
            
            <!-- Quick Stats -->
            <?php if (!empty($documents)): ?>
            <div class="content-card">
                <h3>Statistik Arsip</h3>
                <div class="quick-stats">
                    <?php
                    // Calculate stats
                    $totalSize = array_sum(array_column($documents, 'file_size'));
                    $pdfCount = count(array_filter($documents, function($doc) {
                        return strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION)) === 'pdf';
                    }));
                    $imageCount = count(array_filter($documents, function($doc) {
                        $ext = strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION));
                        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif']);
                    }));
                    $docCount = count(array_filter($documents, function($doc) {
                        $ext = strtolower(pathinfo($doc['file_name'], PATHINFO_EXTENSION));
                        return in_array($ext, ['doc', 'docx']);
                    }));
                    ?>
                    
                    <div class="stat-item">
                        <div class="stat-icon" style="background: #0EA5E9;">
                            📄
                        </div>
                        <div class="stat-info">
                            <h4><?php echo count($documents); ?></h4>
                            <p>Dokumen</p>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon" style="background: #22C55E;">
                            💾
                        </div>
                        <div class="stat-info">
                            <h4><?php echo formatFileSize($totalSize); ?></h4>
                            <p>Total Ukuran</p>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon" style="background: #8B5CF6;">
                            📕
                        </div>
                        <div class="stat-info">
                            <h4><?php echo $pdfCount; ?></h4>
                            <p>File PDF</p>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon" style="background: #F59E0B;">
                            🖼️
                        </div>
                        <div class="stat-info">
                            <h4><?php echo $imageCount; ?></h4>
                            <p>Gambar</p>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon" style="background: #EF4444;">
                            📝
                        </div>
                        <div class="stat-info">
                            <h4><?php echo $docCount; ?></h4>
                            <p>Dokumen Word</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // View toggle
        const viewBtns = document.querySelectorAll('.view-btn');
        const gridView = document.getElementById('gridView');
        const listView = document.getElementById('listView');
        
        viewBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const view = this.dataset.view;
                
                // Update active button
                viewBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                // Show/hide views
                if (view === 'grid') {
                    gridView.style.display = 'grid';
                    listView.style.display = 'none';
                } else {
                    gridView.style.display = 'none';
                    listView.style.display = 'block';
                }
                
                // Save preference
                localStorage.setItem('documentView', view);
            });
        });
        
        // Load saved view preference
        const savedView = localStorage.getItem('documentView') || 'grid';
        const savedBtn = document.querySelector(`.view-btn[data-view="${savedView}"]`);
        if (savedBtn) {
            savedBtn.click();
        }
        
        // Dropdown menus
        const moreBtns = document.querySelectorAll('.more-btn');
        moreBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const dropdown = this.nextElementSibling;
                
                // Close other dropdowns
                document.querySelectorAll('.dropdown-menu.show').forEach(d => {
                    if (d !== dropdown) d.classList.remove('show');
                });
                
                // Toggle current dropdown
                dropdown.classList.toggle('show');
            });
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-menu.show').forEach(d => {
                d.classList.remove('show');
            });
        });
        
        // Date validation
        const startDate = document.getElementById('start_date');
        const endDate = document.getElementById('end_date');
        
        if (startDate && endDate) {
            startDate.max = endDate.value;
            endDate.min = startDate.value;
            
            startDate.addEventListener('change', function() {
                endDate.min = this.value;
            });
            
            endDate.addEventListener('change', function() {
                startDate.max = this.value;
            });
        }
    });
    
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
    .header-left h1 {
        margin-bottom: 5px;
    }
    
    .header-right {
        display: flex;
        align-items: center;
    }
    
    .stat-badge {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: var(--light);
        border-radius: 20px;
        font-size: 14px;
    }
    
    .stat-icon {
        font-size: 16px;
    }
    
    /* Filter Section */
    .filter-section {
        margin-bottom: 0;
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
    
    .btn-icon {
        margin-right: 5px;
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
    
    /* Documents Grid View */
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
    
    .document-icon {
        font-size: 32px;
    }
    
    .document-actions {
        display: flex;
        gap: 5px;
        align-items: center;
    }
    
    .favorite-form {
        margin: 0;
    }
    
    .favorite-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 5px;
        border-radius: 4px;
        transition: background 0.3s;
    }
    
    .favorite-btn:hover {
        background: rgba(0,0,0,0.05);
    }
    
    .favorite-icon {
        font-size: 18px;
        color: #ccc;
        transition: color 0.3s;
    }
    
    .favorite-icon.favorited {
        color: #FFD700;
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
        min-width: 180px;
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
        padding: 15px;
        border-top: 1px solid var(--light-gray);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .uploader-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .uploader-avatar {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background: var(--secondary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 12px;
    }
    
    .uploader-details {
        display: flex;
        flex-direction: column;
    }
    
    .uploader-name {
        font-size: 12px;
        font-weight: 500;
    }
    
    .upload-date {
        font-size: 10px;
        color: var(--gray);
    }
    
    .btn-view {
        padding: 6px 12px;
        background: var(--secondary);
        color: white;
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        transition: background 0.3s;
    }
    
    .btn-view:hover {
        background: #0284C7;
    }
    
    /* Documents List View */
    .documents-list .document-info {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .document-icon-sm {
        font-size: 20px;
    }
    
    .document-details {
        flex: 1;
    }
    
    .document-description-sm {
        font-size: 12px;
        color: var(--gray);
        margin-top: 2px;
    }
    
    .uploader-info-sm {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    
    .uploader-avatar-sm {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--secondary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 10px;
    }
    
    .uploader-name-sm {
        font-size: 13px;
    }
    
    .favorite-form-inline {
        display: inline;
    }
    
    .favorite-btn-inline {
        background: none;
        border: none;
        cursor: pointer;
        padding: 0;
    }
    
    /* Quick Stats */
    .quick-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
        margin-top: 20px;
    }
    
    .quick-stats .stat-item {
        background: white;
        border: 1px solid var(--light-gray);
        border-radius: 8px;
        padding: 15px;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .quick-stats .stat-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }
    
    .quick-stats .stat-info h4 {
        margin: 0;
        font-size: 18px;
        color: var(--dark);
    }
    
    .quick-stats .stat-info p {
        margin: 5px 0 0 0;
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
        .filter-grid {
            grid-template-columns: 1fr;
        }
        
        .documents-grid {
            grid-template-columns: 1fr;
        }
        
        .quick-stats {
            grid-template-columns: repeat(2, 1fr);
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