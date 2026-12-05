<?php
// Halaman Login Khusus Guru / Pembina
require __DIR__ . "/app/init.php";

try {
    if ($u = current_user()) {
        redirect($u["role"] === "guru" ? "guru.php" : "siswa.php");
    }
    render_template("guru-login", null);
} catch (Throwable $e) {
    redirect("setup.php");
}
