<?php
declare(strict_types=1);

/* ---- Pengaturan aplikasi (ubah di sini) ---- */
const APP_TIMEZONE = 'Asia/Jakarta';
const EARLY_CHECKIN_MINUTES = 60;   // check-in boleh dimulai X menit sebelum jam mulai sesi
const MIN_CHECKOUT_MINUTES = 30;    // jeda minimal antara check-in dan check-out
const LOGIN_MAX_ATTEMPTS = 8;       // gagal login maksimal per IP
const LOGIN_LOCK_MINUTES = 15;      // lama penguncian setelah melebihi batas

date_default_timezone_set(APP_TIMEZONE);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $url): void {
    header("Location: {$url}");
    exit;
}
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">';
}
function csrf_valid(?string $token): bool {
    return is_string($token) && $token !== '' && hash_equals($_SESSION['_csrf'] ?? '', $token);
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid($_POST['_csrf'] ?? '')) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman.');
    }
}
function flash(string $type, string $message): void {
    $_SESSION['_flash'] = ['type'=>$type, 'message'=>$message];
}
function get_flash(): ?array {
    $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $f;
}
function require_admin(): void {
    if (empty($_SESSION['admin_id'])) redirect('login.php');
}
function require_participant(): void {
    if (empty($_SESSION['participant_id'])) redirect('student_login.php');
}
function log_activity(PDO $pdo, string $activity): void {
    if (empty($_SESSION['admin_id'])) return;
    $q=$pdo->prepare("INSERT INTO aktivitas(admin_id, aktivitas) VALUES(?,?)");
    $q->execute([$_SESSION['admin_id'], $activity]);
}
function active_page(string $page, string $current): string {
    return $page === $current ? 'active' : '';
}

/* ---- Validasi ---- */
function valid_date(string $d): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}
function valid_time(string $t): bool {
    return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $t);
}
function normalize_time(string $t): string {
    return strlen($t) === 5 ? $t.':00' : $t;
}
/** Mencegah formula injection saat CSV dibuka di Excel/Sheets. */
function csv_safe($value): string {
    $s = (string)$value;
    return ($s !== '' && strpos("=+-@\t\r", $s[0]) !== false) ? "'".$s : $s;
}

/* ---- Pembatasan percobaan login (butuh tabel login_attempts) ---- */
function client_ip(): string {
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}
function login_locked(PDO $pdo, string $scope): bool {
    try {
        $q = $pdo->prepare("SELECT COUNT(*) FROM login_attempts WHERE scope=? AND ip=? AND created_at > (NOW() - INTERVAL ".(int)LOGIN_LOCK_MINUTES." MINUTE)");
        $q->execute([$scope, client_ip()]);
        return (int)$q->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
    } catch (Throwable $e) {
        error_log('login_locked: '.$e->getMessage());
        return false; // tabel belum ada: jangan blokir login
    }
}
function login_failed(PDO $pdo, string $scope, string $username): void {
    try {
        $q = $pdo->prepare("INSERT INTO login_attempts(scope,ip,username) VALUES(?,?,?)");
        $q->execute([$scope, client_ip(), substr($username, 0, 50)]);
        $pdo->exec("DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)");
    } catch (Throwable $e) {
        error_log('login_failed: '.$e->getMessage());
    }
}
function login_succeeded(PDO $pdo, string $scope): void {
    try {
        $q = $pdo->prepare("DELETE FROM login_attempts WHERE scope=? AND ip=?");
        $q->execute([$scope, client_ip()]);
    } catch (Throwable $e) {
        error_log('login_succeeded: '.$e->getMessage());
    }
}

/* ---- Ikon SVG (garis, satu set) ---- */
function icon(string $name, int $size = 18): string {
    static $paths = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 3-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c2.2.7 3.5 2.6 3.5 5.7"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v2.5H9zM9 11h6M9 15h4"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'scan'      => '<path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2M4 12h16"/>',
        'file'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'camera'    => '<path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="13" r="3.5"/>',
        'pin'       => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'check'     => '<path d="M4.5 12.5l5 5 10-11"/>',
        'expand'    => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'warning'   => '<path d="M12 3.5 2.5 20h19z"/><path d="M12 10v4.5M12 17.5v.01"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="icon" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
}

/* ---- Tanggal bahasa Indonesia ---- */
function hari_id(int $n, bool $short = false): string {
    $d = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][$n % 7];
    return $short ? substr($d, 0, 3) : $d;
}
function bulan_id(int $n, bool $short = false): string {
    $m = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$n] ?? '';
    return $short ? substr($m, 0, 3) : $m;
}
function tgl_id(string $date, bool $short = false): string {
    $ts = strtotime($date);
    return hari_id((int)date('w', $ts), $short).', '.date('j', $ts).' '.bulan_id((int)date('n', $ts), $short).' '.date('Y', $ts);
}
