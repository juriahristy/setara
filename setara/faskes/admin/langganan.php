<?php
/**
 * Langganan Faskes Tahunan (Rp299.000/tahun) + Pembayaran Simulasi.
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';

$u = require_fungsi('admin');
$staf = $u['staf'];
$id_faskes = (int)$staf['id_faskes'];

$error = '';
if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', 'bayar');
    $metode = post('metode', 'qris');
    if ($aksi === 'gagal') {
        $error = 'Simulasi pembayaran gagal: silakan coba lagi.';
        audit_log($u['id_user'], 'bayar_faskes_gagal_simulasi', 'faskes:' . $id_faskes);
    } elseif ($aksi === 'nonaktifkan') {
        db()->prepare("UPDATE langganan SET status = 'berakhir' WHERE id_faskes = ? AND paket = 'faskes_tahunan' AND status = 'aktif'")
            ->execute(array($id_faskes));
        audit_log($u['id_user'], 'nonaktifkan_langganan_faskes_demo', 'faskes:' . $id_faskes);
        flash_set('warn', 'Langganan faskes diakhiri (simulasi uji nonaktif).');
        redirect('faskes/admin/langganan.php');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE langganan SET status = 'berakhir' WHERE id_faskes = ? AND paket = 'faskes_tahunan' AND status = 'aktif'")
                ->execute(array($id_faskes));
            $mulai = date('Y-m-d');
            $akhir = date('Y-m-d', strtotime('+1 year'));
            $pdo->prepare("INSERT INTO langganan (id_faskes, paket, harga, tanggal_mulai, tanggal_berakhir, status) VALUES (?, 'faskes_tahunan', ?, ?, ?, 'aktif')")
                ->execute(array($id_faskes, HARGA_FASKES, $mulai, $akhir));
            $id_lang = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO pembayaran (id_user, jenis, id_langganan, jumlah, metode, status, waktu_bayar) VALUES (?, 'faskes_tahunan', ?, ?, ?, 'berhasil', NOW())")
                ->execute(array($u['id_user'], $id_lang, HARGA_FASKES, $metode));
            $pdo->commit();
            audit_log($u['id_user'], 'bayar_langganan_faskes', 'faskes:' . $id_faskes);
            flash_set('ok', 'Langganan Faskes Tahunan aktif sampai ' . tanggal_indo($akhir) . '.');
            redirect('faskes/admin/langganan.php');
        } catch (Exception $ex) {
            $pdo->rollBack();
            $error = 'Gagal memproses pembayaran.';
        }
    }
}

$aktif = is_faskes_active($id_faskes);

$page_title = 'Langganan Faskes';
$back_url = url('faskes/admin/antrean.php');
$nav_active = 'langganan';
include __DIR__ . '/../../includes/layout_top.php';
?>
<div class="banner banner-sim">Mode demo: OTP dan pembayaran simulasi</div>

<div class="stack">
  <h1>Paket Faskes Tahunan</h1>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card card-blue stack">
    <div class="row-between">
      <span>Status Langganan</span>
      <span class="badge <?php echo $aktif ? 'badge-green' : 'badge-red'; ?>">
        <?php echo $aktif ? 'Aktif' : 'Tidak Aktif'; ?>
      </span>
    </div>
    <div style="font-size:var(--fs-2xl);font-weight:800;"><?php echo e(rupiah(HARGA_FASKES)); ?> <small style="font-size:var(--fs-sm);color:rgba(255,255,255,.8);">/ tahun</small></div>
    <div>
      <?php echo $aktif ? ('Berlaku sampai: <strong>' . e(tanggal_indo($aktif['tanggal_berakhir'])) . '</strong>') : 'Faskes tidak muncul di pencarian pasien sampai langganan aktif.'; ?>
    </div>
  </div>

  <form method="post" class="card stack">
    <?php echo csrf_field(); ?>
    <h3>Pembayaran Simulasi</h3>
    <label class="check"><input type="radio" name="metode" value="qris" checked> QRIS (Simulasi)</label>
    <label class="check"><input type="radio" name="metode" value="transfer"> Transfer Bank (Simulasi)</label>
    <button type="submit" name="aksi" value="bayar" class="btn btn-block">Bayar (Simulasi) — <?php echo e(rupiah(HARGA_FASKES)); ?></button>
    <button type="submit" name="aksi" value="gagal" class="btn btn-outline btn-block">Simulasikan Pembayaran Gagal</button>
    <?php if ($aktif): ?>
      <button type="submit" name="aksi" value="nonaktifkan" class="btn btn-danger btn-sm">Akhiri Langganan (Uji Skenario Nonaktif)</button>
    <?php endif; ?>
  </form>
</div>
<?php include __DIR__ . '/../../includes/layout_bottom.php'; ?>
