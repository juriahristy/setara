<?php
/**
 * Endpoint JSON kelola izin akses keluarga/faskes oleh pasien.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    json_response(false, null, 'Metode harus POST.', 405);
}
$u = require_role('pasien', true);
csrf_verify(null, true);

$id_izin = (int)post('id_izin', 0);
$aksi = post('aksi', '');
$map = array('setujui' => 'disetujui', 'tolak' => 'ditolak', 'cabut' => 'dicabut');
if (!isset($map[$aksi])) {
    json_response(false, null, 'Aksi tidak valid.', 422);
}

$st = db()->prepare('SELECT * FROM izin_akses WHERE id_izin = ? AND id_pasien = ? LIMIT 1');
$st->execute(array($id_izin, (int)$u['id_pasien']));
if (!$st->fetch()) {
    json_response(false, null, 'Data izin tidak ditemukan.', 404);
}

$new_status = $map[$aksi];
if ($new_status === 'disetujui') {
    db()->prepare('UPDATE izin_akses SET status = ?, disetujui_pada = NOW() WHERE id_izin = ?')->execute(array($new_status, $id_izin));
} else {
    db()->prepare('UPDATE izin_akses SET status = ? WHERE id_izin = ?')->execute(array($new_status, $id_izin));
}
audit_log($u['id_user'], 'izin_' . $aksi, 'izin:' . $id_izin);
json_response(true, array('status' => $new_status));
