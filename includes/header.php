<?php
// Prevent direct access
if (!defined('HEADER_INCLUDED')) {
    define('HEADER_INCLUDED', true);
    
    if (!isset($page_title)) {
        $page_title = 'E-Arsip SMPN 2 Kualuh Leidong';
    }
    
    if (!isset($page_description)) {
        $page_description = 'Sistem Pengarsipan Dokumen Digital';
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $page_description; ?>">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    
    <!-- Font Awesome Icons (using emoji fallback) -->
    <style>
    .icon {
        font-family: Arial, sans-serif;
    }
    </style>
    
    <!-- JavaScript for dynamic features -->
    <script src="assets/js/main.js" defer></script>
</head>
<body>
    <!-- Main Header -->
    <header class="main-header">
        <div class="header-content">
            <!-- Logo and Brand -->
            <div class="logo-section">
                <a href="<?php 
                    echo $_SESSION['role'] == 'admin' ? 'admin/dashboard.php' : 
                           ($_SESSION['role'] == 'guru' ? 'guru/dashboard.php' : 'kepsek/dashboard.php');
                ?>" class="logo-link">
                    <div class="logo-placeholder">
                        <span>📚</span>
                    </div>
                    <div class="brand-info">
                        <h1>E-Arsip</h1>
                        <p>SMPN 2 Kualuh Leidong</p>
                    </div>
                </a>
            </div>
            
            <!-- User Menu -->
            <div class="user-menu">
                <!-- Notification Bell -->
                <div class="notification-dropdown">
                    <button class="notification-btn" id="notificationBtn">
                        <span class="notification-icon">🔔</span>
                        <span class="notification-count" id="notificationCount">0</span>
                    </button>
                    <div class="notification-dropdown-content" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notifikasi</h4>
                            <button class="mark-all-read" id="markAllRead">Tandai semua dibaca</button>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <div class="notification-empty">
                                <p>Tidak ada notifikasi</p>
                            </div>
                        </div>
                        <div class="notification-footer">
                            <a href="#" class="view-all-notifications">Lihat semua</a>
                        </div>
                    </div>
                </div>
                
                <!-- User Info -->
                <div class="user-info">
                    <div class="user-avatar" id="userAvatar">
                        <?php 
                        $initial = strtoupper(substr($_SESSION['nama_lengkap'], 0, 1));
                        echo $initial;
                        ?>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></span>
                        <span class="user-role">
                            <?php 
                            $roleNames = [
                                'admin' => 'Administrator',
                                'guru' => 'Guru',
                                'kepsek' => 'Kepala Sekolah'
                            ];
                            echo $roleNames[$_SESSION['role']];
                            ?>
                        </span>
                    </div>
                </div>
                
                <!-- Logout Button -->
                <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin logout?')">
                    <span class="logout-icon">🚪</span>
                    Logout
                </a>
            </div>
        </div>
    </header>
    
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle">
        <span></span>
        <span></span>
        <span></span>
    </button>
    
    <script>
    // Notification System
    document.addEventListener('DOMContentLoaded', function() {
        const notificationBtn = document.getElementById('notificationBtn');
        const notificationDropdown = document.getElementById('notificationDropdown');
        const notificationCount = document.getElementById('notificationCount');
        
        // Toggle notification dropdown
        if (notificationBtn) {
            notificationBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                notificationDropdown.classList.toggle('show');
                loadNotifications();
            });
        }
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
                notificationDropdown.classList.remove('show');
            }
        });
        
        // Load notifications via AJAX
        function loadNotifications() {
            fetch('includes/get-notifications.php')
                .then(response => response.json())
                .then(data => {
                    updateNotificationUI(data);
                })
                .catch(error => {
                    console.error('Error loading notifications:', error);
                });
        }
        
        function updateNotificationUI(data) {
            const notificationList = document.getElementById('notificationList');
            const count = data.unread_count || 0;
            
            // Update count
            notificationCount.textContent = count;
            notificationCount.style.display = count > 0 ? 'flex' : 'none';
            
            // Update list
            if (data.notifications && data.notifications.length > 0) {
                let html = '';
                data.notifications.forEach(notification => {
                    html += `
                    <div class="notification-item ${notification.is_read ? 'read' : 'unread'}">
                        <div class="notification-icon">${getNotificationIcon(notification.type)}</div>
                        <div class="notification-content">
                            <div class="notification-title">${notification.title}</div>
                            <div class="notification-message">${notification.message}</div>
                            <div class="notification-time">${formatTime(notification.created_at)}</div>
                        </div>
                    </div>
                    `;
                });
                notificationList.innerHTML = html;
            }
        }
        
        function getNotificationIcon(type) {
            const icons = {
                'info': 'ℹ️',
                'success': '✅',
                'warning': '⚠️',
                'danger': '❌'
            };
            return icons[type] || '🔔';
        }
        
        function formatTime(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diffMs = now - date;
            const diffMins = Math.floor(diffMs / 60000);
            const diffHours = Math.floor(diffMs / 3600000);
            const diffDays = Math.floor(diffMs / 86400000);
            
            if (diffMins < 60) {
                return `${diffMins} menit lalu`;
            } else if (diffHours < 24) {
                return `${diffHours} jam lalu`;
            } else if (diffDays < 7) {
                return `${diffDays} hari lalu`;
            } else {
                return date.toLocaleDateString('id-ID');
            }
        }
        
        // Mark all as read
        const markAllReadBtn = document.getElementById('markAllRead');
        if (markAllReadBtn) {
            markAllReadBtn.addEventListener('click', function() {
                fetch('includes/mark-notifications-read.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadNotifications();
                    }
                });
            });
        }
        
        // Mobile menu toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.querySelector('.sidebar');
        
        if (mobileMenuToggle && sidebar) {
            mobileMenuToggle.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }
    });
    </script>
    
    <style>
    /* Header Styles */
    .logo-link {
        display: flex;
        align-items: center;
        gap: 15px;
        text-decoration: none;
        color: inherit;
    }
    
    .logo-placeholder {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        background: var(--secondary);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    
    .brand-info h1 {
        margin: 0;
        font-size: 20px;
        color: var(--primary);
    }
    
    .brand-info p {
        margin: 0;
        font-size: 12px;
        color: var(--gray);
    }
    
    /* Notification Styles */
    .notification-dropdown {
        position: relative;
    }
    
    .notification-btn {
        background: none;
        border: none;
        cursor: pointer;
        position: relative;
        padding: 8px;
        border-radius: 50%;
        transition: background 0.3s;
    }
    
    .notification-btn:hover {
        background: var(--light-gray);
    }
    
    .notification-icon {
        font-size: 20px;
    }
    
    .notification-count {
        position: absolute;
        top: -5px;
        right: -5px;
        background: var(--danger);
        color: white;
        font-size: 10px;
        min-width: 18px;
        height: 18px;
        border-radius: 50%;
        display: none;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    
    .notification-dropdown-content {
        position: absolute;
        top: 100%;
        right: 0;
        width: 350px;
        background: white;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        display: none;
        flex-direction: column;
        z-index: 1000;
        margin-top: 10px;
    }
    
    .notification-dropdown-content.show {
        display: flex;
    }
    
    .notification-header {
        padding: 15px;
        border-bottom: 1px solid var(--light-gray);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .notification-header h4 {
        margin: 0;
        font-size: 16px;
        color: var(--primary);
    }
    
    .mark-all-read {
        background: none;
        border: none;
        color: var(--secondary);
        font-size: 12px;
        cursor: pointer;
        padding: 0;
    }
    
    .mark-all-read:hover {
        text-decoration: underline;
    }
    
    .notification-list {
        max-height: 400px;
        overflow-y: auto;
    }
    
    .notification-item {
        padding: 15px;
        border-bottom: 1px solid var(--light-gray);
        display: flex;
        gap: 10px;
        cursor: pointer;
        transition: background 0.3s;
    }
    
    .notification-item:hover {
        background: var(--light);
    }
    
    .notification-item.unread {
        background: #F0F9FF;
    }
    
    .notification-icon {
        font-size: 20px;
        flex-shrink: 0;
    }
    
    .notification-content {
        flex: 1;
    }
    
    .notification-title {
        font-weight: 600;
        margin-bottom: 5px;
        color: var(--dark);
    }
    
    .notification-message {
        font-size: 13px;
        color: var(--gray);
        margin-bottom: 5px;
        line-height: 1.4;
    }
    
    .notification-time {
        font-size: 11px;
        color: var(--gray);
    }
    
    .notification-empty {
        padding: 40px 20px;
        text-align: center;
        color: var(--gray);
    }
    
    .notification-footer {
        padding: 15px;
        border-top: 1px solid var(--light-gray);
        text-align: center;
    }
    
    .view-all-notifications {
        color: var(--secondary);
        text-decoration: none;
        font-size: 14px;
    }
    
    .view-all-notifications:hover {
        text-decoration: underline;
    }
    
    /* User Info Styles */
    .user-info {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 5px 15px;
        border-radius: 25px;
        background: var(--light);
        cursor: pointer;
        transition: background 0.3s;
    }
    
    .user-info:hover {
        background: var(--light-gray);
    }
    
    .user-details {
        display: flex;
        flex-direction: column;
    }
    
    .user-name {
        font-weight: 600;
        font-size: 14px;
    }
    
    .user-role {
        font-size: 11px;
        color: var(--gray);
    }
    
    /* Mobile Menu Toggle */
    .mobile-menu-toggle {
        display: none;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1001;
        background: var(--primary);
        border: none;
        border-radius: 5px;
        width: 40px;
        height: 40px;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 4px;
        cursor: pointer;
    }
    
    .mobile-menu-toggle span {
        width: 20px;
        height: 2px;
        background: white;
        border-radius: 2px;
        transition: 0.3s;
    }
    
    @media (max-width: 768px) {
        .mobile-menu-toggle {
            display: flex;
        }
        
        .user-details {
            display: none;
        }
        
        .notification-dropdown-content {
            position: fixed;
            top: 70px;
            left: 10px;
            right: 10px;
            width: auto;
        }
        
        .brand-info p {
            display: none;
        }
    }
    </style>
<?php } ?>