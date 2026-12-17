<?php
/**
 * C4 Laporan Perkembangan & Resep Keluarga (SETARA Plus): kepatuhan 7/30 hari, kunjungan, cetak PDF.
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
$periode = (int)get('hari', 7);
if (!in_array($periode, array(7, 30), true)) $periode = 7;

$page_title = 'Laporan Perkembangan';
$back_url = url('keluarga/beranda.php');
$nav_active = 'riwayat';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Laporan Perkembangan Pasien</h1>

  <?php if (!$plus): ?>
    <?php render_locked_plus('Laporan Kepatuhan & Resep', 'Lihat grafik kepatuhan minum obat 7/30 hari, rekap kunjungan dokter, resep terbaru, dan cetak laporan PDF.'); ?>
  <?php elseif (!$cur): ?>
    <div class="card center"><p class="muted">Belum ada pasien terhubung yang disetujui.</p></div>
  <?php elseif (!keluarga_has_scope($cur, 'laporan')): ?>
    <div class="banner banner-warn">Pasien tidak memberikan izin akses lingkup <strong>laporan</strong>.</div>
  <?php else:
    keluarga_render_patient_switcher($patients, $cur['id_pasien'], 'keluarga/laporan.php');
    $id_p = (int)$cur['id_pasien'];

    $oq = db()->prepare("SELECT status, DATE(waktu) AS tgl FROM jadwal_obat WHERE id_pasien = ? AND waktu >= DATE_SUB(CURDATE(), INTERVAL ? DAY)");
    $oq->execute(array($id_p, $periode));
    $ob_rows = $oq->fetchAll();
    $tot = count($ob_rows);
    $ok = 0;
    $by_day = array();
    foreach ($ob_rows as $or) {
        if ($or['status'] === 'sudah') $ok++;
        if (!isset($by_day[$or['tgl']])) $by_day[$or['tgl']] = array('ok' => 0, 'miss' => 0);
        if ($or['status'] === 'sudah') $by_day[$or['tgl']]['ok']++;
        elseif ($or['status'] === 'terlewat') $by_day[$or['tgl']]['miss']++;
    }
    $pct = $tot > 0 ? (int)round(($ok / $tot) * 100) : 0;

    $bq = db()->prepare("SELECT COUNT(*) FROM booking WHERE id_pasien = ? AND tanggal >= DATE_SUB(CURDATE(), INTERVAL ? DAY) AND status != 'batal'");
    $bq->execute(array($id_p, $periode));
    $jml_kunj = (int)$bq->fetchColumn();

    $rq = db()->prepare("SELECT r.status, rb.tanggal, ri.nama_obat, ri.dosis, ri.aturan FROM resep r JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat JOIN resep_item ri ON ri.id_resep = r.id_resep WHERE r.id_pasien = ? ORDER BY r.id_resep DESC LIMIT 6");
    $rq->execute(array($id_p));
    $resep_items = $rq->fetchAll();
  ?>
    <div class="seg">
      <a href="<?php echo e(url('keluarga/laporan.php?hari=7')); ?>" class="<?php echo $periode === 7 ? 'on' : ''; ?>">7 Hari</a>
      <a href="<?php echo e(url('keluarga/laporan.php?hari=30')); ?>" class="<?php echo $periode === 30 ? 'on' : ''; ?>">30 Hari</a>
    </div>

    <div class="grid-2">
      <div class="card stat">
        <b><?php echo $pct; ?>%</b>
        <span>Kepatuhan Obat (<?php echo $periode; ?> hari)</span>
      </div>
      <div class="card stat">
        <b><?php echo $jml_kunj; ?></b>
        <span>Kunjungan &amp; Konsultasi</span>
      </div>
    </div>

    <div class="card stack">
      <h3>Ringkasan 7 Hari Terakhir (<?php echo e($cur['nama_lengkap']); ?>)</h3>
      <div class="week">
        <?php for ($d = 6; $d >= 0; $d--):
          $tgl = date('Y-m-d', strtotime('-' . $d . ' days'));
          $cls = '';
          if (isset($by_day[$tgl])) {
              $cls = ($by_day[$tgl]['miss'] > 0) ? 'miss' : (($by_day[$tgl]['ok'] > 0) ? 'ok' : '');
          }
        ?>
          <div>
            <i class="<?php echo $cls; ?>"></i>
            <span><?php echo e(date('d/m', strtotime($tgl))); ?></span>
          </div>
        <?php endfor; ?>
      </div>
    </div>

    <div class="card stack">
      <h3>Resep Obat Terbaru</h3>
      <?php if (empty($resep_items)): ?>
        <p class="muted">Belum ada resep tercatat.</p>
      <?php else: ?>
        <?php foreach ($resep_items as $ri): ?>
          <div class="row-between">
            <div>
              <strong><?php echo e($ri['nama_obat'] . ' (' . $ri['dosis'] . ')'); ?></strong>
              <small class="muted" style="display:block;"><?php echo e(tanggal_indo($ri['tanggal']) . ' · ' . $ri['aturan']); ?></small>
            </div>
            <span class="badge badge-teal"><?php echo e(str_replace('_', ' ', $ri['status'])); ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <button type="button" class="btn btn-outline btn-block" onclick="window.print()">Cetak Laporan (PDF)</button>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
