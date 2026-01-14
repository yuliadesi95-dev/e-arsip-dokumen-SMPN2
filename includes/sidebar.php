<?php
// Prevent direct access
if (!defined('SIDEBAR_INCLUDED')) {
    define('SIDEBAR_INCLUDED', true);
    
    // Get current page for active menu highlighting
    $current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar Navigation -->
<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="user-profile">
            <div class="profile-avatar" id="profileAvatar">
                <?php 
                $initial = strtoupper(substr($_SESSION['nama_lengkap'], 0, 1));
                echo $initial;
                ?>
            </div>
            <div class="profile-info">
                <h3><?php echo $_SESSION['nama_lengkap']; ?></h3>
                <p>
                    <?php 
                    $roleNames = [
                        'admin' => 'Administrator',
                        'guru' => 'Guru',
                        'kepsek' => 'Kepala Sekolah'
                    ];
                    echo $roleNames[$_SESSION['role']];
                    ?>
                </p>
            </div>
        </div>
    </div>
    
    <div class="sidebar-nav">
        <ul>
            <!-- Dashboard Link -->
            <li>
                <a href="<?php 
                    echo $_SESSION['role'] == 'admin' ? 'admin/dashboard.php' : 
                           ($_SESSION['role'] == 'guru' ? 'guru/dashboard.php' : 'kepsek/dashboard.php');
                ?>" class="<?php echo strpos($current_page, 'dashboard') !== false ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            
            <!-- Admin Menu -->
            <?php if ($_SESSION['role'] == 'admin'): ?>
            <li class="nav-section">
                <span class="section-label">MANAJEMEN SISTEM</span>
            </li>
            <li>
                <a href="users.php" class="<?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👥</span>
                    <span class="nav-text">Pengguna</span>
                </a>
            </li>
            <li>
                <a href="kategori.php" class="<?php echo $current_page == 'kategori.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📂</span>
                    <span class="nav-text">Kategori</span>
                </a>
            </li>
            <li>
                <a href="../shared/arsip.php" class="<?php echo $current_page == 'arsip.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📁</span>
                    <span class="nav-text">Semua Arsip</span>
                </a>
            </li>
            <li>
                <a href="logs.php" class="<?php echo $current_page == 'logs.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📋</span>
                    <span class="nav-text">Log Aktivitas</span>
                </a>
            </li>
            <li>
                <a href="backup.php" class="<?php echo $current_page == 'backup.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">💾</span>
                    <span class="nav-text">Backup Data</span>
                </a>
            </li>
            
            <!-- Guru Menu -->
            <?php elseif ($_SESSION['role'] == 'guru'): ?>
            <li class="nav-section">
                <span class="section-label">MANAJEMEN DOKUMEN</span>
            </li>
            <li>
                <a href="upload.php" class="<?php echo $current_page == 'upload.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📤</span>
                    <span class="nav-text">Upload Dokumen</span>
                </a>
            </li>
            <li>
                <a href="my-arsip.php" class="<?php echo $current_page == 'my-arsip.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📁</span>
                    <span class="nav-text">Arsip Saya</span>
                </a>
            </li>
            <li>
                <a href="../shared/arsip.php" class="<?php echo $current_page == 'arsip.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔍</span>
                    <span class="nav-text">Cari Arsip</span>
                </a>
            </li>
            <li>
                <a href="profile.php" class="<?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👤</span>
                    <span class="nav-text">Profil</span>
                </a>
            </li>
            
            <!-- Kepala Sekolah Menu -->
            <?php elseif ($_SESSION['role'] == 'kepsek'): ?>
            <li class="nav-section">
                <span class="section-label">MONITORING</span>
            </li>
            <li>
                <a href="monitoring.php" class="<?php echo $current_page == 'monitoring.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">👁️</span>
                    <span class="nav-text">Monitoring Arsip</span>
                </a>
            </li>
            <li>
                <a href="../shared/arsip.php" class="<?php echo $current_page == 'arsip.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📁</span>
                    <span class="nav-text">Semua Arsip</span>
                </a>
            </li>
            <li>
                <a href="laporan.php" class="<?php echo $current_page == 'laporan.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📊</span>
                    <span class="nav-text">Laporan</span>
                </a>
            </li>
            <li>
                <a href="dashboard.php" class="<?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">📈</span>
                    <span class="nav-text">Statistik</span>
                </a>
            </li>
            <?php endif; ?>
            
            <!-- Common Links -->
            <li class="nav-section">
                <span class="section-label">UMUM</span>
            </li>
            <li>
                <a href="../shared/search.php" class="<?php echo $current_page == 'search.php' ? 'active' : ''; ?>">
                    <span class="nav-icon">🔎</span>
                    <span class="nav-text">Pencarian Cepat</span>
                </a>
            </li>
            <li>
                <a href="#" onclick="window.print()">
                    <span class="nav-icon">🖨️</span>
                    <span class="nav-text">Cetak</span>
                </a>
            </li>
            <li>
                <a href="#" id="darkModeToggle">
                    <span class="nav-icon">🌙</span>
                    <span class="nav-text">Mode Gelap</span>
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <div class="system-info">
            <div class="info-item">
                <span class="info-label">Versi</span>
                <span class="info-value">1.0</span>
            </div>
            <div class="info-item">
                <span class="info-label">Status</span>
                <span class="info-value status-active">● Aktif</span>
            </div>
            <div class="copyright">
                &copy; <?php echo date('Y'); ?> SMPN 2 Kualuh Leidong
            </div>
        </div>
    </div>
</nav>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Dark mode toggle
    const darkModeToggle = document.getElementById('darkModeToggle');
    const body = document.body;
    
    // Check for saved theme
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark') {
        body.classList.add('dark-mode');
    }
    
    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', function(e) {
            e.preventDefault();
            body.classList.toggle('dark-mode');
            
            // Save preference
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('theme', 'dark');
            } else {
                localStorage.setItem('theme', 'light');
            }
        });
    }
    
    // Mobile sidebar close on click outside
    const sidebar = document.getElementById('sidebar');
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    
    document.addEventListener('click', function(e) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(e.target) && !mobileMenuToggle.contains(e.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        }
    });
    
    // Auto-collapse sidebar on mobile
    function handleResize() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('show');
        }
    }
    
    window.addEventListener('resize', handleResize);
});
</script>

<style>
/* Sidebar Styles */
.sidebar {
    width: 280px;
    background: var(--primary);
    color: white;
    display: flex;
    flex-direction: column;
    height: calc(100vh - 70px);
    position: sticky;
    top: 70px;
    overflow-y: auto;
    transition: transform 0.3s ease;
    z-index: 1000;
}

.sidebar-header {
    padding: 30px 20px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.user-profile {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 15px;
    text-align: center;
}

.profile-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 32px;
    font-weight: bold;
    color: white;
    border: 3px solid rgba(255, 255, 255, 0.2);
}

.profile-info h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: white;
}

.profile-info p {
    margin: 5px 0 0 0;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.7);
}

.sidebar-nav {
    flex: 1;
    padding: 20px 0;
    overflow-y: auto;
}

.sidebar-nav ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.nav-section {
    padding: 15px 25px;
}

.section-label {
    font-size: 11px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.5);
    text-transform: uppercase;
    letter-spacing: 1px;
    display: block;
}

.sidebar-nav li:not(.nav-section) {
    margin: 2px 0;
}

.sidebar-nav a {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 12px 25px;
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.3s;
    border-left: 4px solid transparent;
}

.sidebar-nav a:hover,
.sidebar-nav a.active {
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border-left-color: var(--secondary);
}

.nav-icon {
    font-size: 18px;
    width: 24px;
    text-align: center;
}

.nav-text {
    font-size: 14px;
    font-weight: 500;
}

/* Sidebar Footer */
.sidebar-footer {
    padding: 20px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(0, 0, 0, 0.1);
}

.system-info {
    font-size: 12px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    color: rgba(255, 255, 255, 0.7);
}

.info-label {
    font-weight: 500;
}

.info-value {
    font-weight: 400;
}

.status-active {
    color: #22C55E;
    font-weight: 500;
}

.copyright {
    text-align: center;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.5);
    font-size: 11px;
}

/* Dark Mode */
body.dark-mode {
    --light: #1E293B;
    --dark: #F8FAFC;
    --primary: #0F172A;
    --light-gray: #334155;
    --gray: #94A3B8;
}

body.dark-mode .main-content,
body.dark-mode .content-card,
body.dark-mode .widget,
body.dark-mode .stat-card,
body.dark-mode .modal-content {
    background: #1E293B;
    color: #E2E8F0;
    border-color: #334155;
}

body.dark-mode .data-table th {
    background: #334155;
    color: #E2E8F0;
}

body.dark-mode .data-table td {
    border-color: #334155;
}

body.dark-mode .form-group input,
body.dark-mode .form-group select,
body.dark-mode .form-group textarea {
    background: #334155;
    border-color: #475569;
    color: #E2E8F0;
}

/* Mobile Responsive */
@media (max-width: 768px) {
    .sidebar {
        position: fixed;
        top: 70px;
        left: 0;
        transform: translateX(-100%);
        height: calc(100vh - 70px);
        z-index: 999;
    }
    
    .sidebar.show {
        transform: translateX(0);
        box-shadow: 5px 0 15px rgba(0, 0, 0, 0.2);
    }
    
    .profile-info h3 {
        font-size: 16px;
    }
    
    .profile-info p {
        font-size: 12px;
    }
}

/* Scrollbar Styling */
.sidebar-nav::-webkit-scrollbar {
    width: 6px;
}

.sidebar-nav::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
}

.sidebar-nav::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.2);
    border-radius: 3px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.3);
}
</style>
<?php } ?>