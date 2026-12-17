<?php
/**
 * A10 Masuk Akun: tab peran, No. HP + PIN (dengan ikon mata), batas 5x salah PIN.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(home_by_role());
}

$role = get('role', isset($_SESSION['reg_role']) ? $_SESSION['reg_role'] : 'pasien');
if (!in_array($role, array('pasien', 'keluarga', 'faskes'), true)) {
    $role = 'pasien';
}
$no_hp = '';
$error = '';

$lock_rem = pin_lock_remaining();
if ($lock_rem > 0) {
    $menit = (int)ceil($lock_rem / 60);
    $error = 'Terlalu banyak percobaan PIN salah. Akun dikunci sementara selama ' . $menit . ' menit (' . $lock_rem . ' detik).';
}

if (is_post()) {
    csrf_verify();
    $role = post('role', 'pasien');
    if (!in_array($role, array('pasien', 'keluarga', 'faskes'), true)) {
        $role = 'pasien';
    }
    $no_hp = normalize_hp(post('no_hp'));
    $pin = preg_replace('/\D/', '', post('pin'));

    $lock_rem = pin_lock_remaining();
    if ($lock_rem > 0) {
        $error = 'Akses masuk dikunci sementara selama ' . $lock_rem . ' detik karena 5× salah PIN.';
    } elseif ($no_hp === '' || strlen($pin) !== 6) {
        $error = 'Masukkan nomor HP dan PIN 6 digit.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE no_hp = ? AND role = ? LIMIT 1');
        $stmt->execute(array($no_hp, $role));
        $user = $stmt->fetch();
        if (!$user || !password_verify($pin, $user['pin_hash'])) {
            $fails = pin_record_fail($user ? $user['id_user'] : null, $no_hp);
            if ($fails >= 5) {
                $error = 'PIN salah 5×. Percobaan masuk dikunci selama 5 menit.';
            } else {
                $sisa = 5 - $fails;
                $error = 'Nomor HP, peran, atau PIN tidak sesuai. Sisa percobaan: ' . $sisa . '×.';
            }
        } elseif ($user['status_akun'] !== 'aktif') {
            $error = 'Akun Anda sedang nonaktif.';
        } else {
            pin_reset_fails();
            $_SESSION['reg_role'] = $role;
            login_user($user);
            redirect(home_by_role($user['role']));
        }
    }
}

$page_title = 'Masuk Akun';
$back_url = url('auth/role.php');
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Masuk ke SETARA</h1>
  <p class="muted">Pilih peran lalu masukkan nomor HP dan PIN 6 digit Anda.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="stack" id="loginForm">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="role" id="loginRoleInput" value="<?php echo e($role); ?>">

    <div class="seg" role="tablist" aria-label="Pilih peran akun">
      <button type="button" class="role-tab <?php echo $role === 'pasien' ? 'on' : ''; ?>" data-role="pasien">Pasien</button>
      <button type="button" class="role-tab <?php echo $role === 'keluarga' ? 'on' : ''; ?>" data-role="keluarga">Keluarga</button>
      <button type="button" class="role-tab <?php echo $role === 'faskes' ? 'on' : ''; ?>" data-role="faskes">Faskes</button>
    </div>

    <label class="field">
      <span class="lbl">Nomor HP</span>
      <input type="tel" name="no_hp" class="input" inputmode="numeric" value="<?php echo e($no_hp); ?>" placeholder="0812xxxxxxxx" required>
    </label>

    <label class="field">
      <span class="lbl">PIN 6 Digit</span>
      <div class="input-icon-right" style="position:relative;">
        <input type="password" name="pin" id="loginPin" class="input" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="••••••" required>
        <button type="button" class="input-toggle-eye" data-toggle-pin="loginPin" aria-label="Tampilkan PIN">👁️</button>
      </div>
    </label>

    <div class="row-between">
      <a href="<?php echo e(url('auth/lupa_pin.php')); ?>">Lupa PIN?</a>
      <a href="<?php echo e(url('auth/role.php')); ?>">Daftar Akun Baru</a>
    </div>

    <button type="submit" class="btn btn-block mt-1">Masuk</button>
  </form>

  <div class="card stack mt-1">
    <h3>Akun Demo Cepat (PIN: <code>123456</code>)</h3>
    <div class="muted">
      Pasien Siti: <code>081200000001</code> · Pak Hasan: <code>081200000002</code><br>
      Keluarga Dewi: <code>081200000003</code><br>
      Dokter Andi: <code>081200000004</code> · Apoteker Maya: <code>081200000005</code> · Admin Klinik: <code>081200000006</code>
    </div>
  </div>
</div>

<script>
  (function () {
    var tabs = document.querySelectorAll('.role-tab[data-role]');
    var input = document.getElementById('loginRoleInput');
    for (var i = 0; i < tabs.length; i++) {
      tabs[i].addEventListener('click', function () {
        for (var j = 0; j < tabs.length; j++) tabs[j].classList.remove('on');
        this.classList.add('on');
        input.value = this.getAttribute('data-role');
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
