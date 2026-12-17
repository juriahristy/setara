<?php
/**
 * B12 Detail Antrean Pasien: nomor besar, posisi, sisa antrean, notifikasi getar+kedip+teks tanpa suara.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_antrean = (int)get('id', 0);

if ($id_antrean > 0) {
    $st = db()->prepare("SELECT a.*, b.tanggal AS tgl_booking, b.jam_mulai, f.nama_faskes, f.alamat, u.nama_lengkap AS nama_dokter
                         FROM antrean a
                         JOIN booking b ON b.id_booking = a.id_booking
                         JOIN faskes f ON f.id_faskes = a.id_faskes
                         JOIN staf_faskes s ON s.id_staf = b.id_staf
                         JOIN users u ON u.id_user = s.id_user
                         WHERE a.id_antrean = ? AND b.id_pasien = ? LIMIT 1");
    $st->execute(array($id_antrean, (int)$u['id_pasien']));
} else {
    $st = db()->prepare("SELECT a.*, b.tanggal AS tgl_booking, b.jam_mulai, f.nama_faskes, f.alamat, u.nama_lengkap AS nama_dokter
                         FROM antrean a
                         JOIN booking b ON b.id_booking = a.id_booking
                         JOIN faskes f ON f.id_faskes = a.id_faskes
                         JOIN staf_faskes s ON s.id_staf = b.id_staf
                         JOIN users u ON u.id_user = s.id_user
                         WHERE b.id_pasien = ? ORDER BY a.id_antrean DESC LIMIT 1");
    $st->execute(array((int)$u['id_pasien']));
}
$a = $st->fetch();
if (!$a) {
    flash_set('warn', 'Belum ada antrean untuk ditampilkan.');
    redirect('pasien/beranda.php');
}

$cnt = db()->prepare("SELECT COUNT(*) FROM antrean WHERE id_faskes = ? AND tanggal = ? AND status = 'menunggu' AND id_antrean < ?");
$cnt->execute(array((int)$a['id_faskes'], $a['tanggal'], (int)$a['id_antrean']));
$sisa = (int)$cnt->fetchColumn();

$page_title = 'Detail Antrean';
$back_url = url('pasien/beranda.php');
$nav_active = 'jadwal';
$extra_js = array('notify.js');
include __DIR__ . '/../includes/layout_top.php';
?>
<div id="antreanLiveBox" class="stack" data-antrean-id="<?php echo (int)$a['id_antrean']; ?>">
  <div id="queueCalledBanner" class="banner banner-ok" <?php echo $a['status'] === 'dipanggil' ? '' : 'hidden'; ?>>
    <strong style="font-size:var(--fs-lg);">🔔 Nomor Anda dipanggil — menuju loket sekarang!</strong>
  </div>

  <div class="card queue-card stack <?php echo $a['status'] === 'dipanggil' ? 'called' : ''; ?>" id="queueCard">
    <div class="label"><?php echo e($a['nama_faskes']); ?></div>
    <div class="number"><?php echo e($a['nomor_antrean']); ?></div>
    <div class="eta" id="queueRemainText">
      <?php echo $a['status'] === 'dipanggil' ? 'Giliran Anda sekarang!' : ('Sisa antrean di depan Anda: ' . $sisa . ' orang'); ?>
    </div>
    <div>
      <span class="badge <?php echo $a['status'] === 'dipanggil' ? 'badge-green' : 'badge-blue'; ?>" id="queueStatusText">
        <?php echo $a['status'] === 'dipanggil' ? 'Dipanggil — menuju loket' : e(ucfirst(str_replace('_', ' ', $a['status']))); ?>
      </span>
    </div>
  </div>

  <div class="card stack">
    <div class="row-between">
      <span class="muted">Dokter</span>
      <strong><?php echo e($a['nama_dokter']); ?></strong>
    </div>
    <div class="row-between">
      <span class="muted">Tanggal &amp; Jam</span>
      <strong><?php echo e(tanggal_indo($a['tanggal']) . ' · ' . substr($a['jam_mulai'], 0, 5)); ?></strong>
    </div>
    <div class="row-between">
      <span class="muted">Mode Notifikasi</span>
      <span>Getar, Kedip Layar, Teks Besar (Tanpa Suara)</span>
    </div>
  </div>

  <div class="banner banner-info">
    <span>Halaman ini diperbarui otomatis setiap 5 detik. Anda tidak perlu mendengarkan panggilan suara.</span>
  </div>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
