<?php
require_once __DIR__.'/../app/helpers.php';require_once __DIR__.'/../app/config/database.php';require_admin();
$pageTitle='Data Peserta Magang';$currentPage='peserta';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$action=$_POST['action']??'';
 if($action==='save'){
  $id=(int)($_POST['id']??0);$nama=trim($_POST['nama']??'');$institusi=trim($_POST['institusi']??'');$email=trim($_POST['email']??'');$telepon=trim($_POST['telepon']??'');$username=trim($_POST['username']??'');$password=$_POST['password']??'';$status=$_POST['status']??'aktif';
  $back=$id?'peserta.php?edit='.$id:'peserta.php';
  if($nama===''||!preg_match('/^[A-Za-z0-9._-]{3,50}$/',$username)||!in_array($status,['aktif','nonaktif'],true)||(!$id&&strlen($password)<8)||($password!==''&&strlen($password)<8)){flash('error','Lengkapi nama dan username yang valid. Password minimal 8 karakter dan wajib untuk akun baru.');redirect($back);}
  if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)){flash('error','Format email tidak valid.');redirect($back);}
  $q=$pdo->prepare("SELECT id FROM peserta WHERE username=? AND id<>? LIMIT 1");$q->execute([$username,$id]);if($q->fetch()){flash('error','Username sudah digunakan peserta lain.');redirect($back);}
  if($id){
   if($password!==''){$q=$pdo->prepare("UPDATE peserta SET nama=?,institusi=?,email=?,telepon=?,username=?,password_hash=?,status=? WHERE id=?");$q->execute([$nama,$institusi,$email,$telepon,$username,password_hash($password,PASSWORD_DEFAULT),$status,$id]);}
   else{$q=$pdo->prepare("UPDATE peserta SET nama=?,institusi=?,email=?,telepon=?,username=?,status=? WHERE id=?");$q->execute([$nama,$institusi,$email,$telepon,$username,$status,$id]);}
   log_activity($pdo,"Mengubah peserta {$nama}");
  } else {
   $token=bin2hex(random_bytes(16));$q=$pdo->prepare("INSERT INTO peserta(nama,institusi,email,telepon,username,password_hash,qr_token,status) VALUES(?,?,?,?,?,?,?,?)");$q->execute([$nama,$institusi,$email,$telepon,$username,password_hash($password,PASSWORD_DEFAULT),$token,$status]);log_activity($pdo,"Menambahkan peserta {$nama}");
  }
  flash('success','Data peserta berhasil disimpan.');redirect('peserta.php');
 }
 if($action==='delete'){
  $id=(int)($_POST['id']??0);
  $q=$pdo->prepare("SELECT nama FROM peserta WHERE id=?");$q->execute([$id]);$p=$q->fetch();
  if(!$p){flash('error','Peserta tidak ditemukan.');redirect('peserta.php');}
  $q=$pdo->prepare("SELECT COUNT(*) FROM absensi WHERE peserta_id=?");$q->execute([$id]);$n=(int)$q->fetchColumn();
  if($n>0){flash('error',"{$p['nama']} memiliki {$n} catatan absensi sehingga tidak dapat dihapus. Ubah statusnya menjadi Nonaktif agar riwayat tetap tersimpan.");redirect('peserta.php');}
  $q=$pdo->prepare("DELETE FROM peserta WHERE id=?");$q->execute([$id]);log_activity($pdo,"Menghapus peserta {$p['nama']}");flash('success','Peserta berhasil dihapus.');redirect('peserta.php');
 }
 if($action==='reset_qr'){
  $id=(int)($_POST['id']??0);
  $q=$pdo->prepare("SELECT nama FROM peserta WHERE id=?");$q->execute([$id]);$p=$q->fetch();
  if(!$p){flash('error','Peserta tidak ditemukan.');redirect('peserta.php');}
  $q=$pdo->prepare("UPDATE peserta SET qr_token=? WHERE id=?");$q->execute([bin2hex(random_bytes(16)),$id]);
  log_activity($pdo,"Mengganti QR peserta {$p['nama']}");flash('success','QR peserta diganti. QR lama tidak berlaku lagi.');redirect('peserta.php');
 }
}
$edit=null;if(isset($_GET['edit'])){$q=$pdo->prepare("SELECT * FROM peserta WHERE id=?");$q->execute([(int)$_GET['edit']]);$edit=$q->fetch();}
$search=trim($_GET['q']??'');$q=$pdo->prepare("SELECT * FROM peserta WHERE nama LIKE ? OR institusi LIKE ? ORDER BY id DESC");$q->execute(["%$search%","%$search%"]);$rows=$q->fetchAll();
require 'partials/header.php';?>
<div class="grid-2" style="grid-template-columns: minmax(0,1fr) 340px"><section class="card"><div class="toolbar"><b>Daftar Peserta</b><form method="get" style="display:flex;gap:7px"><input name="q" value="<?=e($search)?>" placeholder="Cari peserta..." style="width:190px"><button class="btn secondary">Cari</button></form></div><div class="table-wrap"><table><thead><tr><th>No</th><th>Nama</th><th>Institusi</th><th>Akun Mahasiswa</th><th>Status</th><th>QR</th><th>Aksi</th></tr></thead><tbody><?php foreach($rows as $i=>$r):?><tr><td><?=$i+1?></td><td><b><?=e($r['nama'])?></b><br><small class="muted"><?=e($r['email'])?></small></td><td><?=e($r['institusi'])?></td><td><?=e($r['username']??'Belum dibuat')?></td><td><span class="badge <?=$r['status']==='aktif'?'':'off'?>"><?=e(ucfirst($r['status']))?></span></td><td><button type="button" class="btn secondary small" data-qr-token="<?=e($r['qr_token'])?>" data-qr-name="<?=e($r['nama'])?>">Lihat QR</button></td><td class="actions"><a class="btn secondary small" href="?edit=<?=$r['id']?>">Edit</a><form method="post" class="inline-form" onsubmit="return confirm('Ganti QR peserta ini? QR lama tidak akan berlaku lagi.')"><?=csrf_field()?><input type="hidden" name="action" value="reset_qr"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn secondary small">Reset QR</button></form><form method="post" class="inline-form" onsubmit="return confirm('Hapus peserta ini?')"><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn danger small">Hapus</button></form></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7">Belum ada data peserta.</td></tr><?php endif;?></tbody></table></div></section>
<section class="card"><b><?=$edit?'Edit Peserta':'Tambah Peserta'?></b><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id']??'')?>"><label>Nama lengkap</label><input name="nama" required value="<?=e($edit['nama']??'')?>"><label>Institusi</label><input name="institusi" value="<?=e($edit['institusi']??'')?>"><label>Email</label><input type="email" name="email" value="<?=e($edit['email']??'')?>"><label>Nomor telepon</label><input name="telepon" value="<?=e($edit['telepon']??'')?>"><label>Username mahasiswa</label><input name="username" required pattern="[A-Za-z0-9._-]{3,50}" autocomplete="off" value="<?=e($edit['username']??'')?>" placeholder="Contoh: mahasiswa01"><label>Password <?=$edit?'baru (kosongkan jika tidak diubah)':''?></label><input type="password" name="password" <?=$edit?'':'required'?> minlength="8" autocomplete="new-password" placeholder="<?=$edit?'Minimal 8 karakter untuk mengganti password':'Buat password minimal 8 karakter'?>"><label>Status</label><select name="status"><option value="aktif" <?=($edit['status']??'aktif')==='aktif'?'selected':''?>>Aktif</option><option value="nonaktif" <?=($edit['status']??'')==='nonaktif'?'selected':''?>>Nonaktif</option></select><div class="form-actions"><button class="btn">Simpan Peserta</button><a class="btn secondary" href="peserta.php">Reset</a></div></form></section></div>
<div id="qrModal" class="card" style="display:none;position:fixed;z-index:30;top:20%;left:50%;transform:translateX(-50%);text-align:center;box-shadow:0 15px 60px #0004"><b id="qrName"></b><div id="qrcode" style="padding:15px"></div><button type="button" class="btn secondary" id="qrClose">Tutup</button></div>
<script src="assets/vendor/qrcode.min.js"></script>
<script>
document.addEventListener('click',function(ev){
  var btn=ev.target.closest('[data-qr-token]');
  if(btn){
    document.getElementById('qrModal').style.display='block';
    document.getElementById('qrName').textContent=btn.dataset.qrName;
    var el=document.getElementById('qrcode');el.innerHTML='';
    new QRCode(el,{text:btn.dataset.qrToken,width:190,height:190});
  }
  if(ev.target.id==='qrClose')document.getElementById('qrModal').style.display='none';
});
document.addEventListener('keydown',function(ev){if(ev.key==='Escape')document.getElementById('qrModal').style.display='none';});
</script>
<?php require 'partials/footer.php';?>
