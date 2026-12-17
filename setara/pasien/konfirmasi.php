<?php
/**
 * B4 Konfirmasi Janji Temu & Pembayaran Simulasi (QRIS/Transfer, BPJS segera).
 * Kunjungan gratis -> langsung dikonfirmasi + nomor antrean. Chat -> bayar simulasi -> konsultasi.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('pasien');
$id_pasien = (int)$u['id_pasien'];

$id_staf = (int)get('staf', post('staf', 0));
$jenis = get('jenis', post('jenis', 'chat'));
$tanggal = get('tanggal', post('tanggal', ''));
$jam = get('jam', post('jam', ''));
$id_booking_existing = (int)get('booking', post('id_booking', 0));

if (!in_array($jenis, array('chat', 'kunjungan'), true)) {
    $jenis = 'chat';
}

// Jika melanjutkan pembayaran booking yang sudah menunggu_bayar
if ($id_booking_existing > 0) {
    $bq = db()->prepare('SELECT b.*, u.nama_lengkap AS nama_dokter, s.spesialisasi, f.nama_faskes FROM booking b JOIN staf_faskes s ON s.id_staf = b.id_staf JOIN users u ON u.id_user = s.id_user JOIN faskes f ON f.id_faskes = b.id_faskes WHERE b.id_booking = ? AND b.id_pasien = ?');
    $bq->execute(array($id_booking_existing, $id_pasien));
    $bk = $bq->fetch();
    if (!$bk) {
        flash_set('err', 'Data booking tidak ditemukan.');
        redirect('pasien/jadwal_saya.php');
    }
    $id_staf = (int)$bk['id_staf'];
    $jenis = $bk['jenis_layanan'];
    $tanggal = $bk['tanggal'];
    $jam = substr($bk['jam_mulai'], 0, 5);
}

$st = db()->prepare("SELECT s.*, u.nama_lengkap AS nama_dokter, f.id_faskes, f.nama_faskes, f.alamat
                     FROM staf_faskes s
                     JOIN users u ON u.id_user = s.id_user
                     JOIN faskes f ON f.id_faskes = s.id_faskes
                     WHERE s.id_staf = ? AND s.fungsi = 'dokter' AND s.status_verifikasi = 'terverifikasi' AND f.status_verifikasi = 'terverifikasi'");
$st->execute(array($id_staf));
$dokter = $st->fetch();

if (!$dokter || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || !preg_match('/^\d{2}:\d{2}$/', $jam)) {
    flash_set('err', 'Data jadwal tidak lengkap.');
    redirect('pasien/cari.php');
}

$hari = (int)date('N', strtotime($tanggal));
$jq = db()->prepare('SELECT tarif FROM jadwal_praktik WHERE id_staf = ? AND hari = ? AND jenis_layanan = ? LIMIT 1');
$jq->execute(array($id_staf, $hari, $jenis));
$jRow = $jq->fetch();
$tarif = ($jenis === 'kunjungan') ? 0 : ($jRow ? (int)$jRow['tarif'] : 25000);

$error = '';
if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', 'konfirmasi');
    $metode = post('metode', 'qris');
    if (!in_array($metode, array('qris', 'transfer'), true)) {
        $metode = 'qris';
    }

    if ($aksi === 'gagal') {
        $error = 'Simulasi pembayaran gagal: transaksi dibatalkan. Silakan coba bayar kembali.';
        audit_log($u['id_user'], 'pembayaran_gagal_simulasi', $jenis . ':' . $tanggal . ' ' . $jam);
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($id_booking_existing > 0) {
                $id_booking = $id_booking_existing;
                $cekB = $pdo->prepare('SELECT status FROM booking WHERE id_booking = ? AND id_pasien = ? FOR UPDATE');
                $cekB->execute(array($id_booking, $id_pasien));
                $curB = $cekB->fetch();
                if (!$curB) {
                    throw new Exception('Booking tidak ditemukan.');
                }
            } else {
                // Pastikan jam belum lewat
                if (strtotime($tanggal . ' ' . $jam) <= time()) {
                    throw new Exception('Slot waktu sudah lewat. Pilih jam lain.');
                }
                $kode_booking = 'BK-' . generate_code(6);
                $status_awal = ($jenis === 'kunjungan' || $tarif === 0) ? 'dikonfirmasi' : 'menunggu_bayar';
                $insB = $pdo->prepare('INSERT INTO booking (kode_booking, id_pasien, id_staf, id_faskes, tanggal, jam_mulai, jenis_layanan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $insB->execute(array($kode_booking, $id_pasien, $id_staf, (int)$dokter['id_faskes'], $tanggal, $jam . ':00', $jenis, $status_awal));
                $id_booking = (int)$pdo->lastInsertId();
            }

            if ($jenis === 'kunjungan') {
                // Buat nomor antrean A-001 per faskes per hari
                $cntQ = $pdo->prepare('SELECT COUNT(*) FROM antrean WHERE id_faskes = ? AND tanggal = ? FOR UPDATE');
                $cntQ->execute(array((int)$dokter['id_faskes'], $tanggal));
                $urut = (int)$cntQ->fetchColumn() + 1;
                $no_antrean = 'A-' . str_pad((string)$urut, 3, '0', STR_PAD_LEFT);

                $insA = $pdo->prepare('INSERT INTO antrean (id_booking, id_faskes, tanggal, nomor_antrean) VALUES (?, ?, ?, ?)');
                $insA->execute(array($id_booking, (int)$dokter['id_faskes'], $tanggal, $no_antrean));
                $id_antrean = (int)$pdo->lastInsertId();

                $pdo->commit();
                audit_log($u['id_user'], 'booking_kunjungan', $no_antrean);
                flash_set('ok', 'Booking kunjungan berhasil! Nomor antrean Anda: ' . $no_antrean);
                redirect('pasien/antrean.php?id=' . $id_antrean);
            } else {
                // Chat: catat pembayaran simulasi berhasil -> konfirmasi booking -> buat konsultasi
                $pdo->prepare("UPDATE booking SET status = 'dikonfirmasi' WHERE id_booking = ?")->execute(array($id_booking));
                $pdo->prepare("INSERT INTO pembayaran (id_user, jenis, id_booking, jumlah, metode, status, waktu_bayar) VALUES (?, 'konsultasi', ?, ?, ?, 'berhasil', NOW())")
                    ->execute(array($u['id_user'], $id_booking, $tarif, $metode));

                $kode_kons = 'K-' . generate_code(6);
                $pdo->prepare('INSERT INTO konsultasi (id_booking, kode_konsultasi, status) VALUES (?, ?, ?)')
                    ->execute(array($id_booking, $kode_kons, 'terjadwal'));
                $id_kons = (int)$pdo->lastInsertId();

                $pdo->commit();
                audit_log($u['id_user'], 'bayar_konsultasi', $kode_kons . ' (' . $metode . ')');
                flash_set('ok', 'Pembayaran simulasi berhasil! Jadwal chat dikonfirmasi.');
                redirect('pasien/chat.php?id=' . $id_kons);
            }
        } catch (PDOException $ex) {
            $pdo->rollBack();
            if ($ex->getCode() === '23000') {
                $error = 'Slot sudah terisi, pilih slot lain.';
            } else {
                $error = 'Terjadi kesalahan saat menyimpan booking.';
            }
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = $ex->getMessage();
        }
    }
}

$page_title = 'Konfirmasi Janji';
$back_url = url('pasien/jadwal.php?staf=' . $id_staf . '&jenis=' . urlencode($jenis) . '&tanggal=' . urlencode($tanggal));
$nav_active = 'konsultasi';
include __DIR__ . '/../includes/layout_top.php';
?>
<?php if ($jenis === 'chat' && $tarif > 0): ?>
  <div class="banner banner-sim">Mode demo: OTP dan pembayaran simulasi</div>
<?php endif; ?>

<div class="stack">
  <h1>Konfirmasi Janji Temu</h1>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card stack">
    <div class="row-between">
      <span class="muted">Dokter</span>
      <strong><?php echo e($dokter['nama_dokter']); ?></strong>
    </div>
    <div class="row-between">
      <span class="muted">Faskes</span>
      <strong><?php echo e($dokter['nama_faskes']); ?></strong>
    </div>
    <div class="row-between">
      <span class="muted">Layanan</span>
      <span class="badge"><?php echo $jenis === 'kunjungan' ? 'Tatap Muka (Antrean)' : 'Konsultasi Chat'; ?></span>
    </div>
    <div class="row-between">
      <span class="muted">Tanggal &amp; Jam</span>
      <strong><?php echo e(tanggal_indo($tanggal) . ' · ' . $jam); ?></strong>
    </div>
    <hr style="border:0;border-top:1px solid var(--ink-200);">
    <div class="row-between">
      <strong>Total Biaya</strong>
      <strong class="text-blue" style="font-size:var(--fs-lg);">
        <?php echo ($jenis === 'kunjungan' || $tarif === 0) ? 'Gratis' : e(rupiah($tarif)); ?>
      </strong>
    </div>
  </div>

  <form method="post" class="stack">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="staf" value="<?php echo $id_staf; ?>">
    <input type="hidden" name="jenis" value="<?php echo e($jenis); ?>">
    <input type="hidden" name="tanggal" value="<?php echo e($tanggal); ?>">
    <input type="hidden" name="jam" value="<?php echo e($jam); ?>">
    <?php if ($id_booking_existing > 0): ?>
      <input type="hidden" name="id_booking" value="<?php echo $id_booking_existing; ?>">
    <?php endif; ?>

    <?php if ($jenis === 'chat' && $tarif > 0): ?>
      <div class="card stack">
        <h3>Metode Pembayaran (Simulasi)</h3>
        <label class="check">
          <input type="radio" name="metode" value="qris" checked>
          <span>QRIS (Simulasi instan)</span>
        </label>
        <label class="check">
          <input type="radio" name="metode" value="transfer">
          <span>Transfer Virtual Account (Simulasi)</span>
        </label>
        <label class="check" style="opacity:.5;">
          <input type="radio" disabled>
          <span>BPJS Kesehatan <span class="badge badge-gray">Segera</span></span>
        </label>
      </div>

      <button type="submit" name="aksi" value="konfirmasi" class="btn btn-block">Bayar (Simulasi) — <?php echo e(rupiah($tarif)); ?></button>
      <button type="submit" name="aksi" value="gagal" class="btn btn-outline btn-block">Simulasikan Pembayaran Gagal</button>
    <?php else: ?>
      <div class="banner banner-info">Kunjungan tatap muka tidak dikenai biaya di aplikasi. Nomor antrean langsung diterbitkan.</div>
      <button type="submit" name="aksi" value="konfirmasi" class="btn btn-block">Konfirmasi &amp; Ambil Nomor Antrean</button>
    <?php endif; ?>
  </form>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
