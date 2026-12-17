<?php
/**
 * B5 Ruang Chat Konsultasi Pasien: polling 3 dtk, buka hanya pada jadwal (+/- 5 menit), maks 2000 karakter.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_kons = (int)get('id', 0);

$sql = "SELECT k.*, b.tanggal, b.jam_mulai, b.status AS status_booking, b.id_staf,
               u.nama_lengkap AS nama_dokter, s.spesialisasi, f.nama_faskes
        FROM konsultasi k
        JOIN booking b ON b.id_booking = k.id_booking
        JOIN staf_faskes s ON s.id_staf = b.id_staf
        JOIN users u ON u.id_user = s.id_user
        JOIN faskes f ON f.id_faskes = b.id_faskes
        WHERE k.id_konsultasi = ? AND b.id_pasien = ? LIMIT 1";
$st = db()->prepare($sql);
$st->execute(array($id_kons, (int)$u['id_pasien']));
$k = $st->fetch();
if (!$k) {
    flash_set('err', 'Ruang konsultasi tidak ditemukan.');
    redirect('pasien/jadwal_saya.php');
}

$hari = (int)date('N', strtotime($k['tanggal']));
$jq = db()->prepare("SELECT durasi_slot FROM jadwal_praktik WHERE id_staf = ? AND hari = ? AND jenis_layanan = 'chat' LIMIT 1");
$jq->execute(array((int)$k['id_staf'], $hari));
$jRow = $jq->fetch();
$durasi = $jRow ? max(20, (int)$jRow['durasi_slot']) : 20;

$start_ts = strtotime($k['tanggal'] . ' ' . $k['jam_mulai']) - 300;
$end_ts = strtotime($k['tanggal'] . ' ' . $k['jam_mulai']) + ($durasi * 60) + 300;
$now = time();
$in_window = ($now >= $start_ts && $now <= $end_ts);
$is_closed = ($k['status'] === 'selesai');
$can_send = (!$is_closed && $in_window);

$mStmt = db()->prepare("SELECT id_pesan, id_user, isi_pesan, DATE_FORMAT(waktu_kirim, '%H:%i') AS waktu_short FROM pesan_chat WHERE id_konsultasi = ? ORDER BY id_pesan ASC");
$mStmt->execute(array($id_kons));
$msgs = $mStmt->fetchAll();
$last_id = 0;
foreach ($msgs as $m) {
    $last_id = (int)$m['id_pesan'];
}

$page_title = $k['nama_dokter'];
$back_url = url('pasien/jadwal_saya.php');
$step_label = $k['kode_konsultasi'];
$show_nav = false;
$extra_js = array('chat.js', 'voice.js');
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="card row-between">
  <div>
    <strong><?php echo e($k['nama_dokter']); ?></strong>
    <div class="muted"><?php echo e(($k['spesialisasi'] ? $k['spesialisasi'] : 'Dokter') . ' · ' . tanggal_indo($k['tanggal']) . ' ' . substr($k['jam_mulai'], 0, 5)); ?></div>
  </div>
  <span class="badge <?php echo $is_closed ? 'badge-gray' : ($can_send ? 'badge-green' : 'badge-yellow'); ?>">
    <?php echo $is_closed ? 'Selesai' : ($can_send ? 'Aktif' : 'Menunggu jadwal'); ?>
  </span>
</div>

<?php if (!$is_closed && !$in_window): ?>
  <div class="banner banner-warn">
    <span>⏳ Menunggu jadwal: ruang chat terbuka mulai 5 menit sebelum <?php echo e(substr($k['jam_mulai'], 0, 5)); ?> (<?php echo e(tanggal_indo($k['tanggal'])); ?>).</span>
  </div>
<?php endif; ?>

<div class="banner banner-info" id="chatClosedNotice" <?php echo $is_closed ? '' : 'hidden'; ?>>
  <span>Konsultasi telah selesai. Anda dapat melihat ringkasan di menu Riwayat.</span>
</div>

<div class="chat" id="chatMessages" data-konsultasi-id="<?php echo $id_kons; ?>" data-user-id="<?php echo (int)$u['id_user']; ?>" data-last-id="<?php echo $last_id; ?>">
  <?php if (empty($msgs)): ?>
    <p class="center muted mt-2">Belum ada pesan. Sampaikan keluhan Anda dengan jelas.</p>
  <?php else: ?>
    <?php foreach ($msgs as $m):
      $is_out = ((int)$m['id_user'] === (int)$u['id_user']);
    ?>
      <div class="bubble <?php echo $is_out ? 'out' : 'in'; ?>">
        <?php echo e($m['isi_pesan']); ?>
        <span class="time"><?php echo e($m['waktu_short']); ?></span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if ($can_send): ?>
  <div class="quick-replies mb-2" style="padding-bottom:64px;">
    <button type="button" class="chip" data-quick-reply="Selamat pagi/malam Dok, saya ingin berkonsultasi.">Salam</button>
    <button type="button" class="chip" data-quick-reply="Mohon penjelasan tertulis secara singkat dan jelas.">Minta teks jelas</button>
    <button type="button" class="chip" data-quick-reply="Terima kasih Dok, sudah jelas.">Terima kasih</button>
  </div>

  <form class="chat-input" id="chatForm">
    <input type="text" id="chatInput" class="input" maxlength="2000" placeholder="Tulis pesan (maks. 2000 huruf)..." aria-label="Tulis pesan chat" required>
    <button type="button" class="icon-btn" data-voice-dictate="chatInput" aria-label="Dikte pesan dengan suara">🎤</button>
    <button type="submit" class="btn btn-sm">Kirim</button>
  </form>
<?php endif; ?>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
