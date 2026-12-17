<?php
/**
 * CarePassword Admin Faskes: buka data pasien sekali pakai sesuai lingkup & izin Bagi ke Faskes.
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

$data_pasien = null;
$lingkup = array();
$error = '';

if (is_post()) {
    csrf_verify();
    $kode = strtoupper(post('kode'));
    if (strlen($kode) < 4) {
        $error = 'Masukkan kode CarePassword dari pasien.';
    } else {
        $cq = db()->prepare("SELECT cp.*, p.id_pasien, p.nik, p.no_bpjs, p.tanggal_lahir, p.kontak_darurat,
                                    u.nama_lengkap, u.no_hp,
                                    pk.jenis_kebutuhan, pk.cara_komunikasi, pk.izin_bagi_faskes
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
            $error = 'CarePassword tidak valid, sudah dipakai, atau kedaluwarsa.';
        } elseif ((int)$matched['izin_bagi_faskes'] !== 1) {
            $error = 'Pasien menonaktifkan izin berbagi data ke Faskes.';
        } else {
            db()->prepare("UPDATE care_password SET status = 'dipakai' WHERE id_care = ?")->execute(array((int)$matched['id_care']));
            audit_log($u['id_user'], 'admin_buka_carepassword', 'pasien:' . $matched['id_pasien'] . ' lingkup:' . $matched['lingkup']);

            $data_pasien = $matched;
            $lingkup = array_map('trim', explode(',', $matched['lingkup']));

            // Ambil data tambahan sesuai lingkup
            $id_p = (int)$matched['id_pasien'];
            $data_pasien['jadwal'] = array();
            $data_pasien['riwayat'] = array();
            $data_pasien['obat'] = array();

            if (in_array('jadwal', $lingkup, true) || in_array('antrean', $lingkup, true)) {
                $jq = db()->prepare("SELECT b.tanggal, b.jam_mulai, b.jenis_layanan, b.status, a.nomor_antrean FROM booking b LEFT JOIN antrean a ON a.id_booking = b.id_booking WHERE b.id_pasien = ? ORDER BY b.tanggal DESC LIMIT 5");
                $jq->execute(array($id_p));
                $data_pasien['jadwal'] = $jq->fetchAll();
            }
            if (in_array('riwayat', $lingkup, true)) {
                $rq = db()->prepare("SELECT tanggal, keluhan, diagnosis_ringkas, jenis FROM riwayat_berobat WHERE id_pasien = ? ORDER BY tanggal DESC LIMIT 5");
                $rq->execute(array($id_p));
                $data_pasien['riwayat'] = $rq->fetchAll();
            }
            if (in_array('obat', $lingkup, true)) {
                $oq = db()->prepare("SELECT nama_obat, waktu, status FROM jadwal_obat WHERE id_pasien = ? ORDER BY waktu DESC LIMIT 5");
                $oq->execute(array($id_p));
                $data_pasien['obat'] = $oq->fetchAll();
            }
        }
    }
}

$page_title = 'Buka CarePassword';
$back_url = url('faskes/admin/antrean.php');
$nav_active = 'care';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <h1>CarePassword Pasien</h1>
  <p class="muted">Masukkan kode 6 karakter dari pasien untuk membuka data sesuai lingkup izin. Setiap pembukaan tercatat di audit log.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="lbl">Kode CarePassword (6 Karakter)</span>
      <input type="text" name="kode" class="input" maxlength="12" placeholder="Contoh: AB3XYZ" style="text-transform:uppercase;letter-spacing:3px;font-weight:800;" required>
    </label>
    <button type="submit" class="btn btn-block">Buka Data Pasien</button>
  </form>

  <?php if ($data_pasien): ?>
    <div class="card stack">
      <div class="row-between">
        <h2><?php echo e($data_pasien['nama_lengkap']); ?></h2>
        <span class="badge badge-green">Terbuka Sekali Pakai</span>
      </div>
      <div class="muted">HP: <?php echo e(mask_hp($data_pasien['no_hp'])); ?> · NIK: <?php echo e(mask_nik($data_pasien['nik'])); ?></div>
      <div class="badge-row"><?php echo render_kebutuhan_badges($data_pasien['jenis_kebutuhan']); ?></div>
      <small><strong>Cara komunikasi:</strong> <?php echo e($data_pasien['cara_komunikasi'] ? $data_pasien['cara_komunikasi'] : 'Standar'); ?></small>
      <small class="muted">Lingkup izin: <?php echo e($data_pasien['lingkup']); ?></small>
    </div>

    <?php if (!empty($data_pasien['jadwal'])): ?>
      <div class="card stack">
        <h3>Jadwal &amp; Antrean</h3>
        <?php foreach ($data_pasien['jadwal'] as $j): ?>
          <div class="row-between">
            <span><?php echo e(tanggal_indo($j['tanggal']) . ' ' . substr($j['jam_mulai'], 0, 5) . ' (' . $j['jenis_layanan'] . ')'); ?></span>
            <strong><?php echo e($j['nomor_antrean'] ? $j['nomor_antrean'] : $j['status']); ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($data_pasien['riwayat'])): ?>
      <div class="card stack">
        <h3>Riwayat Berobat</h3>
        <?php foreach ($data_pasien['riwayat'] as $r): ?>
          <div>
            <strong><?php echo e($r['diagnosis_ringkas']); ?></strong>
            <small class="muted" style="display:block;"><?php echo e(tanggal_indo($r['tanggal']) . ' · ' . $r['keluhan']); ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($data_pasien['obat'])): ?>
      <div class="card stack">
        <h3>Jadwal Obat</h3>
        <?php foreach ($data_pasien['obat'] as $o): ?>
          <div class="row-between">
            <span><?php echo e($o['nama_obat']); ?></span>
            <span class="badge"><?php echo e($o['status']); ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
