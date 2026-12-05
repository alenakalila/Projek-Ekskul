<?php
// Inisialisasi Aplikasi

define("ROOT", dirname(__DIR__));
$APP_CONFIG = require ROOT . "/config/app.php";
date_default_timezone_set($APP_CONFIG["timezone"]);

ini_set("display_errors", "0");
ini_set("log_errors", "1");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");
header("X-Frame-Options: SAMEORIGIN");
header("Cache-Control: no-store");

// Mulai session login
session_name("ekskul_session");
ini_set("session.use_strict_mode", "1");
session_set_cookie_params([
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "path" => "/",
]);
session_start();

// Cek timeout session
if (!empty($_SESSION["seen"]) && time() - $_SESSION["seen"] > $APP_CONFIG["session_minutes"] * 60) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION["seen"] = time();

// Token CSRF untuk keamanan form
$_SESSION["csrf"] ??= bin2hex(random_bytes(32));

require __DIR__ . "/db.php";
require __DIR__ . "/helpers.php";
require __DIR__ . "/files.php";
require __DIR__ . "/data.php";

// Hapus file temporary jika proses gagal
$PENDING_FILES = [];
register_shutdown_function(function () {
    foreach ($GLOBALS["PENDING_FILES"] ?? [] as $path) {
        if (is_file($path)) {
            @unlink($path);
        }
    }
});
