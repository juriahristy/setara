-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 17, 2026 at 10:17 AM
-- Server version: 10.1.38-MariaDB
-- PHP Version: 5.6.40

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `setara`
--

-- --------------------------------------------------------

--
-- Table structure for table `antrean`
--

CREATE TABLE `antrean` (
  `id_antrean` int(11) NOT NULL,
  `id_booking` int(11) NOT NULL,
  `id_faskes` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `nomor_antrean` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('menunggu','dipanggil','selesai','tidak_hadir') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `waktu_panggil` datetime DEFAULT NULL,
  `mode_notifikasi` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'getar,kedip,teks'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id_log` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `aksi` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `objek` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `alamat_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id_log`, `id_user`, `aksi`, `objek`, `waktu`, `alamat_ip`) VALUES
(1, NULL, 'daftar_mulai', 'pasien:0823****3122', '2026-12-17 16:05:40', '::1'),
(2, 7, 'daftar_berhasil', 'pasien', '2026-12-17 16:05:59', '::1'),
(3, 7, 'login', 'pasien', '2026-12-17 16:05:59', '::1'),
(4, 7, 'ubah_aksesibilitas', 'besar,kontras=0', '2026-12-17 16:07:55', '::1'),
(5, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:07:56', '::1'),
(6, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:07:57', '::1'),
(7, 7, 'ubah_aksesibilitas', 'normal,kontras=1', '2026-12-17 16:08:13', '::1'),
(8, 7, 'simpan_kebutuhan', 'tuli', '2026-12-17 16:08:33', '::1'),
(9, 7, 'simpan_data_diri', 'pasien:3', '2026-12-17 16:08:36', '::1'),
(10, 7, 'simpan_izin_awal', 'faskes=1,kel=1,lok=0', '2026-12-17 16:08:37', '::1'),
(11, 7, 'buat_carepassword', 'lingkup:jadwal,antrean,obat,riwayat,laporan', '2026-12-17 16:08:55', '::1'),
(12, 7, 'buat_carepassword', 'lingkup:jadwal,antrean,obat,riwayat,laporan', '2026-12-17 16:09:00', '::1'),
(13, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:11:00', '::1'),
(14, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:11:01', '::1'),
(15, 7, 'ubah_aksesibilitas', 'normal,kontras=1', '2026-12-17 16:11:01', '::1'),
(16, 7, 'ubah_aksesibilitas', 'normal,kontras=1', '2026-12-17 16:11:03', '::1'),
(17, 7, 'ubah_aksesibilitas', 'normal,kontras=1', '2026-12-17 16:11:03', '::1'),
(18, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:11:04', '::1'),
(19, 7, 'ubah_aksesibilitas', 'normal,kontras=1', '2026-12-17 16:11:05', '::1'),
(20, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:11:05', '::1'),
(21, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:11:06', '::1'),
(22, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:11:07', '::1'),
(23, 7, 'ubah_aksesibilitas', 'besar,kontras=0', '2026-12-17 16:12:43', '::1'),
(24, 7, 'ubah_aksesibilitas', 'normal,kontras=0', '2026-12-17 16:13:10', '::1'),
(25, 7, 'ubah_aksesibilitas', 'besar,kontras=0', '2026-12-17 16:13:11', '::1'),
(26, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:13:11', '::1'),
(27, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=1', '2026-12-17 16:13:12', '::1'),
(28, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:13:14', '::1'),
(29, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:13:15', '::1'),
(30, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:13:16', '::1'),
(31, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:13:16', '::1'),
(32, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=1', '2026-12-17 16:13:19', '::1'),
(33, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=1', '2026-12-17 16:13:28', '::1'),
(34, 7, 'ubah_aksesibilitas', 'sangat-besar,kontras=0', '2026-12-17 16:13:29', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `id_booking` int(11) NOT NULL,
  `kode_booking` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_staf` int(11) NOT NULL,
  `id_faskes` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jenis_layanan` enum('kunjungan','chat') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('menunggu_bayar','dikonfirmasi','selesai','batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dikonfirmasi',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `care_password`
--

CREATE TABLE `care_password` (
  `id_care` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `kode_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_tampil` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lingkup` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'jadwal,antrean',
  `berlaku_sampai` datetime NOT NULL,
  `status` enum('aktif','dicabut','dipakai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `care_password`
--

INSERT INTO `care_password` (`id_care`, `id_pasien`, `kode_hash`, `kode_tampil`, `lingkup`, `berlaku_sampai`, `status`, `dibuat_pada`) VALUES
(1, 3, '$2y$10$BY.T75Xpovne.q7OpSEtnuZol2hPhyhHJVkCB0D4LD1vWmpgLCX.m', 'NGF8Z6', 'jadwal,antrean,obat,riwayat,laporan', '2026-12-17 16:23:55', 'dicabut', '2026-12-17 16:08:55'),
(2, 3, '$2y$10$CksYvfOnlS9F7zoovQoVOeLYwyXa0OQdGp.A/r0RaMRMiA2DX0Pvq', 'TPX2DE', 'jadwal,antrean,obat,riwayat,laporan', '2026-12-17 16:24:00', 'aktif', '2026-12-17 16:09:00');

-- --------------------------------------------------------

--
-- Table structure for table `faskes`
--

CREATE TABLE `faskes` (
  `id_faskes` int(11) NOT NULL,
  `nama_faskes` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_faskes` enum('klinik','rumah_sakit','puskesmas','apotek','praktik_mandiri') COLLATE utf8mb4_unicode_ci NOT NULL,
  `kota` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `akses_kursi_roda` tinyint(1) NOT NULL DEFAULT '0',
  `toilet_aksesibel` tinyint(1) NOT NULL DEFAULT '0',
  `parkir_aksesibel` tinyint(1) NOT NULL DEFAULT '0',
  `komunikasi_tertulis` tinyint(1) NOT NULL DEFAULT '0',
  `status_verifikasi` enum('menunggu','terverifikasi','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faskes`
--

INSERT INTO `faskes` (`id_faskes`, `nama_faskes`, `jenis_faskes`, `kota`, `alamat`, `akses_kursi_roda`, `toilet_aksesibel`, `parkir_aksesibel`, `komunikasi_tertulis`, `status_verifikasi`) VALUES
(1, 'Klinik Sehat Sentosa', 'klinik', 'Tangerang Selatan', 'Jl. Pahlawan No. 10, Pamulang', 1, 1, 1, 1, 'terverifikasi'),
(2, 'Puskesmas Pamulang', 'puskesmas', 'Tangerang Selatan', 'Jl. Siliwangi No. 25, Pamulang', 1, 0, 1, 0, 'terverifikasi'),
(3, 'RSUD Ciputat Sehat', 'rumah_sakit', 'Tangerang Selatan', 'Jl. Dewi Sartika No. 1, Ciputat', 1, 1, 1, 1, 'terverifikasi');

-- --------------------------------------------------------

--
-- Table structure for table `izin_akses`
--

CREATE TABLE `izin_akses` (
  `id_izin` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_faskes` int(11) DEFAULT NULL,
  `hubungan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lingkup` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'jadwal,antrean',
  `status` enum('menunggu','disetujui','ditolak','dicabut') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `disetujui_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `izin_akses`
--

INSERT INTO `izin_akses` (`id_izin`, `id_pasien`, `id_user`, `id_faskes`, `hubungan`, `lingkup`, `status`, `disetujui_pada`) VALUES
(1, 2, 3, NULL, 'Anak', 'jadwal,antrean,obat,riwayat,laporan', 'disetujui', '2026-12-17 15:47:06');

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_obat`
--

CREATE TABLE `jadwal_obat` (
  `id_jadwal_obat` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_item` int(11) DEFAULT NULL,
  `nama_obat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu` datetime NOT NULL,
  `status` enum('belum','sudah','terlewat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum',
  `diingatkan_keluarga` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jadwal_obat`
--

INSERT INTO `jadwal_obat` (`id_jadwal_obat`, `id_pasien`, `id_item`, `nama_obat`, `waktu`, `status`, `diingatkan_keluarga`) VALUES
(1, 2, 1, 'Amlodipine 5 mg', '2026-12-17 07:00:00', 'sudah', 1),
(2, 2, 2, 'Vitamin B Kompleks', '2026-12-17 12:00:00', 'terlewat', 1),
(3, 2, 1, 'Amlodipine 5 mg', '2026-12-17 19:00:00', 'belum', 1);

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_praktik`
--

CREATE TABLE `jadwal_praktik` (
  `id_jadwal` int(11) NOT NULL,
  `id_staf` int(11) NOT NULL,
  `hari` tinyint(4) NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `jenis_layanan` enum('kunjungan','chat') COLLATE utf8mb4_unicode_ci NOT NULL,
  `durasi_slot` int(11) NOT NULL DEFAULT '20',
  `tarif` int(11) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jadwal_praktik`
--

INSERT INTO `jadwal_praktik` (`id_jadwal`, `id_staf`, `hari`, `jam_mulai`, `jam_selesai`, `jenis_layanan`, `durasi_slot`, `tarif`) VALUES
(1, 1, 1, '09:00:00', '12:00:00', 'kunjungan', 20, 0),
(2, 1, 2, '09:00:00', '12:00:00', 'kunjungan', 20, 0),
(3, 1, 3, '09:00:00', '12:00:00', 'kunjungan', 20, 0),
(4, 1, 4, '09:00:00', '12:00:00', 'kunjungan', 20, 0),
(5, 1, 5, '09:00:00', '12:00:00', 'kunjungan', 20, 0),
(6, 1, 1, '19:00:00', '21:00:00', 'chat', 20, 25000),
(7, 1, 2, '19:00:00', '21:00:00', 'chat', 20, 25000),
(8, 1, 3, '19:00:00', '21:00:00', 'chat', 20, 25000),
(9, 1, 4, '19:00:00', '21:00:00', 'chat', 20, 25000),
(10, 1, 5, '19:00:00', '21:00:00', 'chat', 20, 25000),
(11, 1, 6, '19:00:00', '21:00:00', 'chat', 20, 25000),
(12, 1, 7, '19:00:00', '21:00:00', 'chat', 20, 25000);

-- --------------------------------------------------------

--
-- Table structure for table `konsultasi`
--

CREATE TABLE `konsultasi` (
  `id_konsultasi` int(11) NOT NULL,
  `id_booking` int(11) NOT NULL,
  `kode_konsultasi` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('terjadwal','menunggu','berlangsung','selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'terjadwal',
  `dimulai_pada` datetime DEFAULT NULL,
  `selesai_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `langganan`
--

CREATE TABLE `langganan` (
  `id_langganan` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_faskes` int(11) DEFAULT NULL,
  `paket` enum('plus_bulanan','faskes_tahunan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `harga` int(11) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_berakhir` date NOT NULL,
  `status` enum('aktif','berakhir','batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `langganan`
--

INSERT INTO `langganan` (`id_langganan`, `id_user`, `id_faskes`, `paket`, `harga`, `tanggal_mulai`, `tanggal_berakhir`, `status`) VALUES
(1, 3, NULL, 'plus_bulanan', 29000, '2026-12-17', '2027-01-17', 'aktif'),
(2, NULL, 1, 'faskes_tahunan', 299000, '2026-12-17', '2027-12-17', 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `otp_codes`
--

CREATE TABLE `otp_codes` (
  `id_otp` int(11) NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode` char(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tujuan` enum('daftar','lupa_pin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `berlaku_sampai` datetime NOT NULL,
  `dipakai` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `otp_codes`
--

INSERT INTO `otp_codes` (`id_otp`, `no_hp`, `kode`, `tujuan`, `berlaku_sampai`, `dipakai`) VALUES
(1, '082312403122', '662967', 'daftar', '2026-12-17 16:10:40', 1);

-- --------------------------------------------------------

--
-- Table structure for table `pasien`
--

CREATE TABLE `pasien` (
  `id_pasien` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `nik` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_bpjs` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `kontak_darurat` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pasien`
--

INSERT INTO `pasien` (`id_pasien`, `id_user`, `nik`, `no_bpjs`, `tanggal_lahir`, `kontak_darurat`) VALUES
(1, 1, '3674010101900001', '0001234567890', '1990-01-01', '081200000003'),
(2, 2, '3674010101530002', '0001234567891', '1953-05-12', '081200000003'),
(3, 7, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `jenis` enum('konsultasi','plus_bulanan','faskes_tahunan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_booking` int(11) DEFAULT NULL,
  `id_langganan` int(11) DEFAULT NULL,
  `jumlah` int(11) NOT NULL,
  `metode` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'simulasi',
  `status` enum('menunggu','berhasil','gagal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `waktu_bayar` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pesan_chat`
--

CREATE TABLE `pesan_chat` (
  `id_pesan` int(11) NOT NULL,
  `id_konsultasi` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `isi_pesan` varchar(2000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_kirim` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `profil_kebutuhan`
--

CREATE TABLE `profil_kebutuhan` (
  `id_profil` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `jenis_kebutuhan` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `cara_komunikasi` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ukuran_teks` enum('normal','besar','sangat-besar') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `mode_kontras` tinyint(1) NOT NULL DEFAULT '0',
  `bantuan_suara` tinyint(1) NOT NULL DEFAULT '0',
  `izin_bagi_faskes` tinyint(1) NOT NULL DEFAULT '1',
  `izin_ingatkan_keluarga` tinyint(1) NOT NULL DEFAULT '1',
  `izin_lokasi` tinyint(1) NOT NULL DEFAULT '0',
  `catatan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `profil_kebutuhan`
--

INSERT INTO `profil_kebutuhan` (`id_profil`, `id_pasien`, `jenis_kebutuhan`, `cara_komunikasi`, `ukuran_teks`, `mode_kontras`, `bantuan_suara`, `izin_bagi_faskes`, `izin_ingatkan_keluarga`, `izin_lokasi`, `catatan`) VALUES
(1, 1, 'kursi_roda,wicara', 'Tulis di chat, bicara pelan', 'besar', 0, 0, 1, 1, 0, NULL),
(2, 2, 'netra,lansia', 'Bicara jelas, bantuan suara', 'sangat-besar', 1, 1, 1, 1, 0, NULL),
(3, 3, 'tuli', '', 'sangat-besar', 0, 0, 1, 1, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `resep`
--

CREATE TABLE `resep` (
  `id_resep` int(11) NOT NULL,
  `id_riwayat` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_staf` int(11) NOT NULL,
  `status` enum('baru','disiapkan','siap_diambil','diambil') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'baru',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resep`
--

INSERT INTO `resep` (`id_resep`, `id_riwayat`, `id_pasien`, `id_staf`, `status`, `dibuat_pada`) VALUES
(1, 1, 2, 2, 'diambil', '2026-12-17 15:47:06');

-- --------------------------------------------------------

--
-- Table structure for table `resep_item`
--

CREATE TABLE `resep_item` (
  `id_item` int(11) NOT NULL,
  `id_resep` int(11) NOT NULL,
  `nama_obat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dosis` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aturan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resep_item`
--

INSERT INTO `resep_item` (`id_item`, `id_resep`, `nama_obat`, `dosis`, `aturan`, `jumlah`) VALUES
(1, 1, 'Amlodipine', '5 mg', '1x sehari pagi', 30),
(2, 1, 'Vitamin B Kompleks', '1 tablet', '1x sehari sesudah makan', 30);

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_berobat`
--

CREATE TABLE `riwayat_berobat` (
  `id_riwayat` int(11) NOT NULL,
  `id_pasien` int(11) NOT NULL,
  `id_staf` int(11) NOT NULL,
  `id_faskes` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keluhan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diagnosis_ringkas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ringkasan` text COLLATE utf8mb4_unicode_ci,
  `jenis` enum('online','offline') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'offline'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_berobat`
--

INSERT INTO `riwayat_berobat` (`id_riwayat`, `id_pasien`, `id_staf`, `id_faskes`, `tanggal`, `keluhan`, `diagnosis_ringkas`, `ringkasan`, `jenis`) VALUES
(1, 2, 1, 1, '2026-12-10', 'Tekanan darah tinggi', 'Hipertensi ringan', 'Kontrol rutin, tekanan 140/90, lanjutkan obat.', 'offline');

-- --------------------------------------------------------

--
-- Table structure for table `staf_faskes`
--

CREATE TABLE `staf_faskes` (
  `id_staf` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_faskes` int(11) NOT NULL,
  `fungsi` enum('dokter','apoteker','admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `spesialisasi` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_dokter` char(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_str_sip` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_verifikasi` enum('menunggu','terverifikasi','ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staf_faskes`
--

INSERT INTO `staf_faskes` (`id_staf`, `id_user`, `id_faskes`, `fungsi`, `spesialisasi`, `kode_dokter`, `no_str_sip`, `status_verifikasi`) VALUES
(1, 4, 1, 'dokter', 'Penyakit Dalam', 'D0001', 'STR-1234567', 'terverifikasi'),
(2, 5, 1, 'apoteker', NULL, NULL, 'SIPA-7654321', 'terverifikasi'),
(3, 6, 1, 'admin', NULL, NULL, NULL, 'terverifikasi');

-- --------------------------------------------------------

--
-- Table structure for table `stok_obat`
--

CREATE TABLE `stok_obat` (
  `id_stok` int(11) NOT NULL,
  `id_faskes` int(11) NOT NULL,
  `nama_obat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT '0',
  `batas_minimum` int(11) NOT NULL DEFAULT '10',
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tablet'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stok_obat`
--

INSERT INTO `stok_obat` (`id_stok`, `id_faskes`, `nama_obat`, `jumlah`, `batas_minimum`, `satuan`) VALUES
(1, 1, 'Amlodipine 5 mg', 120, 30, 'tablet'),
(2, 1, 'Paracetamol 500 mg', 18, 30, 'tablet'),
(3, 1, 'Vitamin B Kompleks', 200, 50, 'tablet'),
(4, 1, 'Amoxicillin 500 mg', 60, 20, 'kapsul');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pin_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('pasien','keluarga','faskes') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_akun` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `no_hp`, `email`, `pin_hash`, `role`, `status_akun`, `dibuat_pada`) VALUES
(1, 'Siti Rahma', '081200000001', NULL, '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm', 'pasien', 'aktif', '2026-12-17 15:47:06'),
(2, 'Pak Hasan', '081200000002', NULL, '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm', 'pasien', 'aktif', '2026-12-17 15:47:06'),
(3, 'Dewi Lestari', '081200000003', NULL, '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm', 'keluarga', 'aktif', '2026-12-17 15:47:06'),
(4, 'dr. Andi Pratama, Sp.PD', '081200000004', NULL, '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm', 'faskes', 'aktif', '2026-12-17 15:47:06'),
(5, 'Maya Sari, S.Farm', '081200000005', NULL, '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm', 'faskes', 'aktif', '2026-12-17 15:47:06'),
(6, 'Admin Klinik Sehat', '081200000006', NULL, '$2y$10$R2Ow7oAlay1jC1yO4.OF3u/TWBq.yFE272MxIomSUOmqn3mp2LCnm', 'faskes', 'aktif', '2026-12-17 15:47:06'),
(7, 'Zaenuddin', '082312403122', NULL, '$2y$10$U84ym9MdMpTl9LbG362i3u.dIaI4K7jYdYfdg.goqIFDpq/KrXhte', 'pasien', 'aktif', '2026-12-17 16:05:59');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `antrean`
--
ALTER TABLE `antrean`
  ADD PRIMARY KEY (`id_antrean`),
  ADD UNIQUE KEY `id_booking` (`id_booking`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id_log`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`id_booking`),
  ADD UNIQUE KEY `kode_booking` (`kode_booking`),
  ADD UNIQUE KEY `uq_slot` (`id_staf`,`tanggal`,`jam_mulai`,`jenis_layanan`),
  ADD KEY `id_pasien` (`id_pasien`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `care_password`
--
ALTER TABLE `care_password`
  ADD PRIMARY KEY (`id_care`),
  ADD KEY `id_pasien` (`id_pasien`);

--
-- Indexes for table `faskes`
--
ALTER TABLE `faskes`
  ADD PRIMARY KEY (`id_faskes`);

--
-- Indexes for table `izin_akses`
--
ALTER TABLE `izin_akses`
  ADD PRIMARY KEY (`id_izin`),
  ADD KEY `id_pasien` (`id_pasien`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `jadwal_obat`
--
ALTER TABLE `jadwal_obat`
  ADD PRIMARY KEY (`id_jadwal_obat`),
  ADD KEY `id_pasien` (`id_pasien`);

--
-- Indexes for table `jadwal_praktik`
--
ALTER TABLE `jadwal_praktik`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `id_staf` (`id_staf`);

--
-- Indexes for table `konsultasi`
--
ALTER TABLE `konsultasi`
  ADD PRIMARY KEY (`id_konsultasi`),
  ADD UNIQUE KEY `id_booking` (`id_booking`),
  ADD UNIQUE KEY `kode_konsultasi` (`kode_konsultasi`);

--
-- Indexes for table `langganan`
--
ALTER TABLE `langganan`
  ADD PRIMARY KEY (`id_langganan`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `otp_codes`
--
ALTER TABLE `otp_codes`
  ADD PRIMARY KEY (`id_otp`);

--
-- Indexes for table `pasien`
--
ALTER TABLE `pasien`
  ADD PRIMARY KEY (`id_pasien`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `pesan_chat`
--
ALTER TABLE `pesan_chat`
  ADD PRIMARY KEY (`id_pesan`),
  ADD KEY `id_konsultasi` (`id_konsultasi`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `profil_kebutuhan`
--
ALTER TABLE `profil_kebutuhan`
  ADD PRIMARY KEY (`id_profil`),
  ADD UNIQUE KEY `id_pasien` (`id_pasien`);

--
-- Indexes for table `resep`
--
ALTER TABLE `resep`
  ADD PRIMARY KEY (`id_resep`),
  ADD KEY `id_riwayat` (`id_riwayat`),
  ADD KEY `id_pasien` (`id_pasien`),
  ADD KEY `id_staf` (`id_staf`);

--
-- Indexes for table `resep_item`
--
ALTER TABLE `resep_item`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `id_resep` (`id_resep`);

--
-- Indexes for table `riwayat_berobat`
--
ALTER TABLE `riwayat_berobat`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_pasien` (`id_pasien`),
  ADD KEY `id_staf` (`id_staf`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `staf_faskes`
--
ALTER TABLE `staf_faskes`
  ADD PRIMARY KEY (`id_staf`),
  ADD UNIQUE KEY `id_user` (`id_user`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `stok_obat`
--
ALTER TABLE `stok_obat`
  ADD PRIMARY KEY (`id_stok`),
  ADD KEY `id_faskes` (`id_faskes`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `no_hp` (`no_hp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `antrean`
--
ALTER TABLE `antrean`
  MODIFY `id_antrean` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `id_booking` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `care_password`
--
ALTER TABLE `care_password`
  MODIFY `id_care` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `faskes`
--
ALTER TABLE `faskes`
  MODIFY `id_faskes` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `izin_akses`
--
ALTER TABLE `izin_akses`
  MODIFY `id_izin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `jadwal_obat`
--
ALTER TABLE `jadwal_obat`
  MODIFY `id_jadwal_obat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `jadwal_praktik`
--
ALTER TABLE `jadwal_praktik`
  MODIFY `id_jadwal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `konsultasi`
--
ALTER TABLE `konsultasi`
  MODIFY `id_konsultasi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `langganan`
--
ALTER TABLE `langganan`
  MODIFY `id_langganan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `otp_codes`
--
ALTER TABLE `otp_codes`
  MODIFY `id_otp` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pasien`
--
ALTER TABLE `pasien`
  MODIFY `id_pasien` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pesan_chat`
--
ALTER TABLE `pesan_chat`
  MODIFY `id_pesan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `profil_kebutuhan`
--
ALTER TABLE `profil_kebutuhan`
  MODIFY `id_profil` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `resep`
--
ALTER TABLE `resep`
  MODIFY `id_resep` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `resep_item`
--
ALTER TABLE `resep_item`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `riwayat_berobat`
--
ALTER TABLE `riwayat_berobat`
  MODIFY `id_riwayat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `staf_faskes`
--
ALTER TABLE `staf_faskes`
  MODIFY `id_staf` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `stok_obat`
--
ALTER TABLE `stok_obat`
  MODIFY `id_stok` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `antrean`
--
ALTER TABLE `antrean`
  ADD CONSTRAINT `antrean_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`) ON DELETE CASCADE,
  ADD CONSTRAINT `antrean_ibfk_2` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`);

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`),
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`id_staf`) REFERENCES `staf_faskes` (`id_staf`),
  ADD CONSTRAINT `booking_ibfk_3` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`);

--
-- Constraints for table `care_password`
--
ALTER TABLE `care_password`
  ADD CONSTRAINT `care_password_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE;

--
-- Constraints for table `izin_akses`
--
ALTER TABLE `izin_akses`
  ADD CONSTRAINT `izin_akses_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE,
  ADD CONSTRAINT `izin_akses_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `izin_akses_ibfk_3` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`) ON DELETE CASCADE;

--
-- Constraints for table `jadwal_obat`
--
ALTER TABLE `jadwal_obat`
  ADD CONSTRAINT `jadwal_obat_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE;

--
-- Constraints for table `jadwal_praktik`
--
ALTER TABLE `jadwal_praktik`
  ADD CONSTRAINT `jadwal_praktik_ibfk_1` FOREIGN KEY (`id_staf`) REFERENCES `staf_faskes` (`id_staf`) ON DELETE CASCADE;

--
-- Constraints for table `konsultasi`
--
ALTER TABLE `konsultasi`
  ADD CONSTRAINT `konsultasi_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`) ON DELETE CASCADE;

--
-- Constraints for table `langganan`
--
ALTER TABLE `langganan`
  ADD CONSTRAINT `langganan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `langganan_ibfk_2` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`);

--
-- Constraints for table `pasien`
--
ALTER TABLE `pasien`
  ADD CONSTRAINT `pasien_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `pesan_chat`
--
ALTER TABLE `pesan_chat`
  ADD CONSTRAINT `pesan_chat_ibfk_1` FOREIGN KEY (`id_konsultasi`) REFERENCES `konsultasi` (`id_konsultasi`) ON DELETE CASCADE,
  ADD CONSTRAINT `pesan_chat_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `profil_kebutuhan`
--
ALTER TABLE `profil_kebutuhan`
  ADD CONSTRAINT `profil_kebutuhan_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE;

--
-- Constraints for table `resep`
--
ALTER TABLE `resep`
  ADD CONSTRAINT `resep_ibfk_1` FOREIGN KEY (`id_riwayat`) REFERENCES `riwayat_berobat` (`id_riwayat`) ON DELETE CASCADE,
  ADD CONSTRAINT `resep_ibfk_2` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE,
  ADD CONSTRAINT `resep_ibfk_3` FOREIGN KEY (`id_staf`) REFERENCES `staf_faskes` (`id_staf`);

--
-- Constraints for table `resep_item`
--
ALTER TABLE `resep_item`
  ADD CONSTRAINT `resep_item_ibfk_1` FOREIGN KEY (`id_resep`) REFERENCES `resep` (`id_resep`) ON DELETE CASCADE;

--
-- Constraints for table `riwayat_berobat`
--
ALTER TABLE `riwayat_berobat`
  ADD CONSTRAINT `riwayat_berobat_ibfk_1` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE,
  ADD CONSTRAINT `riwayat_berobat_ibfk_2` FOREIGN KEY (`id_staf`) REFERENCES `staf_faskes` (`id_staf`),
  ADD CONSTRAINT `riwayat_berobat_ibfk_3` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`);

--
-- Constraints for table `staf_faskes`
--
ALTER TABLE `staf_faskes`
  ADD CONSTRAINT `staf_faskes_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `staf_faskes_ibfk_2` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`) ON DELETE CASCADE;

--
-- Constraints for table `stok_obat`
--
ALTER TABLE `stok_obat`
  ADD CONSTRAINT `stok_obat_ibfk_1` FOREIGN KEY (`id_faskes`) REFERENCES `faskes` (`id_faskes`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
