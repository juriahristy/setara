<?php
/**
 * B11 Faskes Terdekat: hanya faskes terverifikasi + langganan aktif, ikon aksesibilitas & navigasi Maps.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('pasien');

$faskes_list = db()->query("SELECT f.* FROM faskes f
                            WHERE f.status_verifikasi = 'terverifikasi'
                              AND EXISTS (SELECT 1 FROM langganan l WHERE l.id_faskes = f.id_faskes AND l.paket = 'faskes_tahunan' AND l.status = 'aktif' AND l.tanggal_berakhir >= CURDATE())
                            ORDER BY f.nama_faskes ASC")->fetchAll();

$page_title = 'Faskes Ramah Disabilitas';
$back_url = url('pasien/beranda.php');
$nav_active = 'konsultasi';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Faskes Terverifikasi</h1>
  <p class="muted">Menampilkan faskes dengan langganan aktif dan informasi fasilitas aksesibilitas.</p>

  <?php if (empty($faskes_list)): ?>
    <div class="card center"><p class="muted">Belum ada faskes aktif saat ini.</p></div>
  <?php else: ?>
    <?php foreach ($faskes_list as $f):
      $maps_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($f['nama_faskes'] . ', ' . $f['alamat'] . ', ' . $f['kota']);
    ?>
      <div class="card stack">
        <div class="row-between">
          <strong><?php echo e($f['nama_faskes']); ?></strong>
          <span class="badge badge-blue"><?php echo e(str_replace('_', ' ', ucfirst($f['jenis_faskes']))); ?></span>
        </div>
        <div class="muted"><?php echo e($f['alamat'] . ', ' . $f['kota']); ?></div>
        <div class="badge-row">
          <?php if ($f['akses_kursi_roda']): ?><span class="badge badge-teal">♿ Kursi Roda</span><?php endif; ?>
          <?php if ($f['toilet_aksesibel']): ?><span class="badge badge-teal">🚻 Toilet</span><?php endif; ?>
          <?php if ($f['parkir_aksesibel']): ?><span class="badge badge-teal">🅿️ Parkir</span><?php endif; ?>
          <?php if ($f['komunikasi_tertulis']): ?><span class="badge badge-blue">✍️ Tulis</span><?php endif; ?>
        </div>
        <div class="grid-2">
          <a href="<?php echo e(url('pasien/cari.php?faskes=' . (int)$f['id_faskes'])); ?>" class="btn btn-sm">Lihat Dokter</a>
          <a href="<?php echo e($maps_url); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">Navigasi Maps</a>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
