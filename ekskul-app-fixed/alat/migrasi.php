<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

$cfg = require __DIR__ . '/../config/database.php';
$m = new mysqli($cfg['host'], $cfg['user'], $cfg['password'], $cfg['nama'], $cfg['port']);
if ($m->connect_error) {
    die("Connect error: " . $m->connect_error . "\n");
}

echo "Memulai migrasi database...\n";

// 1. Modifikasi ENUM status pada tabel pendaftaran
if (!$m->query("ALTER TABLE pendaftaran MODIFY COLUMN status ENUM('menunggu','diterima','mengajukan_keluar','keluar','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu'")) {
    echo "1. Error: " . $m->error . "\n";
} else {
    echo "1. Status enum pendaftaran OK\n";
}

// 2. Drop unique index uq_satu_ekskul_per_tahun jika ada
try {
    $m->query("ALTER TABLE pendaftaran DROP INDEX uq_satu_ekskul_per_tahun");
    echo "2. Drop index OK\n";
} catch (Throwable $e) {
    echo "2. Drop index note: " . $e->getMessage() . "\n";
}

// 3. Perbarui view v_kuota_ekskul
$viewSql = "CREATE OR REPLACE VIEW v_kuota_ekskul AS
SELECT e.id AS ekskul_id, t.id AS tahun_ajaran_id, e.kode, e.nama, e.kuota,
  SUM(CASE WHEN p.status IN ('diterima','mengajukan_keluar') THEN 1 ELSE 0 END) AS jumlah_anggota,
  SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END) AS terisi,
  GREATEST(e.kuota - SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END), 0) AS sisa_kuota
FROM ekskul e CROSS JOIN tahun_ajaran t
LEFT JOIN pendaftaran p ON p.ekskul_id = e.id AND p.tahun_ajaran_id = t.id
GROUP BY e.id, t.id, e.kode, e.nama, e.kuota";

if (!$m->query($viewSql)) {
    echo "3. Error view: " . $m->error . "\n";
} else {
    echo "3. View v_kuota_ekskul OK\n";
}

echo "MIGRASI BERHASIL SELESAI!\n";
