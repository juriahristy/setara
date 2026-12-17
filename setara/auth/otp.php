<?php
/**
 * A5 Masukkan Kode OTP (simulasi): 6 kotak kode + keypad numerik.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(home_by_role());
}

$tujuan = isset($_SESSION['reset_hp']) && empty($_SESSION['reg_data']) ? 'lupa_pin' : 'daftar';
$no_hp = ($tujuan === 'daftar' && !empty($_SESSION['reg_data']['no_hp']))
    ? $_SESSION['reg_data']['no_hp']
    : (isset($_SESSION['reset_hp']) ? $_SESSION['reset_hp'] : '');

if ($no_hp === '') {
    flash_set('warn', 'Silakan mulai pendaftaran atau lupa PIN terlebih dahulu.');
    redirect('auth/register.php');
}

$error = '';
if (is_post()) {
    csrf_verify();
    $kode = preg_replace('/\D/', '', post('kode'));
    if (strlen($kode) !== 6) {
        $error = 'Masukkan 6 digit kode verifikasi.';
    } else {
        $stmt = db()->prepare('SELECT id_otp FROM otp_codes WHERE no_hp = ? AND tujuan = ? AND kode = ? AND dipakai = 0 AND berlaku_sampai >= NOW() ORDER BY id_otp DESC LIMIT 1');
        $stmt->execute(array($no_hp, $tujuan, $kode));
        $row = $stmt->fetch();
        if (!$row) {
            $error = 'Kode OTP salah atau kedaluwarsa. Klik Kirim ulang untuk kode baru.';
        } else {
            db()->prepare('UPDATE otp_codes SET dipakai = 1 WHERE id_otp = ?')->execute(array($row['id_otp']));
            if ($tujuan === 'daftar') {
                $_SESSION['reg_otp_ok'] = true;
                redirect('auth/pin.php');
            } else {
                $_SESSION['reset_otp_ok'] = true;
                redirect('auth/pin.php?mode=reset');
            }
        }
    }
}

$demo_kode = isset($_SESSION['demo_otp']) ? $_SESSION['demo_otp'] : '';
if ($demo_kode === '') {
    $q = db()->prepare('SELECT kode FROM otp_codes WHERE no_hp = ? AND tujuan = ? AND dipakai = 0 AND berlaku_sampai >= NOW() ORDER BY id_otp DESC LIMIT 1');
    $q->execute(array($no_hp, $tujuan));
    $r = $q->fetch();
    $demo_kode = $r ? $r['kode'] : '';
}

$page_title = 'Masukkan Kode';
$back_url = url($tujuan === 'daftar' ? 'auth/register.php' : 'auth/lupa_pin.php');
$step_label = $tujuan === 'daftar' ? 'Langkah 3/3' : 'Verifikasi';
$show_nav = false;
$extra_js = array('keypad.js');
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="banner banner-sim">Mode demo: OTP dan pembayaran simulasi</div>

<?php if ($demo_kode !== ''): ?>
  <div class="banner banner-info" role="status">
    <span><strong>Kode OTP Demo Anda:</strong> <span style="font-size:1.2em;font-weight:800;letter-spacing:3px;"><?php echo e($demo_kode); ?></span> (berlaku 5 menit)</span>
  </div>
<?php endif; ?>

<div class="stack">
  <h1>Masukkan Kode</h1>
  <p class="muted">Kode 6 digit dikirim ke nomor <strong><?php echo e(mask_hp($no_hp)); ?></strong>.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="stack" data-keypad="otp" data-target="otpHidden">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="kode" id="otpHidden" value="">

    <div class="code-boxes" aria-label="Kode OTP 6 digit">
      <?php for ($i = 1; $i <= 6; $i++): ?>
        <input type="text" inputmode="numeric" maxlength="1" aria-label="Digit <?php echo $i; ?>">
      <?php endfor; ?>
    </div>

    <div class="keypad" aria-label="Papan angka OTP">
      <?php for ($d = 1; $d <= 9; $d++): ?>
        <button type="button" data-key="<?php echo $d; ?>"><?php echo $d; ?></button>
      <?php endfor; ?>
      <button type="button" class="k-del" data-key="del" aria-label="Hapus">⌫</button>
      <button type="button" data-key="0">0</button>
      <button type="button" class="k-ok" data-key="ok" aria-label="Verifikasi">✓</button>
    </div>

    <button type="submit" class="btn btn-block">Verifikasi</button>
  </form>

  <div class="center">
    <button type="button" class="btn btn-ghost" id="btnResendOtp">Kirim ulang kode OTP</button>
  </div>
</div>

<script>
  (function () {
    var btn = document.getElementById('btnResendOtp');
    if (!btn) return;
    btn.addEventListener('click', function () {
      var fd = new FormData();
      fd.append('csrf_token', window.SETARA.csrf);
      fd.append('aksi', 'kirim');
      fd.append('tujuan', <?php echo json_encode($tujuan); ?>);
      fd.append('no_hp', <?php echo json_encode($no_hp); ?>);
      fetch(window.SETARA.baseUrl + '/api/otp.php', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
      }).then(function (r) { return r.json(); }).then(function (res) {
        if (res.ok) {
          window.location.reload();
        } else {
          window.setaraToast(res.error || 'Gagal mengirim ulang OTP.', 'err');
        }
      });
    });
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
