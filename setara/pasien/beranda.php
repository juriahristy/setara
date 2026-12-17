<?php
/**
 * B1 Beranda Pasien: salam, badge kebutuhan, antrean aktif, pengingat obat, ubin menu, voice FAB.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_pasien = (int)$u['id_pasien'];
$keb = !empty($u['kebutuhan']) ? $u['kebutuhan'] : null;

// Perbarui obat belum diminum yang lewat > 2 jam menjadi terlewat
db()->prepare("UPDATE jadwal_obat SET status = 'terlewat' WHERE id_pasien = ? AND status = 'belum' AND waktu < DATE_SUB(NOW(), INTERVAL 2 HOUR)")
    ->execute(array($id_pasien));

// Antrean aktif hari ini
$aq = db()->prepare("SELECT a.*, f.nama_faskes, b.jam_mulai FROM antrean a JOIN booking b ON b.id_booking = a.id_booking JOIN faskes f ON f.id_faskes = a.id_faskes WHERE b.id_pasien = ? AND a.tanggal = CURDATE() AND a.status IN ('menunggu','dipanggil') ORDER BY a.id_antrean DESC LIMIT 1");
$aq->execute(array($id_pasien));
$antrean = $aq->fetch();

$sisa_antrean = 0;
if ($antrean) {
    $cq = db()->prepare("SELECT COUNT(*) FROM antrean WHERE id_faskes = ? AND tanggal = ? AND status = 'menunggu' AND id_antrean < ?");
    $cq->execute(array((int)$antrean['id_faskes'], $antrean['tanggal'], (int)$antrean['id_antrean']));
    $sisa_antrean = (int)$cq->fetchColumn();
}

// Pengingat obat hari ini
$oq = db()->prepare("SELECT * FROM jadwal_obat WHERE id_pasien = ? AND DATE(waktu) = CURDATE() ORDER BY waktu ASC");
$oq->execute(array($id_pasien));
$obat_hari_ini = $oq->fetchAll();

// Permintaan izin keluarga menunggu
$iq = db()->prepare("SELECT COUNT(*) FROM izin_akses WHERE id_pasien = ? AND status = 'menunggu'");
$iq->execute(array($id_pasien));
$pending_izin = (int)$iq->fetchColumn();

$page_title = 'Beranda';
$nav_active = 'beranda';
$show_voice_fab = true;
$extra_js = array('notify.js', 'voice.js');
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="hero stack">
  <div class="row-between">
    <div>
      <small class="muted">Selamat datang</small>
      <div class="hello">Halo, <?php echo e($u['nama_lengkap']); ?></div>
    </div>
    <a class="badge" href="<?php echo e(url('pasien/kesehatan.php')); ?>">Profil Sehat</a>
  </div>
  <div class="badge-row">
    <?php echo render_kebutuhan_badges($keb ? $keb['jenis_kebutuhan'] : ''); ?>
  </div>
</div>

<?php if ($pending_izin > 0): ?>
  <a href="<?php echo e(url('pasien/izin_keluarga.php')); ?>" class="banner banner-warn">
    <span>🔔 Ada <strong><?php echo $pending_izin; ?></strong> permintaan akses keluarga menunggu persetujuan Anda. Ketuk untuk tinjau.</span>
  </a>
<?php endif; ?>

<?php if ($antrean): ?>
  <div id="antreanLiveBox" data-antrean-id="<?php echo (int)$antrean['id_antrean']; ?>">
    <div id="queueCalledBanner" class="banner banner-ok mb-1" <?php echo $antrean['status'] === 'dipanggil' ? '' : 'hidden'; ?>>
      <strong>🔔 Nomor Anda dipanggil — menuju loket sekarang!</strong>
    </div>
    <a href="<?php echo e(url('pasien/antrean.php?id=' . (int)$antrean['id_antrean'])); ?>" class="card queue-card stack <?php echo $antrean['status'] === 'dipanggil' ? 'called' : ''; ?>" id="queueCard" style="display:block;color:inherit;">
      <div class="label">Nomor Antrean Aktif · <?php echo e($antrean['nama_faskes']); ?></div>
      <div class="number"><?php echo e($antrean['nomor_antrean']); ?></div>
      <div class="eta" id="queueRemainText">
        <?php echo $antrean['status'] === 'dipanggil' ? 'Giliran Anda sekarang!' : ('Sisa antrean di depan Anda: ' . $sisa_antrean . ' orang'); ?>
      </div>
      <div class="mt-1"><span class="badge <?php echo $antrean['status'] === 'dipanggil' ? 'badge-green' : 'badge-blue'; ?>" id="queueStatusText"><?php echo e($antrean['status'] === 'dipanggil' ? 'Dipanggil — menuju loket' : 'Menunggu giliran'); ?></span></div>
    </a>
  </div>
<?php else: ?>
  <div class="card row-between">
    <div>
      <strong>Belum ada antrean hari ini</strong>
      <div class="muted">Pilih dokter untuk ambil antrean kunjungan atau chat.</div>
    </div>
    <a href="<?php echo e(url('pasien/cari.php?jenis=kunjungan')); ?>" class="btn btn-sm">Ambil Antrean</a>
  </div>
<?php endif; ?>

<div class="grid-2">
  <a href="<?php echo e(url('pasien/cari.php?jenis=chat')); ?>" class="tile">
    <span class="ico" aria-hidden="true">🩺</span>
    <span>Dokter &amp; Chat</span>
  </a>
  <a href="<?php echo e(url('pasien/jadwal_saya.php')); ?>" class="tile">
    <span class="ico" aria-hidden="true">📅</span>
    <span>Jadwal Saya</span>
  </a>
  <a href="<?php echo e(url('pasien/faskes.php')); ?>" class="tile">
    <span class="ico" aria-hidden="true">🏥</span>
    <span>Faskes Terdekat</span>
  </a>
  <a href="<?php echo e(url('pasien/cari.php?jenis=kunjungan')); ?>" class="tile warm">
    <span class="ico" aria-hidden="true">🎫</span>
    <span>Booking Kunjungan</span>
  </a>
  <a href="<?php echo e(url('pasien/kesehatan.php')); ?>" class="tile">
    <span class="ico" aria-hidden="true">❤️</span>
    <span>Profil Kesehatan</span>
  </a>
  <a href="<?php echo e(url('pasien/carepassword.php')); ?>" class="tile">
    <span class="ico" aria-hidden="true">🔑</span>
    <span>CarePassword</span>
  </a>
</div>

<a href="<?php echo e(url('pasien/cari.php?jenis=kunjungan')); ?>" class="btn btn-block">Ambil Antrean Baru</a>

<div class="card stack">
  <div class="row-between">
    <h3>Jadwal Obat Hari Ini</h3>
    <a href="<?php echo e(url('pasien/riwayat.php')); ?>">Semua →</a>
  </div>
  <?php if (empty($obat_hari_ini)): ?>
    <p class="muted">Belum ada jadwal obat hari ini.</p>
  <?php else: ?>
    <?php foreach ($obat_hari_ini as $ob):
      $jam = date('H:i', strtotime($ob['waktu']));
      $is_done = ($ob['status'] === 'sudah');
    ?>
      <div class="med <?php echo $is_done ? 'done' : ''; ?>" data-med-row="<?php echo (int)$ob['id_jadwal_obat']; ?>">
        <div class="pill" aria-hidden="true">💊</div>
        <div class="time"><?php echo e($jam); ?></div>
        <div class="grow">
          <div class="name"><strong><?php echo e($ob['nama_obat']); ?></strong></div>
          <?php if ((int)$ob['diingatkan_keluarga'] === 1 && !$is_done): ?>
            <span class="badge badge-orange">🔔 Diingatkan keluarga</span>
          <?php elseif ($ob['status'] === 'terlewat'): ?>
            <span class="badge badge-red">Terlewat</span>
          <?php endif; ?>
        </div>
        <button type="button" class="btn btn-sm <?php echo $is_done ? 'btn-outline' : 'btn-success'; ?> btn-obat-toggle" data-id="<?php echo (int)$ob['id_jadwal_obat']; ?>" data-next="<?php echo $is_done ? 'belum' : 'sudah'; ?>">
          <?php echo $is_done ? 'Batal' : 'Sudah'; ?>
        </button>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<script>
  (function () {
    var btns = document.querySelectorAll('.btn-obat-toggle');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', function () {
        var btn = this;
        var id = btn.getAttribute('data-id');
        var next = btn.getAttribute('data-next');
        var fd = new FormData();
        fd.append('csrf_token', window.SETARA.csrf);
        fd.append('id_jadwal_obat', id);
        fd.append('aksi', next);
        fetch(window.SETARA.baseUrl + '/api/obat_toggle.php', {
          method: 'POST', body: fd, credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
          if (res.ok) window.location.reload();
          else window.setaraToast(res.error || 'Gagal memperbarui status obat.', 'err');
        });
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
