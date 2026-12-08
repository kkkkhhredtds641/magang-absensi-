<?php
require_once __DIR__.'/../app/helpers.php'; require_once __DIR__.'/../app/config/database.php'; require_admin();
$pageTitle='Dashboard Administrator';$currentPage='dashboard';
$total=(int)$pdo->query("SELECT COUNT(*) FROM peserta WHERE status='aktif'")->fetchColumn();
$today=(int)$pdo->query("SELECT COUNT(DISTINCT peserta_id) FROM absensi WHERE tanggal=CURDATE() AND check_in IS NOT NULL")->fetchColumn();
$late=(int)$pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal=CURDATE() AND status='terlambat'")->fetchColumn();
$sessions=(int)$pdo->query("SELECT COUNT(*) FROM sesi_absensi WHERE tanggal_mulai<=CURDATE() AND tanggal_selesai>=CURDATE()")->fetchColumn();
$recent=$pdo->query("SELECT a.*,p.nama FROM absensi a JOIN peserta p ON p.id=a.peserta_id ORDER BY a.created_at DESC LIMIT 6")->fetchAll();
$labels=[];$values=[];for($i=6;$i>=0;$i--){$d=date('Y-m-d',strtotime("-$i days"));$labels[]=date('d/m',strtotime($d));$q=$pdo->prepare("SELECT COUNT(DISTINCT peserta_id) FROM absensi WHERE tanggal=? AND check_in IS NOT NULL");$q->execute([$d]);$values[]=(int)$q->fetchColumn();}
require 'partials/header.php';
?>
<div class="stats">
<div class="card stat-card"><div class="stat-icon blue" aria-hidden="true">♟</div><div><div class="stat-label">Total Peserta Aktif</div><div class="stat-value"><?=$total?></div></div></div>
<div class="card stat-card"><div class="stat-icon green" aria-hidden="true">✓</div><div><div class="stat-label">Hadir Hari Ini</div><div class="stat-value"><?=$today?></div></div></div>
<div class="card stat-card"><div class="stat-icon orange" aria-hidden="true">◷</div><div><div class="stat-label">Terlambat Hari Ini</div><div class="stat-value"><?=$late?></div></div></div>
<div class="card stat-card"><div class="stat-icon purple" aria-hidden="true">▣</div><div><div class="stat-label">Sesi Berjalan Hari Ini</div><div class="stat-value"><?=$sessions?></div></div></div>
</div>
<div class="grid-2"><section class="card"><div class="toolbar"><b>Grafik Kehadiran 7 Hari Terakhir</b></div><div class="chart-box"><canvas id="attendanceChart"></canvas></div></section><section class="card"><b>Aktivitas Absensi Terbaru</b><div style="margin-top:15px"><?php foreach($recent as $r):?><p style="padding:9px 0;border-bottom:1px solid #edf1f7"><b><?=e($r['nama'])?></b><br><small class="muted"><?=e($r['tanggal'])?> · Check-in <?=e($r['check_in']??'-')?></small></p><?php endforeach;?><?php if(!$recent):?><p class="muted">Belum ada aktivitas absensi.</p><?php endif;?></div></section></div>
<script src="assets/vendor/chart.umd.js"></script><script>new Chart(document.getElementById('attendanceChart'),{type:'line',data:{labels:<?=json_encode($labels)?>,datasets:[{label:'Peserta hadir',data:<?=json_encode($values)?>,borderColor:'#0874f9',backgroundColor:'rgba(8,116,249,.12)',fill:true,tension:.35}]},options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});</script>
<?php require 'partials/footer.php';?>
