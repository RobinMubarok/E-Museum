<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'museum';
$bagian = (string)($_GET['p'] ?? 'profil');
if (!array_key_exists($bagian, BAGIAN_MUSEUM)) {
    $bagian = 'profil';
}

$info = info_museum($bagian);
$judul = BAGIAN_MUSEUM[$bagian];
$gambar = db_all(
    'SELECT berkas, keterangan FROM gambar_pendukung WHERE kunci = ? ORDER BY urutan, id',
    's',
    [$bagian]
);

$judulHalaman = $judul . ' | Museum | ' . SITE_NAME;
$deskripsiHalaman = 'Informasi ' . strtolower($judul) . ' ' . SITE_NAME . '.';

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
  <p class="kicker">Museum</p>
  <h1><?= e($judul) ?></h1>

  <ul class="tab-nav" aria-label="Bagian museum">
    <?php foreach (BAGIAN_MUSEUM as $kunci => $label): ?>
      <li>
        <a class="glass" href="<?= e(url('museum.php?p=' . $kunci)) ?>"<?= $kunci === $bagian ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>

  <section class="panel teks-artikel" aria-label="<?= e($judul) ?>">
    <?php if ($info && trim((string)$info['isi']) !== ''): ?>
      <?= paragraf($info['isi']) ?>
    <?php else: ?>
      <p class="keadaan-kosong" role="status">Isi bagian ini belum tersedia.</p>
    <?php endif; ?>

    <?php if ($bagian === 'lokasi_jam'): ?>
      <p><a class="glass glass-utama" href="<?= e(url('tiket.php')) ?>">Lihat tarif dan jadwal</a></p>
    <?php endif; ?>
  </section>

  <?php if ($gambar): ?>
    <section class="bagian" aria-labelledby="judul-gambar">
      <h2 id="judul-gambar">Gambar Pendukung</h2>
      <ul class="blok-gambar" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;list-style:none;padding:0">
        <?php foreach ($gambar as $g): ?>
          <li>
            <img src="<?= e(berkas_url($g['berkas'])) ?>" width="800" height="600" loading="lazy"
                 alt="<?= e($g['keterangan'] ?: 'Gambar pendukung ' . $judul) ?>">
            <?php if (!empty($g['keterangan'])): ?>
              <p class="meta"><?= e($g['keterangan']) ?></p>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
