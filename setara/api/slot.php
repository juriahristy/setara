<?php
/**
 * Endpoint JSON slot praktik dokter pada tanggal dan jenis layanan tertentu.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

require_login(true);

$id_staf = (int)get('staf', 0);
$tanggal = get('tanggal', date('Y-m-d'));
$jenis = get('jenis', 'kunjungan');
if (!in_array($jenis, array('kunjungan', 'chat'), true)) {
    $jenis = 'kunjungan';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    json_response(false, null, 'Format tanggal tidak valid.', 422);
}

$hari = (int)date('N', strtotime($tanggal)); // 1=Senin..7=Minggu
$stmt = db()->prepare('SELECT * FROM jadwal_praktik WHERE id_staf = ? AND hari = ? AND jenis_layanan = ? ORDER BY jam_mulai');
$stmt->execute(array($id_staf, $hari, $jenis));
$jadwal_rows = $stmt->fetchAll();

// Ambil slot yang sudah terisi (kecuali batal)
$bStmt = db()->prepare("SELECT TIME_FORMAT(jam_mulai, '%H:%i') AS jm FROM booking WHERE id_staf = ? AND tanggal = ? AND jenis_layanan = ? AND status != 'batal'");
$bStmt->execute(array($id_staf, $tanggal, $jenis));
$booked = array();
foreach ($bStmt->fetchAll() as $b) {
    $booked[$b['jm']] = true;
}

$slots = array();
$tarif = 0;
$today = date('Y-m-d');
$now_ts = time();

foreach ($jadwal_rows as $j) {
    $tarif = (int)$j['tarif'];
    $durasi = max(10, (int)$j['durasi_slot']);
    $start = strtotime($tanggal . ' ' . $j['jam_mulai']);
    $end = strtotime($tanggal . ' ' . $j['jam_selesai']);
    for ($t = $start; $t + ($durasi * 60) <= $end; $t += ($durasi * 60)) {
        $jm = date('H:i', $t);
        $is_past = ($tanggal < $today) || ($tanggal === $today && $t <= $now_ts);
        $is_booked = isset($booked[$jm]);
        $slots[] = array(
            'jam'      => $jm,
            'full'     => ($is_past || $is_booked),
            'terisi'   => $is_booked,
            'lewat'    => $is_past,
            'durasi'   => $durasi,
        );
    }
}

json_response(true, array(
    'tanggal' => $tanggal,
    'jenis'   => $jenis,
    'tarif'   => $tarif,
    'slots'   => $slots,
));
