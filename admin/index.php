<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_mulai('Dashboard', 'dashboard');

$jumlah = static function (string $sql, string $tipe = '', array $param = []): ?int {
    $baris = db_baris($sql, $tipe, $param);
    return $baris === null ? null : (int)$baris['jumlah'];
};

$koleksiAktif = $jumlah("SELECT COUNT(*) AS jumlah FROM koleksi WHERE status = 'aktif'");
$koleksiArsip = $jumlah("SELECT COUNT(*) AS jumlah FROM koleksi WHERE status = 'arsip'");
$jumlahScene = $jumlah('SELECT COUNT(*) AS jumlah FROM scene');
$jumlahHotspot = $jumlah('SELECT COUNT(*) AS jumlah FROM hotspot');
$pesanBaru = $jumlah('SELECT COUNT(*) AS jumlah FROM pesan_kontak WHERE sudah_dibaca = 0');
$gagal = db_error();
?>
<?php if ($gagal): ?>
  <p class="notif notif-gagal" role="alert">Sebagian data belum dapat dimuat. Periksa koneksi database.</p>
<?php endif; ?>

<section class="blok-admin" aria-labelledby="ringkasan">
  <h2 id="ringkasan" class="sr-only">Ringkasan</h2>
  <div class="kartu-ringkas">
    <div class="panel"><p class="meta">Koleksi aktif</p><p class="angka"><?= (int)$koleksiAktif ?></p></div>
    <div class="panel"><p class="meta">Koleksi diarsipkan</p><p class="angka"><?= (int)$koleksiArsip ?></p></div>
    <div class="panel"><p class="meta">Scene virtual tour</p><p class="angka"><?= (int)$jumlahScene ?></p></div>
    <div class="panel"><p class="meta">Hotspot</p><p class="angka"><?= (int)$jumlahHotspot ?></p></div>
    <div class="panel"><p class="meta">Pesan belum dibaca</p><p class="angka"><?= (int)$pesanBaru ?></p></div>
  </div>
</section>

<section class="blok-admin" aria-labelledby="akses-cepat">
  <h2 id="akses-cepat">Akses Cepat</h2>
  <div class="aksi-baris">
    <a class="tombol-kecil" href="<?= e(url('admin/koleksi-form.php')) ?>">Tambah koleksi</a>
    <a class="tombol-kecil" href="<?= e(url('admin/info.php')) ?>">Ubah informasi museum</a>
    <a class="tombol-kecil" href="<?= e(url('admin/tour.php')) ?>">Kelola virtual tour</a>
    <a class="tombol-kecil" href="<?= e(url('admin/tiket.php')) ?>">Atur tiket dan kontak</a>
  </div>
</section>
<?php admin_selesai(); ?>
