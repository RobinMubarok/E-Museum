<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$halamanAktif = 'kontak';
$judulHalaman = 'Kontak | ' . SITE_NAME;
$deskripsiHalaman = 'Hubungi pengelola Museum Wayang Banyumas.';

$galat = [];
$nilai = ['nama' => '', 'email' => '', 'pesan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kolom tersembunyi untuk menjebak bot. Jika terisi, permintaan diabaikan tanpa pesan.
    if (($_POST['alamat_situs'] ?? '') !== '') {
        alihkan('kontak.php?terkirim=1');
    }

    $nilai['nama'] = trim((string)($_POST['nama'] ?? ''));
    $nilai['email'] = trim((string)($_POST['email'] ?? ''));
    $nilai['pesan'] = trim((string)($_POST['pesan'] ?? ''));

    if (!csrf_valid()) {
        $galat[] = 'Sesi formulir sudah berakhir. Muat ulang halaman lalu kirim kembali.';
    }
    if ($nilai['nama'] === '' || mb_strlen($nilai['nama']) > 100) {
        $galat[] = 'Nama wajib diisi, maksimal 100 karakter.';
    }
    if (!filter_var($nilai['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($nilai['email']) > 150) {
        $galat[] = 'Alamat email tidak valid.';
    }
    $panjangPesan = mb_strlen($nilai['pesan']);
    if ($panjangPesan < 10 || $panjangPesan > 2000) {
        $galat[] = 'Pesan wajib diisi, antara 10 sampai 2000 karakter.';
    }

    if (!$galat) {
        $tersimpan = db_ubah(
            'INSERT INTO pesan_kontak (nama, email, pesan) VALUES (?, ?, ?)',
            'sss',
            [$nilai['nama'], $nilai['email'], $nilai['pesan']]
        );
        if ($tersimpan) {
            alihkan('kontak.php?terkirim=1');
        }
        $galat[] = 'Pesan belum dapat disimpan. Silakan coba beberapa saat lagi.';
    }
}

$alamat = pengaturan('alamat');
$telpUmum = pengaturan('telp_umum');
$email = pengaturan('email');

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="container">
  <p class="kicker">Hubungi Kami</p>
  <h1>Kontak</h1>

  <div class="tur-grid" style="grid-template-columns:1fr">
    <section class="panel" aria-labelledby="j-info">
      <h2 id="j-info">Informasi Kontak</h2>
      <?php if ($alamat !== ''): ?><p><strong>Alamat:</strong> <?= nl2br(e($alamat)) ?></p><?php endif; ?>
      <?php if ($telpUmum !== ''): ?><p><strong>Telepon:</strong> <?= e($telpUmum) ?></p><?php endif; ?>
      <?php if ($email !== ''): ?><p><strong>Email:</strong> <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
      <?php if ($alamat === '' && $telpUmum === '' && $email === ''): ?>
        <p class="keadaan-kosong">Informasi kontak belum diisi pengelola.</p>
      <?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="j-form">
      <h2 id="j-form">Kirim Pesan</h2>

      <?php if (isset($_GET['terkirim'])): ?>
        <p class="notif notif-sukses" role="status">Terima kasih. Pesan Anda sudah kami terima.</p>
      <?php endif; ?>

      <?php if ($galat): ?>
        <div class="notif notif-gagal" role="alert">
          <ul style="margin:0;padding-left:20px">
            <?php foreach ($galat as $pesanGalat): ?><li><?= e($pesanGalat) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form class="formulir" method="post" action="<?= e(url('kontak.php')) ?>" novalidate style="margin-top:16px">
        <?= csrf_isi() ?>
        <p style="position:absolute;left:-9999px" aria-hidden="true">
          <label>Jangan isi kolom ini <input type="text" name="alamat_situs" tabindex="-1" autocomplete="off"></label>
        </p>

        <div class="baris">
          <label for="nama">Nama</label>
          <input type="text" id="nama" name="nama" maxlength="100" required value="<?= e($nilai['nama']) ?>" autocomplete="name">
        </div>
        <div class="baris">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" maxlength="150" required value="<?= e($nilai['email']) ?>" autocomplete="email">
        </div>
        <div class="baris">
          <label for="pesan">Pesan</label>
          <textarea id="pesan" name="pesan" rows="6" maxlength="2000" required><?= e($nilai['pesan']) ?></textarea>
          <small>Minimal 10 karakter.</small>
        </div>
        <button type="submit" class="glass glass-utama">Kirim Pesan</button>
      </form>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
