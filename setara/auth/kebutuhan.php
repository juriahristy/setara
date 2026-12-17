<?php
/**
 * A7 Kebutuhan Khusus (hanya Pasien): grid 2 kolom pilih kebutuhan & cara komunikasi.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$map = kebutuhan_map();
$selected = array();
$cara = '';

if (!empty($u['kebutuhan'])) {
    if ($u['kebutuhan']['jenis_kebutuhan'] !== '') {
        $selected = array_filter(array_map('trim', explode(',', $u['kebutuhan']['jenis_kebutuhan'])));
    }
    $cara = (string)$u['kebutuhan']['cara_komunikasi'];
}

if (is_post()) {
    csrf_verify();
    $chosen = isset($_POST['kebutuhan']) && is_array($_POST['kebutuhan']) ? $_POST['kebutuhan'] : array();
    $valid = array();
    foreach ($chosen as $c) {
        if (isset($map[$c])) {
            $valid[] = $c;
        }
    }
    $cara_in = substr(post('cara_komunikasi'), 0, 150);
    $csv = implode(',', $valid);

    db()->prepare('UPDATE profil_kebutuhan SET jenis_kebutuhan = ?, cara_komunikasi = ? WHERE id_pasien = ?')
        ->execute(array($csv, $cara_in !== '' ? $cara_in : null, (int)$u['id_pasien']));
    refresh_session_user($u['id_user']);
    audit_log($u['id_user'], 'simpan_kebutuhan', $csv);
    redirect('auth/data_diri.php');
}

$page_title = 'Kebutuhanmu';
$step_label = 'Profil 1/3';
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Kebutuhanmu</h1>
  <p class="muted">Pilih satu atau lebih agar dokter dan faskes tahu cara terbaik melayani Anda.</p>

  <form method="post" class="stack" id="kebutuhanForm">
    <?php echo csrf_field(); ?>
    <div class="grid-2">
      <?php foreach ($map as $key => $info):
        $is_on = in_array($key, $selected, true);
      ?>
        <label class="tile <?php echo $is_on ? 'selected' : ''; ?>" style="cursor:pointer;">
          <input type="checkbox" name="kebutuhan[]" value="<?php echo e($key); ?>" class="sr-only keb-cb" <?php echo $is_on ? 'checked' : ''; ?>>
          <span class="ico" aria-hidden="true"><?php echo $info['ico']; ?></span>
          <span><?php echo e($info['label']); ?></span>
        </label>
      <?php endforeach; ?>
    </div>

    <label class="field mt-1">
      <span class="lbl">Preferensi Cara Komunikasi</span>
      <input type="text" name="cara_komunikasi" class="input" value="<?php echo e($cara); ?>" placeholder="Contoh: Tulis di chat, bicara pelan">
    </label>

    <button type="submit" class="btn btn-block">Lanjut →</button>
  </form>
</div>

<script>
  (function () {
    var cbs = document.querySelectorAll('.keb-cb');
    for (var i = 0; i < cbs.length; i++) {
      cbs[i].addEventListener('change', function () {
        this.closest('.tile').classList.toggle('selected', this.checked);
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
