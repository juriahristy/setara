<?php
/**
 * A4 Daftar Akun: Nama, No. HP, checkbox Setuju; tambahan kolom Faskes bila peran = faskes.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(home_by_role());
}

$role = isset($_SESSION['reg_role']) ? $_SESSION['reg_role'] : 'pasien';
if (!in_array($role, array('pasien', 'keluarga', 'faskes'), true)) {
    $role = 'pasien';
}

$nama = '';
$no_hp = '';
$nama_faskes = '';
$jenis_faskes = 'klinik';
$kota_faskes = 'Tangerang Selatan';
$alamat_faskes = '';
$fungsi = 'admin';
$spesialisasi = '';
$no_str_sip = '';
$errors = array();

if (is_post()) {
    csrf_verify();
    $nama = post('nama_lengkap');
    $no_hp = normalize_hp(post('no_hp'));
    $setuju = post('setuju') === '1';

    if (strlen($nama) < 2) {
        $errors[] = 'Nama lengkap minimal 2 huruf.';
    }
    if (strlen($no_hp) < 9 || strlen($no_hp) > 15) {
        $errors[] = 'Nomor HP harus 9–15 digit angka.';
    } else {
        $cek = db()->prepare('SELECT id_user FROM users WHERE no_hp = ? LIMIT 1');
        $cek->execute(array($no_hp));
        if ($cek->fetch()) {
            $errors[] = 'Nomor HP sudah terdaftar. Silakan masuk atau gunakan Lupa PIN.';
        }
    }
    if (!$setuju) {
        $errors[] = 'Anda harus menyetujui ketentuan layanan SETARA.';
    }

    if ($role === 'faskes') {
        $nama_faskes = post('nama_faskes');
        $jenis_faskes = post('jenis_faskes', 'klinik');
        $kota_faskes = post('kota_faskes', 'Tangerang Selatan');
        $alamat_faskes = post('alamat_faskes');
        $fungsi = post('fungsi', 'admin');
        $spesialisasi = post('spesialisasi');
        $no_str_sip = post('no_str_sip');

        if (strlen($nama_faskes) < 3) {
            $errors[] = 'Nama Faskes wajib diisi.';
        }
        if (!in_array($fungsi, array('dokter', 'apoteker', 'admin'), true)) {
            $errors[] = 'Pilih fungsi staf faskes.';
        }
        if (in_array($fungsi, array('dokter', 'apoteker'), true) && strlen($no_str_sip) < 4) {
            $errors[] = 'Nomor STR/SIP wajib diisi untuk Dokter dan Apoteker.';
        }
        if (!in_array($jenis_faskes, array('klinik', 'rumah_sakit', 'puskesmas', 'apotek', 'praktik_mandiri'), true)) {
            $jenis_faskes = 'klinik';
        }
    }

    if (empty($errors)) {
        $_SESSION['reg_data'] = array(
            'role'          => $role,
            'nama_lengkap'  => $nama,
            'no_hp'         => $no_hp,
            'nama_faskes'   => $nama_faskes,
            'jenis_faskes'  => $jenis_faskes,
            'kota_faskes'   => $kota_faskes,
            'alamat_faskes' => $alamat_faskes,
            'fungsi'        => $fungsi,
            'spesialisasi'  => $spesialisasi,
            'no_str_sip'    => $no_str_sip,
        );

        // Buat OTP simulasi 6 digit berlaku 5 menit
        $kode = generate_otp();
        $berlaku = date('Y-m-d H:i:s', time() + 300);
        db()->prepare("UPDATE otp_codes SET dipakai = 1 WHERE no_hp = ? AND tujuan = 'daftar' AND dipakai = 0")
            ->execute(array($no_hp));
        db()->prepare("INSERT INTO otp_codes (no_hp, kode, tujuan, berlaku_sampai) VALUES (?, ?, 'daftar', ?)")
            ->execute(array($no_hp, $kode, $berlaku));

        $_SESSION['demo_otp'] = $kode;
        unset($_SESSION['reg_otp_ok']);
        audit_log(null, 'daftar_mulai', $role . ':' . mask_hp($no_hp));
        redirect('auth/otp.php');
    }
}

$role_label = array('pasien' => 'Pasien', 'keluarga' => 'Keluarga / Pendamping', 'faskes' => 'Faskes');
$page_title = 'Daftar Akun';
$back_url = url('auth/role.php');
$step_label = 'Langkah 2/3';
$show_nav = false;
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="banner banner-sim">Mode demo: OTP dan pembayaran simulasi</div>

<div class="stack">
  <div class="row-between">
    <h1>Daftar Akun</h1>
    <span class="badge"><?php echo e($role_label[$role]); ?></span>
  </div>
  <p class="muted">Isi data singkat untuk menerima kode verifikasi OTP.</p>

  <?php if (!empty($errors)): ?>
    <div class="banner banner-danger" role="alert">
      <div><?php echo implode('<br>', array_map('e', $errors)); ?></div>
    </div>
  <?php endif; ?>

  <form method="post" class="stack" novalidate>
    <?php echo csrf_field(); ?>

    <label class="field">
      <span class="lbl">Nama Lengkap</span>
      <input type="text" name="nama_lengkap" class="input" value="<?php echo e($nama); ?>" placeholder="Contoh: Budi Santoso" required>
    </label>

    <label class="field">
      <span class="lbl">Nomor HP</span>
      <input type="tel" name="no_hp" class="input" value="<?php echo e($no_hp); ?>" placeholder="0812xxxxxxxx" inputmode="numeric" required>
      <span class="help">Digunakan untuk masuk akun dan menerima kode OTP simulasi.</span>
    </label>

    <?php if ($role === 'faskes'): ?>
      <div class="card stack">
        <h3>Data Fasilitas Kesehatan</h3>
        <label class="field">
          <span class="lbl">Nama Faskes</span>
          <input type="text" name="nama_faskes" class="input" value="<?php echo e($nama_faskes); ?>" placeholder="Contoh: Klinik Harapan Sehat" required>
        </label>

        <div class="grid-2">
          <label class="field">
            <span class="lbl">Jenis</span>
            <select name="jenis_faskes" class="input">
              <option value="klinik" <?php echo $jenis_faskes === 'klinik' ? 'selected' : ''; ?>>Klinik</option>
              <option value="puskesmas" <?php echo $jenis_faskes === 'puskesmas' ? 'selected' : ''; ?>>Puskesmas</option>
              <option value="rumah_sakit" <?php echo $jenis_faskes === 'rumah_sakit' ? 'selected' : ''; ?>>Rumah Sakit</option>
              <option value="apotek" <?php echo $jenis_faskes === 'apotek' ? 'selected' : ''; ?>>Apotek</option>
              <option value="praktik_mandiri" <?php echo $jenis_faskes === 'praktik_mandiri' ? 'selected' : ''; ?>>Praktik Mandiri</option>
            </select>
          </label>
          <label class="field">
            <span class="lbl">Kota</span>
            <input type="text" name="kota_faskes" class="input" value="<?php echo e($kota_faskes); ?>" placeholder="Kota">
          </label>
        </div>

        <label class="field">
          <span class="lbl">Alamat Faskes</span>
          <input type="text" name="alamat_faskes" class="input" value="<?php echo e($alamat_faskes); ?>" placeholder="Jl. Contoh No. 1">
        </label>

        <label class="field">
          <span class="lbl">Fungsi Akun</span>
          <select name="fungsi" id="fungsiSelect" class="input">
            <option value="admin" <?php echo $fungsi === 'admin' ? 'selected' : ''; ?>>Admin Faskes</option>
            <option value="dokter" <?php echo $fungsi === 'dokter' ? 'selected' : ''; ?>>Dokter</option>
            <option value="apoteker" <?php echo $fungsi === 'apoteker' ? 'selected' : ''; ?>>Apoteker</option>
          </select>
        </label>

        <label class="field" id="strField">
          <span class="lbl">Nomor STR / SIP</span>
          <input type="text" name="no_str_sip" class="input" value="<?php echo e($no_str_sip); ?>" placeholder="Wajib untuk Dokter / Apoteker">
        </label>

        <label class="field" id="spesField">
          <span class="lbl">Spesialisasi (Dokter)</span>
          <input type="text" name="spesialisasi" class="input" value="<?php echo e($spesialisasi); ?>" placeholder="Contoh: Dokter Umum / Penyakit Dalam">
        </label>
      </div>
    <?php endif; ?>

    <label class="check">
      <input type="checkbox" name="setuju" value="1" required>
      <span>Saya setuju dengan ketentuan layanan &amp; privasi SETARA.</span>
    </label>

    <button type="submit" class="btn btn-block">Kirim Kode →</button>
    <p class="center muted">Sudah punya akun? <a href="<?php echo e(url('auth/login.php')); ?>"><strong>Masuk</strong></a></p>
  </form>
</div>

<?php if ($role === 'faskes'): ?>
<script>
  (function () {
    var sel = document.getElementById('fungsiSelect');
    var strF = document.getElementById('strField');
    var spesF = document.getElementById('spesField');
    function sync() {
      var v = sel.value;
      strF.style.display = (v === 'admin') ? 'none' : 'block';
      spesF.style.display = (v === 'dokter') ? 'block' : 'none';
    }
    sel.addEventListener('change', sync);
    sync();
  })();
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
