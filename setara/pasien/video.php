<?php
/**
 * B6 Video / Bahasa Isyarat Konsultasi (tahap lanjutan — tampil "Segera hadir").
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('pasien');
$page_title = 'Video & Isyarat';
$back_url = url('pasien/cari.php');
$nav_active = 'konsultasi';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="video-stage">
    <div class="center" style="padding:24px;">
      <div style="font-size:52px;" aria-hidden="true">📹 🤟</div>
      <h2 class="mt-2" style="color:#fff;">Konsultasi Video &amp; Juru Bahasa Isyarat</h2>
      <p class="mt-1" style="color:rgba(255,255,255,.85);">Segera hadir pada pengembangan tahap lanjutan SETARA.</p>
    </div>
    <div class="caption">Teks takarir langsung (live caption) akan muncul di area ini saat fitur video tersedia.</div>
    <div class="video-controls">
      <button type="button" class="icon-btn" disabled aria-label="Mikrofon nonaktif">🎤</button>
      <button type="button" class="icon-btn" disabled aria-label="Kamera nonaktif">📷</button>
      <a href="<?php echo e(url('pasien/cari.php?jenis=chat')); ?>" class="icon-btn end" aria-label="Kembali ke chat">✕</a>
    </div>
  </div>
  <a href="<?php echo e(url('pasien/cari.php?jenis=chat')); ?>" class="btn btn-block">Gunakan Konsultasi Chat Sekarang</a>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
