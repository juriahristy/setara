<?php
/**
 * A11 Lupa PIN: masukkan No. HP + pilih metode kirim kode (SMS / WhatsApp simulasi) -> OTP -> PIN baru.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(home_by_role());
}

$no_hp = '';
$metode = 'whatsapp';
$error = '';

if (is_post()) {
    csrf_verify();
    $no_hp = normalize_hp(post('no_hp'));
    $metode = post('metode', 'whatsapp');

    if (strlen($no_hp) < 9) {
        $error = 'Masukkan nomor HP yang terdaftar.';
    } else {
        $st = db()->prepare('SELECT id_user FROM users WHERE no_hp = ? LIMIT 1');
        $st->execute(array($no_hp));
        $usr = $st->fetch();
        if (!$usr) {
            $error = 'Nomor HP tidak ditemukan.';
        } else {
            $kode = generate_otp();
            $berlaku = date('Y-m-d H:i:s', time() + 300);
            db()->prepare("UPDATE otp_codes SET dipakai = 1 WHERE no_hp = ? AND tujuan = 'lupa_pin' AND dipakai = 0")
                ->execute(array($no_hp));
            db()->prepare("INSERT INTO otp_codes (no_hp, kode, tujuan, berlaku_sampai) VALUES (?, ?, 'lupa_pin', ?)")
                ->execute(array($no_hp, $kode, $berlaku));

            unset($_SESSION['reg_data'], $_SESSION['reg_otp_ok'], $_SESSION['reset_otp_ok']);
            $_SESSION['reset_hp'] = $no_hp;
            $_SESSION['demo_otp'] = $kode;
            audit_log($usr['id_user'], 'lupa_pin_kirim_otp', $metode);
            redirect('auth/otp.php');
        }
    }
}

$page_title = 'Lupa PIN';
$back_url = url('auth/login.php');
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="banner banner-sim">Mode demo: OTP dan pembayaran simulasi</div>

<div class="stack">
  <h1>Lupa PIN</h1>
  <p class="muted">Masukkan nomor HP terdaftar untuk menerima kode verifikasi.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="stack">
    <?php echo csrf_field(); ?>
    <label class="field">
      <span class="lbl">Nomor HP Terdaftar</span>
      <input type="tel" name="no_hp" class="input" inputmode="numeric" value="<?php echo e($no_hp); ?>" placeholder="0812xxxxxxxx" required>
    </label>

    <div class="field">
      <span class="lbl">Metode Kirim Kode (Simulasi)</span>
      <div class="grid-2">
        <label class="tile selected" style="cursor:pointer;">
          <input type="radio" name="metode" value="whatsapp" class="sr-only met-rb" checked>
          <span class="ico" aria-hidden="true">💬</span>
          <span>WhatsApp</span>
        </label>
        <label class="tile" style="cursor:pointer;">
          <input type="radio" name="metode" value="sms" class="sr-only met-rb">
          <span class="ico" aria-hidden="true">📩</span>
          <span>SMS</span>
        </label>
      </div>
    </div>

    <button type="submit" class="btn btn-block mt-1">Kirim Kode Verifikasi</button>
  </form>
</div>

<script>
  (function () {
    var rbs = document.querySelectorAll('.met-rb');
    for (var i = 0; i < rbs.length; i++) {
      rbs[i].addEventListener('change', function () {
        for (var j = 0; j < rbs.length; j++) {
          rbs[j].closest('.tile').classList.toggle('selected', rbs[j].checked);
        }
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
