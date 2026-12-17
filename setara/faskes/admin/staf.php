<?php
/**
 * Kelola Staf Faskes: tambah akun Dokter/Apoteker (status awal menunggu verifikasi STR/SIP).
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

$error = '';
if (is_post()) {
    csrf_verify();
    $nama = post('nama_lengkap');
    $hp = normalize_hp(post('no_hp'));
    $fungsi = post('fungsi', 'dokter');
    $spes = post('spesialisasi');
    $str_sip = post('no_str_sip');
    $pin = preg_replace('/\D/', '', post('pin', '123456'));

    if (strlen($nama) < 2 || strlen($hp) < 9 || strlen($pin) !== 6) {
        $error = 'Nama, nomor HP, dan PIN 6 digit wajib valid.';
    } elseif (!in_array($fungsi, array('dokter', 'apoteker'), true)) {
        $error = 'Fungsi staf hanya Dokter atau Apoteker.';
    } elseif (strlen($str_sip) < 4) {
        $error = 'Nomor STR/SIP wajib diisi.';
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $hash = password_hash($pin, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO users (nama_lengkap, no_hp, pin_hash, role) VALUES (?, ?, ?, 'faskes')")
                ->execute(array($nama, $hp, $hash));
            $uid = (int)$pdo->lastInsertId();
            $kode_dr = ($fungsi === 'dokter') ? ('D' . str_pad((string)$uid, 4, '0', STR_PAD_LEFT)) : null;
            $pdo->prepare("INSERT INTO staf_faskes (id_user, id_faskes, fungsi, spesialisasi, kode_dokter, no_str_sip, status_verifikasi) VALUES (?, ?, ?, ?, ?, ?, 'menunggu')")
                ->execute(array($uid, $id_faskes, $fungsi, $spes !== '' ? $spes : null, $kode_dr, $str_sip));
            $pdo->commit();
            audit_log($u['id_user'], 'tambah_staf_faskes', $fungsi . ':' . mask_hp($hp));
            flash_set('ok', 'Staf baru ditambahkan (menunggu verifikasi STR/SIP).');
            redirect('faskes/admin/staf.php');
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = 'Gagal menambah staf: nomor HP mungkin sudah terdaftar.';
        }
    }
}

$sq = db()->prepare('SELECT s.*, u.nama_lengkap, u.no_hp FROM staf_faskes s JOIN users u ON u.id_user = s.id_user WHERE s.id_faskes = ? ORDER BY s.id_staf DESC');
$sq->execute(array($id_faskes));
$staf_list = $sq->fetchAll();

$page_title = 'Kelola Staf';
$back_url = url('faskes/admin/antrean.php');
$nav_active = 'staf';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <h1>Staf Faskes</h1>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <h3>Tambah Dokter / Apoteker</h3>
    <label class="field">
      <span class="lbl">Nama Lengkap &amp; Gelar</span>
      <input type="text" name="nama_lengkap" class="input" placeholder="dr. Budi Santoso" required>
    </label>
    <div class="grid-2">
      <label class="field">
        <span class="lbl">Nomor HP</span>
        <input type="tel" name="no_hp" class="input" inputmode="numeric" placeholder="0812xxxxxxxx" required>
      </label>
      <label class="field">
        <span class="lbl">PIN Awal (6 digit)</span>
        <input type="text" name="pin" class="input" inputmode="numeric" maxlength="6" value="123456" required>
      </label>
    </div>
    <div class="grid-2">
      <label class="field">
        <span class="lbl">Fungsi</span>
        <select name="fungsi" class="input">
          <option value="dokter">Dokter</option>
          <option value="apoteker">Apoteker</option>
        </select>
      </label>
      <label class="field">
        <span class="lbl">No. STR / SIP</span>
        <input type="text" name="no_str_sip" class="input" placeholder="STR-..." required>
      </label>
    </div>
    <label class="field">
      <span class="lbl">Spesialisasi (khusus Dokter)</span>
      <input type="text" name="spesialisasi" class="input" placeholder="Umum / Penyakit Dalam">
    </label>
    <button type="submit" class="btn btn-block">Simpan Staf</button>
  </form>

  <h2>Daftar Staf</h2>
  <?php foreach ($staf_list as $s): ?>
    <div class="card row-between">
      <div>
        <strong><?php echo e($s['nama_lengkap']); ?></strong>
        <div class="muted"><?php echo e(ucfirst($s['fungsi']) . ' · ' . mask_hp($s['no_hp']) . ($s['no_str_sip'] ? ' · ' . $s['no_str_sip'] : '')); ?></div>
      </div>
      <span class="badge <?php echo $s['status_verifikasi'] === 'terverifikasi' ? 'badge-green' : ($s['status_verifikasi'] === 'ditolak' ? 'badge-red' : 'badge-yellow'); ?>">
        <?php echo e($s['status_verifikasi']); ?>
      </span>
    </div>
  <?php endforeach; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
