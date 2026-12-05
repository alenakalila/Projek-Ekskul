<?php
require __DIR__ . "/../app/init.php";
api_run(function () {
    require_user("guru");
    $d = post_data();
    $type = choice($d, "jenis", ["kategori", "jurusan", "tahun"]);
    if ($type === "tahun") {
        $name = text($d, "nama", 9, 9);
        $start = text($d, "tanggal_mulai", 10, 10);
        $end = text($d, "tanggal_selesai", 10, 10);
        foreach ([$start, $end] as $date) {
            $dt = DateTimeImmutable::createFromFormat("!Y-m-d", $date);
            if (!$dt || $dt->format("Y-m-d") !== $date) {
                fail(422, "Tanggal tahun ajaran tidak valid.");
            }
        }
        if (!preg_match('/^\d{4}\/\d{4}$/', $name) || $end < $start) {
            fail(422, "Nama atau rentang tahun ajaran tidak valid.");
        }
        if (
            one("SELECT id FROM tahun_ajaran WHERE tanggal_mulai<=? AND tanggal_selesai>=?", [
                $end,
                $start,
            ])
        ) {
            fail(409, "Rentang tahun ajaran bertumpang tindih.");
        }
        query("INSERT INTO tahun_ajaran(nama,tanggal_mulai,tanggal_selesai) VALUES(?,?,?)", [
            $name,
            $start,
            $end,
        ]);
    } else {
        $code = text($d, "kode", 1, 20);
        $name = text($d, "nama", 2, $type === "kategori" ? 100 : 120);
        // Nama tabel berasal dari whitelist, bukan teks bebas dari pengguna.
        $table = $type === "kategori" ? "kategori_ekskul" : "jurusan";
        query("INSERT INTO $table(kode,nama) VALUES(?,?)", [$code, $name]);
    }
    return ["message" => "Data master ditambahkan."];
});
