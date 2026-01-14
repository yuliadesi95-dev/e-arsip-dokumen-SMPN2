<?php
require_once '../config/functions.php';
require_once '../includes/auth-check.php';
requireRole('kepsek');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Initialize variables
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');
$kategori_id = $_GET['kategori'] ?? '';
$guru_id = $_GET['guru'] ?? '';
$search = $_GET['search'] ?? '';

// Validate inputs
$year = is_numeric($year) ? intval($year) : date('Y');
$month = is_numeric($month) && $month >= 1 && $month <= 12 ? intval($month) : date('m');

// Get statistics
$stats = [];
try {
    // Total documents
    $totalQuery = "SELECT COUNT(*) as total FROM arsip WHERE deleted_at IS NULL";
    $totalStmt = $db->query($totalQuery);
    $stats['total_documents'] = $totalStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total users
    $usersQuery = "SELECT COUNT(*) as total FROM users WHERE status = 'active'";
    $usersStmt = $db->query($usersQuery);
    $stats['total_users'] = $usersStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Total storage
    $storageQuery = "SELECT COALESCE(SUM(file_size), 0) as total FROM arsip WHERE deleted_at IS NULL";
    $storageStmt = $db->query($storageQuery);
    $stats['total_storage'] = $storageStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Monthly uploads
    $monthlyQuery = "SELECT COUNT(*) as total 
                     FROM arsip 
                     WHERE YEAR(tanggal_upload) = :year 
                     AND MONTH(tanggal_upload) = :month 
                     AND deleted_at IS NULL";
    $monthlyStmt = $db->prepare($monthlyQuery);
    $monthlyStmt->bindParam(':year', $year);
    $monthlyStmt->bindParam(':month', $month);
    $monthlyStmt->execute();
    $stats['monthly_uploads'] = $monthlyStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    // Today's uploads
    $todayQuery = "SELECT COUNT(*) as total 
                   FROM arsip 
                   WHERE DATE(tanggal_upload) = CURDATE() 
                   AND deleted_at IS NULL";
    $todayStmt = $db->query($todayQuery);
    $stats['today_uploads'] = $todayStmt->fetch(PDO::FETCH_ASSOC)['total'];
    
} catch (PDOException $e) {
    error_log("Statistics query error: " . $e->getMessage());
    $stats = array_fill_keys(['total_documents', 'total_users', 'total_storage', 'monthly_uploads', 'today_uploads'], 0);
}

// Get monthly upload trend
$monthly_trend = [];
try {
    $trendQuery = "SELECT 
        DATE_FORMAT(tanggal_upload, '%Y-%m') as month,
        COUNT(*) as upload_count,
        COALESCE(SUM(file_size), 0) as total_size
        FROM arsip 
        WHERE tanggal_upload >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        AND deleted_at IS NULL
        GROUP BY DATE_FORMAT(tanggal_upload, '%Y-%m')
        ORDER BY month";
    $trendStmt = $db->query($trendQuery);
    $monthly_trend = $trendStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Trend query error: " . $e->getMessage());
}

// Get top uploaders
$top_uploaders = [];
try {
    $uploadersQuery = "SELECT 
        u.id,
        u.nama_lengkap,
        u.role,
        COUNT(a.id) as upload_count,
        COALESCE(SUM(a.file_size), 0) as total_size,
        MAX(a.tanggal_upload) as last_upload
        FROM users u
        LEFT JOIN arsip a ON u.id = a.uploader_id AND a.deleted_at IS NULL
        WHERE u.status = 'active' AND u.role = 'guru'
        GROUP BY u.id
        ORDER BY upload_count DESC
        LIMIT 10";
    $uploadersStmt = $db->query($uploadersQuery);
    $top_uploaders = $uploadersStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Top uploaders query error: " . $e->getMessage());
}

// Get category distribution
$category_distribution = [];
try {
    $categoryQuery = "SELECT 
        k.id,
        k.nama_kategori,
        COUNT(a.id) as document_count,
        COALESCE(SUM(a.file_size), 0) as total_size,
        ROUND(COUNT(a.id) * 100.0 / (SELECT COUNT(*) FROM arsip WHERE deleted_at IS NULL), 1) as percentage
        FROM kategori k
        LEFT JOIN arsip a ON k.id = a.kategori_id AND a.deleted_at IS NULL
        GROUP BY k.id
        ORDER BY document_count DESC";
    $categoryStmt = $db->query($categoryQuery);
    $category_distribution = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Category distribution query error: " . $e->getMessage());
}

// Get recent uploads
$recent_uploads = [];
try {
    $recentQuery = "SELECT 
        a.*,
        u.nama_lengkap as uploader_name,
        k.nama_kategori
        FROM arsip a
        JOIN users u ON a.uploader_id = u.id
        JOIN kategori k ON a.kategori_id = k.id
        WHERE a.deleted_at IS NULL
        ORDER BY a.tanggal_upload DESC
        LIMIT 10";
    $recentStmt = $db->query($recentQuery);
    $recent_uploads = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Recent uploads query error: " . $e->getMessage());
}

// Get system activity
$system_activity = [];
try {
    $activityQuery = "SELECT 
        l.*,
        u.nama_lengkap,
        u.role
        FROM log_aktivitas l
        LEFT JOIN users u ON l.user_id = u.id
        ORDER BY l.waktu DESC
        LIMIT 15";
    $activityStmt = $db->query($activityQuery);
    $system_activity = $activityStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("System activity query error: " . $e->getMessage());
}

// Get all teachers for filter
$teachers = [];
try {
    $teachersQuery = "SELECT id, nama_lengkap FROM users WHERE role = 'guru' AND status = 'active' ORDER BY nama_lengkap";
    $teachersStmt = $db->query($teachersQuery);
    $teachers = $teachersStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Teachers query error: " . $e->getMessage());
}

// Get all categories for filter
$categories = [];
try {
    $catQuery = "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori";
    $catStmt = $db->query($catQuery);
    $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Categories query error: " . $e->getMessage());
}

// Format file size
function formatFileSize($bytes) {
    if ($bytes == 0) return '0 Bytes';
    $k = 1024;
    $sizes = ['Bytes', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return number_format($bytes / pow($k, $i), 1) . ' ' . $sizes[$i];
}

// Get month name
function getMonthName($month) {
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $months[$month] ?? 'Unknown';
}

// Generate years for dropdown
$current_year = date('Y');
$years = range($current_year - 5, $current_year);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Arsip - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <div class="header-left">
                    <h1>Monitoring Arsip</h1>
                    <p>Pantau aktivitas dan statistik sistem arsip</p>
                </div>
                <div class="header-right">
                    <div class="date-selector">
                        <select id="yearSelect" onchange="updateDateFilter()">
                            <?php foreach ($years as $y): ?>
                            <option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>>
                                <?php echo $y; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <select id="monthSelect" onchange="updateDateFilter()">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php echo $m == $month ? 'selected' : ''; ?>>
                                <?php echo getMonthName($m); ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        <i>📊</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['total_documents']); ?></h3>
                        <p>Total Dokumen</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        <i>👥</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['total_users']); ?></h3>
                        <p>Total Pengguna</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #8B5CF6;">
                        <i>💾</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatFileSize($stats['total_storage']); ?></h3>
                        <p>Penyimpanan Terpakai</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        <i>📈</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['monthly_uploads']); ?></h3>
                        <p>Upload <?php echo getMonthName($month); ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #EF4444;">
                        <i>⚡</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($stats['today_uploads']); ?></h3>
                        <p>Upload Hari Ini</p>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="dashboard-widgets">
                <!-- Upload Trend Chart -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Trend Upload 6 Bulan Terakhir</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="uploadTrendChart" height="250"></canvas>
                    </div>
                </div>
                
                <!-- Category Distribution -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Distribusi Kategori</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="categoryChart" height="250"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Top Uploaders -->
            <div class="content-card">
                <div class="card-header">
                    <h3>10 Guru Paling Aktif</h3>
                    <a href="laporan.php?report=uploaders" class="btn-view-all">Lihat Detail</a>
                </div>
                
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Guru</th>
                                <th>Jumlah Upload</th>
                                <th>Total Ukuran</th>
                                <th>Upload Terakhir</th>
                                <th>Rata-rata/Bulan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_uploaders as $index => $uploader): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="user-cell">
                                        <div class="user-avatar-small">
                                            <?php echo strtoupper(substr($uploader['nama_lengkap'], 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($uploader['nama_lengkap']); ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge"><?php echo $uploader['upload_count']; ?></span>
                                </td>
                                <td><?php echo formatFileSize($uploader['total_size']); ?></td>
                                <td>
                                    <?php if ($uploader['last_upload']): ?>
                                    <?php echo date('d/m/Y', strtotime($uploader['last_upload'])); ?>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php 
                                    if ($uploader['upload_count'] > 0) {
                                        // Calculate average per month (assuming 6 months of activity)
                                        $avg = round($uploader['upload_count'] / 6, 1);
                                        echo $avg;
                                    } else {
                                        echo '0';
                                    }
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($top_uploaders)): ?>
                            <tr>
                                <td colspan="6" class="text-center">
                                    <div class="empty-state-small">
                                        <p>Belum ada data upload</p>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Recent Uploads & System Activity -->
            <div class="dashboard-widgets">
                <!-- Recent Uploads -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Upload Terbaru</h3>
                        <a href="../shared/arsip.php" class="btn-view-all">Lihat Semua</a>
                    </div>
                    
                    <div class="recent-list">
                        <?php foreach ($recent_uploads as $upload): ?>
                        <div class="recent-item">
                            <div class="recent-icon">
                                <?php
                                $extension = strtolower(pathinfo($upload['file_name'], PATHINFO_EXTENSION));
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
                            <div class="recent-content">
                                <div class="recent-title">
                                    <a href="../shared/view-arsip.php?id=<?php echo $upload['id']; ?>">
                                        <?php echo htmlspecialchars(mb_strimwidth($upload['judul'], 0, 40, '...')); ?>
                                    </a>
                                </div>
                                <div class="recent-meta">
                                    <span class="meta-item"><?php echo htmlspecialchars($upload['uploader_name']); ?></span>
                                    <span class="meta-item">•</span>
                                    <span class="meta-item"><?php echo htmlspecialchars($upload['nama_kategori']); ?></span>
                                    <span class="meta-item">•</span>
                                    <span class="meta-item"><?php echo date('d/m/Y H:i', strtotime($upload['tanggal_upload'])); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($recent_uploads)): ?>
                        <div class="empty-state-small">
                            <p>Belum ada upload terbaru</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- System Activity -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Aktivitas Sistem</h3>
                    </div>
                    
                    <div class="activity-feed">
                        <?php foreach ($system_activity as $activity): ?>
                        <div class="activity-feed-item">
                            <div class="activity-icon-small">
                                <?php 
                                $icon = '📝';
                                if (strpos($activity['aktivitas'], 'login') !== false) $icon = '🔐';
                                if (strpos($activity['aktivitas'], 'upload') !== false) $icon = '📤';
                                if (strpos($activity['aktivitas'], 'download') !== false) $icon = '⬇️';
                                if (strpos($activity['aktivitas'], 'hapus') !== false) $icon = '🗑️';
                                if (strpos($activity['aktivitas'], 'edit') !== false) $icon = '✏️';
                                echo $icon;
                                ?>
                            </div>
                            <div class="activity-feed-content">
                                <div class="activity-text">
                                    <?php if ($activity['nama_lengkap']): ?>
                                    <strong><?php echo htmlspecialchars($activity['nama_lengkap']); ?></strong>
                                    <?php else: ?>
                                    <strong>Sistem</strong>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars(mb_strimwidth($activity['aktivitas'], 0, 60, '...')); ?>
                                </div>
                                <div class="activity-time">
                                    <?php echo date('H:i', strtotime($activity['waktu'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($system_activity)): ?>
                        <div class="empty-state-small">
                            <p>Belum ada aktivitas</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Category Distribution Details -->
            <div class="content-card">
                <div class="card-header">
                    <h3>Detail Distribusi Kategori</h3>
                </div>
                
                <div class="category-stats">
                    <?php foreach ($category_distribution as $cat): ?>
                    <div class="category-stat-item">
                        <div class="category-info">
                            <h4><?php echo htmlspecialchars($cat['nama_kategori']); ?></h4>
                            <div class="category-numbers">
                                <span class="number"><?php echo $cat['document_count']; ?> dokumen</span>
                                <span class="size"><?php echo formatFileSize($cat['total_size']); ?></span>
                            </div>
                        </div>
                        <div class="category-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $cat['percentage']; ?>%;"></div>
                            </div>
                            <div class="percentage"><?php echo $cat['percentage']; ?>%</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($category_distribution)): ?>
                    <div class="empty-state-small">
                        <p>Belum ada kategori dengan dokumen</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Filter Section for Detailed Reports -->
            <div class="content-card">
                <div class="filter-section">
                    <h3>Laporan Detail</h3>
                    <form method="GET" class="filter-form" action="laporan.php">
                        <div class="filter-grid">
                            <div class="filter-group">
                                <label for="report_type">Jenis Laporan</label>
                                <select id="report_type" name="report_type" required>
                                    <option value="">Pilih Laporan</option>
                                    <option value="monthly">Laporan Bulanan</option>
                                    <option value="category">Laporan per Kategori</option>
                                    <option value="teacher">Laporan per Guru</option>
                                    <option value="download">Statistik Download</option>
                                    <option value="storage">Penggunaan Penyimpanan</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="report_year">Tahun</label>
                                <select id="report_year" name="report_year">
                                    <?php foreach ($years as $y): ?>
                                    <option value="<?php echo $y; ?>"><?php echo $y; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="report_month">Bulan</label>
                                <select id="report_month" name="report_month">
                                    <option value="">Semua Bulan</option>
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>"><?php echo getMonthName($m); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="report_category">Kategori</label>
                                <select id="report_category" name="report_category">
                                    <option value="">Semua Kategori</option>
                                    <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['nama_kategori']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label for="report_teacher">Guru</label>
                                <select id="report_teacher" name="report_teacher">
                                    <option value="">Semua Guru</option>
                                    <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?php echo $teacher['id']; ?>">
                                        <?php echo htmlspecialchars($teacher['nama_lengkap']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn-primary">
                                <span class="btn-icon">📊</span> Generate Laporan
                            </button>
                            <button type="button" class="btn-secondary" onclick="printDashboard()">
                                <span class="btn-icon">🖨️</span> Cetak Dashboard
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Upload Trend Chart
        const trendCtx = document.getElementById('uploadTrendChart').getContext('2d');
        const trendData = {
            labels: [
                <?php foreach ($monthly_trend as $trend): ?>
                '<?php echo date('M Y', strtotime($trend['month'] . '-01')); ?>',
                <?php endforeach; ?>
            ],
            datasets: [{
                label: 'Jumlah Upload',
                data: [
                    <?php foreach ($monthly_trend as $trend): ?>
                    <?php echo $trend['upload_count']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(14, 165, 233, 0.2)',
                borderColor: 'rgb(14, 165, 233)',
                borderWidth: 2,
                tension: 0.4
            }, {
                label: 'Total Ukuran (MB)',
                data: [
                    <?php foreach ($monthly_trend as $trend): ?>
                    <?php echo round($trend['total_size'] / (1024*1024), 1); ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(34, 197, 94, 0.2)',
                borderColor: 'rgb(34, 197, 94)',
                borderWidth: 2,
                tension: 0.4,
                yAxisID: 'y1'
            }]
        };
        
        new Chart(trendCtx, {
            type: 'line',
            data: trendData,
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Jumlah Upload'
                        },
                        ticks: {
                            stepSize: 1
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Ukuran (MB)'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });
        
        // Category Distribution Chart
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryData = {
            labels: [
                <?php foreach ($category_distribution as $cat): ?>
                '<?php echo htmlspecialchars($cat['nama_kategori']); ?>',
                <?php endforeach; ?>
            ],
            datasets: [{
                data: [
                    <?php foreach ($category_distribution as $cat): ?>
                    <?php echo $cat['document_count']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: [
                    '#0EA5E9', '#22C55E', '#8B5CF6', '#F59E0B', '#EF4444',
                    '#EC4899', '#10B981', '#6366F1', '#F97316', '#84CC16'
                ],
                borderWidth: 1
            }]
        };
        
        new Chart(categoryCtx, {
            type: 'doughnut',
            data: categoryData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right',
                    }
                }
            }
        });
        
        // Set current date in report filters
        document.getElementById('report_year').value = '<?php echo date('Y'); ?>';
        document.getElementById('report_month').value = '<?php echo date('m'); ?>';
    });
    
    function updateDateFilter() {
        const year = document.getElementById('yearSelect').value;
        const month = document.getElementById('monthSelect').value;
        const url = new URL(window.location);
        url.searchParams.set('year', year);
        url.searchParams.set('month', month);
        window.location.href = url.toString();
    }
    
    function printDashboard() {
        window.print();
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
    
    .date-selector {
        display: flex;
        gap: 10px;
    }
    
    .date-selector select {
        padding: 8px 12px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
        background: white;
        font-size: 14px;
        min-width: 120px;
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 20px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transition: transform 0.3s;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
    
    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
    }
    
    .stat-info h3 {
        font-size: 28px;
        color: var(--primary);
        margin-bottom: 5px;
        line-height: 1;
    }
    
    .stat-info p {
        color: var(--gray);
        font-size: 14px;
        margin: 0;
    }
    
    /* Dashboard Widgets */
    .dashboard-widgets {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
        margin-bottom: 30px;
    }
    
    @media (max-width: 992px) {
        .dashboard-widgets {
            grid-template-columns: 1fr;
        }
    }
    
    .widget {
        background: white;
        border-radius: 10px;
        padding: 25px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .widget-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .widget-header h3 {
        margin: 0;
        font-size: 18px;
        color: var(--primary);
    }
    
    .btn-view-all {
        padding: 6px 12px;
        background: var(--light);
        color: var(--dark);
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 500;
        transition: background 0.3s;
    }
    
    .btn-view-all:hover {
        background: var(--light-gray);
    }
    
    .chart-container {
        margin-top: 20px;
    }
    
    /* Top Uploaders Table */
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    
    .card-header h3 {
        margin: 0;
        font-size: 18px;
        color: var(--primary);
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    
    .data-table {
        width: 100%;
        border-collapse: collapse;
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
        vertical-align: middle;
    }
    
    .data-table tbody tr:hover {
        background: var(--light);
    }
    
    .user-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .user-avatar-small {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: var(--secondary);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 14px;
    }
    
    .badge {
        display: inline-block;
        padding: 4px 10px;
        background: var(--light);
        color: var(--dark);
        border-radius: 15px;
        font-size: 12px;
        font-weight: 500;
        min-width: 30px;
        text-align: center;
    }
    
    .text-center {
        text-align: center;
    }
    
    .text-muted {
        color: var(--gray);
        font-style: italic;
    }
    
    .empty-state-small {
        text-align: center;
        padding: 40px 20px;
        color: var(--gray);
    }
    
    /* Recent List */
    .recent-list {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .recent-item {
        display: flex;
        align-items: flex-start;
        gap: 15px;
        padding: 15px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .recent-item:last-child {
        border-bottom: none;
    }
    
    .recent-icon {
        font-size: 20px;
        flex-shrink: 0;
        margin-top: 2px;
    }
    
    .recent-content {
        flex: 1;
    }
    
    .recent-title {
        font-weight: 500;
        margin-bottom: 5px;
    }
    
    .recent-title a {
        color: var(--dark);
        text-decoration: none;
    }
    
    .recent-title a:hover {
        color: var(--secondary);
    }
    
    .recent-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        font-size: 12px;
        color: var(--gray);
    }
    
    /* Activity Feed */
    .activity-feed {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .activity-feed-item {
        display: flex;
        gap: 10px;
        padding: 10px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .activity-feed-item:last-child {
        border-bottom: none;
    }
    
    .activity-icon-small {
        font-size: 16px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: var(--light);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 2px;
    }
    
    .activity-feed-content {
        flex: 1;
    }
    
    .activity-text {
        font-size: 13px;
        color: var(--dark);
        line-height: 1.4;
        margin-bottom: 3px;
    }
    
    .activity-text strong {
        color: var(--primary);
    }
    
    .activity-time {
        font-size: 11px;
        color: var(--gray);
    }
    
    /* Category Stats */
    .category-stats {
        margin-top: 20px;
    }
    
    .category-stat-item {
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .category-stat-item:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }
    
    .category-info h4 {
        margin: 0 0 8px 0;
        font-size: 15px;
        color: var(--dark);
    }
    
    .category-numbers {
        display: flex;
        gap: 15px;
        font-size: 13px;
        color: var(--gray);
    }
    
    .category-progress {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-top: 10px;
    }
    
    .progress-bar {
        flex: 1;
        height: 8px;
        background: var(--light-gray);
        border-radius: 4px;
        overflow: hidden;
    }
    
    .progress-fill {
        height: 100%;
        background: var(--secondary);
        border-radius: 4px;
        transition: width 0.3s;
    }
    
    .percentage {
        font-size: 13px;
        font-weight: 600;
        color: var(--dark);
        min-width: 40px;
        text-align: right;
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
    
    .btn-primary, .btn-secondary {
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
    
    /* Print Styles */
    @media print {
        .sidebar,
        .main-header,
        .btn-view-all,
        .filter-section,
        .btn-primary,
        .btn-secondary,
        .main-footer {
            display: none !important;
        }
        
        .main-content {
            padding: 0 !important;
            margin: 0 !important;
        }
        
        .content-card,
        .widget {
            box-shadow: none !important;
            border: 1px solid #000 !important;
            page-break-inside: avoid;
        }
        
        .stats-grid {
            page-break-inside: avoid;
        }
        
        .dashboard-widgets {
            grid-template-columns: 1fr !important;
        }
    }
    </style>
</body>
</html>