<?php
/**
 * Fungsi pembantu umum, sanitasi, masking, format tanggal/rupiah, dan audit log.
 */

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function url($path = '') {
    $path = ltrim((string)$path, '/');
    return BASE_URL . ($path !== '' ? '/' . $path : '');
}

function redirect($path) {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0 || strpos($path, '/') === 0) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function is_post() {
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
    return $method === 'POST';
}

function post($key, $default = '') {
    if (!isset($_POST[$key])) {
        return $default;
    }
    return is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
}

function get($key, $default = '') {
    if (!isset($_GET[$key])) {
        return $default;
    }
    return is_string($_GET[$key]) ? trim($_GET[$key]) : $_GET[$key];
}

function flash_set($type, $message) {
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}

function flash_get() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function rupiah($angka) {
    return 'Rp' . number_format((int)$angka, 0, ',', '.');
}

function mask_nik($nik) {
    $nik = preg_replace('/\s+/', '', (string)$nik);
    $len = strlen($nik);
    if ($len === 0) {
        return '-';
    }
    if ($len <= 6) {
        return str_repeat('*', $len);
    }
    return substr($nik, 0, 4) . str_repeat('*', max(4, $len - 6)) . substr($nik, -2);
}

function mask_hp($hp) {
    $hp = preg_replace('/\s+/', '', (string)$hp);
    $len = strlen($hp);
    if ($len === 0) {
        return '-';
    }
    if ($len <= 6) {
        return str_repeat('*', $len);
    }
    return substr($hp, 0, 4) . str_repeat('*', max(4, $len - 8)) . substr($hp, -4);
}

function normalize_hp($hp) {
    $hp = preg_replace('/[^0-9]/', '', (string)$hp);
    if (strpos($hp, '62') === 0) {
        $hp = '0' . substr($hp, 2);
    }
    return $hp;
}

function random_token($bytes = 16) {
    if (function_exists('random_bytes')) {
        return random_bytes($bytes);
    }
    return openssl_random_pseudo_bytes($bytes);
}

function generate_code($len = 6, $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ') {
    $max = strlen($alphabet) - 1;
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $out .= $alphabet[mt_rand(0, $max)];
    }
    return $out;
}

function generate_otp() {
    return str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

function client_ip() {
    return isset($_SERVER['REMOTE_ADDR']) ? substr((string)$_SERVER['REMOTE_ADDR'], 0, 45) : '127.0.0.1';
}

function audit_log($id_user, $aksi, $objek = null) {
    try {
        $stmt = db()->prepare('INSERT INTO audit_log (id_user, aksi, objek, alamat_ip) VALUES (?, ?, ?, ?)');
        $stmt->execute(array($id_user ? (int)$id_user : null, $aksi, $objek, client_ip()));
    } catch (Exception $ex) {
        // Jangan gagalkan alur utama jika logging gagal
    }
}

function json_response($ok, $data = null, $error = null, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    $payload = array('ok' => (bool)$ok);
    if ($data !== null) {
        $payload['data'] = $data;
    }
    if ($error !== null) {
        $payload['error'] = $error;
    }
    echo json_encode($payload);
    exit;
}

function hari_indo($num) {
    $map = array(
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'
    );
    return isset($map[(int)$num]) ? $map[(int)$num] : '-';
}

function hari_singkat($num) {
    $map = array(
        1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam',
        5 => 'Jum', 6 => 'Sab', 7 => 'Min'
    );
    return isset($map[(int)$num]) ? $map[(int)$num] : '-';
}

function tanggal_indo($date) {
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if (!$ts) {
        return $date;
    }
    $bulan = array(
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    );
    $d = date('j', $ts);
    $m = $bulan[(int)date('n', $ts)];
    $y = date('Y', $ts);
    return $d . ' ' . $m . ' ' . $y;
}

function kebutuhan_map() {
    return array(
        'tuli'       => array('label' => 'Tuli / Gangguan Dengar', 'ico' => '👂'),
        'netra'      => array('label' => 'Netra / Low Vision', 'ico' => '👁️'),
        'kursi_roda' => array('label' => 'Pengguna Kursi Roda', 'ico' => '♿'),
        'wicara'     => array('label' => 'Hambatan Wicara', 'ico' => '💬'),
        'autisme'    => array('label' => 'Spektrum Autisme', 'ico' => '🧩'),
        'lansia'     => array('label' => 'Lansia', 'ico' => '🦯'),
    );
}

function render_kebutuhan_badges($csv) {
    if (!$csv) {
        return '<span class="badge badge-gray">Umum</span>';
    }
    $map = kebutuhan_map();
    $items = array_filter(array_map('trim', explode(',', $csv)));
    if (empty($items)) {
        return '<span class="badge badge-gray">Umum</span>';
    }
    $html = '';
    foreach ($items as $k) {
        if (isset($map[$k])) {
            $html .= '<span class="badge">' . $map[$k]['ico'] . ' ' . e($map[$k]['label']) . '</span> ';
        } else {
            $html .= '<span class="badge">' . e($k) . '</span> ';
        }
    }
    return $html;
}
