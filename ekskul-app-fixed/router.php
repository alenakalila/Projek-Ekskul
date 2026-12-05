<?php
// Hanya untuk php -S. Apache/XAMPP memakai .htaccess dan file PHP langsung.
$path = rawurldecode(parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH) ?? "/");
if (
    preg_match('~(?:^|/)(?:app|config|database|alat|tests|storage|\.\.?)(?:/|$)~', $path) ||
    preg_match('~\.(?:md|sql|json|ini|log)$~i', $path)
) {
    http_response_code(403);
    echo "Akses langsung tidak diizinkan.";
    return true;
}
if ($path === "/") {
    require __DIR__ . "/index.php";
    return true;
}
return false;
