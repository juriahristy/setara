<?php
/**
 * Endpoint JSON polling pesan chat konsultasi terbaru.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_login(true);
$id_kons = (int)get('id', 0);
$after = (int)get('after', 0);

$st = db()->prepare('SELECT k.id_konsultasi, k.status, p.id_user AS pasien_user_id, s.id_user AS dokter_user_id FROM konsultasi k JOIN booking b ON b.id_booking = k.id_booking JOIN pasien p ON p.id_pasien = b.id_pasien JOIN staf_faskes s ON s.id_staf = b.id_staf WHERE k.id_konsultasi = ?');
$st->execute(array($id_kons));
$k = $st->fetch();
if (!$k) {
    json_response(false, null, 'Konsultasi tidak ditemukan.', 404);
}
$uid = (int)$u['id_user'];
if ($uid !== (int)$k['pasien_user_id'] && $uid !== (int)$k['dokter_user_id']) {
    json_response(false, null, 'Akses ditolak.', 403);
}

$mStmt = db()->prepare("SELECT id_pesan, id_user, isi_pesan, DATE_FORMAT(waktu_kirim, '%H:%i') AS waktu_short FROM pesan_chat WHERE id_konsultasi = ? AND id_pesan > ? ORDER BY id_pesan ASC");
$mStmt->execute(array($id_kons, $after));

json_response(true, array(
    'status'   => $k['status'],
    'messages' => $mStmt->fetchAll(),
));
