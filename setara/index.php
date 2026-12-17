<?php
/**
 * A1 Splash: tampilkan logo SETARA 1,5 detik lalu arahkan ke onboarding atau beranda.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

$target = is_logged_in() ? url(home_by_role()) : url('auth/onboarding.php');
$a11y = get_user_a11y();
$text_attr = isset($a11y['ukuran_teks']) ? $a11y['ukuran_teks'] : 'normal';
$contrast_attr = !empty($a11y['mode_kontras']) ? ' data-contrast="tinggi"' : '';
?><!doctype html>
<html lang="id" data-text="<?php echo e($text_attr); ?>"<?php echo $contrast_attr; ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="refresh" content="2;url=<?php echo e($target); ?>">
  <title>SETARA — Layanan Kesehatan Digital Inklusif</title>
  <link rel="stylesheet" href="<?php echo e(url('assets/css/setara.css')); ?>">
  <link rel="stylesheet" href="<?php echo e(url('assets/css/extra.css')); ?>">
</head>
<body>
  <div class="app">
    <main class="splash" aria-live="polite">
      <div class="logo" aria-hidden="true">💙</div>
      <h1 class="brand">S E T A R A</h1>
      <p class="muted">Kesehatan Inklusif untuk Semua</p>
      <div class="bar" role="progressbar" aria-label="Memuat aplikasi SETARA"></div>
      <a class="btn btn-ghost btn-sm mt-2" href="<?php echo e($target); ?>">Lanjut Sekarang →</a>
    </main>
  </div>
  <script>
    setTimeout(function () {
      window.location.replace(<?php echo json_encode($target); ?>);
    }, 1500);
  </script>
  <script src="<?php echo e(url('assets/js/a11y.js')); ?>"></script>
</body>
</html>
