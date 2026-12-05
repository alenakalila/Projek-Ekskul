<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $user = require_user();
    $d = post_data();
    $year = current_year();
    require_open_year($year);
    $y = (int) $year["id"];
    $action = text($d, "action");
    if ($action === "daftar") {
        if ($user["role"] !== "siswa") {
            fail(403, "Pendaftaran hanya untuk siswa.");
        }
        $course = integer($d, "ekskul_id");
        $nama = text($d, "nama", 2, 150);
        $kelas = choice($d, "kelas", ["X", "XI", "XII"]);
        $jurusan = integer($d, "jurusan_id");
        if (!one("SELECT id FROM jurusan WHERE id=?", [$jurusan])) {
            fail(422, "Jurusan tidak tersedia.");
        }
        $hp = text($d, "no_hp", 8, 25);
        if (!preg_match('/^\+?[0-9 -]{8,24}$/', $hp)) {
            fail(422, "Nomor WhatsApp tidak valid.");
        }
        $alasan = text($d, "alasan", 10, 5000);
        if (!in_array($d["setuju_tata_tertib"] ?? null, [true, 1, "1", "on"], true)) {
            fail(422, "Persetujuan tata tertib wajib dicentang.");
        }
        return transaction(function () use (
            $user,
            $course,
            $nama,
            $kelas,
            $jurusan,
            $hp,
            $alasan,
            $y,
        ) {
            // Kunci siswa lebih dulu: dua request untuk siswa yang sama tidak berlomba.
            one("SELECT id FROM users WHERE id=? FOR UPDATE", [(int) $user["id"]]);
            $active = one(
                "SELECT * FROM pendaftaran WHERE siswa_id=? AND tahun_ajaran_id=? AND status IN ('menunggu', 'diterima', 'mengajukan_keluar') FOR UPDATE",
                [(int) $user["id"], $y],
            );
            if ($active) {
                if ($active["status"] === "mengajukan_keluar") {
                    fail(409, "Pengunduran diri dari ekskul sebelumnya masih menunggu persetujuan pembina.");
                }
                fail(409, "Kamu sudah mempunyai satu pilihan aktif pada tahun ajaran ini.");
            }
            $e = one("SELECT * FROM ekskul WHERE id=? FOR UPDATE", [$course]);
            if (!$e || !$e["aktif"]) {
                fail(404, "Ekskul tidak tersedia.");
            }
            if (
                !one("SELECT 1 FROM pembina_ekskul WHERE ekskul_id=? AND tahun_ajaran_id=?", [
                    $course,
                    $y,
                ])
            ) {
                fail(409, "Pembina ekskul belum ditetapkan.");
            }
            $count = (int) one(
                "SELECT COUNT(*) AS n FROM pendaftaran WHERE ekskul_id=? AND tahun_ajaran_id=? AND status IN ('menunggu','diterima','mengajukan_keluar')",
                [$course, $y],
            )["n"];
            if ($count >= (int) $e["kuota"]) {
                fail(409, "Kuota ekskul sudah penuh.");
            }
            query("UPDATE users SET nama=?,kelas=?,jurusan_id=?,no_hp=? WHERE id=?", [
                $nama,
                $kelas,
                $jurusan,
                $hp,
                (int) $user["id"],
            ]);
            $old = one(
                "SELECT * FROM pendaftaran WHERE siswa_id=? AND tahun_ajaran_id=? AND status IN ('ditolak','dibatalkan') ORDER BY id DESC LIMIT 1 FOR UPDATE",
                [(int) $user["id"], $y],
            );
            if ($old && !one("SELECT id FROM absensi WHERE pendaftaran_id=? LIMIT 1", [(int) $old["id"]]) && !one("SELECT id FROM pengumpulan_tugas WHERE pendaftaran_id=? LIMIT 1", [(int) $old["id"]])) {
                query(
                    "UPDATE pendaftaran SET ekskul_id=?,alasan=?,setuju_tata_tertib=1,status='menunggu',diverifikasi_oleh=NULL,diverifikasi_pada=NULL,catatan_verifikasi=NULL,created_at=NOW() WHERE id=?",
                    [$course, $alasan, (int) $old["id"]],
                );
            } else {
                query(
                    "INSERT INTO pendaftaran(siswa_id,ekskul_id,tahun_ajaran_id,alasan,setuju_tata_tertib,status) VALUES(?,?,?,?,1,'menunggu')",
                    [(int) $user["id"], $course, $y, $alasan],
                );
            }
            log_activity($user, $course, $y, "Pendaftaran " . $e["nama"] . " diajukan");
            return ["message" => "Pendaftaran terkirim, menunggu verifikasi pembina."];
        });
    }

    if ($action === "ajukan_keluar") {
        if ($user["role"] !== "siswa") {
            fail(403, "Pengajuan keluar hanya untuk siswa.");
        }
        $id = integer($d, "id");
        $alasan = text($d, "alasan", 5, 2000);
        return transaction(function () use ($id, $user, $alasan, $y) {
            $p = one("SELECT * FROM pendaftaran WHERE id=? AND siswa_id=? AND tahun_ajaran_id=? FOR UPDATE", [$id, (int)$user["id"], $y]);
            if (!$p || $p["status"] !== "diterima") {
                fail(409, "Kamu hanya dapat mengajukan pengunduran diri dari ekskul yang sudah diterima.");
            }
            query("UPDATE pendaftaran SET status='mengajukan_keluar', catatan_verifikasi=? WHERE id=?", [
                "Alasan keluar: " . $alasan,
                $id,
            ]);
            log_activity($user, (int)$p["ekskul_id"], $y, "Siswa mengajukan pengunduran diri");
            return ["message" => "Pengajuan pengunduran diri dikirim. Menunggu persetujuan pembina."];
        });
    }

    if ($action === "batal_keluar") {
        if ($user["role"] !== "siswa") {
            fail(403, "Aksi hanya untuk siswa.");
        }
        $id = integer($d, "id");
        return transaction(function () use ($id, $user, $y) {
            $p = one("SELECT * FROM pendaftaran WHERE id=? AND siswa_id=? AND tahun_ajaran_id=? FOR UPDATE", [$id, (int)$user["id"], $y]);
            if (!$p || $p["status"] !== "mengajukan_keluar") {
                fail(409, "Tidak ada pengajuan pengunduran diri yang dapat dibatalkan.");
            }
            query("UPDATE pendaftaran SET status='diterima', catatan_verifikasi=NULL WHERE id=?", [$id]);
            log_activity($user, (int)$p["ekskul_id"], $y, "Siswa membatalkan pengajuan pengunduran diri");
            return ["message" => "Pengajuan pengunduran diri dibatalkan. Statusmu tetap aktif."];
        });
    }

    if ($action === "setujui_keluar" || $action === "tolak_keluar") {
        $u = require_user("guru");
        $id = integer($d, "id");
        $note = text($d, "catatan", 0, 2000);
        return transaction(function () use ($id, $u, $action, $note, $y) {
            $p = one("SELECT * FROM pendaftaran WHERE id=? AND tahun_ajaran_id=? FOR UPDATE", [$id, $y]);
            if (!$p) {
                fail(404, "Data pendaftaran tidak ditemukan.");
            }
            require_course($u, (int)$p["ekskul_id"], $y);
            if ($p["status"] !== "mengajukan_keluar") {
                fail(409, "Siswa ini tidak sedang mengajukan pengunduran diri.");
            }
            $newStatus = $action === "setujui_keluar" ? "keluar" : "diterima";
            $catatan = $action === "setujui_keluar" 
                ? ($note ? "Pengunduran diri disetujui: " . $note : "Pengunduran diri disetujui oleh pembina.")
                : ($note ? "Pengunduran diri ditolak: " . $note : "Pengunduran diri ditolak oleh pembina.");

            query("UPDATE pendaftaran SET status=?, diverifikasi_oleh=?, diverifikasi_pada=NOW(), catatan_verifikasi=? WHERE id=?", [
                $newStatus,
                (int)$u["id"],
                $catatan,
                $id,
            ]);
            log_activity($u, (int)$p["ekskul_id"], $y, "Pengunduran diri siswa " . ($action === "setujui_keluar" ? "disetujui" : "ditolak"));
            return [
                "message" => $action === "setujui_keluar" 
                    ? "Pengunduran diri siswa telah disetujui. Siswa resmi keluar dari ekskul." 
                    : "Pengunduran diri siswa ditolak. Siswa tetap menjadi anggota."
            ];
        });
    }
    if (!in_array($action, ["batal", "verifikasi"], true)) {
        fail(400, "Tindakan tidak tersedia.");
    }
    $id = integer($d, "id");
    $initial = one("SELECT * FROM pendaftaran WHERE id=? AND tahun_ajaran_id=?", [$id, $y]);
    if (!$initial) {
        fail(404, "Pendaftaran tidak ditemukan.");
    }
    if (
        $action === "batal" &&
        ($user["role"] !== "siswa" || (int) $initial["siswa_id"] !== (int) $user["id"])
    ) {
        fail(403, "Pendaftaran bukan milikmu.");
    }
    if ($action === "verifikasi") {
        require_course($user, (int) $initial["ekskul_id"], $y);
    }
    $status = $action === "batal" ? "dibatalkan" : choice($d, "status", ["diterima", "ditolak"]);
    $note = text($d, "catatan", 0, 2000);
    return transaction(function () use ($initial, $user, $action, $status, $note, $id, $y) {
        one("SELECT id FROM users WHERE id=? FOR UPDATE", [(int) $initial["siswa_id"]]);
        one("SELECT id FROM ekskul WHERE id=? FOR UPDATE", [(int) $initial["ekskul_id"]]);
        $p = one("SELECT * FROM pendaftaran WHERE id=? FOR UPDATE", [$id]);
        if (
            !$p ||
            $p["status"] !== "menunggu" ||
            (int) $p["ekskul_id"] !== (int) $initial["ekskul_id"]
        ) {
            fail(409, "Pendaftaran sudah diproses. Muat ulang halaman.");
        }
        if ($action === "verifikasi") {
            require_course($user, (int) $p["ekskul_id"], $y);
        }
        query(
            "UPDATE pendaftaran SET status=?,diverifikasi_oleh=?,diverifikasi_pada=?,catatan_verifikasi=? WHERE id=?",
            [
                $status,
                $action === "verifikasi" ? (int) $user["id"] : null,
                $action === "verifikasi" ? date("Y-m-d H:i:s") : null,
                $note ?: null,
                $id,
            ],
        );
        log_activity($user, (int) $p["ekskul_id"], $y, "Pendaftaran " . $status);
        return ["message" => "Status pendaftaran diperbarui."];
    });
});
