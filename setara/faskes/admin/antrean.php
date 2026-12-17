<?php
/**
 * D2 Antrean Online Admin Faskes: panggil berikutnya, tidak hadir, selesai (notifikasi non-suara ke pasien).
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

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', '');
    $id_antrean = (int)post('id_antrean', 0);

    if ($aksi === 'panggil_berikutnya') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // Selesaikan yang sedang dipanggil sebelumnya agar antrean bergerak maju
            $pdo->prepare("UPDATE antrean SET status = 'selesai' WHERE id_faskes = ? AND tanggal = CURDATE() AND status = 'dipanggil'")
                ->execute(array($id_faskes));
            $nq = $pdo->prepare("SELECT id_antrean, nomor_antrean FROM antrean WHERE id_faskes = ? AND tanggal = CURDATE() AND status = 'menunggu' ORDER BY id_antrean ASC LIMIT 1 FOR UPDATE");
            $nq->execute(array($id_faskes));
            $next = $nq->fetch();
            if ($next) {
                $pdo->prepare("UPDATE antrean SET status = 'dipanggil', waktu_panggil = NOW() WHERE id_antrean = ?")
                    ->execute(array((int)$next['id_antrean']));
                audit_log($u['id_user'], 'panggil_antrean', $next['nomor_antrean']);
                flash_set('ok', 'Memanggil nomor ' . $next['nomor_antrean'] . ' (notifikasi getar/kedip/teks dikirim).');
            } else {
                flash_set('warn', 'Tidak ada antrean menunggu lagi.');
            }
            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            flash_set('err', 'Gagal memanggil antrean.');
        }
    } elseif ($id_antrean > 0 && in_array($aksi, array('dipanggil', 'selesai', 'tidak_hadir'), true)) {
        if ($aksi === 'dipanggil') {
            db()->prepare("UPDATE antrean SET status = 'selesai' WHERE id_faskes = ? AND tanggal = CURDATE() AND status = 'dipanggil' AND id_antrean != ?")
                ->execute(array($id_faskes, $id_antrean));
            db()->prepare("UPDATE antrean SET status = 'dipanggil', waktu_panggil = NOW() WHERE id_antrean = ? AND id_faskes = ?")
                ->execute(array($id_antrean, $id_faskes));
        } else {
            db()->prepare("UPDATE antrean SET status = ? WHERE id_antrean = ? AND id_faskes = ?")
                ->execute(array($aksi, $id_antrean, $id_faskes));
        }
        audit_log($u['id_user'], 'ubah_status_antrean', 'antrean:' . $id_antrean . '=' . $aksi);
        flash_set('ok', 'Status antrean diperbarui.');
    }
    redirect('faskes/admin/antrean.php');
}

$sql = "SELECT a.*, b.jam_mulai, u.nama_lengkap AS nama_pasien, dr.nama_lengkap AS nama_dokter, pk.jenis_kebutuhan
        FROM antrean a
        JOIN booking b ON b.id_booking = a.id_booking
        JOIN pasien p ON p.id_pasien = b.id_pasien
        JOIN users u ON u.id_user = p.id_user
        JOIN staf_faskes s ON s.id_staf = b.id_staf
        JOIN users dr ON dr.id_user = s.id_user
        LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = p.id_pasien
        WHERE a.id_faskes = ? AND a.tanggal = CURDATE()
        ORDER BY FIELD(a.status,'dipanggil','menunggu','selesai','tidak_hadir'), a.id_antrean ASC";
$st = db()->prepare($sql);
$st->execute(array($id_faskes));
$rows = $st->fetchAll();

$now_called = null;
foreach ($rows as $r) {
    if ($r['status'] === 'dipanggil') {
        $now_called = $r;
        break;
    }
}

$page_title = 'Antrean Online';
$nav_active = 'antrean';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="stack">
  <div class="row-between">
    <div>
      <h1>Antrean Hari Ini</h1>
      <small class="muted"><?php echo e($staf['nama_faskes']); ?></small>
    </div>
    <a href="<?php echo e(url('auth/logout.php')); ?>" class="btn btn-sm btn-outline">Keluar</a>
  </div>

  <div class="queue-now">
    <div class="num"><?php echo $now_called ? e($now_called['nomor_antrean']) : '---'; ?></div>
    <div class="grow">
      <strong><?php echo $now_called ? e($now_called['nama_pasien']) : 'Belum ada nomor dipanggil'; ?></strong>
      <div style="font-size:var(--fs-sm);opacity:.9;">
        <?php echo $now_called ? e($now_called['nama_dokter']) : 'Tekan Panggil Berikutnya untuk memulai'; ?>
      </div>
    </div>
  </div>

  <form method="post">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="aksi" value="panggil_berikutnya">
    <button type="submit" class="btn btn-block">🔔 Panggil Berikutnya (Notifikasi Non-Suara)</button>
  </form>

  <?php if (empty($rows)): ?>
    <div class="card center"><p class="muted">Belum ada antrean untuk tanggal hari ini.</p></div>
  <?php else: ?>
    <div class="stack">
      <?php foreach ($rows as $r):
        $bcls = 'badge-blue';
        if ($r['status'] === 'dipanggil') $bcls = 'badge-green';
        elseif ($r['status'] === 'selesai') $bcls = 'badge-gray';
        elseif ($r['status'] === 'tidak_hadir') $bcls = 'badge-red';
      ?>
        <div class="card stack">
          <div class="row-between">
            <div class="row">
              <strong class="text-blue" style="min-width:56px;"><?php echo e($r['nomor_antrean']); ?></strong>
              <div>
                <strong><?php echo e($r['nama_pasien']); ?></strong>
                <div class="muted"><?php echo e(substr($r['jam_mulai'], 0, 5) . ' · ' . $r['nama_dokter']); ?></div>
              </div>
            </div>
            <span class="badge <?php echo $bcls; ?>"><?php echo e(str_replace('_', ' ', $r['status'])); ?></span>
          </div>
          <div class="badge-row"><?php echo render_kebutuhan_badges($r['jenis_kebutuhan']); ?></div>
          <?php if (in_array($r['status'], array('menunggu', 'dipanggil'), true)): ?>
            <form method="post" class="row">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id_antrean" value="<?php echo (int)$r['id_antrean']; ?>">
              <?php if ($r['status'] === 'menunggu'): ?>
                <button type="submit" name="aksi" value="dipanggil" class="btn btn-sm">Panggil</button>
              <?php endif; ?>
              <button type="submit" name="aksi" value="selesai" class="btn btn-sm btn-success">Selesai</button>
              <button type="submit" name="aksi" value="tidak_hadir" class="btn btn-sm btn-danger">Tidak Hadir</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
