<?php
/**
 * D3 Kelola Jadwal Praktik Dokter (hari, jam mulai-selesai, durasi slot, jenis, tarif).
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

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', 'tambah');
    if ($aksi === 'tambah') {
        $hari = (int)post('hari', 1);
        $mulai = post('jam_mulai', '09:00');
        $selesai = post('jam_selesai', '12:00');
        $jenis = post('jenis_layanan', 'kunjungan');
        $durasi = max(10, min(60, (int)post('durasi_slot', 20)));
        $tarif = ($jenis === 'kunjungan') ? 0 : max(0, (int)post('tarif', 25000));

        if ($hari >= 1 && $hari <= 7 && in_array($jenis, array('kunjungan', 'chat'), true) && $mulai < $selesai) {
            db()->prepare('INSERT INTO jadwal_praktik (id_staf, hari, jam_mulai, jam_selesai, jenis_layanan, durasi_slot, tarif) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute(array($id_staf, $hari, $mulai, $selesai, $jenis, $durasi, $tarif));
            audit_log($u['id_user'], 'tambah_jadwal_dokter', hari_indo($hari) . ' ' . $mulai);
            flash_set('ok', 'Jadwal praktik ditambahkan.');
        } else {
            flash_set('err', 'Periksa kembali jam mulai, jam selesai, dan hari.');
        }
    } elseif ($aksi === 'hapus') {
        $id_j = (int)post('id_jadwal', 0);
        db()->prepare('DELETE FROM jadwal_praktik WHERE id_jadwal = ? AND id_staf = ?')->execute(array($id_j, $id_staf));
        flash_set('ok', 'Jadwal praktik dihapus.');
    }
    redirect('faskes/dokter/jadwal.php');
}

$rows = db()->prepare('SELECT * FROM jadwal_praktik WHERE id_staf = ? ORDER BY hari ASC, jam_mulai ASC');
$rows->execute(array($id_staf));
$jadwal_list = $rows->fetchAll();

$page_title = 'Jadwal Praktik';
$back_url = url('faskes/dokter/beranda.php');
$nav_active = 'jadwal';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <h1>Jadwal Praktik Saya</h1>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="aksi" value="tambah">
    <h3>Tambah Jadwal Baru</h3>
    <div class="grid-2">
      <label class="field">
        <span class="lbl">Hari</span>
        <select name="hari" class="input">
          <?php for ($h = 1; $h <= 7; $h++): ?>
            <option value="<?php echo $h; ?>"><?php echo e(hari_indo($h)); ?></option>
          <?php endfor; ?>
        </select>
      </label>
      <label class="field">
        <span class="lbl">Layanan</span>
        <select name="jenis_layanan" class="input">
          <option value="kunjungan">Kunjungan (Gratis)</option>
          <option value="chat">Chat Konsultasi</option>
        </select>
      </label>
    </div>

    <div class="grid-2">
      <label class="field">
        <span class="lbl">Jam Mulai</span>
        <input type="time" name="jam_mulai" class="input" value="09:00" required>
      </label>
      <label class="field">
        <span class="lbl">Jam Selesai</span>
        <input type="time" name="jam_selesai" class="input" value="12:00" required>
      </label>
    </div>

    <div class="grid-2">
      <label class="field">
        <span class="lbl">Durasi Slot (menit)</span>
        <input type="number" name="durasi_slot" class="input" value="20" min="10" max="60">
      </label>
      <label class="field">
        <span class="lbl">Tarif Chat (Rp)</span>
        <input type="number" name="tarif" class="input" value="25000" min="0" step="1000">
      </label>
    </div>

    <button type="submit" class="btn btn-block">Tambah Jadwal</button>
  </form>

  <h2>Daftar Jadwal Aktif</h2>
  <?php if (empty($jadwal_list)): ?>
    <div class="card"><p class="muted">Belum ada jadwal praktik.</p></div>
  <?php else: ?>
    <?php foreach ($jadwal_list as $j): ?>
      <div class="card row-between">
        <div>
          <strong><?php echo e(hari_indo($j['hari']) . ' · ' . substr($j['jam_mulai'], 0, 5) . ' - ' . substr($j['jam_selesai'], 0, 5)); ?></strong>
          <div class="muted"><?php echo e(ucfirst($j['jenis_layanan']) . ' · ' . $j['durasi_slot'] . ' mnt · ' . ($j['jenis_layanan'] === 'kunjungan' ? 'Gratis' : rupiah($j['tarif']))); ?></div>
        </div>
        <form method="post">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id_jadwal" value="<?php echo (int)$j['id_jadwal']; ?>">
          <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
        </form>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
