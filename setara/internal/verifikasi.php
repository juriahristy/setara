<?php
/**
 * Halaman internal verifikasi faskes dan STR/SIP staf (dilindungi INTERNAL_KEY).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$kunci = get('kunci', post('kunci', isset($_SESSION['internal_ok']) ? INTERNAL_KEY : ''));
$unlocked = ($kunci === INTERNAL_KEY);
if ($unlocked) {
    $_SESSION['internal_ok'] = true;
}

if ($unlocked && is_post()) {
    csrf_verify();
    $jenis = post('jenis');
    $id = (int)post('id');
    $status = post('status');
    if (in_array($status, array('terverifikasi', 'ditolak', 'menunggu'), true)) {
        if ($jenis === 'faskes') {
            db()->prepare('UPDATE faskes SET status_verifikasi = ? WHERE id_faskes = ?')->execute(array($status, $id));
            audit_log(null, 'verifikasi_faskes', 'faskes:' . $id . '=' . $status);
        } elseif ($jenis === 'staf') {
            db()->prepare('UPDATE staf_faskes SET status_verifikasi = ? WHERE id_staf = ?')->execute(array($status, $id));
            audit_log(null, 'verifikasi_staf', 'staf:' . $id . '=' . $status);
        }
        flash_set('ok', 'Status verifikasi diperbarui.');
    }
    redirect('internal/verifikasi.php');
}

$page_title = 'Verifikasi Internal';
$back_url = url('auth/login.php');
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<?php if (!$unlocked): ?>
  <div class="card stack">
    <h1>Akses Verifikasi Internal</h1>
    <p class="muted">Masukkan kunci internal dari <code>config/config.php</code> untuk memverifikasi Faskes &amp; STR/SIP staf.</p>
    <form method="get" class="stack">
      <label class="field">
        <span class="lbl">Kunci Internal</span>
        <input type="password" name="kunci" class="input" placeholder="Masukkan INTERNAL_KEY" required>
      </label>
      <button type="submit" class="btn btn-block">Buka Panel Verifikasi</button>
    </form>
  </div>
<?php else:
  $faskes_rows = db()->query('SELECT * FROM faskes ORDER BY id_faskes DESC')->fetchAll();
  $staf_rows = db()->query('SELECT s.*, u.nama_lengkap, f.nama_faskes FROM staf_faskes s JOIN users u ON u.id_user = s.id_user JOIN faskes f ON f.id_faskes = s.id_faskes ORDER BY s.id_staf DESC')->fetchAll();
?>
  <div class="stack">
    <div class="banner banner-info">Panel demo internal untuk verifikasi Faskes dan nomor STR/SIP dokter/apoteker.</div>

    <h2>Daftar Faskes</h2>
    <?php foreach ($faskes_rows as $f): ?>
      <div class="card stack">
        <div class="row-between">
          <strong><?php echo e($f['nama_faskes']); ?></strong>
          <span class="badge <?php echo $f['status_verifikasi'] === 'terverifikasi' ? 'badge-green' : ($f['status_verifikasi'] === 'ditolak' ? 'badge-red' : 'badge-yellow'); ?>"><?php echo e($f['status_verifikasi']); ?></span>
        </div>
        <small class="muted"><?php echo e($f['jenis_faskes'] . ' · ' . $f['kota']); ?></small>
        <form method="post" class="row">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="jenis" value="faskes">
          <input type="hidden" name="id" value="<?php echo (int)$f['id_faskes']; ?>">
          <button type="submit" name="status" value="terverifikasi" class="btn btn-sm btn-success">Verifikasi</button>
          <button type="submit" name="status" value="ditolak" class="btn btn-sm btn-danger">Tolak</button>
        </form>
      </div>
    <?php endforeach; ?>

    <h2>Daftar Staf (STR / SIP)</h2>
    <?php foreach ($staf_rows as $s): ?>
      <div class="card stack">
        <div class="row-between">
          <strong><?php echo e($s['nama_lengkap']); ?></strong>
          <span class="badge <?php echo $s['status_verifikasi'] === 'terverifikasi' ? 'badge-green' : ($s['status_verifikasi'] === 'ditolak' ? 'badge-red' : 'badge-yellow'); ?>"><?php echo e($s['status_verifikasi']); ?></span>
        </div>
        <small class="muted"><?php echo e(ucfirst($s['fungsi']) . ' · ' . $s['nama_faskes'] . ($s['no_str_sip'] ? ' · STR/SIP: ' . $s['no_str_sip'] : '')); ?></small>
        <form method="post" class="row">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="jenis" value="staf">
          <input type="hidden" name="id" value="<?php echo (int)$s['id_staf']; ?>">
          <button type="submit" name="status" value="terverifikasi" class="btn btn-sm btn-success">Verifikasi</button>
          <button type="submit" name="status" value="ditolak" class="btn btn-sm btn-danger">Tolak</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
