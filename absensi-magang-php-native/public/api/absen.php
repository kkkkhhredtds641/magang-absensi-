<?php
require_once __DIR__.'/../../app/helpers.php';
header('Content-Type: application/json; charset=utf-8');

function json_fail(int $code, string $message): void {
    http_response_code($code);
    echo json_encode(['success'=>false,'message'=>$message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    json_fail(405, 'Endpoint ini hanya menerima POST.');
}
if (empty($_SESSION['admin_id'])) {
    json_fail(401, 'Sesi login berakhir. Silakan login kembali.');
}
if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    json_fail(419, 'Token keamanan tidak valid. Muat ulang halaman Scan QR.');
}

require_once __DIR__.'/../../app/config/database.php';

try {
    $token = trim($_POST['token'] ?? '');
    $lat = filter_var($_POST['latitude'] ?? null, FILTER_VALIDATE_FLOAT);
    $lon = filter_var($_POST['longitude'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($token === '' || $lat === false || $lon === false || $lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
        throw new RuntimeException('Data QR atau lokasi tidak valid.');
    }

    $q = $pdo->prepare("SELECT * FROM peserta WHERE qr_token=? AND status='aktif'");
    $q->execute([$token]);
    $p = $q->fetch();
    if (!$p) throw new RuntimeException('QR Code tidak dikenali atau peserta nonaktif.');

    $today = date('Y-m-d');
    $nowTs = time();
    $now   = date('H:i:s', $nowTs);

    $q = $pdo->prepare("SELECT * FROM absensi WHERE peserta_id=? AND tanggal=?");
    $q->execute([$p['id'], $today]);
    $a = $q->fetch();

    if ($a && !empty($a['check_out'])) {
        throw new RuntimeException('Peserta sudah melakukan check-in dan check-out hari ini.');
    }

    // Tentukan sesi: check-in -> sesi yang jamnya sedang berjalan; check-out -> sesi saat check-in.
    if ($a) {
        $q = $pdo->prepare("SELECT * FROM sesi_absensi WHERE id=?");
        $q->execute([$a['sesi_id']]);
        $s = $q->fetch();
        if (!$s) throw new RuntimeException('Sesi absensi untuk check-in ini tidak ditemukan.');
    } else {
        $q = $pdo->prepare("SELECT * FROM sesi_absensi WHERE tanggal_mulai<=? AND tanggal_selesai>=? ORDER BY jam_mulai");
        $q->execute([$today, $today]);
        $sessions = $q->fetchAll();
        if (!$sessions) throw new RuntimeException('Tidak ada sesi absensi aktif hari ini.');
        $s = null;
        foreach ($sessions as $cand) {
            $open  = strtotime($today.' '.$cand['jam_mulai']) - EARLY_CHECKIN_MINUTES * 60;
            $close = strtotime($today.' '.$cand['jam_selesai']);
            if ($nowTs >= $open && $nowTs <= $close) { $s = $cand; break; }
        }
        if (!$s) {
            $first = $sessions[0];
            throw new RuntimeException('Di luar jam sesi absensi. Sesi hari ini: '.$first['nama'].' ('
                .substr($first['jam_mulai'],0,5).'-'.substr($first['jam_selesai'],0,5).').');
        }
    }

    // Validasi radius lokasi (Haversine)
    $distance = 6371000 * 2 * asin(sqrt(
        pow(sin(deg2rad($lat - (float)$s['latitude']) / 2), 2)
        + cos(deg2rad((float)$s['latitude'])) * cos(deg2rad($lat)) * pow(sin(deg2rad($lon - (float)$s['longitude']) / 2), 2)
    ));
    if ($distance > (int)$s['radius_meter']) {
        throw new RuntimeException('Di luar radius lokasi absensi ('.round($distance).' meter).');
    }

    if (!$a) {
        $limit  = strtotime($today.' '.$s['jam_mulai']) + (int)$s['toleransi_menit'] * 60;
        $status = $nowTs > $limit ? 'terlambat' : 'hadir';
        try {
            $q = $pdo->prepare("INSERT INTO absensi(peserta_id,sesi_id,tanggal,check_in,status,latitude,longitude) VALUES(?,?,?,?,?,?,?)");
            $q->execute([$p['id'], $s['id'], $today, $now, $status, $lat, $lon]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new RuntimeException('Peserta sudah melakukan check-in hari ini.');
            throw $e;
        }
        $type = 'check_in';
        $msg  = 'Check-in berhasil untuk '.$p['nama'].($status === 'terlambat' ? ' (terlambat)' : '');
    } else {
        $earliest = strtotime($today.' '.$a['check_in']) + MIN_CHECKOUT_MINUTES * 60;
        if ($nowTs < $earliest) {
            throw new RuntimeException('Check-in tercatat pukul '.substr($a['check_in'],0,5)
                .'. Check-out baru dapat dilakukan mulai pukul '.date('H:i', $earliest).'.');
        }
        $q = $pdo->prepare("UPDATE absensi SET check_out=?,checkout_latitude=?,checkout_longitude=? WHERE id=? AND check_out IS NULL");
        $q->execute([$now, $lat, $lon, $a['id']]);
        $type = 'check_out';
        $msg  = 'Check-out berhasil untuk '.$p['nama'];
    }

    echo json_encode([
        'success' => true,
        'type'    => $type,
        'message' => $msg,
        'participant' => ['name'=>$p['nama'], 'institution'=>$p['institusi'] ?? ''],
    ]);
} catch (RuntimeException $e) {
    json_fail(400, $e->getMessage());
} catch (Throwable $e) {
    error_log('api/absen: '.$e->getMessage());
    json_fail(500, 'Terjadi kesalahan pada server. Coba lagi atau hubungi administrator.');
}
