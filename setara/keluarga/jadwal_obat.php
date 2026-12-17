<?php
/**
 * C2 Pantau Obat Keluarga (SETARA Plus): daftar obat, tombol Ingatkan, progress kepatuhan, tambah jadwal manual.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/_common.php';

$u = require_role('keluarga');
$plus = require_plus($u['id_user']);
$patients = keluarga_approved_patients($u['id_user']);
$cur = keluarga_pick_patient($patients);

if ($plus && $cur && is_post()) {
    csrf_verify();
    $aksi = post('aksi', '');
    $id_p = (int)$cur['id_pasien'];
    if ($aksi === 'tambah_manual' && keluarga_has_scope($cur, 'obat')) {
        $nama = post('nama_obat');
        $waktu = post('waktu'); // format Y-m-d\TH:i
        if ($nama !== '' && $waktu !== '') {
            $dt = str_replace('T', ' ', $waktu) . ':00';
            db()->prepare("INSERT INTO jadwal_obat (id_pasien, nama_obat, waktu, status, diingatkan_keluarga) VALUES (?, ?, ?, 'belum', 1)")
                ->execute(array($id_p, $nama, $dt));
            audit_log($u['id_user'], 'keluarga_tambah_jadwal_obat', 'pasien:' . $id_p);
            flash_set('ok', 'Jadwal obat manual ditambahkan.');
        }
    }
    redirect('keluarga/jadwal_obat.php?pasien=' . $id_p);
}

$page_title = 'Pantau Obat';
$back_url = url('keluarga/beranda.php');
$nav_active = 'pantau';
include __DIR__ . '/../includes/layout_top.php';
?>
<div class="stack">
  <h1>Pantau &amp; Ingatkan Obat</h1>

  <?php if (!$plus): ?>
    <?php render_locked_plus('Pantau & Ingatkan Obat Pasien', 'Kirim pengingat minum obat langsung ke layar pasien, lihat progres kepatuhan, dan tambah jadwal obat manual.'); ?>
  <?php elseif (!$cur): ?>
    <div class="card center stack">
      <p class="muted">Belum ada pasien yang disetujui.</p>
      <a href="<?php echo e(url('keluarga/hubungkan.php')); ?>" class="btn btn-sm">Hubungkan Pasien</a>
    </div>
  <?php elseif (!keluarga_has_scope($cur, 'obat')): ?>
    <div class="banner banner-warn">Pasien tidak memberikan izin akses lingkup <strong>obat</strong>.</div>
  <?php else:
    keluarga_render_patient_switcher($patients, $cur['id_pasien'], 'keluarga/jadwal_obat.php');
    $id_p = (int)$cur['id_pasien'];
    db()->prepare("UPDATE jadwal_obat SET status = 'terlewat' WHERE id_pasien = ? AND status = 'belum' AND waktu < DATE_SUB(NOW(), INTERVAL 2 HOUR)")->execute(array($id_p));

    $oq = db()->prepare('SELECT * FROM jadwal_obat WHERE id_pasien = ? ORDER BY waktu DESC LIMIT 20');
    $oq->execute(array($id_p));
    $obats = $oq->fetchAll();

    $total = count($obats);
    $sudah = 0;
    foreach ($obats as $o) if ($o['status'] === 'sudah') $sudah++;
    $pct = $total > 0 ? (int)round(($sudah / $total) * 100) : 0;
  ?>
    <div class="card stack">
      <div class="row-between">
        <strong>Kepatuhan Minum Obat</strong>
        <span class="text-blue fw-800"><?php echo $pct; ?>% (<?php echo $sudah . '/' . $total; ?>)</span>
      </div>
      <div class="progress"><i style="width:<?php echo $pct; ?>%"></i></div>
    </div>

    <div class="card stack">
      <h3>Daftar Jadwal Obat · <?php echo e($cur['nama_lengkap']); ?></h3>
      <?php if (empty($obats)): ?>
        <p class="muted">Belum ada jadwal obat.</p>
      <?php else: ?>
        <?php foreach ($obats as $ob):
          $done = ($ob['status'] === 'sudah');
        ?>
          <div class="med <?php echo $done ? 'done' : ''; ?>">
            <div class="pill" aria-hidden="true">💊</div>
            <div class="time"><?php echo e(date('d/m H:i', strtotime($ob['waktu']))); ?></div>
            <div class="grow">
              <div class="name"><strong><?php echo e($ob['nama_obat']); ?></strong></div>
              <small class="muted">
                <?php echo $done ? 'Sudah diminum' : ($ob['status'] === 'terlewat' ? 'Terlewat' : ((int)$ob['diingatkan_keluarga'] === 1 ? '🔔 Sudah diingatkan' : 'Belum diminum')); ?>
              </small>
            </div>
            <?php if (!$done && (int)$cur['izin_ingatkan_keluarga'] === 1): ?>
              <button type="button" class="btn btn-sm btn-ingatkan" data-id="<?php echo (int)$ob['id_jadwal_obat']; ?>" <?php echo (int)$ob['diingatkan_keluarga'] === 1 ? 'disabled' : ''; ?>>
                <?php echo (int)$ob['diingatkan_keluarga'] === 1 ? 'Terkirim' : 'Ingatkan'; ?>
              </button>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <form method="post" class="card stack">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="aksi" value="tambah_manual">
      <h3>Tambah Jadwal Obat Manual</h3>
      <label class="field">
        <span class="lbl">Nama Obat &amp; Dosis</span>
        <input type="text" name="nama_obat" class="input" placeholder="Contoh: Vitamin D 1000 IU" required>
      </label>
      <label class="field">
        <span class="lbl">Waktu Minum</span>
        <input type="datetime-local" name="waktu" class="input" value="<?php echo e(date('Y-m-d\TH:i', strtotime('+1 hour'))); ?>" required>
      </label>
      <button type="submit" class="btn btn-block">Tambah Jadwal</button>
    </form>
  <?php endif; ?>
</div>

<script>
  (function () {
    var btns = document.querySelectorAll('.btn-ingatkan');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', function () {
        var btn = this;
        var fd = new FormData();
        fd.append('csrf_token', window.SETARA.csrf);
        fd.append('id_jadwal_obat', btn.getAttribute('data-id'));
        fd.append('aksi', 'ingatkan');
        fetch(window.SETARA.baseUrl + '/api/obat_toggle.php', {
          method: 'POST', body: fd, credentials: 'same-origin'
        }).then(function (r) { return r.json(); }).then(function (res) {
          if (res.ok) {
            btn.textContent = 'Terkirim';
            btn.disabled = true;
            window.setaraToast('Pengingat obat dikirim ke pasien!', 'ok');
          } else {
            window.setaraToast(res.error || 'Gagal mengirim pengingat.', 'err');
          }
        });
      });
    }
  })();
</script>
<?php include __DIR__ . '/../includes/layout_bottom.php'; ?>
