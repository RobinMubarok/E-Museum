<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_wajib_masuk();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$data = [
    'judul' => '', 'jenis' => '', 'kategori' => '', 'deskripsi' => '',
    'karakteristik' => '', 'filosofi' => '', 'foto' => null, 'audio' => null, 'status' => 'aktif',
];

if ($id > 0) {
    $ada = db_baris('SELECT * FROM koleksi WHERE id = ?', 'i', [$id]);
    if (!$ada) {
        flash_set('gagal', 'Koleksi tidak ditemukan.');
        alihkan('admin/koleksi.php');
    }
    $data = $ada;
}

$galat = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $galat[] = 'Sesi formulir berakhir. Muat ulang halaman lalu simpan kembali.';
    }

    $input = [
        'judul' => mb_substr(trim((string)($_POST['judul'] ?? '')), 0, 200),
        'jenis' => mb_substr(trim((string)($_POST['jenis'] ?? '')), 0, 100),
        'kategori' => mb_substr(trim((string)($_POST['kategori'] ?? '')), 0, 100),
        'deskripsi' => trim((string)($_POST['deskripsi'] ?? '')),
        'karakteristik' => trim((string)($_POST['karakteristik'] ?? '')),
        'filosofi' => trim((string)($_POST['filosofi'] ?? '')),
        'status' => ($_POST['status'] ?? '') === 'arsip' ? 'arsip' : 'aktif',
    ];

    if ($input['judul'] === '') {
        $galat[] = 'Judul koleksi wajib diisi.';
    }

    $foto = $data['foto'];
    $audio = $data['audio'];

    if (!$galat && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $baru = unggah($_FILES['foto'], IZIN_GAMBAR, 'koleksi');
        if ($baru === null) {
            $galat[] = 'Foto tidak valid. Gunakan JPG, PNG, atau WebP, maksimal 10 MB.';
        } else {
            $fotoLama = $foto;
            $foto = $baru;
        }
    }
    if (!$galat && ($_FILES['audio']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $baru = unggah($_FILES['audio'], IZIN_AUDIO, 'audio');
        if ($baru === null) {
            $galat[] = 'Audio tidak valid. Gunakan MP3, OGG, WAV, atau M4A, maksimal 10 MB.';
        } else {
            $audioLama = $audio;
            $audio = $baru;
        }
    }

    if (!$galat) {
        $parameter = [
            $input['judul'], $input['jenis'], $input['kategori'], $input['deskripsi'],
            $input['karakteristik'], $input['filosofi'], $foto, $audio, $input['status'],
        ];
        if ($id > 0) {
            $ok = db_ubah(
                'UPDATE koleksi SET judul=?, jenis=?, kategori=?, deskripsi=?, karakteristik=?, filosofi=?, foto=?, audio=?, status=? WHERE id=?',
                'sssssssssi',
                [...$parameter, $id]
            );
        } else {
            $ok = db_ubah(
                'INSERT INTO koleksi (judul, jenis, kategori, deskripsi, karakteristik, filosofi, foto, audio, status) VALUES (?,?,?,?,?,?,?,?,?)',
                'sssssssss',
                $parameter
            );
        }
        if ($ok) {
            if (isset($fotoLama) && $fotoLama !== $foto) {
                hapus_berkas($fotoLama);
            }
            if (isset($audioLama) && $audioLama !== $audio) {
                hapus_berkas($audioLama);
            }
            flash_set('sukses', 'Koleksi berhasil disimpan.');
            alihkan('admin/koleksi.php');
        }
        $galat[] = 'Koleksi gagal disimpan. Silakan coba lagi.';
    }

    $data = array_merge($data, $input, ['foto' => $foto, 'audio' => $audio]);
}

$jenisSaran = db_all("SELECT DISTINCT jenis FROM koleksi WHERE jenis <> '' ORDER BY jenis");
$kategoriSaran = db_all("SELECT DISTINCT kategori FROM koleksi WHERE kategori <> '' ORDER BY kategori");

$aksiFormulir = url('admin/koleksi-form.php' . ($id > 0 ? '?id=' . $id : ''));
admin_mulai($id > 0 ? 'Edit Koleksi' : 'Tambah Koleksi', 'koleksi');
?>
<p><a href="<?= e(url('admin/koleksi.php')) ?>">Kembali ke daftar koleksi</a></p>

<?php if ($galat): ?>
  <div class="notif notif-gagal" role="alert">
    <ul style="margin:0;padding-left:20px"><?php foreach ($galat as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form class="formulir panel" method="post" action="<?= e($aksiFormulir) ?>" enctype="multipart/form-data" style="margin-top:16px">
  <?= csrf_isi() ?>
  <input type="hidden" name="id" value="<?= (int)$id ?>">

  <div class="baris">
    <label for="judul">Judul koleksi <span aria-hidden="true">*</span></label>
    <input type="text" id="judul" name="judul" required maxlength="200" value="<?= e($data['judul']) ?>">
  </div>

  <div class="baris-dua">
    <div class="baris">
      <label for="jenis">Jenis wayang</label>
      <input type="text" id="jenis" name="jenis" list="daftar-jenis" maxlength="100" value="<?= e($data['jenis']) ?>">
      <datalist id="daftar-jenis">
        <?php foreach ($jenisSaran as $j): ?><option value="<?= e($j['jenis']) ?>"></option><?php endforeach; ?>
      </datalist>
    </div>
    <div class="baris">
      <label for="kategori">Kategori koleksi</label>
      <input type="text" id="kategori" name="kategori" list="daftar-kategori" maxlength="100" value="<?= e($data['kategori']) ?>">
      <datalist id="daftar-kategori">
        <?php foreach ($kategoriSaran as $k): ?><option value="<?= e($k['kategori']) ?>"></option><?php endforeach; ?>
      </datalist>
    </div>
  </div>

  <div class="baris">
    <label for="deskripsi">Deskripsi</label>
    <textarea id="deskripsi" name="deskripsi" rows="5"><?= e($data['deskripsi']) ?></textarea>
  </div>
  <div class="baris">
    <label for="karakteristik">Karakteristik</label>
    <textarea id="karakteristik" name="karakteristik" rows="4"><?= e($data['karakteristik']) ?></textarea>
  </div>
  <div class="baris">
    <label for="filosofi">Filosofi dan sejarah</label>
    <textarea id="filosofi" name="filosofi" rows="5"><?= e($data['filosofi']) ?></textarea>
  </div>

  <div class="baris-dua">
    <div class="baris">
      <label for="foto">Foto</label>
      <?php if ($data['foto']): ?>
        <img src="<?= e(berkas_url($data['foto'])) ?>" width="240" height="180" alt="Foto saat ini" style="border-radius:8px;margin-bottom:8px;max-width:100%;height:auto">
      <?php endif; ?>
      <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      <small>Kosongkan jika tidak mengganti foto. JPG, PNG, atau WebP.</small>
    </div>
    <div class="baris">
      <label for="audio">Audio penjelasan</label>
      <?php if ($data['audio']): ?>
        <audio controls preload="metadata" src="<?= e(berkas_url($data['audio'])) ?>" style="width:100%;margin-bottom:8px"></audio>
      <?php endif; ?>
      <input type="file" id="audio" name="audio" accept="audio/mpeg,audio/ogg,audio/wav,audio/mp4">
      <small>Kosongkan jika tidak mengganti audio. MP3, OGG, WAV, atau M4A.</small>
    </div>
  </div>

  <div class="baris">
    <label for="status">Status tampil</label>
    <select id="status" name="status">
      <option value="aktif"<?= $data['status'] === 'aktif' ? ' selected' : '' ?>>Aktif (tampil di situs)</option>
      <option value="arsip"<?= $data['status'] === 'arsip' ? ' selected' : '' ?>>Arsip (disembunyikan)</option>
    </select>
  </div>

  <button type="submit" class="tombol-padat">Simpan koleksi</button>
</form>
<?php admin_selesai(); ?>
