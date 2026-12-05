<?php
// Script cek status koneksi database
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit();
}
require __DIR__ . "/../app/init.php";
try {
    echo "Koneksi MySQLi berhasil. Server " . db()->server_info . PHP_EOL;
    echo "Tahun ajaran " . current_year()["nama"] . PHP_EOL;
} catch (Throwable $e) {
    fwrite(
        STDERR,
        "Koneksi gagal. Periksa config/database.php dan MySQL: " . $e->getMessage() . PHP_EOL,
    );
    exit(1);
}
