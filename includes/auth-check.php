<?php
/**
 * Authentication Check System
 * Centralized authentication and authorization
 */

// Prevent direct access
if (!defined('AUTH_INCLUDED')) {
    define('AUTH_INCLUDED', true);
    
    // Include required files
    require_once __DIR__ . '/session.php';
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../config/functions.php';
    
    // Initialize database connection
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if user is authenticated
    function requireAuth() {
        if (!isset($_SESSION['user_id'])) {
            $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
            showMessage('error', 'Silakan login terlebih dahulu.');
            header('Location: ../login.php');
            exit();
        }
        
        // Validate session
        if (!validateSession()) {
            destroySession();
            showMessage('error', 'Sesi telah kadaluarsa. Silakan login kembali.');
            header('Location: ../login.php');
            exit();
        }
        
        // Check if user still exists and is active
        global $db;
        try {
            $query = "SELECT id, status FROM users WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                destroySession();
                showMessage('error', 'Akun tidak ditemukan.');
                header('Location: ../login.php');
                exit();
            }
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user['status'] !== 'active') {
                destroySession();
                showMessage('error', 'Akun Anda dinonaktifkan.');
                header('Location: ../login.php');
                exit();
            }
            
        } catch (PDOException $e) {
            error_log("Auth check failed: " . $e->getMessage());
            showMessage('error', 'Terjadi kesalahan sistem.');
            header('Location: ../login.php');
            exit();
        }
        
        return true;
    }
    
    // Check specific role
    if (!function_exists('requireRole')) {
        function requireRole($role) {
            requireAuth();
            
            if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
                showMessage('error', 'Anda tidak memiliki akses ke halaman ini.');
                
                // Redirect based on user role
                switch ($_SESSION['role'] ?? '') {
                    case 'admin':
                        header('Location: ../admin/dashboard.php');
                        break;
                    case 'guru':
                        header('Location: ../guru/dashboard.php');
                        break;
                    case 'kepsek':
                        header('Location: ../kepsek/dashboard.php');
                        break;
                    default:
                        header('Location: ../login.php');
                }
                exit();
            }
            
            return true;
        }
    }
    
    // Check multiple roles
    function requireAnyRole($roles) {
        requireAuth();
        
        if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles)) {
            showMessage('error', 'Anda tidak memiliki akses ke halaman ini.');
            header('Location: ' . getDashboardUrl());
            exit();
        }
        
        return true;
    }
    
    // Get dashboard URL based on role
    function getDashboardUrl() {
        switch ($_SESSION['role'] ?? '') {
            case 'admin':
                return '../admin/dashboard.php';
            case 'guru':
                return '../guru/dashboard.php';
            case 'kepsek':
                return '../kepsek/dashboard.php';
            default:
                return '../login.php';
        }
    }
    
    // Check permission
    function requirePermission($permission) {
        requireAuth();
        
        if (!hasPermission($permission)) {
            showMessage('error', 'Anda tidak memiliki izin untuk melakukan aksi ini.');
            header('Location: ' . getDashboardUrl());
            exit();
        }
        
        return true;
    }
    
    // Check CSRF token
    function requireCSRF() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            
            if (!validateCSRFToken($token)) {
                showMessage('error', 'Token keamanan tidak valid. Silakan coba lagi.');
                header('Location: ' . $_SERVER['HTTP_REFERER'] ?? getDashboardUrl());
                exit();
            }
        }
        
        return true;
    }
    
    // Rate limiting check
    function requireRateLimit($action, $limit = 10, $time_window = 60) {
        if (!checkRateLimit($action, $limit, $time_window)) {
            showMessage('error', 'Terlalu banyak percobaan. Silakan tunggu beberapa saat.');
            header('Location: ' . $_SERVER['HTTP_REFERER'] ?? getDashboardUrl());
            exit();
        }
        
        return true;
    }
    
    // Update user last activity
    function updateLastActivity() {
        global $db;
        
        if (isset($_SESSION['user_id'])) {
            try {
                $query = "UPDATE users SET last_login = NOW() WHERE id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
            } catch (PDOException $e) {
                error_log("Failed to update last activity: " . $e->getMessage());
            }
        }
    }
    
    // Get user information
    function getUserInfo($user_id = null) {
        global $db;
        
        if ($user_id === null) {
            $user_id = $_SESSION['user_id'] ?? null;
        }
        
        if (!$user_id) {
            return null;
        }
        
        try {
            $query = "SELECT id, username, nama_lengkap, email, role, status, created_at, last_login 
                     FROM users WHERE id = :user_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Failed to get user info: " . $e->getMessage());
            return null;
        }
    }
    
    // Check if user can edit document
    function canEditDocument($document_id) {
        global $db;
        
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        try {
            $query = "SELECT uploader_id FROM arsip WHERE id = :doc_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':doc_id', $document_id);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                return false;
            }
            
            $document = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Admin can edit all documents
            if ($_SESSION['role'] === 'admin') {
                return true;
            }
            
            // Users can only edit their own documents
            return (int)$document['uploader_id'] === (int)$_SESSION['user_id'];
            
        } catch (PDOException $e) {
            error_log("Failed to check document edit permission: " . $e->getMessage());
            return false;
        }
    }
    
    // Check if user can delete document
    function canDeleteDocument($document_id) {
        return canEditDocument($document_id); // Same permissions for now
    }
    
    // Check if user can view document
    function canViewDocument($document_id) {
        global $db;
        
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        try {
            $query = "SELECT id FROM arsip WHERE id = :doc_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':doc_id', $document_id);
            $stmt->execute();
            
            if ($stmt->rowCount() === 0) {
                return false;
            }
            
            // All authenticated users can view documents
            return true;
            
        } catch (PDOException $e) {
            error_log("Failed to check document view permission: " . $e->getMessage());
            return false;
        }
    }
    
    // Generate navigation based on user role
    function generateNavigation() {
        $role = $_SESSION['role'] ?? '';
        
        $navigation = [
            'dashboard' => [
                'title' => 'Dashboard',
                'icon' => '📊',
                'url' => getDashboardUrl(),
                'permission' => 'view_dashboard'
            ]
        ];
        
        switch ($role) {
            case 'admin':
                $navigation = array_merge($navigation, [
                    'users' => [
                        'title' => 'Pengguna',
                        'icon' => '👥',
                        'url' => '../admin/users.php',
                        'permission' => 'manage_users'
                    ],
                    'categories' => [
                        'title' => 'Kategori',
                        'icon' => '📂',
                        'url' => '../admin/kategori.php',
                        'permission' => 'manage_categories'
                    ],
                    'all_documents' => [
                        'title' => 'Semua Arsip',
                        'icon' => '📁',
                        'url' => '../shared/arsip.php',
                        'permission' => 'manage_all_docs'
                    ],
                    'logs' => [
                        'title' => 'Log Aktivitas',
                        'icon' => '📋',
                        'url' => '../admin/logs.php',
                        'permission' => 'view_logs'
                    ],
                    'backup' => [
                        'title' => 'Backup Data',
                        'icon' => '💾',
                        'url' => '../admin/backup.php',
                        'permission' => 'backup'
                    ]
                ]);
                break;
                
            case 'guru':
                $navigation = array_merge($navigation, [
                    'upload' => [
                        'title' => 'Upload Dokumen',
                        'icon' => '📤',
                        'url' => '../guru/upload.php',
                        'permission' => 'upload_docs'
                    ],
                    'my_documents' => [
                        'title' => 'Arsip Saya',
                        'icon' => '📁',
                        'url' => '../guru/my-arsip.php',
                        'permission' => 'manage_own_docs'
                    ],
                    'search' => [
                        'title' => 'Cari Arsip',
                        'icon' => '🔍',
                        'url' => '../shared/arsip.php',
                        'permission' => 'search_docs'
                    ],
                    'profile' => [
                        'title' => 'Profil',
                        'icon' => '👤',
                        'url' => '../guru/profile.php',
                        'permission' => 'view_profile'
                    ]
                ]);
                break;
                
            case 'kepsek':
                $navigation = array_merge($navigation, [
                    'monitoring' => [
                        'title' => 'Monitoring Arsip',
                        'icon' => '👁️',
                        'url' => '../kepsek/monitoring.php',
                        'permission' => 'view_all_docs'
                    ],
                    'all_documents' => [
                        'title' => 'Semua Arsip',
                        'icon' => '📁',
                        'url' => '../shared/arsip.php',
                        'permission' => 'view_all_docs'
                    ],
                    'reports' => [
                        'title' => 'Laporan',
                        'icon' => '📊',
                        'url' => '../kepsek/laporan.php',
                        'permission' => 'generate_reports'
                    ],
                    'statistics' => [
                        'title' => 'Statistik',
                        'icon' => '📈',
                        'url' => '../kepsek/dashboard.php',
                        'permission' => 'view_stats'
                    ]
                ]);
                break;
        }
        
        // Add common navigation items
        $common_navigation = [
            'quick_search' => [
                'title' => 'Pencarian Cepat',
                'icon' => '🔎',
                'url' => '../shared/search.php',
                'permission' => 'search_docs'
            ],
            'print' => [
                'title' => 'Cetak',
                'icon' => '🖨️',
                'url' => '#',
                'onclick' => 'window.print()',
                'permission' => 'print'
            ],
            'dark_mode' => [
                'title' => 'Mode Gelap',
                'icon' => '🌙',
                'url' => '#',
                'onclick' => 'toggleDarkMode()',
                'permission' => 'view_dashboard'
            ]
        ];
        
        $navigation = array_merge($navigation, $common_navigation);
        
        // Filter navigation based on permissions
        $filtered_navigation = [];
        foreach ($navigation as $key => $item) {
            if (hasPermission($item['permission'])) {
                $filtered_navigation[$key] = $item;
            }
        }
        
        return $filtered_navigation;
    }
    
    // Get user statistics
    function getUserStats($user_id = null) {
        global $db;
        
        if ($user_id === null) {
            $user_id = $_SESSION['user_id'] ?? null;
        }
        
        if (!$user_id) {
            return null;
        }
        
        try {
            $query = "SELECT 
                (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id) as total_documents,
                (SELECT COUNT(*) FROM arsip WHERE uploader_id = :user_id AND DATE(tanggal_upload) = CURDATE()) as today_uploads,
                (SELECT COALESCE(SUM(file_size), 0) FROM arsip WHERE uploader_id = :user_id) as storage_used,
                (SELECT COUNT(*) FROM arsip_favorites WHERE user_id = :user_id) as favorites_count";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Failed to get user stats: " . $e->getMessage());
            return null;
        }
    }
    
    // Logout user
    function logoutUser() {
        global $db;
        
        if (isset($_SESSION['user_id'])) {
            try {
                // Log logout activity
                logUserActivity('Logout dari sistem');
                
                // Update last activity
                updateLastActivity();
                
            } catch (Exception $e) {
                error_log("Logout error: " . $e->getMessage());
            }
        }
        
        // Destroy session
        destroySession();
    }
}
?>