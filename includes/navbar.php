<?php
/**
 * Navbar Component
 * Dynamic navigation bar based on user role and permissions
 */

// Prevent direct access
if (!defined('NAVBAR_INCLUDED')) {
    define('NAVBAR_INCLUDED', true);
    
    // Include auth check
    require_once __DIR__ . '/auth-check.php';
    
    // Check authentication
    requireAuth();
    
    // Get navigation items
    $navigation = generateNavigation();
    
    // Get current page for active highlighting
    $current_page = basename($_SERVER['PHP_SELF']);
    $current_section = '';
    
    // Determine current section
    if (strpos($current_page, 'dashboard') !== false) {
        $current_section = 'dashboard';
    } elseif (strpos($current_page, 'users') !== false) {
        $current_section = 'users';
    } elseif (strpos($current_page, 'kategori') !== false) {
        $current_section = 'categories';
    } elseif (strpos($current_page, 'arsip') !== false) {
        $current_section = strpos($current_page, 'my-') === 0 ? 'my_documents' : 'all_documents';
    } elseif (strpos($current_page, 'upload') !== false) {
        $current_section = 'upload';
    } elseif (strpos($current_page, 'profile') !== false) {
        $current_section = 'profile';
    } elseif (strpos($current_page, 'monitoring') !== false) {
        $current_section = 'monitoring';
    } elseif (strpos($current_page, 'laporan') !== false) {
        $current_section = 'reports';
    } elseif (strpos($current_page, 'search') !== false) {
        $current_section = 'quick_search';
    } elseif (strpos($current_page, 'logs') !== false) {
        $current_section = 'logs';
    } elseif (strpos($current_page, 'backup') !== false) {
        $current_section = 'backup';
    }
?>
<!-- Top Navigation Bar -->
<nav class="top-navbar" id="topNavbar">
    <div class="navbar-container">
        <!-- Left Section: Brand and Menu Toggle -->
        <div class="navbar-left">
            <!-- Mobile Menu Toggle -->
            <button class="navbar-toggle" id="navbarToggle" aria-label="Toggle navigation">
                <span class="toggle-icon"></span>
                <span class="toggle-icon"></span>
                <span class="toggle-icon"></span>
            </button>
            
            <!-- Brand -->
            <div class="navbar-brand">
                <a href="<?php echo getDashboardUrl(); ?>" class="brand-link">
                    <div class="brand-logo">
                        <span class="logo-icon">📚</span>
                    </div>
                    <div class="brand-text">
                        <span class="brand-name">E-Arsip</span>
                        <span class="brand-subtitle">SMPN 2 Kualuh Leidong</span>
                    </div>
                </a>
            </div>
        </div>
        
        <!-- Center Section: Quick Actions -->
        <div class="navbar-center">
            <!-- Quick Search -->
            <div class="quick-search" id="quickSearch">
                <form method="GET" action="../shared/search.php" class="search-form">
                    <div class="search-input-group">
                        <input type="text" 
                               name="q" 
                               id="globalSearch" 
                               placeholder="Cari dokumen..." 
                               autocomplete="off"
                               aria-label="Cari dokumen">
                        <button type="submit" class="search-btn" aria-label="Search">
                            <span class="search-icon">🔍</span>
                        </button>
                    </div>
                    <div class="search-suggestions" id="searchSuggestions"></div>
                </form>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <?php if (hasPermission('upload_docs')): ?>
                <a href="../guru/upload.php" class="quick-action-btn" title="Upload Dokumen">
                    <span class="action-icon">📤</span>
                    <span class="action-text">Upload</span>
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('view_all_docs')): ?>
                <a href="../shared/arsip.php" class="quick-action-btn" title="Semua Arsip">
                    <span class="action-icon">📁</span>
                    <span class="action-text">Arsip</span>
                </a>
                <?php endif; ?>
                
                <?php if (hasPermission('generate_reports')): ?>
                <a href="../kepsek/laporan.php" class="quick-action-btn" title="Laporan">
                    <span class="action-icon">📊</span>
                    <span class="action-text">Laporan</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Right Section: User Menu and Notifications -->
        <div class="navbar-right">
            <!-- Notification Bell -->
            <div class="navbar-notification" id="navbarNotification">
                <button class="notification-btn" id="navbarNotificationBtn" aria-label="Notifications">
                    <span class="notification-icon">🔔</span>
                    <span class="notification-badge" id="navbarNotificationCount">0</span>
                </button>
            </div>
            
            <!-- User Menu -->
            <div class="navbar-user" id="navbarUser">
                <button class="user-menu-btn" id="userMenuBtn" aria-label="User menu">
                    <div class="user-avatar-sm">
                        <?php 
                        $initial = strtoupper(substr($_SESSION['nama_lengkap'], 0, 1));
                        echo $initial;
                        ?>
                    </div>
                    <div class="user-info-sm">
                        <span class="user-name-sm"><?php echo $_SESSION['nama_lengkap']; ?></span>
                        <span class="user-role-sm">
                            <?php 
                            $roleNames = [
                                'admin' => 'Administrator',
                                'guru' => 'Guru',
                                'kepsek' => 'Kepala Sekolah'
                            ];
                            echo $roleNames[$_SESSION['role']] ?? 'Pengguna';
                            ?>
                        </span>
                    </div>
                    <span class="dropdown-arrow">▼</span>
                </button>
                
                <div class="user-dropdown" id="userDropdown">
                    <div class="dropdown-header">
                        <div class="user-profile-dropdown">
                            <div class="user-avatar-md">
                                <?php echo $initial; ?>
                            </div>
                            <div class="user-details-md">
                                <h4><?php echo $_SESSION['nama_lengkap']; ?></h4>
                                <p><?php echo $roleNames[$_SESSION['role']] ?? 'Pengguna'; ?></p>
                                <small><?php echo $_SESSION['username']; ?></small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="dropdown-menu">
                        <a href="<?php echo getDashboardUrl(); ?>" class="dropdown-item">
                            <span class="item-icon">🏠</span>
                            <span class="item-text">Dashboard</span>
                        </a>
                        
                        <?php if (hasPermission('view_profile')): ?>
                        <a href="../guru/profile.php" class="dropdown-item">
                            <span class="item-icon">👤</span>
                            <span class="item-text">Profil Saya</span>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (hasPermission('manage_own_docs')): ?>
                        <a href="../guru/my-arsip.php" class="dropdown-item">
                            <span class="item-icon">📁</span>
                            <span class="item-text">Arsip Saya</span>
                        </a>
                        <?php endif; ?>
                        
                        <div class="dropdown-divider"></div>
                        
                        <a href="#" class="dropdown-item" onclick="toggleDarkMode()">
                            <span class="item-icon">🌙</span>
                            <span class="item-text">Mode Gelap</span>
                            <span class="item-toggle">
                                <input type="checkbox" id="darkModeSwitch" class="toggle-switch">
                                <label for="darkModeSwitch" class="toggle-label"></label>
                            </span>
                        </a>
                        
                        <a href="#" class="dropdown-item" onclick="window.print()">
                            <span class="item-icon">🖨️</span>
                            <span class="item-text">Cetak Halaman</span>
                        </a>
                        
                        <div class="dropdown-divider"></div>
                        
                        <a href="logout.php" class="dropdown-item logout-item" 
                           onclick="return confirm('Yakin ingin logout?')">
                            <span class="item-icon">🚪</span>
                            <span class="item-text">Logout</span>
                        </a>
                    </div>
                    
                    <div class="dropdown-footer">
                        <small>Login: <?php echo date('d/m/Y H:i', strtotime($_SESSION['login_time'] ?? 'now')); ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mobile Navigation Menu -->
    <div class="navbar-mobile-menu" id="navbarMobileMenu">
        <div class="mobile-menu-header">
            <h3>Menu Navigasi</h3>
            <button class="mobile-menu-close" id="mobileMenuClose">&times;</button>
        </div>
        
        <div class="mobile-menu-content">
            <div class="mobile-user-info">
                <div class="mobile-user-avatar">
                    <?php echo $initial; ?>
                </div>
                <div class="mobile-user-details">
                    <h4><?php echo $_SESSION['nama_lengkap']; ?></h4>
                    <p><?php echo $roleNames[$_SESSION['role']] ?? 'Pengguna'; ?></p>
                </div>
            </div>
            
            <div class="mobile-menu-items">
                <?php foreach ($navigation as $key => $item): 
                    $isActive = $current_section === $key;
                ?>
                <a href="<?php echo $item['url']; ?>" 
                   class="mobile-menu-item <?php echo $isActive ? 'active' : ''; ?>"
                   <?php echo isset($item['onclick']) ? 'onclick="' . $item['onclick'] . '"' : ''; ?>>
                    <span class="mobile-item-icon"><?php echo $item['icon']; ?></span>
                    <span class="mobile-item-text"><?php echo $item['title']; ?></span>
                    <?php if ($isActive): ?>
                    <span class="mobile-item-indicator">●</span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
            
            <div class="mobile-menu-footer">
                <a href="logout.php" class="mobile-logout-btn" 
                   onclick="return confirm('Yakin ingin logout?')">
                    <span class="logout-icon">🚪</span>
                    Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- Notification Dropdown -->
<div class="notification-dropdown-global" id="notificationDropdownGlobal">
    <div class="notification-header">
        <h4>Notifikasi</h4>
        <button class="mark-all-read" id="markAllReadGlobal">Tandai semua dibaca</button>
    </div>
    <div class="notification-list" id="notificationListGlobal">
        <!-- Notifications will be loaded here -->
    </div>
    <div class="notification-footer">
        <a href="#" class="view-all-notifications">Lihat semua notifikasi</a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Navbar toggle for mobile
    const navbarToggle = document.getElementById('navbarToggle');
    const navbarMobileMenu = document.getElementById('navbarMobileMenu');
    const mobileMenuClose = document.getElementById('mobileMenuClose');
    
    if (navbarToggle) {
        navbarToggle.addEventListener('click', function() {
            navbarMobileMenu.classList.add('show');
            document.body.style.overflow = 'hidden';
        });
    }
    
    if (mobileMenuClose) {
        mobileMenuClose.addEventListener('click', function() {
            navbarMobileMenu.classList.remove('show');
            document.body.style.overflow = '';
        });
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        if (navbarMobileMenu.classList.contains('show') && 
            !navbarMobileMenu.contains(e.target) && 
            !navbarToggle.contains(e.target)) {
            navbarMobileMenu.classList.remove('show');
            document.body.style.overflow = '';
        }
    });
    
    // User dropdown
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    
    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
                userDropdown.classList.remove('show');
            }
        });
    }
    
    // Notification dropdown
    const navbarNotificationBtn = document.getElementById('navbarNotificationBtn');
    const notificationDropdownGlobal = document.getElementById('notificationDropdownGlobal');
    
    if (navbarNotificationBtn && notificationDropdownGlobal) {
        navbarNotificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationDropdownGlobal.classList.toggle('show');
            loadNotifications();
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!navbarNotificationBtn.contains(e.target) && !notificationDropdownGlobal.contains(e.target)) {
                notificationDropdownGlobal.classList.remove('show');
            }
        });
    }
    
    // Global search with suggestions
    const globalSearch = document.getElementById('globalSearch');
    const searchSuggestions = document.getElementById('searchSuggestions');
    
    if (globalSearch && searchSuggestions) {
        let searchTimeout;
        
        globalSearch.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            
            if (query.length < 2) {
                searchSuggestions.innerHTML = '';
                searchSuggestions.classList.remove('show');
                return;
            }
            
            searchTimeout = setTimeout(function() {
                fetchSearchSuggestions(query);
            }, 300);
        });
        
        globalSearch.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                searchSuggestions.classList.add('show');
            }
        });
        
        // Close suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!globalSearch.contains(e.target) && !searchSuggestions.contains(e.target)) {
                searchSuggestions.classList.remove('show');
            }
        });
    }
    
    // Dark mode toggle
    const darkModeSwitch = document.getElementById('darkModeSwitch');
    if (darkModeSwitch) {
        // Load saved preference
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            darkModeSwitch.checked = true;
            document.body.classList.add('dark-mode');
        }
        
        darkModeSwitch.addEventListener('change', function() {
            document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', this.checked ? 'dark' : 'light');
        });
    }
    
    // Helper functions
    function fetchSearchSuggestions(query) {
        fetch(`../includes/search-suggestions.php?q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.suggestions.length > 0) {
                    let html = '<div class="suggestions-list">';
                    data.suggestions.forEach(item => {
                        html += `
                        <a href="../shared/view-arsip.php?id=${item.id}" class="suggestion-item">
                            <span class="suggestion-icon">📄</span>
                            <div class="suggestion-content">
                                <div class="suggestion-title">${item.judul}</div>
                                <div class="suggestion-meta">${item.kategori} • ${item.tanggal}</div>
                            </div>
                        </a>
                        `;
                    });
                    html += '</div>';
                    searchSuggestions.innerHTML = html;
                    searchSuggestions.classList.add('show');
                } else {
                    searchSuggestions.innerHTML = '<div class="no-suggestions">Tidak ditemukan</div>';
                    searchSuggestions.classList.add('show');
                }
            })
            .catch(error => {
                console.error('Search suggestions error:', error);
            });
    }
    
    function loadNotifications() {
        fetch('../includes/get-notifications.php')
            .then(response => response.json())
            .then(data => {
                updateNotificationUI(data);
            })
            .catch(error => {
                console.error('Error loading notifications:', error);
            });
    }
    
    function updateNotificationUI(data) {
        const notificationCount = document.getElementById('navbarNotificationCount');
        const notificationList = document.getElementById('notificationListGlobal');
        const count = data.unread_count || 0;
        
        // Update count
        if (notificationCount) {
            notificationCount.textContent = count;
            notificationCount.style.display = count > 0 ? 'flex' : 'none';
        }
        
        // Update list
        if (notificationList && data.notifications) {
            if (data.notifications.length > 0) {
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
            } else {
                notificationList.innerHTML = '<div class="notification-empty">Tidak ada notifikasi</div>';
            }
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
});
</script>

<style>
/* Navbar Styles */
.top-navbar {
    background: white;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    position: sticky;
    top: 0;
    z-index: 1000;
    height: 70px;
}

.navbar-container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    height: 100%;
    max-width: 1400px;
    margin: 0 auto;
}

/* Left Section */
.navbar-left {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1;
}

.navbar-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 5px;
    flex-direction: column;
    gap: 4px;
}

.toggle-icon {
    width: 20px;
    height: 2px;
    background: var(--primary);
    border-radius: 2px;
    transition: 0.3s;
}

.navbar-brand {
    display: flex;
    align-items: center;
}

.brand-link {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: inherit;
}

.brand-logo {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    background: var(--secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: white;
}

.brand-text {
    display: flex;
    flex-direction: column;
}

.brand-name {
    font-size: 18px;
    font-weight: 700;
    color: var(--primary);
}

.brand-subtitle {
    font-size: 11px;
    color: var(--gray);
    margin-top: -2px;
}

/* Center Section */
.navbar-center {
    display: flex;
    align-items: center;
    gap: 20px;
    flex: 2;
    justify-content: center;
}

.quick-search {
    flex: 1;
    max-width: 400px;
    position: relative;
}

.search-form {
    width: 100%;
}

.search-input-group {
    display: flex;
    background: var(--light);
    border-radius: 20px;
    overflow: hidden;
    border: 1px solid var(--light-gray);
    transition: border-color 0.3s;
}

.search-input-group:focus-within {
    border-color: var(--secondary);
    box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.1);
}

#globalSearch {
    flex: 1;
    padding: 10px 15px;
    border: none;
    background: transparent;
    font-size: 14px;
    outline: none;
}

.search-btn {
    background: none;
    border: none;
    padding: 0 15px;
    cursor: pointer;
    color: var(--gray);
    transition: color 0.3s;
}

.search-btn:hover {
    color: var(--secondary);
}

.search-icon {
    font-size: 16px;
}

.search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    margin-top: 5px;
    display: none;
    max-height: 300px;
    overflow-y: auto;
    z-index: 1000;
}

.search-suggestions.show {
    display: block;
}

.suggestions-list {
    padding: 5px 0;
}

.suggestion-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    text-decoration: none;
    color: inherit;
    transition: background 0.3s;
}

.suggestion-item:hover {
    background: var(--light);
}

.suggestion-icon {
    font-size: 18px;
    color: var(--gray);
}

.suggestion-content {
    flex: 1;
}

.suggestion-title {
    font-size: 13px;
    font-weight: 500;
    color: var(--dark);
    margin-bottom: 2px;
}

.suggestion-meta {
    font-size: 11px;
    color: var(--gray);
}

.no-suggestions {
    padding: 20px;
    text-align: center;
    color: var(--gray);
    font-size: 13px;
}

.quick-actions {
    display: flex;
    gap: 10px;
}

.quick-action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 5px 10px;
    background: var(--light);
    border-radius: 8px;
    text-decoration: none;
    color: var(--dark);
    transition: all 0.3s;
    min-width: 60px;
}

.quick-action-btn:hover {
    background: var(--light-gray);
    transform: translateY(-2px);
}

.action-icon {
    font-size: 16px;
    margin-bottom: 2px;
}

.action-text {
    font-size: 11px;
    font-weight: 500;
}

/* Right Section */
.navbar-right {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1;
    justify-content: flex-end;
}

.navbar-notification {
    position: relative;
}

.notification-btn {
    background: none;
    border: none;
    padding: 8px;
    border-radius: 50%;
    cursor: pointer;
    position: relative;
    transition: background 0.3s;
}

.notification-btn:hover {
    background: var(--light-gray);
}

.notification-icon {
    font-size: 18px;
}

.notification-badge {
    position: absolute;
    top: 0;
    right: 0;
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

.navbar-user {
    position: relative;
}

.user-menu-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    background: none;
    border: none;
    padding: 5px 10px;
    border-radius: 20px;
    cursor: pointer;
    transition: background 0.3s;
}

.user-menu-btn:hover {
    background: var(--light);
}

.user-avatar-sm {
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

.user-info-sm {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.user-name-sm {
    font-size: 13px;
    font-weight: 600;
    color: var(--dark);
}

.user-role-sm {
    font-size: 11px;
    color: var(--gray);
}

.dropdown-arrow {
    font-size: 10px;
    color: var(--gray);
    margin-left: 5px;
}

/* User Dropdown */
.user-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    width: 300px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    display: none;
    flex-direction: column;
    margin-top: 10px;
    z-index: 1000;
}

.user-dropdown.show {
    display: flex;
}

.dropdown-header {
    padding: 20px;
    border-bottom: 1px solid var(--light-gray);
}

.user-profile-dropdown {
    display: flex;
    align-items: center;
    gap: 15px;
}

.user-avatar-md {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--secondary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 20px;
}

.user-details-md h4 {
    margin: 0 0 5px 0;
    font-size: 16px;
    color: var(--dark);
}

.user-details-md p {
    margin: 0 0 5px 0;
    font-size: 13px;
    color: var(--gray);
}

.user-details-md small {
    font-size: 11px;
    color: var(--gray);
    opacity: 0.7;
}

.dropdown-menu {
    padding: 10px 0;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 20px;
    text-decoration: none;
    color: var(--dark);
    transition: background 0.3s;
}

.dropdown-item:hover {
    background: var(--light);
}

.item-icon {
    font-size: 16px;
    width: 20px;
    text-align: center;
}

.item-text {
    flex: 1;
    font-size: 13px;
}

.item-toggle {
    display: flex;
    align-items: center;
}

.toggle-switch {
    display: none;
}

.toggle-label {
    width: 40px;
    height: 20px;
    background: var(--light-gray);
    border-radius: 10px;
    position: relative;
    cursor: pointer;
    transition: background 0.3s;
}

.toggle-label::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 16px;
    height: 16px;
    background: white;
    border-radius: 50%;
    transition: transform 0.3s;
}

.toggle-switch:checked + .toggle-label {
    background: var(--secondary);
}

.toggle-switch:checked + .toggle-label::after {
    transform: translateX(20px);
}

.dropdown-divider {
    height: 1px;
    background: var(--light-gray);
    margin: 10px 20px;
}

.logout-item {
    color: var(--danger);
}

.dropdown-footer {
    padding: 10px 20px;
    border-top: 1px solid var(--light-gray);
    text-align: center;
}

.dropdown-footer small {
    font-size: 11px;
    color: var(--gray);
}

/* Notification Dropdown Global */
.notification-dropdown-global {
    position: absolute;
    top: 100%;
    right: 20px;
    width: 350px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    display: none;
    flex-direction: column;
    margin-top: 10px;
    z-index: 1000;
}

.notification-dropdown-global.show {
    display: flex;
}

/* Mobile Menu */
.navbar-mobile-menu {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: white;
    z-index: 1100;
    transform: translateX(-100%);
    transition: transform 0.3s;
    display: flex;
    flex-direction: column;
}

.navbar-mobile-menu.show {
    transform: translateX(0);
}

.mobile-menu-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px;
    border-bottom: 1px solid var(--light-gray);
}

.mobile-menu-header h3 {
    margin: 0;
    font-size: 18px;
    color: var(--primary);
}

.mobile-menu-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: var(--gray);
}

.mobile-menu-content {
    flex: 1;
    overflow-y: auto;
    padding: 20px;
}

.mobile-user-info {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 30px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--light-gray);
}

.mobile-user-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--secondary);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 24px;
}

.mobile-user-details h4 {
    margin: 0 0 5px 0;
    font-size: 16px;
    color: var(--dark);
}

.mobile-user-details p {
    margin: 0;
    font-size: 13px;
    color: var(--gray);
}

.mobile-menu-items {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.mobile-menu-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-radius: 8px;
    text-decoration: none;
    color: var(--dark);
    transition: background 0.3s;
}

.mobile-menu-item:hover,
.mobile-menu-item.active {
    background: var(--light);
}

.mobile-menu-item.active {
    border-left: 4px solid var(--secondary);
}

.mobile-item-icon {
    font-size: 20px;
    width: 24px;
    text-align: center;
}

.mobile-item-text {
    flex: 1;
    font-size: 14px;
    font-weight: 500;
}

.mobile-item-indicator {
    color: var(--secondary);
    font-size: 12px;
}

.mobile-menu-footer {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid var(--light-gray);
}

.mobile-logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 12px;
    background: var(--light);
    border-radius: 8px;
    text-decoration: none;
    color: var(--danger);
    font-weight: 500;
    transition: background 0.3s;
}

.mobile-logout-btn:hover {
    background: var(--light-gray);
}

/* Responsive */
@media (max-width: 992px) {
    .navbar-center {
        flex: 1;
    }
    
    .quick-actions {
        display: none;
    }
}

@media (max-width: 768px) {
    .navbar-toggle {
        display: flex;
    }
    
    .navbar-center {
        display: none;
    }
    
    .navbar-left {
        flex: none;
    }
    
    .navbar-right {
        flex: 1;
        justify-content: flex-end;
    }
    
    .user-info-sm {
        display: none;
    }
    
    .brand-subtitle {
        display: none;
    }
    
    .notification-dropdown-global {
        position: fixed;
        top: 70px;
        left: 10px;
        right: 10px;
        width: auto;
    }
    
    .user-dropdown {
        position: fixed;
        top: 70px;
        left: 10px;
        right: 10px;
        width: auto;
    }
}

@media (max-width: 480px) {
    .navbar-container {
        padding: 0 10px;
    }
    
    .brand-name {
        font-size: 16px;
    }
}
</style>
<?php } ?>