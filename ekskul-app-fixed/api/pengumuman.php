<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $u = require_user();
    $d = post_data();
    $action = text($d, "action");
    $y = (int) current_year()["id"];
    if ($action === "baca") {
        $id = integer($d, "id");
        $n = one("SELECT * FROM pengumuman WHERE id=? AND status='terbit' AND tahun_ajaran_id=?", [
            $id,
            $y,
        ]);
        if (!$n || ($n["ekskul_id"] && !can_read_course($u, (int) $n["ekskul_id"], $y))) {
            fail(403, "Pengumuman tidak dapat diakses.");
        }
        query(
            "INSERT INTO pengumuman_dibaca(pengumuman_id,user_id) VALUES(?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)",
            [$id, (int) $u["id"]],
        );
        return ["message" => "Pengumuman ditandai dibaca."];
    }
    if ($u["role"] !== "guru") {
        fail(403, "Pengumuman hanya dapat dikelola pembina.");
    }
    if ($action === "hapus") {
        $n = one("SELECT * FROM pengumuman WHERE id=?", [integer($d, "id")]);
        if (!$n || (int) $n["penulis_id"] !== (int) $u["id"]) {
            fail(403, "Hanya penulis yang dapat menghapus pengumuman.");
        }
        query("DELETE FROM pengumuman WHERE id=?", [(int) $n["id"]]);
        return ["message" => "Pengumuman dihapus."];
    }
    if ($action !== "simpan") {
        fail(400, "Tindakan tidak tersedia.");
    }
    $course = integer($d, "ekskul_id", 0);
    if ($course) {
        require_course($u, $course, $y);
    }
    $id = integer($d, "id", 0);
    $title = text($d, "judul", 3, 200);
    $body = text($d, "isi", 10, 10000);
    $category = choice($d, "kategori", ["Pendaftaran", "Jadwal", "Lomba", "Info"]);
    $status = choice($d, "status", ["draft", "terbit"]);
    if ($id) {
        $old = one("SELECT * FROM pengumuman WHERE id=? AND tahun_ajaran_id=?", [$id, $y]);
        if (!$old || (int) $old["penulis_id"] !== (int) $u["id"]) {
            fail(403, "Pengumuman bukan milik Anda.");
        }
        query(
            'UPDATE pengumuman SET ekskul_id=?,judul=?,isi=?,kategori=?,status=?,published_at=IF(?=\'terbit\',COALESCE(published_at,NOW()),NULL) WHERE id=?',
            [$course ?: null, $title, $body, $category, $status, $status, $id],
        );
    } else {
        query(
            "INSERT INTO pengumuman(kode,tahun_ajaran_id,ekskul_id,penulis_id,judul,kategori,isi,status,published_at) VALUES(?,?,?,?,?,?,?,?,?)",
            [
                "n-" . bin2hex(random_bytes(8)),
                $y,
                $course ?: null,
                (int) $u["id"],
                $title,
                $category,
                $body,
                $status,
                $status === "terbit" ? date("Y-m-d H:i:s") : null,
            ],
        );
        $id = (int) db()->insert_id;
    }
    return ["message" => "Pengumuman disimpan.", "id" => $id];
});
