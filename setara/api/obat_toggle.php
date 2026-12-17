<?php
/**
 * Endpoint JSON ubah status jadwal obat (pasien) atau kirim pengingat obat (keluarga SETARA Plus).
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

$id_jadwal = (int)post('id_jadwal_obat', 0);
$aksi = post('aksi', 'sudah');

$st = db()->prepare('SELECT * FROM jadwal_obat WHERE id_jadwal_obat = ? LIMIT 1');
$st->execute(array($id_jadwal));
$row = $st->fetch();
if (!$row) {
    json_response(false, null, 'Jadwal obat tidak ditemukan.', 404);
}

if ($u['role'] === 'pasien') {
    if ((int)$row['id_pasien'] !== (int)$u['id_pasien']) {
        json_response(false, null, 'Akses ditolak.', 403);
    }
    $new_status = ($aksi === 'belum') ? 'belum' : 'sudah';
    db()->prepare('UPDATE jadwal_obat SET status = ? WHERE id_jadwal_obat = ?')->execute(array($new_status, $id_jadwal));
    json_response(true, array('status' => $new_status));
}

if ($u['role'] === 'keluarga' && $aksi === 'ingatkan') {
    if (!require_plus($u['id_user'])) {
        json_response(false, null, 'Fitur ini membutuhkan langganan SETARA Plus aktif.', 403);
    }
    $chk = db()->prepare("SELECT ia.id_izin, pk.izin_ingatkan_keluarga FROM izin_akses ia LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = ia.id_pasien WHERE ia.id_pasien = ? AND ia.id_user = ? AND ia.status = 'disetujui' LIMIT 1");
    $chk->execute(array((int)$row['id_pasien'], (int)$u['id_user']));
    $izin = $chk->fetch();
    if (!$izin || (int)$izin['izin_ingatkan_keluarga'] !== 1) {
        json_response(false, null, 'Pasien belum mengizinkan pengingat obat dari keluarga.', 403);
    }
    db()->prepare('UPDATE jadwal_obat SET diingatkan_keluarga = 1 WHERE id_jadwal_obat = ?')->execute(array($id_jadwal));
    audit_log($u['id_user'], 'keluarga_ingatkan_obat', 'jadwal_obat:' . $id_jadwal);
    json_response(true, array('diingatkan_keluarga' => 1));
}

json_response(false, null, 'Aksi tidak diizinkan.', 403);
