<?php
require_once '../config/functions.php';
requireRole('kepsek');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Default date range: current month
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : date('Y-m-d');
$kategori_filter = isset($_GET['kategori']) ? sanitize($_GET['kategori']) : '';

// Get all categories for filter dropdown
$catQuery = "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori";
$catStmt = $db->query($catQuery);
$categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

// Build where clause for queries with table alias 'a'
$whereClause = "WHERE a.tanggal_upload BETWEEN :start_date AND :end_date";
// Where clause without alias for queries without 'a' prefix
$whereClauseNoAlias = "WHERE tanggal_upload BETWEEN :start_date AND :end_date";
$params = [
    ':start_date' => $start_date . ' 00:00:00',
    ':end_date' => $end_date . ' 23:59:59'
];

if ($kategori_filter) {
    $whereClause .= " AND a.kategori_id = :kategori_id";
    $params[':kategori_id'] = $kategori_filter;
}

// Overall statistics
$statsQuery = "SELECT 
    COUNT(DISTINCT a.id) as total_arsip,
    COUNT(DISTINCT a.uploader_id) as total_guru,
    COUNT(DISTINCT a.kategori_id) as total_kategori,
    COALESCE(SUM(a.file_size), 0) as total_size
    FROM arsip a
    $whereClause";

$statsStmt = $db->prepare($statsQuery);
foreach ($params as $key => $value) {
    $statsStmt->bindValue($key, $value);
}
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

// Top uploaders
$uploadersQuery = "SELECT 
    u.id,
    u.nama_lengkap,
    COUNT(a.id) as jumlah_arsip,
    COALESCE(SUM(a.file_size), 0) as total_size
    FROM users u
    LEFT JOIN arsip a ON u.id = a.uploader_id AND a.tanggal_upload BETWEEN :start_date AND :end_date
    WHERE u.role = 'guru'
    GROUP BY u.id, u.nama_lengkap
    ORDER BY jumlah_arsip DESC
    LIMIT 10";

$uploadersStmt = $db->prepare($uploadersQuery);
$uploadersStmt->bindValue(':start_date', $params[':start_date']);
$uploadersStmt->bindValue(':end_date', $params[':end_date']);
$uploadersStmt->execute();
$topUploaders = $uploadersStmt->fetchAll(PDO::FETCH_ASSOC);

// Category statistics
$categoryStatsQuery = "SELECT 
    k.id,
    k.nama_kategori,
    COUNT(a.id) as jumlah_arsip,
    COALESCE(SUM(a.file_size), 0) as total_size
    FROM kategori k
    LEFT JOIN arsip a ON k.id = a.kategori_id AND a.tanggal_upload BETWEEN :start_date AND :end_date
    GROUP BY k.id, k.nama_kategori
    ORDER BY jumlah_arsip DESC";

$categoryStatsStmt = $db->prepare($categoryStatsQuery);
$categoryStatsStmt->bindValue(':start_date', $params[':start_date']);
$categoryStatsStmt->bindValue(':end_date', $params[':end_date']);
$categoryStatsStmt->execute();
$categoryStats = $categoryStatsStmt->fetchAll(PDO::FETCH_ASSOC);

// Recent uploads
$recentQuery = "SELECT 
    a.id,
    a.judul,
    u.nama_lengkap,
    k.nama_kategori,
    a.tanggal_upload,
    a.file_size
    FROM arsip a
    JOIN users u ON a.uploader_id = u.id
    JOIN kategori k ON a.kategori_id = k.id
    $whereClause
    ORDER BY a.tanggal_upload DESC
    LIMIT 20";

$recentStmt = $db->prepare($recentQuery);
foreach ($params as $key => $value) {
    $recentStmt->bindValue($key, $value);
}
$recentStmt->execute();
$recentArsip = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Daily upload trend
$trendQuery = "SELECT 
    DATE(tanggal_upload) as tanggal,
    COUNT(*) as jumlah
    FROM arsip
    $whereClauseNoAlias
    GROUP BY DATE(tanggal_upload)
    ORDER BY tanggal DESC
    LIMIT 30";

$trendStmt = $db->prepare($trendQuery);
foreach ($params as $key => $value) {
    $trendStmt->bindValue($key, $value);
}
$trendStmt->execute();
$trendData = $trendStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Arsip - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <h1>Laporan Arsip</h1>
                <p>Analisis dan statistik pengarsipan dokumen</p>
            </div>

            <?php displayMessage(); ?>

            <!-- Filter Section -->
            <div class="content-card">
                <h3>Filter Laporan</h3>
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label for="start_date">Tanggal Mulai</label>
                        <input type="date" id="start_date" name="start_date" 
                               value="<?php echo $start_date; ?>">
                    </div>

                    <div class="form-group">
                        <label for="end_date">Tanggal Akhir</label>
                        <input type="date" id="end_date" name="end_date" 
                               value="<?php echo $end_date; ?>">
                    </div>

                    <div class="form-group">
                        <label for="kategori">Kategori</label>
                        <select id="kategori" name="kategori">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo ($kategori_filter == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo $cat['nama_kategori']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-primary">Tampilkan Laporan</button>
                        <a href="laporan.php" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        📁
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_arsip']; ?></h3>
                        <p>Total Arsip</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        👨‍🏫
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_guru']; ?></h3>
                        <p>Guru Aktif</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: #8B5CF6;">
                        🏷️
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $stats['total_kategori']; ?></h3>
                        <p>Kategori</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        💾
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatSize($stats['total_size']); ?></h3>
                        <p>Total Penyimpanan</p>
                    </div>
                </div>
            </div>

            <!-- Main Reports -->
            <div class="dashboard-widgets">
                <!-- Category Report -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Laporan Per Kategori</h3>
                    </div>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>Jumlah Arsip</th>
                                    <th>Ukuran Total</th>
                                    <th>Persentase</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $totalArsip = $stats['total_arsip'] ?: 1;
                                foreach ($categoryStats as $cat): 
                                    $percentage = ($cat['jumlah_arsip'] / $totalArsip) * 100;
                                ?>
                                <tr>
                                    <td><?php echo $cat['nama_kategori']; ?></td>
                                    <td><?php echo $cat['jumlah_arsip']; ?></td>
                                    <td><?php echo formatSize($cat['total_size']); ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress" style="width: <?php echo $percentage; ?>%;">
                                                <?php echo number_format($percentage, 1); ?>%
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>

                                <?php if (empty($categoryStats)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">Tidak ada data</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top Uploaders -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Guru dengan Upload Terbanyak</h3>
                    </div>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Guru</th>
                                    <th>Jumlah Arsip</th>
                                    <th>Total Ukuran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topUploaders as $uploader): ?>
                                <tr>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-small">
                                                <?php echo strtoupper(substr($uploader['nama_lengkap'], 0, 1)); ?>
                                            </div>
                                            <?php echo $uploader['nama_lengkap']; ?>
                                        </div>
                                    </td>
                                    <td><?php echo $uploader['jumlah_arsip']; ?></td>
                                    <td><?php echo formatSize($uploader['total_size']); ?></td>
                                </tr>
                                <?php endforeach; ?>

                                <?php if (empty($topUploaders)): ?>
                                <tr>
                                    <td colspan="3" class="text-center">Tidak ada data</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Upload Trend -->
            <div class="content-card">
                <h3>Tren Upload (30 Hari Terakhir)</h3>
                <canvas id="trendChart" style="max-height: 300px;"></canvas>
            </div>

            <!-- Recent Uploads -->
            <div class="content-card">
                <h3>Upload Terbaru</h3>

                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Judul Arsip</th>
                                <th>Guru</th>
                                <th>Kategori</th>
                                <th>Tanggal Upload</th>
                                <th>Ukuran File</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentArsip as $index => $arsip): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <a href="../shared/view-arsip.php?id=<?php echo $arsip['id']; ?>">
                                        <?php echo htmlspecialchars(substr($arsip['judul'], 0, 50)); ?>
                                    </a>
                                </td>
                                <td><?php echo $arsip['nama_lengkap']; ?></td>
                                <td>
                                    <span class="badge"><?php echo $arsip['nama_kategori']; ?></span>
                                </td>
                                <td><?php echo date('d/m/Y H:i', strtotime($arsip['tanggal_upload'])); ?></td>
                                <td><?php echo formatSize($arsip['file_size']); ?></td>
                            </tr>
                            <?php endforeach; ?>

                            <?php if (empty($recentArsip)): ?>
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada upload dalam periode ini</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
    // Trend Chart
    const trendData = <?php echo json_encode($trendData); ?>;
    
    if (trendData.length > 0) {
        const labels = trendData.map(d => d.tanggal).reverse();
        const values = trendData.map(d => d.jumlah).reverse();
        
        const ctx = document.getElementById('trendChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Upload',
                    data: values,
                    borderColor: '#0EA5E9',
                    backgroundColor: 'rgba(14, 165, 233, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointBackgroundColor: '#0EA5E9',
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: true }
                },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } }
                }
            }
        });
    }
    </script>

    <style>
    .filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 16px;
        align-items: flex-end;
    }

    .filter-form .form-group {
        margin-bottom: 0;
    }

    .form-group label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        font-size: 14px;
    }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
    }

    .form-actions {
        display: flex;
        gap: 8px;
    }

    .progress-bar {
        background: #f0f0f0;
        border-radius: 6px;
        height: 24px;
        overflow: hidden;
    }

    .progress {
        background: linear-gradient(90deg, #0EA5E9, #22C55E);
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 12px;
        font-weight: 600;
        transition: width 0.3s;
    }

    .text-center {
        text-align: center;
        color: #999;
    }
    </style>
</body>
</html>
