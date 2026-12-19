# Sistem Informasi Manajemen Absensi Magang

Aplikasi PHP Native + MySQL/MariaDB untuk XAMPP. Butuh PHP 7.4 atau lebih baru (diuji di PHP 8.3).

## Instalasi
1. Letakkan folder project di `C:\xampp\htdocs\` (contoh: `C:\xampp\htdocs\absensi-magang\`).
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin: `http://localhost/phpmyadmin`.
4. Import file `database/schema.sql`.
5. Sesuaikan kredensial database pada `app/config/database.php`.
6. Buat administrator pertama melalui phpMyAdmin. Schema sengaja tidak membuat akun admin otomatis.

Jika database sudah terpasang dari versi lama, jalankan migrasi berurutan melalui phpMyAdmin (tab SQL):
1. `database/migrations/2026_11_student_accounts.sql` (hanya jika belum punya kolom `username`/`password_hash` di tabel `peserta`).
2. `database/migrations/2026_12_perbaikan.sql` - menambah toleransi telat, lokasi check-out, tabel `login_attempts`, dan mengubah relasi agar riwayat absensi tidak ikut terhapus. Aman dijalankan ulang; membutuhkan MariaDB (bawaan XAMPP).

Instalasi baru cukup mengimpor `database/schema.sql` (sudah mencakup semuanya).

Untuk membuat akun pertama:
- Buat hash password kuat di komputer lokal dengan PHP CLI: `php -r "echo password_hash('PASSWORD_PILIHAN_ANDA', PASSWORD_DEFAULT), PHP_EOL;"` (ganti teks di dalam tanda kutip dengan password pilihan Anda).
- Di phpMyAdmin, jalankan `INSERT INTO admins(nama,username,password) VALUES('Administrator','admin','HASH_HASIL_PERINTAH');`.
- Simpan password pilihan Anda untuk login. Database menyimpan hash, bukan password biasa.

## Jalankan
Buka `http://localhost/<nama-folder>/`. Halaman aplikasi dan API berada di dalam folder `public/`; API absensi dipanggil melalui halaman Scan QR setelah administrator login.

Login menggunakan username dan password yang dipilih saat membuat akun pertama.

## Kelola dan pulihkan akun admin
- Setelah login, gunakan menu **Kelola Admin** untuk menambah admin, mengganti password, atau menghapus akun admin lain. Password admin baru harus 12–72 karakter.
- Untuk memulihkan akses saat tidak bisa login, salin `public/admin_recovery.php` ke hosting dan siapkan token rahasia lokal:
  1. Buat token 64 karakter hex di komputer lokal: `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.
  2. Buat file `app/config/admin_recovery_token.php` di hosting dengan isi `<?php return 'TOKEN_64_KARAKTER_ANDA';` (ganti dengan token yang baru dibuat). File token dikecualikan dari Git.
  3. Buka `https://<domain>/<folder>/public/admin_recovery.php`, masukkan token, username admin yang sudah ada, dan password baru minimal 12 karakter.
  4. Token dihapus otomatis setelah reset berhasil. Hapus juga `public/admin_recovery.php` dari hosting segera setelah digunakan. Jika token tidak bisa dihapus otomatis, hapus kedua file secara manual.
- Jangan memasukkan token pemulihan ke URL atau mengunggah file token ke repositori.

## Portal mahasiswa
- Administrator membuat atau mengedit akun peserta dari menu **Data Peserta** dengan mengisi username dan password minimal 8 karakter.
- Peserta masuk melalui `http://localhost/<nama-folder>/public/student_login.php`.
- Dashboard mahasiswa menampilkan profil, QR pribadi, sesi hari ini, dan 30 riwayat absensi terakhir miliknya sendiri. Dashboard admin tetap tersedia melalui halaman login administrator.

## Penting
- Scan QR dan GPS membutuhkan browser yang mendukung kamera/lokasi. Pada localhost, browser modern umumnya mengizinkan akses tersebut.
- Koordinat, radius, tanggal (boleh rentang), jam, dan toleransi telat sesi diatur dari menu **Sesi Absensi**; tombol "Gunakan lokasi saya" mengisi koordinat otomatis. Nilai awal form adalah Bandung (-6.9175, 107.6191).
- Library QR dan grafik disimpan lokal di `public/assets/vendor/`, jadi tidak perlu internet (kecuali font Google, yang punya fallback).
- **Kamera dan GPS di HP hanya jalan lewat HTTPS atau `localhost`.** Membuka `http://192.168.x.x` dari HP akan ditolak browser; gunakan HTTPS atau tunneling.
- Aplikasi ini merupakan starter yang perlu diuji di lingkungan lokal sebelum dipakai operasional. Tambahkan HTTPS, backup, pembatasan akses, dan audit keamanan sebelum deployment publik.

## Aturan absensi
- Check-in dibuka 60 menit sebelum jam mulai sesi dan ditutup saat jam selesai. Terlambat jika lewat jam mulai + toleransi sesi.
- Check-out minimal 30 menit setelah check-in; lokasi check-out disimpan terpisah dari lokasi check-in.
- Peserta atau sesi yang sudah punya riwayat absensi tidak bisa dihapus (ubah status peserta menjadi Nonaktif). QR peserta bisa diganti lewat tombol **Reset QR**.
- Login dikunci 15 menit setelah 8 kali gagal dari IP yang sama.
- Angka-angka di atas dan zona waktu (`Asia/Jakarta`) bisa diubah pada konstanta di bagian atas `app/helpers.php`.
- Setelah dipasang di server sungguhan, ubah `$debug = false` di `app/config/database.php`.

Daftar lengkap perubahan: lihat `CATATAN-PERBAIKAN.md`.
