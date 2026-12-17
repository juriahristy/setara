<?php
/**
 * Apoteker - Kelola Resep: buat resep dari riwayat, ubah status, stok berkurang otomatis saat diambil.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$u = require_fungsi('apoteker');
$staf = $u['staf'];
$id_faskes = (int)$staf['id_faskes'];
$id_staf = (int)$staf['id_staf'];
require_faskes_aktif($id_faskes, false);

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', '');

    if ($aksi === 'buat_resep') {
        $id_riwayat = (int)post('id_riwayat', 0);
        $nama_obat = post('nama_obat');
        $dosis = post('dosis');
        $aturan = post('aturan');
        $jumlah = max(1, (int)post('jumlah', 1));

        $rq = db()->prepare('SELECT id_pasien FROM riwayat_berobat WHERE id_riwayat = ? AND id_faskes = ? LIMIT 1');
        $rq->execute(array($id_riwayat, $id_faskes));
        $riw = $rq->fetch();
        if ($riw && $nama_obat !== '' && $dosis !== '') {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $pdo->prepare("INSERT INTO resep (id_riwayat, id_pasien, id_staf, status) VALUES (?, ?, ?, 'baru')")
                    ->execute(array($id_riwayat, (int)$riw['id_pasien'], $id_staf));
                $id_resep = (int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO resep_item (id_resep, nama_obat, dosis, aturan, jumlah) VALUES (?, ?, ?, ?, ?)')
                    ->execute(array($id_resep, $nama_obat, $dosis, $aturan, $jumlah));
                $pdo->commit();
                audit_log($u['id_user'], 'buat_resep', 'resep:' . $id_resep);
                flash_set('ok', 'Resep baru berhasil dibuat.');
            } catch (Exception $ex) {
                $pdo->rollBack();
                flash_set('err', 'Gagal membuat resep.');
            }
        } else {
            flash_set('err', 'Lengkapi data riwayat, nama obat, dan dosis.');
        }
    } elseif ($aksi === 'tambah_item') {
        $id_resep = (int)post('id_resep', 0);
        $nama_obat = post('nama_obat');
        $dosis = post('dosis');
        $aturan = post('aturan');
        $jumlah = max(1, (int)post('jumlah', 1));

        $cek = db()->prepare('SELECT r.id_resep FROM resep r JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat WHERE r.id_resep = ? AND rb.id_faskes = ? LIMIT 1');
        $cek->execute(array($id_resep, $id_faskes));
        if ($cek->fetch() && $nama_obat !== '' && $dosis !== '') {
            db()->prepare('INSERT INTO resep_item (id_resep, nama_obat, dosis, aturan, jumlah) VALUES (?, ?, ?, ?, ?)')
                ->execute(array($id_resep, $nama_obat, $dosis, $aturan, $jumlah));
            flash_set('ok', 'Item obat ditambahkan ke resep.');
        }
    } elseif ($aksi === 'ubah_status') {
        $id_resep = (int)post('id_resep', 0);
        $new_st = post('status', '');
        if (in_array($new_st, array('baru', 'disiapkan', 'siap_diambil', 'diambil'), true)) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $rq = $pdo->prepare('SELECT r.status FROM resep r JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat WHERE r.id_resep = ? AND rb.id_faskes = ? FOR UPDATE');
                $rq->execute(array($id_resep, $id_faskes));
                $cur = $rq->fetch();
                if ($cur) {
                    $old_st = $cur['status'];
                    $pdo->prepare('UPDATE resep SET status = ? WHERE id_resep = ?')->execute(array($new_st, $id_resep));

                    // Kurangi stok otomatis saat berubah menjadi 'diambil'
                    if ($old_st !== 'diambil' && $new_st === 'diambil') {
                        $iq = $pdo->prepare('SELECT nama_obat, dosis, jumlah FROM resep_item WHERE id_resep = ?');
                        $iq->execute(array($id_resep));
                        foreach ($iq->fetchAll() as $item) {
                            $full_name = trim($item['nama_obat'] . ' ' . $item['dosis']);
                            $qty = (int)$item['jumlah'];
                            $sq = $pdo->prepare('SELECT id_stok FROM stok_obat WHERE id_faskes = ? AND (nama_obat = ? OR nama_obat LIKE ?) LIMIT 1');
                            $sq->execute(array($id_faskes, $full_name, $item['nama_obat'] . '%'));
                            $stok = $sq->fetch();
                            if ($stok) {
                                $pdo->prepare('UPDATE stok_obat SET jumlah = GREATEST(0, jumlah - ?) WHERE id_stok = ?')
                                    ->execute(array($qty, (int)$stok['id_stok']));
                            }
                        }
                    }
                    audit_log($u['id_user'], 'ubah_status_resep', 'resep:' . $id_resep . '=' . $new_st);
                    flash_set('ok', 'Status resep diperbarui menjadi "' . str_replace('_', ' ', $new_st) . '".');
                }
                $pdo->commit();
            } catch (Exception $ex) {
                $pdo->rollBack();
                flash_set('err', 'Gagal mengubah status resep.');
            }
        }
    }
    redirect('faskes/apoteker/resep.php');
}

$riwayat_list = db()->prepare("SELECT rb.id_riwayat, rb.tanggal, rb.diagnosis_ringkas, u.nama_lengkap AS nama_pasien
                             FROM riwayat_berobat rb
                             JOIN pasien p ON p.id_pasien = rb.id_pasien
                             JOIN users u ON u.id_user = p.id_user
                             WHERE rb.id_faskes = ?
                             ORDER BY rb.id_riwayat DESC LIMIT 20");
$riwayat_list->execute(array($id_faskes));
$riwayats = $riwayat_list->fetchAll();

$stok_names = db()->prepare('SELECT nama_obat FROM stok_obat WHERE id_faskes = ? ORDER BY nama_obat ASC');
$stok_names->execute(array($id_faskes));
$stok_opts = $stok_names->fetchAll();

$resep_q = db()->prepare("SELECT r.*, rb.tanggal, rb.diagnosis_ringkas, u.nama_lengkap AS nama_pasien
                          FROM resep r
                          JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat
                          JOIN pasien p ON p.id_pasien = r.id_pasien
                          JOIN users u ON u.id_user = p.id_user
                          WHERE rb.id_faskes = ?
                          ORDER BY r.id_resep DESC LIMIT 25");
$resep_q->execute(array($id_faskes));
$reseps = $resep_q->fetchAll();

$page_title = 'Resep Obat';
$nav_active = 'resep';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <div class="row-between">
    <div>
      <h1>Resep Apoteker</h1>
      <small class="muted"><?php echo e($staf['nama_faskes']); ?></small>
    </div>
    <a href="<?php echo e(url('auth/logout.php')); ?>" class="btn btn-sm btn-outline">Keluar</a>
  </div>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="aksi" value="buat_resep">
    <h3>Buat Resep dari Riwayat</h3>
    <label class="field">
      <span class="lbl">Riwayat Berobat Pasien</span>
      <select name="id_riwayat" class="input" required>
        <?php foreach ($riwayats as $rw): ?>
          <option value="<?php echo (int)$rw['id_riwayat']; ?>"><?php echo e($rw['nama_pasien'] . ' · ' . tanggal_indo($rw['tanggal']) . ' (' . $rw['diagnosis_ringkas'] . ')'); ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="grid-2">
      <label class="field">
        <span class="lbl">Nama Obat</span>
        <input type="text" name="nama_obat" list="stokObatList" class="input" placeholder="Contoh: Paracetamol" required>
        <datalist id="stokObatList">
          <?php foreach ($stok_opts as $so): ?>
            <option value="<?php echo e($so['nama_obat']); ?>">
          <?php endforeach; ?>
        </datalist>
      </label>
      <label class="field">
        <span class="lbl">Dosis</span>
        <input type="text" name="dosis" class="input" placeholder="500 mg" required>
      </label>
    </div>
    <div class="grid-2">
      <label class="field">
        <span class="lbl">Aturan Pakai</span>
        <input type="text" name="aturan" class="input" placeholder="3x sehari sesudah makan">
      </label>
      <label class="field">
        <span class="lbl">Jumlah</span>
        <input type="number" name="jumlah" class="input" value="10" min="1" required>
      </label>
    </div>
    <button type="submit" class="btn btn-block">Buat Resep</button>
  </form>

  <h2>Daftar Resep</h2>
  <?php if (empty($reseps)): ?>
    <div class="card"><p class="muted">Belum ada resep.</p></div>
  <?php else: ?>
    <?php foreach ($reseps as $rs):
      $iq = db()->prepare('SELECT * FROM resep_item WHERE id_resep = ?');
      $iq->execute(array((int)$rs['id_resep']));
      $items = $iq->fetchAll();
      $cls = 'badge-blue';
      if ($rs['status'] === 'disiapkan') $cls = 'badge-yellow';
      elseif ($rs['status'] === 'siap_diambil') $cls = 'badge-teal';
      elseif ($rs['status'] === 'diambil') $cls = 'badge-green';
    ?>
      <div class="card stack">
        <div class="row-between">
          <strong>#<?php echo (int)$rs['id_resep'] . ' · ' . e($rs['nama_pasien']); ?></strong>
          <span class="badge <?php echo $cls; ?>"><?php echo e(str_replace('_', ' ', $rs['status'])); ?></span>
        </div>
        <small class="muted"><?php echo e(tanggal_indo($rs['tanggal']) . ' · ' . $rs['diagnosis_ringkas']); ?></small>

        <?php foreach ($items as $it): ?>
          <div class="row-between">
            <span><?php echo e($it['nama_obat'] . ' (' . $it['dosis'] . ') · ' . $it['aturan']); ?></span>
            <strong><?php echo (int)$it['jumlah']; ?></strong>
          </div>
        <?php endforeach; ?>

        <form method="post" class="row" style="flex-wrap:wrap;">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="aksi" value="ubah_status">
          <input type="hidden" name="id_resep" value="<?php echo (int)$rs['id_resep']; ?>">
          <button type="submit" name="status" value="disiapkan" class="btn btn-sm btn-outline">Disiapkan</button>
          <button type="submit" name="status" value="siap_diambil" class="btn btn-sm btn-outline">Siap Diambil</button>
          <button type="submit" name="status" value="diambil" class="btn btn-sm btn-success">Diambil (-Stok)</button>
        </form>

        <details>
          <summary><small class="text-blue">+ Tambah Obat ke Resep Ini</small></summary>
          <form method="post" class="stack mt-1">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="aksi" value="tambah_item">
            <input type="hidden" name="id_resep" value="<?php echo (int)$rs['id_resep']; ?>">
            <div class="grid-2">
              <input type="text" name="nama_obat" class="input" placeholder="Nama obat" required>
              <input type="text" name="dosis" class="input" placeholder="Dosis" required>
            </div>
            <div class="grid-2">
              <input type="text" name="aturan" class="input" placeholder="Aturan pakai">
              <input type="number" name="jumlah" class="input" value="10" min="1">
            </div>
            <button type="submit" class="btn btn-sm">Tambah Item</button>
          </form>
        </details>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
