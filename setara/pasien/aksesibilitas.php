<?php
/**
 * Pengaturan Aksesibilitas (dapat diakses sebelum dan sesudah login).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_post()) {
    $is_ajax = post('ajax_a11y') === '1';
    csrf_verify(null, $is_ajax);

    $ukuran = post('ukuran_teks', 'normal');
    if (!in_array($ukuran, array('normal', 'besar', 'sangat-besar'), true)) {
        $ukuran = 'normal';
    }
    $kontras = post('mode_kontras') === '1' ? 1 : 0;
    $suara = post('bantuan_suara') === '1' ? 1 : 0;

    $_SESSION['a11y'] = array(
        'ukuran_teks'   => $ukuran,
        'mode_kontras'  => $kontras,
        'bantuan_suara' => $suara,
    );

    $u = current_user();
    if ($u && $u['role'] === 'pasien' && !empty($u['id_pasien'])) {
        $stmt = db()->prepare('UPDATE profil_kebutuhan SET ukuran_teks = ?, mode_kontras = ?, bantuan_suara = ? WHERE id_pasien = ?');
        $stmt->execute(array($ukuran, $kontras, $suara, (int)$u['id_pasien']));
        refresh_session_user($u['id_user']);
        audit_log($u['id_user'], 'ubah_aksesibilitas', $ukuran . ',kontras=' . $kontras);
    }

    if ($is_ajax) {
        json_response(true, $_SESSION['a11y']);
    }
    flash_set('ok', 'Pengaturan aksesibilitas disimpan.');
    redirect('pasien/aksesibilitas.php');
}

$cur = get_user_a11y();
$u = current_user();
$page_title = 'Aksesibilitas';
$back_url = $u ? url(home_by_role()) : url('auth/role.php');
$show_nav = ($u && $u['role'] === 'pasien');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Pengaturan Aksesibilitas</h1>
  <p class="muted">Atur ukuran teks, kontras tinggi, dan bantuan suara sesuai kenyamanan Anda.</p>

  <form method="post" class="stack">
    <?php echo csrf_field(); ?>
    <div class="card a11y-panel stack">
      <div class="field">
        <span class="lbl">Ukuran Teks (3 Level)</span>
        <input type="hidden" name="ukuran_teks" id="pageUkuranInput" value="<?php echo e($cur['ukuran_teks']); ?>">
        <div class="seg" role="group" aria-label="Ukuran teks">
          <button type="button" data-a11y-text="normal" class="<?php echo $cur['ukuran_teks'] === 'normal' ? 'on' : ''; ?>">Normal</button>
          <button type="button" data-a11y-text="besar" class="<?php echo $cur['ukuran_teks'] === 'besar' ? 'on' : ''; ?>">Besar</button>
          <button type="button" data-a11y-text="sangat-besar" class="<?php echo $cur['ukuran_teks'] === 'sangat-besar' ? 'on' : ''; ?>">Sangat Besar</button>
        </div>
      </div>

      <div class="row-between">
        <div>
          <strong>Mode Kontras Tinggi</strong>
          <div class="muted">Warna pekat, gelap, dan batas tegas</div>
        </div>
        <label class="switch">
          <input type="checkbox" name="mode_kontras" value="1" data-a11y-contrast <?php echo !empty($cur['mode_kontras']) ? 'checked' : ''; ?>>
          <span class="track"></span>
        </label>
      </div>

      <div class="row-between">
        <div>
          <strong>Bantuan Suara (Mikrofon)</strong>
          <div class="muted">Aktifkan tombol perintah suara di layar</div>
        </div>
        <label class="switch">
          <input type="checkbox" name="bantuan_suara" value="1" data-a11y-voice <?php echo !empty($cur['bantuan_suara']) ? 'checked' : ''; ?>>
          <span class="track"></span>
        </label>
      </div>
    </div>

    <button type="submit" class="btn btn-block">Simpan Pengaturan</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
