<?php
/**
 * A3 Pilih Peran ("Saya adalah"): Pasien, Keluarga, Faskes. Simpan pilihan di sesi.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(home_by_role());
}

$selected_role = isset($_SESSION['reg_role']) ? $_SESSION['reg_role'] : 'pasien';
$error = '';

if (is_post()) {
    csrf_verify();
    $role = post('role', '');
    $aksi = post('aksi', 'daftar');
    if (!in_array($role, array('pasien', 'keluarga', 'faskes'), true)) {
        $error = 'Pilih salah satu peran terlebih dahulu.';
    } else {
        $_SESSION['reg_role'] = $role;
        if ($aksi === 'masuk') {
            redirect('auth/login.php?role=' . urlencode($role));
        }
        redirect('auth/register.php');
    }
}

$page_title = 'Pilih Peran';
$back_url = url('auth/onboarding.php');
$step_label = 'Langkah 1/3';
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Saya adalah</h1>
  <p class="muted">Pilih peran Anda untuk menyesuaikan tampilan dan layanan SETARA.</p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="stack" id="roleForm">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="role" id="roleInput" value="<?php echo e($selected_role); ?>">

    <button type="button" class="role-card <?php echo $selected_role === 'pasien' ? 'selected' : ''; ?>" data-role="pasien">
      <span class="ico" aria-hidden="true">♿</span>
      <span>
        Pasien
        <small class="muted" style="display:block;font-weight:400;">Penyandang disabilitas atau lansia · Gratis daftar</small>
      </span>
    </button>

    <button type="button" class="role-card <?php echo $selected_role === 'keluarga' ? 'selected' : ''; ?>" data-role="keluarga">
      <span class="ico" aria-hidden="true">👪</span>
      <span>
        Keluarga / Pendamping
        <small class="muted" style="display:block;font-weight:400;">Pantau jadwal, antrean, dan obat pasien</small>
      </span>
    </button>

    <button type="button" class="role-card <?php echo $selected_role === 'faskes' ? 'selected' : ''; ?>" data-role="faskes">
      <span class="ico" aria-hidden="true">🏥</span>
      <span>
        Faskes (Klinik / RS / Puskesmas)
        <small class="muted" style="display:block;font-weight:400;">Dokter, Apoteker, dan Admin Faskes</small>
      </span>
    </button>

    <button type="submit" name="aksi" value="daftar" class="btn btn-block mt-2">Lanjut Daftar Akun →</button>
    <button type="submit" name="aksi" value="masuk" class="btn btn-outline btn-block">Sudah Punya Akun? Masuk</button>
  </form>
</div>

<script>
  (function () {
    var cards = document.querySelectorAll('.role-card[data-role]');
    var input = document.getElementById('roleInput');
    for (var i = 0; i < cards.length; i++) {
      cards[i].addEventListener('click', function () {
        for (var j = 0; j < cards.length; j++) {
          cards[j].classList.remove('selected');
        }
        this.classList.add('selected');
        input.value = this.getAttribute('data-role');
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
