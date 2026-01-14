<?php
require_once '../config/functions.php';
requireRole('admin');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Get statistics
$stats = [];
$queries = [
    'total_arsip' => "SELECT COUNT(*) as total FROM arsip",
    'total_users' => "SELECT COUNT(*) as total FROM users WHERE status = 'active'",
    'total_kategori' => "SELECT COUNT(*) as total FROM kategori",
    'today_uploads' => "SELECT COUNT(*) as total FROM arsip WHERE DATE(tanggal_upload) = CURDATE()"
];

foreach ($queries as $key => $query) {
    $stmt = $db->query($query);
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// Get recent uploads
$recentQuery = "SELECT a.*, u.nama_lengkap, k.nama_kategori 
                FROM arsip a 
                JOIN users u ON a.uploader_id = u.id 
                JOIN kategori k ON a.kategori_id = k.id 
                ORDER BY a.tanggal_upload DESC 
                LIMIT 10";
$recentStmt = $db->query($recentQuery);
$recentUploads = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Dashboard Admin</h1>
                <p>Selamat datang, <?php echo $_SESSION['nama_lengkap']; ?>!</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        <i>📁</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_arsip']; ?></h3>
                        <p>Total Arsip</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        <i>👥</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_users']; ?></h3>
                        <p>Pengguna Aktif</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #EF4444;">
                        <i>📂</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_kategori']; ?></h3>
                        <p>Kategori</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        <i>📤</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['today_uploads']; ?></h3>
                        <p>Upload Hari Ini</p>
                    </div>
                </div>
            </div>
            
            <!-- Recent Uploads -->
            <div class="content-card">
                <div class="card-header">
                    <h2>Upload Terbaru</h2>
                    <a href="arsip.php" class="btn-view-all">Lihat Semua</a>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th>Pengunggah</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentUploads as $index => $arsip): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td><?php echo $arsip['judul']; ?></td>
                                <td><span class="badge"><?php echo $arsip['nama_kategori']; ?></span></td>
                                <td><?php echo $arsip['nama_lengkap']; ?></td>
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
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <h2>Aksi Cepat</h2>
                <div class="action-grid">
                    <a href="users.php" class="action-card">
                        <div class="action-icon">👥</div>
                        <h3>Kelola Pengguna</h3>
                        <p>Manage users</p>
                    </a>
                    
                    <a href="kategori.php" class="action-card">
                        <div class="action-icon">📂</div>
                        <h3>Kelola Kategori</h3>
                        <p>Manage categories</p>
                    </a>
                    
                    <a href="../shared/arsip.php" class="action-card">
                        <div class="action-icon">📁</div>
                        <h3>Kelola Arsip</h3>
                        <p>Manage documents</p>
                    </a>
                    
                    <a href="backup.php" class="action-card">
                        <div class="action-icon">💾</div>
                        <h3>Backup Data</h3>
                        <p>Export database</p>
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>