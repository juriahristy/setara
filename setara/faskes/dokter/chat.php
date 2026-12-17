<?php
/**
 * D3 Konsultasi Chat Dokter: identitas pasien disamarkan ke kode_konsultasi, kebutuhan komunikasi tampil utuh.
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
$id_kons = (int)get('id', 0);

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', '');
    $kid = (int)post('id_konsultasi', 0);
    if ($aksi === 'selesai' && $kid > 0) {
        $chk = db()->prepare("SELECT k.id_konsultasi, k.id_booking, b.id_pasien, b.id_faskes, b.tanggal FROM konsultasi k JOIN booking b ON b.id_booking = k.id_booking WHERE k.id_konsultasi = ? AND b.id_staf = ? LIMIT 1");
        $chk->execute(array($kid, $id_staf));
        $row = $chk->fetch();
        if ($row) {
            db()->prepare("UPDATE konsultasi SET status = 'selesai', selesai_pada = NOW() WHERE id_konsultasi = ?")->execute(array($kid));
            db()->prepare("UPDATE booking SET status = 'selesai' WHERE id_booking = ?")->execute(array((int)$row['id_booking']));

            $keluhan = post('keluhan', 'Konsultasi chat');
            $diag = post('diagnosis_ringkas', 'Konsultasi online selesai');
            $ring = post('ringkasan', 'Konsultasi selesai melalui chat SETARA.');
            db()->prepare("INSERT INTO riwayat_berobat (id_pasien, id_staf, id_faskes, tanggal, keluhan, diagnosis_ringkas, ringkasan, jenis) VALUES (?, ?, ?, ?, ?, ?, ?, 'online')")
                ->execute(array((int)$row['id_pasien'], $id_staf, (int)$row['id_faskes'], $row['tanggal'], $keluhan, $diag, $ring));

            audit_log($u['id_user'], 'selesai_konsultasi', 'kons:' . $kid);
            flash_set('ok', 'Konsultasi diselesaikan dan ringkasan disimpan.');
        }
        redirect('faskes/dokter/chat.php?id=' . $kid);
    }
}

$listQ = db()->prepare("SELECT k.*, b.tanggal, b.jam_mulai, pk.jenis_kebutuhan, pk.cara_komunikasi
                        FROM konsultasi k
                        JOIN booking b ON b.id_booking = k.id_booking
                        LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = b.id_pasien
                        WHERE b.id_staf = ? AND b.status IN ('dikonfirmasi','selesai')
                        ORDER BY FIELD(k.status,'berlangsung','terjadwal','menunggu','selesai'), b.tanggal DESC, b.jam_mulai ASC");
$listQ->execute(array($id_staf));
$kons_list = $listQ->fetchAll();

$active = null;
if ($id_kons > 0) {
    foreach ($kons_list as $kl) {
        if ((int)$kl['id_konsultasi'] === $id_kons) {
            $active = $kl;
            break;
        }
    }
}

$page_title = $active ? ('Pasien ' . $active['kode_konsultasi']) : 'Daftar Konsultasi';
$back_url = url($active ? 'faskes/dokter/chat.php' : 'faskes/dokter/beranda.php');
$nav_active = 'chat';
$show_nav = !$active;
$extra_js = $active ? array('chat.js') : array();
include __DIR__ . '/../../includes/layout_top.php';
?>
<?php if (!$active): ?>
  <div class="stack">
    <h1>Konsultasi Chat</h1>
    <?php if (empty($kons_list)): ?>
      <div class="card"><p class="muted">Belum ada konsultasi chat.</p></div>
    <?php else: ?>
      <?php foreach ($kons_list as $kl): ?>
        <div class="card stack">
          <div class="row-between">
            <strong>Pasien <?php echo e($kl['kode_konsultasi']); ?></strong>
            <span class="badge <?php echo $kl['status'] === 'selesai' ? 'badge-gray' : 'badge-green'; ?>"><?php echo e($kl['status']); ?></span>
          </div>
          <small class="muted"><?php echo e(tanggal_indo($kl['tanggal']) . ' · ' . substr($kl['jam_mulai'], 0, 5)); ?></small>
          <div class="badge-row"><?php echo render_kebutuhan_badges($kl['jenis_kebutuhan']); ?></div>
          <small><strong>Cara komunikasi:</strong> <?php echo e($kl['cara_komunikasi'] ? $kl['cara_komunikasi'] : 'Standar'); ?></small>
          <a href="<?php echo e(url('faskes/dokter/chat.php?id=' . (int)$kl['id_konsultasi'])); ?>" class="btn btn-sm btn-block">Buka Chat</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
<?php else:
  $hari = (int)date('N', strtotime($active['tanggal']));
  $jq = db()->prepare("SELECT durasi_slot FROM jadwal_praktik WHERE id_staf = ? AND hari = ? AND jenis_layanan = 'chat' LIMIT 1");
  $jq->execute(array($id_staf, $hari));
  $jRow = $jq->fetch();
  $durasi = $jRow ? max(20, (int)$jRow['durasi_slot']) : 20;

  $start_ts = strtotime($active['tanggal'] . ' ' . $active['jam_mulai']) - 300;
  $end_ts = strtotime($active['tanggal'] . ' ' . $active['jam_mulai']) + ($durasi * 60) + 300;
  $now = time();
  $in_window = ($now >= $start_ts && $now <= $end_ts);
  $is_closed = ($active['status'] === 'selesai');
  $can_send = (!$is_closed && $in_window);

  $mStmt = db()->prepare("SELECT id_pesan, id_user, isi_pesan, DATE_FORMAT(waktu_kirim, '%H:%i') AS waktu_short FROM pesan_chat WHERE id_konsultasi = ? ORDER BY id_pesan ASC");
  $mStmt->execute(array((int)$active['id_konsultasi']));
  $msgs = $mStmt->fetchAll();
  $last_id = 0;
  foreach ($msgs as $m) $last_id = (int)$m['id_pesan'];
?>
  <div class="card stack">
    <div class="row-between">
      <strong>Pasien <?php echo e($active['kode_konsultasi']); ?></strong>
      <span class="badge <?php echo $is_closed ? 'badge-gray' : ($can_send ? 'badge-green' : 'badge-yellow'); ?>">
        <?php echo $is_closed ? 'Selesai' : ($can_send ? 'Jadwal Aktif' : 'Menunggu jadwal'); ?>
      </span>
    </div>
    <div class="badge-row"><?php echo render_kebutuhan_badges($active['jenis_kebutuhan']); ?></div>
    <div class="banner banner-info">
      <span><strong>Cara komunikasi pasien:</strong> <?php echo e($active['cara_komunikasi'] ? $active['cara_komunikasi'] : 'Komunikasi standar'); ?></span>
    </div>
  </div>

  <?php if (!$is_closed): ?>
    <details class="card">
      <summary><strong>Selesaikan Konsultasi &amp; Tulis Ringkasan</strong></summary>
      <form method="post" class="stack mt-1">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="aksi" value="selesai">
        <input type="hidden" name="id_konsultasi" value="<?php echo (int)$active['id_konsultasi']; ?>">
        <label class="field">
          <span class="lbl">Keluhan</span>
          <input type="text" name="keluhan" class="input" placeholder="Ringkasan keluhan pasien" required>
        </label>
        <label class="field">
          <span class="lbl">Diagnosis Ringkas</span>
          <input type="text" name="diagnosis_ringkas" class="input" placeholder="Contoh: ISPA ringan" required>
        </label>
        <label class="field">
          <span class="lbl">Ringkasan / Saran</span>
          <textarea name="ringkasan" class="input" rows="2" placeholder="Anjuran untuk pasien..."></textarea>
        </label>
        <button type="submit" class="btn btn-success btn-block">Selesaikan Konsultasi</button>
      </form>
    </details>
  <?php endif; ?>

  <div class="chat" id="chatMessages" data-konsultasi-id="<?php echo (int)$active['id_konsultasi']; ?>" data-user-id="<?php echo (int)$u['id_user']; ?>" data-last-id="<?php echo $last_id; ?>">
    <?php foreach ($msgs as $m):
      $is_out = ((int)$m['id_user'] === (int)$u['id_user']);
    ?>
      <div class="bubble <?php echo $is_out ? 'out' : 'in'; ?>">
        <?php echo e($m['isi_pesan']); ?>
        <span class="time"><?php echo e($m['waktu_short']); ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($can_send): ?>
    <form class="chat-input" id="chatForm">
      <input type="text" id="chatInput" class="input" maxlength="2000" placeholder="Balas pesan pasien dengan jelas..." required>
      <button type="submit" class="btn btn-sm">Kirim</button>
    </form>
  <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
