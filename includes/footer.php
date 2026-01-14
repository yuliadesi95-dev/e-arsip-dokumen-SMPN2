<?php
// Prevent direct access
if (!defined('FOOTER_INCLUDED')) {
    define('FOOTER_INCLUDED', true);
?>
<!-- Main Footer -->
<footer class="main-footer">
    <div class="footer-content">
        <div class="footer-section">
            <h4>E-Arsip SMPN 2 Kualuh Leidong</h4>
            <p>Sistem pengarsipan dokumen digital terintegrasi untuk meningkatkan efisiensi administrasi sekolah.</p>
        </div>
        
        <div class="footer-section">
            <h4>Kontak</h4>
            <ul class="contact-list">
                <li>
                    <span class="contact-icon">📍</span>
                    <span>Jl. Pendidikan No. 123, Kualuh Leidong</span>
                </li>
                <li>
                    <span class="contact-icon">📞</span>
                    <span>(0624) 12345</span>
                </li>
                <li>
                    <span class="contact-icon">📧</span>
                    <span>arsip@smpn2kualuhleidong.sch.id</span>
                </li>
            </ul>
        </div>
        
        <div class="footer-section">
            <h4>Tautan Cepat</h4>
            <ul class="quick-links">
                <li><a href="#" onclick="window.print()">🖨️ Cetak Halaman</a></li>
                <li><a href="#" id="helpBtn">❓ Bantuan</a></li>
                <li><a href="#" id="feedbackBtn">💬 Beri Masukan</a></li>
                <li><a href="logout.php">🚪 Logout</a></li>
            </ul>
        </div>
        
        <div class="footer-section">
            <h4>Statistik Sistem</h4>
            <div class="system-stats" id="systemStats">
                <div class="stat-loading">Memuat...</div>
            </div>
        </div>
    </div>
    
    <div class="footer-bottom">
        <div class="copyright">
            &copy; <?php echo date('Y'); ?> SMP Negeri 2 Kualuh Leidong. Hak Cipta Dilindungi.
        </div>
        <div class="version-info">
            <span>Versi 1.0</span>
            <span class="separator">•</span>
            <span id="serverTime"></span>
            <span class="separator">•</span>
            <span id="userCount">0 Pengguna Online</span>
        </div>
    </div>
</footer>

<!-- Help Modal -->
<div class="modal" id="helpModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Bantuan & Panduan</h3>
            <button class="btn-close" onclick="EArsip.closeModal('helpModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="help-categories">
                <div class="help-category">
                    <h4>📁 Upload Dokumen</h4>
                    <ul>
                        <li>Format file yang didukung: PDF, DOC, XLS, JPG, PNG</li>
                        <li>Ukuran maksimal: 10MB per file</li>
                        <li>Pastikan judul dokumen jelas dan deskriptif</li>
                        <li>Pilih kategori yang sesuai dengan dokumen</li>
                    </ul>
                </div>
                
                <div class="help-category">
                    <h4>🔍 Pencarian Dokumen</h4>
                    <ul>
                        <li>Gunakan kata kunci spesifik untuk hasil lebih akurat</li>
                        <li>Filter berdasarkan kategori untuk menyempitkan hasil</li>
                        <li>Gunakan rentang tanggal untuk pencarian periode tertentu</li>
                        <li>Hasil pencarian dapat diurutkan berdasarkan tanggal atau judul</li>
                    </ul>
                </div>
                
                <div class="help-category">
                    <h4>👥 Manajemen Pengguna</h4>
                    <ul>
                        <li>Hanya admin yang dapat menambah/mengedit pengguna</li>
                        <li>Setiap pengguna memiliki hak akses sesuai role</li>
                        <li>Password default dapat direset oleh admin</li>
                        <li>Status pengguna dapat diaktifkan/nonaktifkan</li>
                    </ul>
                </div>
            </div>
            
            <div class="help-contact">
                <h4>Butuh Bantuan Lebih Lanjut?</h4>
                <p>Hubungi tim IT support sekolah:</p>
                <ul>
                    <li>📞 (0624) 12345 ext. 201</li>
                    <li>📧 it-support@smpn2kualuhleidong.sch.id</li>
                    <li>📍 Ruang IT, Lantai 2 Gedung Administrasi</li>
                </ul>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="EArsip.closeModal('helpModal')">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- Feedback Modal -->
<div class="modal" id="feedbackModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Beri Masukan</h3>
            <button class="btn-close" onclick="EArsip.closeModal('feedbackModal')">&times;</button>
        </div>
        <form id="feedbackForm" method="POST" action="includes/submit-feedback.php">
            <div class="modal-body">
                <div class="form-group">
                    <label for="feedbackType">Jenis Masukan *</label>
                    <select id="feedbackType" name="type" required>
                        <option value="">Pilih jenis masukan</option>
                        <option value="bug">Laporan Bug/Kesalahan</option>
                        <option value="suggestion">Saran Perbaikan</option>
                        <option value="feature">Permintaan Fitur Baru</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="feedbackMessage">Masukan Anda *</label>
                    <textarea id="feedbackMessage" name="message" rows="5" required 
                              placeholder="Deskripsikan masukan Anda secara detail..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="feedbackPriority">Prioritas</label>
                    <select id="feedbackPriority" name="priority">
                        <option value="low">Rendah</option>
                        <option value="medium" selected>Sedang</option>
                        <option value="high">Tinggi</option>
                        <option value="urgent">Sangat Penting</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" 
                        onclick="EArsip.closeModal('feedbackModal')">
                    Batal
                </button>
                <button type="submit" class="btn-primary">
                    Kirim Masukan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Load system stats
    loadSystemStats();
    
    // Update server time
    updateServerTime();
    
    // Update user count periodically
    setInterval(updateUserCount, 30000);
    
    // Help and feedback modals
    const helpBtn = document.getElementById('helpBtn');
    const feedbackBtn = document.getElementById('feedbackBtn');
    
    if (helpBtn) {
        helpBtn.addEventListener('click', function(e) {
            e.preventDefault();
            EArsip.openModal('helpModal');
        });
    }
    
    if (feedbackBtn) {
        feedbackBtn.addEventListener('click', function(e) {
            e.preventDefault();
            EArsip.openModal('feedbackModal');
        });
    }
    
    // Handle feedback form submission
    const feedbackForm = document.getElementById('feedbackForm');
    if (feedbackForm) {
        feedbackForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch(this.action, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Terima kasih! Masukan Anda telah dikirim.');
                    EArsip.closeModal('feedbackModal');
                    feedbackForm.reset();
                } else {
                    alert('Gagal mengirim masukan: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat mengirim masukan.');
            });
        });
    }
    
    // Functions
    function loadSystemStats() {
        const statsContainer = document.getElementById('systemStats');
        
        fetch('includes/get-system-stats.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statsContainer.innerHTML = `
                        <div class="stat-item">
                            <span class="stat-label">Total Dokumen:</span>
                            <span class="stat-value">${data.total_documents}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Pengguna Aktif:</span>
                            <span class="stat-value">${data.active_users}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Upload Hari Ini:</span>
                            <span class="stat-value">${data.today_uploads}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Penyimpanan:</span>
                            <span class="stat-value">${data.storage_used}</span>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error loading stats:', error);
                statsContainer.innerHTML = '<div class="stat-error">Gagal memuat statistik</div>';
            });
    }
    
    function updateServerTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZone: 'Asia/Jakarta'
        };
        
        const timeString = now.toLocaleDateString('id-ID', options);
        document.getElementById('serverTime').textContent = timeString;
        
        // Update every second
        setTimeout(updateServerTime, 1000);
    }
    
    function updateUserCount() {
        fetch('includes/get-online-users.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('userCount').textContent = 
                        `${data.count} Pengguna Online`;
                }
            })
            .catch(error => {
                console.error('Error updating user count:', error);
            });
    }
    
    // Initial user count update
    updateUserCount();
});
</script>

<style>
/* Footer Styles */
.main-footer {
    background: var(--primary);
    color: white;
    padding: 40px 0 0 0;
    margin-top: 50px;
}

.footer-content {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
    padding: 0 30px 30px 30px;
    max-width: 1200px;
    margin: 0 auto;
}

.footer-section h4 {
    color: white;
    margin-bottom: 20px;
    font-size: 16px;
    font-weight: 600;
    border-bottom: 2px solid var(--secondary);
    padding-bottom: 10px;
}

.footer-section p {
    color: rgba(255, 255, 255, 0.8);
    line-height: 1.6;
    font-size: 14px;
}

.contact-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.contact-list li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 12px;
    color: rgba(255, 255, 255, 0.8);
    font-size: 14px;
}

.contact-icon {
    font-size: 16px;
    flex-shrink: 0;
    margin-top: 2px;
}

.quick-links {
    list-style: none;
    padding: 0;
    margin: 0;
}

.quick-links li {
    margin-bottom: 10px;
}

.quick-links a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    font-size: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: color 0.3s;
}

.quick-links a:hover {
    color: var(--secondary);
}

.system-stats {
    display: grid;
    gap: 10px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.stat-label {
    color: rgba(255, 255, 255, 0.8);
    font-size: 13px;
}

.stat-value {
    color: white;
    font-weight: 600;
    font-size: 13px;
}

.stat-loading,
.stat-error {
    color: rgba(255, 255, 255, 0.8);
    font-size: 13px;
    text-align: center;
    padding: 20px;
}

.footer-bottom {
    background: rgba(0, 0, 0, 0.2);
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.copyright {
    color: rgba(255, 255, 255, 0.7);
    font-size: 13px;
}

.version-info {
    display: flex;
    align-items: center;
    gap: 10px;
    color: rgba(255, 255, 255, 0.7);
    font-size: 13px;
}

.separator {
    color: rgba(255, 255, 255, 0.3);
}

#serverTime {
    font-family: monospace;
    font-size: 12px;
}

/* Help Modal Styles */
.help-categories {
    display: grid;
    gap: 20px;
    margin-bottom: 30px;
}

.help-category h4 {
    margin-top: 0;
    color: var(--primary);
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.help-category ul {
    margin: 10px 0 0 0;
    padding-left: 20px;
}

.help-category li {
    margin-bottom: 8px;
    font-size: 14px;
    color: var(--gray);
    line-height: 1.5;
}

.help-contact {
    background: var(--light);
    padding: 20px;
    border-radius: 8px;
    border-left: 4px solid var(--secondary);
}

.help-contact h4 {
    margin-top: 0;
    color: var(--primary);
}

.help-contact ul {
    list-style: none;
    padding: 0;
    margin: 10px 0 0 0;
}

.help-contact li {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 14px;
    color: var(--gray);
}

/* Responsive Footer */
@media (max-width: 768px) {
    .footer-content {
        grid-template-columns: 1fr;
        padding: 0 20px 20px 20px;
    }
    
    .footer-bottom {
        flex-direction: column;
        text-align: center;
        gap: 10px;
    }
    
    .version-info {
        flex-wrap: wrap;
        justify-content: center;
    }
}
</style>
<?php } ?>