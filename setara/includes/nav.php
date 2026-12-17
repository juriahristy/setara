<?php
/**
 * Navigasi bawah (bottom-nav) sesuai peran dan fungsi pengguna.
 */
function render_bottom_nav($active_key = '') {
    $u = current_user();
    if (!$u) {
        return;
    }
    $items = array();
    if ($u['role'] === 'pasien') {
        $items = array(
            array('key' => 'beranda',    'label' => 'Beranda',    'ico' => '🏠', 'href' => 'pasien/beranda.php'),
            array('key' => 'konsultasi', 'label' => 'Konsultasi', 'ico' => '🩺', 'href' => 'pasien/cari.php'),
            array('key' => 'jadwal',     'label' => 'Jadwal',     'ico' => '📅', 'href' => 'pasien/jadwal_saya.php'),
            array('key' => 'profil',     'label' => 'Profil',     'ico' => '👤', 'href' => 'pasien/profil.php'),
        );
    } elseif ($u['role'] === 'keluarga') {
        $items = array(
            array('key' => 'beranda', 'label' => 'Beranda', 'ico' => '🏠', 'href' => 'keluarga/beranda.php'),
            array('key' => 'pantau',  'label' => 'Pantau',  'ico' => '💊', 'href' => 'keluarga/jadwal_obat.php'),
            array('key' => 'riwayat', 'label' => 'Riwayat', 'ico' => '📋', 'href' => 'keluarga/riwayat.php'),
            array('key' => 'akun',    'label' => 'Akun',    'ico' => '⭐', 'href' => 'keluarga/plus.php'),
        );
    } elseif ($u['role'] === 'faskes' && !empty($u['staf'])) {
        $fungsi = $u['staf']['fungsi'];
        if ($fungsi === 'dokter') {
            $items = array(
                array('key' => 'beranda', 'label' => 'Beranda', 'ico' => '🏠', 'href' => 'faskes/dokter/beranda.php'),
                array('key' => 'chat',    'label' => 'Chat',    'ico' => '💬', 'href' => 'faskes/dokter/chat.php'),
                array('key' => 'riwayat', 'label' => 'Riwayat', 'ico' => '📝', 'href' => 'faskes/dokter/riwayat_input.php'),
                array('key' => 'jadwal',  'label' => 'Jadwal',  'ico' => '📅', 'href' => 'faskes/dokter/jadwal.php'),
            );
        } elseif ($fungsi === 'apoteker') {
            $items = array(
                array('key' => 'resep',       'label' => 'Resep',   'ico' => '📄', 'href' => 'faskes/apoteker/resep.php'),
                array('key' => 'jadwal_obat', 'label' => 'Jadwal',  'ico' => '⏰', 'href' => 'faskes/apoteker/jadwal_obat.php'),
                array('key' => 'stok',        'label' => 'Stok',    'ico' => '📦', 'href' => 'faskes/apoteker/stok.php'),
            );
        } else {
            $items = array(
                array('key' => 'antrean',   'label' => 'Antrean',  'ico' => '🎫', 'href' => 'faskes/admin/antrean.php'),
                array('key' => 'care',      'label' => 'CarePass', 'ico' => '🔑', 'href' => 'faskes/admin/carepassword.php'),
                array('key' => 'profil',    'label' => 'Faskes',   'ico' => '🏥', 'href' => 'faskes/admin/profil.php'),
                array('key' => 'staf',      'label' => 'Staf',     'ico' => '👥', 'href' => 'faskes/admin/staf.php'),
                array('key' => 'langganan', 'label' => 'Paket',    'ico' => '💳', 'href' => 'faskes/admin/langganan.php'),
            );
        }
    }
    if (empty($items)) {
        return;
    }
    echo '<nav class="bottom-nav" aria-label="Menu utama">';
    foreach ($items as $it) {
        $cls = ($it['key'] === $active_key) ? ' class="active" aria-current="page"' : '';
        echo '<a href="' . e(url($it['href'])) . '"' . $cls . '>';
        echo '<span class="ico" aria-hidden="true">' . $it['ico'] . '</span>';
        echo '<span>' . e($it['label']) . '</span>';
        echo '</a>';
    }
    echo '</nav>';
}
