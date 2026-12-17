<?php
/**
 * Keluar dari sesi pengguna.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

logout_user();
flash_set('ok', 'Anda telah keluar dari akun SETARA.');
redirect('auth/login.php');
