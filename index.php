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
    <div class="panel an-panel">
      <p class="kicker">Banyumas · Jawa Tengah</p>
      <h1>Museum Wayang Banyumas</h1>
      <p class="lead"><?= e($cuplikan) ?></p>
      <div class="aksi">
        <a class="glass glass-utama" href="<?= e(url('koleksi.php')) ?>">Buka Koleksi</a>
        <a class="glass" href="<?= e(url('tour.php')) ?>">Mulai Tur Virtual</a>
        <a class="glass" href="<?= e(url('tiket.php')) ?>">Tarif &amp; Jadwal</a>
      </div>
    </div>

    <div class="hero-ornamen an-arch-frame" aria-hidden="true">
      <svg viewBox="0 0 380 460" fill="none" stroke-linecap="round" stroke-linejoin="round">
        <defs>
          <linearGradient id="heroLead" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stop-color="#0d0a08"/>
            <stop offset="50%" stop-color="#2c221b"/>
            <stop offset="100%" stop-color="#090705"/>
          </linearGradient>
        </defs>
        <!-- Stained-glass arch backdrop (translucent) -->
        <path d="M24 440 V184 C24 84 102 22 190 22 C278 22 356 84 356 184 V440 Z" fill="#f7efdc" fill-opacity="0.48" stroke="url(#heroLead)" stroke-width="4"/>
        <path d="M38 440 V188 C38 98 110 38 190 38 C270 38 342 98 342 188 V440" stroke="#245752" stroke-opacity="0.62" stroke-width="8"/>
        <path d="M52 440 V192 C52 110 118 52 190 52 C262 52 328 110 328 192 V440" stroke="url(#heroLead)" stroke-width="2.6"/>

        <!-- Top crown medallion -->
        <circle cx="190" cy="36" r="14" fill="#c9963b" fill-opacity="0.65" stroke="url(#heroLead)" stroke-width="2.8"/>
        <circle cx="190" cy="36" r="5" fill="#fffaf0" fill-opacity="0.65"/>

        <!-- Upper stained-glass sunburst rays behind halo -->
        <g stroke="url(#heroLead)" stroke-width="1.6" stroke-opacity="0.65">
          <line x1="190" y1="210" x2="72" y2="92"/>
          <line x1="190" y1="210" x2="112" y2="66"/>
          <line x1="190" y1="210" x2="150" y2="54"/>
          <line x1="190" y1="210" x2="230" y2="54"/>
          <line x1="190" y1="210" x2="268" y2="66"/>
          <line x1="190" y1="210" x2="308" y2="92"/>
        </g>

        <!-- Mucha Mosaic Halo Ring (translucent) -->
        <circle cx="190" cy="210" r="108" fill="#e6d6b3" fill-opacity="0.44" stroke="url(#heroLead)" stroke-width="3.2"/>
        <circle cx="190" cy="210" r="82" fill="#f7efdc" fill-opacity="0.48" stroke="url(#heroLead)" stroke-width="2.8"/>
        <!-- Halo roundels -->
        <g class="an-halo-ring" stroke="url(#heroLead)" stroke-width="2.4">
          <circle cx="190" cy="115" r="11" fill="#c9963b" fill-opacity="0.65"/>
          <circle cx="238" cy="128" r="11" fill="#5c7d73" fill-opacity="0.6"/>
          <circle cx="272" cy="162" r="11" fill="#c9963b" fill-opacity="0.65"/>
          <circle cx="285" cy="210" r="11" fill="#5c7d73" fill-opacity="0.6"/>
          <circle cx="272" cy="258" r="11" fill="#c9963b" fill-opacity="0.65"/>
          <circle cx="238" cy="292" r="11" fill="#5c7d73" fill-opacity="0.6"/>
          <circle cx="190" cy="305" r="11" fill="#c9963b" fill-opacity="0.65"/>
          <circle cx="142" cy="292" r="11" fill="#5c7d73" fill-opacity="0.6"/>
          <circle cx="108" cy="258" r="11" fill="#c9963b" fill-opacity="0.65"/>
          <circle cx="95" cy="210" r="11" fill="#5c7d73" fill-opacity="0.6"/>
          <circle cx="108" cy="162" r="11" fill="#c9963b" fill-opacity="0.65"/>
          <circle cx="142" cy="128" r="11" fill="#5c7d73" fill-opacity="0.6"/>
        </g>

        <!-- Botanical side leaf clusters (translucent) -->
        <path d="M52 340 C78 320 96 340 84 368 C70 362 60 368 52 384 Z" fill="#5c7d73" fill-opacity="0.58" stroke="url(#heroLead)" stroke-width="2.4"/>
        <path d="M328 340 C302 320 284 340 296 368 C310 362 320 368 328 384 Z" fill="#5c7d73" fill-opacity="0.58" stroke="url(#heroLead)" stroke-width="2.4"/>
        <path d="M52 384 C84 374 106 392 92 418 C76 410 64 414 52 430 Z" fill="#c9963b" fill-opacity="0.62" stroke="url(#heroLead)" stroke-width="2.4"/>
        <path d="M328 384 C296 374 274 392 288 418 C304 410 316 414 328 430 Z" fill="#c9963b" fill-opacity="0.62" stroke="url(#heroLead)" stroke-width="2.4"/>

        <!-- Gunungan Wayang Banyumas (translucent stained glass) -->
        <g class="an-gunungan-emblem">
          <path d="M190 124 C144 158 130 222 152 284 C166 324 182 352 190 382 C198 352 214 324 228 284 C250 222 236 158 190 124 Z" fill="#245752" fill-opacity="0.68" stroke="url(#heroLead)" stroke-width="3.2"/>
          <path d="M190 132 C154 164 142 220 160 278 C172 314 184 340 190 368" stroke="#f7efdc" stroke-width="2" stroke-opacity="0.82"/>
          <path d="M190 132 C226 164 238 220 220 278 C208 314 196 340 190 368" stroke="#f7efdc" stroke-width="2" stroke-opacity="0.82"/>
          <circle cx="190" cy="242" r="24" fill="#c9963b" fill-opacity="0.72" stroke="url(#heroLead)" stroke-width="2.8"/>
          <circle cx="190" cy="242" r="10" fill="#fffaf0" fill-opacity="0.65" stroke="url(#heroLead)" stroke-width="2"/>
        </g>

        <!-- Base pedestal ribbon -->
        <path d="M88 408 H292" stroke="url(#heroLead)" stroke-width="3"/>
        <path d="M114 422 H266" stroke="#c9963b" stroke-opacity="0.72" stroke-width="2.5"/>
      </svg>
    </div>
  </section>

  <section class="bagian" aria-labelledby="judul-unggulan">
    <div class="judul-bagian">
      <div>
        <p class="kicker">Sorotan</p>
        <h2 id="judul-unggulan">Koleksi Terbaru</h2>
      </div>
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
    <div class="panel an-panel an-panel--banner">
      <div class="an-cartouche">
        <span class="an-cartouche__curl" aria-hidden="true"></span>
        <span class="an-cartouche__text">Tentang Museum</span>
        <span class="an-cartouche__curl an-cartouche__curl--r" aria-hidden="true"></span>
      </div>
      <h2 id="judul-museum">Mengenal Museum Wayang Banyumas</h2>
      <p class="lead">Sejarah pendirian, pengelolaan, karakteristik wayang gaya Banyumasan, dan informasi kunjungan tersedia pada halaman Museum.</p>
      <div class="aksi">
        <a class="glass" href="<?= e(url('museum.php?p=profil')) ?>">Profil Museum</a>
        <a class="glass" href="<?= e(url('museum.php?p=sejarah')) ?>">Sejarah Museum</a>
        <a class="glass" href="<?= e(url('museum.php?p=lokasi_jam')) ?>">Lokasi dan Jam Kunjungan</a>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
