-- phpMyAdmin SQL Dump
-- version 6.0.0-dev+20261108.1d0362d214
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 10, 2026 at 06:42 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_surat_sekolah`
--

-- --------------------------------------------------------

--
-- Table structure for table `jenis_surat`
--
CREATE TABLE `jenis_surat` (
  `id` int NOT NULL,
  `kode_klasifikasi` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan_syarat` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jenis_surat`
--

INSERT INTO `jenis_surat` (`id`, `kode_klasifikasi`, `nama_surat`, `keterangan_syarat`, `is_active`) VALUES
(1, '421.3', 'Surat Keterangan Kelakuan Baik', 'Scan Kartu Pelajar / Rapor terakhir dan surat pengantar wali kelas (PDF/JPG/PNG, maks 2 MB).', 1),
(2, '421.5', 'Surat Izin Kegiatan', 'Proposal atau surat permohonan izin kegiatan dari pembina ekstrakurikuler/OSIS (PDF/JPG/PNG, maks 2 MB).', 1),
(3, '423.4', 'Surat Pengantar Magang/PKL', 'Bukti persetujuan instansi/DU-DI tujuan dan surat persetujuan orang tua (PDF/JPG/PNG, maks 2 MB).', 1),
(4, '421.3', 'Surat Keterangan Aktif Siswa', 'Scan Kartu Pelajar atau bukti pembayaran daftar ulang semester berjalan (PDF/JPG/PNG, maks 2 MB).', 1);

-- --------------------------------------------------------

--
-- Table structure for table `nomor_surat`
--
CREATE TABLE `nomor_surat` (
  `id` int NOT NULL,
  `tahun` year NOT NULL,
  `nomor_urut` int NOT NULL,
  `nomor_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pengajuan_id` int NOT NULL,
  `tanggal_terbit` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nomor_surat`
--

INSERT INTO `nomor_surat` (`id`, `tahun`, `nomor_urut`, `nomor_lengkap`, `pengajuan_id`, `tanggal_terbit`) VALUES
(1, '2026', 1, '421.5/001/SMK-PGRI2/XII/2026', 1, '2026-12-10 09:41:38');

-- --------------------------------------------------------

--
-- Table structure for table `pengajuan_surat`
--
CREATE TABLE `pengajuan_surat` (
  `id` int NOT NULL,
  `kode_registrasi` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` int NOT NULL,
  `jenis_surat_id` int DEFAULT NULL,
  `jenis_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keperluan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lampiran` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `catatan_tu` text COLLATE utf8mb4_unicode_ci,
  `catatan_pejabat` text COLLATE utf8mb4_unicode_ci,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengajuan_surat`
--

INSERT INTO `pengajuan_surat` (`id`, `kode_registrasi`, `user_id`, `jenis_surat_id`, `jenis_surat`, `keperluan`, `lampiran`, `status`, `catatan_tu`, `catatan_pejabat`, `tanggal_pengajuan`, `updated_at`) VALUES
(1, 'REG-2026-0001', 4, 2, 'Surat Izin Kegiatan', 'asjdfsdlfarfew', '75ae97696e7f649e16986d4982f62a4f.pdf', 'disetujui', 'Berkas lengkap dan terverifikasi oleh TU.', NULL, '2026-12-10 09:37:45', '2026-12-10 09:41:38'),
(2, 'REG-2026-0002', 4, 1, 'Surat Keterangan Kelakuan Baik', 'rtgghrtrgtgstrrgt', '6103794ba73a3afabc98ef1727c21dae.pdf', 'Menunggu Verifikasi TU', NULL, NULL, '2026-12-10 13:27:08', NULL),
(3, 'REG-2026-0003', 4, 2, 'Surat Izin Kegiatan', 'asdfaasd', 'a42c5157a78f91a6a501015de5639a4f.pdf', 'Menunggu Verifikasi TU', NULL, NULL, '2026-12-10 13:30:16', NULL),
(4, 'REG-2026-0004', 4, 2, 'Surat Izin Kegiatan', 'asdfaasd', '8f2faefb0dbc1b33ebbfc6fb83f4ccd0.pdf', 'Menunggu Verifikasi TU', NULL, NULL, '2026-12-10 13:30:22', NULL),
(5, 'REG-2026-0005', 4, 2, 'Surat Izin Kegiatan', 'sadfadf', 'a4959b2413dbe9cae4d01deb50e0bbab.pdf', 'Menunggu Verifikasi TU', NULL, NULL, '2026-12-10 13:33:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_pengajuan`
--
CREATE TABLE `riwayat_pengajuan` (
  `id` int NOT NULL,
  `pengajuan_id` int NOT NULL,
  `user_id` int NOT NULL,
  `status_sebelumnya` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_baru` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_pengajuan`
--

INSERT INTO `riwayat_pengajuan` (`id`, `pengajuan_id`, `user_id`, `status_sebelumnya`, `status_baru`, `catatan`, `waktu`) VALUES
(1, 1, 4, NULL, 'Menunggu Verifikasi TU', 'Pengajuan surat dibuat oleh siswa.', '2026-12-10 09:37:45'),
(2, 1, 2, 'Menunggu Verifikasi TU', 'Diverifikasi TU', 'Diverifikasi TU dan diteruskan ke Pejabat.', '2026-12-10 09:40:47'),
(3, 1, 3, 'Diverifikasi TU', 'Disetujui', 'Disetujui oleh Pejabat. Terbit Nomor Surat: 421.5/001/SMK-PGRI2/XII/2026', '2026-12-10 09:41:38'),
(4, 2, 4, NULL, 'Menunggu Verifikasi TU', 'Pengajuan surat dibuat oleh siswa.', '2026-12-10 13:27:08'),
(5, 3, 4, NULL, 'Menunggu Verifikasi TU', 'Pengajuan surat dibuat oleh siswa.', '2026-12-10 13:30:16'),
(6, 4, 4, NULL, 'Menunggu Verifikasi TU', 'Pengajuan surat dibuat oleh siswa.', '2026-12-10 13:30:22'),
(7, 5, 4, NULL, 'Menunggu Verifikasi TU', 'Pengajuan surat dibuat oleh siswa.', '2026-12-10 13:33:57');

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--
CREATE TABLE `siswa` (
  `id` int NOT NULL,
  `nis` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nisn` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_kelamin` enum('L','P') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tempat_lahir` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `kelas` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jurusan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','lulus','pindah') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id`, `nis`, `nisn`, `nama`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `kelas`, `jurusan`, `alamat`, `no_hp`, `status`, `created_at`) VALUES
(1, '241017', '0081234517', 'Masrur Dias Cahya Pratama', 'L', 'Ponorogo', '2008-05-14', 'XII RPL 2', 'Rekayasa Perangkat Lunak', 'Jl. Soekarno Hatta No. 45, Ponorogo', '081234567890', 'aktif', '2026-12-10 01:23:01'),
(2, '241018', '0081234518', 'Alya Rahmawati Putri', 'P', 'Ponorogo', '2008-08-21', 'XII RPL 2', 'Rekayasa Perangkat Lunak', 'Jl. Ahmad Yani No. 12, Ponorogo', '081298765432', 'aktif', '2026-12-10 01:23:01');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--
CREATE TABLE `users` (
  `id` int NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('siswa','tu','pejabat','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `siswa_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `siswa_id`, `created_at`) VALUES
(1, 'Administrator Sistem', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL, '2026-12-10 01:23:02'),
(2, 'Staf Tata Usaha', 'tu_sterida', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'tu', NULL, '2026-12-10 01:23:02'),
(3, 'Kepala Sekolah SMK PGRI 2', 'kepsek', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pejabat', NULL, '2026-12-10 01:23:02'),
(4, 'Masrur Dias Cahya Pratama', '241017', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 1, '2026-12-10 01:23:02'),
(5, 'Alya Rahmawati Putri', '241018', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siswa', 2, '2026-12-10 01:23:02');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `jenis_surat`
--
ALTER TABLE `jenis_surat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_surat` (`nama_surat`);

--
-- Indexes for table `nomor_surat`
--
ALTER TABLE `nomor_surat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_lengkap` (`nomor_lengkap`),
  ADD UNIQUE KEY `pengajuan_id` (`pengajuan_id`),
  ADD UNIQUE KEY `uk_tahun_urut` (`tahun`,`nomor_urut`);

--
-- Indexes for table `pengajuan_surat`
--
ALTER TABLE `pengajuan_surat`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_registrasi` (`kode_registrasi`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_tanggal` (`tanggal_pengajuan`),
  ADD KEY `fk_pengajuan_user` (`user_id`),
  ADD KEY `fk_pengajuan_jenis` (`jenis_surat_id`);

--
-- Indexes for table `riwayat_pengajuan`
--
ALTER TABLE `riwayat_pengajuan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_riwayat_pengajuan` (`pengajuan_id`),
  ADD KEY `fk_riwayat_user` (`user_id`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD UNIQUE KEY `nisn` (`nisn`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `siswa_id` (`siswa_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `jenis_surat`
--
ALTER TABLE `jenis_surat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `nomor_surat`
--
ALTER TABLE `nomor_surat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pengajuan_surat`
--
ALTER TABLE `pengajuan_surat`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `riwayat_pengajuan`
--
ALTER TABLE `riwayat_pengajuan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `nomor_surat`
--
ALTER TABLE `nomor_surat`
  ADD CONSTRAINT `fk_nomor_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_surat` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pengajuan_surat`
--
ALTER TABLE `pengajuan_surat`
  ADD CONSTRAINT `fk_pengajuan_jenis` FOREIGN KEY (`jenis_surat_id`) REFERENCES `jenis_surat` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengajuan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_pengajuan`
--
ALTER TABLE `riwayat_pengajuan`
  ADD CONSTRAINT `fk_riwayat_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_surat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
