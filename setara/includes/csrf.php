<?php
/**
 * Proteksi CSRF untuk form POST dan endpoint JSON.
 */

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_token(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify($token = null, $as_json = false) {
    if ($token === null) {
        if (isset($_POST['csrf_token'])) {
            $token = $_POST['csrf_token'];
        } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        } else {
            $token = '';
        }
    }
    $expected = isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';
    $valid = ($expected !== '' && is_string($token) && hash_equals($expected, $token));
    if (!$valid) {
        if ($as_json) {
            json_response(false, null, 'Token keamanan tidak valid. Muat ulang halaman.', 403);
        }
        http_response_code(403);
        die('Akses ditolak: token CSRF tidak valid. Silakan kembali dan muat ulang halaman.');
    }
}
