-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 29, 2026 at 03:08 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `iwash`
--

-- --------------------------------------------------------

--
-- Table structure for table `layanan`
--

CREATE TABLE `layanan` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jenis` enum('kiloan','satuan','dry_cleaning') NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `harga` int(11) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `durasi_jam` smallint(5) UNSIGNED NOT NULL DEFAULT 48
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `layanan`
--

INSERT INTO `layanan` (`id`, `nama`, `jenis`, `satuan`, `harga`, `aktif`, `durasi_jam`) VALUES
(1, 'Cuci kiloan', 'kiloan', 'kg', 7000, 1, 48),
(2, 'Cuci + setrika', 'kiloan', 'kg', 9000, 1, 48),
(3, 'Cuci satuan', 'satuan', 'item', 12000, 1, 48),
(4, 'Cuci sepatu', 'satuan', 'pasang', 35000, 1, 48),
(5, 'Dry cleaning', 'dry_cleaning', 'item', 30000, 1, 48),
(6, 'Cuci Tas', 'satuan', 'pcs', 45000, 1, 48);

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id`, `nama`, `telepon`, `alamat`, `created_at`, `catatan`) VALUES
(1, 'Budi Santoso', '081234567801', NULL, '2026-11-21 21:17:26', NULL),
(2, 'Siti Rahma', '081234567802', NULL, '2026-11-21 21:17:26', NULL),
(3, 'Andi Pratama', '081234567803', NULL, '2026-11-21 21:17:26', NULL),
(4, 'Aji Pameling', '085892142291', NULL, '2026-11-22 18:05:32', NULL),
(5, 'aji', '08912310231249', '', '2026-11-24 16:12:16', ''),
(7, 'Bayu Aji Kencono', '08921231231', '', '2026-11-24 16:27:21', ''),
(8, 'kencono', '089287651823', '', '2026-11-24 17:37:05', ''),
(9, 'Vanessa', '081288632198', '', '2026-11-25 15:00:27', ''),
(10, 'Bayu Aji', '082932312932', '', '2026-12-04 22:52:11', '');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `metode` enum('tunai','transfer','qris') NOT NULL DEFAULT 'tunai',
  `user_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id`, `transaksi_id`, `jumlah`, `metode`, `user_id`, `created_at`) VALUES
(1, 1, 18000, 'transfer', 2, '2026-11-21 21:21:37'),
(2, 2, 24000, 'qris', 2, '2026-11-22 18:06:12'),
(3, 3, 12000, 'tunai', 2, '2026-11-24 14:11:26'),
(5, 5, 90000, 'qris', 2, '2026-11-24 16:13:57'),
(6, 6, 30000, 'transfer', 2, '2026-11-24 17:37:33'),
(7, 7, 18000, 'qris', 2, '2026-11-24 17:38:32'),
(8, 9, 9000, 'tunai', 2, '2026-11-24 19:53:26'),
(9, 10, 12000, 'qris', 2, '2026-11-25 15:00:59'),
(10, 12, 30000, 'qris', 2, '2026-12-04 22:29:45'),
(11, 13, 30000, 'qris', 2, '2026-12-04 22:34:18'),
(12, 15, 24000, 'qris', 2, '2026-12-04 22:52:47'),
(13, 16, 9000, 'qris', 2, '2026-12-04 23:10:31'),
(14, 17, 9000, 'qris', 2, '2026-12-04 23:18:17');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status`
--

CREATE TABLE `riwayat_status` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `status` enum('diproses','dicuci','disetrika','selesai','diambil') NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_status`
--

INSERT INTO `riwayat_status` (`id`, `transaksi_id`, `status`, `user_id`, `created_at`) VALUES
(1, 1, 'diproses', 2, '2026-11-21 21:21:37'),
(2, 1, 'dicuci', 2, '2026-11-21 21:27:38'),
(3, 1, 'disetrika', 2, '2026-11-21 21:27:40'),
(4, 1, 'selesai', 2, '2026-11-21 21:27:42'),
(5, 1, 'diambil', 2, '2026-11-22 18:04:56'),
(6, 2, 'diproses', 2, '2026-11-22 18:05:55'),
(7, 2, 'dicuci', 2, '2026-11-22 18:06:16'),
(8, 2, 'disetrika', 2, '2026-11-22 18:06:19'),
(9, 2, 'selesai', 2, '2026-11-22 18:06:20'),
(10, 2, 'diambil', 2, '2026-11-22 18:06:23'),
(11, 3, 'diproses', 2, '2026-11-24 14:11:09'),
(12, 3, 'dicuci', 2, '2026-11-24 14:11:17'),
(13, 3, 'disetrika', 2, '2026-11-24 14:11:19'),
(14, 3, 'selesai', 2, '2026-11-24 14:11:20'),
(15, 3, 'diambil', 2, '2026-11-24 14:11:22'),
(21, 5, 'diproses', 2, '2026-11-24 16:13:57'),
(22, 5, 'dicuci', 2, '2026-11-24 16:14:26'),
(23, 5, 'disetrika', 2, '2026-11-24 16:14:29'),
(24, 5, 'selesai', 2, '2026-11-24 16:14:32'),
(25, 5, 'diambil', 2, '2026-11-24 16:14:35'),
(26, 6, 'diproses', 2, '2026-11-24 17:37:33'),
(27, 7, 'diproses', 2, '2026-11-24 17:38:32'),
(28, 8, 'diproses', 2, '2026-11-24 17:38:58'),
(29, 8, 'dicuci', 2, '2026-11-24 17:39:11'),
(30, 6, 'dicuci', 2, '2026-11-24 17:39:13'),
(31, 6, 'disetrika', 2, '2026-11-24 17:39:16'),
(32, 9, 'diproses', 2, '2026-11-24 19:53:13'),
(33, 7, 'dicuci', 2, '2026-11-24 19:53:56'),
(34, 7, 'disetrika', 2, '2026-11-24 19:53:57'),
(35, 6, 'selesai', 2, '2026-11-24 19:53:59'),
(36, 10, 'diproses', 2, '2026-11-25 15:00:59'),
(37, 11, 'diproses', 2, '2026-12-03 21:40:53'),
(38, 12, 'diproses', 2, '2026-12-04 22:29:45'),
(39, 13, 'diproses', 2, '2026-12-04 22:34:18'),
(40, 14, 'diproses', 2, '2026-12-04 22:40:05'),
(41, 15, 'diproses', 2, '2026-12-04 22:52:47'),
(42, 15, 'dicuci', 2, '2026-12-04 22:53:28'),
(43, 15, 'disetrika', 2, '2026-12-04 22:53:31'),
(44, 15, 'selesai', 2, '2026-12-04 22:53:35'),
(45, 15, 'diambil', 2, '2026-12-04 22:53:40'),
(46, 16, 'diproses', 2, '2026-12-04 23:10:31'),
(47, 17, 'diproses', 2, '2026-12-04 23:18:17'),
(48, 17, 'dicuci', 2, '2026-12-04 23:18:56'),
(49, 17, 'disetrika', 2, '2026-12-04 23:18:58'),
(50, 17, 'selesai', 2, '2026-12-04 23:19:01'),
(51, 17, 'diambil', 2, '2026-12-04 23:19:09');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `no_order` varchar(20) NOT NULL,
  `pelanggan_id` int(11) NOT NULL,
  `layanan_id` int(11) NOT NULL,
  `jumlah` decimal(8,2) NOT NULL,
  `harga_satuan` int(11) NOT NULL,
  `total` int(11) NOT NULL,
  `status` enum('diproses','dicuci','disetrika','selesai','diambil') NOT NULL DEFAULT 'diproses',
  `user_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL,
  `estimasi_selesai` datetime DEFAULT NULL,
  `diskon` int(11) NOT NULL DEFAULT 0,
  `metode_pembayaran` enum('tunai','transfer','qris') NOT NULL DEFAULT 'tunai',
  `status_pembayaran` enum('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  `uang_diterima` int(11) NOT NULL DEFAULT 0,
  `kembalian` int(11) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id`, `no_order`, `pelanggan_id`, `layanan_id`, `jumlah`, `harga_satuan`, `total`, `status`, `user_id`, `created_at`, `catatan`, `estimasi_selesai`, `diskon`, `metode_pembayaran`, `status_pembayaran`, `uang_diterima`, `kembalian`, `updated_at`) VALUES
(1, 'IW-0001', 3, 2, 2.00, 9000, 18000, 'diambil', 2, '2026-11-21 21:21:37', NULL, NULL, 0, 'transfer', 'lunas', 0, 0, '2026-11-24 15:52:48'),
(2, 'IW-0002', 4, 3, 2.00, 12000, 24000, 'diambil', 2, '2026-11-22 18:05:55', NULL, NULL, 0, 'qris', 'lunas', 0, 0, '2026-11-24 15:52:48'),
(3, 'IW-0003', 4, 3, 1.00, 12000, 12000, 'diambil', 2, '2026-11-24 14:11:09', NULL, NULL, 0, 'tunai', 'lunas', 12000, 0, '2026-11-24 15:52:48'),
(5, 'IW-1124-00005', 5, 2, 10.00, 9000, 90000, 'diambil', 2, '2026-11-24 16:13:57', 'Baju kemeja di pisah', '2026-11-26 16:13:57', 0, 'qris', 'lunas', 0, 0, '2026-11-24 16:14:35'),
(6, 'IW-1124-00006', 8, 5, 1.00, 30000, 30000, 'selesai', 2, '2026-11-24 17:37:33', 'Yang bersih', '2026-11-26 17:37:33', 0, 'transfer', 'lunas', 0, 0, '2026-11-24 19:53:59'),
(7, 'IW-1124-00007', 2, 2, 2.00, 9000, 18000, 'disetrika', 2, '2026-11-24 17:38:32', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-11-26 17:38:32', 0, 'qris', 'lunas', 0, 0, '2026-11-24 19:53:57'),
(8, 'IW-1124-00008', 1, 2, 3.00, 9000, 27000, 'dicuci', 2, '2026-11-24 17:38:58', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-11-26 17:38:58', 0, 'tunai', 'belum_lunas', 0, 0, '2026-11-24 17:39:11'),
(9, 'IW-1124-00009', 5, 2, 1.00, 9000, 9000, 'diproses', 2, '2026-11-24 19:53:13', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-11-26 19:53:13', 0, 'tunai', 'lunas', 9000, 0, '2026-11-24 19:53:26'),
(10, 'IW-1125-00010', 9, 3, 1.00, 12000, 12000, 'diproses', 2, '2026-11-25 15:00:59', '', '2026-11-27 15:00:59', 0, 'qris', 'lunas', 0, 0, '2026-11-25 15:00:59'),
(11, 'IW-1203-00011', 5, 2, 1.00, 9000, 9000, 'diproses', 2, '2026-12-03 21:40:53', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-05 21:40:53', 0, 'tunai', 'belum_lunas', 0, 0, '2026-12-03 21:40:53'),
(12, 'IW-1204-00012', 3, 5, 1.00, 30000, 30000, 'diproses', 2, '2026-12-04 22:29:45', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-06 22:29:45', 0, 'qris', 'lunas', 0, 0, '2026-12-04 22:29:45'),
(13, 'IW-1204-00013', 5, 5, 1.00, 30000, 30000, 'diproses', 2, '2026-12-04 22:34:18', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-06 22:34:18', 0, 'qris', 'lunas', 0, 0, '2026-12-04 22:34:18'),
(14, 'IW-1204-00014', 5, 2, 1.00, 9000, 9000, 'diproses', 2, '2026-12-04 22:40:05', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-06 22:40:05', 0, 'tunai', 'belum_lunas', 0, 0, '2026-12-04 22:40:05'),
(15, 'IW-1204-00015', 10, 3, 2.00, 12000, 24000, 'diambil', 2, '2026-12-04 22:52:47', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-06 22:52:47', 0, 'qris', 'lunas', 0, 0, '2026-12-04 22:53:40'),
(16, 'IW-1204-00016', 5, 2, 1.00, 9000, 9000, 'diproses', 2, '2026-12-04 23:10:31', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-06 23:10:31', 0, 'qris', 'lunas', 0, 0, '2026-12-04 23:10:31'),
(17, 'IW-1204-00017', 5, 2, 1.00, 9000, 9000, 'diambil', 2, '2026-12-04 23:18:17', 'Pisahkan pakaian putih. Tanpa pewangi.', '2026-12-06 23:18:17', 0, 'qris', 'lunas', 0, 0, '2026-12-04 23:19:09');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_item`
--

CREATE TABLE `transaksi_item` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `layanan_id` int(11) DEFAULT NULL,
  `nama_layanan` varchar(120) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `jumlah` decimal(8,2) NOT NULL,
  `harga_satuan` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL,
  `durasi_jam` smallint(5) UNSIGNED NOT NULL DEFAULT 48
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi_item`
--

INSERT INTO `transaksi_item` (`id`, `transaksi_id`, `layanan_id`, `nama_layanan`, `satuan`, `jumlah`, `harga_satuan`, `subtotal`, `durasi_jam`) VALUES
(2, 5, 2, 'Cuci + setrika', 'kg', 10.00, 9000, 90000, 48),
(3, 6, 5, 'Dry cleaning', 'item', 1.00, 30000, 30000, 48),
(4, 7, 2, 'Cuci + setrika', 'kg', 2.00, 9000, 18000, 48),
(5, 8, 2, 'Cuci + setrika', 'kg', 3.00, 9000, 27000, 48),
(6, 9, 2, 'Cuci + setrika', 'kg', 1.00, 9000, 9000, 48),
(7, 10, 3, 'Cuci satuan', 'item', 1.00, 12000, 12000, 48),
(8, 11, 2, 'Cuci + setrika', 'kg', 1.00, 9000, 9000, 48),
(9, 12, 5, 'Dry cleaning', 'item', 1.00, 30000, 30000, 48),
(10, 13, 5, 'Dry cleaning', 'item', 1.00, 30000, 30000, 48),
(11, 14, 2, 'Cuci + setrika', 'kg', 1.00, 9000, 9000, 48),
(12, 15, 3, 'Cuci satuan', 'item', 2.00, 12000, 24000, 48),
(13, 16, 2, 'Cuci + setrika', 'kg', 1.00, 9000, 9000, 48),
(14, 17, 2, 'Cuci + setrika', 'kg', 1.00, 9000, 9000, 48);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('owner','admin_kasir') NOT NULL DEFAULT 'admin_kasir',
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `aktif`, `created_at`) VALUES
(1, 'Wiko Bayu', 'owner@iwash.com', '$2y$10$IvRrUP0LL6cYe4nRD6b.C.w5U6KilVBANiJKilmnLD02/xJ2zI9Rm', 'owner', 1, '2026-11-21 21:19:22'),
(2, 'Kasir Dikha', 'kasir@iwash.com', '$2y$10$jBjFFCtqm3rIAr0dmH3tz.3h/gCbBKP7qOjO/XYagjuE3dt0l1r2K', 'admin_kasir', 1, '2026-11-21 21:19:22');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `layanan`
--
ALTER TABLE `layanan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_order` (`no_order`),
  ADD KEY `pelanggan_id` (`pelanggan_id`),
  ADD KEY `layanan_id` (`layanan_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `transaksi_item`
--
ALTER TABLE `transaksi_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ix_transaksi_item_order` (`transaksi_id`),
  ADD KEY `fk_transaksi_item_layanan` (`layanan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `layanan`
--
ALTER TABLE `layanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `transaksi_item`
--
ALTER TABLE `transaksi_item`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `riwayat_status`
--
ALTER TABLE `riwayat_status`
  ADD CONSTRAINT `riwayat_status_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  ADD CONSTRAINT `riwayat_status_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transaksi_item`
--
ALTER TABLE `transaksi_item`
  ADD CONSTRAINT `fk_transaksi_item_layanan` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_transaksi_item_order` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
