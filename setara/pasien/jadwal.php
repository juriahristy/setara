<?php
/**
 * B3 Jadwal & Ketersediaan Dokter: 14 hari ke depan, slot jam, harga, tombol Pesan.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('pasien');
$id_staf = (int)get('staf', 0);
$jenis = get('jenis', 'chat');
if (!in_array($jenis, array('chat', 'kunjungan'), true)) {
    $jenis = 'chat';
}
$tanggal = get('tanggal', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}

$st = db()->prepare("SELECT s.*, u.nama_lengkap, f.nama_faskes, f.alamat, f.akses_kursi_roda, f.komunikasi_tertulis
                     FROM staf_faskes s
                     JOIN users u ON u.id_user = s.id_user
                     JOIN faskes f ON f.id_faskes = s.id_faskes
                     WHERE s.id_staf = ? AND s.fungsi = 'dokter' AND s.status_verifikasi = 'terverifikasi' AND f.status_verifikasi = 'terverifikasi'
                       AND EXISTS (SELECT 1 FROM langganan l WHERE l.id_faskes = f.id_faskes AND l.paket = 'faskes_tahunan' AND l.status = 'aktif' AND l.tanggal_berakhir >= CURDATE())");
$st->execute(array($id_staf));
$dokter = $st->fetch();
if (!$dokter) {
    flash_set('err', 'Dokter tidak ditemukan atau faskes sedang tidak aktif.');
    redirect('pasien/cari.php');
}

// Hitung slot dari jadwal_praktik
$hari = (int)date('N', strtotime($tanggal));
$jStmt = db()->prepare('SELECT * FROM jadwal_praktik WHERE id_staf = ? AND hari = ? AND jenis_layanan = ? ORDER BY jam_mulai');
$jStmt->execute(array($id_staf, $hari, $jenis));
$jadwal_rows = $jStmt->fetchAll();

$bStmt = db()->prepare("SELECT TIME_FORMAT(jam_mulai, '%H:%i') AS jm FROM booking WHERE id_staf = ? AND tanggal = ? AND jenis_layanan = ? AND status != 'batal'");
$bStmt->execute(array($id_staf, $tanggal, $jenis));
$booked = array();
foreach ($bStmt->fetchAll() as $b) {
    $booked[$b['jm']] = true;
}

$slots = array();
$tarif = 0;
$today = date('Y-m-d');
$now_ts = time();
foreach ($jadwal_rows as $j) {
    $tarif = (int)$j['tarif'];
    $durasi = max(10, (int)$j['durasi_slot']);
    $start = strtotime($tanggal . ' ' . $j['jam_mulai']);
    $end = strtotime($tanggal . ' ' . $j['jam_selesai']);
    for ($t = $start; $t + ($durasi * 60) <= $end; $t += ($durasi * 60)) {
        $jm = date('H:i', $t);
        $is_past = ($tanggal < $today) || ($tanggal === $today && $t <= $now_ts);
        $is_booked = isset($booked[$jm]);
        $slots[] = array('jam' => $jm, 'full' => ($is_past || $is_booked), 'terisi' => $is_booked);
    }
}

$page_title = 'Pilih Jadwal';
$back_url = url('pasien/cari.php?jenis=' . urlencode($jenis));
$nav_active = 'konsultasi';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <div class="card row">
    <div class="avatar" aria-hidden="true">dr</div>
    <div class="grow">
      <strong><?php echo e($dokter['nama_lengkap']); ?></strong>
      <div class="muted"><?php echo e(($dokter['spesialisasi'] ? $dokter['spesialisasi'] : 'Dokter Umum') . ' · ' . $dokter['nama_faskes']); ?></div>
      <div class="badge-row mt-1">
        <?php if ($dokter['akses_kursi_roda']): ?><span class="badge badge-teal">♿ Kursi Roda</span><?php endif; ?>
        <?php if ($dokter['komunikasi_tertulis']): ?><span class="badge badge-blue">✍️ Komunikasi Tertulis</span><?php endif; ?>
      </div>
    </div>
  </div>

  <div class="seg" role="tablist" aria-label="Pilih mode layanan">
    <a href="<?php echo e(url('pasien/jadwal.php?staf=' . $id_staf . '&jenis=chat&tanggal=' . urlencode($tanggal))); ?>" class="<?php echo $jenis === 'chat' ? 'on' : ''; ?>">💬 Chat</a>
    <a href="<?php echo e(url('pasien/video.php')); ?>" class="disabled" aria-disabled="true">📹 Video<small class="badge badge-gray">Segera</small></a>
    <a href="<?php echo e(url('pasien/video.php')); ?>" class="disabled" aria-disabled="true">🤟 Isyarat<small class="badge badge-gray">Segera</small></a>
    <a href="<?php echo e(url('pasien/jadwal.php?staf=' . $id_staf . '&jenis=kunjungan&tanggal=' . urlencode($tanggal))); ?>" class="<?php echo $jenis === 'kunjungan' ? 'on' : ''; ?>">🏥 Kunjungan</a>
  </div>

  <div>
    <span class="lbl">Pilih Tanggal (14 Hari ke Depan)</span>
    <div class="date-strip mt-1" role="list">
      <?php for ($i = 0; $i < 14; $i++):
        $d_str = date('Y-m-d', strtotime('+' . $i . ' days'));
        $d_num = date('j', strtotime($d_str));
        $h_str = hari_singkat((int)date('N', strtotime($d_str)));
      ?>
        <a role="listitem" class="d <?php echo $d_str === $tanggal ? 'on' : ''; ?>" href="<?php echo e(url('pasien/jadwal.php?staf=' . $id_staf . '&jenis=' . urlencode($jenis) . '&tanggal=' . $d_str)); ?>">
          <span><?php echo e($h_str); ?></span>
          <b><?php echo e($d_num); ?></b>
        </a>
      <?php endfor; ?>
    </div>
  </div>

  <form method="get" action="<?php echo e(url('pasien/konfirmasi.php')); ?>" class="card stack" id="slotForm">
    <input type="hidden" name="staf" value="<?php echo $id_staf; ?>">
    <input type="hidden" name="jenis" value="<?php echo e($jenis); ?>">
    <input type="hidden" name="tanggal" value="<?php echo e($tanggal); ?>">
    <input type="hidden" name="jam" id="slotJamInput" value="">

    <div class="row-between">
      <strong>Pilih Jam (<?php echo e(tanggal_indo($tanggal)); ?>)</strong>
      <span class="badge badge-green">
        <?php echo $jenis === 'kunjungan' ? 'Gratis Kunjungan' : ($tarif > 0 ? e(rupiah($tarif)) : 'Gratis'); ?>
      </span>
    </div>

    <?php if (empty($slots)): ?>
      <p class="muted">Tidak ada jadwal praktik pada hari ini. Silakan pilih tanggal lain.</p>
    <?php else: ?>
      <div class="slots">
        <?php foreach ($slots as $sl): ?>
          <button type="button" class="slot <?php echo $sl['full'] ? 'full' : ''; ?>" data-jam="<?php echo e($sl['jam']); ?>" <?php echo $sl['full'] ? 'disabled aria-disabled="true"' : ''; ?>>
            <?php echo e($sl['jam']); ?>
          </button>
        <?php endforeach; ?>
      </div>
      <small class="help">Jam tercoret berarti sudah terisi atau telah lewat.</small>
    <?php endif; ?>

    <button type="submit" class="btn btn-block mt-1" id="btnPesanSlot" disabled>Pesan Jadwal</button>
  </form>
</div>

<script>
  (function () {
    var btns = document.querySelectorAll('.slot[data-jam]:not(.full)');
    var input = document.getElementById('slotJamInput');
    var submit = document.getElementById('btnPesanSlot');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', function () {
        for (var j = 0; j < btns.length; j++) btns[j].classList.remove('on');
        this.classList.add('on');
        input.value = this.getAttribute('data-jam');
        if (submit) submit.disabled = false;
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
