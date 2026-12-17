<?php
/**
 * A9 Izin Data (Pasien): tiga switch izin (Bagi ke Faskes, Ingatkan Keluarga, Lokasi).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$keb = !empty($u['kebutuhan']) ? $u['kebutuhan'] : array(
    'izin_bagi_faskes'       => 1,
    'izin_ingatkan_keluarga' => 1,
    'izin_lokasi'            => 0,
);

if (is_post()) {
    csrf_verify();
    $bagi_faskes = post('izin_bagi_faskes') === '1' ? 1 : 0;
    $ingatkan_kel = post('izin_ingatkan_keluarga') === '1' ? 1 : 0;
    $lokasi = post('izin_lokasi') === '1' ? 1 : 0;

    db()->prepare('UPDATE profil_kebutuhan SET izin_bagi_faskes = ?, izin_ingatkan_keluarga = ?, izin_lokasi = ? WHERE id_pasien = ?')
        ->execute(array($bagi_faskes, $ingatkan_kel, $lokasi, (int)$u['id_pasien']));
    refresh_session_user($u['id_user']);
    audit_log($u['id_user'], 'simpan_izin_awal', 'faskes=' . $bagi_faskes . ',kel=' . $ingatkan_kel . ',lok=' . $lokasi);
    flash_set('ok', 'Selamat datang di SETARA! Profil Anda siap.');
    redirect('pasien/beranda.php');
}

$page_title = 'Izin Data';
$back_url = url('auth/data_diri.php');
$step_label = 'Profil 3/3';
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Izin Data Anda</h1>
  <p class="muted">Anda memegang kendali penuh dan dapat mengubah atau mencabut izin ini kapan saja.</p>

  <form method="post" class="stack">
    <?php echo csrf_field(); ?>

    <div class="card row-between">
      <div class="grow">
        <strong>Bagi Profil Kebutuhan ke Faskes</strong>
        <div class="muted">Dokter &amp; petugas faskes mengetahui cara komunikasi dan aksesibilitas Anda.</div>
      </div>
      <label class="switch">
        <input type="checkbox" name="izin_bagi_faskes" value="1" <?php echo !empty($keb['izin_bagi_faskes']) ? 'checked' : ''; ?>>
        <span class="track"></span>
      </label>
    </div>

    <div class="card row-between">
      <div class="grow">
        <strong>Izinkan Keluarga Mengingatkan Obat</strong>
        <div class="muted">Keluarga yang Anda setujui dapat mengirim pengingat minum obat.</div>
      </div>
      <label class="switch">
        <input type="checkbox" name="izin_ingatkan_keluarga" value="1" <?php echo !empty($keb['izin_ingatkan_keluarga']) ? 'checked' : ''; ?>>
        <span class="track"></span>
      </label>
    </div>

    <div class="card row-between">
      <div class="grow">
        <strong>Gunakan Perkiraan Lokasi</strong>
        <div class="muted">Membantu mengurutkan faskes ramah disabilitas terdekat.</div>
      </div>
      <label class="switch">
        <input type="checkbox" name="izin_lokasi" value="1" <?php echo !empty($keb['izin_lokasi']) ? 'checked' : ''; ?>>
        <span class="track"></span>
      </label>
    </div>

    <button type="submit" class="btn btn-block mt-2">Simpan &amp; Masuk Beranda</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
