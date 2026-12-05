<?php
// Helper functions untuk aplikasi

class HttpError extends RuntimeException
{
    public int $status;
    public function __construct(int $status, string $message)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

// Menampilkan error response
function fail(int $status, string $message): never
{
    throw new HttpError($status, $message);
}

// Sanitasi output HTML (mencegah XSS)
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

// Ambil base url project
function base_url(): string
{
    $path = str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/index.php"));
    if (str_ends_with($path, "/api")) {
        $path = substr($path, 0, -4);
    }
    return $path === "/" || $path === "." ? "" : rtrim($path, "/");
}

// Generate url lengkap
function url(string $path): string
{
    return base_url() . "/" . ltrim($path, "/");
}

// Redirect ke path tertentu
function redirect(string $path): never
{
    header("Location: " . url($path));
    exit();
}

function current_user(): ?array
{
    if (empty($_SESSION["user_id"])) {
        return null;
    }
    $user = one(
        "SELECT id,role,nama,username,email,aktif,kelas,jurusan_id,no_hp,nip_nuptk,nis,foto_profil FROM users WHERE id=?",
        [(int) $_SESSION["user_id"]],
    );
    if (!$user || !$user["aktif"] || !in_array($user["role"], ["guru", "siswa"], true)) {
        unset($_SESSION["user_id"]);
        return null;
    }
    return $user;
}
function require_user(?string $role = null): array
{
    $user = current_user();
    if (!$user) {
        fail(401, "Silakan masuk terlebih dahulu.");
    }
    if ($role && $user["role"] !== $role) {
        fail(403, "Halaman atau tindakan ini tidak tersedia untuk akun Anda.");
    }
    return $user;
}
function require_page(string $role): array
{
    try {
        $user = require_user($role);
        return $user;
    } catch (HttpError $e) {
        $user = current_user();
        if ($user) {
            redirect($user["role"] === "guru" ? "guru.php" : "siswa.php");
        }
        redirect($role === "guru" ? "guru-login.php" : "index.php#login");
    }
}
function post_data(): array
{
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        fail(405, "Gunakan metode POST.");
    }
    $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? ($_POST["_csrf"] ?? "");
    if (!is_string($token) || !hash_equals($_SESSION["csrf"], $token)) {
        fail(419, "Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.");
    }
    if (str_contains($_SERVER["CONTENT_TYPE"] ?? "", "application/json")) {
        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            fail(400, "Format data tidak valid.");
        }
        return $data;
    }
    return $_POST;
}
function text(array $data, string $key, int $min = 1, int $max = 191): string
{
    $value = $data[$key] ?? "";
    if (!is_string($value)) {
        fail(422, "Isian " . $key . " tidak valid.");
    }
    $value = trim($value);
    $length = function_exists("mb_strlen") ? mb_strlen($value) : strlen($value);
    if ($length < $min || $length > $max) {
        fail(422, "Isian " . $key . " harus " . $min . "–" . $max . " karakter.");
    }
    return $value;
}
function integer(array $data, string $key, int $min = 1, int $max = PHP_INT_MAX): int
{
    $value = filter_var($data[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value === null || $value < $min || $value > $max) {
        fail(422, "Pilihan " . $key . " tidak valid.");
    }
    return $value;
}
function choice(array $data, string $key, array $options): string
{
    $value = text($data, $key);
    if (!in_array($value, $options, true)) {
        fail(422, "Pilihan " . $key . " tidak tersedia.");
    }
    return $value;
}
function valid_password(array $data, string $key = "password"): string
{
    $value = $data[$key] ?? "";
    if (!is_string($value) || mb_strlen($value) < 8 || strlen($value) > 72) {
        fail(422, "Password minimal 8 karakter dan maksimal 72 byte.");
    }
    return $value;
}
function account_fields(array $data): array
{
    $nama = text($data, "nama", 2, 150);
    $username = text($data, "username", 3, 80);
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $username)) {
        fail(422, "Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda minus.");
    }
    $email = strtolower(text($data, "email", 3, 191));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(422, "Alamat email tidak valid.");
    }
    $password = valid_password($data);
    if ($password !== ($data["konfirmasi_password"] ?? null)) {
        fail(422, "Konfirmasi password belum sama.");
    }
    return [$nama, $username, $email, password_hash($password, PASSWORD_DEFAULT)];
}
function current_year(): array
{
    $id = $GLOBALS["APP_CONFIG"]["tahun_ajaran_id"];
    $year = $id
        ? one("SELECT * FROM tahun_ajaran WHERE id=?", [(int) $id])
        : one(
            "SELECT * FROM tahun_ajaran WHERE CURRENT_DATE BETWEEN tanggal_mulai AND tanggal_selesai ORDER BY tanggal_mulai DESC LIMIT 1",
        );
    $year ??= one("SELECT * FROM tahun_ajaran ORDER BY tanggal_mulai DESC LIMIT 1");
    if (!$year) {
        fail(409, "Tahun ajaran belum tersedia. Lengkapi data master.");
    }
    return $year;
}
function require_open_year(array $year): void
{
    if (date("Y-m-d") < $year["tanggal_mulai"] || date("Y-m-d") > $year["tanggal_selesai"]) {
        fail(409, "Tahun ajaran ini belum berlangsung atau sudah berakhir.");
    }
}
function owns_course(array $user, int $course, int $year): bool
{
    return $user["role"] === "guru" &&
        (bool) one(
            "SELECT 1 FROM pembina_ekskul WHERE guru_id=? AND ekskul_id=? AND tahun_ajaran_id=?",
            [(int) $user["id"], $course, $year],
        );
}
function require_course(array $user, int $course, int $year): void
{
    if (!owns_course($user, $course, $year)) {
        fail(403, "Anda bukan pembina ekskul ini pada tahun ajaran tersebut.");
    }
}
function membership(array $user, int $course, int $year): ?array
{
    return one(
        "SELECT * FROM pendaftaran WHERE siswa_id=? AND ekskul_id=? AND tahun_ajaran_id=? AND status IN ('diterima','mengajukan_keluar')",
        [(int) $user["id"], $course, $year],
    );
}
function can_read_course(array $user, int $course, int $year): bool
{
    return owns_course($user, $course, $year) ||
        ($user["role"] === "siswa" && (bool) membership($user, $course, $year));
}
function log_activity(array $user, ?int $course, int $year, string $message): void
{
    query("INSERT INTO aktivitas(user_id,ekskul_id,tahun_ajaran_id,keterangan) VALUES(?,?,?,?)", [
        (int) $user["id"],
        $course,
        $year,
        mb_substr($message, 0, 255),
    ]);
}
function weekday(): string
{
    return ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"][(int) date("w")];
}
function require_schedule(int $course, int $year): void
{
    if (
        !one("SELECT id FROM jadwal_ekskul WHERE ekskul_id=? AND tahun_ajaran_id=? AND hari=?", [
            $course,
            $year,
            weekday(),
        ])
    ) {
        fail(409, "Hari ini tidak ada jadwal kegiatan ekskul ini.");
    }
}
function api_run(callable $work): never
{
    header("Content-Type: application/json; charset=utf-8");
    try {
        $result = $work();
        $GLOBALS["PENDING_FILES"] = [];
        if (($_SERVER["HTTP_X_FLASH_MESSAGE"] ?? "") === "1" && !empty($result["message"])) {
            $_SESSION["flash"] = $result["message"];
        }
        echo json_encode(
            ["ok" => true, "data" => $result],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );
    } catch (HttpError $e) {
        http_response_code($e->status);
        echo json_encode(["ok" => false, "message" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (mysqli_sql_exception $e) {
        $duplicate = $e->getCode() === 1062;
        http_response_code($duplicate ? 409 : 500);
        if (!$duplicate) {
            error_log((string) $e);
        }
        echo json_encode([
            "ok" => false,
            "message" => $duplicate
                ? "Data sudah digunakan atau catatan sudah ada."
                : "Database tidak dapat memproses permintaan. Periksa log PHP dan konfigurasi.",
        ]);
    } catch (Throwable $e) {
        error_log((string) $e);
        http_response_code(500);
        echo json_encode([
            "ok" => false,
            "message" => "Permintaan belum berhasil diproses. Periksa log PHP.",
        ]);
    }
    exit();
}
