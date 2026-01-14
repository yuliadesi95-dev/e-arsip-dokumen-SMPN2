<?php
require_once '../config/functions.php';
requireRole('guru');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics for current user
$user_id = $_SESSION['user_id'];

// Query for user stats
$statsQuery = "SELECT 
    (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id) as total_arsip,
    (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id AND DATE(tanggal_upload) = CURDATE()) as today_uploads,
    (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id AND YEAR(tanggal_upload) = YEAR(CURDATE())) as year_uploads,
    (SELECT COALESCE(SUM(file_size), 0) FROM arsip WHERE uploader_id = :user_id) as total_size";

$statsStmt = $db->prepare($statsQuery);
$statsStmt->bindParam(':user_id', $user_id);
$statsStmt->execute();
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Format file size
function formatSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

// Get recent user uploads
$recentQuery = "SELECT a.*, k.nama_kategori 
               FROM arsip a 
               JOIN kategori k ON a.kategori_id = k.id 
               WHERE a.uploader_id = :user_id 
               ORDER BY a.tanggal_upload DESC 
               LIMIT 5";
$recentStmt = $db->prepare($recentQuery);
$recentStmt->bindParam(':user_id', $user_id);
$recentStmt->execute();
$recentUploads = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Get categories with user's document count
$catQuery = "SELECT k.nama_kategori, 
            (SELECT COUNT(*) FROM arsip WHERE kategori_id = k.id AND uploader_id = :user_id) as count
            FROM kategori k 
            HAVING count > 0 
            ORDER BY count DESC 
            LIMIT 5";
$catStmt = $db->prepare($catQuery);
$catStmt->bindParam(':user_id', $user_id);
$catStmt->execute();
$topCategories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Dashboard Guru</h1>
                <p>Selamat datang, <?php echo $_SESSION['nama_lengkap']; ?>!</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- User Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        <i>📁</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_arsip']; ?></h3>
                        <p>Total Arsip Anda</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        <i>📤</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['today_uploads']; ?></h3>
                        <p>Upload Hari Ini</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #8B5CF6;">
                        <i>📅</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['year_uploads']; ?></h3>
                        <p>Upload Tahun Ini</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        <i>💾</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatSize($stats['total_size']); ?></h3>
                        <p>Total Penyimpanan</p>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-widgets">
                <!-- Recent Uploads Widget -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Arsip Terbaru</h3>
                        <a href="my-arsip.php" class="btn-view-all">Lihat Semua</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUploads as $index => $arsip): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                            <?php echo $arsip['judul']; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge"><?php echo $arsip['nama_kategori']; ?></span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($arsip['tanggal_upload'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="../shared/view-arsip.php?id=<?php echo $arsip['id']; ?>" 
                                               class="btn-view">Lihat</a>
                                            <a href="../shared/download.php?id=<?php echo $arsip['id']; ?>" 
                                               class="btn-download">Download</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($recentUploads)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">
                                        <div class="empty-state-small">
                                            <p>Belum ada arsip yang diupload</p>
                                            <a href="upload.php" class="btn-primary">Upload Arsip Pertama</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Categories Widget -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Kategori Teratas</h3>
                    </div>
                    
                    <div class="categories-list">
                        <?php foreach ($topCategories as $cat): ?>
                        <div class="category-item">
                            <div class="category-name">
                                <span class="category-bullet"></span>
                                <?php echo $cat['nama_kategori']; ?>
                            </div>
                            <div class="category-count">
                                <span class="badge"><?php echo $cat['count']; ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($topCategories)): ?>
                        <div class="empty-state-small">
                            <p>Belum ada kategori dengan arsip</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Quick Actions -->
                    <div class="quick-actions-widget">
                        <h4>Aksi Cepat</h4>
                        <div class="quick-action-buttons">
                            <a href="upload.php" class="quick-action-btn">
                                <i>📤</i>
                                <span>Upload Baru</span>
                            </a>
                            <a href="my-arsip.php" class="quick-action-btn">
                                <i>📁</i>
                                <span>Arsip Saya</span>
                            </a>
                            <a href="profile.php" class="quick-action-btn">
                                <i>👤</i>
                                <span>Profil</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Activity Summary -->
            <div class="content-card">
                <h3>Ringkasan Aktivitas</h3>
                <div class="activity-summary">
                    <div class="summary-item">
                        <div class="summary-icon" style="background: #D1FAE5; color: #065F46;">
                            <i>✓</i>
                        </div>
                        <div class="summary-info">
                            <h4>Arsip Terupload</h4>
                            <p><?php echo $stats['total_arsip']; ?> dokumen</p>
                        </div>
                    </div>
                    
                    <div class="summary-item">
                        <div class="summary-icon" style="background: #DBEAFE; color: #1E40AF;">
                            <i>📅</i>
                        </div>
                        <div class="summary-info">
                            <h4>Aktivitas Hari Ini</h4>
                            <p><?php echo $stats['today_uploads']; ?> upload</p>
                        </div>
                    </div>
                    
                    <div class="summary-item">
                        <div class="summary-icon" style="background: #FEF3C7; color: #92400E;">
                            <i>📊</i>
                        </div>
                        <div class="summary-info">
                            <h4>Kategori Aktif</h4>
                            <p><?php echo count($topCategories); ?> kategori</p>
                        </div>
                    </div>
                    
                    <div class="summary-item">
                        <div class="summary-icon" style="background: #FCE7F3; color: #9D174D;">
                            <i>⏱️</i>
                        </div>
                        <div class="summary-info">
                            <h4>Rata-rata Upload</h4>
                            <p><?php echo $stats['total_arsip'] > 0 ? round($stats['total_arsip'] / 30, 1) : 0; ?>/bulan</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/dashboard.js"></script>
    <style>
    .empty-state-small {
        text-align: center;
        padding: 30px;
        color: var(--gray);
    }
    
    .empty-state-small .btn-primary {
        margin-top: 10px;
        padding: 8px 16px;
        font-size: 14px;
    }
    
    .categories-list {
        margin-bottom: 30px;
    }
    
    .category-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .category-item:last-child {
        border-bottom: none;
    }
    
    .category-name {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
    }
    
    .category-bullet {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--secondary);
    }
    
    .quick-actions-widget {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid var(--light-gray);
    }
    
    .quick-actions-widget h4 {
        margin-bottom: 15px;
        font-size: 16px;
        color: var(--primary);
    }
    
    .quick-action-buttons {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }
    
    .quick-action-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 15px 10px;
        background: var(--light);
        border-radius: 8px;
        text-decoration: none;
        color: var(--dark);
        transition: all 0.3s;
    }
    
    .quick-action-btn:hover {
        background: var(--light-gray);
        transform: translateY(-2px);
    }
    
    .quick-action-btn i {
        font-size: 20px;
        margin-bottom: 5px;
    }
    
    .quick-action-btn span {
        font-size: 12px;
        text-align: center;
    }
    
    .activity-summary {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .summary-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: white;
        border-radius: 8px;
        border: 1px solid var(--light-gray);
    }
    
    .summary-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }
    
    .summary-info h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
        color: var(--dark);
    }
    
    .summary-info p {
        margin: 0;
        font-size: 12px;
        color: var(--gray);
    }
    
    .text-center {
        text-align: center;
    }
    </style>
</body>
</html>