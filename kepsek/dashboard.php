<?php
require_once '../config/functions.php';
requireRole('kepsek');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get overall statistics
$statsQuery = "SELECT 
    (SELECT COUNT(*) FROM arsip) as total_arsip,
    (SELECT COUNT(*) FROM users WHERE role = 'guru' AND status = 'active') as total_guru,
    (SELECT COUNT(DISTINCT uploader_id) FROM arsip) as active_uploaders,
    (SELECT COUNT(*) FROM arsip WHERE tanggal_upload >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as monthly_uploads,
    (SELECT COUNT(*) FROM kategori) as total_kategori,
    (SELECT COALESCE(SUM(file_size), 0) FROM arsip) as total_storage";

$statsStmt = $db->query($statsQuery);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

// Format file size
function formatSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}

// Get monthly upload trend
$trendQuery = "SELECT 
    DATE_FORMAT(tanggal_upload, '%Y-%m') as month,
    COUNT(*) as count
    FROM arsip 
    WHERE tanggal_upload >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal_upload, '%Y-%m')
    ORDER BY month";
$trendStmt = $db->query($trendQuery);
$trendData = $trendStmt->fetchAll(PDO::FETCH_ASSOC);

// Get top uploaders
$topUploadersQuery = "SELECT 
    u.nama_lengkap,
    u.role,
    COUNT(a.id) as upload_count,
    COALESCE(SUM(a.file_size), 0) as total_size
    FROM users u 
    LEFT JOIN arsip a ON u.id = a.uploader_id
    WHERE u.role = 'guru'
    GROUP BY u.id
    ORDER BY upload_count DESC
    LIMIT 5";
$topUploadersStmt = $db->query($topUploadersQuery);
$topUploaders = $topUploadersStmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent important documents
$recentQuery = "SELECT a.*, u.nama_lengkap, k.nama_kategori 
               FROM arsip a 
               JOIN users u ON a.uploader_id = u.id 
               JOIN kategori k ON a.kategori_id = k.id 
               WHERE k.nama_kategori IN ('SK (Surat Keputusan)', 'Laporan', 'Nilai Siswa')
               ORDER BY a.tanggal_upload DESC 
               LIMIT 10";
$recentStmt = $db->query($recentQuery);
$recentDocuments = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Get category distribution
$categoryQuery = "SELECT 
    k.nama_kategori,
    COUNT(a.id) as count,
    ROUND(COUNT(a.id) * 100.0 / (SELECT COUNT(*) FROM arsip), 1) as percentage
    FROM kategori k 
    LEFT JOIN arsip a ON k.id = a.kategori_id
    GROUP BY k.id
    ORDER BY count DESC";
$categoryStmt = $db->query($categoryQuery);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kepala Sekolah - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Dashboard Kepala Sekolah</h1>
                <p>Monitoring sistem E-Arsip SMPN 2 Kualuh Leidong</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Executive Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        <i>📊</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_arsip']; ?></h3>
                        <p>Total Dokumen</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        <i>👨‍🏫</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_guru']; ?></h3>
                        <p>Guru Aktif</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #8B5CF6;">
                        <i>📈</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['monthly_uploads']; ?></h3>
                        <p>Upload Bulan Ini</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        <i>💾</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatSize($stats['total_storage']); ?></h3>
                        <p>Penyimpanan Terpakai</p>
                    </div>
                </div>
            </div>
            
            <div class="dashboard-widgets">
                <!-- Important Documents -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Dokumen Penting Terbaru</h3>
                        <a href="monitoring.php" class="btn-view-all">Lihat Semua</a>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Dokumen</th>
                                    <th>Kategori</th>
                                    <th>Pengunggah</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentDocuments as $index => $doc): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td>
                                        <div style="max-width: 250px;">
                                            <strong><?php echo $doc['judul']; ?></strong>
                                            <?php if ($doc['deskripsi']): ?>
                                            <small class="text-muted d-block"><?php echo substr($doc['deskripsi'], 0, 50) . '...'; ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge 
                                            <?php echo $doc['nama_kategori'] == 'SK (Surat Keputusan)' ? 'badge-warning' : 
                                                   ($doc['nama_kategori'] == 'Laporan' ? 'badge-info' : 'badge-success'); ?>">
                                            <?php echo $doc['nama_kategori']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $doc['nama_lengkap']; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($doc['tanggal_upload'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Top Uploaders -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Guru Paling Aktif</h3>
                    </div>
                    
                    <div class="uploaders-list">
                        <?php foreach ($topUploaders as $index => $uploader): ?>
                        <div class="uploader-item">
                            <div class="uploader-rank">
                                <span class="rank-badge">#<?php echo $index + 1; ?></span>
                            </div>
                            <div class="uploader-info">
                                <div class="uploader-name">
                                    <strong><?php echo $uploader['nama_lengkap']; ?></strong>
                                </div>
                                <div class="uploader-stats">
                                    <span class="stat"><?php echo $uploader['upload_count']; ?> dokumen</span>
                                    <span class="stat"><?php echo formatSize($uploader['total_size']); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Category Distribution -->
                    <div class="category-distribution">
                        <h4>Distribusi Kategori</h4>
                        <?php foreach ($categories as $cat): ?>
                        <div class="category-bar">
                            <div class="category-label">
                                <span><?php echo $cat['nama_kategori']; ?></span>
                                <span><?php echo $cat['percentage']; ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $cat['percentage']; ?>%;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- System Overview -->
            <div class="content-card">
                <h3>Ringkasan Sistem</h3>
                <div class="overview-grid">
                    <div class="overview-item">
                        <div class="overview-icon" style="background: #DBEAFE;">
                            <i>👥</i>
                        </div>
                        <div class="overview-content">
                            <h4>Pengguna Aktif</h4>
                            <p><?php echo $stats['active_uploaders']; ?> dari <?php echo $stats['total_guru']; ?> guru aktif mengupload</p>
                        </div>
                    </div>
                    
                    <div class="overview-item">
                        <div class="overview-icon" style="background: #D1FAE5;">
                            <i>📂</i>
                        </div>
                        <div class="overview-content">
                            <h4>Kategori Dokumen</h4>
                            <p><?php echo $stats['total_kategori']; ?> kategori tersedia</p>
                        </div>
                    </div>
                    
                    <div class="overview-item">
                        <div class="overview-icon" style="background: #FEF3C7;">
                            <i>📅</i>
                        </div>
                        <div class="overview-content">
                            <h4>Rata-rata Upload</h4>
                            <p><?php echo round($stats['monthly_uploads'] / 30, 1); ?> dokumen per hari</p>
                        </div>
                    </div>
                    
                    <div class="overview-item">
                        <div class="overview-icon" style="background: #FCE7F3;">
                            <i>📈</i>
                        </div>
                        <div class="overview-content">
                            <h4>Trend Upload</h4>
                            <p>Stabil dalam 6 bulan terakhir</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Reports -->
            <div class="content-card">
                <div class="card-header">
                    <h3>Laporan Cepat</h3>
                    <a href="laporan.php" class="btn-primary">Buat Laporan</a>
                </div>
                
                <div class="report-options">
                    <a href="laporan.php?type=monthly" class="report-card">
                        <div class="report-icon">📅</div>
                        <div class="report-info">
                            <h4>Laporan Bulanan</h4>
                            <p>Ringkasan aktivitas bulan ini</p>
                        </div>
                    </a>
                    
                    <a href="laporan.php?type=category" class="report-card">
                        <div class="report-icon">📂</div>
                        <div class="report-info">
                            <h4>Per Kategori</h4>
                            <p>Distribusi dokumen per kategori</p>
                        </div>
                    </a>
                    
                    <a href="laporan.php?type=user" class="report-card">
                        <div class="report-icon">👨‍🏫</div>
                        <div class="report-info">
                            <h4>Per Guru</h4>
                            <p>Kinerja upload per guru</p>
                        </div>
                    </a>
                    
                    <a href="laporan.php?type=custom" class="report-card">
                        <div class="report-icon">🔍</div>
                        <div class="report-info">
                            <h4>Laporan Kustom</h4>
                            <p>Buat laporan sesuai kebutuhan</p>
                        </div>
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/dashboard.js"></script>
    <style>
    .uploaders-list {
        margin-bottom: 30px;
    }
    
    .uploader-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .uploader-item:last-child {
        border-bottom: none;
    }
    
    .uploader-rank .rank-badge {
        background: var(--primary);
        color: white;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 12px;
    }
    
    .uploader-info {
        flex: 1;
    }
    
    .uploader-name {
        margin-bottom: 5px;
        font-size: 14px;
    }
    
    .uploader-stats {
        display: flex;
        gap: 15px;
        font-size: 12px;
        color: var(--gray);
    }
    
    .category-distribution {
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid var(--light-gray);
    }
    
    .category-distribution h4 {
        margin-bottom: 15px;
        font-size: 16px;
        color: var(--primary);
    }
    
    .category-bar {
        margin-bottom: 12px;
    }
    
    .category-label {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
        font-size: 12px;
        color: var(--gray);
    }
    
    .progress-bar {
        height: 6px;
        background: var(--light-gray);
        border-radius: 3px;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        background: var(--secondary);
        border-radius: 3px;
        transition: width 0.3s;
    }
    
    .overview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .overview-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        background: white;
        border-radius: 8px;
        border: 1px solid var(--light-gray);
    }
    
    .overview-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    
    .overview-content h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
        color: var(--dark);
    }
    
    .overview-content p {
        margin: 0;
        font-size: 12px;
        color: var(--gray);
    }
    
    .report-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .report-card {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 20px;
        background: var(--light);
        border-radius: 8px;
        text-decoration: none;
        color: inherit;
        transition: all 0.3s;
        border: 2px solid transparent;
    }
    
    .report-card:hover {
        background: white;
        border-color: var(--secondary);
        transform: translateY(-2px);
    }
    
    .report-icon {
        font-size: 30px;
        flex-shrink: 0;
    }
    
    .report-info h4 {
        margin: 0 0 5px 0;
        font-size: 14px;
        color: var(--dark);
    }
    
    .report-info p {
        margin: 0;
        font-size: 12px;
        color: var(--gray);
    }
    
    .text-muted {
        color: var(--gray) !important;
    }
    
    .d-block {
        display: block !important;
    }
    </style>
</body>
</html>