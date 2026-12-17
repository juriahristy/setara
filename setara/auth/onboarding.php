<?php
/**
 * A2 Onboarding: pengenalan akses mudah + tombol ke pemilihan peran (A3).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(home_by_role());
}

$slide = (int)get('step', 1);
if ($slide < 1 || $slide > 3) {
    $slide = 1;
}

$slides = array(
    1 => array(
        'ico'   => '🩺',
        'title' => 'Akses Mudah untuk Semua',
        'desc'  => 'Konsultasi chat, antrean tanpa suara, dan jadwal obat yang ramah disabilitas dan lansia.'
    ),
    2 => array(
        'ico'   => '🔔',
        'title' => 'Notifikasi Getar & Teks Besar',
        'desc'  => 'Nomor antrean dipanggil lewat getar, kedip layar, dan tulisan besar yang jelas dibaca.'
    ),
    3 => array(
        'ico'   => '🤝',
        'title' => 'Keluarga & Faskes Terhubung',
        'desc'  => 'Kendalikan izin data Anda dengan CarePassword sekali pakai yang dapat dicabut kapan saja.'
    ),
);
$cur = $slides[$slide];

$page_title = 'Selamat Datang';
$show_nav = false;
$step_label = 'Pengenalan ' . $slide . '/3';
$main_class = 'onboard';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="art">
  <div>
    <div class="circle" aria-hidden="true"><?php echo $cur['ico']; ?></div>
    <h1 class="mt-2"><?php echo e($cur['title']); ?></h1>
    <p class="muted mt-1"><?php echo e($cur['desc']); ?></p>
  </div>
</div>

<div class="stack mt-2">
  <div class="dots" aria-label="Halaman <?php echo $slide; ?> dari 3">
    <i class="<?php echo $slide === 1 ? 'on' : ''; ?>"></i>
    <i class="<?php echo $slide === 2 ? 'on' : ''; ?>"></i>
    <i class="<?php echo $slide === 3 ? 'on' : ''; ?>"></i>
  </div>

  <?php if ($slide < 3): ?>
    <a class="btn btn-block" href="<?php echo e(url('auth/onboarding.php?step=' . ($slide + 1))); ?>">Lanjut →</a>
    <a class="btn btn-ghost btn-block" href="<?php echo e(url('auth/role.php')); ?>">Lewati Pengenalan</a>
  <?php else: ?>
    <a class="btn btn-block" href="<?php echo e(url('auth/role.php')); ?>">Mulai Menggunakan SETARA →</a>
  <?php endif; ?>

  <p class="center muted">Sudah punya akun? <a href="<?php echo e(url('auth/login.php')); ?>"><strong>Masuk di sini</strong></a></p>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
