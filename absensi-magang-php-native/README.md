# Sistem Informasi Manajemen Absensi Magang

Aplikasi PHP Native + MySQL/MariaDB untuk XAMPP. Butuh PHP 7.4 atau lebih baru (diuji di PHP 8.3).

## Instalasi
1. Letakkan folder project di `C:\xampp\htdocs\` (contoh: `C:\xampp\htdocs\absensi-magang\`).
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin: `http://localhost/phpmyadmin`.
4. Import file `database/schema.sql`.
5. Sesuaikan kredensial database pada `app/config/database.php`.
6. Buat administrator pertama melalui phpMyAdmin dengan SQL berikut (ganti password hash menggunakan langkah di bawah).

Jika database sudah terpasang dari versi lama, jalankan migrasi berurutan melalui phpMyAdmin (tab SQL):
1. `database/migrations/2026_11_student_accounts.sql` (hanya jika belum punya kolom `username`/`password_hash` di tabel `peserta`).
2. `database/migrations/2026_12_perbaikan.sql` - menambah toleransi telat, lokasi check-out, tabel `login_attempts`, dan mengubah relasi agar riwayat absensi tidak ikut terhapus. Aman dijalankan ulang; membutuhkan MariaDB (bawaan XAMPP).

Instalasi baru cukup mengimpor `database/schema.sql` (sudah mencakup semuanya).

Cara termudah membuat hash:
- Buat file sementara `public/hash.php` berisi `<?php echo password_hash('Admin123!', PASSWORD_DEFAULT);`
- Buka `http://localhost/<nama-folder>/public/hash.php`, salin hasil hash.
- Jalankan SQL: `INSERT INTO admins(nama,username,password) VALUES('Administrator','admin','PASTE_HASH_DI_SINI');`
- Hapus `hash.php` setelah selesai.

## Jalankan
Buka `http://localhost/<nama-folder>/`. Halaman aplikasi dan API berada di dalam folder `public/`; API absensi dipanggil melalui halaman Scan QR setelah administrator login.

Login awal: username `admin`, password `Admin123!` (setelah hash dibuat dan SQL dijalankan).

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
