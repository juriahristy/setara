<?php
/**
 * CarePassword Pasien: buat kode rahasia 6 karakter (15 menit, sekali pakai), tampilkan, salin, atau cabut.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_pasien = (int)$u['id_pasien'];

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', 'buat');
    if ($aksi === 'buat') {
        $lingkup_arr = isset($_POST['lingkup']) && is_array($_POST['lingkup']) ? $_POST['lingkup'] : array('jadwal', 'antrean');
        $allowed = array('jadwal', 'antrean', 'obat', 'riwayat', 'laporan');
        $clean = array();
        foreach ($lingkup_arr as $l) {
            if (in_array($l, $allowed, true)) {
                $clean[] = $l;
            }
        }
        if (empty($clean)) {
            $clean = array('jadwal', 'antrean');
        }
        $lingkup = implode(',', $clean);

        // Nonaktifkan kode aktif sebelumnya agar tetap bersih
        db()->prepare("UPDATE care_password SET status = 'dicabut' WHERE id_pasien = ? AND status = 'aktif'")->execute(array($id_pasien));

        $kode = generate_code(6); // huruf besar + angka tanpa 0/O/1/I
        $hash = password_hash($kode, PASSWORD_DEFAULT);
        $berlaku = date('Y-m-d H:i:s', time() + 900); // 15 menit

        db()->prepare('INSERT INTO care_password (id_pasien, kode_hash, kode_tampil, lingkup, berlaku_sampai) VALUES (?, ?, ?, ?, ?)')
            ->execute(array($id_pasien, $hash, $kode, $lingkup, $berlaku));

        audit_log($u['id_user'], 'buat_carepassword', 'lingkup:' . $lingkup);
        flash_set('ok', 'CarePassword baru berhasil dibuat (berlaku 15 menit, sekali pakai).');
    } elseif ($aksi === 'cabut') {
        $id_care = (int)post('id_care', 0);
        db()->prepare("UPDATE care_password SET status = 'dicabut' WHERE id_care = ? AND id_pasien = ?")->execute(array($id_care, $id_pasien));
        audit_log($u['id_user'], 'cabut_carepassword', 'care:' . $id_care);
        flash_set('ok', 'CarePassword dicabut.');
    }
    redirect('pasien/carepassword.php');
}

$aktifQ = db()->prepare("SELECT * FROM care_password WHERE id_pasien = ? AND status = 'aktif' AND berlaku_sampai >= NOW() ORDER BY id_care DESC LIMIT 1");
$aktifQ->execute(array($id_pasien));
$aktif = $aktifQ->fetch();

$riwayatQ = db()->prepare('SELECT * FROM care_password WHERE id_pasien = ? ORDER BY id_care DESC LIMIT 8');
$riwayatQ->execute(array($id_pasien));
$riwayat_kode = $riwayatQ->fetchAll();

$page_title = 'CarePassword';
$back_url = url('pasien/profil.php');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>CarePassword</h1>
  <p class="muted">Kode rahasia 6 karakter, berlaku 15 menit dan sekali pakai, untuk menghubungkan keluarga atau membuka data di loket faskes.</p>

  <?php if ($aktif): ?>
    <div class="card stack">
      <div class="row-between">
        <strong>Kode Aktif Saat Ini</strong>
        <span class="badge badge-green">Berlaku s/d <?php echo e(date('H:i', strtotime($aktif['berlaku_sampai']))); ?></span>
      </div>
      <div class="care-code-display" id="careCodeText"><?php echo e($aktif['kode_tampil']); ?></div>
      <small class="muted">Lingkup izin: <strong><?php echo e($aktif['lingkup']); ?></strong></small>
      <div class="grid-2">
        <button type="button" class="btn btn-outline" id="btnCopyCare">Salin Kode</button>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="aksi" value="cabut">
          <input type="hidden" name="id_care" value="<?php echo (int)$aktif['id_care']; ?>">
          <button type="submit" class="btn btn-danger w-100">Cabut Kode</button>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="aksi" value="buat">
    <h3>Buat CarePassword Baru</h3>
    <div class="field">
      <span class="lbl">Data yang Diizinkan</span>
      <label class="check"><input type="checkbox" name="lingkup[]" value="jadwal" checked> Jadwal Konsultasi</label>
      <label class="check"><input type="checkbox" name="lingkup[]" value="antrean" checked> Nomor Antrean</label>
      <label class="check"><input type="checkbox" name="lingkup[]" value="obat" checked> Jadwal Obat</label>
      <label class="check"><input type="checkbox" name="lingkup[]" value="riwayat" checked> Riwayat Berobat</label>
      <label class="check"><input type="checkbox" name="lingkup[]" value="laporan" checked> Laporan Kepatuhan</label>
    </div>
    <button type="submit" class="btn btn-block">Buat Kode 6 Karakter</button>
  </form>

  <div class="card stack">
    <h3>Riwayat Kode CarePassword</h3>
    <?php if (empty($riwayat_kode)): ?>
      <p class="muted">Belum pernah membuat CarePassword.</p>
    <?php else: ?>
      <?php foreach ($riwayat_kode as $rk): ?>
        <div class="row-between">
          <div>
            <strong><?php echo $rk['status'] === 'aktif' ? e($rk['kode_tampil']) : '••••••'; ?></strong>
            <small class="muted" style="display:block;"><?php echo e($rk['lingkup'] . ' · ' . date('d/m H:i', strtotime($rk['dibuat_pada']))); ?></small>
          </div>
          <span class="badge <?php echo $rk['status'] === 'aktif' ? 'badge-green' : ($rk['status'] === 'dipakai' ? 'badge-blue' : 'badge-red'); ?>">
            <?php echo e($rk['status']); ?>
          </span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<script>
  (function () {
    var btn = document.getElementById('btnCopyCare');
    var txt = document.getElementById('careCodeText');
    if (btn && txt) {
      btn.addEventListener('click', function () {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(txt.textContent.trim()).then(function () {
            window.setaraToast('CarePassword disalin!', 'ok');
          });
        } else {
          window.setaraToast('Kode Anda: ' + txt.textContent.trim(), 'ok');
        }
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
