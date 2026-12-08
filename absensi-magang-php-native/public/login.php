<?php
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/config/database.php';
if(!empty($_SESSION['admin_id'])) redirect('dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $username=trim($_POST['username']??''); $password=$_POST['password']??'';
    if(login_locked($pdo,'admin')){
        $error='Terlalu banyak percobaan login. Coba lagi dalam '.LOGIN_LOCK_MINUTES.' menit.';
    } else {
        $q=$pdo->prepare("SELECT id,nama,username,password FROM admins WHERE username=? LIMIT 1"); $q->execute([$username]); $admin=$q->fetch();
        if($admin && password_verify($password,$admin['password'])){
            session_regenerate_id(true); unset($_SESSION['participant_id'],$_SESSION['participant_name']); $_SESSION['admin_id']=$admin['id']; $_SESSION['admin_name']=$admin['nama'];
            login_succeeded($pdo,'admin'); log_activity($pdo,'Login administrator'); redirect('dashboard.php');
        } else { login_failed($pdo,'admin',$username); $error='Username atau password tidak sesuai.'; }
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Administrator</title><link rel="stylesheet" href="assets/css/style.css"></head><body><div class="login-page"><section class="login-hero"><div style="font-size:28px">◆ Absensi Magang</div><h1>Kelola Absensi Magang Lebih Mudah &amp; Efisien</h1><p>Sistem absensi modern dengan QR Code dan validasi lokasi GPS.</p></section><section class="login-box"><form class="login-card" method="post"><h2>Login Administrator</h2><p class="muted">Masuk ke akun Anda untuk melanjutkan.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><?=csrf_field()?><label>Username</label><input name="username" required autocomplete="username" placeholder="Masukkan username"><label>Password</label><input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password"><button class="btn" style="width:100%;margin-top:20px">Masuk</button><p class="login-switch">Mahasiswa? <a href="student_login.php">Masuk ke portal mahasiswa</a></p></form></section></div></body></html>
