<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $u = require_user();
    $d = post_data();
    $action = text($d, "action");
    $y = (int) current_year()["id"];
    if ($action === "kumpulkan") {
        if ($u["role"] !== "siswa") {
            fail(403, "Pengumpulan tugas hanya untuk siswa.");
        }
        $id = integer($d, "tugas_id");
        $task = one("SELECT * FROM tugas WHERE id=? AND tahun_ajaran_id=?", [$id, $y]);
        if (!$task || $task["status"] !== "terbit") {
            fail(409, "Tugas tidak tersedia untuk pengumpulan.");
        }
        $p = membership($u, (int) $task["ekskul_id"], $y);
        if (!$p) {
            fail(403, "Tugas bukan dari ekskul yang kamu ikuti.");
        }
        if (date("Y-m-d H:i:s") > $task["tenggat"]) {
            fail(409, "Tenggat tugas telah lewat. Hubungi pembina.");
        }
        $note = text($d, "catatan", 0, 10000);
        $file = upload_file("berkas");
        if (!$note && !$file) {
            fail(422, "Isi catatan atau pilih berkas jawaban.");
        }
        return transaction(function () use ($u, $task, $p, $note, $file, $y) {
            $latest = one("SELECT * FROM tugas WHERE id=? FOR UPDATE", [(int) $task["id"]]);
            if (
                !$latest ||
                $latest["status"] !== "terbit" ||
                date("Y-m-d H:i:s") > $latest["tenggat"]
            ) {
                fail(409, "Pengumpulan tugas sudah ditutup atau tenggat telah lewat.");
            }
            one("SELECT id FROM pendaftaran WHERE id=? FOR UPDATE", [(int) $p["id"]]);
            query(
                "INSERT INTO pengumpulan_tugas(tugas_id,pendaftaran_id,ekskul_id,tahun_ajaran_id,catatan,nama_berkas,lokasi_berkas) VALUES(?,?,?,?,?,?,?)",
                [
                    (int) $task["id"],
                    (int) $p["id"],
                    (int) $task["ekskul_id"],
                    $y,
                    $note ?: null,
                    $file["nama"] ?? null,
                    $file["path"] ?? null,
                ],
            );
            log_activity(
                $u,
                (int) $task["ekskul_id"],
                $y,
                "Tugas " . $task["judul"] . " dikumpulkan",
            );
            return ["message" => "Tugas dan berkas jawaban berhasil disimpan."];
        });
    }
    if ($u["role"] !== "guru") {
        fail(403, "Pengelolaan tugas hanya untuk pembina.");
    }
    if ($action !== "simpan") {
        fail(400, "Tindakan tidak tersedia.");
    }
    $course = integer($d, "ekskul_id");
    require_course($u, $course, $y);
    $id = integer($d, "id", 0);
    $title = text($d, "judul", 3, 200);
    $desc = text($d, "deskripsi", 10, 10000);
    $status = choice($d, "status", ["draft", "terbit", "ditutup"]);
    $raw = text($d, "tenggat", 16, 19);
    $date = DateTimeImmutable::createFromFormat("!Y-m-d\TH:i", $raw);
    if (!$date || $date->format("Y-m-d\TH:i") !== $raw) {
        fail(422, "Tanggal tenggat tidak valid.");
    }
    if (!$id && $date <= new DateTimeImmutable()) {
        fail(422, "Tenggat baru harus berada di waktu mendatang.");
    }
    if ($id) {
        $old = one("SELECT * FROM tugas WHERE id=?", [$id]);
        if (
            !$old ||
            (int) $old["guru_id"] !== (int) $u["id"] ||
            (int) $old["ekskul_id"] !== $course ||
            (int) $old["tahun_ajaran_id"] !== $y
        ) {
            fail(403, "Tugas bukan milik Anda pada ekskul ini.");
        }
        query("UPDATE tugas SET judul=?,deskripsi=?,tenggat=?,status=? WHERE id=?", [
            $title,
            $desc,
            $date->format("Y-m-d H:i:s"),
            $status,
            $id,
        ]);
    } else {
        query(
            "INSERT INTO tugas(kode,ekskul_id,tahun_ajaran_id,guru_id,judul,deskripsi,tenggat,status) VALUES(?,?,?,?,?,?,?,?)",
            [
                "t-" . bin2hex(random_bytes(8)),
                $course,
                $y,
                (int) $u["id"],
                $title,
                $desc,
                $date->format("Y-m-d H:i:s"),
                $status,
            ],
        );
        $id = (int) db()->insert_id;
    }
    log_activity($u, $course, $y, "Tugas " . $title . " disimpan");
    return ["message" => "Tugas disimpan.", "id" => $id];
});
