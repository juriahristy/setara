<?php
/**
 * B7 Ringkasan Konsultasi / Kunjungan: keluhan, diagnosis ringkas, resep, cetak/bagikan.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_riwayat = (int)get('id', 0);

$st = db()->prepare("SELECT r.*, u.nama_lengkap AS nama_dokter, f.nama_faskes
                     FROM riwayat_berobat r
                     JOIN staf_faskes s ON s.id_staf = r.id_staf
                     JOIN users u ON u.id_user = s.id_user
                     JOIN faskes f ON f.id_faskes = r.id_faskes
                     WHERE r.id_riwayat = ? AND r.id_pasien = ? LIMIT 1");
$st->execute(array($id_riwayat, (int)$u['id_pasien']));
$r = $st->fetch();
if (!$r) {
    flash_set('err', 'Ringkasan konsultasi tidak ditemukan.');
    redirect('pasien/riwayat.php');
}

$rq = db()->prepare('SELECT * FROM resep WHERE id_riwayat = ? ORDER BY id_resep DESC LIMIT 1');
$rq->execute(array($id_riwayat));
$resep = $rq->fetch();
$items = array();
if ($resep) {
    $iq = db()->prepare('SELECT * FROM resep_item WHERE id_resep = ?');
    $iq->execute(array((int)$resep['id_resep']));
    $items = $iq->fetchAll();
}

$page_title = 'Ringkasan Berobat';
$back_url = url('pasien/riwayat.php');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="card stack">
    <div class="row-between">
      <strong><?php echo e($r['nama_faskes']); ?></strong>
      <span class="badge"><?php echo e(strtoupper($r['jenis'])); ?></span>
    </div>
    <small class="muted"><?php echo e(tanggal_indo($r['tanggal']) . ' · ' . $r['nama_dokter']); ?></small>
    <hr style="border:0;border-top:1px solid var(--ink-200);">
    <div>
      <small class="muted">Keluhan</small>
      <div><strong><?php echo e($r['keluhan'] ? $r['keluhan'] : '-'); ?></strong></div>
    </div>
    <div>
      <small class="muted">Diagnosis Ringkas</small>
      <div><strong><?php echo e($r['diagnosis_ringkas'] ? $r['diagnosis_ringkas'] : '-'); ?></strong></div>
    </div>
    <div>
      <small class="muted">Ringkasan &amp; Anjuran</small>
      <p><?php echo nl2br(e($r['ringkasan'] ? $r['ringkasan'] : '-')); ?></p>
    </div>
  </div>

  <div class="card stack">
    <div class="row-between">
      <h3>Resep Obat</h3>
      <?php if ($resep): ?>
        <span class="badge badge-teal"><?php echo e(str_replace('_', ' ', $resep['status'])); ?></span>
      <?php endif; ?>
    </div>
    <?php if (empty($items)): ?>
      <p class="muted">Tidak ada resep obat pada kunjungan ini.</p>
    <?php else: ?>
      <?php foreach ($items as $it): ?>
        <div class="med">
          <div class="pill" aria-hidden="true">💊</div>
          <div class="grow">
            <div class="name"><strong><?php echo e($it['nama_obat'] . ' (' . $it['dosis'] . ')'); ?></strong></div>
            <small class="muted"><?php echo e($it['aturan'] . ' · Jumlah: ' . $it['jumlah']); ?></small>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <button type="button" class="btn btn-outline btn-block" onclick="window.print()">Unduh / Cetak Ringkasan (PDF)</button>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
