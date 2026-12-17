<?php
/**
 * Riwayat Berobat & Jadwal Obat milik Pasien sendiri (gratis).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_pasien = (int)$u['id_pasien'];

db()->prepare("UPDATE jadwal_obat SET status = 'terlewat' WHERE id_pasien = ? AND status = 'belum' AND waktu < DATE_SUB(NOW(), INTERVAL 2 HOUR)")
    ->execute(array($id_pasien));

$rq = db()->prepare("SELECT r.*, u.nama_lengkap AS nama_dokter, f.nama_faskes
                     FROM riwayat_berobat r
                     JOIN staf_faskes s ON s.id_staf = r.id_staf
                     JOIN users u ON u.id_user = s.id_user
                     JOIN faskes f ON f.id_faskes = r.id_faskes
                     WHERE r.id_pasien = ?
                     ORDER BY r.tanggal DESC, r.id_riwayat DESC");
$rq->execute(array($id_pasien));
$riwayat = $rq->fetchAll();

$oq = db()->prepare('SELECT * FROM jadwal_obat WHERE id_pasien = ? ORDER BY waktu DESC LIMIT 20');
$oq->execute(array($id_pasien));
$obat_list = $oq->fetchAll();

$page_title = 'Riwayat & Obat';
$back_url = url('pasien/profil.php');
$nav_active = 'profil';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Riwayat Berobat &amp; Obat</h1>

  <h2>Jadwal Minum Obat</h2>
  <?php if (empty($obat_list)): ?>
    <div class="card"><p class="muted">Belum ada jadwal obat.</p></div>
  <?php else: ?>
    <div class="card stack">
      <?php foreach ($obat_list as $ob):
        $done = ($ob['status'] === 'sudah');
      ?>
        <div class="med <?php echo $done ? 'done' : ''; ?>">
          <div class="pill" aria-hidden="true">💊</div>
          <div class="time"><?php echo e(date('d/m H:i', strtotime($ob['waktu']))); ?></div>
          <div class="grow">
            <div class="name"><strong><?php echo e($ob['nama_obat']); ?></strong></div>
            <?php if ((int)$ob['diingatkan_keluarga'] === 1 && !$done): ?>
              <span class="badge badge-orange">🔔 Diingatkan keluarga</span>
            <?php elseif ($ob['status'] === 'terlewat'): ?>
              <span class="badge badge-red">Terlewat</span>
            <?php endif; ?>
          </div>
          <button type="button" class="btn btn-sm <?php echo $done ? 'btn-outline' : 'btn-success'; ?> btn-obat-toggle" data-id="<?php echo (int)$ob['id_jadwal_obat']; ?>" data-next="<?php echo $done ? 'belum' : 'sudah'; ?>">
            <?php echo $done ? 'Batal' : 'Sudah'; ?>
          </button>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <h2>Riwayat Kunjungan &amp; Konsultasi</h2>
  <?php if (empty($riwayat)): ?>
    <div class="card"><p class="muted">Belum ada catatan riwayat berobat.</p></div>
  <?php else: ?>
    <?php foreach ($riwayat as $r): ?>
      <a class="card stack" href="<?php echo e(url('pasien/ringkasan.php?id=' . (int)$r['id_riwayat'])); ?>" style="display:block;color:inherit;">
        <div class="row-between">
          <strong><?php echo e($r['diagnosis_ringkas'] ? $r['diagnosis_ringkas'] : 'Konsultasi'); ?></strong>
          <span class="badge"><?php echo e(strtoupper($r['jenis'])); ?></span>
        </div>
        <div class="muted"><?php echo e(tanggal_indo($r['tanggal']) . ' · ' . $r['nama_dokter'] . ' · ' . $r['nama_faskes']); ?></div>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script>
  (function () {
    var btns = document.querySelectorAll('.btn-obat-toggle');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', function () {
        var fd = new FormData();
        fd.append('csrf_token', window.SETARA.csrf);
        fd.append('id_jadwal_obat', this.getAttribute('data-id'));
        fd.append('aksi', this.getAttribute('data-next'));
        fetch(window.SETARA.baseUrl + '/api/obat_toggle.php', {
          method: 'POST', body: fd, credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
          if (res.ok) window.location.reload();
        });
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
