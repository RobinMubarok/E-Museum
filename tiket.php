<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'tiket';
$judulHalaman = 'Tiket dan Jadwal | ' . SITE_NAME;
$deskripsiHalaman = 'Tiket, tarif, dan jadwal kunjungan Museum Wayang Banyumas.';

$urlDolan = pengaturan('url_dolan');
$urlAman = filter_var($urlDolan, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $urlDolan) ? $urlDolan : '';
$cpNama = pengaturan('cp_nama');
$cpTelp = pengaturan('cp_telp');
$telpTautan = preg_replace('/[^0-9+]/', '', $cpTelp);
$tarif = pengaturan('tarif');
$jadwal = pengaturan('jadwal');

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
  <p class="kicker">Kunjungan</p>
  <h1>Tiket dan Jadwal</h1>

  <div class="tur-grid" style="grid-template-columns:1fr">
    <section class="panel" aria-labelledby="j-personal">
      <h2 id="j-personal">Pengunjung Personal</h2>
      <p>Pembelian tiket untuk pengunjung perorangan dilakukan melalui layanan Dolan Banyumas.</p>
      <?php if ($urlAman !== ''): ?>
        <p>
          <a class="glass glass-utama" href="<?= e($urlAman) ?>" target="_blank" rel="noopener noreferrer">Buka Dolan Banyumas (tab baru)</a>
        </p>
      <?php else: ?>
        <p class="keadaan-kosong">Tautan Dolan Banyumas belum diisi pengelola. Silakan hubungi kami melalui halaman Kontak.</p>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="j-rombongan">
      <h2 id="j-rombongan">Pengunjung Rombongan</h2>
      <p>Untuk kunjungan rombongan, silakan hubungi contact person pengelola museum.</p>
      <?php if ($cpNama !== '' || $cpTelp !== ''): ?>
        <p><strong><?= e($cpNama !== '' ? $cpNama : 'Contact person') ?></strong></p>
        <?php if ($telpTautan !== ''): ?>
          <p>
            <a class="glass glass-utama" href="tel:<?= e($telpTautan) ?>">Hubungi <?= e($cpTelp) ?></a>
          </p>
        <?php endif; ?>
      <?php else: ?>
        <p class="keadaan-kosong">Contact person belum diisi pengelola.</p>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="j-tarif">
      <h2 id="j-tarif">Tarif</h2>
      <?= trim($tarif) !== '' ? paragraf($tarif) : '<p class="keadaan-kosong">Informasi tarif belum diisi pengelola.</p>' ?>
    </section>

    <section class="panel" aria-labelledby="j-jadwal">
      <h2 id="j-jadwal">Jadwal Kunjungan</h2>
      <?= trim($jadwal) !== '' ? paragraf($jadwal) : '<p class="keadaan-kosong">Jadwal kunjungan belum diisi pengelola.</p>' ?>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
