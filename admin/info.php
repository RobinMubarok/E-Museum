<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_wajib_masuk();

$kunciValid = array_keys(BAGIAN_MUSEUM);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('gagal', 'Sesi formulir berakhir. Silakan coba lagi.');
        alihkan('admin/info.php');
    }

    $aksi = (string)($_POST['aksi'] ?? '');
    $kunci = (string)($_POST['kunci'] ?? '');

    if ($aksi === 'simpan' && in_array($kunci, $kunciValid, true)) {
        $isi = trim((string)($_POST['isi'] ?? ''));
        $ok = db_ubah('UPDATE info_museum SET isi = ? WHERE kunci = ?', 'ss', [$isi, $kunci]);
        flash_set($ok ? 'sukses' : 'gagal', $ok ? 'Informasi berhasil disimpan.' : 'Informasi gagal disimpan.');
    } elseif ($aksi === 'unggah' && in_array($kunci, $kunciValid, true)) {
        $berkas = unggah($_FILES['gambar'] ?? [], IZIN_GAMBAR, 'pendukung');
        if ($berkas !== null) {
            $keterangan = mb_substr(trim((string)($_POST['keterangan'] ?? '')), 0, 255);
            $ok = db_ubah('INSERT INTO gambar_pendukung (kunci, berkas, keterangan) VALUES (?, ?, ?)', 'sss', [$kunci, $berkas, $keterangan]);
            flash_set($ok ? 'sukses' : 'gagal', $ok ? 'Gambar pendukung ditambahkan.' : 'Gambar gagal disimpan.');
        } else {
            flash_set('gagal', 'Berkas tidak valid. Gunakan JPG, PNG, atau WebP, maksimal 10 MB.');
        }
    } elseif ($aksi === 'hapus_gambar') {
        $id = (int)($_POST['id'] ?? 0);
        $gambar = db_baris('SELECT berkas FROM gambar_pendukung WHERE id = ?', 'i', [$id]);
        if ($gambar && db_ubah('DELETE FROM gambar_pendukung WHERE id = ?', 'i', [$id])) {
            hapus_berkas($gambar['berkas']);
            flash_set('sukses', 'Gambar pendukung dihapus.');
        } else {
            flash_set('gagal', 'Gambar tidak ditemukan atau gagal dihapus.');
        }
    }
    alihkan('admin/info.php');
}

$infoPerKunci = [];
foreach (db_all('SELECT * FROM info_museum') as $baris) {
    $infoPerKunci[$baris['kunci']] = $baris;
}
$semuaGambar = db_all('SELECT * FROM gambar_pendukung ORDER BY kunci, urutan, id');

admin_mulai('Informasi Museum', 'info');
?>
<p class="meta">Teks memakai paragraf. Pisahkan paragraf dengan satu baris kosong. Baris dengan penanda [REAL DATA] perlu diganti dengan informasi resmi.</p>

<?php foreach (BAGIAN_MUSEUM as $kunci => $label):
    $info = $infoPerKunci[$kunci] ?? null;
    $gambarBagian = array_values(array_filter($semuaGambar, static fn($g) => $g['kunci'] === $kunci));
?>
  <section class="blok-admin panel" aria-labelledby="bagian-<?= e($kunci) ?>">
    <h2 id="bagian-<?= e($kunci) ?>"><?= e($label) ?></h2>

    <form class="formulir" method="post" action="<?= e(url('admin/info.php')) ?>">
      <?= csrf_isi() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="kunci" value="<?= e($kunci) ?>">
      <div class="baris">
        <label for="isi-<?= e($kunci) ?>">Isi</label>
        <textarea id="isi-<?= e($kunci) ?>" name="isi" rows="8"><?= e($info['isi'] ?? '') ?></textarea>
      </div>
      <button type="submit" class="tombol-padat">Simpan</button>
    </form>

    <h3 style="margin-top:28px">Gambar pendukung</h3>
    <?php if ($gambarBagian): ?>
      <ul class="blok-gambar">
        <?php foreach ($gambarBagian as $g): ?>
          <li>
            <img src="<?= e(berkas_url($g['berkas'])) ?>" width="800" height="600" loading="lazy" alt="<?= e($g['keterangan'] ?: 'Gambar pendukung') ?>">
            <p class="meta"><?= e($g['keterangan'] ?? '') ?></p>
            <form method="post" action="<?= e(url('admin/info.php')) ?>" onsubmit="return confirm('Hapus gambar ini?');">
              <?= csrf_isi() ?>
              <input type="hidden" name="aksi" value="hapus_gambar">
              <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
              <button type="submit" class="tombol-kecil">Hapus gambar</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="keadaan-kosong">Belum ada gambar pendukung untuk bagian ini.</p>
    <?php endif; ?>

    <form class="formulir" method="post" action="<?= e(url('admin/info.php')) ?>" enctype="multipart/form-data" style="margin-top:16px">
      <?= csrf_isi() ?>
      <input type="hidden" name="aksi" value="unggah">
      <input type="hidden" name="kunci" value="<?= e($kunci) ?>">
      <div class="baris-dua">
        <div class="baris">
          <label for="gambar-<?= e($kunci) ?>">Unggah gambar</label>
          <input type="file" id="gambar-<?= e($kunci) ?>" name="gambar" accept="image/jpeg,image/png,image/webp" required>
          <small>JPG, PNG, atau WebP, maksimal 10 MB.</small>
        </div>
        <div class="baris">
          <label for="ket-<?= e($kunci) ?>">Keterangan</label>
          <input type="text" id="ket-<?= e($kunci) ?>" name="keterangan" maxlength="255">
        </div>
      </div>
      <button type="submit" class="tombol-padat">Unggah</button>
    </form>
  </section>
<?php endforeach; ?>
<?php admin_selesai(); ?>
