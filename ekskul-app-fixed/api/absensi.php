<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $u = require_user();
    $d = post_data();
    $y = (int) current_year()["id"];
    $action = text($d, "action");
    if ($action === "siswa") {
        if ($u["role"] !== "siswa") {
            fail(403, "Hanya siswa yang dapat mengajukan absensi.");
        }
        $p = one(
            "SELECT * FROM pendaftaran WHERE siswa_id=? AND tahun_ajaran_id=? AND status IN ('diterima','mengajukan_keluar')",
            [(int) $u["id"], $y],
        );
        if (!$p) {
            fail(403, "Pendaftaran belum diterima.");
        }
        require_schedule((int) $p["ekskul_id"], $y);
        require_open_year(current_year());
        $status = choice($d, "status", ["Hadir", "Izin", "Sakit"]);
        $note = text($d, "catatan", 0, 2000);
        return transaction(function () use ($u, $p, $y, $status, $note) {
            one("SELECT id FROM pendaftaran WHERE id=? FOR UPDATE", [(int) $p["id"]]);
            if (
                one("SELECT id FROM absensi WHERE pendaftaran_id=? AND tanggal=?", [
                    (int) $p["id"],
                    date("Y-m-d"),
                ])
            ) {
                fail(409, "Absensi hari ini sudah tercatat.");
            }
            query(
                "INSERT INTO absensi(pendaftaran_id,tanggal,status,catatan,sumber,dicatat_oleh) VALUES(?,?,?,?, 'siswa',?)",
                [(int) $p["id"], date("Y-m-d"), $status, $note, (int) $u["id"]],
            );
            log_activity($u, (int) $p["ekskul_id"], $y, "Absensi diajukan, menunggu verifikasi");
            return ["message" => "Absensi dikirim, menunggu verifikasi pembina."];
        });
    }
    if ($action !== "guru") {
        fail(400, "Tindakan tidak tersedia.");
    }
    $e = integer($d, "ekskul_id");
    require_course($u, $e, $y);
    require_schedule($e, $y);
    require_open_year(current_year());
    $items = $d["items"] ?? [];
    if (!is_array($items) || !$items) {
        fail(422, "Pilih status anggota terlebih dahulu.");
    }
    return transaction(function () use ($u, $e, $y, $items) {
        foreach ($items as $row) {
            if (!is_array($row)) {
                fail(422, "Format absensi tidak valid.");
            }
            $id = integer($row, "pendaftaran_id");
            $status = choice($row, "status", ["Hadir", "Izin", "Sakit", "Alpa"]);
            $p = one(
                "SELECT * FROM pendaftaran WHERE id=? AND ekskul_id=? AND tahun_ajaran_id=? AND status IN ('diterima','mengajukan_keluar') FOR UPDATE",
                [$id, $e, $y],
            );
            if (!$p) {
                fail(403, "Anggota tidak terdaftar di ekskul yang dipilih.");
            }
            query(
                "INSERT INTO absensi(pendaftaran_id,tanggal,status,sumber,dicatat_oleh,diverifikasi_oleh,diverifikasi_pada)
              VALUES(?,?,?,'guru',?,?,NOW()) ON DUPLICATE KEY UPDATE status=VALUES(status),sumber='guru',diverifikasi_oleh=VALUES(diverifikasi_oleh),diverifikasi_pada=NOW()",
                [$id, date("Y-m-d"), $status, (int) $u["id"], (int) $u["id"]],
            );
        }
        log_activity($u, $e, $y, "Absensi anggota diverifikasi");
        return ["message" => "Absensi terverifikasi dan tersimpan."];
    });
});
