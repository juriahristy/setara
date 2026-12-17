<?php
/**
 * Tambah Anggota Keluarga Lain untuk memantau pasien (SETARA Plus; tetap butuh persetujuan pasien).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_common.php';

$u = require_role('keluarga');
$plus = require_plus($u['id_user']);
$patients = keluarga_approved_patients($u['id_user']);
$cur = keluarga_pick_patient($patients);
$error = '';

if ($plus && $cur && is_post()) {
    csrf_verify();
    $hp = normalize_hp(post('no_hp'));
    $hubungan = post('hubungan', 'Keluarga');
    $uq = db()->prepare("SELECT id_user, nama_lengkap FROM users WHERE no_hp = ? AND role = 'keluarga' LIMIT 1");
    $uq->execute(array($hp));
    $target = $uq->fetch();
    if (!$target) {
        $error = 'Akun keluarga dengan nomor HP tersebut belum terdaftar.';
    } elseif ((int)$target['id_user'] === (int)$u['id_user']) {
        $error = 'Anda sudah terhubung ke pasien ini.';
    } else {
        db()->prepare("INSERT INTO izin_akses (id_pasien, id_user, hubungan, lingkup, status) VALUES (?, ?, ?, ?, 'menunggu')")
            ->execute(array((int)$cur['id_pasien'], (int)$target['id_user'], $hubungan, $cur['lingkup']));
        audit_log($u['id_user'], 'undang_keluarga', 'target:' . $target['id_user'] . ' pasien:' . $cur['id_pasien']);
        flash_set('ok', 'Undangan dikirim ke ' . $target['nama_lengkap'] . '. Pasien tetap harus menyetujui di menu Izin Keluarga.');
        redirect('keluarga/tambah_keluarga.php');
    }
}

$page_title = 'Tambah Keluarga';
$back_url = url('keluarga/beranda.php');
$nav_active = 'beranda';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Tambah Anggota Keluarga</h1>

  <?php if (!$plus): ?>
    <?php render_locked_plus('Tambah Anggota Keluarga', 'Undang anggota keluarga lain untuk ikut memantau jadwal dan obat pasien yang sama (tetap memerlukan persetujuan pasien).'); ?>
  <?php elseif (!$cur): ?>
    <div class="card center"><p class="muted">Anda harus terhubung ke pasien terlebih dahulu.</p></div>
  <?php else: ?>
    <?php if ($error !== ''): ?>
      <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="post" class="card stack">
      <?php echo csrf_field(); ?>
      <p class="muted">Undang akun keluarga lain untuk memantau <strong><?php echo e($cur['nama_lengkap']); ?></strong>. Pasien tetap harus menyetujui permintaan ini.</p>
      <label class="field">
        <span class="lbl">Nomor HP Anggota Keluarga Terdaftar</span>
        <input type="tel" name="no_hp" class="input" inputmode="numeric" placeholder="0812xxxxxxxx" required>
      </label>
      <label class="field">
        <span class="lbl">Hubungan dengan Pasien</span>
        <input type="text" name="hubungan" class="input" placeholder="Adik / Kakak / Pasangan" required>
      </label>
      <button type="submit" class="btn btn-block">Kirim Undangan Persetujuan</button>
    </form>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
