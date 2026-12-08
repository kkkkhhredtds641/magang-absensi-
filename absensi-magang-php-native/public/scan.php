<?php
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/config/database.php';
require_admin();
$pageTitle='Scan QR Absensi';
$currentPage='scan';
$sessions=$pdo->query("SELECT * FROM sesi_absensi WHERE tanggal_mulai<=CURDATE() AND tanggal_selesai>=CURDATE() ORDER BY jam_mulai")->fetchAll();
$nowTs=time();$today=date('Y-m-d');$anyOpen=false;
foreach($sessions as &$s){
    $open=strtotime($today.' '.$s['jam_mulai'])-EARLY_CHECKIN_MINUTES*60;
    $close=strtotime($today.' '.$s['jam_selesai']);
    if($nowTs<$open){$s['_state']=['Belum dibuka','warn'];}
    elseif($nowTs>$close){$s['_state']=['Sudah ditutup','off'];}
    else{$s['_state']=['Sedang dibuka',''];$anyOpen=true;}
}
unset($s);
require 'partials/header.php';
?>
<div class="scan-layout">
    <aside class="scan-info">
        <section class="card scan-person-card">
            <div class="scan-section-title"><span class="stat-icon blue" aria-hidden="true"><?=icon('user',20)?></span><div><b>Informasi Peserta</b><div class="muted">Data peserta muncul setelah QR dipindai</div></div></div>
            <div class="scan-person-placeholder"><span class="scan-person-avatar" id="participantAvatar" aria-hidden="true">?</span><b id="participantName">Menunggu peserta</b><span class="muted" id="participantInstitution">Arahkan QR ke kamera</span><span class="badge" id="participantStatus" hidden>Peserta Aktif</span></div>
        </section>
        <section class="card scan-location-card">
            <b>Status Lokasi</b>
            <div class="scan-status-line"><span class="scan-status-dot wait" id="locationDot"></span><span id="locationStatus">Belum diperiksa</span></div>
            <p class="muted">Pastikan GPS aktif dan izinkan akses lokasi di browser.</p>
            <button type="button" class="btn secondary small" id="btnLocation" data-no-loading><?=icon('pin',14)?> Periksa lokasi</button>
        </section>
    </aside>

    <section class="card scan-camera-card">
        <div class="scan-camera-heading"><div><span class="badge">SCAN QR</span><h2>Scan QR Peserta</h2><p class="muted">Posisikan QR Code di dalam bingkai kamera.</p></div></div>
        <div class="scan-frame">
            <div id="reader" hidden></div>
            <div class="scan-placeholder" id="cameraPlaceholder">
                <?=icon('camera',46)?>
                <p id="placeholderText">Kamera belum aktif. Klik tombol di bawah lalu pilih &ldquo;Izinkan&rdquo; saat browser meminta akses kamera.</p>
                <button type="button" class="btn" id="btnStart" data-no-loading>Aktifkan kamera</button>
            </div>
        </div>
        <div class="scan-controls">
            <select id="cameraSelect" aria-label="Pilih kamera" hidden></select>
            <button type="button" class="btn secondary small" id="btnStop" data-no-loading hidden>Matikan kamera</button>
        </div>
        <div class="scan-camera-hint"><span class="scan-status-dot wait" id="cameraDot"></span><span id="cameraStatus">Menyiapkan kamera...</span></div>
    </section>

    <aside class="card scan-result-card">
        <div class="scan-result-icon" id="resultIcon" aria-hidden="true">✓</div>
        <h2 id="resultTitle">Siap melakukan absensi</h2>
        <p id="scanResult" class="muted" role="status" aria-live="polite">Hasil check-in atau check-out akan ditampilkan di sini.</p>
        <div class="scan-session <?=(!$sessions||!$anyOpen)?'warn':''?>">
            <b>Sesi hari ini</b>
            <?php if(!$sessions): ?>
                <span class="scan-warn-line"><?=icon('warning',16)?> Belum ada sesi aktif hari ini.</span>
                <span>Scan akan ditolak sampai sesi dibuat.</span>
                <a class="btn small" href="sesi.php">Buat sesi sekarang</a>
            <?php else: foreach($sessions as $session): ?>
                <div class="scan-session-item">
                    <strong><?=e($session['nama'])?> <span class="badge <?=e($session['_state'][1])?>"><?=e($session['_state'][0])?></span></strong>
                    <span><?=e(substr($session['jam_mulai'],0,5))?> – <?=e(substr($session['jam_selesai'],0,5))?> · toleransi <?=e($session['toleransi_menit'])?> menit</span>
                    <span>Radius lokasi <?=e($session['radius_meter'])?> meter</span>
                </div>
            <?php endforeach; ?>
                <?php if(!$anyOpen): ?><span class="scan-warn-line"><?=icon('warning',16)?> Saat ini tidak ada sesi yang dibuka, scan akan ditolak.</span><a class="btn small" href="sesi.php">Atur sesi</a><?php endif; ?>
            <?php endif; ?>
        </div>
    </aside>
</div>
<div class="attendance-toast" id="attendanceToast" role="status" aria-live="polite" aria-hidden="true">
    <span class="attendance-toast-icon" aria-hidden="true">✓</span>
    <div class="attendance-toast-copy"><b id="attendanceToastTitle">Absensi berhasil</b><span id="attendanceToastMessage"></span></div>
    <button class="attendance-toast-close" id="attendanceToastClose" type="button" aria-label="Tutup notifikasi">×</button>
</div>
<script src="assets/vendor/html5-qrcode.min.js"></script>
<script>
const $=id=>document.getElementById(id);
const result=$('scanResult'),resultTitle=$('resultTitle'),resultIcon=$('resultIcon');
const cameraStatus=$('cameraStatus'),cameraDot=$('cameraDot'),locationStatus=$('locationStatus'),locationDot=$('locationDot');
const attendanceToast=$('attendanceToast'),attendanceToastTitle=$('attendanceToastTitle'),attendanceToastMessage=$('attendanceToastMessage');
const btnStart=$('btnStart'),btnStop=$('btnStop'),cameraSelect=$('cameraSelect'),reader=$('reader'),placeholder=$('cameraPlaceholder'),placeholderText=$('placeholderText');
const csrfToken=<?=json_encode(csrf_token())?>;
const attendanceApi=<?=json_encode(rtrim(str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'])),'/').'/api/absen.php',JSON_UNESCAPED_SLASHES)?>;
let busy=false,attendanceToastTimeout,scanner=null,running=false,cameras=[],cameraId=null;

function setCamera(state,text){cameraDot.className='scan-status-dot '+state;cameraStatus.textContent=text;}
function setLocation(state,text){locationDot.className='scan-status-dot '+state;locationStatus.textContent=text;}

function showResult(title,message,success){
    resultTitle.textContent=title;
    result.textContent=message;
    result.classList.toggle('error-text',!success);
    resultIcon.textContent=success?'✓':'!';
    resultIcon.classList.toggle('error',!success);
}
function hideAttendanceToast(){attendanceToast.classList.remove('show');attendanceToast.setAttribute('aria-hidden','true');}
function showAttendanceToast(title,message){
    clearTimeout(attendanceToastTimeout);
    attendanceToastTitle.textContent=title;
    attendanceToastMessage.textContent=message;
    attendanceToast.setAttribute('aria-hidden','false');
    attendanceToast.classList.remove('show');
    void attendanceToast.offsetWidth;
    attendanceToast.classList.add('show');
    attendanceToastTimeout=setTimeout(hideAttendanceToast,5000);
}
$('attendanceToastClose').addEventListener('click',hideAttendanceToast);

/* ---- Lokasi ---- */
function checkLocation(){
    if(!navigator.geolocation||!window.isSecureContext){setLocation('err','GPS tidak tersedia (butuh HTTPS atau localhost)');return;}
    setLocation('wait','Meminta izin lokasi...');
    navigator.geolocation.getCurrentPosition(
        p=>setLocation('ok','Lokasi siap (akurasi ±'+Math.round(p.coords.accuracy)+' m)'),
        err=>setLocation('err',err.code===1?'Izin lokasi ditolak. Aktifkan lewat ikon gembok di address bar.':'Lokasi tidak dapat dibaca. Aktifkan GPS.'),
        {enableHighAccuracy:true,timeout:10000}
    );
}
$('btnLocation').addEventListener('click',checkLocation);

/* ---- Absensi ---- */
function onScanSuccess(decodedText){
    if(busy)return;
    busy=true;
    setCamera('wait','QR terbaca. Mengambil lokasi...');
    showResult('Memproses absensi','Memeriksa QR Code dan lokasi.',true);
    if(!navigator.geolocation){
        showResult('GPS tidak tersedia','Browser tidak mendukung akses lokasi.',false);
        setCamera('err','Tidak dapat mengakses lokasi');busy=false;return;
    }
    navigator.geolocation.getCurrentPosition(async pos=>{
        setLocation('ok','Lokasi siap (akurasi ±'+Math.round(pos.coords.accuracy)+' m)');
        try{
            const body=new URLSearchParams({token:decodedText,latitude:pos.coords.latitude,longitude:pos.coords.longitude});
            const response=await fetch(attendanceApi,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':csrfToken},body});
            const data=await response.json().catch(()=>({}));
            const success=response.ok&&data.success;
            if(data.participant){
                $('participantAvatar').textContent=data.participant.name.trim().charAt(0).toUpperCase();
                $('participantName').textContent=data.participant.name;
                $('participantInstitution').textContent=data.participant.institution||'Peserta Magang';
                $('participantStatus').hidden=false;
            }
            showResult(success?'Absensi Berhasil':'Absensi Gagal',data.message||`Permintaan gagal (HTTP ${response.status}).`,success);
            if(success)showAttendanceToast(data.type==='check_in'?'Check-in Berhasil':'Check-out Berhasil',data.message);
            setCamera(success?'ok':'wait',success?'Kamera siap untuk scan berikutnya':'Silakan coba scan kembali');
        }catch(error){
            showResult('Gagal menghubungi server','Periksa koneksi dan alamat aplikasi, lalu coba lagi.',false);
            setCamera('err','Terjadi masalah saat mengirim data');
        }finally{setTimeout(()=>busy=false,4000);}
    },()=>{
        setLocation('err','Izin lokasi ditolak atau GPS mati');
        showResult('Izin lokasi diperlukan','Izinkan akses lokasi pada browser untuk mencatat absensi.',false);
        setCamera('wait','Izinkan GPS lalu scan kembali');busy=false;
    },{enableHighAccuracy:true,timeout:10000});
}

/* ---- Kamera ---- */
function showCameraOff(message){
    running=false;reader.hidden=true;placeholder.hidden=false;btnStop.hidden=true;btnStart.disabled=false;
    btnStart.textContent='Aktifkan kamera';
    if(message)placeholderText.textContent=message;
}
function cameraError(err){
    const t=String((err&&(err.name||err.message))||err).toLowerCase();
    if(t.includes('notallowed')||t.includes('permission')||t.includes('denied')){
        setCamera('err','Izin kamera ditolak');
        showCameraOff('Izin kamera ditolak. Klik ikon gembok di address bar, izinkan Kamera, lalu klik Aktifkan kamera.');
    }else if(t.includes('notfound')||t.includes('no camera')||t.includes('requested device')){
        setCamera('err','Kamera tidak ditemukan');showCameraOff('Tidak ada kamera yang terdeteksi di perangkat ini.');
    }else if(t.includes('notreadable')||t.includes('in use')){
        setCamera('err','Kamera sedang dipakai aplikasi lain');showCameraOff('Kamera sedang dipakai aplikasi atau tab lain. Tutup lalu coba lagi.');
    }else{
        setCamera('err','Kamera tidak dapat dijalankan');showCameraOff('Kamera tidak dapat dijalankan. Muat ulang halaman atau coba browser lain.');
    }
}
async function startCamera(){
    if(running)return;
    if(!window.isSecureContext){
        setCamera('err','Butuh HTTPS atau localhost');
        showCameraOff('Kamera dan GPS hanya bisa dipakai lewat https:// atau http://localhost. Buka aplikasi dari alamat tersebut.');
        showResult('Butuh koneksi aman','Buka aplikasi melalui https:// atau http://localhost agar kamera dan lokasi dapat diakses.',false);
        return;
    }
    if(!window.Html5Qrcode){setCamera('err','Library kamera gagal dimuat');showCameraOff('Library kamera gagal dimuat. Muat ulang halaman.');return;}
    btnStart.disabled=true;btnStart.textContent='Meminta izin...';setCamera('wait','Meminta izin kamera...');
    try{
        if(!cameras.length){
            cameras=await Html5Qrcode.getCameras();
            if(cameras.length>1){
                cameraSelect.innerHTML='';
                cameras.forEach((c,i)=>{const o=document.createElement('option');o.value=c.id;o.textContent=c.label||('Kamera '+(i+1));cameraSelect.appendChild(o);});
                cameraSelect.hidden=false;
            }
        }
        if(!cameras.length)throw {name:'NotFoundError'};
        scanner=scanner||new Html5Qrcode('reader',{verbose:false});
        placeholder.hidden=true;reader.hidden=false;
        const source=cameraId||{facingMode:'environment'};
        await scanner.start(source,{fps:10,qrbox:(w,h)=>{const s=Math.floor(Math.min(w,h)*0.7);return{width:s,height:s};}},onScanSuccess,()=>{});
        running=true;btnStop.hidden=false;setCamera('ok','Kamera aktif. Arahkan QR ke kamera');
    }catch(err){
        placeholder.hidden=false;reader.hidden=true;cameraError(err);
    }
}
async function stopCamera(){
    try{if(scanner&&running){await scanner.stop();scanner.clear();}}catch(e){}
    setCamera('wait','Kamera dimatikan');
    showCameraOff('Kamera dimatikan. Klik tombol di bawah untuk mengaktifkan kembali.');
}
btnStart.addEventListener('click',startCamera);
btnStop.addEventListener('click',stopCamera);
cameraSelect.addEventListener('change',async()=>{cameraId=cameraSelect.value;if(running){await stopCamera();startCamera();}});

setCamera('wait','Menyiapkan kamera...');
startCamera();
checkLocation();
</script>
<?php require 'partials/footer.php';?>
