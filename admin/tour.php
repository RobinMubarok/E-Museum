<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_wajib_masuk();

$tipeValid = ['info', 'koleksi', 'pindah'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('gagal', 'Sesi formulir berakhir. Silakan coba lagi.');
        alihkan('admin/tour.php');
    }

    $aksi = (string)($_POST['aksi'] ?? '');
    $sceneDipilih = (int)($_POST['scene_id'] ?? $_GET['scene'] ?? 0);

    if ($aksi === 'scene_simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $judul = mb_substr(trim((string)($_POST['judul'] ?? '')), 0, 150);
        $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
        $urutan = (int)($_POST['urutan'] ?? 0);
        $galat = '';

        if ($judul === '') {
            $galat = 'Nama area wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9-]{2,80}$/', $slug)) {
            $galat = 'Slug hanya boleh huruf kecil, angka, dan tanda hubung.';
        }

        $panorama = null;
        if ($galat === '' && ($_FILES['panorama']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $panorama = unggah($_FILES['panorama'], IZIN_GAMBAR, 'panorama');
            if ($panorama === null) {
                $galat = 'Panorama tidak valid. Gunakan JPG, PNG, atau WebP, maksimal 10 MB.';
            }
        }

        if ($galat === '') {
            if ($id > 0) {
                $lama = db_baris('SELECT panorama FROM scene WHERE id = ?', 'i', [$id]);
                if ($panorama !== null) {
                    $ok = db_ubah('UPDATE scene SET judul=?, slug=?, urutan=?, panorama=? WHERE id=?', 'ssisi', [$judul, $slug, $urutan, $panorama, $id]);
                } else {
                    $ok = db_ubah('UPDATE scene SET judul=?, slug=?, urutan=? WHERE id=?', 'ssii', [$judul, $slug, $urutan, $id]);
                }
                if ($ok && $panorama !== null && $lama) {
                    hapus_berkas($lama['panorama']);
                }
            } else {
                $ok = db_ubah('INSERT INTO scene (judul, slug, urutan, panorama) VALUES (?,?,?,?)', 'ssis', [$judul, $slug, $urutan, $panorama]);
                $sceneDipilih = $ok ? (int)db()->insert_id : 0;
            }
            flash_set($ok ? 'sukses' : 'gagal', $ok ? 'Area berhasil disimpan.' : 'Area gagal disimpan. Pastikan slug belum dipakai.');
        } else {
            flash_set('gagal', $galat);
        }
    } elseif ($aksi === 'scene_hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $lama = db_baris('SELECT panorama FROM scene WHERE id = ?', 'i', [$id]);
        if ($lama && db_ubah('DELETE FROM scene WHERE id = ?', 'i', [$id])) {
            hapus_berkas($lama['panorama']);
            $sceneDipilih = 0;
            flash_set('sukses', 'Area dan seluruh hotspotnya dihapus.');
        } else {
            flash_set('gagal', 'Area gagal dihapus.');
        }
    } elseif ($aksi === 'hotspot_simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $judul = mb_substr(trim((string)($_POST['judul'] ?? '')), 0, 150);
        $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));
        $tipe = in_array($_POST['tipe'] ?? '', $tipeValid, true) ? $_POST['tipe'] : 'info';
        $koleksiId = (int)($_POST['koleksi_id'] ?? 0) ?: null;
        $tujuanId = (int)($_POST['scene_tujuan_id'] ?? 0) ?: null;
        $posX = max(0.0, min(100.0, (float)($_POST['posisi_x'] ?? 50)));
        $posY = max(0.0, min(100.0, (float)($_POST['posisi_y'] ?? 50)));
        $galat = '';

        if ($judul === '' || $sceneDipilih <= 0) {
            $galat = 'Judul hotspot wajib diisi dan area harus dipilih.';
        }
        if ($tipe === 'koleksi' && $koleksiId === null) {
            $galat = 'Pilih koleksi terkait untuk tipe Koleksi.';
        }
        if ($tipe === 'pindah' && ($tujuanId === null || $tujuanId === $sceneDipilih)) {
            $galat = 'Pilih area tujuan yang berbeda untuk tipe Pindah area.';
        }
        if ($tipe !== 'koleksi') { $koleksiId = null; }
        if ($tipe !== 'pindah') { $tujuanId = null; }

        $audio = null;
        if ($galat === '' && ($_FILES['audio']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $audio = unggah($_FILES['audio'], IZIN_AUDIO, 'audio');
            if ($audio === null) {
                $galat = 'Audio pemandu tidak valid. Gunakan MP3, OGG, WAV, atau M4A.';
            }
        }

        if ($galat === '') {
            if ($id > 0) {
                $lama = db_baris('SELECT audio FROM hotspot WHERE id = ?', 'i', [$id]);
                $audioSimpan = $audio ?? ($lama['audio'] ?? null);
                $ok = db_ubah(
                    'UPDATE hotspot SET scene_id=?, judul=?, deskripsi=?, tipe=?, koleksi_id=?, scene_tujuan_id=?, posisi_x=?, posisi_y=?, audio=? WHERE id=?',
                    'isssiiddsi',
                    [$sceneDipilih, $judul, $deskripsi, $tipe, $koleksiId, $tujuanId, $posX, $posY, $audioSimpan, $id]
                );
                if ($ok && $audio !== null && $lama) {
                    hapus_berkas($lama['audio']);
                }
            } else {
                $ok = db_ubah(
                    'INSERT INTO hotspot (scene_id, judul, deskripsi, tipe, koleksi_id, scene_tujuan_id, posisi_x, posisi_y, audio) VALUES (?,?,?,?,?,?,?,?,?)',
                    'isssiidds',
                    [$sceneDipilih, $judul, $deskripsi, $tipe, $koleksiId, $tujuanId, $posX, $posY, $audio]
                );
            }
            flash_set($ok ? 'sukses' : 'gagal', $ok ? 'Hotspot berhasil disimpan.' : 'Hotspot gagal disimpan.');
        } else {
            flash_set('gagal', $galat);
        }
    } elseif ($aksi === 'hotspot_hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $lama = db_baris('SELECT audio FROM hotspot WHERE id = ?', 'i', [$id]);
        if ($lama && db_ubah('DELETE FROM hotspot WHERE id = ?', 'i', [$id])) {
            hapus_berkas($lama['audio']);
            flash_set('sukses', 'Hotspot dihapus.');
        } else {
            flash_set('gagal', 'Hotspot gagal dihapus.');
        }
    }

    alihkan('admin/tour.php' . ($sceneDipilih > 0 ? '?scene=' . $sceneDipilih : ''));
}

$semuaScene = db_all('SELECT * FROM scene ORDER BY urutan, id');
$sceneIdDipilih = (int)($_GET['scene'] ?? 0);
$sceneAktif = null;
foreach ($semuaScene as $s) {
    if ((int)$s['id'] === $sceneIdDipilih) {
        $sceneAktif = $s;
    }
}

$sceneEdit = null;
if (isset($_GET['edit_scene'])) {
    foreach ($semuaScene as $s) {
        if ((int)$s['id'] === (int)$_GET['edit_scene']) {
            $sceneEdit = $s;
        }
    }
}

$hotspotEdit = null;
$hotspots = $sceneAktif ? db_all('SELECT * FROM hotspot WHERE scene_id = ? ORDER BY id', 'i', [(int)$sceneAktif['id']]) : [];
if (isset($_GET['edit_hs'])) {
    foreach ($hotspots as $h) {
        if ((int)$h['id'] === (int)$_GET['edit_hs']) {
            $hotspotEdit = $h;
        }
    }
}

$semuaKoleksi = db_all('SELECT id, judul FROM koleksi ORDER BY judul');
$labelTipe = ['info' => 'Informasi', 'koleksi' => 'Koleksi terkait', 'pindah' => 'Pindah area'];

admin_mulai('Virtual Tour', 'tour');
?>
<section class="blok-admin" aria-labelledby="judul-area">
  <h2 id="judul-area">Area atau Scene</h2>

  <?php if ($semuaScene): ?>
    <div class="tabel-wrap">
      <table class="tabel">
        <caption class="sr-only">Daftar area virtual tour</caption>
        <thead><tr><th scope="col">Urutan</th><th scope="col">Nama</th><th scope="col">Slug</th><th scope="col">Panorama</th><th scope="col">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($semuaScene as $s): ?>
            <tr>
              <td><?= (int)$s['urutan'] ?></td>
              <td><?= e($s['judul']) ?></td>
              <td><?= e($s['slug']) ?></td>
              <td><?= $s['panorama'] ? 'Sudah diunggah' : '<span class="meta">Belum ada</span>' ?></td>
              <td>
                <div class="aksi-baris">
                  <a class="tombol-kecil" href="<?= e(url('admin/tour.php?scene=' . (int)$s['id'])) ?>">Kelola hotspot</a>
                  <a class="tombol-kecil" href="<?= e(url('admin/tour.php?edit_scene=' . (int)$s['id'])) ?>">Edit</a>
                  <form method="post" action="<?= e(url('admin/tour.php')) ?>" onsubmit="return confirm('Hapus area ini beserta seluruh hotspotnya?');">
                    <?= csrf_isi() ?>
                    <input type="hidden" name="aksi" value="scene_hapus">
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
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
    <p class="keadaan-kosong">Belum ada area. Tambahkan area pertama di bawah.</p>
  <?php endif; ?>

  <form class="formulir panel" method="post" action="<?= e(url('admin/tour.php')) ?>" enctype="multipart/form-data" style="margin-top:20px">
    <?= csrf_isi() ?>
    <input type="hidden" name="aksi" value="scene_simpan">
    <input type="hidden" name="id" value="<?= (int)($sceneEdit['id'] ?? 0) ?>">
    <h3><?= $sceneEdit ? 'Edit area' : 'Tambah area' ?></h3>
    <div class="baris-dua">
      <div class="baris">
        <label for="s-judul">Nama area</label>
        <input type="text" id="s-judul" name="judul" required maxlength="150" value="<?= e($sceneEdit['judul'] ?? '') ?>">
      </div>
      <div class="baris">
        <label for="s-slug">Slug (alamat)</label>
        <input type="text" id="s-slug" name="slug" required pattern="[a-z0-9-]{2,80}" maxlength="80" value="<?= e($sceneEdit['slug'] ?? '') ?>">
        <small>Contoh: area-pamer-4</small>
      </div>
    </div>
    <div class="baris-dua">
      <div class="baris">
        <label for="s-urutan">Urutan tampil</label>
        <input type="number" id="s-urutan" name="urutan" min="0" value="<?= (int)($sceneEdit['urutan'] ?? 0) ?>">
      </div>
      <div class="baris">
        <label for="s-pano">Panorama 360° (opsional)</label>
        <input type="file" id="s-pano" name="panorama" accept="image/jpeg,image/png,image/webp">
        <small>Gunakan gambar equirectangular 2:1 untuk hasil terbaik.</small>
      </div>
    </div>
    <button type="submit" class="tombol-padat"><?= $sceneEdit ? 'Simpan perubahan' : 'Tambah area' ?></button>
  </form>
</section>

<section class="blok-admin" aria-labelledby="judul-hotspot">
  <h2 id="judul-hotspot">Hotspot</h2>
  <?php if (!$sceneAktif): ?>
    <p class="keadaan-kosong">Pilih area terlebih dahulu dengan tombol Kelola hotspot di atas.</p>
  <?php else: ?>
    <p>Area terpilih: <strong><?= e($sceneAktif['judul']) ?></strong></p>

    <?php if ($hotspots): ?>
      <div class="tabel-wrap">
        <table class="tabel">
          <caption class="sr-only">Hotspot pada area terpilih</caption>
          <thead><tr><th scope="col">Judul</th><th scope="col">Tipe</th><th scope="col">Posisi (x, y)</th><th scope="col">Audio</th><th scope="col">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($hotspots as $h): ?>
              <tr>
                <td><?= e($h['judul']) ?></td>
                <td><?= e($labelTipe[$h['tipe']] ?? $h['tipe']) ?></td>
                <td><?= e((string)$h['posisi_x']) ?>%, <?= e((string)$h['posisi_y']) ?>%</td>
                <td><?= $h['audio'] ? 'Ada' : '<span class="meta">Belum ada</span>' ?></td>
                <td>
                  <div class="aksi-baris">
                    <a class="tombol-kecil" href="<?= e(url('admin/tour.php?scene=' . (int)$sceneAktif['id'] . '&edit_hs=' . (int)$h['id'])) ?>">Edit</a>
                    <form method="post" action="<?= e(url('admin/tour.php?scene=' . (int)$sceneAktif['id'])) ?>" onsubmit="return confirm('Hapus hotspot ini?');">
                      <?= csrf_isi() ?>
                      <input type="hidden" name="aksi" value="hotspot_hapus">
                      <input type="hidden" name="id" value="<?= (int)$h['id'] ?>">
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
      <p class="keadaan-kosong">Belum ada hotspot di area ini.</p>
    <?php endif; ?>

    <form class="formulir panel" method="post" action="<?= e(url('admin/tour.php?scene=' . (int)$sceneAktif['id'])) ?>" enctype="multipart/form-data" style="margin-top:20px">
      <?= csrf_isi() ?>
      <input type="hidden" name="aksi" value="hotspot_simpan">
      <input type="hidden" name="scene_id" value="<?= (int)$sceneAktif['id'] ?>">
      <input type="hidden" name="id" value="<?= (int)($hotspotEdit['id'] ?? 0) ?>">
      <h3><?= $hotspotEdit ? 'Edit hotspot' : 'Tambah hotspot' ?></h3>

      <div class="baris">
        <label for="h-judul">Judul</label>
        <input type="text" id="h-judul" name="judul" required maxlength="150" value="<?= e($hotspotEdit['judul'] ?? '') ?>">
      </div>
      <div class="baris">
        <label for="h-deskripsi">Deskripsi</label>
        <textarea id="h-deskripsi" name="deskripsi" rows="4"><?= e($hotspotEdit['deskripsi'] ?? '') ?></textarea>
      </div>

      <div class="baris-dua">
        <div class="baris">
          <label for="h-tipe">Tipe</label>
          <select id="h-tipe" name="tipe">
            <?php foreach ($labelTipe as $kunci => $label): ?>
              <option value="<?= e($kunci) ?>"<?= ($hotspotEdit['tipe'] ?? 'info') === $kunci ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="baris">
          <label for="h-koleksi">Koleksi terkait (untuk tipe Koleksi)</label>
          <select id="h-koleksi" name="koleksi_id">
            <option value="">Tidak ada</option>
            <?php foreach ($semuaKoleksi as $k): ?>
              <option value="<?= (int)$k['id'] ?>"<?= (int)($hotspotEdit['koleksi_id'] ?? 0) === (int)$k['id'] ? ' selected' : '' ?>><?= e($k['judul']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="baris-dua">
        <div class="baris">
          <label for="h-tujuan">Area tujuan (untuk tipe Pindah area)</label>
          <select id="h-tujuan" name="scene_tujuan_id">
            <option value="">Tidak ada</option>
            <?php foreach ($semuaScene as $s): ?>
              <option value="<?= (int)$s['id'] ?>"<?= (int)($hotspotEdit['scene_tujuan_id'] ?? 0) === (int)$s['id'] ? ' selected' : '' ?>><?= e($s['judul']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="baris">
          <label for="h-audio">Audio pemandu (opsional)</label>
          <input type="file" id="h-audio" name="audio" accept="audio/mpeg,audio/ogg,audio/wav,audio/mp4">
          <?php if (!empty($hotspotEdit['audio'])): ?><small>Sudah ada audio. Unggah berkas baru untuk menggantinya.</small><?php endif; ?>
        </div>
      </div>

      <div class="baris-dua">
        <div class="baris">
          <label for="h-x">Posisi horizontal (%)</label>
          <input type="number" id="h-x" name="posisi_x" min="0" max="100" step="0.01" value="<?= e((string)($hotspotEdit['posisi_x'] ?? 50)) ?>">
          <small>Untuk panorama 360°, X adalah posisi melingkar (0–100% mengelilingi ruangan), sedangkan Y adalah elevasi (0% atas, 50% sejajar mata, 100% bawah).</small>
        </div>
        <div class="baris">
          <label for="h-y">Posisi vertikal (%)</label>
          <input type="number" id="h-y" name="posisi_y" min="0" max="100" step="0.01" value="<?= e((string)($hotspotEdit['posisi_y'] ?? 50)) ?>">
        </div>
      </div>

      <button type="submit" class="tombol-padat">Simpan hotspot</button>
    </form>
  <?php endif; ?>
</section>
<?php admin_selesai(); ?>
