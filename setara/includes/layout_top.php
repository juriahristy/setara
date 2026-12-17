<?php
/**
 * Pembungkus HTML bagian atas (head, appbar, dan pembuka main).
 */
$a11y = get_user_a11y();
$text_attr = isset($a11y['ukuran_teks']) ? $a11y['ukuran_teks'] : 'normal';
$contrast_attr = !empty($a11y['mode_kontras']) ? ' data-contrast="tinggi"' : '';
$page_title = isset($page_title) ? $page_title : 'SETARA';
$show_appbar = isset($show_appbar) ? $show_appbar : true;
$show_nav = isset($show_nav) ? $show_nav : true;
$back_url = isset($back_url) ? $back_url : '';
$step_label = isset($step_label) ? $step_label : '';
$main_class = isset($main_class) ? $main_class : ('screen stack' . ($show_nav ? '' : ' no-nav'));
?><!doctype html>
<html lang="id" data-text="<?php echo e($text_attr); ?>"<?php echo $contrast_attr; ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <title><?php echo e($page_title); ?> — SETARA</title>
  <link rel="stylesheet" href="<?php echo e(url('assets/css/setara.css')); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/css/setara.css'); ?>">
  <link rel="stylesheet" href="<?php echo e(url('assets/css/extra.css')); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/css/extra.css'); ?>">
  <script>
    window.SETARA = {
      baseUrl: <?php echo json_encode(BASE_URL); ?>,
      csrf: <?php echo json_encode(csrf_token()); ?>,
      loggedIn: <?php echo is_logged_in() ? 'true' : 'false'; ?>,
      voiceEnabled: <?php echo !empty($a11y['bantuan_suara']) ? 'true' : 'false'; ?>
    };
  </script>
</head>
<body>
  <a class="skip-link" href="#main">Lewati ke konten</a>
  <div class="app">
<?php if ($show_appbar): ?>
    <header class="appbar">
      <?php if ($back_url !== ''): ?>
        <a class="icon-btn" href="<?php echo e($back_url); ?>" aria-label="Kembali">←</a>
      <?php else: ?>
        <span class="icon-btn" aria-hidden="true">💙</span>
      <?php endif; ?>
      <div class="title"><?php echo e($page_title); ?></div>
      <?php if ($step_label !== ''): ?>
        <span class="step-chip"><?php echo e($step_label); ?></span>
      <?php endif; ?>
      <button type="button" class="icon-btn" id="btnA11yPanel" aria-label="Pengaturan ukuran teks, kontras, dan bantuan suara" title="Aksesibilitas">Aa</button>
    </header>
<?php endif; ?>
    <main id="main" class="<?php echo e($main_class); ?>">
<?php
$flash = flash_get();
if ($flash):
    $cls = 'banner-info';
    if ($flash['type'] === 'ok') $cls = 'banner-ok';
    elseif ($flash['type'] === 'err') $cls = 'banner-danger';
    elseif ($flash['type'] === 'warn') $cls = 'banner-warn';
?>
      <div class="banner <?php echo e($cls); ?>" role="status" aria-live="polite">
        <span><?php echo e($flash['message']); ?></span>
      </div>
<?php endif; ?>
