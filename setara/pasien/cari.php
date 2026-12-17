<?php
/**
 * B2 Cari Dokter / Konsultasi: filter aksesibilitas, tab layanan, hanya faskes terverifikasi + langganan aktif.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('pasien');

$q = get('q', '');
$jenis = get('jenis', 'chat');
if (!in_array($jenis, array('chat', 'kunjungan'), true)) {
    $jenis = 'chat';
}
$f_id = (int)get('faskes', 0);
$kursi = get('kursi_roda') === '1';
$toilet = get('toilet') === '1';
$parkir = get('parkir') === '1';
$tulis = get('tulis') === '1';

$where = array(
    "s.fungsi = 'dokter'",
    "s.status_verifikasi = 'terverifikasi'",
    "f.status_verifikasi = 'terverifikasi'",
    "EXISTS (SELECT 1 FROM langganan l WHERE l.id_faskes = f.id_faskes AND l.paket = 'faskes_tahunan' AND l.status = 'aktif' AND l.tanggal_berakhir >= CURDATE())"
);
$params = array();

if ($q !== '') {
    $where[] = "(u.nama_lengkap LIKE ? OR s.spesialisasi LIKE ? OR f.nama_faskes LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($f_id > 0) {
    $where[] = "f.id_faskes = ?";
    $params[] = $f_id;
}
if ($kursi) $where[] = "f.akses_kursi_roda = 1";
if ($toilet) $where[] = "f.toilet_aksesibel = 1";
if ($parkir) $where[] = "f.parkir_aksesibel = 1";
if ($tulis) $where[] = "f.komunikasi_tertulis = 1";

$sql = "SELECT s.id_staf, s.spesialisasi, u.nama_lengkap,
               f.id_faskes, f.nama_faskes, f.kota, f.akses_kursi_roda, f.toilet_aksesibel, f.parkir_aksesibel, f.komunikasi_tertulis,
               (SELECT MIN(jp.tarif) FROM jadwal_praktik jp WHERE jp.id_staf = s.id_staf AND jp.jenis_layanan = ?) AS tarif_layanan
        FROM staf_faskes s
        JOIN users u ON u.id_user = s.id_user
        JOIN faskes f ON f.id_faskes = s.id_faskes
        WHERE " . implode(' AND ', $where) . "
        ORDER BY u.nama_lengkap ASC";
array_unshift($params, $jenis);

$st = db()->prepare($sql);
$st->execute($params);
$dokters = $st->fetchAll();

function build_cari_url($overrides = array()) {
    $cur = array(
        'q'          => get('q', ''),
        'jenis'      => get('jenis', 'chat'),
        'faskes'     => get('faskes', ''),
        'kursi_roda' => get('kursi_roda', ''),
        'toilet'     => get('toilet', ''),
        'parkir'     => get('parkir', ''),
        'tulis'      => get('tulis', ''),
    );
    $merged = array_merge($cur, $overrides);
    $clean = array();
    foreach ($merged as $k => $v) {
        if ($v !== '' && $v !== '0' && $v !== 0) {
            $clean[$k] = $v;
        }
    }
    return url('pasien/cari.php' . (empty($clean) ? '' : '?' . http_build_query($clean)));
}

$page_title = 'Cari Dokter';
$back_url = url('pasien/beranda.php');
$nav_active = 'konsultasi';
$show_voice_fab = true;
$extra_js = array('voice.js');
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <form method="get" class="stack">
    <input type="hidden" name="jenis" value="<?php echo e($jenis); ?>">
    <?php if ($kursi): ?><input type="hidden" name="kursi_roda" value="1"><?php endif; ?>
    <?php if ($toilet): ?><input type="hidden" name="toilet" value="1"><?php endif; ?>
    <?php if ($parkir): ?><input type="hidden" name="parkir" value="1"><?php endif; ?>
    <?php if ($tulis): ?><input type="hidden" name="tulis" value="1"><?php endif; ?>

    <div class="input-icon">
      <span class="ico-left" aria-hidden="true">🔍</span>
      <input type="search" id="searchDokter" name="q" class="input" value="<?php echo e($q); ?>" placeholder="Cari dokter, spesialis, atau klinik..." aria-label="Cari dokter atau klinik">
      <button type="button" class="icon-btn mic" data-voice-dictate="searchDokter" aria-label="Dikte pencarian dengan suara">🎤</button>
    </div>
    <small class="help" data-voice-fallback hidden>Peramban tidak mendukung mikrofon; silakan ketik pencarian manual.</small>
  </form>

  <div class="seg" role="tablist" aria-label="Jenis konsultasi">
    <a href="<?php echo e(build_cari_url(array('jenis' => 'chat'))); ?>" class="<?php echo $jenis === 'chat' ? 'on' : ''; ?>">💬 Chat</a>
    <a href="<?php echo e(url('pasien/video.php')); ?>" class="disabled" aria-disabled="true">📹 Video<small class="badge badge-gray">Segera</small></a>
    <a href="<?php echo e(url('pasien/video.php')); ?>" class="disabled" aria-disabled="true">🤟 Isyarat<small class="badge badge-gray">Segera</small></a>
    <a href="<?php echo e(build_cari_url(array('jenis' => 'kunjungan'))); ?>" class="<?php echo $jenis === 'kunjungan' ? 'on' : ''; ?>">🏥 Tatap Muka</a>
  </div>

  <div class="chips" role="group" aria-label="Filter fasilitas aksesibilitas">
    <a class="chip <?php echo $kursi ? 'on' : ''; ?>" href="<?php echo e(build_cari_url(array('kursi_roda' => $kursi ? '' : '1'))); ?>">♿ Kursi Roda</a>
    <a class="chip <?php echo $toilet ? 'on' : ''; ?>" href="<?php echo e(build_cari_url(array('toilet' => $toilet ? '' : '1'))); ?>">🚻 Toilet</a>
    <a class="chip <?php echo $parkir ? 'on' : ''; ?>" href="<?php echo e(build_cari_url(array('parkir' => $parkir ? '' : '1'))); ?>">🅿️ Parkir</a>
    <a class="chip <?php echo $tulis ? 'on' : ''; ?>" href="<?php echo e(build_cari_url(array('tulis' => $tulis ? '' : '1'))); ?>">✍️ Tulis</a>
  </div>

  <?php if (empty($dokters)): ?>
    <div class="card center stack">
      <p class="muted">Tidak ada dokter aktif yang sesuai filter atau langganan faskes belum aktif.</p>
      <a href="<?php echo e(url('pasien/cari.php')); ?>" class="btn btn-outline btn-sm">Reset Filter</a>
    </div>
  <?php else: ?>
    <div class="list">
      <?php foreach ($dokters as $d): ?>
        <div class="list-item">
          <div class="avatar" aria-hidden="true">dr</div>
          <div class="meta">
            <div class="name"><?php echo e($d['nama_lengkap']); ?></div>
            <div class="sub"><?php echo e(($d['spesialisasi'] ? $d['spesialisasi'] : 'Dokter Umum') . ' · ' . $d['nama_faskes']); ?></div>
            <div class="badge-row mt-1">
              <?php if ($d['akses_kursi_roda']): ?><span class="badge badge-teal">♿ Kursi Roda</span><?php endif; ?>
              <?php if ($d['toilet_aksesibel']): ?><span class="badge badge-teal">🚻 Toilet</span><?php endif; ?>
              <?php if ($d['komunikasi_tertulis']): ?><span class="badge badge-blue">✍️ Tulis</span><?php endif; ?>
              <?php if ($d['tarif_layanan'] !== null): ?>
                <span class="badge badge-green"><?php echo $jenis === 'kunjungan' || (int)$d['tarif_layanan'] === 0 ? 'Kunjungan Gratis' : e(rupiah($d['tarif_layanan'])); ?></span>
              <?php endif; ?>
            </div>
          </div>
          <a class="btn btn-sm" href="<?php echo e(url('pasien/jadwal.php?staf=' . (int)$d['id_staf'] . '&jenis=' . urlencode($jenis))); ?>">Pilih</a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
