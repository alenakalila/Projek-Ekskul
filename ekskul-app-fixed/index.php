<?php
// Halaman Utama & Login Siswa
require __DIR__ . "/app/init.php";

try {
    if (!one("SELECT id FROM users WHERE role='guru' LIMIT 1")) {
        redirect("setup.php");
    }
    render_template("index", current_user());
} catch (mysqli_sql_exception $e) {
    if (in_array($e->getCode(), [1049, 1146], true)) {
        redirect("setup.php");
    }
    error_log((string) $e);
    http_response_code(500);
    echo "Database belum dapat diakses. Periksa config/database.php dan layanan MySQL.";
} catch (HttpError $e) {
    redirect("setup.php");
}
