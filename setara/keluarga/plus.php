<?php
/**
 * Langganan SETARA Plus Keluarga (Rp29.000/bulan) + Pembayaran Simulasi.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$u = require_role('keluarga');
$error = '';

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', 'bayar');
    $metode = post('metode', 'qris');

    if ($aksi === 'gagal') {
        $error = 'Simulasi pembayaran gagal: transaksi dibatalkan.';
        audit_log($u['id_user'], 'bayar_plus_gagal_simulasi', 'user:' . $u['id_user']);
    } elseif ($aksi === 'nonaktifkan') {
        db()->prepare("UPDATE langganan SET status = 'berakhir' WHERE id_user = ? AND paket = 'plus_bulanan' AND status = 'aktif'")
            ->execute(array((int)$u['id_user']));
        audit_log($u['id_user'], 'nonaktifkan_plus_demo', 'user:' . $u['id_user']);
        flash_set('warn', 'Langganan SETARA Plus diakhiri (simulasi uji fitur terkunci).');
        redirect('keluarga/plus.php');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE langganan SET status = 'berakhir' WHERE id_user = ? AND paket = 'plus_bulanan' AND status = 'aktif'")
                ->execute(array((int)$u['id_user']));
            $mulai = date('Y-m-d');
            $akhir = date('Y-m-d', strtotime('+1 month'));
            $pdo->prepare("INSERT INTO langganan (id_user, paket, harga, tanggal_mulai, tanggal_berakhir, status) VALUES (?, 'plus_bulanan', ?, ?, ?, 'aktif')")
                ->execute(array((int)$u['id_user'], HARGA_PLUS, $mulai, $akhir));
            $id_lang = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO pembayaran (id_user, jenis, id_langganan, jumlah, metode, status, waktu_bayar) VALUES (?, 'plus_bulanan', ?, ?, ?, 'berhasil', NOW())")
                ->execute(array((int)$u['id_user'], $id_lang, HARGA_PLUS, $metode));
            $pdo->commit();
            audit_log($u['id_user'], 'bayar_setara_plus', $metode);
            flash_set('ok', 'SETARA Plus aktif sampai ' . tanggal_indo($akhir) . '! Semua fitur pantau terbuka.');
            redirect('keluarga/plus.php');
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = 'Gagal memproses pembayaran.';
        }
    }
}

$aktif = is_plus_active($u['id_user']);

$page_title = 'SETARA Plus';
$back_url = url('keluarga/beranda.php');
$nav_active = 'akun';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="banner banner-sim">Mode demo: OTP dan pembayaran simulasi</div>

<div class="stack">
  <h1>SETARA Plus Keluarga</h1>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card card-blue stack">
    <div class="row-between">
      <span>Paket Pendamping</span>
      <span class="badge <?php echo $aktif ? 'badge-plus' : 'badge-gray'; ?>">
        <?php echo $aktif ? '⭐ Aktif' : 'Belum Aktif'; ?>
      </span>
    </div>
    <div style="font-size:var(--fs-2xl);font-weight:800;"><?php echo e(rupiah(HARGA_PLUS)); ?> <small style="font-size:var(--fs-sm);color:rgba(255,255,255,.8);">/ bulan</small></div>
    <div>
      <?php echo $aktif ? ('Berlaku sampai: <strong>' . e(tanggal_indo($aktif['tanggal_berakhir'])) . '</strong>') : 'Berlangganan untuk membuka seluruh fitur pantau pasien.'; ?>
    </div>
  </div>

  <div class="card stack">
    <h3>Manfaat SETARA Plus</h3>
    <ul style="margin:0;padding-left:18px;">
      <li>Kirim pengingat minum obat langsung ke pasien</li>
      <li>Laporan kepatuhan obat 7 &amp; 30 hari + cetak PDF</li>
      <li>Lihat riwayat berobat dan resep obat pasien</li>
      <li>Tambah anggota keluarga lain memantau pasien</li>
    </ul>
  </div>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <h3>Pembayaran Simulasi</h3>
    <label class="check"><input type="radio" name="metode" value="qris" checked> QRIS (Simulasi)</label>
    <label class="check"><input type="radio" name="metode" value="transfer"> Transfer Bank (Simulasi)</label>
    <button type="submit" name="aksi" value="bayar" class="btn btn-block">Bayar (Simulasi) — <?php echo e(rupiah(HARGA_PLUS)); ?></button>
    <button type="submit" name="aksi" value="gagal" class="btn btn-outline btn-block">Simulasikan Pembayaran Gagal</button>
    <?php if ($aktif): ?>
      <button type="submit" name="aksi" value="nonaktifkan" class="btn btn-danger btn-sm">Akhiri Plus (Uji Fitur Terkunci)</button>
    <?php endif; ?>
  </form>

  <a href="<?php echo e(url('auth/logout.php')); ?>" class="btn btn-outline btn-block">Keluar dari Akun</a>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
