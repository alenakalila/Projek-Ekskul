<?php
// Semua query berparameter melewati prepared statement MySQLi di file ini.
if (extension_loaded("mysqli")) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}

function db(bool $tanpaDatabase = false): mysqli
{
    static $connection = null;
    if (!$tanpaDatabase && $connection instanceof mysqli) {
        return $connection;
    }
    $c = require __DIR__ . "/../config/database.php";
    $link = new mysqli(
        $c["host"],
        $c["user"],
        $c["password"],
        $tanpaDatabase ? "" : $c["nama"],
        $c["port"],
    );
    $link->set_charset("utf8mb4");
    $link->query("SET time_zone = '+07:00'");
    // Penghitungan kuota dalam transaksi memakai pembacaan data terbaru.
    $link->query("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
    if (!$tanpaDatabase) {
        migrasiOtomatis($link);
        $connection = $link;
    }
    return $link;
}

function migrasiOtomatis(mysqli $link): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $res = $link->query("SHOW COLUMNS FROM pendaftaran LIKE 'status'");
        if ($res && ($row = $res->fetch_assoc())) {
            $type = strtolower($row["Type"] ?? "");
            if (stripos($type, "mengajukan_keluar") === false) {
                $link->query("ALTER TABLE pendaftaran MODIFY COLUMN status ENUM('menunggu','diterima','mengajukan_keluar','keluar','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu'");

                $idxRes = $link->query("SHOW INDEX FROM pendaftaran WHERE Key_name = 'uq_satu_ekskul_per_tahun'");
                if ($idxRes && $idxRes->num_rows > 0) {
                    $link->query("ALTER TABLE pendaftaran DROP INDEX uq_satu_ekskul_per_tahun");
                }

                $idxRes2 = $link->query("SHOW INDEX FROM pendaftaran WHERE Key_name = 'ix_pendaftaran_siswa'");
                if ($idxRes2 && $idxRes2->num_rows === 0) {
                    $link->query("ALTER TABLE pendaftaran ADD KEY ix_pendaftaran_siswa (siswa_id, tahun_ajaran_id)");
                }

                $link->query("CREATE OR REPLACE VIEW v_kuota_ekskul AS
SELECT e.id AS ekskul_id, t.id AS tahun_ajaran_id, e.kode, e.nama, e.kuota,
  SUM(CASE WHEN p.status IN ('diterima', 'mengajukan_keluar') THEN 1 ELSE 0 END) AS jumlah_anggota,
  SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END) AS terisi,
  GREATEST(e.kuota - SUM(CASE WHEN p.status IN ('menunggu','diterima','mengajukan_keluar') THEN 1 ELSE 0 END), 0) AS sisa_kuota
FROM ekskul e CROSS JOIN tahun_ajaran t
LEFT JOIN pendaftaran p ON p.ekskul_id = e.id AND p.tahun_ajaran_id = t.id
GROUP BY e.id, t.id, e.kode, e.nama, e.kuota");
            }
        }
    } catch (Throwable) {
        // Abaikan jika migrasi sudah berjalan atau database belum siap
    }
}

function query(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($params) {
        $types = "";
        foreach ($params as $value) {
            $types .= is_int($value) ? "i" : (is_float($value) ? "d" : "s");
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function rows(string $sql, array $params = []): array
{
    return query($sql, $params)
        ->get_result()
        ->fetch_all(MYSQLI_ASSOC);
}

function one(string $sql, array $params = []): ?array
{
    return query($sql, $params)->get_result()->fetch_assoc();
}

function transaction(callable $work)
{
    db()->begin_transaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        db()->rollback();
        throw $e;
    }
}
