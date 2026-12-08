<?php
require_once __DIR__.'/../app/helpers.php';require_once __DIR__.'/../app/config/database.php';require_admin();
$pageTitle='Pengaturan Sesi Absensi';$currentPage='sesi';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$action=$_POST['action']??'';
 if($action==='save'){
  $id=(int)($_POST['id']??0);$nama=trim($_POST['nama']??'');
  $mulaiTgl=$_POST['tanggal_mulai']??'';$selesaiTgl=$_POST['tanggal_selesai']??'';
  $jamMulai=$_POST['jam_mulai']??'';$jamSelesai=$_POST['jam_selesai']??'';
  $lat=filter_var($_POST['latitude']??null,FILTER_VALIDATE_FLOAT);$lon=filter_var($_POST['longitude']??null,FILTER_VALIDATE_FLOAT);
  $radius=(int)($_POST['radius']??100);$tol=(int)($_POST['toleransi']??0);
  $back=$id?'sesi.php?edit='.$id:'sesi.php';
  $err='';
  if($nama==='')$err='Nama sesi wajib diisi.';
  elseif(!valid_date($mulaiTgl)||!valid_date($selesaiTgl))$err='Tanggal tidak valid.';
  elseif($selesaiTgl<$mulaiTgl)$err='Tanggal selesai tidak boleh sebelum tanggal mulai.';
  elseif(!valid_time($jamMulai)||!valid_time($jamSelesai))$err='Jam tidak valid.';
  elseif(normalize_time($jamSelesai)<=normalize_time($jamMulai))$err='Jam selesai harus lebih besar dari jam mulai.';
  elseif($lat===false||$lon===false||$lat<-90||$lat>90||$lon<-180||$lon>180)$err='Latitude/longitude tidak valid.';
  elseif($radius<1||$radius>10000)$err='Radius harus antara 1 dan 10000 meter.';
  elseif($tol<0||$tol>240)$err='Toleransi keterlambatan harus antara 0 dan 240 menit.';
  if($err){flash('error',$err);redirect($back);}
  $jamMulai=normalize_time($jamMulai);$jamSelesai=normalize_time($jamSelesai);
  if($id){$q=$pdo->prepare("UPDATE sesi_absensi SET nama=?,tanggal_mulai=?,tanggal_selesai=?,jam_mulai=?,jam_selesai=?,latitude=?,longitude=?,radius_meter=?,toleransi_menit=? WHERE id=?");$q->execute([$nama,$mulaiTgl,$selesaiTgl,$jamMulai,$jamSelesai,$lat,$lon,$radius,$tol,$id]);log_activity($pdo,"Mengubah sesi {$nama}");}
  else{$q=$pdo->prepare("INSERT INTO sesi_absensi(nama,tanggal_mulai,tanggal_selesai,jam_mulai,jam_selesai,latitude,longitude,radius_meter,toleransi_menit) VALUES(?,?,?,?,?,?,?,?,?)");$q->execute([$nama,$mulaiTgl,$selesaiTgl,$jamMulai,$jamSelesai,$lat,$lon,$radius,$tol]);log_activity($pdo,"Menambahkan sesi {$nama}");}
  flash('success','Sesi berhasil disimpan.');redirect('sesi.php');}
 if($action==='delete'){
  $id=(int)($_POST['id']??0);
  $q=$pdo->prepare("SELECT nama FROM sesi_absensi WHERE id=?");$q->execute([$id]);$s=$q->fetch();
  if(!$s){flash('error','Sesi tidak ditemukan.');redirect('sesi.php');}
  $q=$pdo->prepare("SELECT COUNT(*) FROM absensi WHERE sesi_id=?");$q->execute([$id]);$n=(int)$q->fetchColumn();
  if($n>0){flash('error',"Sesi \"{$s['nama']}\" sudah dipakai {$n} catatan absensi sehingga tidak dapat dihapus. Ubah tanggalnya jika sesi tidak lagi dipakai.");redirect('sesi.php');}
  $q=$pdo->prepare("DELETE FROM sesi_absensi WHERE id=?");$q->execute([$id]);log_activity($pdo,"Menghapus sesi {$s['nama']}");flash('success','Sesi dihapus.');redirect('sesi.php');}
}
$edit=null;if(isset($_GET['edit'])){$q=$pdo->prepare("SELECT * FROM sesi_absensi WHERE id=?");$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();}
$rows=$pdo->query("SELECT * FROM sesi_absensi ORDER BY tanggal_mulai DESC, jam_mulai")->fetchAll();
require 'partials/header.php';?>
<div class="grid-2" style="grid-template-columns:360px minmax(0,1fr)"><section class="card"><b><?=$edit?'Edit Sesi':'Buat Sesi Baru'?></b><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id']??'')?>">
<label>Nama sesi</label><input name="nama" required value="<?=e($edit['nama']??'Sesi Pagi')?>">
<div class="form-grid"><div><label>Tanggal mulai</label><input type="date" name="tanggal_mulai" required value="<?=e($edit['tanggal_mulai']??date('Y-m-d'))?>"></div><div><label>Tanggal selesai</label><input type="date" name="tanggal_selesai" required value="<?=e($edit['tanggal_selesai']??date('Y-m-d'))?>"></div></div>
<div class="form-grid"><div><label>Jam mulai</label><input type="time" name="jam_mulai" required value="<?=e(substr($edit['jam_mulai']??'08:00',0,5))?>"></div><div><label>Jam selesai</label><input type="time" name="jam_selesai" required value="<?=e(substr($edit['jam_selesai']??'17:00',0,5))?>"></div></div>
<div class="form-grid"><div><label>Latitude</label><input id="lat" name="latitude" required inputmode="decimal" value="<?=e($edit['latitude']??'-6.9175000')?>"></div><div><label>Longitude</label><input id="lon" name="longitude" required inputmode="decimal" value="<?=e($edit['longitude']??'107.6191000')?>"></div></div>
<button type="button" class="btn secondary small" id="useLocation" style="margin-top:8px" data-no-loading>Gunakan lokasi saya</button> <span class="muted" id="locHint"></span>
<div class="form-grid"><div><label>Radius lokasi (meter)</label><input type="number" min="1" max="10000" name="radius" value="<?=e($edit['radius_meter']??100)?>"></div><div><label>Toleransi telat (menit)</label><input type="number" min="0" max="240" name="toleransi" value="<?=e($edit['toleransi_menit']??15)?>"></div></div>
<p class="muted" style="margin-top:10px">Check-in dibuka <?=EARLY_CHECKIN_MINUTES?> menit sebelum jam mulai dan ditutup saat jam selesai. Check-out minimal <?=MIN_CHECKOUT_MINUTES?> menit setelah check-in.</p>
<div class="form-actions"><button class="btn">Simpan Sesi</button><a class="btn secondary" href="sesi.php">Reset</a></div></form></section>
<section class="card"><b>Daftar Sesi</b><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Nama</th><th>Waktu</th><th>Lokasi</th><th>Radius</th><th>Toleransi</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=e($r['tanggal_mulai'])?><?=$r['tanggal_selesai']!==$r['tanggal_mulai']?' s/d '.e($r['tanggal_selesai']):''?></td><td><?=e($r['nama'])?></td><td><?=e(substr($r['jam_mulai'],0,5))?>–<?=e(substr($r['jam_selesai'],0,5))?></td><td><small><?=e($r['latitude'])?>, <?=e($r['longitude'])?></small></td><td><?=e($r['radius_meter'])?> m</td><td><?=e($r['toleransi_menit'])?> mnt</td><td class="actions"><a class="btn secondary small" href="?edit=<?=$r['id']?>">Edit</a><form method="post" class="inline-form" onsubmit="return confirm('Hapus sesi?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn danger small">Hapus</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7">Belum ada sesi.</td></tr><?php endif;?></tbody></table></div></section></div>
<script>
document.getElementById('useLocation').addEventListener('click',function(){
  var hint=document.getElementById('locHint');
  if(!navigator.geolocation||!window.isSecureContext){hint.textContent='Butuh HTTPS atau localhost.';return;}
  hint.textContent='Mengambil lokasi...';
  navigator.geolocation.getCurrentPosition(function(p){
    document.getElementById('lat').value=p.coords.latitude.toFixed(7);
    document.getElementById('lon').value=p.coords.longitude.toFixed(7);
    hint.textContent='Lokasi terisi (akurasi ±'+Math.round(p.coords.accuracy)+' m).';
  },function(){hint.textContent='Izin lokasi ditolak.';},{enableHighAccuracy:true,timeout:10000});
});
</script>
<?php require 'partials/footer.php';?>
