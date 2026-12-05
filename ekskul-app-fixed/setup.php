<?php
// Wizard instalasi database & akun admin
require __DIR__ . "/app/init.php";
$message = "";
$success = false;
$exists = false;
$checks = [
    "PHP 8.1 atau lebih baru" => PHP_VERSION_ID >= 80100,
    "Ekstensi MySQLi" => extension_loaded("mysqli"),
    "Ekstensi fileinfo" => extension_loaded("fileinfo"),
    "Ekstensi mbstring" => extension_loaded("mbstring"),
];
try {
    if (in_array(false, $checks, true)) {
        throw new RuntimeException("Lengkapi persyaratan PHP sebelum melanjutkan.");
    }
    $cfg = require ROOT . "/config/database.php";
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $cfg["nama"])) {
        throw new RuntimeException(
            "Nama database hanya boleh berisi huruf, angka, dan garis bawah.",
        );
    }
    $server = db(true);
    $checks["Koneksi MySQL/MariaDB"] = true;
    $dbName = $server->real_escape_string($cfg["nama"]);
    $available =
        $server->query(
            "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$dbName'",
        )->num_rows > 0;
    if ($available) {
        $hasUsers =
            $server->query(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$dbName' AND TABLE_NAME='users'",
            )->num_rows > 0;
        if ($hasUsers) {
            $exists = (bool) one("SELECT id FROM users WHERE role='guru' LIMIT 1");
        }
    }
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        if ($exists) {
            fail(409, "Setup sudah selesai. Guru pertama telah tersedia.");
        }
        $d = post_data();
        if (
            !$APP_CONFIG["setup_remote"] &&
            !in_array($_SERVER["REMOTE_ADDR"] ?? "", ["127.0.0.1", "::1"], true)
        ) {
            fail(403, "Setup awal hanya dapat dijalankan dari localhost.");
        }
        if (!hash_equals($APP_CONFIG["setup_key"], (string) ($d["setup_key"] ?? ""))) {
            fail(403, "Kode setup tidak cocok dengan config/app.php.");
        }
        [$nama, $username, $email, $hash] = account_fields($d);
        $server->query(
            "CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
        );
        $tables = $server
            ->query(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$dbName' AND TABLE_TYPE='BASE TABLE'",
            )
            ->fetch_all(MYSQLI_ASSOC);
        if (!$tables) {
            $sql = file_get_contents(ROOT . "/database/01-struktur.sql");
            $sql = str_replace(
                ["CREATE DATABASE IF NOT EXISTS db_ekskul", "USE db_ekskul;"],
                ["CREATE DATABASE IF NOT EXISTS `$dbName`", "USE `$dbName`;"],
                $sql,
            );
            $server->multi_query($sql);
            do {
                if ($result = $server->store_result()) {
                    $result->free();
                }
            } while ($server->more_results() && $server->next_result());
        } else {
            $expected = [
                "users",
                "jurusan",
                "tahun_ajaran",
                "kategori_ekskul",
                "ekskul",
                "pembina_ekskul",
                "jadwal_ekskul",
                "prestasi_ekskul",
                "pendaftaran",
                "absensi",
                "materi",
                "lampiran_materi",
                "materi_dibaca",
                "tugas",
                "pengumpulan_tugas",
                "pengumuman",
                "pengumuman_dibaca",
                "aktivitas",
            ];
            $missing = array_diff($expected, array_column($tables, "TABLE_NAME"));
            if ($missing) {
                throw new RuntimeException(
                    "Struktur database belum lengkap: " .
                        implode(", ", $missing) .
                        ". Gunakan database kosong baru atau lengkapi import SQL. Data lama tidak dihapus.",
                );
            }
        }
        // Lengkapi VIEW dan referensi bila siswa baru menjalankan CREATE TABLE saja.
        $ddl = file_get_contents(ROOT . "/database/01-struktur.sql");
        preg_match_all("/CREATE VIEW\s+(v_[a-z_]+)\s+AS[\s\S]*?;/i", $ddl, $views, PREG_SET_ORDER);
        foreach ($views as $view) {
            if (
                !one(
                    "SELECT TABLE_NAME FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?",
                    [$view[1]],
                )
            ) {
                db()->query($view[0]);
            }
        }
        if (!one("SELECT id FROM kategori_ekskul LIMIT 1")) {
            query(
                "INSERT INTO kategori_ekskul(kode,nama) VALUES('O2SN','Olahraga (O2SN)'),('FLS3N','Seni & Sastra (FLS3N)'),('LKS','LKS SMK')",
            );
        }
        if (!one("SELECT id FROM jurusan LIMIT 1")) {
            query(
                "INSERT INTO jurusan(kode,nama) VALUES('RPL','Rekayasa Perangkat Lunak'),('TKJ','Teknik Komputer & Jaringan'),('TJA','Teknik Jaringan Akses'),('MM','Multimedia')",
            );
        }
        if (!one("SELECT id FROM tahun_ajaran LIMIT 1")) {
            $start = (int) date("Y") - ((int) date("n") < 7 ? 1 : 0);
            $end = $start + 1;
            query("INSERT INTO tahun_ajaran(nama,tanggal_mulai,tanggal_selesai) VALUES(?,?,?)", [
                $start . "/" . $end,
                $start . "-07-01",
                $end . "-06-30",
            ]);
        }
        // Database lama dengan struktur sebelumnya tetap dapat dipakai.
        // Pastikan tidak ada akun dengan role di luar dua role yang disepakati.
        if (one("SELECT id FROM users WHERE role NOT IN ('guru','siswa') LIMIT 1")) {
            throw new RuntimeException(
                "Ada akun dengan role lama. Sesuaikan menjadi guru/siswa sebelum melanjutkan.",
            );
        }
        query("ALTER TABLE users MODIFY role ENUM('siswa','guru') NOT NULL DEFAULT 'siswa'");
        $lock = one("SELECT GET_LOCK(?,10) AS locked", ["ekskul-setup-" . $cfg["nama"]]);
        if (!(int) $lock["locked"]) {
            throw new RuntimeException("Setup sedang diproses. Coba kembali.");
        }
        try {
            if (one("SELECT id FROM users WHERE role='guru' LIMIT 1")) {
                fail(409, "Guru pertama sudah dibuat.");
            }
            storage_dir();
            query(
                "INSERT INTO users(role,nama,username,email,password_hash,aktif) VALUES('guru',?,?,?,?,1)",
                [$nama, $username, $email, $hash],
            );
        } finally {
            query("SELECT RELEASE_LOCK(?)", ["ekskul-setup-" . $cfg["nama"]]);
        }
        $success = true;
        $exists = true;
        $message = "Setup selesai. Guru pertama berhasil dibuat. Silakan masuk sebagai pembina.";
    }
} catch (Throwable $e) {
    $message =
        $e instanceof mysqli_sql_exception
            ? "Koneksi/struktur MySQL belum siap. Periksa config/database.php, nyalakan MySQL, dan lihat log PHP."
            : $e->getMessage();
    if ($e instanceof mysqli_sql_exception) {
        error_log((string) $e);
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup Ekstrakurikuler</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<main class="auth"><div class="auth-in"><section class="brand"><img class="auth-logo" src="Media/logo.jpeg" alt="Logo sekolah"><h2>Mulai dari<br>fondasi yang rapi.</h2><p>Setup database dan akun guru pertama. Role aplikasi hanya guru dan siswa.</p></section>
<section class="auth-card glass-light"><h1>Setup aplikasi</h1><p class="auth-intro">Atur koneksi di <code>config/database.php</code>, lalu lengkapi akun guru.</p>
<?php foreach ($checks as $label => $ok): ?><p class="form-note"><?= $ok ? "✓" : "✕" ?> <?= h(
     $label,
 ) ?></p><?php endforeach; ?>
<?php if ($message): ?><p class="form-feedback" role="status"><?= h($message) ?></p><?php endif; ?>
<?php if (
    $exists
): ?><p class="auth-intro" style="margin-top:20px">Setup terkunci karena guru pertama sudah tersedia.</p><a class="btn block" href="guru-login.php">Masuk pembina ↗</a><p class="switch"><a href="index.php">Buka beranda</a></p>
<?php else: ?><form method="post"><input type="hidden" name="_csrf" value="<?= h(
    $_SESSION["csrf"],
) ?>">
<div class="field"><label for="setupkey">Kode setup dari config/app.php</label><input id="setupkey" name="setup_key" type="password" required autocomplete="off"></div>
<?php foreach (
    ["nama" => "Nama guru", "username" => "Username", "email" => "Email"]
    as $key => $label
): ?><div class="field"><label for="<?= $key ?>"><?= $label ?></label><input id="<?= $key ?>" name="<?= $key ?>" type="<?= $key ===
"email"
    ? "email"
    : "text" ?>" required maxlength="<?= $key === "username"
    ? 80
    : 150 ?>" autocomplete="<?= $key === "nama" ? "name" : $key ?>"></div><?php endforeach; ?>
<div class="field"><label for="password">Password guru (minimal 8 karakter)</label><input id="password" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password"></div>
<div class="field"><label for="konfirmasi">Konfirmasi password</label><input id="konfirmasi" name="konfirmasi_password" type="password" required autocomplete="new-password"></div>
<button class="btn block" type="submit">Siapkan database & buat guru</button><p class="form-note" style="margin-top:15px">Jika tabel SQL sudah diimpor, setup memakai struktur tersebut. Data lama tidak dihapus. Ekskul dan kegiatan diisi melalui panel guru.</p></form><?php endif; ?>
</section></div></main></body></html>
