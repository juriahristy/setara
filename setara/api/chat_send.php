<?php
/**
 * Endpoint JSON kirim pesan chat konsultasi (maks. 2000 karakter, cek jadwal & kepemilikan).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    json_response(false, null, 'Metode harus POST.', 405);
}
$u = require_login(true);
csrf_verify(null, true);

$id_kons = (int)post('id_konsultasi', 0);
$isi = post('isi_pesan', '');
if ($id_kons <= 0 || $isi === '') {
    json_response(false, null, 'Pesan tidak boleh kosong.', 422);
}
if (strlen($isi) > 2000) {
    json_response(false, null, 'Pesan maksimal 2000 karakter.', 422);
}

$sql = "SELECT k.*, b.id_pasien, b.id_staf, b.tanggal, b.jam_mulai, b.status AS status_booking,
               p.id_user AS pasien_user_id, s.id_user AS dokter_user_id,
               COALESCE((SELECT jp.durasi_slot FROM jadwal_praktik jp WHERE jp.id_staf = b.id_staf AND jp.jenis_layanan = 'chat' AND jp.hari = ((DAYOFWEEK(b.tanggal) + 5) % 7 + 1) LIMIT 1), 20) AS durasi_slot
        FROM konsultasi k
        JOIN booking b ON b.id_booking = k.id_booking
        JOIN pasien p ON p.id_pasien = b.id_pasien
        JOIN staf_faskes s ON s.id_staf = b.id_staf
        WHERE k.id_konsultasi = ?";
$st = db()->prepare($sql);
$st->execute(array($id_kons));
$k = $st->fetch();
if (!$k) {
    json_response(false, null, 'Konsultasi tidak ditemukan.', 404);
}

$uid = (int)$u['id_user'];
if ($uid !== (int)$k['pasien_user_id'] && $uid !== (int)$k['dokter_user_id']) {
    json_response(false, null, 'Anda bukan peserta konsultasi ini.', 403);
}
if ($k['status_booking'] !== 'dikonfirmasi' && $k['status_booking'] !== 'selesai') {
    json_response(false, null, 'Konsultasi belum dibayar/dikonfirmasi.', 403);
}
if ($k['status'] === 'selesai') {
    json_response(false, null, 'Konsultasi sudah selesai.', 422);
}

// Cek rentang jadwal dengan toleransi 5 menit
$durasi = max(20, (int)$k['durasi_slot']);
$start_ts = strtotime($k['tanggal'] . ' ' . $k['jam_mulai']) - 300;
$end_ts = strtotime($k['tanggal'] . ' ' . $k['jam_mulai']) + ($durasi * 60) + 300;
$now = time();
if ($now < $start_ts || $now > $end_ts) {
    json_response(false, null, 'Chat hanya terbuka pada jadwal konsultasi.', 422);
}

$ins = db()->prepare('INSERT INTO pesan_chat (id_konsultasi, id_user, isi_pesan) VALUES (?, ?, ?)');
$ins->execute(array($id_kons, $uid, $isi));
$id_pesan = (int)db()->lastInsertId();

if (in_array($k['status'], array('terjadwal', 'menunggu'), true)) {
    db()->prepare("UPDATE konsultasi SET status = 'berlangsung', dimulai_pada = COALESCE(dimulai_pada, NOW()) WHERE id_konsultasi = ?")
        ->execute(array($id_kons));
}

json_response(true, array(
    'message' => array(
        'id_pesan'    => $id_pesan,
        'id_user'     => $uid,
        'isi_pesan'   => $isi,
        'waktu_short' => date('H:i'),
    ),
));
