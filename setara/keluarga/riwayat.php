<?php
/**
 * Riwayat Berobat & Obat Pasien untuk Keluarga (SETARA Plus, sesuai lingkup izin).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_common.php';

$u = require_role('keluarga');
$plus = require_plus($u['id_user']);
$patients = keluarga_approved_patients($u['id_user']);
$cur = keluarga_pick_patient($patients);

$page_title = 'Riwayat Pasien';
$back_url = url('keluarga/beranda.php');
$nav_active = 'riwayat';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="row-between">
    <h1>Riwayat Berobat Pasien</h1>
    <a href="<?php echo e(url('keluarga/laporan.php')); ?>" class="btn btn-sm btn-outline">Laporan</a>
  </div>

  <?php if (!$plus): ?>
    <?php render_locked_plus('Riwayat Berobat & Obat Pasien', 'Lihat catatan konsultasi, diagnosis ringkas, dan resep obat pasien yang telah memberikan izin.'); ?>
  <?php elseif (!$cur): ?>
    <div class="card center"><p class="muted">Belum ada pasien terhubung yang disetujui.</p></div>
  <?php elseif (!keluarga_has_scope($cur, 'riwayat')): ?>
    <div class="banner banner-warn">Pasien tidak memberikan izin akses lingkup <strong>riwayat</strong>.</div>
  <?php else:
    keluarga_render_patient_switcher($patients, $cur['id_pasien'], 'keluarga/riwayat.php');
    $rq = db()->prepare("SELECT rb.*, u.nama_lengkap AS nama_dokter, f.nama_faskes FROM riwayat_berobat rb JOIN staf_faskes s ON s.id_staf = rb.id_staf JOIN users u ON u.id_user = s.id_user JOIN faskes f ON f.id_faskes = rb.id_faskes WHERE rb.id_pasien = ? ORDER BY rb.tanggal DESC, rb.id_riwayat DESC");
    $rq->execute(array((int)$cur['id_pasien']));
    $rows = $rq->fetchAll();
  ?>
    <?php if (empty($rows)): ?>
      <div class="card"><p class="muted">Belum ada catatan riwayat berobat.</p></div>
    <?php else: ?>
      <?php foreach ($rows as $r): ?>
        <div class="card stack">
          <div class="row-between">
            <strong><?php echo e($r['diagnosis_ringkas']); ?></strong>
            <span class="badge"><?php echo e(strtoupper($r['jenis'])); ?></span>
          </div>
          <small class="muted"><?php echo e(tanggal_indo($r['tanggal']) . ' · ' . $r['nama_dokter'] . ' · ' . $r['nama_faskes']); ?></small>
          <div><strong>Keluhan:</strong> <?php echo e($r['keluhan']); ?></div>
          <p class="muted"><?php echo nl2br(e($r['ringkasan'])); ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
