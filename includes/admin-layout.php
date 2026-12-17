<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function admin_mulai(string $judul, string $aktif): void
{
    admin_wajib_masuk();
    $menu = [
        'dashboard' => ['admin/index.php', 'Dashboard'],
        'info' => ['admin/info.php', 'Informasi Museum'],
        'koleksi' => ['admin/koleksi.php', 'Koleksi'],
        'tour' => ['admin/tour.php', 'Virtual Tour'],
        'tiket' => ['admin/tiket.php', 'Tiket dan Kontak'],
    ];
    $flash = flash_ambil();
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($judul) ?> | Admin</title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="admin">
<a class="skip-link" href="#konten-admin">Lewati ke konten</a>
<div class="admin-kerangka">
  <aside class="admin-sisi" aria-label="Menu admin">
    <p class="admin-brand">Admin Museum</p>
    <nav>
      <ul>
        <?php foreach ($menu as $kunci => [$jalur, $label]): ?>
          <li><a href="<?= e(url($jalur)) ?>"<?= $kunci === $aktif ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?= e(url('admin/logout.php')) ?>">Keluar</a></li>
      </ul>
    </nav>
  </aside>
  <main id="konten-admin" class="admin-utama">
    <h1><?= e($judul) ?></h1>
    <?php if ($flash): ?>
      <p class="notif notif-<?= e($flash['tipe']) ?>" role="status"><?= e($flash['pesan']) ?></p>
    <?php endif; ?>
<?php
}

function admin_selesai(): void
{
    ?>
  </main>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
<?php
}
