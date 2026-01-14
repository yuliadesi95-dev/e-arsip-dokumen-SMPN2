<?php
require_once '../config/functions.php';
require_once '../includes/auth-check.php';
require_once '../config/database.php';

// Check if ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    showMessage('error', 'ID dokumen tidak valid.');
    header('Location: arsip.php');
    exit();
}

$arsip_id = $_GET['id'];

$database = new Database();
$db = $database->getConnection();

// Get document details
try {
    $query = "SELECT a.*, u.nama_lengkap 
              FROM arsip a
              JOIN users u ON a.uploader_id = u.id
              WHERE a.id = :arsip_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':arsip_id', $arsip_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        showMessage('error', 'Dokumen tidak ditemukan.');
        header('Location: arsip.php');
        exit();
    }
    
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Document query error: " . $e->getMessage());
    showMessage('error', 'Terjadi kesalahan saat mengambil data dokumen.');
    header('Location: arsip.php');
    exit();
}

// Check permission to download
if (!canViewDocument($arsip_id)) {
    showMessage('error', 'Anda tidak memiliki akses untuk mengunduh dokumen ini.');
    header('Location: arsip.php');
    exit();
}

$file_path = "../uploads/documents/" . $document['file_name'];

if (!file_exists($file_path)) {
    showMessage('error', 'File tidak ditemukan di server.');
    header('Location: view-arsip.php?id=' . $arsip_id);
    exit();
}

// Log download activity
logUserActivity('Mengunduh dokumen', "Arsip ID: $arsip_id - {$document['judul']}");

// Track download statistics
try {
    $statsQuery = "INSERT INTO download_stats (arsip_id, user_id, downloaded_at) 
                   VALUES (:arsip_id, :user_id, NOW())
                   ON DUPLICATE KEY UPDATE download_count = download_count + 1";
    $statsStmt = $db->prepare($statsQuery);
    $statsStmt->bindParam(':arsip_id', $arsip_id);
    $statsStmt->bindParam(':user_id', $_SESSION['user_id']);
    $statsStmt->execute();
} catch (PDOException $e) {
    error_log("Download stats error: " . $e->getMessage());
    // Continue with download even if stats fail
}

// Get file information
$file_size = filesize($file_path);
$file_extension = strtolower(pathinfo($document['file_name'], PATHINFO_EXTENSION));

// Set appropriate headers
$content_types = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif'
];

$content_type = $content_types[$file_extension] ?? 'application/octet-stream';

// Clean output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Set headers
header('Content-Type: ' . $content_type);
header('Content-Disposition: attachment; filename="' . basename($document['file_name']) . '"');
header('Content-Length: ' . $file_size);
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Expires: 0');

// Additional security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// Read file and output
readfile($file_path);

// Exit to prevent any additional output
exit();