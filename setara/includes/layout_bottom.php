<?php
/**
 * Pembungkus HTML bagian bawah (panel aksesibilitas, bottom-nav, voice FAB, script).
 */
require_once __DIR__ . '/nav.php';
$show_nav = isset($show_nav) ? $show_nav : true;
$nav_active = isset($nav_active) ? $nav_active : '';
$show_voice_fab = isset($show_voice_fab) ? $show_voice_fab : false;
$extra_js = isset($extra_js) ? $extra_js : array();
$a11y_cur = get_user_a11y();
?>
    </main>

<?php if ($show_nav): ?>
    <?php render_bottom_nav($nav_active); ?>
<?php endif; ?>

<?php if ($show_voice_fab): ?>
    <button type="button" class="voice-fab" id="voiceFab" aria-label="Aktifkan perintah suara">
      <span aria-hidden="true">🎤</span> <span>Suara</span>
    </button>
<?php endif; ?>
  </div>

  <!-- Panel Aksesibilitas Cepat (tersedia sebelum dan sesudah login) -->
  <div class="a11y-modal-backdrop" id="a11yModal" hidden role="dialog" aria-modal="true" aria-labelledby="a11yModalTitle">
    <div class="a11y-modal stack">
      <div class="row-between">
        <h2 id="a11yModalTitle">Pengaturan Aksesibilitas</h2>
        <button type="button" class="icon-btn" id="btnCloseA11y" aria-label="Tutup panel aksesibilitas">✕</button>
      </div>

      <div class="a11y-panel">
        <div class="field">
          <span class="lbl">Ukuran Teks</span>
          <div class="seg" role="group" aria-label="Pilih ukuran teks">
            <button type="button" data-a11y-text="normal" class="<?php echo $a11y_cur['ukuran_teks'] === 'normal' ? 'on' : ''; ?>">Normal</button>
            <button type="button" data-a11y-text="besar" class="<?php echo $a11y_cur['ukuran_teks'] === 'besar' ? 'on' : ''; ?>">Besar</button>
            <button type="button" data-a11y-text="sangat-besar" class="<?php echo $a11y_cur['ukuran_teks'] === 'sangat-besar' ? 'on' : ''; ?>">Sangat Besar</button>
          </div>
        </div>
      </div>

      <div class="row-between card">
        <div>
          <strong>Mode Kontras Tinggi</strong>
          <div class="muted">Garis tepi tegas dan teks lebih kontras</div>
        </div>
        <label class="switch">
          <input type="checkbox" id="a11yContrastToggle" <?php echo !empty($a11y_cur['mode_kontras']) ? 'checked' : ''; ?> aria-label="Aktifkan mode kontras tinggi">
          <span class="track"></span>
        </label>
      </div>

      <div class="row-between card">
        <div>
          <strong>Bantuan Suara (Mikrofon)</strong>
          <div class="muted">Navigasi suara &amp; dikte saat tombol ditekan</div>
        </div>
        <label class="switch">
          <input type="checkbox" id="a11yVoiceToggle" <?php echo !empty($a11y_cur['bantuan_suara']) ? 'checked' : ''; ?> aria-label="Aktifkan bantuan suara">
          <span class="track"></span>
        </label>
      </div>

      <p class="help" id="a11yVoiceSupportMsg"></p>
      <a class="btn btn-outline btn-block" href="<?php echo e(url('pasien/aksesibilitas.php')); ?>">Buka Halaman Aksesibilitas Lengkap</a>
    </div>
  </div>

  <div id="toastBox" class="toast" hidden role="status" aria-live="polite"></div>

  <script src="<?php echo e(url('assets/js/a11y.js')); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/js/a11y.js'); ?>"></script>
  <script src="<?php echo e(url('assets/js/app.js')); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/js/app.js'); ?>"></script>
<?php foreach ($extra_js as $js): ?>
  <script src="<?php echo e(url('assets/js/' . $js)); ?>?v=<?php echo @filemtime(__DIR__ . '/../assets/js/' . $js); ?>"></script>
<?php endforeach; ?>
</body>
</html>
