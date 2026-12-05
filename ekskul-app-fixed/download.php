<?php
// Handler untuk download dan preview berkas
require __DIR__ . "/app/init.php";
try {
    $type = choice($_GET, "tipe", ["materi", "tugas", "foto_ekskul", "profil"]);
    $id = integer($_GET, "id");
    $name = "berkas";
    $mime = "application/octet-stream";
    $inline = false;
    $location = null;
    if ($type === "foto_ekskul") {
        $row = one("SELECT foto FROM ekskul WHERE id=?", [$id]);
        if (!$row) {
            fail(404, "Foto tidak ditemukan.");
        }
        $location = $row["foto"];
        $inline = true;
    } else {
        $u = require_user();
        if ($type === "profil") {
            if ($id !== (int) $u["id"]) {
                fail(403, "Foto profil bukan milik Anda.");
            }
            $location = $u["foto_profil"];
            $inline = true;
        } elseif ($type === "materi") {
            $row = one(
                "SELECT l.*,m.ekskul_id,m.tahun_ajaran_id,m.status,m.guru_id FROM lampiran_materi l JOIN materi m ON m.id=l.materi_id WHERE l.id=?",
                [$id],
            );
            if (
                !$row ||
                !can_read_course($u, (int) $row["ekskul_id"], (int) $row["tahun_ajaran_id"]) ||
                ($u["role"] === "siswa" && $row["status"] !== "terbit")
            ) {
                fail(403, "Anda tidak memiliki akses ke lampiran ini.");
            }
            $location = $row["lokasi"];
            $name = $row["nama"];
            $mime = $row["mime_type"] ?: $mime;
            if (valid_link($location)) {
                header("Location: " . $location);
                exit();
            }
        } else {
            $row = one(
                "SELECT pt.*,p.siswa_id FROM pengumpulan_tugas pt JOIN pendaftaran p ON p.id=pt.pendaftaran_id WHERE pt.id=?",
                [$id],
            );
            if (
                !$row ||
                !(
                    ($u["role"] === "siswa" && (int) $row["siswa_id"] === (int) $u["id"]) ||
                    owns_course($u, (int) $row["ekskul_id"], (int) $row["tahun_ajaran_id"])
                )
            ) {
                fail(403, "Jawaban tugas tidak dapat diakses.");
            }
            $location = $row["lokasi_berkas"];
            $name = $row["nama_berkas"] ?: "jawaban";
        }
    }
    if (!$location || !preg_match('/^[a-f0-9]{40}\.[a-z0-9]+$/', $location)) {
        fail(404, "Berkas belum tersedia.");
    }
    $path = storage_dir() . "/" . $location;
    if (!is_file($path)) {
        fail(404, "Berkas tidak ditemukan pada server.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if ($inline && !in_array($mime, ["image/jpeg", "image/png", "image/webp"], true)) {
        fail(404, "Foto tidak valid.");
    }
    session_write_close();
    header("Content-Type: " . $mime);
    header("Content-Length: " . filesize($path));
    header(
        "Content-Disposition: " .
            ($inline ? "inline" : "attachment") .
            "; filename*=UTF-8''" .
            rawurlencode($name),
    );
    readfile($path);
} catch (HttpError $e) {
    http_response_code($e->status);
    header("Content-Type: text/plain; charset=utf-8");
    echo $e->getMessage();
} catch (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo "Berkas tidak dapat dibuka.";
}
