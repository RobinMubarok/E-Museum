<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'koleksi';
$id = (int)($_GET['id'] ?? 0);
$koleksi = $id > 0
    ? db_baris("SELECT * FROM koleksi WHERE id = ? AND status = 'aktif'", 'i', [$id])
    : null;

if (!$koleksi) {
    http_response_code(404);
}

$judulHalaman = ($koleksi ? $koleksi['judul'] : 'Koleksi tidak ditemukan') . ' | ' . SITE_NAME;
$deskripsiHalaman = $koleksi ? 'Detail koleksi ' . $koleksi['judul'] . ' di ' . SITE_NAME . '.' : 'Koleksi tidak ditemukan.';

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
<?php if (!$koleksi): ?>
  <p class="kicker">Koleksi</p>
  <h1>Koleksi tidak ditemukan</h1>
  <p class="keadaan-kosong" role="status">Koleksi yang Anda cari tidak tersedia atau sudah diarsipkan.</p>
  <p><a class="glass" href="<?= e(url('koleksi.php')) ?>">Kembali ke daftar koleksi</a></p>
<?php else: ?>
  <p class="kicker">
    <a href="<?= e(url('koleksi.php')) ?>">Koleksi</a>
    <?php if ($koleksi['jenis'] !== ''): ?>
      / <a href="<?= e(url('koleksi.php?lihat=jenis&nilai=' . rawurlencode($koleksi['jenis']))) ?>"><?= e($koleksi['jenis']) ?></a>
    <?php endif; ?>
  </p>
  <h1><?= e($koleksi['judul']) ?></h1>
  <?php $meta = implode(' · ', array_filter([$koleksi['jenis'], $koleksi['kategori']])); ?>
  <?php if ($meta !== ''): ?><p class="meta"><?= e($meta) ?></p><?php endif; ?>

  <div class="detail-koleksi" style="margin-top:24px">
    <div>
      <?php if ($koleksi['foto']): ?>
        <img src="<?= e(berkas_url($koleksi['foto'])) ?>" width="600" height="800" alt="Foto <?= e($koleksi['judul']) ?>">
      <?php else: ?>
        <div class="foto-kosong" role="img" aria-label="Foto belum tersedia">Foto belum tersedia</div>
      <?php endif; ?>
    </div>

    <div class="teks-artikel">
      <section class="bagian" aria-labelledby="j-deskripsi" style="margin-top:0">
        <h2 id="j-deskripsi">Deskripsi</h2>
        <?= trim((string)$koleksi['deskripsi']) !== '' ? paragraf($koleksi['deskripsi']) : '<p class="meta">Deskripsi belum tersedia.</p>' ?>
      </section>

      <section class="bagian" aria-labelledby="j-karakter" style="margin-top:32px">
        <h2 id="j-karakter">Karakteristik</h2>
        <?= trim((string)$koleksi['karakteristik']) !== '' ? paragraf($koleksi['karakteristik']) : '<p class="meta">Karakteristik belum tersedia.</p>' ?>
      </section>

      <section class="bagian" aria-labelledby="j-filosofi" style="margin-top:32px">
        <h2 id="j-filosofi">Filosofi dan Sejarah</h2>
        <?= trim((string)$koleksi['filosofi']) !== '' ? paragraf($koleksi['filosofi']) : '<p class="meta">Keterangan filosofi dan sejarah belum tersedia.</p>' ?>
      </section>

      <section class="bagian" aria-labelledby="j-audio" style="margin-top:32px">
        <h2 id="j-audio">Audio Penjelasan</h2>
        <?php if ($koleksi['audio']): ?>
          <?= pemutar_audio($koleksi['audio'], 'Penjelasan ' . $koleksi['judul']) ?>
        <?php else: ?>
          <p class="keadaan-kosong">Audio penjelasan belum tersedia untuk koleksi ini.</p>
        <?php endif; ?>
      </section>
    </div>
  </div>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
