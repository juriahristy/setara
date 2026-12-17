<?php
/**
 * Pengarah beranda Faskes sesuai staf_faskes.fungsi (dokter / apoteker / admin).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('faskes');
$fungsi = !empty($u['staf']['fungsi']) ? $u['staf']['fungsi'] : 'admin';

if ($fungsi === 'dokter') {
    redirect('faskes/dokter/beranda.php');
} elseif ($fungsi === 'apoteker') {
    redirect('faskes/apoteker/resep.php');
} else {
    redirect('faskes/admin/antrean.php');
}
