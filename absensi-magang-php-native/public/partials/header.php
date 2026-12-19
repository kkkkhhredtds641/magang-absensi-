<?php
$pageTitle=$pageTitle??'Dashboard'; $currentPage=$currentPage??'dashboard';
$flashMessage=get_flash();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($pageTitle)?> | Absensi Magang</title><link rel="stylesheet" href="assets/css/style.css"></head><body><div class="app">
<aside class="sidebar"><div class="brand"><span class="brand-mark">◆</span><span>Absensi Magang<br><small style="font-size:10px;font-weight:400">Sistem Manajemen</small></span></div>
<nav class="nav">
<a class="<?=active_page('dashboard',$currentPage)?>" href="dashboard.php"><?=icon('dashboard')?> Dashboard</a>
<a class="<?=active_page('peserta',$currentPage)?>" href="peserta.php"><?=icon('users')?> Data Peserta</a>
<a class="<?=active_page('admins',$currentPage)?>" href="admins.php"><?=icon('user')?> Kelola Admin</a>
<a class="<?=active_page('absensi',$currentPage)?>" href="riwayat.php"><?=icon('clipboard')?> Data Absensi</a>
<a class="<?=active_page('sesi',$currentPage)?>" href="sesi.php"><?=icon('clock')?> Sesi Absensi</a>
<a class="<?=active_page('scan',$currentPage)?>" href="scan.php"><?=icon('scan')?> Scan QR</a>
<a class="<?=active_page('laporan',$currentPage)?>" href="laporan.php"><?=icon('file')?> Laporan</a>
</nav><div class="sidebar-bottom"><span class="avatar"><?=e(strtoupper(substr($_SESSION['admin_name']??'A',0,1)))?></span><span class="admin-meta"><b><?=e($_SESSION['admin_name']??'Administrator')?></b><small>Administrator</small></span><form method="post" action="logout.php" data-no-loading><?=csrf_field()?><button class="logout-link" type="submit" aria-label="Keluar" data-no-loading><?=icon('logout')?></button></form></div></aside>
<main class="main"><div class="topbar"><div class="topbar-left"><button class="menu-toggle" type="button" data-menu-toggle aria-label="Buka menu navigasi" aria-expanded="false">☰</button><div><h1><?=e($pageTitle)?></h1><div class="muted">Kelola sistem absensi magang dengan mudah dan efisien.</div></div></div><div class="topbar-right"><span class="muted"><?=date('d M Y')?></span><div class="user-chip"><span class="avatar"><?=e(strtoupper(substr($_SESSION['admin_name']??'A',0,1)))?></span><?=e($_SESSION['admin_name']??'Admin')?></div></div></div>
<?php if($flashMessage): ?><div class="alert <?=$flashMessage['type']==='error'?'error':''?>"><?=e($flashMessage['message'])?></div><?php endif; ?>
