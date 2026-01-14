<?php
require_once '../config/functions.php';
requireRole('admin');
require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

// Handle backup request
if (isset($_POST['backup'])) {
    $backupType = $_POST['backup_type'];
    
    // Get all table data
    $tables = ['users', 'kategori', 'arsip', 'log_aktivitas'];
    $backupSQL = "-- E-Arsip Database Backup\n";
    $backupSQL .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
    $backupSQL .= "-- By: " . $_SESSION['nama_lengkap'] . "\n\n";
    
    foreach ($tables as $table) {
        // Get table structure
        $structureStmt = $db->query("SHOW CREATE TABLE $table");
        $structure = $structureStmt->fetch(PDO::FETCH_ASSOC);
        $backupSQL .= "--\n-- Table structure for table `$table`\n--\n\n";
        $backupSQL .= "DROP TABLE IF EXISTS `$table`;\n";
        $backupSQL .= $structure['Create Table'] . ";\n\n";
        
        // Get table data
        $dataStmt = $db->query("SELECT * FROM $table");
        $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($rows) > 0) {
            $backupSQL .= "--\n-- Dumping data for table `$table`\n--\n\n";
            $backupSQL .= "INSERT INTO `$table` VALUES \n";
            
            $insertValues = [];
            foreach ($rows as $row) {
                $values = array_map(function($value) use ($db) {
                    if ($value === null) return 'NULL';
                    // Escape special characters
                    return $db->quote($value);
                }, array_values($row));
                
                $insertValues[] = "(" . implode(', ', $values) . ")";
            }
            
            $backupSQL .= implode(",\n", $insertValues) . ";\n\n";
        }
    }
    
    // Log backup activity
    $logQuery = "INSERT INTO log_aktivitas (user_id, aktivitas) 
                VALUES (:user_id, :aktivitas)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $logStmt->bindValue(':aktivitas', 'Melakukan backup database');
    $logStmt->execute();
    
    // Save or download backup
    if ($backupType == 'download') {
        // Download backup file
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="e-arsip-backup-' . date('Y-m-d-His') . '.sql"');
        echo $backupSQL;
        exit();
    } else {
        // Save to server
        $backupDir = '../backups/';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        
        $filename = 'e-arsip-backup-' . date('Y-m-d-His') . '.sql';
        $filepath = $backupDir . $filename;
        
        if (file_put_contents($filepath, $backupSQL)) {
            showMessage('success', "Backup berhasil disimpan di: $filename");
        } else {
            showMessage('error', 'Gagal menyimpan backup ke server!');
        }
    }
}

// Get existing backups
$backupDir = '../backups/';
$backups = [];
if (is_dir($backupDir)) {
    $files = scandir($backupDir, SCANDIR_SORT_DESCENDING);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
            $filepath = $backupDir . $file;
            $backups[] = [
                'name' => $file,
                'size' => filesize($filepath),
                'modified' => filemtime($filepath)
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup Database - E-Arsip</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="dashboard-container">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <div class="page-header">
                <h1>Backup Database</h1>
                <p>Cadangkan dan pulihkan data sistem</p>
            </div>
            
            <?php displayMessage(); ?>
            
            <!-- Backup Options -->
            <div class="content-card">
                <h3>Buat Backup Baru</h3>
                <p class="form-text">Backup akan menyimpan semua data termasuk: Pengguna, Kategori, Arsip, dan Log Aktivitas</p>
                
                <form method="POST" class="backup-form">
                    <div class="form-group">
                        <label for="backup_type">Tipe Backup</label>
                        <select id="backup_type" name="backup_type" required>
                            <option value="download">Download langsung (SQL file)</option>
                            <option value="server">Simpan ke server</option>
                        </select>
                    </div>
                    
                    <div class="backup-info">
                        <h4>Informasi Backup:</h4>
                        <ul>
                            <li>Format: SQL (MySQL)</li>
                            <li>Ukuran estimasi: <?php echo round(getDatabaseSize($db) / 1024, 2); ?> KB</li>
                            <li>Waktu proses: Beberapa detik</li>
                            <li>Sistem akan tetap berjalan normal selama backup</li>
                        </ul>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="backup" class="btn-primary"
                                onclick="return confirm('Mulai proses backup database?')">
                            <i>💾</i> Mulai Backup
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Existing Backups -->
            <div class="content-card">
                <div class="card-header">
                    <h3>Backup Tersimpan</h3>
                </div>
                
                <?php if (!empty($backups)): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama File</th>
                                <th>Ukuran</th>
                                <th>Tanggal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $index => $backup): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="file-cell">
                                        <div class="file-icon">💾</div>
                                        <?php echo $backup['name']; ?>
                                    </div>
                                </td>
                                <td><?php echo formatSize($backup['size']); ?></td>
                                <td><?php echo date('d/m/Y H:i:s', $backup['modified']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="../backups/<?php echo $backup['name']; ?>" 
                                           class="btn-download" download>
                                            Download
                                        </a>
                                        <button class="btn-delete" 
                                                onclick="confirmDelete('backup <?php echo $backup['name']; ?>', 
                                                        '?delete=<?php echo urlencode($backup['name']); ?>')">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">💾</div>
                    <h3>Belum ada backup tersimpan</h3>
                    <p>Buat backup pertama Anda</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Restore Warning -->
            <div class="content-card warning-card">
                <h3><i>⚠️</i> Peringatan Restore</h3>
                <p>Fitur restore hanya dapat dilakukan secara manual melalui phpMyAdmin atau command line MySQL.</p>
                <p>Untuk restore database:</p>
                <ol>
                    <li>Buka phpMyAdmin</li>
                    <li>Pilih database "e_arsip_smpn2"</li>
                    <li>Klik tab "Import"</li>
                    <li>Pilih file backup SQL</li>
                    <li>Klik "Go" untuk memulai restore</li>
                </ol>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../assets/js/main.js"></script>
    <style>
    .backup-form {
        max-width: 600px;
    }
    
    .backup-info {
        background: var(--light);
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
    }
    
    .backup-info h4 {
        margin-top: 0;
        color: var(--primary);
    }
    
    .backup-info ul {
        margin: 10px 0;
        padding-left: 20px;
    }
    
    .backup-info li {
        margin-bottom: 5px;
        font-size: 14px;
    }
    
    .file-cell {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .file-icon {
        font-size: 20px;
    }
    
    .warning-card {
        border-left: 4px solid var(--warning);
        background: #FEF3C7;
    }
    
    .warning-card h3 {
        color: #92400E;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .warning-card ol {
        margin: 10px 0;
        padding-left: 20px;
    }
    
    .warning-card li {
        margin-bottom: 5px;
    }
    </style>
</body>
</html>

<?php
// Helper function to estimate database size
function getDatabaseSize($db) {
    $query = "SELECT 
        ROUND(SUM(data_length + index_length) / 1024, 2) as size_kb
        FROM information_schema.tables 
        WHERE table_schema = DATABASE()";
    
    $stmt = $db->query($query);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return $result['size_kb'] * 1024; // Return in bytes
}
?>