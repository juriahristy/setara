<?php
/**
 * B10 Profil Pasien: NIK & No. HP tersamar, kebutuhan, aksesibilitas, CarePassword, Izin Keluarga, Keluar.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$p = !empty($u['pasien']) ? $u['pasien'] : array();
$keb = !empty($u['kebutuhan']) ? $u['kebutuhan'] : null;

$page_title = 'Profil Saya';
$back_url = url('pasien/beranda.php');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="card row">
    <div class="avatar" aria-hidden="true"><?php echo e(strtoupper(substr($u['nama_lengkap'], 0, 1))); ?></div>
    <div class="grow">
      <h2><?php echo e($u['nama_lengkap']); ?></h2>
      <div class="muted">No. HP: <?php echo e(mask_hp($u['no_hp'])); ?></div>
      <div class="muted">NIK: <?php echo e(mask_nik(isset($p['nik']) ? $p['nik'] : '')); ?></div>
    </div>
  </div>

  <div class="card stack">
    <div class="row-between">
      <strong>Kebutuhan &amp; Komunikasi</strong>
      <a href="<?php echo e(url('auth/kebutuhan.php')); ?>">Ubah</a>
    </div>
    <div class="badge-row"><?php echo render_kebutuhan_badges($keb ? $keb['jenis_kebutuhan'] : ''); ?></div>
    <small class="muted"><?php echo e($keb && $keb['cara_komunikasi'] ? $keb['cara_komunikasi'] : 'Belum ada catatan komunikasi'); ?></small>
  </div>

  <div class="list">
    <a class="list-item" href="<?php echo e(url('pasien/carepassword.php')); ?>">
      <div class="avatar" aria-hidden="true">🔑</div>
      <div class="meta">
        <div class="name">CarePassword</div>
        <div class="sub">Buat kode akses sementara 15 menit untuk keluarga/faskes</div>
      </div>
      <span>→</span>
    </a>

    <a class="list-item" href="<?php echo e(url('pasien/izin_keluarga.php')); ?>">
      <div class="avatar" aria-hidden="true">👪</div>
      <div class="meta">
        <div class="name">Izin Keluarga &amp; Faskes</div>
        <div class="sub">Setujui, atur lingkup, atau cabut akses kapan saja</div>
      </div>
      <span>→</span>
    </a>

    <a class="list-item" href="<?php echo e(url('pasien/riwayat.php')); ?>">
      <div class="avatar" aria-hidden="true">📋</div>
      <div class="meta">
        <div class="name">Riwayat Berobat &amp; Obat</div>
        <div class="sub">Gratis untuk seluruh riwayat dan jadwal obat Anda</div>
      </div>
      <span>→</span>
    </a>

    <a class="list-item" href="<?php echo e(url('pasien/aksesibilitas.php')); ?>">
      <div class="avatar" aria-hidden="true">Aa</div>
      <div class="meta">
        <div class="name">Pengaturan Aksesibilitas</div>
        <div class="sub">Ukuran teks 3 level, kontras tinggi, bantuan suara</div>
      </div>
      <span>→</span>
    </a>

    <a class="list-item" href="<?php echo e(url('auth/data_diri.php')); ?>">
      <div class="avatar" aria-hidden="true">🪪</div>
      <div class="meta">
        <div class="name">Data Diri &amp; Kontak Darurat</div>
        <div class="sub">NIK, BPJS, tanggal lahir, kontak darurat</div>
      </div>
      <span>→</span>
    </a>
  </div>

  <a href="<?php echo e(url('auth/logout.php')); ?>" class="btn btn-danger btn-block mt-1">Keluar dari Akun</a>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
