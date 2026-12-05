<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $data = post_data();
    $action = text($data, "action");
    if ($action === "logout") {
        $_SESSION = [];
        session_regenerate_id(true);
        return ["redirect" => url("index.php")];
    }
    if ($action === "register") {
        if (current_user()) {
            fail(409, "Keluar dari akun saat ini sebelum mendaftar.");
        }
        [$nama, $username, $email, $hash] = account_fields($data);
        // Default role siswa saat registrasi
        query(
            "INSERT INTO users(role,nama,username,email,password_hash,aktif) VALUES('siswa',?,?,?,?,1)",
            [$nama, $username, $email, $hash],
        );
        return [
            "redirect" => url("index.php?registered=1#login"),
            "message" => "Akun siswa berhasil dibuat. Silakan masuk.",
        ];
    }
    if ($action !== "login") {
        fail(400, "Tindakan tidak dikenal.");
    }
    $identity = text($data, "identitas", 1, 191);
    $password = $data["password"] ?? "";
    if (!is_string($password) || strlen($password) > 1024) {
        fail(422, "Password tidak valid.");
    }
    // Pembatasan percobaan login berbasis session (aman dan tidak bergantung izin folder)
    $_SESSION["login_attempts"] ??= 0;
    $_SESSION["login_attempt_time"] ??= time();
    if (time() - $_SESSION["login_attempt_time"] > 300) {
        $_SESSION["login_attempts"] = 0;
    }
    if ($_SESSION["login_attempts"] >= 8) {
        fail(429, "Terlalu banyak percobaan. Coba kembali dalam 5 menit.");
    }

    $user = one("SELECT * FROM users WHERE email=? OR username=? LIMIT 1", [$identity, $identity]);
    // Hash dummy membuat jalur akun tidak ditemukan tetap melakukan verifikasi hash.
    $valid = password_verify(
        $password,
        $user["password_hash"] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.',
    );
    if (!$valid || !$user || !$user["aktif"] || !in_array($user["role"], ["guru", "siswa"], true)) {
        $_SESSION["login_attempts"]++;
        $_SESSION["login_attempt_time"] = time();
        fail(401, "Identitas atau password salah, atau akun tidak aktif.");
    }
    unset($_SESSION["login_attempts"], $_SESSION["login_attempt_time"]);
    if (password_needs_rehash($user["password_hash"], PASSWORD_DEFAULT)) {
        query("UPDATE users SET password_hash=? WHERE id=?", [
            password_hash($password, PASSWORD_DEFAULT),
            (int) $user["id"],
        ]);
    }
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int) $user["id"];
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
    return ["redirect" => url($user["role"] === "guru" ? "guru.php" : "siswa.php")];
});
