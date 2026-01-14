<?php
require_once '../config/functions.php';
requireLogin();
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$search_query = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$kategori_filter = isset($_GET['kategori']) ? sanitize($_GET['kategori']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get all categories for filter
$catQuery = "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori";
$catStmt = $db->query($catQuery);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Build search query based on user role
$where = "WHERE 1=1";
$countWhere = "WHERE 1=1";

// Role-based visibility
if ($user_role === 'guru') {
    $where .= " AND a.uploader_id = :user_id";
    $countWhere .= " AND a.uploader_id = :user_id";
} elseif ($user_role === 'kepsek') {
    // Kepsek can see all documents
    // No additional restriction
}

// Search filter
if (!empty($search_query)) {
    $where .= " AND (a.judul LIKE :search OR a.deskripsi LIKE :search)";
    $countWhere .= " AND (a.judul LIKE :search OR a.deskripsi LIKE :search)";
}

// Category filter
if (!empty($kategori_filter)) {
    $where .= " AND a.kategori_id = :kategori_id";
    $countWhere .= " AND a.kategori_id = :kategori_id";
}

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM arsip a $countWhere";
$countStmt = $db->prepare($countQuery);

if ($user_role === 'guru') {
    $countStmt->bindParam(':user_id', $user_id);
}
if (!empty($search_query)) {
    $searchTerm = '%' . $search_query . '%';
    $countStmt->bindParam(':search', $searchTerm);
}
if (!empty($kategori_filter)) {
    $countStmt->bindParam(':kategori_id', $kategori_filter);
}

$countStmt->execute();
$countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
$total_results = $countResult['total'];
$total_pages = ceil($total_results / $per_page);

// Get search results
$query = "SELECT a.id, a.judul, a.deskripsi, a.file_size, a.tanggal_upload, 
                 k.nama_kategori, u.nama_lengkap
          FROM arsip a
          JOIN kategori k ON a.kategori_id = k.id
          JOIN users u ON a.uploader_id = u.id
          $where
          ORDER BY a.tanggal_upload DESC
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

if ($user_role === 'guru') {
    $stmt->bindParam(':user_id', $user_id);
}
if (!empty($search_query)) {
    $searchTerm = '%' . $search_query . '%';
    $stmt->bindParam(':search', $searchTerm);
}
if (!empty($kategori_filter)) {
    $stmt->bindParam(':kategori_id', $kategori_filter);
}

$stmt->bindParam(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format file size
function formatSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

// Page title
$page_title = 'Pencarian Arsip - E-Arsip';
$page_description = 'Cari dan filter arsip dokumen';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Pencarian Arsip</h1>
                <p>Cari dokumen yang Anda butuhkan</p>
            </div>

            <?php displayMessage(); ?>

            <!-- Search Form -->
            <div class="content-card">
                <form method="GET" class="search-form">
                    <div class="search-input-group">
                        <input type="text" name="q" placeholder="Cari judul atau deskripsi arsip..." 
                               value="<?php echo htmlspecialchars($search_query); ?>" class="search-input">
                        <button type="submit" class="btn-search">🔍 Cari</button>
                    </div>

                    <div class="search-filters">
                        <div class="filter-group">
                            <label for="kategori">Filter Kategori:</label>
                            <select name="kategori" id="kategori" onchange="this.form.submit()">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo ($kategori_filter == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo $cat['nama_kategori']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if (!empty($search_query) || !empty($kategori_filter)): ?>
                        <a href="search.php" class="btn-secondary">Hapus Filter</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Search Results Summary -->
            <div class="content-card">
                <div class="results-summary">
                    <h3>
                        Hasil Pencarian
                        <?php if (!empty($search_query)): ?>
                            untuk "<strong><?php echo htmlspecialchars($search_query); ?></strong>"
                        <?php endif; ?>
                    </h3>
                    <p class="result-count">
                        Ditemukan <strong><?php echo $total_results; ?></strong> dokumen
                    </p>
                </div>

                <!-- Search Results -->
                <?php if ($total_results > 0): ?>

                    <div class="search-results-list">
                        <?php foreach ($results as $index => $arsip): ?>
                        <div class="result-item">
                            <div class="result-header">
                                <h4>
                                    <a href="view-arsip.php?id=<?php echo $arsip['id']; ?>">
                                        <?php echo htmlspecialchars($arsip['judul']); ?>
                                    </a>
                                </h4>
                                <span class="result-date">
                                    <?php echo date('d/m/Y H:i', strtotime($arsip['tanggal_upload'])); ?>
                                </span>
                            </div>

                            <div class="result-meta">
                                <span class="meta-item">
                                    <strong>Kategori:</strong> 
                                    <span class="badge"><?php echo $arsip['nama_kategori']; ?></span>
                                </span>
                                <span class="meta-item">
                                    <strong>Guru:</strong> <?php echo $arsip['nama_lengkap']; ?>
                                </span>
                                <span class="meta-item">
                                    <strong>Ukuran:</strong> <?php echo formatSize($arsip['file_size']); ?>
                                </span>
                            </div>

                            <div class="result-description">
                                <?php 
                                $desc = htmlspecialchars($arsip['deskripsi']);
                                echo (strlen($desc) > 150) ? substr($desc, 0, 150) . '...' : $desc;
                                ?>
                            </div>

                            <div class="result-actions">
                                <a href="view-arsip.php?id=<?php echo $arsip['id']; ?>" class="btn-view">
                                    👁️ Lihat Detail
                                </a>
                                <a href="download.php?id=<?php echo $arsip['id']; ?>" class="btn-download">
                                    ⬇️ Download
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                        <a href="search.php?q=<?php echo urlencode($search_query); ?>&kategori=<?php echo $kategori_filter; ?>&page=1" 
                           class="page-link">«</a>
                        <a href="search.php?q=<?php echo urlencode($search_query); ?>&kategori=<?php echo $kategori_filter; ?>&page=<?php echo $page - 1; ?>" 
                           class="page-link">‹</a>
                        <?php endif; ?>

                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                        <a href="search.php?q=<?php echo urlencode($search_query); ?>&kategori=<?php echo $kategori_filter; ?>&page=<?php echo $i; ?>" 
                           class="page-link <?php echo ($i === $page) ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                        <a href="search.php?q=<?php echo urlencode($search_query); ?>&kategori=<?php echo $kategori_filter; ?>&page=<?php echo $page + 1; ?>" 
                           class="page-link">›</a>
                        <a href="search.php?q=<?php echo urlencode($search_query); ?>&kategori=<?php echo $kategori_filter; ?>&page=<?php echo $total_pages; ?>" 
                           class="page-link">»</a>
                        <?php endif; ?>

                        <span class="page-info">Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></span>
                    </div>
                    <?php endif; ?>

                <?php else: ?>

                    <!-- No Results -->
                    <div class="empty-state">
                        <div class="empty-icon">🔍</div>
                        <h3>Tidak Ada Hasil</h3>
                        <p>
                            <?php if (!empty($search_query) || !empty($kategori_filter)): ?>
                                Tidak ditemukan arsip sesuai kriteria pencarian Anda.
                                <br>Coba gunakan kata kunci yang berbeda.
                            <?php else: ?>
                                Mulai dengan mengetik kata kunci di kolom pencarian.
                            <?php endif; ?>
                        </p>
                    </div>

                <?php endif; ?>

            </div>
        </main>
    </div>

    <?php include '../includes/footer.php'; ?>

    <style>
    .search-form {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .search-input-group {
        display: flex;
        gap: 8px;
    }

    .search-input {
        flex: 1;
        padding: 12px 16px;
        border: 2px solid #ddd;
        border-radius: 8px;
        font-size: 16px;
        transition: border-color 0.3s;
    }

    .search-input:focus {
        outline: none;
        border-color: #0EA5E9;
    }

    .btn-search {
        padding: 12px 24px;
        background: #0EA5E9;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s;
    }

    .btn-search:hover {
        background: #0284C7;
    }

    .search-filters {
        display: flex;
        gap: 16px;
        align-items: center;
        flex-wrap: wrap;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .filter-group label {
        font-weight: 600;
        white-space: nowrap;
    }

    .filter-group select {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        min-width: 200px;
    }

    .results-summary {
        margin-bottom: 24px;
    }

    .results-summary h3 {
        margin: 0 0 8px 0;
    }

    .result-count {
        color: #666;
        margin: 0;
    }

    .search-results-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-bottom: 24px;
    }

    .result-item {
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 16px;
        transition: all 0.3s;
    }

    .result-item:hover {
        border-color: #0EA5E9;
        box-shadow: 0 2px 8px rgba(14, 165, 233, 0.1);
    }

    .result-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 12px;
        gap: 16px;
    }

    .result-header h4 {
        margin: 0;
        flex: 1;
    }

    .result-header a {
        color: #0EA5E9;
        text-decoration: none;
        font-weight: 600;
    }

    .result-header a:hover {
        text-decoration: underline;
    }

    .result-date {
        font-size: 14px;
        color: #999;
        white-space: nowrap;
    }

    .result-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 12px;
        padding-bottom: 12px;
        border-bottom: 1px solid #f0f0f0;
    }

    .meta-item {
        font-size: 14px;
        color: #666;
    }

    .meta-item .badge {
        background: #0EA5E9;
        color: white;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 12px;
    }

    .result-description {
        color: #666;
        font-size: 14px;
        line-height: 1.5;
        margin-bottom: 12px;
    }

    .result-actions {
        display: flex;
        gap: 8px;
    }

    .btn-view, .btn-download {
        padding: 8px 16px;
        font-size: 14px;
        border: none;
        border-radius: 6px;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.3s;
    }

    .btn-view {
        background: #0EA5E9;
        color: white;
    }

    .btn-view:hover {
        background: #0284C7;
    }

    .btn-download {
        background: #22C55E;
        color: white;
    }

    .btn-download:hover {
        background: #16A34A;
    }

    .btn-secondary {
        padding: 8px 16px;
        background: #f0f0f0;
        border: none;
        border-radius: 6px;
        text-decoration: none;
        cursor: pointer;
        color: #333;
        font-weight: 600;
    }

    .btn-secondary:hover {
        background: #e0e0e0;
    }

    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 4px;
        margin-top: 24px;
        padding-top: 16px;
        border-top: 1px solid #ddd;
    }

    .page-link {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        text-decoration: none;
        color: #0EA5E9;
        transition: all 0.3s;
    }

    .page-link:hover {
        background: #f0f0f0;
    }

    .page-link.active {
        background: #0EA5E9;
        color: white;
        border-color: #0EA5E9;
    }

    .page-info {
        margin-left: 16px;
        color: #999;
        font-size: 14px;
    }

    .empty-state {
        text-align: center;
        padding: 48px 24px;
    }

    .empty-icon {
        font-size: 64px;
        margin-bottom: 16px;
    }

    .empty-state h3 {
        margin: 16px 0;
        color: #333;
    }

    .empty-state p {
        color: #999;
        line-height: 1.6;
    }
    </style>
</body>
</html>
