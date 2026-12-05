<?php
// Halaman Dashboard Guru / Pembina Ekskul
require __DIR__ . "/app/init.php";

try {
    $user = require_page("guru");
    render_template("guru", $user);
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo "Halaman belum dapat dimuat. Periksa konfigurasi database dan koneksi MySQL.";
}
