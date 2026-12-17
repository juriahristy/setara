<?php
/**
 * B9 Jadwal Saya: daftar booking mendatang & selesai, status badge, tombol Batal.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_pasien = (int)$u['id_pasien'];

if (is_post()) {
    csrf_verify();
    $id_booking = (int)post('id_booking', 0);
    $st = db()->prepare("SELECT id_booking, status FROM booking WHERE id_booking = ? AND id_pasien = ? AND status IN ('menunggu_bayar','dikonfirmasi') LIMIT 1");
    $st->execute(array($id_booking, $id_pasien));
    if ($st->fetch()) {
        db()->prepare("UPDATE booking SET status = 'batal' WHERE id_booking = ?")->execute(array($id_booking));
        db()->prepare("UPDATE antrean SET status = 'tidak_hadir' WHERE id_booking = ? AND status = 'menunggu'")->execute(array($id_booking));
        audit_log($u['id_user'], 'batal_booking', 'booking:' . $id_booking);
        flash_set('ok', 'Janji temu dibatalkan.');
    }
    redirect('pasien/jadwal_saya.php');
}

$sql = "SELECT b.*, u.nama_lengkap AS nama_dokter, f.nama_faskes,
               a.id_antrean, a.nomor_antrean, a.status AS status_antrean,
               k.id_konsultasi, k.kode_konsultasi, k.status AS status_kons
        FROM booking b
        JOIN staf_faskes s ON s.id_staf = b.id_staf
        JOIN users u ON u.id_user = s.id_user
        JOIN faskes f ON f.id_faskes = b.id_faskes
        LEFT JOIN antrean a ON a.id_booking = b.id_booking
        LEFT JOIN konsultasi k ON k.id_booking = b.id_booking
        WHERE b.id_pasien = ?
        ORDER BY b.tanggal DESC, b.jam_mulai DESC";
$st = db()->prepare($sql);
$st->execute(array($id_pasien));
$bookings = $st->fetchAll();

$page_title = 'Jadwal Saya';
$back_url = url('pasien/beranda.php');
$nav_active = 'jadwal';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="row-between">
    <h1>Jadwal &amp; Janji Temu</h1>
    <a href="<?php echo e(url('pasien/cari.php')); ?>" class="btn btn-sm">+ Buat Baru</a>
  </div>

  <?php if (empty($bookings)): ?>
    <div class="card center stack">
      <p class="muted">Anda belum memiliki jadwal konsultasi atau kunjungan.</p>
      <a href="<?php echo e(url('pasien/cari.php')); ?>" class="btn btn-block">Cari Dokter</a>
    </div>
  <?php else: ?>
    <?php foreach ($bookings as $b):
      $st_cls = 'badge-blue';
      if ($b['status'] === 'dikonfirmasi') $st_cls = 'badge-green';
      elseif ($b['status'] === 'menunggu_bayar') $st_cls = 'badge-yellow';
      elseif ($b['status'] === 'batal') $st_cls = 'badge-red';
      elseif ($b['status'] === 'selesai') $st_cls = 'badge-gray';
    ?>
      <div class="card stack">
        <div class="row-between">
          <strong><?php echo e($b['nama_dokter']); ?></strong>
          <span class="badge <?php echo $st_cls; ?>"><?php echo e(str_replace('_', ' ', $b['status'])); ?></span>
        </div>
        <div class="muted"><?php echo e($b['nama_faskes'] . ' · ' . tanggal_indo($b['tanggal']) . ' ' . substr($b['jam_mulai'], 0, 5)); ?></div>
        <div class="row-between">
          <span class="badge"><?php echo $b['jenis_layanan'] === 'kunjungan' ? 'Tatap Muka' : 'Chat'; ?></span>
          <?php if ($b['nomor_antrean']): ?>
            <strong>Antrean: <?php echo e($b['nomor_antrean']); ?></strong>
          <?php elseif ($b['kode_konsultasi']): ?>
            <small class="muted">Kode: <?php echo e($b['kode_konsultasi']); ?></small>
          <?php endif; ?>
        </div>

        <div class="row">
          <?php if ($b['status'] === 'menunggu_bayar'): ?>
            <a class="btn btn-sm grow" href="<?php echo e(url('pasien/konfirmasi.php?booking=' . (int)$b['id_booking'])); ?>">Bayar Sekarang</a>
          <?php elseif ($b['id_konsultasi'] && $b['status'] !== 'batal'): ?>
            <a class="btn btn-sm grow" href="<?php echo e(url('pasien/chat.php?id=' . (int)$b['id_konsultasi'])); ?>">Buka Chat</a>
          <?php elseif ($b['id_antrean'] && $b['status'] !== 'batal'): ?>
            <a class="btn btn-sm grow" href="<?php echo e(url('pasien/antrean.php?id=' . (int)$b['id_antrean'])); ?>">Lihat Antrean</a>
          <?php endif; ?>

          <?php if (in_array($b['status'], array('menunggu_bayar', 'dikonfirmasi'), true)): ?>
            <form method="post" onsubmit="return confirm('Batalkan janji temu ini?');">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id_booking" value="<?php echo (int)$b['id_booking']; ?>">
              <button type="submit" class="btn btn-sm btn-danger">Batal</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
