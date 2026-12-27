-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 21, 2026 at 10:58 AM
-- Server version: 8.0.30
-- PHP Version: 8.2.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `finalproject`
--

-- --------------------------------------------------------

--
-- Table structure for table `banner`
--

CREATE TABLE `banner` (
  `id_banner` int NOT NULL,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text,
  `gambar` varchar(255) NOT NULL,
  `link_tujuan` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `urutan` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banner`
--

INSERT INTO `banner` (`id_banner`, `judul`, `deskripsi`, `gambar`, `link_tujuan`, `status`, `urutan`, `created_at`, `updated_at`) VALUES
(3, 'BUANA SUPPLY', '', 'banner_438ee7e8619a8a869274b6a3.jpg', '', 'aktif', 1, '2026-12-05 15:47:14', '2026-12-05 15:47:14'),
(4, 'BELI ATK ONLINE', '', 'banner_dea0efcb7817768914650eb7.jpg', '', 'aktif', 0, '2026-12-05 15:48:38', '2026-12-05 15:48:38');

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `id_kategori` int DEFAULT NULL,
  `barang` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `gambar` varchar(255) NOT NULL,
  `jumlah` int UNSIGNED NOT NULL DEFAULT '0',
  `harga` decimal(12,2) NOT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `banner_barang` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori`, `barang`, `deskripsi`, `gambar`, `jumlah`, `harga`, `status`, `created_at`, `updated_at`, `banner_barang`) VALUES
(11, 1, 'Pulpen', 'Pulpen', 'produk_6b0ae76a4912d0.11008187.png', 5, '2000.00', 'aktif', '2026-11-28 14:38:34', '2026-12-09 04:49:25', 0),
(12, 1, 'pensil', 'pensil', 'produk_6b0ae7ce745969.55704260.png', 94, '2000.00', 'aktif', '2026-11-28 14:40:14', '2026-12-09 16:16:38', 0),
(13, 2, 'buku', 'buku', 'produk_6b0ae88db39292.13081773.png', 88, '5000.00', 'aktif', '2026-11-28 14:43:25', '2026-12-10 07:00:58', 0),
(14, 1, 'Pensil Warna', 'bagus', 'produk_6b0d8f1449dc79.24406460.png', 9, '50000.00', 'aktif', '2026-11-30 14:58:28', '2026-12-16 11:10:09', 1),
(17, 2, 'Buku Tulis', 'Buku Tulis Kampus', 'produk_6b1bbd4e8725a8.30769301.webp', 100, '15000.00', 'aktif', '2026-12-11 09:07:26', '2026-12-11 09:07:42', 1);

-- --------------------------------------------------------

--
-- Table structure for table `detail_keranjang`
--

CREATE TABLE `detail_keranjang` (
  `id_detail_keranjang` int NOT NULL,
  `id_keranjang` int NOT NULL,
  `id_barang` int NOT NULL,
  `jumlah` int UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail_pesanan` int NOT NULL,
  `id_pesanan` int NOT NULL,
  `id_barang` int DEFAULT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `jumlah` int UNSIGNED NOT NULL DEFAULT '1',
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail_pesanan`, `id_pesanan`, `id_barang`, `nama_barang`, `harga`, `jumlah`, `subtotal`, `created_at`) VALUES
(36, 32, 14, 'Pensil Warna', '50000.00', 1, '50000.00', '2026-12-09 15:36:20'),
(37, 32, 13, 'buku', '5000.00', 1, '5000.00', '2026-12-09 15:36:20'),
(38, 32, 12, 'pensil', '2000.00', 2, '4000.00', '2026-12-09 15:36:20'),
(39, 33, 14, 'Pensil Warna', '50000.00', 1, '50000.00', '2026-12-09 16:16:38'),
(40, 33, 13, 'buku', '5000.00', 1, '5000.00', '2026-12-09 16:16:38'),
(41, 33, 12, 'pensil', '2000.00', 3, '6000.00', '2026-12-09 16:16:38'),
(42, 34, 13, 'buku', '5000.00', 1, '5000.00', '2026-12-10 07:00:58'),
(43, 35, 14, 'Pensil Warna', '50000.00', 1, '50000.00', '2026-12-16 11:10:09');

-- --------------------------------------------------------

--
-- Table structure for table `favorit`
--

CREATE TABLE `favorit` (
  `id_favorit` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `id_barang` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `favorit`
--

INSERT INTO `favorit` (`id_favorit`, `id_pengguna`, `id_barang`, `created_at`) VALUES
(1, 4, 14, '2026-12-04 00:26:34'),
(6, 4, 17, '2026-12-15 05:09:42'),
(7, 4, 13, '2026-12-15 07:11:31');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Alat Tulis', NULL, 'aktif', '2026-11-26 11:56:37', '2026-11-26 11:56:37'),
(2, 'Buku', NULL, 'aktif', '2026-11-26 11:56:37', '2026-12-11 07:29:46'),
(3, 'Surat-Menyurat', NULL, 'aktif', '2026-11-26 11:56:37', '2026-11-26 11:56:37'),
(4, 'Perlengkapan Kantor', NULL, 'aktif', '2026-11-26 11:56:37', '2026-11-26 11:56:37'),
(5, 'Peralatan Menggambar', 'Untuk menggambar', 'aktif', '2026-12-02 03:40:30', '2026-12-02 03:40:30');

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

CREATE TABLE `keranjang` (
  `id_keranjang` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id_reset` int NOT NULL,
  `id_user` int NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `used_at` datetime DEFAULT NULL,
  `last_sent_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `id_pesanan` int NOT NULL,
  `metode_pembayaran` enum('qris','bank_transfer') NOT NULL DEFAULT 'qris',
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `nama_pengirim` varchar(100) DEFAULT NULL,
  `bank_pengirim` varchar(100) DEFAULT NULL,
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `status_pembayaran` enum('pending','berhasil','kedaluwarsa','gagal','dibatalkan') NOT NULL DEFAULT 'pending',
  `status_transaksi_midtrans` varchar(32) DEFAULT NULL,
  `id_verifikator` int DEFAULT NULL,
  `tanggal_pembayaran` datetime DEFAULT NULL,
  `tanggal_verifikasi` datetime DEFAULT NULL,
  `catatan_admin` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `order_id_midtrans` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `snap_token` varchar(255) DEFAULT NULL,
  `redirect_url` text,
  `payment_type` varchar(50) DEFAULT NULL,
  `va_number` varchar(50) DEFAULT NULL,
  `bank` varchar(30) DEFAULT NULL,
  `qris_url` text,
  `expired_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `metode_pembayaran`, `jumlah_bayar`, `nama_pengirim`, `bank_pengirim`, `bukti_pembayaran`, `status_pembayaran`, `status_transaksi_midtrans`, `id_verifikator`, `tanggal_pembayaran`, `tanggal_verifikasi`, `catatan_admin`, `created_at`, `updated_at`, `order_id_midtrans`, `transaction_id`, `snap_token`, `redirect_url`, `payment_type`, `va_number`, `bank`, `qris_url`, `expired_at`, `paid_at`) VALUES
(31, 32, 'qris', '59000.00', NULL, NULL, NULL, 'berhasil', 'settlement', NULL, '2026-12-12 13:56:28', NULL, NULL, '2026-12-09 15:36:21', '2026-12-12 06:56:28', 'ATK-20261209153620-296', 'da0e564e-e445-4c8e-8c5e-56e047709c11', '1fa84731-3e80-4e6a-bfeb-905e5b16e98e', 'https://app.sandbox.midtrans.com/snap/v4/redirection/1fa84731-3e80-4e6a-bfeb-905e5b16e98e', 'qris', NULL, NULL, NULL, '2026-12-10 10:36:20', '2026-12-12 13:56:28'),
(32, 33, 'qris', '61000.00', NULL, NULL, NULL, 'berhasil', 'settlement', NULL, '2026-12-09 23:16:57', NULL, NULL, '2026-12-09 16:16:39', '2026-12-09 16:16:57', 'ATK-20261209161638-990', '538a858b-7b96-4fc7-9466-238a93832a97', 'a9a60392-4c2c-4b3c-b9ef-4a042e1b5a89', 'https://app.sandbox.midtrans.com/snap/v4/redirection/a9a60392-4c2c-4b3c-b9ef-4a042e1b5a89', 'qris', NULL, NULL, NULL, '2026-12-10 11:16:38', '2026-12-09 23:16:57'),
(33, 34, 'qris', '5000.00', NULL, NULL, NULL, 'berhasil', 'settlement', NULL, '2026-12-10 14:01:45', NULL, NULL, '2026-12-10 07:00:59', '2026-12-10 07:01:45', 'ATK-20261210070058-836', 'cf009ffd-0afb-4d77-88d5-0473ab2c2d3a', '996565e5-ae27-48c2-b391-e2a319d6f944', 'https://app.sandbox.midtrans.com/snap/v4/redirection/996565e5-ae27-48c2-b391-e2a319d6f944', 'qris', NULL, NULL, NULL, '2026-12-11 02:00:58', '2026-12-10 14:01:45'),
(34, 35, 'bank_transfer', '50000.00', NULL, NULL, NULL, 'berhasil', 'settlement', NULL, '2026-12-16 18:10:51', NULL, NULL, '2026-12-16 11:10:10', '2026-12-16 11:10:51', 'ATK-20261216111009-539', '493598b2-4988-400e-8876-0fc661716831', '16402f45-e616-4f58-aa8a-14f0ea9abe29', 'https://app.sandbox.midtrans.com/snap/v4/redirection/16402f45-e616-4f58-aa8a-14f0ea9abe29', 'bank_transfer', NULL, NULL, NULL, '2026-12-17 06:10:09', '2026-12-16 18:10:51');

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int NOT NULL,
  `id_pengguna` int DEFAULT NULL,
  `kode_pesanan` varchar(30) NOT NULL,
  `tanggal_pesanan` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `total_harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status_pesanan` enum('menunggu_pembayaran','diproses','dikirim','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  `catatan` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `stok_dikembalikan` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_pengguna`, `kode_pesanan`, `tanggal_pesanan`, `total_harga`, `status_pesanan`, `catatan`, `created_at`, `updated_at`, `stok_dikembalikan`) VALUES
(32, 4, 'ATK-20261209153620-296', '2026-12-09 15:36:20', '59000.00', 'diproses', 'Nama penerima: Rasyid Ali Alfarizi\nAlamat: Jalan Krajan Barat RT 002 RW 004 Manggung Jaya', '2026-12-09 15:36:20', '2026-12-12 06:56:28', 0),
(33, 4, 'ATK-20261209161638-990', '2026-12-09 16:16:38', '61000.00', 'selesai', 'Nama penerima: Rasyid Ali Alfarizi\nAlamat: Jalan Krajan Barat RT 002 RW 004 Manggung Jaya', '2026-12-09 16:16:38', '2026-12-15 07:19:13', 0),
(34, 12, 'ATK-20261210070058-836', '2026-12-10 07:00:58', '5000.00', 'selesai', 'Nama penerima: hehe\nAlamat: hwhhehehe', '2026-12-10 07:00:58', '2026-12-10 13:31:39', 0),
(35, 4, 'ATK-20261216111009-539', '2026-12-16 11:10:09', '50000.00', 'diproses', 'Nama penerima: Rasyid Ali Alfarizi\nAlamat: Jalan Krajan Barat RT 002 RW 004 Manggung Jaya', '2026-12-16 11:10:09', '2026-12-16 11:10:51', 0);

-- --------------------------------------------------------

--
-- Table structure for table `registrasi_pending`
--

CREATE TABLE `registrasi_pending` (
  `id_pending` int NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `email` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `otp_expires_at` datetime NOT NULL,
  `otp_last_sent_at` datetime NOT NULL,
  `otp_attempts` tinyint UNSIGNED DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `registrasi_pending`
--

INSERT INTO `registrasi_pending` (`id_pending`, `fullname`, `telephone`, `email`, `username`, `password`, `otp_hash`, `otp_expires_at`, `otp_last_sent_at`, `otp_attempts`, `created_at`) VALUES
(12, 'sule', '086767675667', 'if25.rasyidalfarizi@mhs.ubpkarawang.ac.id', 'sule', '$2y$10$Mgucy3kgrQqQfULH7gqnuOXriHhhzt41ibaxph0IfHeHO/EBmlHku', '$2y$10$1k75XHcqsKoPIfZEqKfrjOdKQHpTYA9FYyKRIPEQAjlyCp1RxGLf.', '2026-12-20 11:14:18', '2026-12-20 11:09:18', 0, '2026-12-20 11:09:18');

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `id_token` int NOT NULL,
  `id_user` int NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `remember_tokens`
--

INSERT INTO `remember_tokens` (`id_token`, `id_user`, `token_hash`, `expires_at`, `created_at`) VALUES
(20, 4, '4aa777ad52a3e15982f59f8b116917910a52470c6a6276e6d2d8ba8232494fa6', '2027-01-09 03:33:23', '2026-12-10 03:33:23'),
(21, 12, '50428e9847e1a49cdebe854adaee42985ada444f8463264d557b0437e5db3b38', '2027-01-09 07:03:11', '2026-12-10 07:03:11');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id_role` int NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id_role`, `role_name`) VALUES
(2, 'Admin'),
(3, 'Akuntan'),
(1, 'Super Admin'),
(4, 'User');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_keuangan`
--

CREATE TABLE `transaksi_keuangan` (
  `id_transaksi` int NOT NULL,
  `id_pesanan` int DEFAULT NULL,
  `jenis_transaksi` enum('pemasukan','pengeluaran') NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `keterangan` text,
  `jumlah` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tanggal_transaksi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transaksi_keuangan`
--

INSERT INTO `transaksi_keuangan` (`id_transaksi`, `id_pesanan`, `jenis_transaksi`, `kategori`, `keterangan`, `jumlah`, `tanggal_transaksi`, `created_at`, `updated_at`) VALUES
(6, 33, 'pemasukan', 'Penjualan', 'Pembayaran pesanan ATK-20261209161638-990', '61000.00', '2026-12-09 23:16:57', '2026-12-09 16:16:57', '2026-12-09 16:16:57'),
(7, 34, 'pemasukan', 'Penjualan', 'Pembayaran pesanan ATK-20261210070058-836', '5000.00', '2026-12-10 14:01:45', '2026-12-10 07:01:45', '2026-12-10 07:01:45'),
(8, 32, 'pemasukan', 'Penjualan', 'Pembayaran pesanan ATK-20261209153620-296', '59000.00', '2026-12-12 13:56:28', '2026-12-12 06:56:28', '2026-12-12 06:56:28'),
(9, 35, 'pemasukan', 'Penjualan', 'Pembayaran pesanan ATK-20261216111009-539', '50000.00', '2026-12-16 18:10:51', '2026-12-16 11:10:51', '2026-12-16 11:10:51');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `id_role` int NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `telephone` varchar(15) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `is_first_login` tinyint(1) DEFAULT '1',
  `status` tinyint(1) DEFAULT '1',
  `created` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `email_verified` tinyint(1) NOT NULL DEFAULT '0',
  `email_otp_hash` varchar(255) DEFAULT NULL,
  `email_otp_expires_at` datetime DEFAULT NULL,
  `email_otp_last_sent_at` datetime DEFAULT NULL,
  `email_otp_attempts` tinyint UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `id_role`, `fullname`, `telephone`, `alamat`, `email`, `username`, `password`, `gambar`, `is_first_login`, `status`, `created`, `email_verified`, `email_otp_hash`, `email_otp_expires_at`, `email_otp_last_sent_at`, `email_otp_attempts`) VALUES
(1, 1, 'dummy super', '0857775677656', '', 'ancanih123@gmail.com', 'super', '$2y$10$yPZu.XKmmerP0ErqqkiXRuRByHtjIdIZDfwlJ5YsT.PWzv9B2EwhK', 'asset/gambar/profile/e32ef59092bdb6c75c86f28e67035975.png', 1, 1, '2026-11-28 14:55:56', 0, NULL, NULL, NULL, 0),
(2, 1, 'nadiyah', NULL, NULL, 'nadiyah123@gmail.com', 'nadiyah', '$2y$10$OO.Gpjsw6zg2fglZ0JNX1.GHV4VZWby2Z1MYRsXEL7tuI5x5Rl.Za', 'user_6b0aed929607d6.33629102.png', 1, 1, '2026-11-28 15:04:50', 0, NULL, NULL, NULL, 0),
(3, 3, 'dummy akuntan', '', '', 'ayas123@gmail.com', 'akuntan', '$2y$10$bOCZJHpYu26cYppOJnOs/OlOAuDqBO25hJ24u1AtZwPJy8FXrRhyO', 'asset/gambar/profile/3fd9334f7e6707f32c2f9bd3b6de29f1.png', 1, 1, '2026-11-28 15:09:25', 0, NULL, NULL, NULL, 0),
(4, 4, 'dummy user', '08677656678', 'Jalan Krajan Barat RT 002 RW 004 Manggung Jaya', 'aji123@gmail.com', 'user', '$2y$10$1QseLmWSxkIHekBcxHyOKesrI6UG8W3qPL.WFhc.O2K3D.bCD/n92', 'asset/gambar/profile/deb153f1337d3ccaad1c1202d6d0ca7a.png', 1, 1, '2026-11-28 16:24:33', 0, NULL, NULL, NULL, 0),
(5, 2, 'dummy admin', '085656565656', '', 'ala@gmail.com', 'admin', '$2y$10$jHJMfWX56aDLX/qXCg/5..37uHgdHbSNJ4wVvwne9p2Xcezl08dHK', 'asset/gambar/profile/00493645a13816e1fd534dba469da79e.png', 1, 1, '2026-11-30 01:40:37', 0, NULL, NULL, NULL, 0),
(10, 4, 'Faruq', '085656455645', 'jalan garut', 'ajirasyid0404@gmail.com', 'faruq', '$2y$10$6zxUSn/9nkS/FnsrndIuxOcZQu3rPMs2U7Y0hNGb2zk1CsQpEhVjy', NULL, 1, 1, '2026-12-08 06:28:00', 1, NULL, NULL, NULL, 0),
(11, 4, 'Rasyid Ali Alfarizi', '085775850769', NULL, 'alialfarizi040408@gmail.com', 'Rasyid', '$2y$10$MYHFwYCwDssoAeQsMy95QeSpU3OqfCw898zMUhPd4qKswiFGnOxse', NULL, 1, 1, '2026-12-08 06:53:32', 1, NULL, NULL, NULL, 0),
(12, 2, 'hehe', '085454545454', 'hwhhehehe', 'satriapardiansyah8@gmail.com', 'heh', '$2y$10$nsdnomRrq2.2Nu4ZIjJB4OzlIVuOuYcP9BOHB0Cr85Xyq7jGrCXgS', NULL, 1, 1, '2026-12-10 06:59:46', 1, NULL, NULL, NULL, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `banner`
--
ALTER TABLE `banner`
  ADD PRIMARY KEY (`id_banner`);

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD KEY `idx_barang_kategori` (`id_kategori`);

--
-- Indexes for table `detail_keranjang`
--
ALTER TABLE `detail_keranjang`
  ADD PRIMARY KEY (`id_detail_keranjang`),
  ADD UNIQUE KEY `unique_produk_keranjang` (`id_keranjang`,`id_barang`),
  ADD KEY `fk_detail_barang` (`id_barang`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail_pesanan`),
  ADD KEY `fk_detail_pesanan_pesanan` (`id_pesanan`),
  ADD KEY `fk_detail_pesanan_barang` (`id_barang`);

--
-- Indexes for table `favorit`
--
ALTER TABLE `favorit`
  ADD PRIMARY KEY (`id_favorit`),
  ADD UNIQUE KEY `unique_favorit` (`id_pengguna`,`id_barang`),
  ADD KEY `fk_favorit_barang` (`id_barang`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD UNIQUE KEY `unique_keranjang_pengguna` (`id_pengguna`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id_reset`),
  ADD UNIQUE KEY `unique_reset_user` (`id_user`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `unique_pembayaran_pesanan` (`id_pesanan`),
  ADD UNIQUE KEY `unique_order_midtrans` (`order_id_midtrans`),
  ADD UNIQUE KEY `unique_transaction_midtrans` (`transaction_id`),
  ADD KEY `fk_pembayaran_verifikator_users` (`id_verifikator`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `fk_pesanan_users` (`id_pengguna`);

--
-- Indexes for table `registrasi_pending`
--
ALTER TABLE `registrasi_pending`
  ADD PRIMARY KEY (`id_pending`),
  ADD UNIQUE KEY `unique_pending_email` (`email`),
  ADD UNIQUE KEY `unique_pending_username` (`username`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`id_token`),
  ADD UNIQUE KEY `unique_token_hash` (`token_hash`),
  ADD KEY `fk_remember_user` (`id_user`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `transaksi_keuangan`
--
ALTER TABLE `transaksi_keuangan`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `unik_pesanan` (`id_pesanan`),
  ADD KEY `idx_jenis` (`jenis_transaksi`),
  ADD KEY `idx_tanggal` (`tanggal_transaksi`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `id_role` (`id_role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `banner`
--
ALTER TABLE `banner`
  MODIFY `id_banner` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `detail_keranjang`
--
ALTER TABLE `detail_keranjang`
  MODIFY `id_detail_keranjang` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail_pesanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `favorit`
--
ALTER TABLE `favorit`
  MODIFY `id_favorit` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id_reset` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `registrasi_pending`
--
ALTER TABLE `registrasi_pending`
  MODIFY `id_pending` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `id_token` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id_role` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transaksi_keuangan`
--
ALTER TABLE `transaksi_keuangan`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_keranjang`
--
ALTER TABLE `detail_keranjang`
  ADD CONSTRAINT `fk_detail_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_keranjang` FOREIGN KEY (`id_keranjang`) REFERENCES `keranjang` (`id_keranjang`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_pesanan_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_detail_pesanan_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `favorit`
--
ALTER TABLE `favorit`
  ADD CONSTRAINT `fk_favorit_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_favorit_users` FOREIGN KEY (`id_pengguna`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `fk_keranjang_users` FOREIGN KEY (`id_pengguna`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_reset_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pembayaran_verifikator_users` FOREIGN KEY (`id_verifikator`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_users` FOREIGN KEY (`id_pengguna`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `fk_remember_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`id_role`) REFERENCES `roles` (`id_role`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
