<?php
// Query baca dipisahkan dari query perubahan agar alur mudah ditelusuri.
function course_scope(array $user, string $alias): string
{
    // $alias hanya diberikan oleh kode PHP di bawah, tidak pernah dari request.
    return $user["role"] === "guru"
        ? "EXISTS(SELECT 1 FROM pembina_ekskul pe WHERE pe.guru_id=? AND pe.ekskul_id=$alias.ekskul_id AND pe.tahun_ajaran_id=$alias.tahun_ajaran_id)"
        : "EXISTS(SELECT 1 FROM pendaftaran p WHERE p.siswa_id=? AND p.ekskul_id=$alias.ekskul_id AND p.tahun_ajaran_id=$alias.tahun_ajaran_id AND p.status IN ('diterima', 'mengajukan_keluar'))";
}
function bootstrap_data(?array $user): array
{
    $year = current_year();
    $yearId = (int) $year["id"];
    $uid = (int) ($user["id"] ?? 0);
    $data = [
        "base" => base_url(),
        "csrf" => $_SESSION["csrf"],
        "user" => $user,
        "flash" => $_SESSION["flash"] ?? null,
        "today" => date("Y-m-d"),
        "weekday" => weekday(),
        "now" => date(DATE_ATOM),
        "year" => $year,
        "categories" => rows("SELECT * FROM kategori_ekskul ORDER BY id"),
        "jurusan" => rows("SELECT * FROM jurusan ORDER BY nama"),
        "years" => rows("SELECT * FROM tahun_ajaran ORDER BY tanggal_mulai DESC"),
        "courses" => [],
        "materials" => [],
        "tasks" => [],
        "announcements" => [],
        "registration" => null,
        "attendance" => [],
        "members" => [],
        "requests" => [],
        "submissions" => [],
        "activities" => [],
        "readMaterials" => [],
        "teachers" => [],
    ];
    unset($_SESSION["flash"]);
    $courses = rows(
        "SELECT e.*,k.kode AS kat,q.terisi,q.jumlah_anggota,q.sisa_kuota
        FROM ekskul e JOIN kategori_ekskul k ON k.id=e.kategori_id
        JOIN v_kuota_ekskul q ON q.ekskul_id=e.id AND q.tahun_ajaran_id=?
        WHERE e.aktif=1 OR EXISTS(SELECT 1 FROM pembina_ekskul pe WHERE pe.ekskul_id=e.id AND pe.guru_id=? AND pe.tahun_ajaran_id=?)
          OR EXISTS(SELECT 1 FROM pendaftaran p WHERE p.ekskul_id=e.id AND p.siswa_id=? AND p.tahun_ajaran_id=? AND p.status IN ('diterima', 'mengajukan_keluar'))
        ORDER BY e.nama",
        [$yearId, $uid, $yearId, $uid, $yearId],
    );
    $schedules = rows(
        'SELECT * FROM jadwal_ekskul WHERE tahun_ajaran_id=? ORDER BY FIELD(hari,\'Senin\',\'Selasa\',\'Rabu\',\'Kamis\',\'Jumat\',\'Sabtu\',\'Minggu\'),jam_mulai',
        [$yearId],
    );
    $mentors = rows(
        "SELECT pe.*,u.nama FROM pembina_ekskul pe JOIN users u ON u.id=pe.guru_id WHERE pe.tahun_ajaran_id=?",
        [$yearId],
    );
    $achievements = rows("SELECT * FROM prestasi_ekskul ORDER BY id");
    foreach ($courses as $e) {
        $id = (int) $e["id"];
        $schedule = array_values(array_filter($schedules, fn($j) => (int) $j["ekskul_id"] === $id));
        $assigned = array_values(array_filter($mentors, fn($j) => (int) $j["ekskul_id"] === $id));
        $first = $schedule[0] ?? null;
        $data["courses"][] = [
            "id" => $e["kode"],
            "dbid" => $id,
            "n" => $e["nama"],
            "kat" => $e["kat"],
            "kategori_id" => (int) $e["kategori_id"],
            "tipe" => $e["tipe"],
            "c" => $e["warna"],
            "foto" => asset_photo($e["foto"], "foto_ekskul", $id),
            "populer" => (bool) $e["populer"],
            "aktif" => (bool) $e["aktif"],
            "kuota" => (int) $e["kuota"],
            "terisi" => (int) $e["terisi"],
            "anggota" => (int) $e["jumlah_anggota"],
            "sisa" => (int) $e["sisa_kuota"],
            "desk" => $e["deskripsi"],
            "hari" => $first["hari"] ?? "Belum dijadwalkan",
            "jam" => $first
                ? substr($first["jam_mulai"], 0, 5) . " – " . substr($first["jam_selesai"], 0, 5)
                : "—",
            "tempat" => $first["tempat"] ?? "Belum ditetapkan",
            "jadwal" => $schedule,
            "pembina" => $assigned
                ? implode(", ", array_column($assigned, "nama"))
                : "Pembina belum ditetapkan",
            "pembina_ids" => array_map(fn($v) => (int) $v["guru_id"], $assigned),
            "prestasi" => array_values(
                array_map(
                    fn($v) => $v["keterangan"],
                    array_filter($achievements, fn($v) => (int) $v["ekskul_id"] === $id),
                ),
            ),
        ];
    }
    $newsScope = "";
    $newsParams = [$yearId];
    if ($user) {
        $newsScope = " AND (n.ekskul_id IS NULL OR " . course_scope($user, "n") . ")";
        $newsParams[] = $uid;
    } else {
        $newsScope = " AND n.ekskul_id IS NULL";
    }
    $news = rows(
        "SELECT n.*,u.nama AS penulis FROM pengumuman n LEFT JOIN users u ON u.id=n.penulis_id
        WHERE n.tahun_ajaran_id=? AND (n.status='terbit'" .
            ($user && $user["role"] === "guru" ? " OR n.penulis_id=" . $uid : "") .
            ") $newsScope ORDER BY n.published_at DESC,n.id DESC",
        $newsParams,
    );
    $readNews = $user
        ? array_column(
            rows("SELECT pengumuman_id FROM pengumuman_dibaca WHERE user_id=?", [$uid]),
            "pengumuman_id",
        )
        : [];
    foreach ($news as $n) {
        $data["announcements"][] = $n + ["read" => in_array($n["id"], $readNews)];
    }
    if (!$user) {
        return $data;
    }
    $data["user"]["jurusan"] =
        one("SELECT nama FROM jurusan WHERE id=?", [(int) $user["jurusan_id"]])["nama"] ?? "";
    $data["user"]["foto"] = !empty($user["foto_profil"])
        ? url("download.php?tipe=profil&id=" . $uid)
        : null;
    $scope = course_scope($user, "m");
    $materials = rows(
        "SELECT m.*,e.kode AS ek,u.nama AS penulis FROM materi m JOIN ekskul e ON e.id=m.ekskul_id
        LEFT JOIN users u ON u.id=m.guru_id WHERE m.tahun_ajaran_id=? AND $scope" .
            ($user["role"] === "siswa" ? " AND m.status='terbit'" : "") .
            " ORDER BY m.published_at DESC,m.id DESC",
        [$yearId, $uid],
    );
    foreach ($materials as $m) {
        $m["lampiran"] = rows(
            "SELECT id,nama,mime_type,ukuran_byte FROM lampiran_materi WHERE materi_id=?",
            [(int) $m["id"]],
        );
        foreach ($m["lampiran"] as &$a) {
            $a["url"] = url("download.php?tipe=materi&id=" . $a["id"]);
        }
        unset($a);
        $data["materials"][] = $m;
    }
    $scope = course_scope($user, "t");
    $data["tasks"] = rows(
        "SELECT t.*,e.kode AS ek FROM tugas t JOIN ekskul e ON e.id=t.ekskul_id WHERE t.tahun_ajaran_id=? AND $scope" .
            ($user["role"] === "siswa" ? " AND t.status IN ('terbit','ditutup')" : "") .
            " ORDER BY t.tenggat",
        [$yearId, $uid],
    );
    $data["readMaterials"] = array_map(
        "intval",
        array_column(
            rows("SELECT materi_id FROM materi_dibaca WHERE siswa_id=?", [$uid]),
            "materi_id",
        ),
    );
    $data["registration"] =
        $user["role"] === "siswa"
            ? one(
                "SELECT p.*,e.kode AS ek,e.nama AS ekskul FROM pendaftaran p JOIN ekskul e ON e.id=p.ekskul_id WHERE p.siswa_id=? AND p.tahun_ajaran_id=? ORDER BY (p.status IN ('menunggu','diterima','mengajukan_keluar')) DESC, p.id DESC LIMIT 1",
                [$uid, $yearId],
            )
            : null;
    $scope = course_scope($user, "p");
    $data["attendance"] = rows(
        "SELECT a.*,p.siswa_id,p.ekskul_id,e.kode AS ek,u.nama,u.kelas FROM absensi a
        JOIN pendaftaran p ON p.id=a.pendaftaran_id JOIN ekskul e ON e.id=p.ekskul_id JOIN users u ON u.id=p.siswa_id
        WHERE p.tahun_ajaran_id=? AND $scope" .
            ($user["role"] === "siswa" ? " AND p.siswa_id=" . $uid : "") .
            " ORDER BY a.tanggal DESC,a.id DESC",
        [$yearId, $uid],
    );
    $data["submissions"] = rows(
        "SELECT pt.id,pt.tugas_id,pt.pendaftaran_id,pt.catatan,pt.nama_berkas,pt.dikumpulkan_pada,
        (pt.lokasi_berkas IS NOT NULL) AS has_file,p.siswa_id,u.nama AS siswa,t.judul,e.nama AS ekskul
        FROM pengumpulan_tugas pt JOIN pendaftaran p ON p.id=pt.pendaftaran_id JOIN users u ON u.id=p.siswa_id
        JOIN tugas t ON t.id=pt.tugas_id JOIN ekskul e ON e.id=p.ekskul_id WHERE p.tahun_ajaran_id=? AND $scope" .
            ($user["role"] === "siswa" ? " AND p.siswa_id=" . $uid : "") .
            " ORDER BY pt.dikumpulkan_pada DESC",
        [$yearId, $uid],
    );
    foreach ($data["submissions"] as &$item) {
        $item["url"] = $item["has_file"] ? url("download.php?tipe=tugas&id=" . $item["id"]) : null;
    }
    unset($item);
    if ($user["role"] === "guru") {
        $data["teachers"] = rows(
            "SELECT id,nama FROM users WHERE role='guru' AND aktif=1 ORDER BY nama",
        );
        $data["renewableCourses"] = rows(
            "SELECT e.id,e.nama FROM ekskul e WHERE EXISTS(SELECT 1 FROM pembina_ekskul pe JOIN tahun_ajaran ta ON ta.id=pe.tahun_ajaran_id WHERE pe.ekskul_id=e.id AND pe.guru_id=? AND ta.tanggal_mulai<?) AND NOT EXISTS(SELECT 1 FROM pembina_ekskul pe WHERE pe.ekskul_id=e.id AND pe.guru_id=? AND pe.tahun_ajaran_id=?)",
            [$uid, $year["tanggal_mulai"], $uid, $yearId],
        );
        $data["requests"] = rows(
            "SELECT p.*,u.nama,u.kelas,u.no_hp,j.nama AS jurusan,e.kode AS ek,e.nama AS ekskul FROM pendaftaran p
            JOIN users u ON u.id=p.siswa_id LEFT JOIN jurusan j ON j.id=u.jurusan_id JOIN ekskul e ON e.id=p.ekskul_id
            WHERE p.tahun_ajaran_id=? AND $scope ORDER BY p.created_at DESC",
            [$yearId, $uid],
        );
        $data["members"] = array_values(
            array_filter($data["requests"], fn($r) => in_array($r["status"], ["diterima", "mengajukan_keluar"])),
        );
    }
    $data["activities"] = rows(
        'SELECT a.*,u.nama FROM aktivitas a JOIN users u ON u.id=a.user_id WHERE a.tahun_ajaran_id=? AND
        (a.user_id=? OR EXISTS(SELECT 1 FROM pembina_ekskul pe WHERE pe.guru_id=? AND pe.ekskul_id=a.ekskul_id AND pe.tahun_ajaran_id=a.tahun_ajaran_id))
        ORDER BY a.created_at DESC,a.id DESC LIMIT 12',
        [$yearId, $uid, $user["role"] === "guru" ? $uid : 0],
    );
    return $data;
}

function render_template(string $name, ?array $user): void
{
    $payload = bootstrap_data($user);
    $html = file_get_contents(ROOT . "/app/templates/" . $name . ".html");
    $json = json_encode(
        $payload,
        JSON_HEX_TAG |
            JSON_HEX_AMP |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_UNESCAPED_UNICODE |
            JSON_INVALID_UTF8_SUBSTITUTE,
    );
    echo str_replace("<!-- SERVER_DATA -->", "<script>window.BOOT=" . $json . ";</script>", $html);
}
