# Distribusi ekskul-app-fixed

Baca MULAI-DI-SINI.txt untuk instalasi pada komputer siswa.

# Sistem Informasi Ekstrakurikuler (Ekskul App)
SMK Negeri 5 Telkom Banda Aceh

Aplikasi web sederhana untuk pendaftaran dan manajemen kegiatan ekstrakurikuler sekolah, dibuat menggunakan PHP Native dan MySQLi.

## Fitur Aplikasi

### Role Guru / Pembina
- Login & profil guru
- Membuat dan mengelola data ekskul serta kuota pendaftar
- Mengatur jadwal kegiatan rutin
- Menerima atau menolak pendaftaran siswa
- Membuka dan mengonfirmasi absensi kegiatan
- Upload materi pembelajaran (PDF/link)
- Membuat tugas & melihat pengumpulan tugas siswa
- Membuat pengumuman ekskul

### Role Siswa
- Registrasi akun siswa baru & login
- Melihat daftar ekskul yang tersedia
- Mendaftar ekskul (maksimal 1 ekskul per tahun ajaran)
- Mengisi absensi kehadiran saat jadwal kegiatan berlangsung
- Download materi & mengumpulkan tugas

---

## Kebutuhan Sistem
- Web Server: XAMPP / Laragon (Apache & MySQL)
- PHP versi 8.1 ke atas
- Database: MySQL / MariaDB
- Browser: Google Chrome, Microsoft Edge, Mozilla Firefox

---

## Cara Instalasi & Menjalankan

1. **Letakkan Folder Project**  
   Pindahkan folder `ekskul-app` ke folder web server Anda:
   - Jika pakai **Laragon**: `C:\laragon\www\ekskul-app`
   - Jika pakai **XAMPP**: `C:\xampp\htdocs\ekskul-app`

2. **Import Database**  
   - Buka browser dan buka phpMyAdmin (`http://localhost/phpmyadmin`)
   - Buat database baru bernama `db_ekskul`
   - Klik tab **Import**, lalu pilih file `database/db_ekskul.sql`
   - Klik **Kirim / Import** dan tunggu sampai selesai

3. **Cek Konfigurasi Database**  
   Buka file `config/database.php`, pastikan pengaturan sudah sesuai dengan MySQL lokal Anda:
   ```php
   'host' => '127.0.0.1',
   'port' => 3306,
   'nama' => 'db_ekskul',
   'user' => 'root',
   'password' => '', // kosongkan jika default Laragon/XAMPP
   ```

4. **Buka Aplikasi di Browser**  
   Buka URL berikut:
   ```
   http://localhost/ekskul-app-fixed/
   ```

---

## Akun Demo & Alur Pengujian

### Akun Bawaan:
- **Guru / Pembina**:
  - Username: `guru`
  - Password: `password123`
- **Siswa**:
  - Data akun siswa sengaja **dikosongkan** agar dapat langsung dicoba melalui form **Daftar Akun Siswa** di halaman utama saat presentasi/demo.

### Rekomendasi Skenario Demo:
1. **Login Guru** (`guru` / `password123`) → Buka menu **Jadwal Kegiatan** → Tambah jadwal rutin untuk ekskul **Futsal**.
2. **Buka Jendela Baru (Incognito)** → Buka `http://localhost/ekskul-app-fixed/` → Klik **Daftar Akun Siswa** → Buat akun baru.
3. **Login Siswa** → Pilih ekskul **Futsal** → Ajukan pendaftaran (status awal: *menunggu*).
4. **Di Panel Guru** → Buka menu **Pendaftaran** → Terima pengajuan siswa tersebut.
5. **Di Panel Siswa** → Muat ulang halaman → Materi dan tugas Futsal siap diakses, dan absensi dapat diisi pada hari jadwal latihan.

