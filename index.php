<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'beranda';
$judulHalaman = SITE_NAME . ' | Beranda';
$deskripsiHalaman = 'Museum Wayang Banyumas, koleksi wayang gaya Banyumasan dan tur virtual 360 derajat.';

$profil = info_museum('profil');
$cuplikan = trim(explode("\n", (string)($profil['isi'] ?? ''))[0]);
if ($cuplikan === '') {
    $cuplikan = 'Informasi profil museum belum diisi oleh pengelola.';
}

$unggulan = db_all(
    "SELECT id, judul, jenis, kategori, foto FROM koleksi WHERE status = 'aktif' ORDER BY dibuat DESC, id DESC LIMIT 3"
);

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
  <section class="hero">
    <div class="panel">
      <p class="kicker">Banyumas, Jawa Tengah</p>
      <h1>Museum Wayang Banyumas</h1>
      <p class="lead"><?= e($cuplikan) ?></p>
      <div class="aksi">
        <a class="glass glass-utama" href="<?= e(url('koleksi.php')) ?>">Buka Koleksi</a>
        <a class="glass" href="<?= e(url('tour.php')) ?>">Mulai Tur Virtual</a>
        <a class="glass" href="<?= e(url('tiket.php')) ?>">Tarif dan Jadwal</a>
      </div>
    </div>

    <div class="hero-ornamen" aria-hidden="true">
      <svg viewBox="0 0 360 440" fill="none" stroke-linecap="round" stroke-linejoin="round">
        <path d="M30 430 L30 170 C30 80 110 30 180 30 C250 30 330 80 330 170 L330 430" stroke="#2f5f5b" stroke-width="3"/>
        <path d="M46 430 L46 176 C46 98 118 50 180 50 C242 50 314 98 314 176 L314 430" stroke="#a8741c" stroke-width="1.6"/>
        <path d="M30 430 C10 420 8 392 26 384 C40 378 46 394 36 400" stroke="#2f5f5b" stroke-width="2.2"/>
        <path d="M330 430 C350 420 352 392 334 384 C320 378 314 394 324 400" stroke="#2f5f5b" stroke-width="2.2"/>
        <path d="M180 62 C206 96 214 128 200 150 C188 168 168 166 166 150 C164 136 178 128 184 138" stroke="#a8741c" stroke-width="1.8"/>
        <path d="M180 110 C160 140 150 190 172 230 C188 256 214 258 224 236 C232 216 218 200 206 212" stroke="#a8741c" stroke-width="1.4" stroke-opacity="0.8"/>
        <g fill="#2f5f5b" fill-opacity="0.9" stroke="none">
          <path d="M180 120 C138 150 124 210 146 268 C160 304 174 332 180 360 C186 332 200 304 214 268 C236 210 222 150 180 120 Z" fill-opacity="0.92"/>
        </g>
        <path d="M180 120 C146 152 134 206 152 262 C164 296 176 324 180 352" stroke="#fffaf0" stroke-width="1.5" stroke-opacity="0.7"/>
        <path d="M180 120 C214 152 226 206 208 262 C196 296 184 324 180 352" stroke="#fffaf0" stroke-width="1.5" stroke-opacity="0.7"/>
        <circle cx="180" cy="232" r="22" fill="#a8741c" fill-opacity="0.85" stroke="none"/>
        <path d="M120 388 C150 372 210 372 240 388" stroke="#a8741c" stroke-width="2"/>
        <path d="M150 404 C170 396 190 396 210 404" stroke="#2f5f5b" stroke-width="1.5" stroke-opacity="0.7"/>
        <circle cx="180" cy="26" r="6" fill="#a8741c" stroke="none"/>
      </svg>
    </div>
  </section>

  <section class="bagian" aria-labelledby="judul-unggulan">
    <div class="judul-bagian">
      <h2 id="judul-unggulan">Koleksi Terbaru</h2>
      <a class="glass" href="<?= e(url('koleksi.php')) ?>">Semua koleksi</a>
    </div>

    <?php if ($unggulan): ?>
      <ul class="grid-koleksi">
        <?php foreach ($unggulan as $koleksi): ?>
          <li><?= kartu_koleksi($koleksi) ?></li>
        <?php endforeach; ?>
      </ul>
    <?php elseif (db_error()): ?>
      <p class="keadaan-kosong" role="status">Koleksi belum dapat dimuat. Silakan muat ulang halaman beberapa saat lagi.</p>
    <?php else: ?>
      <p class="keadaan-kosong">Belum ada koleksi yang ditampilkan.</p>
    <?php endif; ?>
  </section>

  <section class="bagian" aria-labelledby="judul-museum">
    <div class="panel">
      <h2 id="judul-museum">Tentang Museum</h2>
      <p>Sejarah pendirian, pengelolaan, dan profil lengkap museum tersedia pada halaman Museum.</p>
      <div class="aksi">
        <a class="glass" href="<?= e(url('museum.php?p=profil')) ?>">Profil Museum</a>
        <a class="glass" href="<?= e(url('museum.php?p=sejarah')) ?>">Sejarah Museum</a>
        <a class="glass" href="<?= e(url('museum.php?p=lokasi_jam')) ?>">Lokasi dan Jam Kunjungan</a>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
