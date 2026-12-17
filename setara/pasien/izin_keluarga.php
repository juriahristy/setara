<?php
/**
 * Izin Keluarga & Faskes: setujui/tolak permintaan menunggu, atur lingkup, cabut akses langsung.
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
    $id_izin = (int)post('id_izin', 0);
    $aksi = post('aksi', '');

    $st = db()->prepare('SELECT * FROM izin_akses WHERE id_izin = ? AND id_pasien = ? LIMIT 1');
    $st->execute(array($id_izin, $id_pasien));
    if ($st->fetch()) {
        if ($aksi === 'setujui') {
            db()->prepare("UPDATE izin_akses SET status = 'disetujui', disetujui_pada = NOW() WHERE id_izin = ?")->execute(array($id_izin));
            audit_log($u['id_user'], 'setujui_izin', 'izin:' . $id_izin);
            flash_set('ok', 'Akses disetujui.');
        } elseif ($aksi === 'tolak') {
            db()->prepare("UPDATE izin_akses SET status = 'ditolak' WHERE id_izin = ?")->execute(array($id_izin));
            audit_log($u['id_user'], 'tolak_izin', 'izin:' . $id_izin);
            flash_set('ok', 'Permintaan ditolak.');
        } elseif ($aksi === 'cabut') {
            db()->prepare("UPDATE izin_akses SET status = 'dicabut' WHERE id_izin = ?")->execute(array($id_izin));
            audit_log($u['id_user'], 'cabut_izin', 'izin:' . $id_izin);
            flash_set('ok', 'Izin akses langsung dicabut.');
        } elseif ($aksi === 'lingkup') {
            $arr = isset($_POST['lingkup']) && is_array($_POST['lingkup']) ? $_POST['lingkup'] : array('jadwal', 'antrean');
            $allowed = array('jadwal', 'antrean', 'obat', 'riwayat', 'laporan');
            $clean = array();
            foreach ($arr as $item) {
                if (in_array($item, $allowed, true)) $clean[] = $item;
            }
            if (empty($clean)) $clean = array('jadwal', 'antrean');
            db()->prepare('UPDATE izin_akses SET lingkup = ? WHERE id_izin = ?')->execute(array(implode(',', $clean), $id_izin));
            audit_log($u['id_user'], 'ubah_lingkup_izin', 'izin:' . $id_izin);
            flash_set('ok', 'Lingkup akses diperbarui.');
        }
    }
    redirect('pasien/izin_keluarga.php');
}

$sql = "SELECT ia.*, u.nama_lengkap AS nama_keluarga, u.no_hp AS hp_keluarga, f.nama_faskes
        FROM izin_akses ia
        LEFT JOIN users u ON u.id_user = ia.id_user
        LEFT JOIN faskes f ON f.id_faskes = ia.id_faskes
        WHERE ia.id_pasien = ?
        ORDER BY FIELD(ia.status,'menunggu','disetujui','ditolak','dicabut'), ia.id_izin DESC";
$st = db()->prepare($sql);
$st->execute(array($id_pasien));
$rows = $st->fetchAll();

$page_title = 'Izin Keluarga & Faskes';
$back_url = url('pasien/profil.php');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Izin Akses Data</h1>
  <p class="muted">Permintaan dari keluarga lewat CarePassword harus Anda setujui di sini. Pencabutan berlaku seketika.</p>

  <?php if (empty($rows)): ?>
    <div class="card center stack">
      <p class="muted">Belum ada keluarga atau faskes yang terhubung.</p>
      <a href="<?php echo e(url('pasien/carepassword.php')); ?>" class="btn btn-outline btn-sm">Buat CarePassword</a>
    </div>
  <?php else: ?>
    <?php foreach ($rows as $r):
      $nama = $r['nama_keluarga'] ? $r['nama_keluarga'] : ($r['nama_faskes'] ? $r['nama_faskes'] : 'Pihak Terhubung');
      $badge = 'badge-gray';
      if ($r['status'] === 'menunggu') $badge = 'badge-yellow';
      elseif ($r['status'] === 'disetujui') $badge = 'badge-green';
      elseif ($r['status'] === 'ditolak' || $r['status'] === 'dicabut') $badge = 'badge-red';
      $cur_lingkup = array_map('trim', explode(',', $r['lingkup']));
    ?>
      <div class="card stack">
        <div class="row-between">
          <div>
            <strong><?php echo e($nama); ?></strong>
            <div class="muted"><?php echo e(($r['hubungan'] ? $r['hubungan'] . ' · ' : '') . ($r['hp_keluarga'] ? mask_hp($r['hp_keluarga']) : 'Faskes')); ?></div>
          </div>
          <span class="badge <?php echo $badge; ?>"><?php echo e(ucfirst($r['status'])); ?></span>
        </div>

        <?php if ($r['status'] === 'menunggu'): ?>
          <small class="muted">Lingkup diminta: <?php echo e($r['lingkup']); ?></small>
          <form method="post" class="grid-2">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id_izin" value="<?php echo (int)$r['id_izin']; ?>">
            <button type="submit" name="aksi" value="setujui" class="btn btn-success btn-sm">Setujui</button>
            <button type="submit" name="aksi" value="tolak" class="btn btn-danger btn-sm">Tolak</button>
          </form>
        <?php elseif ($r['status'] === 'disetujui'): ?>
          <form method="post" class="stack">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="id_izin" value="<?php echo (int)$r['id_izin']; ?>">
            <div class="row" style="flex-wrap:wrap;">
              <?php foreach (array('jadwal', 'antrean', 'obat', 'riwayat', 'laporan') as $l): ?>
                <label class="check" style="margin-right:8px;">
                  <input type="checkbox" name="lingkup[]" value="<?php echo $l; ?>" <?php echo in_array($l, $cur_lingkup, true) ? 'checked' : ''; ?>>
                  <span><?php echo ucfirst($l); ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <div class="grid-2">
              <button type="submit" name="aksi" value="lingkup" class="btn btn-outline btn-sm">Simpan Lingkup</button>
              <button type="submit" name="aksi" value="cabut" class="btn btn-danger btn-sm">Cabut Akses</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
