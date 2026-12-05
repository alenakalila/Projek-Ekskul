<?php
// Script CLI untuk membuat akun guru baru
if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Jalankan melalui terminal.");
}
require __DIR__ . "/../app/init.php";
if ($argc !== 4) {
    fwrite(STDERR, "Cara: php alat/buat-guru.php \"Nama guru\" username email\n");
    exit(1);
}
fwrite(STDOUT, "Password guru baru (input terlihat, 8–72 byte): ");
$password = rtrim((string) fgets(STDIN), "\r\n");
try {
    [$nama, $username, $email, $hash] = account_fields([
        "nama" => $argv[1],
        "username" => $argv[2],
        "email" => $argv[3],
        "password" => $password,
        "konfirmasi_password" => $password,
    ]);
    unset($password);
    query(
        "INSERT INTO users(role,nama,username,email,password_hash,aktif) VALUES('guru',?,?,?,?,1)",
        [$nama, $username, $email, $hash],
    );
    fwrite(STDOUT, "Akun guru berhasil dibuat. ID: " . db()->insert_id . "\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Gagal: " . $e->getMessage() . "\n");
    exit(1);
}
