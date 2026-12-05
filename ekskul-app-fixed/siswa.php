<?php
// Halaman Dashboard Siswa
require __DIR__ . "/app/init.php";

try {
    $user = require_page("siswa");
    render_template("siswa", $user);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo "Halaman belum dapat dimuat. Periksa konfigurasi database dan koneksi MySQL.";
}
