<?php
/**
 * Endpoint JSON opsional pemetaan perintah suara ke halaman tujuan.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    json_response(false, null, 'Metode harus POST.', 405);
}
require_login(true);
csrf_verify(null, true);

$teks = strtolower(post('teks', ''));
$dest = null;
if (strpos($teks, 'dokter') !== false || strpos($teks, 'konsultasi') !== false) $dest = url('pasien/cari.php');
elseif (strpos($teks, 'jadwal') !== false) $dest = url('pasien/jadwal_saya.php');
elseif (strpos($teks, 'faskes') !== false) $dest = url('pasien/faskes.php');
elseif (strpos($teks, 'profil') !== false) $dest = url('pasien/profil.php');
elseif (strpos($teks, 'aksesibilitas') !== false) $dest = url('pasien/aksesibilitas.php');
elseif (strpos($teks, 'beranda') !== false) $dest = url('pasien/beranda.php');

if (!$dest) {
    json_response(false, null, 'Perintah tidak dikenali.', 422);
}
json_response(true, array('url' => $dest));
