<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'koleksi';
$lihat = (string)($_GET['lihat'] ?? 'semua');
if (!in_array($lihat, ['semua', 'jenis', 'kategori'], true)) {
    $lihat = 'semua';
}
$nilai = trim((string)($_GET['nilai'] ?? ''));

$judulHalaman = 'Koleksi | ' . SITE_NAME;
$deskripsiHalaman = 'Koleksi wayang Museum Wayang Banyumas, dapat dijelajahi berdasarkan jenis wayang dan kategori koleksi.';

$kolomAman = $lihat === 'jenis' ? 'jenis' : 'kategori';
$daftarJenis = db_all("SELECT jenis AS nama, COUNT(*) AS jumlah FROM koleksi WHERE status = 'aktif' AND jenis <> '' GROUP BY jenis ORDER BY jenis");
$daftarKategori = db_all("SELECT kategori AS nama, COUNT(*) AS jumlah FROM koleksi WHERE status = 'aktif' AND kategori <> '' GROUP BY kategori ORDER BY kategori");

$tampilkanDaftar = $lihat !== 'semua' && $nilai === '';
$koleksi = [];
if ($lihat === 'semua') {
    $koleksi = db_all("SELECT id, judul, jenis, kategori, foto FROM koleksi WHERE status = 'aktif' ORDER BY judul");
} elseif (!$tampilkanDaftar) {
    // Nama kolom hanya dari daftar yang sudah ditentukan di atas, bukan dari input pengguna.
    $koleksi = db_all(
        "SELECT id, judul, jenis, kategori, foto FROM koleksi WHERE status = 'aktif' AND {$kolomAman} = ? ORDER BY judul",
        's',
        [$nilai]
    );
}

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
  <p class="kicker">Koleksi</p>
  <h1>Koleksi Museum</h1>

  <ul class="tab-nav" aria-label="Cara menjelajah koleksi">
    <li><a class="glass" href="<?= e(url('koleksi.php')) ?>"<?= $lihat === 'semua' ? ' aria-current="page"' : '' ?>>Semua Koleksi</a></li>
    <li><a class="glass" href="<?= e(url('koleksi.php?lihat=jenis')) ?>"<?= $lihat === 'jenis' ? ' aria-current="page"' : '' ?>>Berdasarkan Jenis Wayang</a></li>
    <li><a class="glass" href="<?= e(url('koleksi.php?lihat=kategori')) ?>"<?= $lihat === 'kategori' ? ' aria-current="page"' : '' ?>>Berdasarkan Kategori</a></li>
  </ul>

  <?php if ($tampilkanDaftar): ?>
    <?php $daftar = $lihat === 'jenis' ? $daftarJenis : $daftarKategori; ?>
    <section class="bagian" aria-labelledby="judul-daftar">
      <h2 id="judul-daftar"><?= $lihat === 'jenis' ? 'Pilih Jenis Wayang' : 'Pilih Kategori Koleksi' ?></h2>
      <?php if ($daftar): ?>
        <ul class="daftar-aksi">
          <?php foreach ($daftar as $item): ?>
            <li>
              <a class="glass" href="<?= e(url('koleksi.php?lihat=' . $lihat . '&nilai=' . rawurlencode($item['nama']))) ?>">
                <?= e($item['nama']) ?> <span class="meta">(<?= (int)$item['jumlah'] ?>)</span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php elseif (db_error()): ?>
        <p class="keadaan-kosong" role="status">Daftar belum dapat dimuat. Silakan coba lagi nanti.</p>
      <?php else: ?>
        <p class="keadaan-kosong">Belum ada koleksi yang dikelompokkan di sini.</p>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <?php if ($nilai !== ''): ?>
      <p class="judul-bagian">
        <span><?= $lihat === 'jenis' ? 'Jenis' : 'Kategori' ?>: <strong><?= e($nilai) ?></strong></span>
        <a class="glass" href="<?= e(url('koleksi.php?lihat=' . $lihat)) ?>">Kembali ke daftar</a>
      </p>
    <?php endif; ?>

    <?php if ($koleksi): ?>
      <div id="react-koleksi-tools"></div>
      <ul class="grid-koleksi">
        <?php foreach ($koleksi as $item): ?>
          <li><?= kartu_koleksi($item) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php elseif (db_error()): ?>
      <p class="keadaan-kosong" role="status">Koleksi belum dapat dimuat. Silakan muat ulang halaman.</p>
    <?php else: ?>
      <p class="keadaan-kosong">Belum ada koleksi untuk tampilan ini.</p>
    <?php endif; ?>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
