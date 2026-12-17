<?php
/**
 * B8 Profil Kesehatan Pasien: ubin layanan & ringkasan kebutuhan.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$keb = !empty($u['kebutuhan']) ? $u['kebutuhan'] : null;

$page_title = 'Profil Kesehatan';
$back_url = url('pasien/beranda.php');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="card stack">
    <h3>Ringkasan Kebutuhan Khusus</h3>
    <div class="badge-row"><?php echo render_kebutuhan_badges($keb ? $keb['jenis_kebutuhan'] : ''); ?></div>
    <small class="muted">Cara komunikasi: <?php echo e($keb && $keb['cara_komunikasi'] ? $keb['cara_komunikasi'] : 'Belum diatur'); ?></small>
    <a href="<?php echo e(url('auth/kebutuhan.php')); ?>" class="btn btn-outline btn-sm">Ubah Kebutuhan</a>
  </div>

  <div class="grid-2">
    <a href="<?php echo e(url('pasien/cari.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">🩺</span>
      <span>Konsultasi</span>
    </a>
    <a href="<?php echo e(url('pasien/riwayat.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">💊</span>
      <span>Obat &amp; Riwayat</span>
    </a>
    <a href="<?php echo e(url('pasien/faskes.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">🏥</span>
      <span>Faskes</span>
    </a>
    <a href="<?php echo e(url('pasien/izin_keluarga.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">👪</span>
      <span>Wali &amp; Izin</span>
    </a>
    <a href="<?php echo e(url('pasien/carepassword.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">🔑</span>
      <span>CarePassword</span>
    </a>
    <a href="<?php echo e(url('pasien/aksesibilitas.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">Aa</span>
      <span>Aksesibilitas</span>
    </a>
  </div>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
