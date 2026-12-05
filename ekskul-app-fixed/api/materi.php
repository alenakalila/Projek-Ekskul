<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $u = require_user();
    $d = post_data();
    $action = text($d, "action");
    $y = (int) current_year()["id"];
    if ($action === "baca") {
        if ($u["role"] !== "siswa") {
            fail(403, "Status baca khusus siswa.");
        }
        $id = integer($d, "id");
        $m = one("SELECT * FROM materi WHERE id=? AND status='terbit'", [$id]);
        if (!$m || !can_read_course($u, (int) $m["ekskul_id"], (int) $m["tahun_ajaran_id"])) {
            fail(403, "Materi tidak dapat diakses.");
        }
        query(
            "INSERT INTO materi_dibaca(materi_id,siswa_id) VALUES(?,?) ON DUPLICATE KEY UPDATE siswa_id=VALUES(siswa_id)",
            [$id, (int) $u["id"]],
        );
        return ["message" => "Materi ditandai sudah dibaca."];
    }
    if ($u["role"] !== "guru") {
        fail(403, "Hanya pembina yang dapat mengelola materi.");
    }
    if ($action === "hapus") {
        $m = one("SELECT * FROM materi WHERE id=?", [integer($d, "id")]);
        if (!$m || (int) $m["guru_id"] !== (int) $u["id"]) {
            fail(403, "Hanya penulis yang dapat menghapus materi.");
        }
        require_course($u, (int) $m["ekskul_id"], (int) $m["tahun_ajaran_id"]);
        $files = rows("SELECT lokasi FROM lampiran_materi WHERE materi_id=?", [(int) $m["id"]]);
        query("DELETE FROM materi WHERE id=?", [(int) $m["id"]]);
        foreach ($files as $f) {
            remove_file($f["lokasi"]);
        }
        return ["message" => "Materi dihapus."];
    }
    if ($action !== "simpan") {
        fail(400, "Tindakan tidak tersedia.");
    }
    $course = integer($d, "ekskul_id");
    require_course($u, $course, $y);
    $id = integer($d, "id", 0);
    $old = $id ? one("SELECT * FROM materi WHERE id=?", [$id]) : null;
    if (
        $id &&
        (!$old ||
            (int) $old["guru_id"] !== (int) $u["id"] ||
            (int) $old["ekskul_id"] !== $course ||
            (int) $old["tahun_ajaran_id"] !== $y)
    ) {
        fail(403, "Materi bukan milik Anda pada ekskul ini.");
    }
    $title = text($d, "judul", 3, 200);
    $body = text($d, "isi", 10, 100000);
    $type = choice($d, "tipe", ["PDF", "Video", "Link"]);
    $status = choice($d, "status", ["draft", "terbit"]);
    $link = text($d, "lampiran_url", 0, 1000);
    if ($link && !valid_link($link)) {
        fail(422, "Tautan harus menggunakan http atau https.");
    }
    $file = upload_file("lampiran");
    return transaction(function () use (
        $u,
        $y,
        $course,
        $id,
        $title,
        $body,
        $type,
        $status,
        $link,
        $file,
    ) {
        if ($id) {
            query(
                'UPDATE materi SET judul=?,isi=?,tipe=?,status=?,published_at=IF(?=\'terbit\',COALESCE(published_at,NOW()),NULL) WHERE id=?',
                [$title, $body, $type, $status, $status, $id],
            );
        } else {
            query(
                "INSERT INTO materi(kode,ekskul_id,tahun_ajaran_id,guru_id,judul,tipe,isi,status,published_at) VALUES(?,?,?,?,?,?,?,?,?)",
                [
                    "m-" . bin2hex(random_bytes(8)),
                    $course,
                    $y,
                    (int) $u["id"],
                    $title,
                    $type,
                    $body,
                    $status,
                    $status === "terbit" ? date("Y-m-d H:i:s") : null,
                ],
            );
            $id = (int) db()->insert_id;
        }
        if ($link) {
            query("INSERT INTO lampiran_materi(materi_id,nama,lokasi) VALUES(?,?,?)", [
                $id,
                "Tautan materi",
                $link,
            ]);
        }
        if ($file) {
            query(
                "INSERT INTO lampiran_materi(materi_id,nama,lokasi,mime_type,ukuran_byte) VALUES(?,?,?,?,?)",
                [$id, $file["nama"], $file["path"], $file["mime"], $file["size"]],
            );
        }
        log_activity($u, $course, $y, "Materi " . $title . " disimpan");
        return ["message" => "Materi tersimpan.", "id" => $id];
    });
});
