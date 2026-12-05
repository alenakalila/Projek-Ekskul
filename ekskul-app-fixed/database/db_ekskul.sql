-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 28 Okt 2026
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_ekskul`
--
CREATE DATABASE IF NOT EXISTS `db_ekskul` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_ekskul`;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jurusan`
--

CREATE TABLE IF NOT EXISTS `jurusan` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori_ekskul`
--

CREATE TABLE IF NOT EXISTS `kategori_ekskul` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tahun_ajaran`
--

CREATE TABLE IF NOT EXISTS `tahun_ajaran` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` varchar(9) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `role` enum('siswa','guru') NOT NULL DEFAULT 'siswa',
  `nama` varchar(150) NOT NULL,
  `username` varchar(80) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `aktif` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `nis` varchar(30) DEFAULT NULL,
  `nip_nuptk` varchar(40) DEFAULT NULL,
  `kelas` enum('X','XI','XII') DEFAULT NULL,
  `jurusan_id` int(10) UNSIGNED DEFAULT NULL,
  `no_hp` varchar(25) DEFAULT NULL,
  `foto_profil` varchar(500) DEFAULT NULL,
  `foto_banner` varchar(500) DEFAULT NULL,
  `foto_banner_profil` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `nis` (`nis`),
  UNIQUE KEY `nip_nuptk` (`nip_nuptk`),
  KEY `fk_users_jurusan` (`jurusan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `ekskul`
--

CREATE TABLE IF NOT EXISTS `ekskul` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) NOT NULL,
  `kategori_id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(120) NOT NULL,
  `tipe` varchar(50) NOT NULL,
  `warna` varchar(20) NOT NULL DEFAULT 'tech',
  `deskripsi` text NOT NULL,
  `foto` varchar(500) DEFAULT NULL,
  `populer` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `kuota` smallint(5) UNSIGNED NOT NULL,
  `aktif` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`),
  KEY `fk_ekskul_kategori` (`kategori_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembina_ekskul`
--

CREATE TABLE IF NOT EXISTS `pembina_ekskul` (
  `guru_id` int(10) UNSIGNED NOT NULL,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`guru_id`,`ekskul_id`,`tahun_ajaran_id`),
  KEY `fk_pembina_ekskul` (`ekskul_id`),
  KEY `fk_pembina_tahun` (`tahun_ajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jadwal_ekskul`
--

CREATE TABLE IF NOT EXISTS `jadwal_ekskul` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `tempat` varchar(150) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jadwal` (`ekskul_id`,`tahun_ajaran_id`,`hari`,`jam_mulai`),
  KEY `fk_jadwal_tahun` (`tahun_ajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `prestasi_ekskul`
--

CREATE TABLE IF NOT EXISTS `prestasi_ekskul` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `tahun` smallint(5) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_prestasi_ekskul` (`ekskul_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran`
--

CREATE TABLE IF NOT EXISTS `pendaftaran` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `siswa_id` int(10) UNSIGNED NOT NULL,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `alasan` text NOT NULL,
  `setuju_tata_tertib` tinyint(3) UNSIGNED NOT NULL,
  `status` enum('menunggu','diterima','mengajukan_keluar','keluar','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `diverifikasi_oleh` int(10) UNSIGNED DEFAULT NULL,
  `diverifikasi_pada` datetime DEFAULT NULL,
  `catatan_verifikasi` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_pendaftaran_siswa` (`siswa_id`,`tahun_ajaran_id`),
  UNIQUE KEY `uq_pendaftaran_ruang` (`id`,`ekskul_id`,`tahun_ajaran_id`),
  KEY `ix_pendaftaran_kuota` (`ekskul_id`,`tahun_ajaran_id`,`status`),
  KEY `fk_pendaftaran_ekskul` (`ekskul_id`),
  KEY `fk_pendaftaran_tahun` (`tahun_ajaran_id`),
  KEY `fk_pendaftaran_verifikator` (`diverifikasi_oleh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `absensi`
--

CREATE TABLE IF NOT EXISTS `absensi` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pendaftaran_id` int(10) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('Hadir','Izin','Sakit','Alpa') NOT NULL,
  `catatan` text DEFAULT NULL,
  `sumber` enum('siswa','guru') NOT NULL,
  `dicatat_oleh` int(10) UNSIGNED NOT NULL,
  `diverifikasi_oleh` int(10) UNSIGNED DEFAULT NULL,
  `diverifikasi_pada` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_absensi_harian` (`pendaftaran_id`,`tanggal`),
  KEY `fk_absensi_dicatat` (`dicatat_oleh`),
  KEY `fk_absensi_verifikator` (`diverifikasi_oleh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `materi`
--

CREATE TABLE IF NOT EXISTS `materi` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(60) NOT NULL,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `guru_id` int(10) UNSIGNED DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `tipe` enum('PDF','Video','Link') NOT NULL,
  `isi` longtext NOT NULL,
  `foto_sampul` varchar(500) DEFAULT NULL,
  `status` enum('draft','terbit') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`),
  KEY `ix_materi_daftar` (`ekskul_id`,`tahun_ajaran_id`,`status`,`published_at`),
  KEY `fk_materi_tahun` (`tahun_ajaran_id`),
  KEY `fk_materi_pembina` (`guru_id`,`ekskul_id`,`tahun_ajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `lampiran_materi`
--

CREATE TABLE IF NOT EXISTS `lampiran_materi` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `materi_id` int(10) UNSIGNED NOT NULL,
  `nama` varchar(255) NOT NULL,
  `lokasi` varchar(1000) NOT NULL,
  `mime_type` varchar(120) DEFAULT NULL,
  `ukuran_byte` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_lampiran_materi` (`materi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `materi_dibaca`
--

CREATE TABLE IF NOT EXISTS `materi_dibaca` (
  `materi_id` int(10) UNSIGNED NOT NULL,
  `siswa_id` int(10) UNSIGNED NOT NULL,
  `dibaca_pada` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`materi_id`,`siswa_id`),
  KEY `fk_baca_siswa` (`siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tugas`
--

CREATE TABLE IF NOT EXISTS `tugas` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(60) NOT NULL,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `guru_id` int(10) UNSIGNED DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text NOT NULL,
  `tenggat` datetime NOT NULL,
  `status` enum('draft','terbit','ditutup') NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`),
  UNIQUE KEY `uq_tugas_ruang` (`id`,`ekskul_id`,`tahun_ajaran_id`),
  KEY `ix_tugas_daftar` (`ekskul_id`,`tahun_ajaran_id`,`status`,`tenggat`),
  KEY `fk_tugas_tahun` (`tahun_ajaran_id`),
  KEY `fk_tugas_pembina` (`guru_id`,`ekskul_id`,`tahun_ajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengumpulan_tugas`
--

CREATE TABLE IF NOT EXISTS `pengumpulan_tugas` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tugas_id` int(10) UNSIGNED NOT NULL,
  `pendaftaran_id` int(10) UNSIGNED NOT NULL,
  `ekskul_id` int(10) UNSIGNED NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `catatan` text DEFAULT NULL,
  `nama_berkas` varchar(255) DEFAULT NULL,
  `lokasi_berkas` varchar(500) DEFAULT NULL,
  `dikumpulkan_pada` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengumpulan` (`tugas_id`,`pendaftaran_id`),
  KEY `fk_pengumpulan_pendaftaran` (`pendaftaran_id`,`ekskul_id`,`tahun_ajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengumuman`
--

CREATE TABLE IF NOT EXISTS `pengumuman` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` varchar(60) NOT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `ekskul_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'NULL = pengumuman umum',
  `penulis_id` int(10) UNSIGNED DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `kategori` enum('Pendaftaran','Jadwal','Lomba','Info') NOT NULL DEFAULT 'Info',
  `isi` text NOT NULL,
  `status` enum('draft','terbit') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`),
  KEY `ix_pengumuman_daftar` (`tahun_ajaran_id`,`status`,`published_at`),
  KEY `fk_pengumuman_ekskul` (`ekskul_id`),
  KEY `fk_pengumuman_penulis` (`penulis_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengumuman_dibaca`
--

CREATE TABLE IF NOT EXISTS `pengumuman_dibaca` (
  `pengumuman_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `dibaca_pada` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`pengumuman_id`,`user_id`),
  KEY `fk_baca_pengumuman_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `aktivitas`
--

CREATE TABLE IF NOT EXISTS `aktivitas` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int(10) UNSIGNED NOT NULL,
  `ekskul_id` int(10) UNSIGNED DEFAULT NULL,
  `tahun_ajaran_id` int(10) UNSIGNED NOT NULL,
  `keterangan` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ix_aktivitas_user` (`user_id`,`created_at`),
  KEY `fk_aktivitas_ekskul` (`ekskul_id`),
  KEY `fk_aktivitas_tahun` (`tahun_ajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Relasi Foreign Key
--

ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_jurusan` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`);

ALTER TABLE `ekskul`
  ADD CONSTRAINT `fk_ekskul_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_ekskul` (`id`);

ALTER TABLE `pembina_ekskul`
  ADD CONSTRAINT `fk_pembina_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_pembina_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`),
  ADD CONSTRAINT `fk_pembina_user` FOREIGN KEY (`guru_id`) REFERENCES `users` (`id`);

ALTER TABLE `jadwal_ekskul`
  ADD CONSTRAINT `fk_jadwal_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_jadwal_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);

ALTER TABLE `prestasi_ekskul`
  ADD CONSTRAINT `fk_prestasi_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`);

ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `fk_pendaftaran_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_pendaftaran_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pendaftaran_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`),
  ADD CONSTRAINT `fk_pendaftaran_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`);

ALTER TABLE `absensi`
  ADD CONSTRAINT `fk_absensi_pendaftaran` FOREIGN KEY (`pendaftaran_id`) REFERENCES `pendaftaran` (`id`),
  ADD CONSTRAINT `fk_absensi_dicatat` FOREIGN KEY (`dicatat_oleh`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_absensi_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `users` (`id`);

ALTER TABLE `materi`
  ADD CONSTRAINT `fk_materi_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_materi_pembina` FOREIGN KEY (`guru_id`,`ekskul_id`,`tahun_ajaran_id`) REFERENCES `pembina_ekskul` (`guru_id`,`ekskul_id`,`tahun_ajaran_id`),
  ADD CONSTRAINT `fk_materi_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);

ALTER TABLE `lampiran_materi`
  ADD CONSTRAINT `fk_lampiran_materi` FOREIGN KEY (`materi_id`) REFERENCES `materi` (`id`) ON DELETE CASCADE;

ALTER TABLE `materi_dibaca`
  ADD CONSTRAINT `fk_baca_materi` FOREIGN KEY (`materi_id`) REFERENCES `materi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_baca_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`);

ALTER TABLE `tugas`
  ADD CONSTRAINT `fk_tugas_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_tugas_pembina` FOREIGN KEY (`guru_id`,`ekskul_id`,`tahun_ajaran_id`) REFERENCES `pembina_ekskul` (`guru_id`,`ekskul_id`,`tahun_ajaran_id`),
  ADD CONSTRAINT `fk_tugas_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);

ALTER TABLE `pengumpulan_tugas`
  ADD CONSTRAINT `fk_pengumpulan_pendaftaran` FOREIGN KEY (`pendaftaran_id`,`ekskul_id`,`tahun_ajaran_id`) REFERENCES `pendaftaran` (`id`,`ekskul_id`,`tahun_ajaran_id`),
  ADD CONSTRAINT `fk_pengumpulan_tugas` FOREIGN KEY (`tugas_id`,`ekskul_id`,`tahun_ajaran_id`) REFERENCES `tugas` (`id`,`ekskul_id`,`tahun_ajaran_id`);

ALTER TABLE `pengumuman`
  ADD CONSTRAINT `fk_pengumuman_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_pengumuman_penulis` FOREIGN KEY (`penulis_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_pengumuman_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);

ALTER TABLE `pengumuman_dibaca`
  ADD CONSTRAINT `fk_baca_pengumuman` FOREIGN KEY (`pengumuman_id`) REFERENCES `pengumuman` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_baca_pengumuman_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

ALTER TABLE `aktivitas`
  ADD CONSTRAINT `fk_aktivitas_ekskul` FOREIGN KEY (`ekskul_id`) REFERENCES `ekskul` (`id`),
  ADD CONSTRAINT `fk_aktivitas_tahun` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`),
  ADD CONSTRAINT `fk_aktivitas_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

-- --------------------------------------------------------

--
-- Struktur View
--

CREATE OR REPLACE VIEW `v_kuota_ekskul` AS
SELECT e.id AS ekskul_id, t.id AS tahun_ajaran_id, e.kode, e.nama, e.kuota,
  SUM(CASE WHEN p.status IN ('diterima','mengajukan_keluar') THEN 1 ELSE 0 END) AS jumlah_anggota,
  SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END) AS terisi,
  GREATEST(e.kuota - SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END), 0) AS sisa_kuota
FROM ekskul e CROSS JOIN tahun_ajaran t
LEFT JOIN pendaftaran p ON p.ekskul_id = e.id AND p.tahun_ajaran_id = t.id
GROUP BY e.id, t.id, e.kode, e.nama, e.kuota;

CREATE OR REPLACE VIEW `v_rekap_absensi` AS
SELECT p.id AS pendaftaran_id, p.siswa_id, p.ekskul_id, p.tahun_ajaran_id,
  COUNT(a.id) AS total,
  SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
  SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) AS izin,
  SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
  SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) AS alpa,
  COALESCE(ROUND(100.0 * SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END)
    / NULLIF(COUNT(a.id), 0), 2), 0) AS persen_kehadiran
FROM pendaftaran p
LEFT JOIN absensi a ON a.pendaftaran_id = p.id
  AND a.diverifikasi_oleh IS NOT NULL AND a.diverifikasi_pada IS NOT NULL
GROUP BY p.id, p.siswa_id, p.ekskul_id, p.tahun_ajaran_id;

-- --------------------------------------------------------

--
-- Dumping data untuk tabel
--

-- Data Jurusan
INSERT INTO `jurusan` (`id`, `kode`, `nama`) VALUES
(1, 'RPL', 'Rekayasa Perangkat Lunak'),
(2, 'TKJ', 'Teknik Komputer & Jaringan'),
(3, 'TJA', 'Teknik Jaringan Akses'),
(4, 'MM', 'Multimedia');

-- Data Kategori Ekskul (1. Olahraga (O2SN), 2. Seni & Sastra (FLS3N), 3. LKS)
INSERT INTO `kategori_ekskul` (`id`, `kode`, `nama`) VALUES
(1, 'O2SN', 'Olahraga (O2SN)'),
(2, 'FLS3N', 'Seni & Sastra (FLS3N)'),
(3, 'LKS', 'LKS');

-- Data Tahun Ajaran
INSERT INTO `tahun_ajaran` (`id`, `nama`, `tanggal_mulai`, `tanggal_selesai`) VALUES
(1, '2026/2027', '2026-07-01', '2027-06-30');

-- Data Akun Guru Saja (Akun siswa kosong agar didaftarkan manual saat demo)
INSERT INTO `users` (`id`, `role`, `nama`, `username`, `email`, `password_hash`, `aktif`, `nis`, `nip_nuptk`, `kelas`, `jurusan_id`, `no_hp`) VALUES
(1, 'guru', 'Budi Santoso, S.Pd', 'guru', 'guru@smkn5telkom.sch.id', '$2y$10$xndXnzbrZmW7qdP74bABUeJ0grzKjVP5KxYI.cCKQhqLNffAiA5DO', 1, NULL, '198501012010011001', NULL, NULL, '081234567890');

-- Data Ekskul (Hanya Futsal)
INSERT INTO `ekskul` (`id`, `kode`, `kategori_id`, `nama`, `tipe`, `warna`, `deskripsi`, `populer`, `kuota`, `aktif`) VALUES
(1, 'futsal', 1, 'Futsal', 'Olahraga', 'sports', 'Ekstrakurikuler futsal untuk melatih kebugaran fisik, kerja sama tim, dan persiapan kompetisi antar sekolah.', 1, 30, 1);

-- Data Pembina Ekskul Futsal
INSERT INTO `pembina_ekskul` (`guru_id`, `ekskul_id`, `tahun_ajaran_id`) VALUES
(1, 1, 1);

-- Data Jadwal Ekskul (Dikosongkan sesuai permintaan)
-- Tidak ada jadwal awal

-- Data Prestasi Ekskul Futsal
INSERT INTO `prestasi_ekskul` (`id`, `ekskul_id`, `keterangan`, `tahun`) VALUES
(1, 1, 'Juara 1 Turnamen Futsal Pelajar Kota Banda Aceh', 2025);

-- Data Pendaftaran Siswa (Dikosongkan untuk demo registrasi & pendaftaran siswa)
-- Tidak ada pendaftaran awal

-- Data Absensi (Dikosongkan sesuai permintaan)
-- Tidak ada absensi awal

-- Data Materi Futsal
INSERT INTO `materi` (`id`, `kode`, `ekskul_id`, `tahun_ajaran_id`, `guru_id`, `judul`, `tipe`, `isi`, `foto_sampul`, `status`, `published_at`) VALUES
(1, 'MAT-001', 1, 1, 1, 'Teknik Dasar Passing dan Kontrol Bola Futsal', 'PDF', 'Panduan dasar mengenai teknik passing akurat menggunakan kaki bagian dalam dan luar, serta formasi transisi bertahan ke posisi menyerang (formasi 2-2 dan 1-2-1).', NULL, 'terbit', '2026-10-25 09:00:00');

-- Data Lampiran Materi
INSERT INTO `lampiran_materi` (`id`, `materi_id`, `nama`, `lokasi`, `mime_type`, `ukuran_byte`) VALUES
(1, 1, 'modul-dasar-futsal.pdf', 'uploads/materi/modul-dasar-futsal.pdf', 'application/pdf', 1048576);

-- Data Tugas Futsal
INSERT INTO `tugas` (`id`, `kode`, `ekskul_id`, `tahun_ajaran_id`, `guru_id`, `judul`, `deskripsi`, `tenggat`, `status`) VALUES
(1, 'TGS-001', 1, 1, 1, 'Analisis Formasi Pertandingan Futsal', 'Simak video pertandingan futsal yang telah diberikan di grup, lalu tulis analisis singkat mengenai formasi 1-2-1 dan pertahanan man-to-man.', '2026-11-15 23:59:00', 'terbit');

-- Data Pengumuman
INSERT INTO `pengumuman` (`id`, `kode`, `tahun_ajaran_id`, `ekskul_id`, `penulis_id`, `judul`, `kategori`, `isi`, `status`, `published_at`) VALUES
(1, 'PGM-001', 1, NULL, 1, 'Pendaftaran Ekstrakurikuler Tahun 2026/2027 Dibuka', 'Pendaftaran', 'Pendaftaran ekstrakurikuler telah dibuka. Silakan pilih ekskul yang diminati melalui sistem web ini. Batas pendaftaran hingga akhir bulan.', 'terbit', '2026-10-28 10:00:00');

-- Data Aktivitas Sistem Awal
INSERT INTO `aktivitas` (`id`, `user_id`, `ekskul_id`, `tahun_ajaran_id`, `keterangan`) VALUES
(1, 1, NULL, 1, 'Guru membuat pengumuman pembukaan pendaftaran ekskul');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;