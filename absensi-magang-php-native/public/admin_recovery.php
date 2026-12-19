<?php
require_once __DIR__.'/../app/helpers.php';

header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');

$tokenFile = __DIR__.'/../app/config/admin_recovery_token.php';
if (!is_file($tokenFile)) {
    http_response_code(404);
    exit('Halaman pemulihan tidak aktif.');
}

$recoveryToken = require $tokenFile;
if (!is_string($recoveryToken) || !preg_match('/^[a-f0-9]{64}$/i', $recoveryToken)) {
    http_response_code(404);
    exit('Konfigurasi pemulihan tidak valid.');
}

require_once __DIR__.'/../app/config/database.php';

$error = '';
$success = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedToken = $_POST['recovery_token'] ?? '';
    $usernameValue = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $username = is_string($usernameValue) ? trim($usernameValue) : '';
    $password = is_string($password) ? $password : '';
    $passwordConfirm = is_string($passwordConfirm) ? $passwordConfirm : '';

    if (!is_string($submittedToken) || !hash_equals($recoveryToken, $submittedToken)) {
        usleep(300000);
        http_response_code(403);
        $error = 'Token pemulihan tidak valid.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $error = 'Username admin tidak valid.';
    } elseif (strlen($password) < 12 || strlen($password) > 72 || $password !== $passwordConfirm) {
        $error = 'Password baru harus 12–72 karakter dan kedua kolom harus sama.';
    } else {
        $q = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
        $q->execute([$username]);
        $admin = $q->fetch();

        if (!$admin) {
            $error = 'Akun admin tidak ditemukan.';
        } else {
            $q = $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?');
            $q->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);

            if (unlink($tokenFile)) {
                $success = 'Password berhasil diubah dan token pemulihan sudah dinonaktifkan. Hapus file public/admin_recovery.php dari hosting sekarang.';
            } else {
                error_log('Gagal menghapus token pemulihan admin setelah reset.');
                $success = 'Password berhasil diubah. Demi keamanan, hapus app/config/admin_recovery_token.php dan public/admin_recovery.php dari hosting sekarang.';
            }

            $_SESSION = [];
            session_destroy();
        }
    }
}
?><!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pemulihan Admin</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="card" style="width:min(560px,calc(100% - 32px));margin:6vh auto;padding:26px">
    <h1 style="font-size:22px;margin-top:0">Pemulihan Admin</h1>
    <p class="muted">Gunakan hanya untuk mengganti password admin yang sudah ada. Password baru harus 12–72 karakter.</p>
    <?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
    <?php if ($success): ?>
        <div class="alert"><?=e($success)?></div>
        <p><a class="btn" href="login.php">Ke Login Admin</a></p>
    <?php else: ?>
        <form method="post" autocomplete="off">
            <?=csrf_field()?>
            <label>Token pemulihan</label>
            <input type="password" name="recovery_token" required autocomplete="off">
            <label>Username admin yang akan dipulihkan</label>
            <input name="username" required value="<?=e($username)?>" autocomplete="username">
            <label>Password baru</label>
            <input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password">
            <label>Ulangi password baru</label>
            <input type="password" name="password_confirm" minlength="12" maxlength="72" required autocomplete="new-password">
            <div class="form-actions"><button class="btn">Reset Password</button></div>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
