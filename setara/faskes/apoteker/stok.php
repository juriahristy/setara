<?php
/**
 * Apoteker - Stok Obat: tabel stok, tambah/ubah jumlah, baris stok < batas minimum bertanda merah (.stock-low).
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$u = require_fungsi('apoteker');
$staf = $u['staf'];
$id_faskes = (int)$staf['id_faskes'];
require_faskes_aktif($id_faskes, false);

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', '');
    if ($aksi === 'tambah') {
        $nama = post('nama_obat');
        $jml = max(0, (int)post('jumlah', 0));
        $min = max(1, (int)post('batas_minimum', 10));
        $sat = post('satuan', 'tablet');
        if ($nama !== '') {
            db()->prepare('INSERT INTO stok_obat (id_faskes, nama_obat, jumlah, batas_minimum, satuan) VALUES (?, ?, ?, ?, ?)')
                ->execute(array($id_faskes, $nama, $jml, $min, $sat));
            audit_log($u['id_user'], 'tambah_stok_obat', $nama);
            flash_set('ok', 'Obat baru ditambahkan ke stok.');
        }
    } elseif ($aksi === 'ubah') {
        $id_stok = (int)post('id_stok', 0);
        $jml = max(0, (int)post('jumlah', 0));
        db()->prepare('UPDATE stok_obat SET jumlah = ? WHERE id_stok = ? AND id_faskes = ?')
            ->execute(array($jml, $id_stok, $id_faskes));
        flash_set('ok', 'Jumlah stok diperbarui.');
    }
    redirect('faskes/apoteker/stok.php');
}

$sq = db()->prepare('SELECT * FROM stok_obat WHERE id_faskes = ? ORDER BY (jumlah < batas_minimum) DESC, nama_obat ASC');
$sq->execute(array($id_faskes));
$stok_list = $sq->fetchAll();

$page_title = 'Stok Obat';
$back_url = url('faskes/apoteker/resep.php');
$nav_active = 'stok';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <h1>Stok Obat Faskes</h1>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="aksi" value="tambah">
    <h3>Tambah Obat ke Stok</h3>
    <label class="field">
      <span class="lbl">Nama &amp; Dosis Obat</span>
      <input type="text" name="nama_obat" class="input" placeholder="Contoh: Ibuprofen 400 mg" required>
    </label>
    <div class="grid-3">
      <label class="field">
        <span class="lbl">Jumlah</span>
        <input type="number" name="jumlah" class="input" value="50" min="0" required>
      </label>
      <label class="field">
        <span class="lbl">Batas Min.</span>
        <input type="number" name="batas_minimum" class="input" value="20" min="1" required>
      </label>
      <label class="field">
        <span class="lbl">Satuan</span>
        <input type="text" name="satuan" class="input" value="tablet" required>
      </label>
    </div>
    <button type="submit" class="btn btn-block">Simpan ke Stok</button>
  </form>

  <div class="table-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Obat</th>
          <th>Stok</th>
          <th>Ubah</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($stok_list as $st):
          $is_low = ((int)$st['jumlah'] < (int)$st['batas_minimum']);
        ?>
          <tr>
            <td class="<?php echo $is_low ? 'stock-low' : ''; ?>">
              <?php echo e($st['nama_obat']); ?>
              <?php if ($is_low): ?>
                <div class="badge badge-red">⚠ Menipis (&lt; <?php echo (int)$st['batas_minimum']; ?>)</div>
              <?php endif; ?>
            </td>
            <td class="<?php echo $is_low ? 'stock-low' : ''; ?>">
              <?php echo (int)$st['jumlah'] . ' ' . e($st['satuan']); ?>
            </td>
            <td>
              <form method="post" class="row" style="gap:4px;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="aksi" value="ubah">
                <input type="hidden" name="id_stok" value="<?php echo (int)$st['id_stok']; ?>">
                <input type="number" name="jumlah" class="input" style="min-height:36px;width:72px;padding:4px 8px;" value="<?php echo (int)$st['jumlah']; ?>" min="0" aria-label="Ubah stok <?php echo e($st['nama_obat']); ?>">
                <button type="submit" class="btn btn-sm">OK</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
