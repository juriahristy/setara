<?php
/**
 * C1 Beranda Keluarga: pasien terhubung, antrean aktif, jadwal hari ini, badge SETARA Plus, tombol darurat tel:.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_common.php';

$u = require_role('keluarga');
$plus = is_plus_active($u['id_user']);
$patients = keluarga_approved_patients($u['id_user']);
$cur = keluarga_pick_patient($patients);

$antrean = null;
$jadwal_today = array();

if ($cur) {
    $id_p = (int)$cur['id_pasien'];
    if (keluarga_has_scope($cur, 'antrean')) {
        $aq = db()->prepare("SELECT a.*, f.nama_faskes FROM antrean a JOIN booking b ON b.id_booking = a.id_booking JOIN faskes f ON f.id_faskes = a.id_faskes WHERE b.id_pasien = ? AND a.tanggal = CURDATE() AND a.status IN ('menunggu','dipanggil') ORDER BY a.id_antrean DESC LIMIT 1");
        $aq->execute(array($id_p));
        $antrean = $aq->fetch();
    }
    if (keluarga_has_scope($cur, 'jadwal')) {
        $jq = db()->prepare("SELECT b.*, u.nama_lengkap AS nama_dokter, f.nama_faskes FROM booking b JOIN staf_faskes s ON s.id_staf = b.id_staf JOIN users u ON u.id_user = s.id_user JOIN faskes f ON f.id_faskes = b.id_faskes WHERE b.id_pasien = ? AND b.tanggal >= CURDATE() AND b.status IN ('dikonfirmasi','menunggu_bayar') ORDER BY b.tanggal ASC, b.jam_mulai ASC LIMIT 5");
        $jq->execute(array($id_p));
        $jadwal_today = $jq->fetchAll();
    }
}

$page_title = 'Beranda Keluarga';
$nav_active = 'beranda';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="hero stack">
    <div class="row-between">
      <div>
        <small class="muted">Pendamping</small>
        <div class="hello">Halo, <?php echo e($u['nama_lengkap']); ?></div>
      </div>
      <a href="<?php echo e(url('keluarga/plus.php')); ?>" class="badge <?php echo $plus ? 'badge-plus' : 'badge-gray'; ?>">
        <?php echo $plus ? '⭐ SETARA Plus' : 'Gratis'; ?>
      </a>
    </div>
  </div>

  <?php if (!$cur): ?>
    <div class="card center stack">
      <h2>Belum Ada Pasien Terhubung</h2>
      <p class="muted">Minta kode 6 karakter CarePassword dari pasien untuk menghubungkan akun pendamping.</p>
      <a href="<?php echo e(url('keluarga/hubungkan.php')); ?>" class="btn btn-block">Hubungkan dengan CarePassword</a>
    </div>
  <?php else:
    keluarga_render_patient_switcher($patients, $cur['id_pasien'], 'keluarga/beranda.php');
    $tel_target = $cur['kontak_darurat'] ? $cur['kontak_darurat'] : $cur['no_hp'];
  ?>
    <div class="card stack">
      <div class="row-between">
        <div>
          <small class="muted">Memantau Pasien (<?php echo e($cur['hubungan'] ? $cur['hubungan'] : 'Keluarga'); ?>)</small>
          <h2><?php echo e($cur['nama_lengkap']); ?></h2>
        </div>
        <a href="tel:<?php echo e($tel_target); ?>" class="btn btn-sm btn-danger" aria-label="Telepon kontak darurat pasien">📞 Darurat</a>
      </div>
      <div class="badge-row"><?php echo render_kebutuhan_badges($cur['jenis_kebutuhan']); ?></div>
      <small class="muted">Lingkup izin aktif: <?php echo e($cur['lingkup']); ?></small>
    </div>

    <?php if ($antrean): ?>
      <div class="card queue-card <?php echo $antrean['status'] === 'dipanggil' ? 'called' : ''; ?>">
        <div class="label">Antrean Aktif · <?php echo e($antrean['nama_faskes']); ?></div>
        <div class="number"><?php echo e($antrean['nomor_antrean']); ?></div>
        <span class="badge <?php echo $antrean['status'] === 'dipanggil' ? 'badge-green' : 'badge-blue'; ?>">
          <?php echo $antrean['status'] === 'dipanggil' ? 'Dipanggil — menuju loket' : 'Menunggu giliran'; ?>
        </span>
      </div>
    <?php endif; ?>

    <div class="card stack">
      <h3>Jadwal Konsultasi / Kunjungan</h3>
      <?php if (!keluarga_has_scope($cur, 'jadwal')): ?>
        <p class="muted">Pasien tidak membuka akses jadwal untuk Anda.</p>
      <?php elseif (empty($jadwal_today)): ?>
        <p class="muted">Tidak ada jadwal mendatang.</p>
      <?php else: ?>
        <?php foreach ($jadwal_today as $jd): ?>
          <div class="row-between">
            <div>
              <strong><?php echo e($jd['nama_dokter']); ?></strong>
              <div class="muted"><?php echo e($jd['nama_faskes'] . ' · ' . tanggal_indo($jd['tanggal']) . ' ' . substr($jd['jam_mulai'], 0, 5)); ?></div>
            </div>
            <span class="badge"><?php echo e($jd['jenis_layanan']); ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="grid-2">
    <a href="<?php echo e(url('keluarga/jadwal_obat.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">💊</span>
      <span>Pantau Obat <?php echo $plus ? '' : '🔒'; ?></span>
    </a>
    <a href="<?php echo e(url('keluarga/hubungkan.php')); ?>" class="tile warm">
      <span class="ico" aria-hidden="true">🔗</span>
      <span>Hubungkan Pasien</span>
    </a>
    <a href="<?php echo e(url('keluarga/laporan.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">📊</span>
      <span>Laporan <?php echo $plus ? '' : '🔒'; ?></span>
    </a>
    <a href="<?php echo e(url('keluarga/tambah_keluarga.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">➕</span>
      <span>Tambah Wali <?php echo $plus ? '' : '🔒'; ?></span>
    </a>
  </div>

  <a href="<?php echo e(url('auth/logout.php')); ?>" class="btn btn-outline btn-block">Keluar</a>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
