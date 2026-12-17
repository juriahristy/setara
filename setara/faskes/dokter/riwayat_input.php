<?php
/**
 * Input Riwayat Berobat Offline oleh Dokter (cari pasien lewat CarePassword atau Kode Booking).
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$u = require_fungsi('dokter');
$staf = $u['staf'];
require_faskes_aktif((int)$staf['id_faskes'], false);
$id_staf = (int)$staf['id_staf'];
$id_faskes = (int)$staf['id_faskes'];

$pasien_found = isset($_SESSION['dokter_pasien_ctx']) ? $_SESSION['dokter_pasien_ctx'] : null;
$error = '';

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', '');

    if ($aksi === 'cari') {
        $kode = strtoupper(post('kode'));
        if ($kode === '') {
            $error = 'Masukkan CarePassword atau Kode Booking pasien.';
        } else {
            // Cek kode booking dulu
            $bq = db()->prepare("SELECT b.id_booking, b.id_pasien, u.nama_lengkap, pk.jenis_kebutuhan, pk.cara_komunikasi
                                 FROM booking b
                                 JOIN pasien p ON p.id_pasien = b.id_pasien
                                 JOIN users u ON u.id_user = p.id_user
                                 LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = b.id_pasien
                                 WHERE b.kode_booking = ? AND b.id_faskes = ? LIMIT 1");
            $bq->execute(array($kode, $id_faskes));
            $bRow = $bq->fetch();
            if ($bRow) {
                $pasien_found = $bRow;
                $_SESSION['dokter_pasien_ctx'] = $pasien_found;
                audit_log($u['id_user'], 'dokter_buka_pasien_booking', $kode);
            } else {
                // Cek CarePassword aktif
                $cq = db()->prepare("SELECT cp.*, p.id_pasien, u.nama_lengkap, pk.jenis_kebutuhan, pk.cara_komunikasi, pk.izin_bagi_faskes
                                     FROM care_password cp
                                     JOIN pasien p ON p.id_pasien = cp.id_pasien
                                     JOIN users u ON u.id_user = p.id_user
                                     LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = p.id_pasien
                                     WHERE cp.status = 'aktif' AND cp.berlaku_sampai >= NOW()
                                     ORDER BY cp.id_care DESC");
                $cq->execute();
                $matched = null;
                foreach ($cq->fetchAll() as $row) {
                    if (password_verify($kode, $row['kode_hash'])) {
                        $matched = $row;
                        break;
                    }
                }
                if (!$matched) {
                    $error = 'Kode tidak ditemukan atau sudah kedaluwarsa.';
                } elseif ((int)$matched['izin_bagi_faskes'] !== 1) {
                    $error = 'Pasien menonaktifkan izin berbagi data ke faskes.';
                } else {
                    db()->prepare("UPDATE care_password SET status = 'dipakai' WHERE id_care = ?")->execute(array((int)$matched['id_care']));
                    $pasien_found = $matched;
                    $_SESSION['dokter_pasien_ctx'] = $pasien_found;
                    audit_log($u['id_user'], 'dokter_buka_carepassword', 'pasien:' . $matched['id_pasien']);
                }
            }
        }
    } elseif ($aksi === 'simpan' && $pasien_found) {
        $keluhan = post('keluhan');
        $diag = post('diagnosis_ringkas');
        $ring = post('ringkasan');
        if ($keluhan === '' || $diag === '') {
            $error = 'Keluhan dan diagnosis ringkas wajib diisi.';
        } else {
            db()->prepare("INSERT INTO riwayat_berobat (id_pasien, id_staf, id_faskes, tanggal, keluhan, diagnosis_ringkas, ringkasan, jenis) VALUES (?, ?, ?, CURDATE(), ?, ?, ?, 'offline')")
                ->execute(array((int)$pasien_found['id_pasien'], $id_staf, $id_faskes, $keluhan, $diag, $ring));
            audit_log($u['id_user'], 'input_riwayat_offline', 'pasien:' . $pasien_found['id_pasien']);
            unset($_SESSION['dokter_pasien_ctx']);
            flash_set('ok', 'Riwayat berobat offline berhasil disimpan.');
            redirect('faskes/dokter/riwayat_input.php');
        }
    } elseif ($aksi === 'reset_cari') {
        unset($_SESSION['dokter_pasien_ctx']);
        redirect('faskes/dokter/riwayat_input.php');
    }
}

$page_title = 'Input Riwayat Offline';
$back_url = url('faskes/dokter/beranda.php');
$nav_active = 'riwayat';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <h1>Input Riwayat Berobat</h1>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <?php if (!$pasien_found): ?>
    <form method="post" class="card stack">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="aksi" value="cari">
      <label class="field">
        <span class="lbl">CarePassword atau Kode Booking Pasien</span>
        <input type="text" name="kode" class="input" placeholder="Contoh: AB3XYZ atau BK-..." required>
        <span class="help">CarePassword berlaku 15 menit dan sekali pakai.</span>
      </label>
      <button type="submit" class="btn btn-block">Cari Pasien</button>
    </form>
  <?php else: ?>
    <div class="card stack">
      <div class="row-between">
        <strong><?php echo e($pasien_found['nama_lengkap']); ?></strong>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="aksi" value="reset_cari">
          <button type="submit" class="btn btn-sm btn-outline">Ganti Pasien</button>
        </form>
      </div>
      <div class="badge-row"><?php echo render_kebutuhan_badges($pasien_found['jenis_kebutuhan']); ?></div>
      <small class="muted">Komunikasi: <?php echo e($pasien_found['cara_komunikasi'] ? $pasien_found['cara_komunikasi'] : 'Standar'); ?></small>
    </div>

    <form method="post" class="card stack">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="aksi" value="simpan">
      <label class="field">
        <span class="lbl">Keluhan Utama</span>
        <input type="text" name="keluhan" class="input" required placeholder="Contoh: Demam 2 hari">
      </label>
      <label class="field">
        <span class="lbl">Diagnosis Ringkas</span>
        <input type="text" name="diagnosis_ringkas" class="input" required placeholder="Contoh: Observasi febris">
      </label>
      <label class="field">
        <span class="lbl">Ringkasan Pemeriksaan &amp; Anjuran</span>
        <textarea name="ringkasan" class="input" rows="3" placeholder="Catatan hasil pemeriksaan dan saran tindak lanjut..."></textarea>
      </label>
      <button type="submit" class="btn btn-block">Simpan Riwayat Berobat</button>
    </form>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
