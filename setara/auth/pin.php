<?php
/**
 * A6 Buat PIN (6 digit): masukkan PIN + ulangi PIN, lalu modal "Pakai Sidik Jari?" (preferensi).
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

$mode = get('mode', 'daftar');
$is_reset = ($mode === 'reset');

if ($is_reset) {
    if (empty($_SESSION['reset_otp_ok']) || empty($_SESSION['reset_hp'])) {
        redirect('auth/lupa_pin.php');
    }
} else {
    if (empty($_SESSION['reg_otp_ok']) || empty($_SESSION['reg_data'])) {
        redirect('auth/register.php');
    }
}

$step = isset($_SESSION['pin_step']) ? (int)$_SESSION['pin_step'] : 1;
$error = '';
$show_fp_sheet = false;

if (is_post()) {
    csrf_verify();
    $aksi = post('aksi', 'pin');

    if ($aksi === 'fp_pref') {
        $pakai_fp = post('pakai_fp') === '1' ? 1 : 0;
        $_SESSION['pref_sidik_jari'] = $pakai_fp;
        $u = current_user();
        if ($u) {
            audit_log($u['id_user'], 'preferensi_sidik_jari', $pakai_fp ? 'ya' : 'nanti');
            if ($u['role'] === 'pasien') {
                redirect('auth/kebutuhan.php');
            }
            redirect(home_by_role($u['role']));
        }
        redirect('auth/login.php');
    }

    $pin = preg_replace('/\D/', '', post('pin'));
    if (strlen($pin) !== 6) {
        $error = 'PIN harus tepat 6 digit angka.';
    } elseif ($step === 1) {
        $_SESSION['pin_first'] = $pin;
        $_SESSION['pin_step'] = 2;
        $step = 2;
    } else {
        $first = isset($_SESSION['pin_first']) ? $_SESSION['pin_first'] : '';
        if ($pin !== $first) {
            unset($_SESSION['pin_first'], $_SESSION['pin_step']);
            $step = 1;
            $error = 'PIN konfirmasi tidak cocok. Ulangi pembuatan PIN.';
        } else {
            $hash = password_hash($pin, PASSWORD_DEFAULT);
            unset($_SESSION['pin_first'], $_SESSION['pin_step']);

            if ($is_reset) {
                $hp = $_SESSION['reset_hp'];
                $st = db()->prepare('SELECT id_user, role FROM users WHERE no_hp = ? LIMIT 1');
                $st->execute(array($hp));
                $usr = $st->fetch();
                if ($usr) {
                    db()->prepare('UPDATE users SET pin_hash = ? WHERE id_user = ?')->execute(array($hash, $usr['id_user']));
                    audit_log($usr['id_user'], 'reset_pin', mask_hp($hp));
                }
                unset($_SESSION['reset_hp'], $_SESSION['reset_otp_ok'], $_SESSION['demo_otp']);
                flash_set('ok', 'PIN berhasil diperbarui. Silakan masuk dengan PIN baru.');
                redirect('auth/login.php');
            } else {
                // Simpan akun baru ke database sesuai peran
                $reg = $_SESSION['reg_data'];
                $pdo = db();
                $pdo->beginTransaction();
                try {
                    $insU = $pdo->prepare('INSERT INTO users (nama_lengkap, no_hp, pin_hash, role) VALUES (?, ?, ?, ?)');
                    $insU->execute(array($reg['nama_lengkap'], $reg['no_hp'], $hash, $reg['role']));
                    $id_user = (int)$pdo->lastInsertId();

                    if ($reg['role'] === 'pasien') {
                        $insP = $pdo->prepare('INSERT INTO pasien (id_user) VALUES (?)');
                        $insP->execute(array($id_user));
                        $id_pasien = (int)$pdo->lastInsertId();
                        $a11y = get_user_a11y();
                        $insK = $pdo->prepare('INSERT INTO profil_kebutuhan (id_pasien, ukuran_teks, mode_kontras, bantuan_suara) VALUES (?, ?, ?, ?)');
                        $insK->execute(array($id_pasien, $a11y['ukuran_teks'], (int)$a11y['mode_kontras'], (int)$a11y['bantuan_suara']));
                    } elseif ($reg['role'] === 'faskes') {
                        // Cek apakah faskes dengan nama sama sudah ada atau buat baru
                        $cf = $pdo->prepare('SELECT id_faskes FROM faskes WHERE nama_faskes = ? LIMIT 1');
                        $cf->execute(array($reg['nama_faskes']));
                        $f = $cf->fetch();
                        if ($f) {
                            $id_faskes = (int)$f['id_faskes'];
                        } else {
                            $insF = $pdo->prepare('INSERT INTO faskes (nama_faskes, jenis_faskes, kota, alamat, status_verifikasi) VALUES (?, ?, ?, ?, ?)');
                            $insF->execute(array($reg['nama_faskes'], $reg['jenis_faskes'], $reg['kota_faskes'], $reg['alamat_faskes'], 'menunggu'));
                            $id_faskes = (int)$pdo->lastInsertId();
                        }
                        $status_staf = ($reg['fungsi'] === 'admin') ? 'terverifikasi' : 'menunggu';
                        $kode_dr = ($reg['fungsi'] === 'dokter') ? ('D' . str_pad((string)$id_user, 4, '0', STR_PAD_LEFT)) : null;
                        $insS = $pdo->prepare('INSERT INTO staf_faskes (id_user, id_faskes, fungsi, spesialisasi, kode_dokter, no_str_sip, status_verifikasi) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $insS->execute(array(
                            $id_user,
                            $id_faskes,
                            $reg['fungsi'],
                            $reg['spesialisasi'] !== '' ? $reg['spesialisasi'] : null,
                            $kode_dr,
                            $reg['no_str_sip'] !== '' ? $reg['no_str_sip'] : null,
                            $status_staf
                        ));
                    }

                    $pdo->commit();
                    audit_log($id_user, 'daftar_berhasil', $reg['role']);
                    unset($_SESSION['reg_data'], $_SESSION['reg_otp_ok'], $_SESSION['demo_otp'], $_SESSION['reg_role']);

                    $uRow = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
                    $uRow->execute(array($id_user));
                    login_user($uRow->fetch());
                    $show_fp_sheet = true;
                } catch (Exception $ex) {
                    $pdo->rollBack();
                    $error = 'Gagal menyimpan akun: nomor HP mungkin sudah terdaftar.';
                }
            }
        }
    }
}

$page_title = $is_reset ? 'Buat PIN Baru' : 'Buat PIN';
$back_url = url($is_reset ? 'auth/otp.php' : 'auth/register.php');
$show_nav = false;
$extra_js = array('keypad.js');
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack center">
  <h1><?php echo $step === 1 ? 'Buat PIN 6 Digit' : 'Ulangi PIN Anda'; ?></h1>
  <p class="muted"><?php echo $step === 1 ? 'PIN dipakai untuk masuk dengan aman.' : 'Masukkan kembali 6 digit PIN yang sama.'; ?></p>

  <?php if ($error !== ''): ?>
    <div class="banner banner-danger" role="alert"><?php echo e($error); ?></div>
  <?php endif; ?>

  <form method="post" class="stack" data-keypad="pin" data-target="pinHidden" tabindex="0">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="aksi" value="pin">
    <input type="hidden" name="pin" id="pinHidden" value="">

    <div class="pin-dots" aria-label="Indikator PIN 6 digit">
      <i></i><i></i><i></i><i></i><i></i><i></i>
    </div>

    <div class="keypad" aria-label="Papan angka PIN">
      <?php for ($d = 1; $d <= 9; $d++): ?>
        <button type="button" data-key="<?php echo $d; ?>"><?php echo $d; ?></button>
      <?php endfor; ?>
      <button type="button" class="k-del" data-key="del" aria-label="Hapus">⌫</button>
      <button type="button" data-key="0">0</button>
      <button type="button" class="k-ok" data-key="ok" aria-label="Lanjut">✓</button>
    </div>

    <button type="submit" class="btn btn-block mt-1"><?php echo $step === 1 ? 'Lanjut' : 'Simpan PIN'; ?></button>
  </form>
</div>

<?php if ($show_fp_sheet): ?>
<div class="sheet-backdrop" role="dialog" aria-modal="true" aria-labelledby="fpTitle">
  <div class="sheet stack">
    <div class="fp" aria-hidden="true">👆</div>
    <h2 id="fpTitle">Pakai Sidik Jari?</h2>
    <p class="muted">Simpan preferensi masuk cepat sidik jari untuk perangkat yang mendukung (versi penuh hadir pada pembaruan berikutnya).</p>
    <form method="post" class="grid-2">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="aksi" value="fp_pref">
      <button type="submit" name="pakai_fp" value="0" class="btn btn-outline">Nanti</button>
      <button type="submit" name="pakai_fp" value="1" class="btn">Ya, Aktifkan</button>
    </form>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
