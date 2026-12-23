<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'tour';
$judulHalaman = 'Virtual Tour 360° | ' . SITE_NAME;
$deskripsiHalaman = 'Tur virtual 360 derajat ruang pamer diorama Jenderal Soedirman dalam koleksi pameran khusus Museum Wayang Banyumas.';

$semuaScene = db_all('SELECT * FROM scene ORDER BY urutan, id');
$scenePerId = [];
foreach ($semuaScene as $s) {
    $scenePerId[(int)$s['id']] = $s;
}

$slugDipilih = (string)($_GET['scene'] ?? '');
$sceneAktif = null;
foreach ($semuaScene as $s) {
    if ($s['slug'] === $slugDipilih) {
        $sceneAktif = $s;
    }
}
if ($sceneAktif === null && $semuaScene) {
    $sceneAktif = $semuaScene[0];
}

$hotspots = $sceneAktif
    ? db_all('SELECT * FROM hotspot WHERE scene_id = ? ORDER BY id', 'i', [(int)$sceneAktif['id']])
    : [];

$idHotspot = (int)($_GET['hs'] ?? 0);
$hotspotAktif = null;
foreach ($hotspots as $h) {
    if ((int)$h['id'] === $idHotspot) {
        $hotspotAktif = $h;
    }
}

$koleksiTerkait = null;
if ($hotspotAktif && $hotspotAktif['tipe'] === 'koleksi' && $hotspotAktif['koleksi_id']) {
    $koleksiTerkait = db_baris(
        "SELECT id, judul FROM koleksi WHERE id = ? AND status = 'aktif'",
        'i',
        [(int)$hotspotAktif['koleksi_id']]
    );
}

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
  <p class="kicker">Virtual Tour</p>
  <h1>Virtual Tour 360°</h1>

  <?php if (!$semuaScene): ?>
    <p class="keadaan-kosong" role="status"><?= db_error() ? 'Tur belum dapat dimuat. Silakan coba lagi nanti.' : 'Area pamer belum tersedia.' ?></p>
  <?php else: ?>

  <ul class="tab-nav" aria-label="Navigasi antarruang">
    <?php foreach ($semuaScene as $s): ?>
      <li>
        <a class="glass" href="<?= e(url('tour.php?scene=' . $s['slug'])) ?>"<?= $s['id'] === $sceneAktif['id'] ? ' aria-current="page"' : '' ?>><?= e($s['judul']) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="tur-grid">
    <div>
      <?php
      $panoHotspots = [];
      foreach ($hotspots as $h) {
          $panoHotspots[] = [
              'id' => (int)$h['id'],
              'title' => (string)$h['judul'],
              'type' => (string)$h['tipe'],
              'x' => max(0, min(100, (float)$h['posisi_x'])),
              'y' => max(0, min(100, (float)$h['posisi_y'])),
              'href' => url('tour.php?scene=' . $sceneAktif['slug'] . '&hs=' . (int)$h['id']) . '#panel-hotspot',
          ];
      }
      $panoPayload = json_encode([
          'sceneTitle' => (string)$sceneAktif['judul'],
          'panoramaUrl' => $sceneAktif['panorama'] ? berkas_url($sceneAktif['panorama']) : '',
          'hotspots' => $panoHotspots,
          'activeHotspotId' => $hotspotAktif ? (int)$hotspotAktif['id'] : null,
      ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      ?>
      <div data-panorama-360="<?= e($panoPayload) ?>">
        <div class="pano-viewport" data-pano-360-viewport tabindex="0" role="region" aria-label="Panorama <?= e($sceneAktif['judul']) ?>. Geser dengan mouse, sentuh, atau tombol panah.">
          <div class="pano-dunia"<?= $sceneAktif['panorama'] ? ' style="background-image:url(\'' . e(berkas_url($sceneAktif['panorama'])) . '\')"' : '' ?>>
            <?php foreach ($hotspots as $h):
                $x = max(0, min(100, (float)$h['posisi_x']));
                $y = max(0, min(100, (float)$h['posisi_y']));
                $tautanHs = url('tour.php?scene=' . $sceneAktif['slug'] . '&hs=' . (int)$h['id']) . '#panel-hotspot';
            ?>
              <a class="hotspot glass" href="<?= e($tautanHs) ?>"
                 style="left:<?= $x ?>%;top:<?= $y ?>%"
                 aria-label="Titik informasi: <?= e($h['judul']) ?>"
                 <?= (int)$h['id'] === (int)($hotspotAktif['id'] ?? -1) ? 'aria-current="true"' : '' ?>>
                <span aria-hidden="true">+</span>
              </a>
            <?php endforeach; ?>
          </div>
          <?php if (!$sceneAktif['panorama']): ?>
            <div class="pano-kosong-label" aria-hidden="true">Panorama 360° untuk area ini belum diunggah pengelola.</div>
          <?php endif; ?>
        </div>
      </div>
      <p class="meta" style="margin-top:10px">Geser panorama atau gunakan slider untuk melihat sekeliling. Tekan titik (+) untuk membuka informasi.</p>
    </div>

    <section id="panel-hotspot" class="panel panel-hotspot" aria-live="polite" aria-label="Panel informasi">
      <?php if ($hotspotAktif): ?>
        <h2><?= e($hotspotAktif['judul']) ?></h2>
        <?= paragraf($hotspotAktif['deskripsi']) ?: '<p class="meta">Deskripsi belum tersedia.</p>' ?>

        <?php if ($hotspotAktif['tipe'] === 'koleksi'): ?>
          <?php if ($koleksiTerkait): ?>
            <p><a class="glass glass-utama" href="<?= e(url('koleksi-detail.php?id=' . (int)$koleksiTerkait['id'])) ?>">Lihat koleksi terkait</a></p>
          <?php else: ?>
            <p class="meta">Koleksi terkait belum ditentukan.</p>
          <?php endif; ?>
        <?php elseif ($hotspotAktif['tipe'] === 'pindah'): ?>
          <?php $tujuan = $scenePerId[(int)$hotspotAktif['scene_tujuan_id']] ?? null; ?>
          <?php if ($tujuan): ?>
            <p><a class="glass glass-utama" href="<?= e(url('tour.php?scene=' . $tujuan['slug'])) ?>">Pindah ke <?= e($tujuan['judul']) ?></a></p>
          <?php else: ?>
            <p class="meta">Tujuan perpindahan belum ditentukan.</p>
          <?php endif; ?>
        <?php endif; ?>

        <h3 style="margin-top:20px">Audio Pemandu</h3>
        <?php if (!empty($hotspotAktif['audio'])): ?>
          <?= pemutar_audio($hotspotAktif['audio'], 'Pemandu ' . $hotspotAktif['judul']) ?>
        <?php else: ?>
          <p class="keadaan-kosong">Audio pemandu belum tersedia.</p>
        <?php endif; ?>
      <?php else: ?>
        <h2>Panel Informasi</h2>
        <?php if ($hotspots): ?>
          <p>Pilih salah satu titik (+) pada panorama untuk melihat informasi koleksi, keterangan, atau perpindahan ke area lain.</p>
        <?php else: ?>
          <p class="keadaan-kosong">Belum ada titik informasi di area ini.</p>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  </div>
  <?php endif; ?>
</main>
<script src="<?= e(url('assets/js/panorama-360.js')) ?>?v=20261223a" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
