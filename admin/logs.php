<?php
require_once '../config/functions.php';
requireRole('admin');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle log clearing
if (isset($_POST['clear_logs'])) {
    $days = $_POST['days'];
    
    if ($days == 'all') {
        $query = "TRUNCATE TABLE log_aktivitas";
    } else {
        $query = "DELETE FROM log_aktivitas WHERE waktu < DATE_SUB(NOW(), INTERVAL $days DAY)";
    }
    
    $stmt = $db->prepare($query);
    if ($stmt->execute()) {
        // Log the clearing activity
        $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                    VALUES (:user_id, :aktivitas)";
        $logStmt = $db->prepare($logQuery);
        $logStmt->bindParam(':user_id', $_SESSION['user_id']);
        $logStmt->bindValue(':aktivitas', "Membersihkan log aktivitas ($days hari terakhir)");
        $logStmt->execute();
        
        showMessage('success', 'Log aktivitas berhasil dibersihkan!');
    } else {
        showMessage('error', 'Gagal membersihkan log aktivitas!');
    }
    redirect('logs.php');
}

// Pagination settings
$perPage = 50;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;

// Get total logs count
$countQuery = "SELECT COUNT(*) as total FROM log_aktivitas";
$countStmt = $db->query($countQuery);
$totalLogs = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalLogs / $perPage);

// Get logs with user info
$query = "SELECT l.*, u.username, u.nama_lengkap, u.role 
          FROM log_aktivitas l 
          LEFT JOIN users u ON l.user_id = u.id 
          ORDER BY l.waktu DESC 
          LIMIT :limit OFFSET :offset";
$stmt = $db->prepare($query);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsQuery = "SELECT 
    COUNT(*) as total_logs,
    COUNT(DISTINCT user_id) as active_users,
    DATE(waktu) as log_date,
    COUNT(*) as daily_count
    FROM log_aktivitas 
    WHERE waktu >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(waktu)
    ORDER BY log_date DESC";
$statsStmt = $db->query($statsQuery);
$dailyStats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);

// Get top activities
$topQuery = "SELECT 
    SUBSTRING_INDEX(aktivitas, ' ', 5) as activity_type,
    COUNT(*) as count
    FROM log_aktivitas 
    GROUP BY activity_type
    ORDER BY count DESC
    LIMIT 10";
$topStmt = $db->query($topQuery);
$topActivities = $topStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Log Aktivitas</h1>
                <p>Monitor aktivitas sistem dan pengguna</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: #0EA5E9;">
                        <i>📊</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($totalLogs); ?></h3>
                        <p>Total Log</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #22C55E;">
                        <i>👥</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $dailyStats[0]['active_users'] ?? 0; ?></h3>
                        <p>Pengguna Aktif (7 hari)</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #8B5CF6;">
                        <i>📈</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $dailyStats[0]['daily_count'] ?? 0; ?></h3>
                        <p>Aktivitas Hari Ini</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background: #F59E0B;">
                        <i>⏱️</i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo round($totalLogs / max(1, count($dailyStats)), 0); ?></h3>
                        <p>Rata-rata/Hari</p>
                    </div>
                </div>
            </div>
            
            <!-- Filter and Actions -->
            <div class="content-card">
                <div class="card-header">
                    <h3>Data Log Aktivitas</h3>
                    <div class="header-actions">
                        <form method="POST" class="clear-form" 
                              onsubmit="return confirm('Bersihkan log aktivitas?')">
                            <select name="days" required>
                                <option value="30">30 hari terakhir</option>
                                <option value="90">90 hari terakhir</option>
                                <option value="180">6 bulan terakhir</option>
                                <option value="365">1 tahun terakhir</option>
                                <option value="all">Semua data</option>
                            </select>
                            <button type="submit" name="clear_logs" class="btn-secondary">
                                <i>🗑️</i> Hapus Log
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Activity Table -->
                <div class="table-responsive">
                    <table class="data-table" id="logsTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Waktu</th>
                                <th>Pengguna</th>
                                <th>Aktivitas</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $index => $log): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td>
                                    <div class="time-cell">
                                        <div class="date"><?php echo date('d/m/Y', strtotime($log['waktu'])); ?></div>
                                        <div class="time"><?php echo date('H:i:s', strtotime($log['waktu'])); ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($log['user_id']): ?>
                                    <div class="user-cell">
                                        <div class="user-avatar-small" 
                                             style="background: 
                                                <?php echo $log['role'] == 'admin' ? '#0EA5E9' : 
                                                       ($log['role'] == 'guru' ? '#22C55E' : '#8B5CF6'); ?>">
                                            <?php echo strtoupper(substr($log['nama_lengkap'] ?? 'S', 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo $log['nama_lengkap'] ?? 'Unknown'; ?></div>
                                            <div class="user-role">
                                                <small><?php echo ucfirst($log['role'] ?? 'system'); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <span class="system-badge">Sistem</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="activity-cell">
                                        <div class="activity-text"><?php echo $log['aktivitas']; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <code class="ip-address"><?php echo $log['ip_address'] ?? '-'; ?></code>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">&laquo; Sebelumnya</a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>" 
                       class="<?php echo $i == $page ? 'active' : ''; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Selanjutnya &raquo;</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Statistics Charts -->
            <div class="dashboard-widgets">
                <!-- Daily Activity Chart -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Aktivitas 7 Hari Terakhir</h3>
                    </div>
                    
                    <div class="chart-container">
                        <canvas id="activityChart" height="200"></canvas>
                    </div>
                </div>
                
                <!-- Top Activities -->
                <div class="widget">
                    <div class="widget-header">
                        <h3>Aktivitas Terbanyak</h3>
                    </div>
                    
                    <div class="top-activities">
                        <?php foreach ($topActivities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-name">
                                <?php echo $activity['activity_type']; ?>
                            </div>
                            <div class="activity-count">
                                <span class="badge"><?php echo $activity['count']; ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Chart.js Library -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <script>
    // Initialize live search
    document.addEventListener('DOMContentLoaded', function() {
        EArsip.setupLiveSearch('searchLogs', 'logsTable');
        
        // Prepare chart data
        const chartData = {
            labels: [
                <?php 
                $dates = array_reverse(array_column($dailyStats, 'log_date'));
                foreach ($dates as $date) {
                    echo '"' . date('d/m', strtotime($date)) . '",';
                }
                ?>
            ],
            datasets: [{
                label: 'Jumlah Aktivitas',
                data: [
                    <?php 
                    $counts = array_reverse(array_column($dailyStats, 'daily_count'));
                    foreach ($counts as $count) {
                        echo $count . ',';
                    }
                    ?>
                ],
                backgroundColor: 'rgba(14, 165, 233, 0.2)',
                borderColor: 'rgb(14, 165, 233)',
                borderWidth: 2,
                tension: 0.4
            }]
        };
        
        // Create chart
        const ctx = document.getElementById('activityChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    });
    </script>
    <style>
    .clear-form {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .clear-form select {
        padding: 8px 12px;
        border: 1px solid var(--light-gray);
        border-radius: 6px;
    }
    
    .time-cell {
        font-size: 13px;
    }
    
    .time-cell .date {
        font-weight: 600;
        color: var(--dark);
    }
    
    .time-cell .time {
        color: var(--gray);
        font-size: 11px;
    }
    
    .user-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .user-name {
        font-weight: 500;
        font-size: 14px;
    }
    
    .user-role small {
        color: var(--gray);
        font-size: 11px;
    }
    
    .system-badge {
        background: var(--light-gray);
        color: var(--gray);
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 11px;
        font-weight: 500;
    }
    
    .activity-cell {
        max-width: 400px;
    }
    
    .activity-text {
        font-size: 13px;
        line-height: 1.4;
    }
    
    .ip-address {
        background: var(--light);
        padding: 4px 8px;
        border-radius: 4px;
        font-family: monospace;
        font-size: 12px;
    }
    
    .chart-container {
        margin-top: 20px;
    }
    
    .top-activities {
        margin-top: 20px;
    }
    
    .top-activities .activity-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid var(--light-gray);
    }
    
    .top-activities .activity-item:last-child {
        border-bottom: none;
    }
    
    .activity-name {
        flex: 1;
        font-size: 13px;
        color: var(--dark);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    
    .activity-count .badge {
        background: var(--secondary);
        color: white;
        font-size: 11px;
    }
    </style>
</body>
</html>