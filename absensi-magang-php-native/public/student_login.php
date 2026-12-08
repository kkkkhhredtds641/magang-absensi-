<?php
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/config/database.php';
if(!empty($_SESSION['participant_id']))redirect('student_dashboard.php');
$error='';
$flashMessage=get_flash();
if($flashMessage&&$flashMessage['type']==='error')$error=$flashMessage['message'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $username=trim($_POST['username']??'');
    $password=$_POST['password']??'';
    if(login_locked($pdo,'peserta')){
        $error='Terlalu banyak percobaan login. Coba lagi dalam '.LOGIN_LOCK_MINUTES.' menit.';
    } else {
        $q=$pdo->prepare("SELECT id,nama,username,password_hash FROM peserta WHERE username=? AND status='aktif' LIMIT 1");
        $q->execute([$username]);
        $participant=$q->fetch();
        if($participant&&!empty($participant['password_hash'])&&password_verify($password,$participant['password_hash'])){
            session_regenerate_id(true);
            $_SESSION=[];
            $_SESSION['participant_id']=$participant['id'];
            $_SESSION['participant_name']=$participant['nama'];
            login_succeeded($pdo,'peserta');
            redirect('student_dashboard.php');
        }
        login_failed($pdo,'peserta',$username);
        $error='Username atau password tidak sesuai, atau akun belum aktif.';
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login Mahasiswa | Absensi Magang</title><link rel="stylesheet" href="assets/css/style.css"></head><body><div class="login-page"><section class="login-hero"><div style="font-size:28px">◆ Portal Mahasiswa</div><h1>Pantau absensi magangmu dengan mudah</h1><p>Lihat QR pribadi, jadwal sesi, dan riwayat kehadiran dari satu tempat.</p></section><section class="login-box"><form class="login-card" method="post"><div class="login-mobile-brand"><span class="brand-mark">◆</span><span>Portal Mahasiswa<small>Absensi Magang</small></span></div><h2>Login Mahasiswa</h2><p class="muted">Masuk menggunakan akun yang diberikan administrator.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><?=csrf_field()?><label>Username</label><input name="username" required autocomplete="username" placeholder="Masukkan username"><label>Password</label><input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan password"><button class="btn" style="width:100%;margin-top:20px">Masuk ke Portal</button><p class="login-switch">Administrator? <a href="login.php">Masuk ke halaman admin</a></p></form></section></div></body></html>
