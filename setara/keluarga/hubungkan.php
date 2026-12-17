<?php
/**
 * C3 Hubungkan Akun Pasien lewat CarePassword (Gratis).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('keluarga');
$id_user = (int)$u['id_user'];
$error = '';

if (is_post()) {
    csrf_verify();
    $kode = strtoupper(post('kode'));
    $hubungan = post('hubungan', 'Keluarga');
    if (strlen($kode) < 4) {
        $error = 'Masukkan kode CarePassword 6 karakter dari pasien.';
    } else {
        $cq = db()->prepare("SELECT cp.*, p.id_pasien FROM care_password cp JOIN pasien p ON p.id_pasien = cp.id_pasien WHERE cp.status = 'aktif' AND cp.berlaku_sampai >= NOW() ORDER BY cp.id_care DESC");
        $cq->execute();
        $matched = null;
        foreach ($cq->fetchAll() as $row) {
            if (password_verify($kode, $row['kode_hash'])) {
                $matched = $row;
                break;
            }
        }
        if (!$matched) {
            $error = 'CarePassword tidak valid, sudah dipakai, atau kedaluwarsa.';
        } else {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("UPDATE care_password SET status = 'dipakai' WHERE id_care = ?")->execute(array((int)$matched['id_care']));
                $pdo->prepare("INSERT INTO izin_akses (id_pasien, id_user, hubungan, lingkup, status) VALUES (?, ?, ?, ?, 'menunggu')")
                    ->execute(array((int)$matched['id_pasien'], $id_user, $hubungan, $matched['lingkup']));
                $pdo->commit();
                audit_log($id_user, 'ajukan_izin_carepassword', 'pasien:' . $matched['id_pasien']);
                flash_set('ok', 'Permintaan terhubung terkirim! Menunggu persetujuan pasien di menu Izin Keluarga.');
                redirect('keluarga/hubungkan.php');
            } catch (Exception $ex) {
                $pdo->rollBack();
                $error = 'Gagal menghubungkan akun pasien.';
            }
        }
    }
}

$listQ = db()->prepare("SELECT ia.*, u.nama_lengkap, u.no_hp FROM izin_akses ia JOIN pasien p ON p.id_pasien = ia.id_pasien JOIN users u ON u.id_user = p.id_user WHERE ia.id_user = ? ORDER BY ia.id_izin DESC");
$listQ->execute(array($id_user));
$links = $listQ->fetchAll();

$page_title = 'Hubungkan Pasien';
$back_url = url('keluarga/beranda.php');
$nav_active = 'beranda';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Hubungkan Akun Pasien</h1>
  <p class="muted">Masukkan CarePassword yang dibuat pasien. Setelah diajukan, pasien harus menyetujui permintaan Anda.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="lbl">CarePassword (6 Karakter)</span>
      <input type="text" name="kode" class="input" maxlength="12" placeholder="Contoh: AB3XYZ" style="text-transform:uppercase;letter-spacing:3px;font-weight:800;" required>
    </label>
    <label class="field">
      <span class="lbl">Hubungan dengan Pasien</span>
      <input type="text" name="hubungan" class="input" value="Anak" placeholder="Anak / Pasangan / Wali" required>
    </label>
    <button type="submit" class="btn btn-block">Hubungkan</button>
  </form>

  <h2>Status Koneksi Pasien</h2>
  <?php if (empty($links)): ?>
    <div class="card"><p class="muted">Belum ada permintaan koneksi pasien.</p></div>
  <?php else: ?>
    <?php foreach ($links as $lk):
      $bcls = 'badge-gray';
      if ($lk['status'] === 'disetujui') $bcls = 'badge-green';
      elseif ($lk['status'] === 'menunggu') $bcls = 'badge-yellow';
      elseif ($lk['status'] === 'ditolak' || $lk['status'] === 'dicabut') $bcls = 'badge-red';
    ?>
      <div class="card row-between">
        <div>
          <strong><?php echo e($lk['nama_lengkap']); ?></strong>
          <div class="muted"><?php echo e($lk['hubungan'] . ' · ' . mask_hp($lk['no_hp'])); ?></div>
          <small class="muted">Lingkup: <?php echo e($lk['lingkup']); ?></small>
        </div>
        <span class="badge <?php echo $bcls; ?>"><?php echo e(ucfirst($lk['status'])); ?></span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
