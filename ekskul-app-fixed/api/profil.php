<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $u = require_user();
    $d = post_data();
    $action = text($d, "action");
    if ($action === "password") {
        $row = one("SELECT password_hash FROM users WHERE id=?", [(int) $u["id"]]);
        if (
            !is_string($d["password_lama"] ?? null) ||
            !password_verify($d["password_lama"], $row["password_hash"])
        ) {
            fail(422, "Password lama tidak cocok.");
        }
        $new = valid_password($d, "password_baru");
        if ($new !== ($d["konfirmasi_password"] ?? null)) {
            fail(422, "Konfirmasi password baru belum sama.");
        }
        query("UPDATE users SET password_hash=? WHERE id=?", [
            password_hash($new, PASSWORD_DEFAULT),
            (int) $u["id"],
        ]);
        session_regenerate_id(true);
        return ["message" => "Password berhasil diubah."];
    }
    if ($action === "foto") {
        $photo = upload_file("foto", true);
        if (!$photo) {
            fail(422, "Pilih foto terlebih dahulu.");
        }
        query("UPDATE users SET foto_profil=? WHERE id=?", [$photo["path"], (int) $u["id"]]);
        remove_file($u["foto_profil"]);
        return ["message" => "Foto profil disimpan."];
    }
    if ($action !== "simpan") {
        fail(400, "Tindakan tidak tersedia.");
    }
    $nama = text($d, "nama", 2, 150);
    $email = strtolower(text($d, "email", 3, 191));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(422, "Email tidak valid.");
    }
    $hp = text($d, "no_hp", 0, 25);
    if ($hp && !preg_match('/^\+?[0-9 -]{8,24}$/', $hp)) {
        fail(422, "Nomor WhatsApp tidak valid.");
    }
    if ($u["role"] === "siswa") {
        $kelas = choice($d, "kelas", ["X", "XI", "XII"]);
        $jurusan = integer($d, "jurusan_id");
        if (!one("SELECT id FROM jurusan WHERE id=?", [$jurusan])) {
            fail(422, "Jurusan tidak tersedia.");
        }
        query("UPDATE users SET nama=?,email=?,no_hp=?,kelas=?,jurusan_id=? WHERE id=?", [
            $nama,
            $email,
            $hp,
            $kelas,
            $jurusan,
            (int) $u["id"],
        ]);
    } else {
        query("UPDATE users SET nama=?,email=?,no_hp=?,nip_nuptk=? WHERE id=?", [
            $nama,
            $email,
            $hp,
            text($d, "nip_nuptk", 0, 40) ?: null,
            (int) $u["id"],
        ]);
    }
    return ["message" => "Profil berhasil disimpan."];
});
