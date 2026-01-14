<?php
/**
 * Session Management System
 * Enhanced security and session handling
 */

// Check if session is already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session name
    session_name('EARSIP_SESS');
    
    // Set session cookie parameters
    session_set_cookie_params([
        'lifetime' => 86400, // 24 hours
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'secure' => isset($_SERVER['HTTPS']), // Auto-detect HTTPS
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    
    // Start session
    session_start();
    
    // Initialize session variables if not set
    if (!isset($_SESSION['created_at'])) {
        $_SESSION['created_at'] = time();
        $_SESSION['fingerprint'] = createSessionFingerprint();
    }
    
    // Regenerate session ID periodically to prevent fixation
    if (!isset($_SESSION['last_regeneration'])) {
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 1800) { // 30 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
} else {
    // Session already started, just initialize variables if needed
    if (!isset($_SESSION['created_at'])) {
        $_SESSION['created_at'] = time();
        $_SESSION['fingerprint'] = createSessionFingerprint();
    }
}

// Create session fingerprint
function createSessionFingerprint() {
    $fingerprint = '';
    
    // User agent
    $fingerprint .= $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // IP address (first 3 octets for privacy)
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ip_parts = explode('.', $ip);
    if (count($ip_parts) >= 3) {
        $fingerprint .= $ip_parts[0] . '.' . $ip_parts[1] . '.' . $ip_parts[2] . '.x';
    }
    
    // Accept language
    $fingerprint .= $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    
    return hash('sha256', $fingerprint);
}

// Validate session fingerprint
function validateSessionFingerprint() {
    if (!isset($_SESSION['fingerprint'])) {
        return false;
    }
    
    $current_fingerprint = createSessionFingerprint();
    return hash_equals($_SESSION['fingerprint'], $current_fingerprint);
}

// Validate session age
function validateSessionAge() {
    if (!isset($_SESSION['created_at'])) {
        return false;
    }
    
    $max_age = 86400; // 24 hours in seconds
    return (time() - $_SESSION['created_at']) < $max_age;
}

// Validate session
function validateSession() {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    
    // Check session fingerprint
    if (!validateSessionFingerprint()) {
        return false;
    }
    
    // Check session age
    if (!validateSessionAge()) {
        return false;
    }
    
    return true;
}

// Log user activity
function logUserActivity($activity, $details = null) {
    global $db;
    
    if (!isset($_SESSION['user_id']) || !$db) {
        return false;
    }
    
    try {
        $query = "INSERT INTO log_aktivitas (user_id, aktivitas, details, ip_address, browser_info) 
                 VALUES (:user_id, :aktivitas, :details, :ip, :browser)";
        $stmt = $db->prepare($query);
        
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->bindParam(':aktivitas', $activity);
        $stmt->bindParam(':details', $details);
        $stmt->bindValue(':ip', $_SERVER['REMOTE_ADDR'] ?? '');
        $stmt->bindValue(':browser', $_SERVER['HTTP_USER_AGENT'] ?? '');
        
        return $stmt->execute();
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

// Check permission
if (!function_exists('hasPermission')) {
    function hasPermission($required_permission) {
        if (!isset($_SESSION['role'])) {
            return false;
        }
        
        // Define permissions per role
        $permissions = [
            'admin' => ['manage_users', 'manage_categories', 'manage_all_docs', 'view_logs', 'backup', 'system_settings', 'view_dashboard', 'upload_docs', 'manage_own_docs', 'search_docs', 'view_profile', 'view_all_docs', 'generate_reports', 'view_stats', 'print', 'download_docs'],
            'guru' => ['upload_docs', 'manage_own_docs', 'search_docs', 'download_docs', 'view_dashboard', 'view_profile', 'print'],
            'kepsek' => ['view_all_docs', 'view_stats', 'download_docs', 'generate_reports', 'view_dashboard', 'search_docs', 'print']
        ];
        
        $role = $_SESSION['role'];
        
        // Check if role exists and has permission
        return isset($permissions[$role]) && in_array($required_permission, $permissions[$role]);
    }
}

// Destroy session securely
function destroySession() {
    // Clear session data
    $_SESSION = [];
    
    // Destroy session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy session
    session_destroy();
}

// CSRF Token functions
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_tokens'])) {
        $_SESSION['csrf_tokens'] = [];
    }
    
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_tokens'][$token] = time();
    
    // Clean old tokens (older than 1 hour)
    foreach ($_SESSION['csrf_tokens'] as $stored_token => $timestamp) {
        if (time() - $timestamp > 3600) {
            unset($_SESSION['csrf_tokens'][$stored_token]);
        }
    }
    
    return $token;
}

function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_tokens'][$token])) {
        return false;
    }
    
    // Check token age (max 1 hour)
    if (time() - $_SESSION['csrf_tokens'][$token] > 3600) {
        unset($_SESSION['csrf_tokens'][$token]);
        return false;
    }
    
    // Remove used token
    unset($_SESSION['csrf_tokens'][$token]);
    return true;
}

// Rate limiting
function checkRateLimit($action, $limit = 10, $time_window = 60) {
    $key = "rate_limit_{$action}_" . ($_SESSION['user_id'] ?? $_SERVER['REMOTE_ADDR']);
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [
            'count' => 1,
            'start_time' => time()
        ];
        return true;
    }
    
    $data = $_SESSION[$key];
    
    // Reset if time window has passed
    if (time() - $data['start_time'] > $time_window) {
        $_SESSION[$key] = [
            'count' => 1,
            'start_time' => time()
        ];
        return true;
    }
    
    // Check if limit exceeded
    if ($data['count'] >= $limit) {
        return false;
    }
    
    // Increment count
    $_SESSION[$key]['count']++;
    return true;
}

// Set default timezone
date_default_timezone_set('Asia/Jakarta');


// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\'; style-src \'self\' \'unsafe-inline\';');

// Check for maintenance mode
function isMaintenanceMode() {
    try {
        global $db;
        if (!$db) return false;
        
        $query = "SELECT setting_value FROM system_settings WHERE setting_key = 'maintenance_mode'";
        $stmt = $db->query($query);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return isset($result['setting_value']) && $result['setting_value'] == '1';
    } catch (Exception $e) {
        return false;
    }
}

// Redirect to maintenance page if needed
if (isMaintenanceMode() && basename($_SERVER['PHP_SELF']) !== 'maintenance.php') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Location: maintenance.php');
        exit();
    }
}
?>