<?php
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/config/database.php';
require_participant();
$q=$pdo->prepare("SELECT id,nama,institusi,email,telepon,username,qr_token FROM peserta WHERE id=? AND status='aktif' LIMIT 1");
$q->execute([$_SESSION['participant_id']]);
$participant=$q->fetch();
if(!$participant){
    unset($_SESSION['participant_id'],$_SESSION['participant_name']);
    flash('error','Akun mahasiswa tidak aktif. Hubungi administrator.');
    redirect('student_login.php');
}
$todayStr=date('Y-m-d');$nowTs=time();
$q=$pdo->prepare("SELECT * FROM absensi WHERE peserta_id=? AND tanggal=? LIMIT 1");
$q->execute([$participant['id'],$todayStr]);
$today=$q->fetch();
$q=$pdo->prepare("SELECT a.tanggal,a.check_in,a.check_out,a.status,s.nama AS sesi FROM absensi a LEFT JOIN sesi_absensi s ON s.id=a.sesi_id WHERE a.peserta_id=? ORDER BY a.tanggal DESC LIMIT 30");
$q->execute([$participant['id']]);
$history=$q->fetchAll();
$q=$pdo->prepare("SELECT status,COUNT(*) c FROM absensi WHERE peserta_id=? AND tanggal>=? GROUP BY status");
$q->execute([$participant['id'],date('Y-m-01')]);
$month=['hadir'=>0,'terlambat'=>0];
foreach($q->fetchAll() as $r)$month[$r['status']]=(int)$r['c'];
$q=$pdo->prepare("SELECT COUNT(*) FROM absensi WHERE peserta_id=?");
$q->execute([$participant['id']]);
$totalAll=(int)$q->fetchColumn();

$q=$pdo->prepare("SELECT * FROM sesi_absensi WHERE tanggal_mulai<=? AND tanggal_selesai>=? ORDER BY jam_mulai");
$q->execute([$todayStr,$todayStr]);
$sessions=$q->fetchAll();
$openNow=false;$nextOpenTs=null;
foreach($sessions as &$s){
    $open=strtotime($todayStr.' '.$s['jam_mulai'])-EARLY_CHECKIN_MINUTES*60;
    $close=strtotime($todayStr.' '.$s['jam_selesai']);
    if($nowTs<$open){$s['_state']=['Belum dibuka','soon'];if($nextOpenTs===null||$open<$nextOpenTs)$nextOpenTs=$open;}
    elseif($nowTs>$close){$s['_state']=['Sudah ditutup','closed'];}
    else{$s['_state']=['Sedang dibuka','open'];$openNow=true;}
}
unset($s);

if($today&&$today['check_out']){
    $state='selesai';$pill='Selesai';
    $msg='Check-out tercatat pukul '.substr($today['check_out'],0,5).'. Absensi hari ini lengkap, sampai jumpa besok!';
}elseif($today){
    $state=$today['status'];$pill=ucfirst($today['status']);
    $msg=$today['status']==='terlambat'
        ?'Kamu tercatat terlambat hari ini. Jangan lupa check-out sebelum pulang.'
        :'Check-in berhasil. Jangan lupa check-out sebelum pulang (minimal '.MIN_CHECKOUT_MINUTES.' menit setelah check-in).';
}else{
    $state='belum';$pill='Belum absen';
    if($openNow)$msg='Check-in sedang dibuka. Tunjukkan QR kamu ke administrator.';
    elseif($nextOpenTs)$msg='Check-in dibuka pukul '.date('H:i',$nextOpenTs).'.';
    elseif($sessions)$msg='Sesi absensi hari ini sudah ditutup.';
    else$msg='Tidak ada sesi absensi hari ini.';
}
$firstName=trim(explode(' ',$participant['nama'])[0]);
$initial=strtoupper(substr($participant['nama'],0,1));
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#0b3d34"><title>Portal Mahasiswa | Pengadilan Agama</title><link rel="stylesheet" href="assets/css/style.css?v=<?=filemtime(__DIR__.'/assets/css/style.css')?>"></head><body class="sp-body">
<header class="sp-topbar"><div class="sp-topbar-in">
    <a class="sp-brand" href="student_dashboard.php"><span class="sp-brand-emblem" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 24 7l17 10H7Z"/><path d="M10 20h28M13 22v16m7-16v16m8-16v16m7-16v16M10 41h28"/></svg></span><span><b>Pengadilan Agama</b><small>Portal Mahasiswa</small></span></a>
    <nav class="sp-nav" aria-label="Navigasi">
        <a href="#beranda" data-spy="beranda" class="active">Beranda</a><a href="#qr-pribadi" data-spy="qr-pribadi">QR Saya</a><a href="#riwayat" data-spy="riwayat">Riwayat</a><a href="#profil" data-spy="profil">Profil</a>
    </nav>
    <div class="sp-user"><span class="sp-user-name"><?=e($firstName)?></span>
        <form method="post" action="student_logout.php" class="inline-form"><?=csrf_field()?><button class="sp-icon-btn" type="submit" aria-label="Keluar" title="Keluar"><?=icon('logout',19)?></button></form>
    </div>
</div></header>

<main class="sp-main"><div class="sp-grid">
    <section class="sp-hero sp-section" id="beranda">
        <div class="sp-hero-top">
            <div><p class="sp-eyebrow"><?=e(tgl_id($todayStr))?></p><h1>Halo, <?=e($firstName)?></h1></div>
            <span class="sp-pill <?=e($state)?>"><?=e($pill)?></span>
        </div>
        <div class="sp-times">
            <div><span>Check-in</span><b><?=e($today?substr($today['check_in'],0,5):'—')?></b></div>
            <div><span>Check-out</span><b><?=e(($today&&$today['check_out'])?substr($today['check_out'],0,5):'—')?></b></div>
        </div>
        <p class="sp-hero-msg"><?=e($msg)?></p>
        <?php if($sessions):?><ul class="sp-sessions"><?php foreach($sessions as $s):?><li><i class="sp-dot <?=e($s['_state'][1])?>"></i><span><b><?=e($s['nama'])?></b> <?=e(substr($s['jam_mulai'],0,5))?>–<?=e(substr($s['jam_selesai'],0,5))?></span><em><?=e($s['_state'][0])?></em></li><?php endforeach;?></ul><?php endif;?>
    </section>

    <section class="sp-card sp-qr sp-section" id="qr-pribadi">
        <h2 class="sp-h"><?=icon('scan',18)?> QR Absensi Saya</h2>
        <div class="sp-qr-box"><div id="studentQr" class="sp-qr-code"></div></div>
        <b class="sp-qr-name"><?=e($participant['nama'])?></b>
        <span class="muted"><?=e($participant['institusi']?:'Peserta Magang')?></span>
        <button type="button" class="btn" id="btnZoom"><?=icon('expand',16)?> Perbesar QR</button>
        <ol class="sp-steps"><li>Tunjukkan QR ini ke administrator saat tiba dan saat pulang.</li><li>Pastikan kamu berada di lokasi magang.</li><li>Tunggu konfirmasi berhasil di layar administrator.</li></ol>
        <p id="qrMessage" class="muted" role="status" aria-live="polite"></p>
    </section>

    <section class="sp-stats" aria-label="Ringkasan">
        <article class="sp-stat"><b><?=$month['hadir']?></b><span>Hadir<br><small><?=e(bulan_id((int)date('n')))?></small></span></article>
        <article class="sp-stat warn"><b><?=$month['terlambat']?></b><span>Terlambat<br><small><?=e(bulan_id((int)date('n')))?></small></span></article>
        <article class="sp-stat info"><b><?=$totalAll?></b><span>Total absensi<br><small>semua waktu</small></span></article>
    </section>

    <section class="sp-card sp-hist sp-section" id="riwayat">
        <h2 class="sp-h"><?=icon('clipboard',18)?> Riwayat Absensi</h2>
        <?php if(!$history):?><div class="sp-empty-state"><span class="sp-empty-icon" aria-hidden="true"><?=icon('clipboard',22)?></span><b>Belum ada riwayat absensi</b><p>Riwayat kehadiranmu akan muncul di sini setelah check-in pertama.</p></div><?php else:?>
        <ul class="sp-hist-list"><?php foreach($history as $r):$ts=strtotime($r['tanggal']);$noOut=empty($r['check_out'])&&$r['tanggal']<$todayStr;?>
            <li class="sp-hist-item"><div class="sp-date"><b><?=date('j',$ts)?></b><span><?=e(bulan_id((int)date('n',$ts),true))?></span></div>
                <div class="sp-hist-main"><b><?=e(hari_id((int)date('w',$ts)))?> · <?=e($r['sesi']??'—')?></b>
                    <span><?=e(substr($r['check_in'],0,5))?> → <?=e($r['check_out']?substr($r['check_out'],0,5):($noOut?'tanpa check-out':'belum check-out'))?></span></div>
                <span class="badge <?=$r['status']==='terlambat'?'warn':''?>"><?=e(ucfirst($r['status']))?></span></li>
        <?php endforeach;?></ul><?php endif;?>
    </section>

    <section class="sp-card sp-prof sp-section" id="profil">
        <h2 class="sp-h"><?=icon('user',18)?> Profil Saya</h2>
        <div class="sp-prof-head"><span class="avatar" aria-hidden="true"><?=e($initial)?></span><div><b><?=e($participant['nama'])?></b><span class="muted"><?=e($participant['institusi']?:'Peserta Magang')?></span></div></div>
        <dl class="sp-dl"><div><dt>Username</dt><dd><?=e($participant['username'])?></dd></div><div><dt>Email</dt><dd><?=e($participant['email']?:'—')?></dd></div><div><dt>Telepon</dt><dd><?=e($participant['telepon']?:'—')?></dd></div></dl>
    </section>
</div>
<div class="footer-note">Pengadilan Agama · Sistem Informasi Absensi Magang</div></main>

<nav class="sp-bottomnav" aria-label="Navigasi utama">
    <a href="#beranda" data-spy="beranda" class="active"><?=icon('dashboard',20)?><span>Beranda</span></a>
    <a href="#qr-pribadi" data-spy="qr-pribadi"><?=icon('scan',20)?><span>QR Saya</span></a>
    <a href="#riwayat" data-spy="riwayat"><?=icon('clipboard',20)?><span>Riwayat</span></a>
    <a href="#profil" data-spy="profil"><?=icon('user',20)?><span>Profil</span></a>
</nav>

<div class="sp-zoom" id="zoom" hidden role="dialog" aria-modal="true" aria-label="QR diperbesar"><div class="sp-zoom-card"><div id="zoomQr"></div><b><?=e($participant['nama'])?></b><span>Ketuk di mana saja untuk menutup</span></div></div>

<script src="assets/vendor/qrcode.min.js"></script>
<script>
const token=<?=json_encode($participant['qr_token'])?>;
const qrMessage=document.getElementById('qrMessage');
if(window.QRCode){new QRCode(document.getElementById('studentQr'),{text:token,width:200,height:200});}
else{qrMessage.textContent='QR gagal dimuat. Muat ulang halaman.';}

const zoom=document.getElementById('zoom');let zoomDrawn=false;
document.getElementById('btnZoom').addEventListener('click',()=>{
    if(!window.QRCode)return;
    zoom.hidden=false;document.body.style.overflow='hidden';
    if(!zoomDrawn){const s=Math.min(320,window.innerWidth-90);new QRCode(document.getElementById('zoomQr'),{text:token,width:s,height:s});zoomDrawn=true;}
});
const closeZoom=()=>{zoom.hidden=true;document.body.style.overflow='';};
zoom.addEventListener('click',closeZoom);
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeZoom();});

(function(){
    const links=document.querySelectorAll('[data-spy]');
    const secs=Array.from(document.querySelectorAll('.sp-section'));
    let ticking=false,lockUntil=0;
    function update(){
        ticking=false;
        if(Date.now()<lockUntil)return;
        let id=secs[0].id;
        if(window.scrollY>60){secs.forEach(s=>{if(s.getBoundingClientRect().top<=window.innerHeight*0.35)id=s.id;});}
        if(window.innerHeight+window.scrollY>=document.documentElement.scrollHeight-4)id=secs[secs.length-1].id;
        links.forEach(a=>a.classList.toggle('active',a.dataset.spy===id));
    }
    window.addEventListener('scroll',()=>{if(!ticking){ticking=true;requestAnimationFrame(update);}},{passive:true});
    links.forEach(a=>a.addEventListener('click',()=>{lockUntil=Date.now()+1200;links.forEach(x=>x.classList.toggle('active',x.dataset.spy===a.dataset.spy));}));
    update();
})();
</script></body></html>
