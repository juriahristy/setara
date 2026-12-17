<?php
/**
 * A8 Data Diri (Pasien): Nama Lengkap, Tgl Lahir, NIK/BPJS, Kontak Darurat, Faskes langganan.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$p = !empty($u['pasien']) ? $u['pasien'] : array();
$faskes_list = db()->query("SELECT id_faskes, nama_faskes, kota FROM faskes WHERE status_verifikasi = 'terverifikasi' ORDER BY nama_faskes")->fetchAll();
$error = '';

if (is_post()) {
    csrf_verify();
    $nama = post('nama_lengkap');
    $tgl = post('tanggal_lahir');
    $nik = preg_replace('/\D/', '', post('nik'));
    $bpjs = preg_replace('/\D/', '', post('no_bpjs'));
    $darurat = normalize_hp(post('kontak_darurat'));
    $catatan_faskes = post('faskes_langganan');

    if (strlen($nama) < 2) {
        $error = 'Nama lengkap minimal 2 huruf.';
    } elseif ($nik !== '' && strlen($nik) !== 16) {
        $error = 'NIK harus 16 digit jika diisi.';
    } else {
        db()->prepare('UPDATE users SET nama_lengkap = ? WHERE id_user = ?')->execute(array($nama, $u['id_user']));
        db()->prepare('UPDATE pasien SET nik = ?, no_bpjs = ?, tanggal_lahir = ?, kontak_darurat = ? WHERE id_pasien = ?')
            ->execute(array(
                $nik !== '' ? $nik : null,
                $bpjs !== '' ? $bpjs : null,
                $tgl !== '' ? $tgl : null,
                $darurat !== '' ? $darurat : null,
                (int)$u['id_pasien']
            ));
        if ($catatan_faskes !== '') {
            db()->prepare('UPDATE profil_kebutuhan SET catatan = ? WHERE id_pasien = ?')
                ->execute(array('Faskes langganan: ' . $catatan_faskes, (int)$u['id_pasien']));
        }
        refresh_session_user($u['id_user']);
        audit_log($u['id_user'], 'simpan_data_diri', 'pasien:' . $u['id_pasien']);
        redirect('auth/izin_data.php');
    }
}

$page_title = 'Data Diri';
$back_url = url('auth/kebutuhan.php');
$step_label = 'Profil 2/3';
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Data Diri</h1>
  <p class="muted">NIK dan nomor kontak akan disamarkan di tampilan layar demi keamanan.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="stack">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="lbl">Nama Lengkap</span>
      <input type="text" name="nama_lengkap" class="input" value="<?php echo e($u['nama_lengkap']); ?>" required>
    </label>

    <label class="field">
      <span class="lbl">Tanggal Lahir</span>
      <input type="date" name="tanggal_lahir" class="input" value="<?php echo e(isset($p['tanggal_lahir']) ? $p['tanggal_lahir'] : ''); ?>">
    </label>

    <label class="field">
      <span class="lbl">NIK (16 digit, opsional)</span>
      <input type="text" name="nik" class="input" inputmode="numeric" maxlength="16" value="<?php echo e(isset($p['nik']) ? $p['nik'] : ''); ?>" placeholder="3674xxxxxxxxxxxx">
    </label>

    <label class="field">
      <span class="lbl">Nomor BPJS (opsional)</span>
      <input type="text" name="no_bpjs" class="input" inputmode="numeric" maxlength="20" value="<?php echo e(isset($p['no_bpjs']) ? $p['no_bpjs'] : ''); ?>" placeholder="0001xxxxxxxxx">
    </label>

    <label class="field">
      <span class="lbl">Kontak Darurat (No. HP)</span>
      <input type="tel" name="kontak_darurat" class="input" inputmode="numeric" value="<?php echo e(isset($p['kontak_darurat']) ? $p['kontak_darurat'] : ''); ?>" placeholder="0812xxxxxxxx">
    </label>

    <label class="field">
      <span class="lbl">Faskes / Puskesmas Langganan</span>
      <select name="faskes_langganan" class="input">
        <option value="">-- Pilih faskes langganan --</option>
        <?php foreach ($faskes_list as $f): ?>
          <option value="<?php echo e($f['nama_faskes']); ?>"><?php echo e($f['nama_faskes'] . ' (' . $f['kota'] . ')'); ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <button type="submit" class="btn btn-block">Simpan &amp; Lanjut →</button>
  </form>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
