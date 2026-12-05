-- ===================================================
-- SISTEM INFORMASI EKSTRAKURIKULER
-- SMK NEGERI 5 TELKOM BANDA ACEH
-- Struktur Database dan Data Master
-- ===================================================

CREATE DATABASE IF NOT EXISTS db_ekskul
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_ekskul;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE TABLE jurusan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE kategori_ekskul (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE tahun_ajaran (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(9) NOT NULL UNIQUE,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NOT NULL,
  CONSTRAINT ck_tahun_tanggal CHECK (tanggal_selesai >= tanggal_mulai)
) ENGINE=InnoDB;

-- Satu tabel akun mempermudah login; kolom khusus peran boleh NULL.
-- kelas = tingkat X/XI/XII sesuai form sumber, bukan rombel seperti XI RPL 1.
-- nama, email, hp, foto dipakai bersama; nis opsional karena tidak ada di form.
-- Tabel akun dibiarkan kosong. Buat akun melalui backend PHP.
-- Akun baru harus mempunyai password_hash sebelum diaktifkan.
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role ENUM('siswa','guru') NOT NULL DEFAULT 'siswa',
  nama VARCHAR(150) NOT NULL,
  username VARCHAR(80) NOT NULL UNIQUE,
  email VARCHAR(191) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  aktif TINYINT UNSIGNED NOT NULL DEFAULT 0,
  nis VARCHAR(30) NULL UNIQUE,
  nip_nuptk VARCHAR(40) NULL UNIQUE,
  kelas ENUM('X','XI','XII') NULL,
  jurusan_id INT UNSIGNED NULL,
  no_hp VARCHAR(25) NULL,
  foto_profil VARCHAR(500) NULL,
  foto_banner VARCHAR(500) NULL,
  foto_banner_profil VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT ck_users_aktif CHECK (aktif IN (0,1)),
  CONSTRAINT ck_users_password CHECK (aktif = 0 OR password_hash IS NOT NULL),
  CONSTRAINT fk_users_jurusan FOREIGN KEY (jurusan_id) REFERENCES jurusan(id)
) ENGINE=InnoDB;

-- Kode sama dengan EKSKUL.id di JavaScript: badminton, cyber, tari, dst.
-- Tidak ada kolom terisi: angka harus dihitung dari pendaftaran, bukan diketik.
CREATE TABLE ekskul (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(50) NOT NULL UNIQUE,
  kategori_id INT UNSIGNED NOT NULL,
  nama VARCHAR(120) NOT NULL,
  tipe VARCHAR(50) NOT NULL,
  warna VARCHAR(20) NOT NULL DEFAULT 'tech',
  deskripsi TEXT NOT NULL,
  foto VARCHAR(500) NULL,
  populer TINYINT UNSIGNED NOT NULL DEFAULT 0,
  kuota SMALLINT UNSIGNED NOT NULL,
  aktif TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT ck_ekskul_kuota CHECK (kuota > 0),
  CONSTRAINT ck_ekskul_flags CHECK (aktif IN (0,1) AND populer IN (0,1)),
  CONSTRAINT fk_ekskul_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_ekskul(id)
) ENGINE=InnoDB;

CREATE TABLE pembina_ekskul (
  guru_id INT UNSIGNED NOT NULL,
  ekskul_id INT UNSIGNED NOT NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (guru_id, ekskul_id, tahun_ajaran_id),
  CONSTRAINT fk_pembina_user FOREIGN KEY (guru_id) REFERENCES users(id),
  CONSTRAINT fk_pembina_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_pembina_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id)
) ENGINE=InnoDB;

CREATE TABLE jadwal_ekskul (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ekskul_id INT UNSIGNED NOT NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  tempat VARCHAR(150) NOT NULL,
  UNIQUE KEY uq_jadwal (ekskul_id, tahun_ajaran_id, hari, jam_mulai),
  CONSTRAINT ck_jadwal_jam CHECK (jam_selesai > jam_mulai),
  CONSTRAINT fk_jadwal_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_jadwal_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id)
) ENGINE=InnoDB;

CREATE TABLE prestasi_ekskul (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ekskul_id INT UNSIGNED NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  tahun SMALLINT UNSIGNED NULL,
  CONSTRAINT fk_prestasi_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id)
) ENGINE=InnoDB;

-- Satu baris adalah satu pilihan siswa pada satu tahun ajaran.
-- Ditolak/dibatalkan tetap memakai slot unik: ajukan ulang dengan memperbarui
-- baris yang sama, hanya jika belum mempunyai absensi/pengumpulan tugas.
-- Jangan mengganti ekskul siswa yang sudah mempunyai kegiatan historis.
CREATE TABLE pendaftaran (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  siswa_id INT UNSIGNED NOT NULL,
  ekskul_id INT UNSIGNED NOT NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  alasan TEXT NOT NULL,
  setuju_tata_tertib TINYINT UNSIGNED NOT NULL,
  status ENUM('menunggu','diterima','mengajukan_keluar','keluar','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu',
  diverifikasi_oleh INT UNSIGNED NULL,
  diverifikasi_pada DATETIME NULL,
  catatan_verifikasi TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_pendaftaran_siswa (siswa_id, tahun_ajaran_id),
  UNIQUE KEY uq_pendaftaran_ruang (id, ekskul_id, tahun_ajaran_id),
  KEY ix_pendaftaran_kuota (ekskul_id, tahun_ajaran_id, status),
  CONSTRAINT ck_pendaftaran_setuju CHECK (setuju_tata_tertib = 1),
  CONSTRAINT ck_pendaftaran_alasan CHECK (CHAR_LENGTH(TRIM(alasan)) >= 10),
  CONSTRAINT fk_pendaftaran_siswa FOREIGN KEY (siswa_id) REFERENCES users(id),
  CONSTRAINT fk_pendaftaran_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_pendaftaran_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id),
  CONSTRAINT fk_pendaftaran_verifikator FOREIGN KEY (diverifikasi_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

-- Sesuai UI sumber: maksimal satu absensi per siswa/ekskul per tanggal.
-- Siswa dan guru memakai tabel yang SAMA, bukan dua catatan yang terpisah.
-- Absensi siswa menunggu verifikasi guru; NULL bukan berarti Alpa.
CREATE TABLE absensi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pendaftaran_id INT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  status ENUM('Hadir','Izin','Sakit','Alpa') NOT NULL,
  catatan TEXT NULL,
  sumber ENUM('siswa','guru') NOT NULL,
  dicatat_oleh INT UNSIGNED NOT NULL,
  diverifikasi_oleh INT UNSIGNED NULL,
  diverifikasi_pada DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_absensi_harian (pendaftaran_id, tanggal),
  CONSTRAINT fk_absensi_pendaftaran FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran(id),
  CONSTRAINT fk_absensi_pencatat FOREIGN KEY (dicatat_oleh) REFERENCES users(id),
  CONSTRAINT fk_absensi_verifikator FOREIGN KEY (diverifikasi_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE materi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(60) NOT NULL UNIQUE,
  ekskul_id INT UNSIGNED NOT NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  guru_id INT UNSIGNED NULL,
  judul VARCHAR(200) NOT NULL,
  tipe ENUM('PDF','Video','Link') NOT NULL,
  isi LONGTEXT NOT NULL,
  foto_sampul VARCHAR(500) NULL,
  status ENUM('draft','terbit') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_materi_daftar (ekskul_id, tahun_ajaran_id, status, published_at),
  CONSTRAINT fk_materi_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_materi_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id),
  CONSTRAINT fk_materi_pembina FOREIGN KEY (guru_id, ekskul_id, tahun_ajaran_id)
    REFERENCES pembina_ekskul(guru_id, ekskul_id, tahun_ajaran_id)
) ENGINE=InnoDB;

-- Berkas fisik disimpan di server; database menyimpan path/URL dan metadata.
CREATE TABLE lampiran_materi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  materi_id INT UNSIGNED NOT NULL,
  nama VARCHAR(255) NOT NULL,
  lokasi VARCHAR(1000) NOT NULL,
  mime_type VARCHAR(120) NULL,
  ukuran_byte BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_lampiran_materi FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE materi_dibaca (
  materi_id INT UNSIGNED NOT NULL,
  siswa_id INT UNSIGNED NOT NULL,
  dibaca_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (materi_id, siswa_id),
  CONSTRAINT fk_baca_materi FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE CASCADE,
  CONSTRAINT fk_baca_siswa FOREIGN KEY (siswa_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE tugas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(60) NOT NULL UNIQUE,
  ekskul_id INT UNSIGNED NOT NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  guru_id INT UNSIGNED NULL,
  judul VARCHAR(200) NOT NULL,
  deskripsi TEXT NOT NULL,
  tenggat DATETIME NOT NULL,
  status ENUM('draft','terbit','ditutup') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tugas_ruang (id, ekskul_id, tahun_ajaran_id),
  KEY ix_tugas_daftar (ekskul_id, tahun_ajaran_id, status, tenggat),
  CONSTRAINT fk_tugas_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_tugas_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id),
  CONSTRAINT fk_tugas_pembina FOREIGN KEY (guru_id, ekskul_id, tahun_ajaran_id)
    REFERENCES pembina_ekskul(guru_id, ekskul_id, tahun_ajaran_id)
) ENGINE=InnoDB;

CREATE TABLE pengumpulan_tugas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tugas_id INT UNSIGNED NOT NULL,
  pendaftaran_id INT UNSIGNED NOT NULL,
  ekskul_id INT UNSIGNED NOT NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  catatan TEXT NULL,
  nama_berkas VARCHAR(255) NULL,
  lokasi_berkas VARCHAR(500) NULL,
  dikumpulkan_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pengumpulan (tugas_id, pendaftaran_id),
  CONSTRAINT ck_pengumpulan_isi CHECK (
    CHAR_LENGTH(TRIM(COALESCE(catatan,''))) > 0 OR
    CHAR_LENGTH(TRIM(COALESCE(lokasi_berkas,''))) > 0
  ),
  CONSTRAINT fk_pengumpulan_tugas FOREIGN KEY (tugas_id, ekskul_id, tahun_ajaran_id)
    REFERENCES tugas(id, ekskul_id, tahun_ajaran_id),
  CONSTRAINT fk_pengumpulan_pendaftaran FOREIGN KEY (pendaftaran_id, ekskul_id, tahun_ajaran_id)
    REFERENCES pendaftaran(id, ekskul_id, tahun_ajaran_id)
) ENGINE=InnoDB;

CREATE TABLE pengumuman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(60) NOT NULL UNIQUE,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  ekskul_id INT UNSIGNED NULL COMMENT 'NULL = pengumuman umum',
  penulis_id INT UNSIGNED NULL,
  judul VARCHAR(200) NOT NULL,
  kategori ENUM('Pendaftaran','Jadwal','Lomba','Info') NOT NULL DEFAULT 'Info',
  isi TEXT NOT NULL,
  status ENUM('draft','terbit') NOT NULL DEFAULT 'draft',
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_pengumuman_daftar (tahun_ajaran_id, status, published_at),
  CONSTRAINT fk_pengumuman_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id),
  CONSTRAINT fk_pengumuman_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_pengumuman_penulis FOREIGN KEY (penulis_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pengumuman_dibaca (
  pengumuman_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  dibaca_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (pengumuman_id, user_id),
  CONSTRAINT fk_baca_pengumuman FOREIGN KEY (pengumuman_id) REFERENCES pengumuman(id) ON DELETE CASCADE,
  CONSTRAINT fk_baca_pengumuman_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE aktivitas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  ekskul_id INT UNSIGNED NULL,
  tahun_ajaran_id INT UNSIGNED NOT NULL,
  keterangan VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_aktivitas_user (user_id, created_at),
  CONSTRAINT fk_aktivitas_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_aktivitas_ekskul FOREIGN KEY (ekskul_id) REFERENCES ekskul(id),
  CONSTRAINT fk_aktivitas_tahun FOREIGN KEY (tahun_ajaran_id) REFERENCES tahun_ajaran(id)
) ENGINE=InnoDB;

-- Menunggu ikut memesan slot kuota. Anggota resmi hanya status diterima.
CREATE VIEW v_kuota_ekskul AS
SELECT e.id AS ekskul_id, t.id AS tahun_ajaran_id, e.kode, e.nama, e.kuota,
  SUM(CASE WHEN p.status IN ('diterima', 'mengajukan_keluar') THEN 1 ELSE 0 END) AS jumlah_anggota,
  SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END) AS terisi,
  GREATEST(e.kuota - SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END), 0) AS sisa_kuota
FROM ekskul e CROSS JOIN tahun_ajaran t
LEFT JOIN pendaftaran p ON p.ekskul_id = e.id AND p.tahun_ajaran_id = t.id
GROUP BY e.id, t.id, e.kode, e.nama, e.kuota;

-- Statistik resmi hanya absensi terverifikasi; belum diabsen bukan otomatis Alpa.
CREATE VIEW v_rekap_absensi AS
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

-- DATA MASTER MINIMUM
-- Nilai mengikuti pilihan form/konfigurasi sumber. Sesuaikan dengan sekolah.
-- Batas tanggal tahun ajaran Juli-Juni adalah asumsi rancangan.
START TRANSACTION;

INSERT INTO jurusan (id, kode, nama) VALUES
  (1, 'RPL', 'Rekayasa Perangkat Lunak'),
  (2, 'TKJ', 'Teknik Komputer & Jaringan'),
  (3, 'TJA', 'Teknik Jaringan Akses'),
  (4, 'MM', 'Multimedia');

INSERT INTO kategori_ekskul (id, kode, nama) VALUES
  (1, 'O2SN', 'Olahraga (O2SN)'),
  (2, 'FLS3N', 'Seni & Sastra (FLS3N)'),
  (3, 'LKS', 'LKS');

INSERT INTO tahun_ajaran (id, nama, tanggal_mulai, tanggal_selesai) VALUES
  (1, '2026/2027', '2026-07-01', '2027-06-30');

COMMIT;
