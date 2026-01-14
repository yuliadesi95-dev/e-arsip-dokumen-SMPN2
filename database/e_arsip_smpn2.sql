create database e_arsip_smpn2;
use e_arsip_smpn2;

CREATE TABLE `arsip` (
  `id` int(11) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `kategori_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploader_id` int(11) NOT NULL,
  `tanggal_upload` timestamp NOT NULL DEFAULT current_timestamp(),
  `tanggal_dokumen` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `arsip`
--

INSERT INTO `arsip` (`id`, `judul`, `deskripsi`, `kategori_id`, `file_name`, `file_size`, `file_type`, `uploader_id`, `tanggal_upload`, `tanggal_dokumen`) VALUES
(1, 'demo', 'demo aja', 8, '694eac92779cd_demo.jpg', 7472189, 'image/jpeg', 2, '2025-12-26 15:41:06', '2025-12-26');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'Surat Masuk', 'Surat masuk dari instansi lain', '2025-12-26 14:15:24'),
(2, 'Surat Keluar', 'Surat yang dikeluarkan sekolah', '2025-12-26 14:15:24'),
(3, 'SK (Surat Keputusan)', 'Surat keputusan kepala sekolah', '2025-12-26 14:15:24'),
(4, 'Nilai Siswa', 'Dokumen nilai siswa', '2025-12-26 14:15:24'),
(5, 'Laporan', 'Laporan kegiatan', '2025-12-26 14:15:24'),
(6, 'RPP', 'Rencana Pelaksanaan Pembelajaran', '2025-12-26 14:15:24'),
(7, 'Administrasi', 'Dokumen administrasi sekolah', '2025-12-26 14:15:24'),
(8, 'demo', 'demo aja', '2025-12-26 14:25:12');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aktivitas` varchar(255) NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `user_id`, `aktivitas`, `waktu`, `ip_address`) VALUES
(1, 1, 'Login ke sistem', '2025-12-26 14:24:35', '::1'),
(2, 1, 'Menambah kategori: demo', '2025-12-26 14:25:12', NULL),
(3, 1, 'Menambah pengguna baru: yulia (guru)', '2025-12-26 14:26:23', NULL),
(4, 1, 'Menambah pengguna baru: fathur (kepsek)', '2025-12-26 14:27:02', NULL),
(5, 1, 'Logout dari sistem', '2025-12-26 14:28:45', '::1'),
(6, 3, 'Login ke sistem', '2025-12-26 14:28:51', '::1'),
(7, 3, 'Logout dari sistem', '2025-12-26 14:39:02', '::1'),
(8, 2, 'Login ke sistem', '2025-12-26 14:39:19', '::1'),
(9, 2, 'Logout dari sistem', '2025-12-26 14:40:38', '::1'),
(10, 1, 'Login ke sistem', '2025-12-26 14:40:45', '::1'),
(11, 1, 'Logout dari sistem', '2025-12-26 14:41:40', '::1'),
(12, 3, 'Login ke sistem', '2025-12-26 14:41:48', '::1'),
(13, 3, 'Logout dari sistem', '2025-12-26 14:43:52', '::1'),
(14, 3, 'Login ke sistem', '2025-12-26 14:43:59', '::1'),
(15, 3, 'Logout dari sistem', '2025-12-26 14:45:09', '::1'),
(16, 1, 'Login ke sistem', '2025-12-26 14:45:17', '::1'),
(17, 1, 'Logout dari sistem', '2025-12-26 14:47:12', '::1'),
(18, 1, 'Login ke sistem', '2025-12-26 14:48:15', '::1'),
(19, 1, 'Logout dari sistem', '2025-12-26 14:53:28', '::1'),
(20, 1, 'Login ke sistem', '2025-12-26 14:53:34', '::1'),
(21, 1, 'Logout dari sistem', '2025-12-26 14:54:45', '::1'),
(22, 2, 'Login ke sistem', '2025-12-26 14:54:56', '::1'),
(23, 2, 'Logout dari sistem', '2025-12-26 15:06:16', '::1'),
(24, 1, 'Login ke sistem', '2025-12-26 15:06:23', '::1'),
(25, 1, 'Logout dari sistem', '2025-12-26 15:40:24', '::1'),
(26, 2, 'Login ke sistem', '2025-12-26 15:40:30', '::1'),
(27, 2, 'Mengupload dokumen: demo', '2025-12-26 15:41:06', NULL),
(28, 2, 'Logout dari sistem', '2025-12-26 15:41:36', '::1'),
(29, 1, 'Login ke sistem', '2025-12-26 15:41:41', '::1'),
(30, 1, 'Logout dari sistem', '2025-12-26 16:01:13', '::1'),
(31, 2, 'Login ke sistem', '2025-12-26 16:01:21', '::1'),
(32, 2, 'Logout dari sistem', '2025-12-26 16:03:52', '::1'),
(33, 1, 'Login ke sistem', '2025-12-26 16:03:58', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','guru','kepsek') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `created_at`, `status`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Sistem', 'admin', '2025-12-26 14:15:24', 'active'),
(2, 'yulia', '$2y$10$MJ0DdeqYUUP.OZKp3NksQOT8XI72Z0MVkY3PAsYbJLWXcDai6bEhi', 'Yulia Desi Sagita', 'guru', '2025-12-26 14:26:23', 'active'),
(3, 'fathur', '$2y$10$kWoNoCnn77rlL5wAEcRHL.2oGlDxZjJzVIRQ1ynLlbTFALK6ox0ke', 'Dr fathur rizky', 'kepsek', '2025-12-26 14:27:02', 'active');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `arsip`
--
ALTER TABLE `arsip`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_arsip_kategori` (`kategori_id`),
  ADD KEY `idx_arsip_uploader` (`uploader_id`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_log_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `arsip`
--
ALTER TABLE `arsip`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `arsip`
--
ALTER TABLE `arsip`
  ADD CONSTRAINT `arsip_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`),
  ADD CONSTRAINT `arsip_ibfk_2` FOREIGN KEY (`uploader_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
