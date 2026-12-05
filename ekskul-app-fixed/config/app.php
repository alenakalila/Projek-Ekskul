<?php
// Konfigurasi Umum Aplikasi
return [
    "nama_sekolah" => "SMK Negeri 5 Telkom Banda Aceh",
    "timezone" => "Asia/Jakarta",
    // Folder penyimpanan upload (materi / tugas)
    // Relatif terhadap folder aplikasi, tetap valid setelah ZIP dipindahkan.
    "upload_dir" => "storage",
    "max_upload" => 5 * 1024 * 1024, // Maksimal upload 5MB
    "session_minutes" => 120, // Timeout session 2 jam
    "tahun_ajaran_id" => null,
    "setup_remote" => false,
    "setup_key" => "376638A89F88F9EB9A7D9D4A",
];
