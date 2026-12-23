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

$navItemsJson = [];
foreach ($menuUtama as $kunci => [$jalur, $label]) {
    $navItemsJson[] = [
        'key' => $kunci,
        'href' => url($jalur),
        'label' => $label,
    ];
}

$navPayload = json_encode([
    'items' => $navItemsJson,
    'activeKey' => $halamanAktif,
    'brand' => [
        'name' => SITE_NAME,
        'homeUrl' => url('index.php'),
        'adminUrl' => url('admin/login.php'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$renderSudutAtas = static function (string $idSuffix): string {
    $clip1 = 'an-wheel-1-' . $idSuffix;
    $clip2 = 'an-wheel-2-' . $idSuffix;
    $clip3 = 'an-wheel-3-' . $idSuffix;
    $leadGrad = 'an-lead-grad-' . $idSuffix;
    return <<<SVG
<svg viewBox="0 0 260 200" fill="none" stroke-linejoin="round" aria-hidden="true">
  <defs>
    <linearGradient id="{$leadGrad}" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0d0a08"/>
      <stop offset="50%" stop-color="#2c221b"/>
      <stop offset="100%" stop-color="#090705"/>
    </linearGradient>
    <clipPath id="{$clip1}"><circle cx="74" cy="74" r="46"/></clipPath>
    <clipPath id="{$clip2}"><circle cx="156" cy="58" r="30"/></clipPath>
    <clipPath id="{$clip3}"><circle cx="212" cy="58" r="21"/></clipPath>
  </defs>

  <!-- Outer translucent sage-slate spandrel glass -->
  <rect width="260" height="200" fill="#73827b" fill-opacity="0.42"/>

  <!-- Outer Art Nouveau translucent stained-glass mosaic border (open ends) -->
  <rect x="4" y="4" width="256" height="16" fill="#c9963b" fill-opacity="0.52"/>
  <rect x="4" y="4" width="16" height="196" fill="#c9963b" fill-opacity="0.52"/>
  <rect x="4" y="4" width="16" height="16" fill="#5c7d73" fill-opacity="0.58"/>
  <path d="M4 200 V4 H260 M20 200 V20 H260 M4 20 H20 M20 4 V20" stroke="url(#{$leadGrad})" stroke-width="2.6"/>
  <g fill="#73827b" fill-opacity="0.4" stroke="url(#{$leadGrad})" stroke-width="1.6">
    <rect x="34" y="7" width="18" height="10" rx="2"/>
    <rect x="66" y="7" width="18" height="10" rx="2"/>
    <rect x="98" y="7" width="18" height="10" rx="2"/>
    <rect x="130" y="7" width="18" height="10" rx="2"/>
    <rect x="162" y="7" width="18" height="10" rx="2"/>
    <rect x="194" y="7" width="18" height="10" rx="2"/>
    <rect x="226" y="7" width="18" height="10" rx="2"/>
    <rect x="7" y="34" width="10" height="18" rx="2"/>
    <rect x="7" y="66" width="10" height="18" rx="2"/>
    <rect x="7" y="98" width="10" height="18" rx="2"/>
    <rect x="7" y="130" width="10" height="18" rx="2"/>
    <rect x="7" y="162" width="10" height="18" rx="2"/>
  </g>

  <!-- Inner parchment canvas emerging smoothly beneath the arch -->
  <path d="M58 200 V156 C58 112, 130 108, 260 108 V200 Z" fill="#f3ecdc"/>

  <!-- Twin leaded translucent stained-glass lancet pillar base (stops cleanly under arch at x=58, y=148) -->
  <path d="M20 120 H58 V200 H20 Z" fill="#5c7d73" fill-opacity="0.46"/>
  <path d="M20 120 V200 M58 148 V200" stroke="url(#{$leadGrad})" stroke-width="2.6"/>
  <path d="M25 200 V146 C25 136, 32 130, 32 130 C32 130, 39 136, 39 146 V200" fill="#f7efdc" fill-opacity="0.48" stroke="url(#{$leadGrad})" stroke-width="1.8"/>
  <path d="M39 200 V146 C39 136, 46 130, 46 130 C46 130, 53 136, 53 146 V200" fill="#e8dcc2" fill-opacity="0.38" stroke="url(#{$leadGrad})" stroke-width="1.8"/>
  <path d="M25 168 H53" stroke="url(#{$leadGrad})" stroke-width="1.4"/>
  <rect x="39" y="168" width="14" height="12" fill="#8ca086" fill-opacity="0.52" stroke="url(#{$leadGrad})" stroke-width="1.4"/>

  <!-- Sweeping Arch Ribbon (translucent glass bands with crisp gradient lead lines) -->
  <path d="M58 148 C62 100, 140 98, 260 98" stroke="#c9963b" stroke-opacity="0.65" stroke-width="3.5"/>
  <path d="M58 158 C60 110, 140 108, 260 108" stroke="#5c7d73" stroke-opacity="0.56" stroke-width="12"/>
  <path d="M58 158 C60 110, 140 108, 260 108" stroke="url(#{$leadGrad})" stroke-width="2.6"/>
  <path d="M58 170 C64 118, 142 116, 260 116" stroke="url(#{$leadGrad})" stroke-width="2.2"/>

  <!-- Wheel 1 (Main Corner Translucent Stained-Glass Wheel) -->
  <circle cx="74" cy="74" r="46" fill="#f7efdc" fill-opacity="0.46"/>
  <g clip-path="url(#{$clip1})">
    <g stroke="url(#{$leadGrad})" stroke-width="1.6">
      <line x1="74" y1="26" x2="74" y2="122"/>
      <line x1="26" y1="74" x2="122" y2="74"/>
      <line x1="40" y1="40" x2="108" y2="108"/>
      <line x1="108" y1="40" x2="40" y2="108"/>
      <line x1="55" y1="30" x2="93" y2="118"/>
      <line x1="93" y1="30" x2="55" y2="118"/>
      <line x1="30" y1="55" x2="118" y2="93"/>
      <line x1="118" y1="55" x2="30" y2="93"/>
    </g>
    <circle cx="74" cy="74" r="30" stroke="#c9963b" stroke-opacity="0.62" stroke-width="5"/>
    <circle cx="74" cy="74" r="30" stroke="url(#{$leadGrad})" stroke-width="1.8"/>
  </g>
  <circle cx="74" cy="74" r="46" stroke="url(#{$leadGrad})" stroke-width="2.6"/>
  <circle cx="74" cy="74" r="13" fill="#c9963b" fill-opacity="0.68" stroke="url(#{$leadGrad})" stroke-width="2.4"/>
  <circle cx="74" cy="74" r="5.5" fill="#fffaf0" fill-opacity="0.6" stroke="url(#{$leadGrad})" stroke-width="1.7"/>

  <!-- Wheel 2 (Medium Spandrel Translucent Wheel) -->
  <circle cx="156" cy="58" r="30" fill="#f7efdc" fill-opacity="0.44"/>
  <g clip-path="url(#{$clip2})">
    <g stroke="url(#{$leadGrad})" stroke-width="1.5">
      <line x1="156" y1="26" x2="156" y2="90"/>
      <line x1="124" y1="58" x2="188" y2="58"/>
      <line x1="134" y1="36" x2="178" y2="80"/>
      <line x1="178" y1="36" x2="134" y2="80"/>
      <line x1="144" y1="29" x2="168" y2="87"/>
      <line x1="168" y1="29" x2="144" y2="87"/>
      <line x1="127" y1="46" x2="185" y2="70"/>
      <line x1="185" y1="46" x2="127" y2="70"/>
    </g>
    <circle cx="156" cy="58" r="19" stroke="#5c7d73" stroke-opacity="0.6" stroke-width="4"/>
    <circle cx="156" cy="58" r="19" stroke="url(#{$leadGrad})" stroke-width="1.6"/>
  </g>
  <circle cx="156" cy="58" r="30" stroke="url(#{$leadGrad})" stroke-width="2.4"/>
  <circle cx="156" cy="58" r="8.5" fill="#c9963b" fill-opacity="0.68" stroke="url(#{$leadGrad})" stroke-width="2.2"/>
  <circle cx="156" cy="58" r="3.5" fill="#fffaf0" fill-opacity="0.6" stroke="url(#{$leadGrad})" stroke-width="1.5"/>

  <!-- Wheel 3 (Accent Spandrel Translucent Wheel) -->
  <circle cx="212" cy="58" r="21" fill="#f7efdc" fill-opacity="0.44"/>
  <g clip-path="url(#{$clip3})">
    <g stroke="url(#{$leadGrad})" stroke-width="1.4">
      <line x1="212" y1="35" x2="212" y2="81"/>
      <line x1="189" y1="58" x2="235" y2="58"/>
      <line x1="196" y1="42" x2="228" y2="74"/>
      <line x1="228" y1="42" x2="196" y2="74"/>
    </g>
    <circle cx="212" cy="58" r="13" stroke="#c9963b" stroke-opacity="0.62" stroke-width="3.2"/>
    <circle cx="212" cy="58" r="13" stroke="url(#{$leadGrad})" stroke-width="1.4"/>
  </g>
  <circle cx="212" cy="58" r="21" stroke="url(#{$leadGrad})" stroke-width="2.2"/>
  <circle cx="212" cy="58" r="6" fill="#5c7d73" fill-opacity="0.64" stroke="url(#{$leadGrad})" stroke-width="2"/>
  <circle cx="212" cy="58" r="2.5" fill="#fffaf0" fill-opacity="0.6"/>
</svg>
SVG;
};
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
  <link href="https://fonts.googleapis.com/css2?family=Cinzel+Decorative:wght@700;900&family=Cinzel:wght@500;600;700&family=Lora:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=20261222q">
  <link rel="stylesheet" href="<?= e(url('assets/css/emuseum-enhancements.css')) ?>?v=20261223a">
  <script src="<?= e(url('assets/dist/liquid-ui.js')) ?>?v=20261222p" defer></script>
</head>
<body class="situs-publik">
<a class="skip-link" href="#konten">Lewati ke konten utama</a>

<div id="react-navbar-root" data-props="<?= e($navPayload) ?>">
  <aside id="nav-kanan-rail" class="an-right-nav" aria-label="Navigasi utama">
    <a class="an-right-nav__brand" href="<?= e(url('index.php')) ?>">
      <span class="an-right-nav__crest" aria-hidden="true">
        <svg viewBox="0 0 40 40" width="32" height="32">
          <path d="M20 4 C10 4 6 14 8 22 C10 30 16 34 20 36 C24 34 30 30 32 22 C34 14 30 4 20 4 Z" fill="none" stroke="currentColor" stroke-width="2" />
          <path d="M14 24 C18 20 20 26 24 20 C26 17 28 16 30 17" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
        </svg>
      </span>
      <span class="an-right-nav__title"><?= e(SITE_NAME) ?></span>
    </a>
    <p class="an-right-nav__desc">Museum wayang gaya Banyumasan dan wahana tur virtual 360 derajat.</p>
    <nav class="an-right-nav__menu" aria-label="Menu situs">
      <ul>
        <?php foreach ($menuUtama as $kunci => [$jalur, $label]): ?>
          <li>
            <a class="an-nav-link<?= $kunci === $halamanAktif ? ' is-active' : '' ?>"
               href="<?= e(url($jalur)) ?>"<?= $kunci === $halamanAktif ? ' aria-current="page"' : '' ?>>
              <?= e($label) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="an-right-nav__footer">
      <p class="an-right-nav__meta-label">Pengelola</p>
      <a class="an-right-nav__admin" href="<?= e(url('admin/login.php')) ?>">Masuk pengelola</a>
    </div>
  </aside>
</div>

<div class="situs-kanvas">
  <div class="an-poster-shell">
    <!-- Top Symmetrical Art Nouveau Arch Frame -->
    <div class="an-frame-top" aria-hidden="true">
      <div class="an-frame-corner an-frame-corner--tl"><?= $renderSudutAtas('tl') ?></div>
      <div class="an-frame-arch-span">
        <svg viewBox="0 0 800 200" preserveAspectRatio="none" fill="none">
          <!-- Outer translucent sage-slate spandrel above the central arch -->
          <rect width="800" height="200" fill="#73827b" fill-opacity="0.42"/>
          <!-- Top mosaic border continuing seamlessly from both corners (open ends) -->
          <rect x="0" y="4" width="800" height="16" fill="#c9963b" fill-opacity="0.52"/>
          <path d="M0 4 H800 M0 20 H800" stroke="#2c221b" stroke-width="2.2"/>
          <g fill="#73827b" fill-opacity="0.4" stroke="#2c221b" stroke-width="1.4">
            <rect x="24" y="7" width="24" height="10" rx="2"/>
            <rect x="74" y="7" width="24" height="10" rx="2"/>
            <rect x="124" y="7" width="24" height="10" rx="2"/>
            <rect x="174" y="7" width="24" height="10" rx="2"/>
            <rect x="224" y="7" width="24" height="10" rx="2"/>
            <rect x="274" y="7" width="24" height="10" rx="2"/>
            <rect x="324" y="7" width="24" height="10" rx="2"/>
            <rect x="374" y="7" width="52" height="10" rx="3" fill="#5c7d73" fill-opacity="0.58"/>
            <rect x="452" y="7" width="24" height="10" rx="2"/>
            <rect x="502" y="7" width="24" height="10" rx="2"/>
            <rect x="552" y="7" width="24" height="10" rx="2"/>
            <rect x="602" y="7" width="24" height="10" rx="2"/>
            <rect x="652" y="7" width="24" height="10" rx="2"/>
            <rect x="702" y="7" width="24" height="10" rx="2"/>
            <rect x="752" y="7" width="24" height="10" rx="2"/>
          </g>
          <!-- Parchment lunette interior below the sweeping arch (starts at y=108 matching corners) -->
          <path d="M0 200 V108 C160 108, 250 38, 400 38 C550 38, 640 108, 800 108 V200 Z" fill="#f3ecdc"/>
          <!-- Sweeping Mucha arch bands (translucent stained glass) -->
          <path d="M0 98 C160 98, 250 28, 400 28 C550 28, 640 98, 800 98" stroke="#c9963b" stroke-opacity="0.65" stroke-width="3.5"/>
          <path d="M0 108 C160 108, 250 38, 400 38 C550 38, 640 108, 800 108" stroke="#5c7d73" stroke-opacity="0.56" stroke-width="12"/>
          <path d="M0 108 C160 108, 250 38, 400 38 C550 38, 640 108, 800 108" stroke="#2c221b" stroke-width="2.4"/>
          <path d="M0 116 C160 116, 250 46, 400 46 C550 46, 640 116, 800 116" stroke="#2c221b" stroke-width="2"/>
        </svg>
        <svg class="an-crown-jewel" viewBox="0 0 120 44" fill="none">
          <path d="M12 22 C34 8, 48 10, 60 22 C72 10, 86 8, 108 22 C86 34, 72 32, 60 22 C48 32, 34 34, 12 22 Z" fill="#c9963b" fill-opacity="0.65" stroke="#2c221b" stroke-width="2.2"/>
          <circle cx="60" cy="22" r="11" fill="#fffaf0" fill-opacity="0.6" stroke="#2c221b" stroke-width="2.2"/>
          <circle cx="60" cy="22" r="4.5" fill="#245752" fill-opacity="0.68"/>
        </svg>
      </div>
      <div class="an-frame-corner an-frame-corner--tr"><?= $renderSudutAtas('tr') ?></div>
    </div>

    <!-- Middle Row: Left Stained-Glass Pillar | Reading Canvas | Right Stained-Glass Pillar -->
    <div class="an-frame-body">
      <div class="an-pillar an-pillar--left" aria-hidden="true"></div>
      <div class="an-canvas-inner">
