<?php
/**
 * Endpoint JSON polling status antrean pasien.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_login(true);
$id_antrean = (int)get('id', 0);

if ($u['role'] === 'pasien') {
    if ($id_antrean > 0) {
        $st = db()->prepare("SELECT a.*, b.id_pasien, f.nama_faskes FROM antrean a JOIN booking b ON b.id_booking = a.id_booking JOIN faskes f ON f.id_faskes = a.id_faskes WHERE a.id_antrean = ? AND b.id_pasien = ? LIMIT 1");
        $st->execute(array($id_antrean, (int)$u['id_pasien']));
    } else {
        $st = db()->prepare("SELECT a.*, b.id_pasien, f.nama_faskes FROM antrean a JOIN booking b ON b.id_booking = a.id_booking JOIN faskes f ON f.id_faskes = a.id_faskes WHERE b.id_pasien = ? AND a.tanggal = CURDATE() AND a.status IN ('menunggu','dipanggil') ORDER BY a.id_antrean DESC LIMIT 1");
        $st->execute(array((int)$u['id_pasien']));
    }
    $a = $st->fetch();
} elseif ($u['role'] === 'keluarga' && $id_antrean > 0) {
    $st = db()->prepare("SELECT a.*, b.id_pasien, f.nama_faskes FROM antrean a JOIN booking b ON b.id_booking = a.id_booking JOIN faskes f ON f.id_faskes = a.id_faskes JOIN izin_akses ia ON ia.id_pasien = b.id_pasien AND ia.id_user = ? AND ia.status = 'disetujui' WHERE a.id_antrean = ? LIMIT 1");
    $st->execute(array((int)$u['id_user'], $id_antrean));
    $a = $st->fetch();
} else {
    $a = false;
}

if (!$a) {
    json_response(true, array('antrean' => null));
}

$cnt = db()->prepare("SELECT COUNT(*) FROM antrean WHERE id_faskes = ? AND tanggal = ? AND status = 'menunggu' AND id_antrean < ?");
$cnt->execute(array((int)$a['id_faskes'], $a['tanggal'], (int)$a['id_antrean']));
$sisa = (int)$cnt->fetchColumn();

$labels = array(
    'menunggu'    => 'Menunggu giliran',
    'dipanggil'   => 'Dipanggil — menuju loket',
    'selesai'     => 'Selesai dilayani',
    'tidak_hadir' => 'Tidak hadir',
);
$a['sisa_antrean'] = $sisa;
$a['status_label'] = isset($labels[$a['status']]) ? $labels[$a['status']] : $a['status'];

json_response(true, array('antrean' => $a));
