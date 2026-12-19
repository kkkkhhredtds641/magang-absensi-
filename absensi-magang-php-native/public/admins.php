<?php
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/config/database.php';
require_admin();

$pageTitle = 'Kelola Admin';
$currentPage = 'admins';
$currentAdminId = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $actionValue = $_POST['action'] ?? '';
    $action = is_string($actionValue) ? $actionValue : '';

    if ($action === 'create') {
        $nameValue = $_POST['nama'] ?? '';
        $usernameValue = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        $name = is_string($nameValue) ? trim($nameValue) : '';
        $username = is_string($usernameValue) ? trim($usernameValue) : '';
        $password = is_string($password) ? $password : '';
        $passwordConfirm = is_string($passwordConfirm) ? $passwordConfirm : '';

        if ($name === '' || strlen($name) > 100 || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
            flash('error', 'Nama wajib diisi dan username harus 3–50 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).');
            redirect('admins.php');
        }
        if (strlen($password) < 12 || strlen($password) > 72 || $password !== $passwordConfirm) {
            flash('error', 'Password admin harus 12–72 karakter dan kedua kolom harus sama.');
            redirect('admins.php');
        }

        $q = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
        $q->execute([$username]);
        if ($q->fetch()) {
            flash('error', 'Username sudah digunakan.');
            redirect('admins.php');
        }

        $q = $pdo->prepare('INSERT INTO admins (nama, username, password) VALUES (?, ?, ?)');
        $q->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
        log_activity($pdo, "Menambahkan admin {$username}");
        flash('success', 'Akun admin berhasil dibuat.');
        redirect('admins.php');
    }

    if ($action === 'reset_password') {
        $idValue = $_POST['id'] ?? '';
        $id = is_scalar($idValue) ? (int)$idValue : 0;
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        $password = is_string($password) ? $password : '';
        $passwordConfirm = is_string($passwordConfirm) ? $passwordConfirm : '';

        if (strlen($password) < 12 || strlen($password) > 72 || $password !== $passwordConfirm) {
            flash('error', 'Password admin harus 12–72 karakter dan kedua kolom harus sama.');
            redirect('admins.php');
        }

        $q = $pdo->prepare('SELECT username FROM admins WHERE id = ? LIMIT 1');
        $q->execute([$id]);
        $admin = $q->fetch();
        if (!$admin) {
            flash('error', 'Akun admin tidak ditemukan.');
            redirect('admins.php');
        }

        $q = $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?');
        $q->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
        log_activity($pdo, "Mengganti password admin {$admin['username']}");
        flash('success', 'Password admin berhasil diperbarui.');
        redirect('admins.php');
    }

    if ($action === 'delete') {
        $idValue = $_POST['id'] ?? '';
        $id = is_scalar($idValue) ? (int)$idValue : 0;
        if ($id === $currentAdminId) {
            flash('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
            redirect('admins.php');
        }

        $pdo->beginTransaction();
        $rows = $pdo->query('SELECT id FROM admins FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
        if (count($rows) <= 1) {
            $pdo->rollBack();
            flash('error', 'Admin terakhir tidak dapat dihapus.');
            redirect('admins.php');
        }

        $q = $pdo->prepare('SELECT username FROM admins WHERE id = ? LIMIT 1');
        $q->execute([$id]);
        $admin = $q->fetch();
        if (!$admin) {
            $pdo->rollBack();
            flash('error', 'Akun admin tidak ditemukan.');
            redirect('admins.php');
        }

        $q = $pdo->prepare('DELETE FROM admins WHERE id = ?');
        $q->execute([$id]);
        $pdo->commit();
        log_activity($pdo, "Menghapus admin {$admin['username']}");
        flash('success', 'Akun admin berhasil dihapus.');
        redirect('admins.php');
    }

    flash('error', 'Aksi admin tidak dikenal.');
    redirect('admins.php');
}

$admins = $pdo->query('SELECT id, nama, username, created_at FROM admins ORDER BY id')->fetchAll();
require 'partials/header.php';
?>
<div class="grid-2">
    <section class="card">
        <div class="toolbar"><b>Daftar Admin</b></div>
        <p class="muted">Admin memiliki akses penuh untuk mengelola aplikasi.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Username</th><th>Dibuat</th><th>Kelola</th></tr></thead>
                <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?=e($admin['nama'])?><?=$currentAdminId === (int)$admin['id']?' <span class="badge">Anda</span>':''?></td>
                        <td><?=e($admin['username'])?></td>
                        <td><?=e($admin['created_at'])?></td>
                        <td>
                            <form method="post" style="display:grid;gap:6px;min-width:190px">
                                <?=csrf_field()?>
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="id" value="<?=e($admin['id'])?>">
                                <input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password" placeholder="Password baru (12–72 karakter)">
                                <input type="password" name="password_confirm" minlength="12" maxlength="72" required autocomplete="new-password" placeholder="Ulangi password">
                                <button class="btn secondary small">Ganti Password</button>
                            </form>
                            <?php if ($currentAdminId !== (int)$admin['id']): ?>
                                <form method="post" class="inline-form" onsubmit="return confirm('Hapus akun admin ini?')">
                                    <?=csrf_field()?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?=e($admin['id'])?>">
                                    <button class="btn danger small" style="margin-top:6px">Hapus Admin</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$admins): ?><tr><td colspan="4">Belum ada akun admin.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="card">
        <b>Tambah Admin</b>
        <form method="post">
            <?=csrf_field()?>
            <input type="hidden" name="action" value="create">
            <label>Nama</label>
            <input name="nama" maxlength="100" required autocomplete="off">
            <label>Username</label>
            <input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required autocomplete="off">
            <label>Password (12–72 karakter)</label>
            <input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password">
            <label>Ulangi password</label>
            <input type="password" name="password_confirm" minlength="12" maxlength="72" required autocomplete="new-password">
            <div class="form-actions"><button class="btn">Buat Admin</button></div>
        </form>
    </section>
</div>
<?php require 'partials/footer.php'; ?>
