<?php
/**
 * Profil Faskes & Centang Fasilitas Aksesibilitas.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$u = require_fungsi('admin');
$staf = $u['staf'];
$id_faskes = (int)$staf['id_faskes'];
require_faskes_aktif($id_faskes, true);

if (is_post()) {
    csrf_verify();
    $nama = post('nama_faskes');
    $kota = post('kota');
    $alamat = post('alamat');
    $kursi = post('akses_kursi_roda') === '1' ? 1 : 0;
    $toilet = post('toilet_aksesibel') === '1' ? 1 : 0;
    $parkir = post('parkir_aksesibel') === '1' ? 1 : 0;
    $tulis = post('komunikasi_tertulis') === '1' ? 1 : 0;

    if (strlen($nama) >= 3) {
        db()->prepare('UPDATE faskes SET nama_faskes = ?, kota = ?, alamat = ?, akses_kursi_roda = ?, toilet_aksesibel = ?, parkir_aksesibel = ?, komunikasi_tertulis = ? WHERE id_faskes = ?')
            ->execute(array($nama, $kota, $alamat, $kursi, $toilet, $parkir, $tulis, $id_faskes));
        refresh_session_user($u['id_user']);
        audit_log($u['id_user'], 'update_profil_faskes', 'faskes:' . $id_faskes);
        flash_set('ok', 'Profil dan fasilitas aksesibilitas faskes diperbarui.');
    } else {
        flash_set('err', 'Nama faskes tidak boleh kosong.');
    }
    redirect('faskes/admin/profil.php');
}

$fq = db()->prepare('SELECT * FROM faskes WHERE id_faskes = ?');
$fq->execute(array($id_faskes));
$f = $fq->fetch();

$page_title = 'Profil Faskes';
$back_url = url('faskes/admin/antrean.php');
$nav_active = 'profil';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <div class="row-between">
    <h1>Profil Faskes</h1>
    <span class="badge <?php echo $f['status_verifikasi'] === 'terverifikasi' ? 'badge-green' : 'badge-yellow'; ?>"><?php echo e($f['status_verifikasi']); ?></span>
  </div>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="lbl">Nama Faskes</span>
      <input type="text" name="nama_faskes" class="input" value="<?php echo e($f['nama_faskes']); ?>" required>
    </label>
    <label class="field">
      <span class="lbl">Kota</span>
      <input type="text" name="kota" class="input" value="<?php echo e($f['kota']); ?>" required>
    </label>
    <label class="field">
      <span class="lbl">Alamat Lengkap</span>
      <textarea name="alamat" class="input" rows="2" required><?php echo e($f['alamat']); ?></textarea>
    </label>

    <div class="field">
      <span class="lbl">Fasilitas Aksesibilitas</span>
      <label class="check"><input type="checkbox" name="akses_kursi_roda" value="1" <?php echo $f['akses_kursi_roda'] ? 'checked' : ''; ?>> ♿ Akses Kursi Roda / Jalur Landai</label>
      <label class="check"><input type="checkbox" name="toilet_aksesibel" value="1" <?php echo $f['toilet_aksesibel'] ? 'checked' : ''; ?>> 🚻 Toilet Aksesibel</label>
      <label class="check"><input type="checkbox" name="parkir_aksesibel" value="1" <?php echo $f['parkir_aksesibel'] ? 'checked' : ''; ?>> 🅿️ Parkir Disabilitas</label>
      <label class="check"><input type="checkbox" name="komunikasi_tertulis" value="1" <?php echo $f['komunikasi_tertulis'] ? 'checked' : ''; ?>> ✍️ Layanan Komunikasi Tertulis</label>
    </div>

    <button type="submit" class="btn btn-block">Simpan Profil Faskes</button>
  </form>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
