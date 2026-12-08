# Catatan Perbaikan

Daftar ini ditulis SEBELUM perbaikan dikerjakan; status diperbarui setelah selesai dan diuji
(PHP 8.3 + MariaDB 10.11 + jsdom: migrasi 2x, API, login/logout, CSV, portal mahasiswa, app.js).

Catatan teknis: tanda [x] berarti sudah dikerjakan dan lolos tes di atas. Belum diuji di perangkat HP sungguhan
(kamera/GPS butuh browser nyata).

## A. Bug
| # | Masalah | File | Status |
|---|---------|------|--------|
| A1 | Tombol Hapus macet "Memproses..." saat klik Batal pada konfirmasi | assets/js/app.js | [x] |
| A2 | Tombol "Tampilkan" Laporan macet setelah Export CSV | app.js, laporan.php | [x] |
| A3 | Zona waktu PHP/MySQL belum diatur (jam check-in & status terlambat bisa salah) | helpers.php, database.php | [x] |
| A4 | Tombol "Lihat QR" rusak/XSS untuk nama yang mengandung apostrof (') | peserta.php | [x] |
| A5 | Portal mahasiswa tidak punya riwayat absensi (README menjanjikan) | student_dashboard.php | [x] |
| A6 | Pesan flash tidak tampil di halaman login mahasiswa | student_login.php | [x] |
| A7 | `$_POST['id']` tanpa pengecekan (warning) | peserta.php, sesi.php | [x] |

## B. Logika absensi
| # | Masalah | Status |
|---|---------|--------|
| B1 | Check-in diizinkan di luar jam sesi; sesi dipilih berdasarkan tanggal saja, bukan jam | [x] |
| B2 | Tidak ada toleransi keterlambatan (kolom baru `toleransi_menit`) | [x] |
| B3 | Check-out bisa terjadi beberapa detik setelah check-in (jeda minimal) | [x] |
| B4 | Check-out menimpa koordinat check-in (kolom baru `checkout_latitude/longitude`) | [x] |
| B5 | Pesan error SQL bocor ke klien; race double-scan | [x] |
| B6 | Validasi rentang latitude/longitude | [x] |
| B7 | API absensi belum memakai token CSRF | [x] |

## C. Data & keamanan
| # | Masalah | Status |
|---|---------|--------|
| C1 | Hapus sesi/peserta ikut menghapus riwayat (CASCADE) -> diblokir bila punya absensi; FK jadi RESTRICT | [x] |
| C2 | Koordinat sesi tidak bisa diatur dari UI; sesi hanya 1 hari; tanpa validasi jam/tanggal | [x] |
| C3 | Tidak ada pembatasan percobaan login (tabel `login_attempts`) | [x] |
| C4 | Cookie sesi tanpa httponly/samesite/strict mode | [x] |
| C5 | QR token tidak bisa di-regenerate (tombol Reset QR) | [x] |
| C6 | CSV rentan formula injection & tanpa BOM UTF-8; validasi tanggal laporan | [x] |
| C7 | Logout lewat GET -> POST + CSRF | [x] |

## D. Deployment & dokumentasi
| # | Masalah | Status |
|---|---------|--------|
| D1 | `: never` mewajibkan PHP 8.1 -> diganti agar jalan di PHP 7.4+ | [x] |
| D2 | Library CDN tanpa versi -> disimpan lokal di assets/vendor (html5-qrcode 2.3.8, chart.js 4.4.1, qrcodejs 1.0.0; jalan offline) | [x] |
| D3 | Catatan HTTPS untuk kamera/GPS di HP; migrasi baru; README diperbarui | [x] |

## Di luar cakupan (perlu keputusan Anda)
- Status izin/sakit/alpa dan rekap per peserta.
- Lokasi yang divalidasi tetap lokasi perangkat admin yang memindai.

## E. Perbaikan tampilan halaman Scan QR (tahap 2)
| # | Masalah | Status |
|---|---------|--------|
| E1 | Tombol/teks kamera bawaan library (Inggris, link hitam bergaris) -> UI sendiri berbahasa Indonesia, kamera menyala otomatis, tombol Aktifkan/Matikan, pilihan kamera bila lebih dari satu | [x] |
| E2 | Titik status selalu hijau -> kuning (menunggu), hijau (siap), merah (gagal); lokasi diperiksa saat halaman dibuka + tombol "Periksa lokasi" | [x] |
| E3 | Kartu sesi kosong -> peringatan jelas + tombol "Buat sesi sekarang"/"Atur sesi", lencana Belum dibuka / Sedang dibuka / Sudah ditutup | [x] |
| E4 | Ikon menu karakter Unicode tidak seragam -> satu set ikon SVG garis (fungsi `icon()` di helpers.php) | [x] |
| E5 | Kolom kanan timpang -> isi dirapikan dan rata atas | [x] |
Catatan: sidebar yang tampak terpotong di screenshot ternyata hanya terpotong saat tangkapan layar; tampilan penuh sudah normal.

## F. Perbaikan desain portal mahasiswa (tahap 3)
| # | Masalah | Status |
|---|---------|--------|
| F1 | Di HP: header navy + 5 tombol menu memakan satu layar, QR baru terlihat setelah menggulir ±520px -> app bar ringkas + navigasi bawah, QR langsung di layar pertama | [x] |
| F2 | Tidak ada "status hari ini" yang jelas -> kartu utama: Belum absen / Hadir / Terlambat / Selesai, jam check-in & check-out, pesan arahan, dan status sesi | [x] |
| F3 | QR kecil sulit dipindai dari layar HP -> tombol "Perbesar QR" layar penuh | [x] |
| F4 | Tiga kartu statistik besar bertumpuk -> ringkasan 3 angka (hadir, terlambat bulan ini, total) dalam satu baris | [x] |
| F5 | Tabel riwayat terpotong di HP -> daftar kartu (tanggal, hari, sesi, jam, status); tanda "tanpa check-out" bila lupa | [x] |
| F6 | Banyak lencana teks & ikon Unicode ganda -> dibersihkan, ikon SVG | [x] |
| F7 | Desktop: kolom tidak seimbang, ruang kosong besar -> dua kolom rapi | [x] |
| F8 | Tanggal masih format teknis -> bahasa Indonesia (Minggu, 6 Desember 2026) | [x] |
| F9 | Login mahasiswa di HP tanpa nama aplikasi -> merek kecil di atas form | [x] |
Diuji di browser (Chromium) pada lebar 390, 820, dan 1400 px untuk keempat status absensi; tanpa overflow horizontal dan tanpa error JS.
