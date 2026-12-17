<?php
/**
 * Endpoint JSON OTP simulasi: kirim/kirim ulang kode OTP 6 digit.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_post()) {
    json_response(false, null, 'Metode harus POST.', 405);
}
csrf_verify(null, true);

$aksi = post('aksi', 'kirim');
$tujuan = post('tujuan', 'daftar');
if (!in_array($tujuan, array('daftar', 'lupa_pin'), true)) {
    $tujuan = 'daftar';
}

$no_hp = normalize_hp(post('no_hp', ''));
if ($no_hp === '' && $tujuan === 'daftar' && !empty($_SESSION['reg_data']['no_hp'])) {
    $no_hp = $_SESSION['reg_data']['no_hp'];
}
if ($no_hp === '' && $tujuan === 'lupa_pin' && !empty($_SESSION['reset_hp'])) {
    $no_hp = $_SESSION['reset_hp'];
}

if (strlen($no_hp) < 9 || strlen($no_hp) > 15) {
    json_response(false, null, 'Nomor HP tidak valid.', 422);
}

if ($aksi === 'kirim') {
    $kode = generate_otp();
    $berlaku = date('Y-m-d H:i:s', time() + 300); // 5 menit
    db()->prepare('UPDATE otp_codes SET dipakai = 1 WHERE no_hp = ? AND tujuan = ? AND dipakai = 0')
        ->execute(array($no_hp, $tujuan));
    db()->prepare('INSERT INTO otp_codes (no_hp, kode, tujuan, berlaku_sampai) VALUES (?, ?, ?, ?)')
        ->execute(array($no_hp, $kode, $tujuan, $berlaku));

    $_SESSION['demo_otp'] = $kode;
    audit_log(null, 'otp_kirim', $tujuan . ':' . mask_hp($no_hp));
    json_response(true, array('kode_demo' => $kode, 'berlaku_detik' => 300));
}

if ($aksi === 'verifikasi') {
    $kode = preg_replace('/\D/', '', post('kode', ''));
    if (strlen($kode) !== 6) {
        json_response(false, null, 'Kode OTP harus 6 digit.', 422);
    }
    $stmt = db()->prepare('SELECT id_otp FROM otp_codes WHERE no_hp = ? AND tujuan = ? AND kode = ? AND dipakai = 0 AND berlaku_sampai >= NOW() ORDER BY id_otp DESC LIMIT 1');
    $stmt->execute(array($no_hp, $tujuan, $kode));
    $row = $stmt->fetch();
    if (!$row) {
        json_response(false, null, 'Kode OTP salah atau sudah kedaluwarsa.', 422);
    }
    db()->prepare('UPDATE otp_codes SET dipakai = 1 WHERE id_otp = ?')->execute(array($row['id_otp']));
    json_response(true, array('terverifikasi' => true));
}

json_response(false, null, 'Aksi tidak dikenal.', 400);
