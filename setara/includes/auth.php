<?php
/**
 * Manajemen sesi autentikasi, pembatasan PIN, otorisasi peran/fungsi, dan langganan.
 */

function current_user() {
    return isset($_SESSION['user']) ? $_SESSION['user'] : null;
}

function is_logged_in() {
    return current_user() !== null;
}

function home_by_role($role = null) {
    if ($role === null) {
        $u = current_user();
        $role = $u ? $u['role'] : '';
    }
    if ($role === 'pasien') {
        return 'pasien/beranda.php';
    }
    if ($role === 'keluarga') {
        return 'keluarga/beranda.php';
    }
    if ($role === 'faskes') {
        return 'faskes/beranda.php';
    }
    return 'auth/role.php';
}

function refresh_session_user($id_user) {
    $stmt = db()->prepare('SELECT id_user, nama_lengkap, no_hp, email, role, status_akun FROM users WHERE id_user = ?');
    $stmt->execute(array((int)$id_user));
    $u = $stmt->fetch();
    if (!$u || $u['status_akun'] !== 'aktif') {
        unset($_SESSION['user']);
        return null;
    }

    if ($u['role'] === 'pasien') {
        $ps = db()->prepare('SELECT id_pasien, nik, no_bpjs, tanggal_lahir, kontak_darurat FROM pasien WHERE id_user = ?');
        $ps->execute(array((int)$id_user));
        $p = $ps->fetch();
        $u['id_pasien'] = $p ? (int)$p['id_pasien'] : 0;
        $u['pasien'] = $p ? $p : null;

        if ($u['id_pasien'] > 0) {
            $pr = db()->prepare('SELECT * FROM profil_kebutuhan WHERE id_pasien = ?');
            $pr->execute(array($u['id_pasien']));
            $u['kebutuhan'] = $pr->fetch();
        } else {
            $u['kebutuhan'] = null;
        }
    } elseif ($u['role'] === 'faskes') {
        $sf = db()->prepare('SELECT s.*, f.nama_faskes, f.status_verifikasi AS faskes_verifikasi FROM staf_faskes s JOIN faskes f ON f.id_faskes = s.id_faskes WHERE s.id_user = ?');
        $sf->execute(array((int)$id_user));
        $staf = $sf->fetch();
        $u['staf'] = $staf ? $staf : null;
    }

    $_SESSION['user'] = $u;
    return $u;
}

function login_user($user_row) {
    session_regenerate_id(true);
    $u = refresh_session_user($user_row['id_user']);
    audit_log($user_row['id_user'], 'login', $user_row['role']);
    return $u;
}

function logout_user() {
    $u = current_user();
    if ($u) {
        audit_log($u['id_user'], 'logout', $u['role']);
    }
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function render_forbidden($pesan = 'Anda tidak memiliki izin untuk mengakses halaman ini.') {
    http_response_code(403);
    $u = current_user();
    $home = $u ? home_by_role($u['role']) : 'auth/login.php';
    $page_title = 'Akses Ditolak (403)';
    $show_nav = false;
    $back_url = url($home);
    include __DIR__ . '/layout_top.php';
    echo '<div class="card stack center">';
    echo '<div style="font-size:48px" aria-hidden="true">⛔</div>';
    echo '<h1>Akses Ditolak</h1>';
    echo '<p class="muted">' . e($pesan) . '</p>';
    echo '<a class="btn btn-block" href="' . e(url($home)) . '">Kembali ke Beranda Saya</a>';
    echo '</div>';
    include __DIR__ . '/layout_bottom.php';
    exit;
}

function require_login($as_json = false) {
    $u = current_user();
    if (!$u) {
        if ($as_json) {
            json_response(false, null, 'Silakan masuk terlebih dahulu.', 401);
        }
        flash_set('warn', 'Silakan masuk untuk melanjutkan.');
        redirect('auth/login.php');
    }
    return $u;
}

function require_role($roles, $as_json = false) {
    $u = require_login($as_json);
    $allowed = is_array($roles) ? $roles : array($roles);
    if (!in_array($u['role'], $allowed, true)) {
        if ($as_json) {
            json_response(false, null, 'Peran tidak diizinkan mengakses fitur ini.', 403);
        }
        render_forbidden('Halaman ini khusus untuk peran ' . implode('/', $allowed) . '.');
    }
    return $u;
}

function require_fungsi($fungsi_list, $allow_unverified = false) {
    $u = require_role('faskes');
    $staf = isset($u['staf']) ? $u['staf'] : null;
    if (!$staf) {
        render_forbidden('Akun faskes belum terhubung ke fasilitas kesehatan.');
    }
    $allowed = is_array($fungsi_list) ? $fungsi_list : array($fungsi_list);
    if (!in_array($staf['fungsi'], $allowed, true)) {
        render_forbidden('Halaman ini khusus fungsi ' . implode('/', $allowed) . '.');
    }
    // Dokter & apoteker harus terverifikasi sebelum aktif bekerja
    if (!$allow_unverified && in_array($staf['fungsi'], array('dokter', 'apoteker'), true)) {
        if ($staf['status_verifikasi'] !== 'terverifikasi') {
            $page_title = 'Menunggu Verifikasi';
            $show_nav = false;
            include __DIR__ . '/layout_top.php';
            echo '<div class="card stack center">';
            echo '<div style="font-size:48px" aria-hidden="true">⏳</div>';
            echo '<h1>Menunggu Verifikasi STR/SIP</h1>';
            echo '<p class="muted">Akun ' . e($staf['fungsi']) . ' Anda sedang berstatus <b>' . e($staf['status_verifikasi']) . '</b>. Fitur aktif setelah diverifikasi.</p>';
            echo '<a class="btn btn-outline btn-block" href="' . e(url('auth/logout.php')) . '">Keluar</a>';
            echo '</div>';
            include __DIR__ . '/layout_bottom.php';
            exit;
        }
    }
    return $u;
}

function is_plus_active($id_user) {
    $stmt = db()->prepare("SELECT id_langganan, tanggal_berakhir FROM langganan WHERE id_user = ? AND paket = 'plus_bulanan' AND status = 'aktif' AND tanggal_berakhir >= CURDATE() ORDER BY tanggal_berakhir DESC LIMIT 1");
    $stmt->execute(array((int)$id_user));
    return $stmt->fetch();
}

function is_faskes_active($id_faskes) {
    $stmt = db()->prepare("SELECT id_langganan, tanggal_berakhir FROM langganan WHERE id_faskes = ? AND paket = 'faskes_tahunan' AND status = 'aktif' AND tanggal_berakhir >= CURDATE() ORDER BY tanggal_berakhir DESC LIMIT 1");
    $stmt->execute(array((int)$id_faskes));
    return $stmt->fetch();
}

function require_plus($id_user) {
    return (bool)is_plus_active($id_user);
}

function render_locked_plus($judul, $deskripsi) {
    echo '<div class="locked-wrap stack">';
    echo '  <div class="card locked-feature stack">';
    echo '    <h3>' . e($judul) . '</h3>';
    echo '    <p class="muted">' . e($deskripsi) . '</p>';
    echo '    <div class="banner banner-info">Fitur ini termasuk dalam paket SETARA Plus (' . e(rupiah(HARGA_PLUS)) . '/bulan).</div>';
    echo '  </div>';
    echo '  <a class="btn btn-block locked-cta" href="' . e(url('keluarga/plus.php')) . '">Berlangganan SETARA Plus — ' . e(rupiah(HARGA_PLUS)) . '/bln</a>';
    echo '</div>';
}

function require_faskes_aktif($id_faskes, $is_admin = false) {
    if (is_faskes_active($id_faskes)) {
        return true;
    }
    $page_title = 'Langganan Faskes Berakhir';
    $show_nav = false;
    include __DIR__ . '/layout_top.php';
    echo '<div class="card stack center">';
    echo '<div style="font-size:48px" aria-hidden="true">💳</div>';
    echo '<h1>Langganan Faskes Berakhir</h1>';
    echo '<p class="muted">Faskes Anda belum memiliki langganan tahunan aktif (' . e(rupiah(HARGA_FASKES)) . '/tahun) sehingga tidak tampil di pencarian pasien.</p>';
    if ($is_admin) {
        echo '<a class="btn btn-block" href="' . e(url('faskes/admin/langganan.php')) . '">Bayar Langganan Sekarang</a>';
    } else {
        echo '<div class="banner banner-warn">Hubungi Admin Faskes untuk mengaktifkan kembali langganan.</div>';
    }
    echo '<a class="btn btn-outline btn-block" href="' . e(url('auth/logout.php')) . '">Keluar</a>';
    echo '</div>';
    include __DIR__ . '/layout_bottom.php';
    exit;
}

function pin_lock_remaining() {
    $until = isset($_SESSION['pin_lock_until']) ? (int)$_SESSION['pin_lock_until'] : 0;
    $rem = $until - time();
    return $rem > 0 ? $rem : 0;
}

function pin_record_fail($id_user, $no_hp) {
    $fails = isset($_SESSION['pin_fail_count']) ? (int)$_SESSION['pin_fail_count'] : 0;
    $fails++;
    $_SESSION['pin_fail_count'] = $fails;
    audit_log($id_user, 'pin_gagal', 'hp:' . mask_hp($no_hp) . ' ke-' . $fails);
    if ($fails >= 5) {
        $_SESSION['pin_lock_until'] = time() + 300; // 5 menit
        audit_log($id_user, 'pin_terkunci', 'hp:' . mask_hp($no_hp) . ' 5 menit');
    }
    return $fails;
}

function pin_reset_fails() {
    unset($_SESSION['pin_fail_count'], $_SESSION['pin_lock_until']);
}

function get_user_a11y() {
    $default = array('ukuran_teks' => 'normal', 'mode_kontras' => 0, 'bantuan_suara' => 0);
    if (isset($_SESSION['a11y']) && is_array($_SESSION['a11y'])) {
        $default = array_merge($default, $_SESSION['a11y']);
    }
    $u = current_user();
    if ($u && $u['role'] === 'pasien' && !empty($u['kebutuhan'])) {
        $default['ukuran_teks'] = $u['kebutuhan']['ukuran_teks'];
        $default['mode_kontras'] = (int)$u['kebutuhan']['mode_kontras'];
        $default['bantuan_suara'] = (int)$u['kebutuhan']['bantuan_suara'];
    }
    return $default;
}
