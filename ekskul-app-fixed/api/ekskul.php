<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    $u = require_user("guru");
    $d = post_data();
    $y = (int) current_year()["id"];
    $action = text($d, "action");
    if ($action === "simpan") {
        $id = integer($d, "id", 0);
        if ($id) {
            require_course($u, $id, $y);
        }
        $kode = strtolower(text($d, "kode", 2, 50));
        if (!preg_match('/^[a-z0-9-]+$/', $kode)) {
            fail(422, "Kode ekskul hanya huruf kecil, angka, dan tanda minus.");
        }
        $nama = text($d, "nama", 2, 120);
        $category = integer($d, "kategori_id");
        $type = text($d, "tipe", 2, 50);
        if (!one("SELECT id FROM kategori_ekskul WHERE id=?", [$category])) {
            fail(422, "Kategori tidak tersedia.");
        }
        $quota = integer($d, "kuota", 1, 500);
        $desc = text($d, "deskripsi", 10, 10000);
        $color = choice($d, "warna", ["sport", "art", "tech", "mind", "sun", "love"]);
        $popular = integer($d, "populer", 0, 1);
        $active = integer($d, "aktif", 0, 1);
        $photo = upload_file("foto", true);
        $old = $id ? one("SELECT foto FROM ekskul WHERE id=?", [$id]) : null;
        $fallback = text($d, "foto_bawaan", 0, 100);
        if (
            $fallback &&
            (!preg_match('~^Media/[a-z0-9-]+\.jpeg$~i', $fallback) ||
                !is_file(ROOT . "/" . $fallback))
        ) {
            fail(422, "Foto bawaan tidak tersedia.");
        }
        $path = $photo["path"] ?? ($fallback ?: $old["foto"] ?? "Media/hero.jpeg");
        $result = transaction(function () use (
            $u,
            $id,
            $y,
            $kode,
            $nama,
            $category,
            $type,
            $quota,
            $desc,
            $color,
            $popular,
            $active,
            $path,
        ) {
            if ($id) {
                one("SELECT id FROM ekskul WHERE id=? FOR UPDATE", [$id]);
                $max =
                    (int) (one(
                        "SELECT MAX(n) AS n FROM (SELECT COUNT(*) AS n FROM pendaftaran WHERE ekskul_id=? AND status IN ('menunggu','diterima','mengajukan_keluar') GROUP BY tahun_ajaran_id) q",
                        [$id],
                    )["n"] ?? 0);
                if ($quota < $max) {
                    fail(
                        409,
                        "Kuota tidak boleh lebih kecil dari jumlah pendaftaran yang sudah memakai slot.",
                    );
                }
                query(
                    "UPDATE ekskul SET kode=?,nama=?,kategori_id=?,tipe=?,kuota=?,deskripsi=?,warna=?,populer=?,aktif=?,foto=? WHERE id=?",
                    [
                        $kode,
                        $nama,
                        $category,
                        $type,
                        $quota,
                        $desc,
                        $color,
                        $popular,
                        $active,
                        $path,
                        $id,
                    ],
                );
            } else {
                query(
                    "INSERT INTO ekskul(kode,nama,kategori_id,tipe,kuota,deskripsi,warna,populer,aktif,foto) VALUES(?,?,?,?,?,?,?,?,?,?)",
                    [
                        $kode,
                        $nama,
                        $category,
                        $type,
                        $quota,
                        $desc,
                        $color,
                        $popular,
                        $active,
                        $path,
                    ],
                );
                $id = (int) db()->insert_id;
                // Pembuat ekskul otomatis menjadi pembina pada tahun ajaran saat ini.
                query(
                    "INSERT INTO pembina_ekskul(guru_id,ekskul_id,tahun_ajaran_id) VALUES(?,?,?)",
                    [(int) $u["id"], $id, $y],
                );
            }
            log_activity($u, $id, $y, "Data ekskul " . $nama . " disimpan");
            return ["message" => "Ekskul disimpan.", "id" => $id];
        });
        if ($photo && $old) {
            remove_file($old["foto"]);
        }
        return $result;
    }
    $course = integer($d, "ekskul_id");
    if ($action === "lanjut_tahun") {
        $year = current_year();
        if (
            !one(
                "SELECT 1 FROM pembina_ekskul pe JOIN tahun_ajaran ta ON ta.id=pe.tahun_ajaran_id WHERE pe.guru_id=? AND pe.ekskul_id=? AND ta.tanggal_mulai<?",
                [(int) $u["id"], $course, $year["tanggal_mulai"]],
            )
        ) {
            fail(403, "Tidak ada penugasan Anda pada tahun sebelumnya untuk ekskul ini.");
        }
        query(
            "INSERT INTO pembina_ekskul(guru_id,ekskul_id,tahun_ajaran_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE guru_id=VALUES(guru_id)",
            [(int) $u["id"], $course, $y],
        );
        return [
            "message" =>
                "Penugasan binaan dilanjutkan ke tahun ajaran saat ini. Tambahkan jadwal baru.",
        ];
    }
    require_course($u, $course, $y);
    if ($action === "jadwal") {
        $id = integer($d, "id", 0);
        $day = choice($d, "hari", ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]);
        $from = text($d, "jam_mulai", 5, 8);
        $to = text($d, "jam_selesai", 5, 8);
        $place = text($d, "tempat", 2, 150);
        if (
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $from) ||
            !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $to) ||
            $to <= $from
        ) {
            fail(422, "Jam mulai/selesai tidak valid.");
        }
        if ($id) {
            if (
                !one(
                    "SELECT id FROM jadwal_ekskul WHERE id=? AND ekskul_id=? AND tahun_ajaran_id=?",
                    [$id, $course, $y],
                )
            ) {
                fail(403, "Jadwal bukan milik ekskul ini.");
            }
            query("UPDATE jadwal_ekskul SET hari=?,jam_mulai=?,jam_selesai=?,tempat=? WHERE id=?", [
                $day,
                $from,
                $to,
                $place,
                $id,
            ]);
        } else {
            query(
                "INSERT INTO jadwal_ekskul(ekskul_id,tahun_ajaran_id,hari,jam_mulai,jam_selesai,tempat) VALUES(?,?,?,?,?,?)",
                [$course, $y, $day, $from, $to, $place],
            );
        }
        return ["message" => "Jadwal disimpan."];
    }
    if ($action === "hapus_jadwal") {
        query("DELETE FROM jadwal_ekskul WHERE id=? AND ekskul_id=? AND tahun_ajaran_id=?", [
            integer($d, "id"),
            $course,
            $y,
        ]);
        return ["message" => "Jadwal dihapus."];
    }
    if ($action === "pembina") {
        $teacher = integer($d, "guru_id");
        if (!one("SELECT id FROM users WHERE id=? AND role='guru' AND aktif=1", [$teacher])) {
            fail(422, "Akun pembina tidak tersedia.");
        }
        query(
            "INSERT INTO pembina_ekskul(guru_id,ekskul_id,tahun_ajaran_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE guru_id=VALUES(guru_id)",
            [$teacher, $course, $y],
        );
        return ["message" => "Pembina tambahan ditetapkan."];
    }
    if ($action === "hapus") {
        return transaction(function () use ($u, $course, $y) {
            $e = one("SELECT * FROM ekskul WHERE id=? FOR UPDATE", [$course]);
            if (!$e) {
                fail(404, "Ekskul tidak ditemukan.");
            }
            // 1. Hapus absensi yang terkait dengan pendaftaran ekskul ini
            query("DELETE a FROM absensi a JOIN pendaftaran p ON p.id=a.pendaftaran_id WHERE p.ekskul_id=?", [$course]);
            // 2. Hapus pengumpulan tugas
            query("DELETE FROM pengumpulan_tugas WHERE ekskul_id=?", [$course]);
            // 3. Hapus lampiran materi dan status baca materi
            query("DELETE lm FROM lampiran_materi lm JOIN materi m ON m.id=lm.materi_id WHERE m.ekskul_id=?", [$course]);
            query("DELETE mb FROM materi_dibaca mb JOIN materi m ON m.id=mb.materi_id WHERE m.ekskul_id=?", [$course]);
            // 4. Hapus materi & tugas
            query("DELETE FROM materi WHERE ekskul_id=?", [$course]);
            query("DELETE FROM tugas WHERE ekskul_id=?", [$course]);
            // 5. Hapus pendaftaran siswa pada ekskul ini
            query("DELETE FROM pendaftaran WHERE ekskul_id=?", [$course]);
            // 6. Hapus jadwal, prestasi, dan pembina
            query("DELETE FROM jadwal_ekskul WHERE ekskul_id=?", [$course]);
            query("DELETE FROM prestasi_ekskul WHERE ekskul_id=?", [$course]);
            query("DELETE FROM pembina_ekskul WHERE ekskul_id=?", [$course]);
            // 7. Hapus pengumuman & aktivitas ekskul
            query("DELETE pb FROM pengumuman_dibaca pb JOIN pengumuman p ON p.id=pb.pengumuman_id WHERE p.ekskul_id=?", [$course]);
            query("DELETE FROM pengumuman WHERE ekskul_id=?", [$course]);
            query("DELETE FROM aktivitas WHERE ekskul_id=?", [$course]);
            // 8. Hapus ekskul utama
            query("DELETE FROM ekskul WHERE id=?", [$course]);
            if (!empty($e["foto"]) && !str_starts_with($e["foto"], "Media/")) {
                remove_file($e["foto"]);
            }
            log_activity($u, null, $y, "Ekskul " . $e["nama"] . " dihapus oleh pembina");
            return ["message" => "Ekskul " . $e["nama"] . " berhasil dihapus."];
        });
    }
    if ($action === "prestasi") {
        query("INSERT INTO prestasi_ekskul(ekskul_id,keterangan,tahun) VALUES(?,?,?)", [
            $course,
            text($d, "keterangan", 5, 255),
            integer($d, "tahun", 2000, 2100),
        ]);
        return ["message" => "Prestasi ditambahkan."];
    }
    fail(400, "Tindakan tidak tersedia.");
});
