<?php
/**
 * D1 Beranda Dokter: salam, ringkasan hari ini, konsultasi ditugaskan (kode + kebutuhan komunikasi), aksi cepat.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$u = require_fungsi('dokter');
$staf = $u['staf'];
require_faskes_aktif((int)$staf['id_faskes'], false);

$id_staf = (int)$staf['id_staf'];

$cKons = db()->prepare("SELECT COUNT(*) FROM booking WHERE id_staf = ? AND tanggal = CURDATE() AND jenis_layanan = 'chat' AND status IN ('dikonfirmasi','selesai')");
$cKons->execute(array($id_staf));
$jml_kons = (int)$cKons->fetchColumn();

$cAnt = db()->prepare("SELECT COUNT(*) FROM booking WHERE id_staf = ? AND tanggal = CURDATE() AND jenis_layanan = 'kunjungan' AND status IN ('dikonfirmasi','selesai')");
$cAnt->execute(array($id_staf));
$jml_ant = (int)$cAnt->fetchColumn();

// Konsultasi chat ditugaskan: samarkan nama pasien memakai kode_konsultasi, tampilkan profil kebutuhan & cara komunikasi utuh
$qList = db()->prepare("SELECT k.id_konsultasi, k.kode_konsultasi, k.status, b.tanggal, b.jam_mulai,
                               pk.jenis_kebutuhan, pk.cara_komunikasi, pk.izin_bagi_faskes
                        FROM konsultasi k
                        JOIN booking b ON b.id_booking = k.id_booking
                        LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = b.id_pasien
                        WHERE b.id_staf = ? AND b.status IN ('dikonfirmasi','selesai')
                        ORDER BY FIELD(k.status,'berlangsung','terjadwal','menunggu','selesai'), b.tanggal DESC, b.jam_mulai ASC
                        LIMIT 10");
$qList->execute(array($id_staf));
$kons_list = $qList->fetchAll();

$page_title = 'Beranda Dokter';
$nav_active = 'beranda';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <div class="hero stack">
    <div class="row-between">
      <div>
        <small class="muted"><?php echo e($staf['nama_faskes']); ?></small>
        <div class="hello">Halo, <?php echo e($u['nama_lengkap']); ?></div>
      </div>
      <span class="badge badge-blue">Dokter</span>
    </div>
    <small class="muted"><?php echo e($staf['spesialisasi'] ? $staf['spesialisasi'] : 'Dokter Umum'); ?></small>
  </div>

  <div class="grid-2">
    <div class="card stat">
      <b><?php echo $jml_kons; ?></b>
      <span>Konsultasi Chat Hari Ini</span>
    </div>
    <div class="card stat">
      <b><?php echo $jml_ant; ?></b>
      <span>Kunjungan Tatap Muka</span>
    </div>
  </div>

  <div class="grid-3">
    <a href="<?php echo e(url('faskes/dokter/chat.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">💬</span>
      <span>Chat</span>
    </a>
    <a href="<?php echo e(url('faskes/dokter/riwayat_input.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">📝</span>
      <span>Input Riwayat</span>
    </a>
    <a href="<?php echo e(url('faskes/dokter/jadwal.php')); ?>" class="tile">
      <span class="ico" aria-hidden="true">📅</span>
      <span>Jadwal</span>
    </a>
  </div>

  <div class="section-head">
    <h3>Konsultasi Chat Ditugaskan</h3>
    <a href="<?php echo e(url('faskes/dokter/chat.php')); ?>">Semua →</a>
  </div>

  <?php if (empty($kons_list)): ?>
    <div class="card"><p class="muted">Belum ada konsultasi chat yang ditugaskan.</p></div>
  <?php else: ?>
    <?php foreach ($kons_list as $kl): ?>
      <div class="card stack">
        <div class="row-between">
          <strong>Pasien <?php echo e($kl['kode_konsultasi']); ?></strong>
          <span class="badge <?php echo $kl['status'] === 'selesai' ? 'badge-gray' : 'badge-green'; ?>"><?php echo e($kl['status']); ?></span>
        </div>
        <small class="muted"><?php echo e(tanggal_indo($kl['tanggal']) . ' · ' . substr($kl['jam_mulai'], 0, 5)); ?></small>
        <div class="badge-row"><?php echo render_kebutuhan_badges($kl['jenis_kebutuhan']); ?></div>
        <div class="banner banner-info">
          <span><strong>Komunikasi:</strong> <?php echo e($kl['cara_komunikasi'] ? $kl['cara_komunikasi'] : 'Komunikasi standar'); ?></span>
        </div>
        <a href="<?php echo e(url('faskes/dokter/chat.php?id=' . (int)$kl['id_konsultasi'])); ?>" class="btn btn-sm btn-block">Buka Ruang Chat</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <a href="<?php echo e(url('auth/logout.php')); ?>" class="btn btn-outline btn-block">Keluar</a>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
