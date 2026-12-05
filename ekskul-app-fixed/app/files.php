<?php
function storage_dir(): string
{
    $path = rtrim($GLOBALS["APP_CONFIG"]["upload_dir"] ?? "", "/\\");
    if (!$path) {
        $path = dirname(__DIR__) . "/storage";
    } elseif (!str_starts_with($path, "/") && !str_starts_with($path, "\\") && !preg_match('/^[a-zA-Z]:/', $path)) {
        $path = dirname(__DIR__) . "/" . $path;
    }
    if (!is_dir($path) && !@mkdir($path, 0755, true) && !is_dir($path)) {
        fail(500, "Folder upload tidak dapat dibuat. Periksa izin folder storage atau config/app.php.");
    }
    // Buat .htaccess otomatis untuk melindungi file dari akses langsung via URL browser
    $htaccess = $path . "/.htaccess";
    if (is_dir($path) && !file_exists($htaccess)) {
        if (@file_put_contents($htaccess, "Require all denied\n") === false) {
            fail(500, "Proteksi folder upload tidak dapat dibuat. Periksa izin folder storage.");
        }
    }
    return $path;
}
function upload_file(string $field, bool $imageOnly = false): ?array
{
    $file = $_FILES[$field] ?? null;
    if (!$file || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file["error"] !== UPLOAD_ERR_OK) {
        fail(422, "Unggahan gagal atau melebihi batas upload PHP.");
    }
    if ($file["size"] <= 0 || $file["size"] > $GLOBALS["APP_CONFIG"]["max_upload"]) {
        fail(422, "Ukuran berkas harus lebih dari 0 dan maksimal 5 MB.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    $images = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    $types = $imageOnly
        ? $images
        : $images + ["application/pdf" => "pdf", "text/plain" => "txt", "video/mp4" => "mp4"];
    if (!isset($types[$mime])) {
        fail(
            422,
            $imageOnly
                ? "Gunakan foto JPG, PNG, atau WebP."
                : "Gunakan PDF, TXT, JPG, PNG, WebP, atau MP4.",
        );
    }
    if ($imageOnly && !@getimagesize($file["tmp_name"])) {
        fail(422, "Isi gambar tidak valid.");
    }
    $name = bin2hex(random_bytes(20)) . "." . $types[$mime];
    $target = storage_dir() . "/" . $name;
    if (!move_uploaded_file($file["tmp_name"], $target)) {
        fail(500, "Berkas tidak dapat disimpan. Periksa izin folder upload.");
    }
    @chmod($target, 0600);
    $GLOBALS["PENDING_FILES"][] = $target;
    return [
        "path" => $name,
        "nama" => mb_substr(basename(str_replace("\\", "/", $file["name"])), 0, 255),
        "mime" => $mime,
        "size" => (int) $file["size"],
    ];
}
function valid_link(string $value): bool
{
    return (bool) filter_var($value, FILTER_VALIDATE_URL) &&
        in_array(strtolower(parse_url($value, PHP_URL_SCHEME) ?? ""), ["http", "https"], true);
}
function remove_file(?string $relative): void
{
    if ($relative && preg_match('/^[a-f0-9]{40}\.[a-z0-9]+$/', $relative)) {
        @unlink(storage_dir() . "/" . $relative);
    }
}
function asset_photo(?string $value, string $type, int $id): string
{
    if (!$value) {
        return "Media/hero.jpeg";
    }
    if (preg_match('~^Media/[a-z0-9-]+\.jpeg$~i', $value) && is_file(ROOT . "/" . $value)) {
        return $value;
    }
    return url("download.php?tipe=" . $type . "&id=" . $id);
}
