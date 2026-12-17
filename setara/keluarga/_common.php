<?php
/**
 * Pembantu bersama untuk peran Keluarga: daftar pasien disetujui & cek lingkup izin.
 */
function keluarga_approved_patients($id_user) {
    $sql = "SELECT ia.*, p.id_pasien, p.kontak_darurat, u.nama_lengkap, u.no_hp,
                   pk.jenis_kebutuhan, pk.cara_komunikasi, pk.izin_ingatkan_keluarga
            FROM izin_akses ia
            JOIN pasien p ON p.id_pasien = ia.id_pasien
            JOIN users u ON u.id_user = p.id_user
            LEFT JOIN profil_kebutuhan pk ON pk.id_pasien = p.id_pasien
            WHERE ia.id_user = ? AND ia.status = 'disetujui'
            ORDER BY ia.id_izin DESC";
    $st = db()->prepare($sql);
    $st->execute(array((int)$id_user));
    return $st->fetchAll();
}

function keluarga_pick_patient($list) {
    if (empty($list)) {
        return null;
    }
    $req = (int)get('pasien', isset($_SESSION['keluarga_pasien_id']) ? $_SESSION['keluarga_pasien_id'] : 0);
    foreach ($list as $item) {
        if ((int)$item['id_pasien'] === $req) {
            $_SESSION['keluarga_pasien_id'] = $req;
            return $item;
        }
    }
    $_SESSION['keluarga_pasien_id'] = (int)$list[0]['id_pasien'];
    return $list[0];
}

function keluarga_has_scope($izin_row, $scope) {
    if (!$izin_row || empty($izin_row['lingkup'])) {
        return false;
    }
    $parts = array_map('trim', explode(',', $izin_row['lingkup']));
    return in_array($scope, $parts, true);
}

function keluarga_render_patient_switcher($list, $active_id, $target_page) {
    if (count($list) <= 1) {
        return;
    }
    echo '<div class="chips" aria-label="Pilih pasien terhubung">';
    foreach ($list as $item) {
        $on = ((int)$item['id_pasien'] === (int)$active_id) ? 'on' : '';
        echo '<a class="chip ' . $on . '" href="' . e(url($target_page . '?pasien=' . (int)$item['id_pasien'])) . '">' . e($item['nama_lengkap']) . '</a>';
    }
    echo '</div>';
}
