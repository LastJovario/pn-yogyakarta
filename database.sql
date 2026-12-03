-- =============================================================================
-- DATABASE DUMP: APLIKASI WEB INTERNAL PENGADILAN NEGERI YOGYAKARTA KELAS I A KHUSUS
-- Database: db_pn_yogyakarta
-- PP No. 5 Tahun 2024 (Acuan Gaji Pokok PNS)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `db_pn_yogyakarta` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_pn_yogyakarta`;

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Struktur Tabel `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'admin',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data user default: password is 'password123'
INSERT INTO `users` (`id`, `name`, `username`, `email`, `email_verified_at`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Administrator Kepegawaian', 'admin', 'admin@pn-yogyakarta.go.id', NOW(), '$2y$12$f0h2N4kMmsFw4sD1jD64KecV6lHq5U1R2u72Mtz6YJ7YdOcmP6B6m', 'admin', NULL, NOW(), NOW()),
(2, 'Operator Subbag Kepegawaian', 'operator', 'operator@pn-yogyakarta.go.id', NOW(), '$2y$12$f0h2N4kMmsFw4sD1jD64KecV6lHq5U1R2u72Mtz6YJ7YdOcmP6B6m', 'operator', NULL, NOW(), NOW());

-- --------------------------------------------------------
-- Struktur Tabel `pegawai`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pegawai`;
CREATE TABLE `pegawai` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nip` varchar(18) NOT NULL,
  `nama_lengkap` varchar(255) NOT NULL,
  `tempat_lahir` varchar(255) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL DEFAULT 'L',
  `pangkat` varchar(255) NOT NULL,
  `golongan` varchar(10) NOT NULL,
  `jabatan` varchar(255) NOT NULL,
  `unit_kerja` varchar(255) NOT NULL,
  `pendidikan_terakhir` varchar(255) DEFAULT NULL,
  `status_pegawai` enum('PNS','CPNS','PPPK') NOT NULL DEFAULT 'PNS',
  `gaji_pokok_terakhir` decimal(15,2) NOT NULL DEFAULT 0.00,
  `mkg_tahun_terakhir` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `mkg_bulan_terakhir` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `tmt_kgb_terakhir` date DEFAULT NULL,
  `nomor_sk_terakhir` varchar(255) DEFAULT NULL,
  `tanggal_sk_terakhir` date DEFAULT NULL,
  `pejabat_sk_terakhir` varchar(255) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pegawai_nip_unique` (`nip`),
  KEY `pegawai_golongan_index` (`golongan`),
  KEY `pegawai_status_aktif_index` (`status_aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data Dummy Pegawai Pengadilan Negeri Yogyakarta
INSERT INTO `pegawai` (`id`, `nip`, `nama_lengkap`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `pangkat`, `golongan`, `jabatan`, `unit_kerja`, `pendidikan_terakhir`, `status_pegawai`, `gaji_pokok_terakhir`, `mkg_tahun_terakhir`, `mkg_bulan_terakhir`, `tmt_kgb_terakhir`, `nomor_sk_terakhir`, `tanggal_sk_terakhir`, `pejabat_sk_terakhir`, `status_aktif`, `created_at`, `updated_at`) VALUES
(1, '196805121993031002', 'Dr. H. Bambang Pramono, S.H., M.Hum.', 'Yogyakarta', '1968-05-12', 'L', 'Pembina Utama Madya', 'IV/d', 'Ketua Pengadilan Negeri Yogyakarta', 'Pimpinan', 'S3 Ilmu Hukum', 'PNS', 5746900.00, 28, 0, '2023-04-01', 'W12-U1/120/KP.04.2/IV/2023', '2023-03-25', 'Ketua Pengadilan Tinggi Yogyakarta', 1, NOW(), NOW()),
(2, '197108151996032001', 'Dra. Hj. Sri Wahyuni, S.H., M.H.', 'Sleman', '1971-08-15', 'P', 'Pembina Utama Muda', 'IV/c', 'Wakil Ketua Pengadilan Negeri Yogyakarta', 'Pimpinan', 'S2 Magister Hukum', 'PNS', 5182300.00, 24, 0, '2023-10-01', 'W12-U1/345/KP.04.2/X/2023', '2023-09-20', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(3, '197403201999031003', 'H. Marwanto, S.H., M.H.', 'Bantul', '1974-03-20', 'L', 'Pembina Tingkat I', 'IV/b', 'Panitera', 'Kepaniteraan', 'S2 Magister Hukum', 'PNS', 4820000.00, 22, 0, '2024-01-01', 'W12-U1/015/KP.04.2/I/2024', '2023-12-15', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(4, '197607142001121002', 'Agus Sudaryanto, S.E., M.Si.', 'Kulon Progo', '1976-07-14', 'L', 'Pembina', 'IV/a', 'Sekretaris', 'Kesekretariatan', 'S2 Magister Sains', 'PNS', 4483200.00, 20, 0, '2024-02-01', 'W12-U1/045/KP.04.2/II/2024', '2024-01-18', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(5, '198209252008121001', 'Rendra Wibowo, S.Kom., M.Eng.', 'Gunungkidul', '1982-09-25', 'L', 'Penata Tingkat I', 'III/d', 'Kasubbag Kepegawaian, Ortala dan Tata Usaha', 'Sub Bagian Kepegawaian, Ortala dan Tata Usaha', 'S2 Teknik Informatika', 'PNS', 3919200.00, 14, 0, '2024-03-01', 'W12-U1/088/KP.04.2/III/2024', '2024-02-15', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(6, '198604102010122002', 'Retno Kusuma Wardani, S.H.', 'Yogyakarta', '1986-04-10', 'P', 'Penata', 'III/c', 'Panitera Pengganti', 'Kepaniteraan Pidana', 'S1 Ilmu Hukum', 'PNS', 3645400.00, 12, 0, '2023-07-01', 'W12-U1/210/KP.04.2/VII/2023', '2023-06-15', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(7, '198902182014031001', 'Fajar Prasetyo, S.H.', 'Surakarta', '1989-02-18', 'L', 'Penata Muda Tingkat I', 'III/b', 'Panitera Pengganti', 'Kepaniteraan Perdata', 'S1 Ilmu Hukum', 'PNS', 3287000.00, 8, 0, '2023-09-01', 'W12-U1/312/KP.04.2/IX/2023', '2023-08-20', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(8, '199406222019031004', 'Dimas Suryo Wicaksono, S.Kom.', 'Yogyakarta', '1994-06-22', 'L', 'Penata Muda', 'III/a', 'Pranata Komputer Ahli Pertama', 'Sub Bagian Perencanaan, TI, dan Pelaporan', 'S1 Ilmu Komputer', 'PNS', 2963900.00, 4, 0, '2023-03-01', 'W12-U1/095/KP.04.2/III/2023', '2023-02-18', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(9, '198511082009121003', 'Triyono, S.H.', 'Bantul', '1985-11-08', 'L', 'Pengatur Tingkat I', 'II/d', 'Jurusita', 'Kepaniteraan Perdata', 'S1 Ilmu Hukum', 'PNS', 3025700.00, 13, 0, '2023-11-01', 'W12-U1/390/KP.04.2/XI/2023', '2023-10-15', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW()),
(10, '199612052020122005', 'Anisa Fitriani, A.Md.', 'Sleman', '1996-12-05', 'P', 'Pengatur', 'II/c', 'Pengelola Perkara', 'Kepaniteraan Hukum', 'D3 Administrasi Perkantoran', 'PNS', 2485900.00, 3, 0, '2024-01-01', 'W12-U1/021/KP.04.2/I/2024', '2023-12-20', 'Ketua Pengadilan Negeri Yogyakarta', 1, NOW(), NOW());

-- --------------------------------------------------------
-- Struktur Tabel `ref_gaji_pns` (PP No. 5 Tahun 2024)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ref_gaji_pns`;
CREATE TABLE `ref_gaji_pns` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `golongan` varchar(10) NOT NULL,
  `mkg` smallint(5) UNSIGNED NOT NULL,
  `gaji_pokok` decimal(15,2) NOT NULL,
  `dasar_hukum` varchar(255) NOT NULL DEFAULT 'PP No. 5 Tahun 2024',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ref_gaji_pns_golongan_mkg_unique` (`golongan`,`mkg`),
  KEY `ref_gaji_pns_golongan_index` (`golongan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data Gaji PNS PP No. 5 Tahun 2024
INSERT INTO `ref_gaji_pns` (`golongan`, `mkg`, `gaji_pokok`, `dasar_hukum`, `created_at`, `updated_at`) VALUES
('I/a', 0, 1685700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 2, 1738800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 4, 1793500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 6, 1850000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 8, 1908300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 10, 1968400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 12, 2030400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 14, 2094400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 16, 2160300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 18, 2228400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 20, 2298500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 22, 2370900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 24, 2445600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/a', 26, 2522600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 3, 1840800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 5, 1898800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 7, 1958600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 9, 2020300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 11, 2083900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 13, 2149500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 15, 2217200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 17, 2287000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 19, 2359100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 21, 2433400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 23, 2510000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 25, 2589100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/b', 27, 2670700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 3, 1918700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 5, 1979100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 7, 2041400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 9, 2105700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 11, 2172000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 13, 2240400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 15, 2311000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 17, 2383800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 19, 2458900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 21, 2536300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 23, 2616200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 25, 2698600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/c', 27, 2783700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 3, 1999900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 5, 2062900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 7, 2127800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 9, 2194800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 11, 2264000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 13, 2335300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 15, 2408800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 17, 2484700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 19, 2562900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 21, 2643600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 23, 2726900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 25, 2812800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('I/d', 27, 2901400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 0, 2184000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 1, 2218400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 3, 2288200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 5, 2360300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 7, 2434600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 9, 2511300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 11, 2590400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 13, 2672000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 15, 2756200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 17, 2843000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 19, 2932500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 21, 3024900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 23, 3120100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 25, 3218400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 27, 3319800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 29, 3424300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 31, 3532200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/a', 33, 3643400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 3, 2385000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 5, 2460100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 7, 2537600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 9, 2617500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 11, 2700000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 13, 2785000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 15, 2872800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 17, 2963200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 19, 3056600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 21, 3152900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 23, 3252200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 25, 3354600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 27, 3460300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 29, 3569300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 31, 3681700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/b', 33, 3797500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 3, 2485900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 5, 2564200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 7, 2645000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 9, 2728300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 11, 2814200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 13, 2902900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 15, 2994300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 17, 3088600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 19, 3185900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 21, 3286200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 23, 3389700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 25, 3496500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 27, 3606600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 29, 3720200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 31, 3837400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/c', 33, 3958200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 3, 2591100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 5, 2672700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 7, 2756900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 9, 2843700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 11, 2933300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 13, 3025700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 15, 3121000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 17, 3219300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 19, 3320700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 21, 3425300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 23, 3533200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 25, 3644500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 27, 3759300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 29, 3877700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 31, 3999800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('II/d', 33, 4125600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 0, 2785700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 2, 2873500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 4, 2963900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 6, 3057300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 8, 3153600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 10, 3252900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 12, 3355400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 14, 3461100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 16, 3570100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 18, 3682500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 20, 3798500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 22, 3918200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 24, 4041600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 26, 4168900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 28, 4300200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 30, 4435600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/a', 32, 4575200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 0, 2903600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 2, 2995000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 4, 3089300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 6, 3186600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 8, 3287000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 10, 3390500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 12, 3497300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 14, 3607400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 16, 3721100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 18, 3838300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 20, 3959200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 22, 4083900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 24, 4212500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 26, 4345200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 28, 4482000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 30, 4623200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/b', 32, 4768800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 0, 3026400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 2, 3121700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 4, 3220100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 6, 3321500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 8, 3426100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 10, 3534100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 12, 3645400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 14, 3760200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 16, 3878700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 18, 4000900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 20, 4126900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 22, 4256900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 24, 4391000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 26, 4529300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 28, 4672000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 30, 4819100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/c', 32, 4970500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 0, 3154400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 2, 3253700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 4, 3356200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 6, 3461900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 8, 3571000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 10, 3683500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 12, 3799500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 14, 3919200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 16, 4042600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 18, 4169900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 20, 4301300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 22, 4436700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 24, 4576400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 26, 4720600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 28, 4869200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 30, 5022600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('III/d', 32, 5180700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 0, 3287800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 2, 3391400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 4, 3498200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 6, 3608400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 8, 3722000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 10, 3839200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 12, 3960200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 14, 4084900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 16, 4213600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 18, 4346300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 20, 4483200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 22, 4624400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 24, 4770100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 26, 4920300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 28, 5075300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 30, 5235200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/a', 32, 5399900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 0, 3426900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 2, 3534800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 4, 3646200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 6, 3761000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 8, 3879500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 10, 4001700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 12, 4127700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 14, 4257700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 16, 4391800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 18, 4530100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 20, 4672800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 22, 4820000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 24, 4971800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 26, 5128400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 28, 5289900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 30, 5456500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/b', 32, 5628300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 0, 3571900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 2, 3684400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 4, 3800400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 6, 3920200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 8, 4043700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 10, 4171000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 12, 4302400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 14, 4438000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 16, 4577800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 18, 4721900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 20, 4870700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 22, 5024100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 24, 5182300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 26, 5345500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 28, 5513800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 30, 5687500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/c', 32, 5866400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 0, 3723000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 2, 3840300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 4, 3961200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 6, 4086000.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 8, 4214700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 10, 4347500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 12, 4484300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 14, 4625500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 16, 4771200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 18, 4921500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 20, 5076500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 22, 5236400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 24, 5401300.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 26, 5571400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 28, 5746900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 30, 5927900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/d', 32, 6114500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 0, 3880400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 2, 4002600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 4, 4128700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 6, 4258800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 8, 4392900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 10, 4531200.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 12, 4673900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 14, 4821100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 16, 4972900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 18, 5129500.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 20, 5291100.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 22, 5457700.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 24, 5629600.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 26, 5806900.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 28, 5989800.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 30, 6178400.00, 'PP No. 5 Tahun 2024', NOW(), NOW()),
('IV/e', 32, 6373200.00, 'PP No. 5 Tahun 2024', NOW(), NOW());

-- --------------------------------------------------------
-- Struktur Tabel `arsip_surat`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `arsip_surat`;
CREATE TABLE `arsip_surat` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_surat` varchar(255) NOT NULL,
  `jenis_surat` varchar(50) NOT NULL,
  `perihal` varchar(255) NOT NULL,
  `pegawai_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nama_pegawai_terkait` text DEFAULT NULL,
  `tanggal_surat` date NOT NULL,
  `file_path_pdf` varchar(255) DEFAULT NULL,
  `file_path_docx` varchar(255) DEFAULT NULL,
  `moda_pelaksanaan_tugas` varchar(20) NOT NULL DEFAULT 'offline',
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `arsip_surat_nomor_surat_index` (`nomor_surat`),
  KEY `arsip_surat_jenis_surat_index` (`jenis_surat`),
  KEY `arsip_surat_moda_pelaksanaan_tugas_index` (`moda_pelaksanaan_tugas`),
  KEY `arsip_surat_pegawai_id_foreign` (`pegawai_id`),
  KEY `arsip_surat_user_id_foreign` (`user_id`),
  CONSTRAINT `arsip_surat_pegawai_id_foreign` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`) ON DELETE SET NULL,
  CONSTRAINT `arsip_surat_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur Tabel Pendukung Laravel (Sessions, Cache, Jobs, Migrations)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_09_11_000001_create_pegawai_table', 1),
(5, '2026_09_11_000002_create_ref_gaji_pns_table', 1),
(6, '2026_09_11_000003_create_arsip_surat_table', 1),
(7, '2026_09_25_000001_add_moda_pelaksanaan_tugas_to_arsip_surat_table', 2)
ON DUPLICATE KEY UPDATE `id`=`id`;

SET FOREIGN_KEY_CHECKS=1;
COMMIT;

