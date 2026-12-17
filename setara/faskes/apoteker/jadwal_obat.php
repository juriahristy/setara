<?php
/**
 * Apoteker - Jadwal Obat Pasien: terbitkan pengingat jadwal minum obat dari resep (tampil di Pasien & Keluarga).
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
    $id_item = (int)post('id_item', 0);
    $tanggal = post('tanggal', date('Y-m-d'));
    $jam_list = post('jam_list', '07:00,19:00');
    $hari_jml = max(1, min(14, (int)post('jumlah_hari', 3)));

    $iq = db()->prepare('SELECT ri.*, r.id_pasien FROM resep_item ri JOIN resep r ON r.id_resep = ri.id_resep JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat WHERE ri.id_item = ? AND rb.id_faskes = ? LIMIT 1');
    $iq->execute(array($id_item, $id_faskes));
    $item = $iq->fetch();

    if ($item && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        $jams = array_filter(array_map('trim', explode(',', $jam_list)));
        $label_obat = trim($item['nama_obat'] . ' ' . $item['dosis']);
        $ins = db()->prepare("INSERT INTO jadwal_obat (id_pasien, id_item, nama_obat, waktu, status, diingatkan_keluarga) VALUES (?, ?, ?, ?, 'belum', 0)");
        $count = 0;
        for ($d = 0; $d < $hari_jml; $d++) {
            $tgl = date('Y-m-d', strtotime($tanggal . ' +' . $d . ' days'));
            foreach ($jams as $jm) {
                if (preg_match('/^\d{2}:\d{2}$/', $jm)) {
                    $ins->execute(array((int)$item['id_pasien'], $id_item, $label_obat, $tgl . ' ' . $jm . ':00'));
                    $count++;
                }
            }
        }
        audit_log($u['id_user'], 'buat_jadwal_obat_apoteker', 'pasien:' . $item['id_pasien'] . ' jml:' . $count);
        flash_set('ok', $count . ' jadwal minum obat diterbitkan untuk pasien dan keluarga.');
    } else {
        flash_set('err', 'Data item resep atau tanggal tidak valid.');
    }
    redirect('faskes/apoteker/jadwal_obat.php');
}

$items_q = db()->prepare("SELECT ri.*, r.id_resep, u.nama_lengkap AS nama_pasien
                          FROM resep_item ri
                          JOIN resep r ON r.id_resep = ri.id_resep
                          JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat
                          JOIN pasien p ON p.id_pasien = r.id_pasien
                          JOIN users u ON u.id_user = p.id_user
                          WHERE rb.id_faskes = ?
                          ORDER BY ri.id_item DESC LIMIT 30");
$items_q->execute(array($id_faskes));
$items = $items_q->fetchAll();

$recent_q = db()->prepare("SELECT jo.*, u.nama_lengkap AS nama_pasien
                           FROM jadwal_obat jo
                           JOIN pasien p ON p.id_pasien = jo.id_pasien
                           JOIN users u ON u.id_user = p.id_user
                           JOIN resep_item ri ON ri.id_item = jo.id_item
                           JOIN resep r ON r.id_resep = ri.id_resep
                           JOIN riwayat_berobat rb ON rb.id_riwayat = r.id_riwayat
                           WHERE rb.id_faskes = ?
                           ORDER BY jo.id_jadwal_obat DESC LIMIT 15");
$recent_q->execute(array($id_faskes));
$recents = $recent_q->fetchAll();

$page_title = 'Jadwal Obat Pasien';
$back_url = url('faskes/apoteker/resep.php');
$nav_active = 'jadwal_obat';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <h1>Jadwal Obat Pasien</h1>
  <p class="muted">Jadwal yang diterbitkan otomatis muncul di beranda pasien dan pantauan keluarga (SETARA Plus).</p>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <h3>Terbitkan Jadwal dari Resep</h3>
    <label class="field">
      <span class="lbl">Item Obat Resep</span>
      <select name="id_item" class="input" required>
        <?php foreach ($items as $it): ?>
          <option value="<?php echo (int)$it['id_item']; ?>">
            <?php echo e($it['nama_pasien'] . ' — ' . $it['nama_obat'] . ' (' . $it['dosis'] . ') · ' . $it['aturan']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <div class="grid-2">
      <label class="field">
        <span class="lbl">Mulai Tanggal</span>
        <input type="date" name="tanggal" class="input" value="<?php echo e(date('Y-m-d')); ?>" required>
      </label>
      <label class="field">
        <span class="lbl">Selama (hari)</span>
        <input type="number" name="jumlah_hari" class="input" value="3" min="1" max="14">
      </label>
    </div>
    <label class="field">
      <span class="lbl">Jam Minum (pisahkan koma)</span>
      <input type="text" name="jam_list" class="input" value="07:00, 12:00, 19:00" required>
    </label>
    <button type="submit" class="btn btn-block">Terbitkan Jadwal Obat</button>
  </form>

  <h2>Jadwal Obat Terbit Terbaru</h2>
  <?php if (empty($recents)): ?>
    <div class="card"><p class="muted">Belum ada jadwal obat yang diterbitkan dari resep faskes ini.</p></div>
  <?php else: ?>
    <?php foreach ($recents as $rc): ?>
      <div class="card row-between">
        <div>
          <strong><?php echo e($rc['nama_pasien'] . ' · ' . $rc['nama_obat']); ?></strong>
          <div class="muted"><?php echo e(date('d/m/Y H:i', strtotime($rc['waktu']))); ?></div>
        </div>
        <span class="badge <?php echo $rc['status'] === 'sudah' ? 'badge-green' : ($rc['status'] === 'terlewat' ? 'badge-red' : 'badge-blue'); ?>">
          <?php echo e($rc['status']); ?>
        </span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
