<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_wajib_masuk();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('gagal', 'Sesi formulir berakhir. Silakan coba lagi.');
        alihkan('admin/tiket.php');
    }
    $aksi = (string)($_POST['aksi'] ?? '');

    if ($aksi === 'pengaturan') {
        $gagal = false;
        foreach (array_keys(PENGATURAN_TIKET_KONTAK) as $kunci) {
            $nilai = trim((string)($_POST[$kunci] ?? ''));
            if ($kunci === 'url_dolan' && $nilai !== '' && !preg_match('#^https?://#i', $nilai)) {
                flash_set('gagal', 'Tautan Dolan Banyumas harus diawali http:// atau https://.');
                alihkan('admin/tiket.php');
            }
            if ($kunci === 'email' && $nilai !== '' && !filter_var($nilai, FILTER_VALIDATE_EMAIL)) {
                flash_set('gagal', 'Format email tidak valid.');
                alihkan('admin/tiket.php');
            }
            if (!db_ubah('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', 'ss', [$kunci, $nilai])) {
                $gagal = true;
            }
        }
        flash_set($gagal ? 'gagal' : 'sukses', $gagal ? 'Sebagian pengaturan gagal disimpan.' : 'Pengaturan tiket dan kontak disimpan.');
    } elseif ($aksi === 'pesan_baca') {
        db_ubah('UPDATE pesan_kontak SET sudah_dibaca = 1 WHERE id = ?', 'i', [(int)($_POST['id'] ?? 0)]);
    } elseif ($aksi === 'pesan_hapus') {
        db_ubah('DELETE FROM pesan_kontak WHERE id = ?', 'i', [(int)($_POST['id'] ?? 0)]);
    }
    alihkan('admin/tiket.php');
}

$nilaiPengaturan = [];
foreach (db_all('SELECT kunci, nilai FROM pengaturan') as $baris) {
    $nilaiPengaturan[$baris['kunci']] = (string)$baris['nilai'];
}
$pesan = db_all('SELECT * FROM pesan_kontak ORDER BY dibuat DESC LIMIT 100');

admin_mulai('Tiket dan Kontak', 'tiket');
?>
<section class="blok-admin panel" aria-labelledby="j-pengaturan">
  <h2 id="j-pengaturan">Tiket, Tarif, dan Kontak</h2>
  <form class="formulir" method="post" action="<?= e(url('admin/tiket.php')) ?>">
    <?= csrf_isi() ?>
    <input type="hidden" name="aksi" value="pengaturan">

    <?php foreach (PENGATURAN_TIKET_KONTAK as $kunci => $label):
        $nilai = $nilaiPengaturan[$kunci] ?? '';
        $multi = in_array($kunci, ['tarif', 'jadwal', 'alamat'], true);
        $tipe = $kunci === 'email' ? 'email' : ($kunci === 'url_dolan' ? 'url' : 'text');
    ?>
      <div class="baris">
        <label for="p-<?= e($kunci) ?>"><?= e($label) ?></label>
        <?php if ($multi): ?>
          <textarea id="p-<?= e($kunci) ?>" name="<?= e($kunci) ?>" rows="4"><?= e($nilai) ?></textarea>
        <?php else: ?>
          <input type="<?= e($tipe) ?>" id="p-<?= e($kunci) ?>" name="<?= e($kunci) ?>" value="<?= e($nilai) ?>" maxlength="255">
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <button type="submit" class="tombol-padat">Simpan pengaturan</button>
  </form>
</section>

<section class="blok-admin" aria-labelledby="j-pesan">
  <h2 id="j-pesan">Pesan Masuk</h2>
  <?php if ($pesan): ?>
    <div class="tabel-wrap">
      <table class="tabel">
        <caption class="sr-only">Pesan dari formulir kontak</caption>
        <thead><tr><th scope="col">Waktu</th><th scope="col">Pengirim</th><th scope="col">Pesan</th><th scope="col">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($pesan as $p): ?>
            <tr>
              <td><?= e(date('d M Y H:i', strtotime((string)$p['dibuat']))) ?><?= $p['sudah_dibaca'] ? '' : ' <strong>(baru)</strong>' ?></td>
              <td><?= e($p['nama']) ?><br><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a></td>
              <td><?= nl2br(e($p['pesan'])) ?></td>
              <td>
                <div class="aksi-baris">
                  <?php if (!$p['sudah_dibaca']): ?>
                    <form method="post" action="<?= e(url('admin/tiket.php')) ?>">
                      <?= csrf_isi() ?>
                      <input type="hidden" name="aksi" value="pesan_baca">
                      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                      <button type="submit" class="tombol-kecil">Tandai dibaca</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= e(url('admin/tiket.php')) ?>" onsubmit="return confirm('Hapus pesan ini?');">
                    <?= csrf_isi() ?>
                    <input type="hidden" name="aksi" value="pesan_hapus">
                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                    <button type="submit" class="tombol-kecil">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p class="keadaan-kosong">Belum ada pesan masuk.</p>
  <?php endif; ?>
</section>
<?php admin_selesai(); ?>
