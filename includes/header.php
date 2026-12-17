<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

$halamanAktif = $halamanAktif ?? '';
$judulHalaman = $judulHalaman ?? SITE_NAME;
$deskripsiHalaman = $deskripsiHalaman ?? 'Museum Wayang Banyumas, koleksi wayang gaya Banyumasan dan tur virtual 360 derajat.';

$menuUtama = [
    'beranda' => ['index.php', 'Beranda'],
    'museum' => ['museum.php', 'Museum'],
    'koleksi' => ['koleksi.php', 'Koleksi'],
    'tour' => ['tour.php', 'Virtual Tour 360°'],
    'tiket' => ['tiket.php', 'Tiket'],
    'kontak' => ['kontak.php', 'Kontak'],
];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judulHalaman) ?></title>
  <meta name="description" content="<?= e($deskripsiHalaman) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700&family=Lora:ital,wght@0,400;0,600;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#konten">Lewati ke konten utama</a>

<header class="situs-header">
  <div class="container header-baris">
    <a class="brand" href="<?= e(url('index.php')) ?>">
      <svg class="brand-tanda" viewBox="0 0 40 40" width="40" height="40" aria-hidden="true" focusable="false">
        <path d="M20 4 C10 4 6 14 8 22 C10 30 16 34 20 36 C24 34 30 30 32 22 C34 14 30 4 20 4 Z" fill="none" stroke="currentColor" stroke-width="2"/>
        <path d="M14 24 C18 20 20 26 24 20 C26 17 28 16 30 17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
      </svg>
      <span class="brand-teks"><?= e(SITE_NAME) ?></span>
    </a>

    <button class="glass nav-toggle" type="button" aria-expanded="false" aria-controls="menu-utama">Menu</button>

    <nav id="menu-utama" class="menu-utama" aria-label="Navigasi utama">
      <ul>
        <?php foreach ($menuUtama as $kunci => [$jalur, $label]): ?>
          <li>
            <a href="<?= e(url($jalur)) ?>"<?= $kunci === $halamanAktif ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
</header>
