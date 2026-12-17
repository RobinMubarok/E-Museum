<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';

if (!empty($_SESSION['admin_id'])) {
    alihkan('admin/index.php');
}

$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $galat = 'Sesi formulir sudah berakhir. Muat ulang halaman lalu coba lagi.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $sandi = (string)($_POST['sandi'] ?? '');
        $admin = $username !== '' ? db_baris('SELECT id, password_hash FROM admin WHERE username = ?', 's', [$username]) : null;

        if ($admin && password_verify($sandi, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            alihkan('admin/index.php');
        }
        $galat = db_error()
            ? 'Layanan belum tersedia. Silakan coba beberapa saat lagi.'
            : 'Username atau sandi tidak sesuai.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Masuk Pengelola | <?= e(SITE_NAME) ?></title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="admin">
<main id="konten" class="halaman-masuk">
  <section class="panel" aria-labelledby="judul-masuk">
    <h1 id="judul-masuk">Masuk Pengelola</h1>
    <p class="meta">Area ini khusus untuk pengelola museum.</p>

    <?php if ($galat !== ''): ?>
      <p class="notif notif-gagal" role="alert"><?= e($galat) ?></p>
    <?php endif; ?>

    <form class="formulir" method="post" action="<?= e(url('admin/login.php')) ?>" style="margin-top:16px">
      <?= csrf_isi() ?>
      <div class="baris">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" required autocomplete="username" maxlength="50">
      </div>
      <div class="baris">
        <label for="sandi">Sandi</label>
        <input type="password" id="sandi" name="sandi" required autocomplete="current-password">
      </div>
      <button type="submit" class="glass glass-utama">Masuk</button>
    </form>
    <p style="margin-top:16px"><a href="<?= e(url('index.php')) ?>">Kembali ke situs</a></p>
  </section>
</main>
<script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
