<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin-layout.php';

admin_wajib_masuk();

$tipeValid = ['info', 'koleksi', 'pindah'];

function google_maps_location_from_url(string $url): ?array
{
    $patterns = [
        '/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',
        '/[?&](?:ll|q|query)=(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',
        '/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)',
    ];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $url, $match)) {
            return ['lat' => (float)$match[1], 'lng' => (float)$match[2]];
        }
    }
    return null;
}

function expand_google_maps_url(string $url): string
{
    if (!function_exists('curl_init')) return $url;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_USERAGENT => 'MuseumWayangLocationPicker/1.0',
    ]);
    curl_exec($ch);
    $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return is_string($effectiveUrl) && $effectiveUrl !== '' ? $effectiveUrl : $url;
}

if (($_POST['aksi'] ?? '') === 'lokasi_resolve') {
    header('Content-Type: application/json');
    if (!csrf_valid()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Sesi formulir berakhir.']);
        exit;
    }
    $url = trim((string)($_POST['gmaps_url'] ?? ''));
    $expandedUrl = expand_google_maps_url($url);
    $location = google_maps_location_from_url($expandedUrl);
    echo json_encode([
        'ok' => $location !== null,
        'lat' => $location['lat'] ?? null,
        'lng' => $location['lng'] ?? null,
        'expanded_url' => $expandedUrl,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash_set('gagal', 'Sesi formulir berakhir. Silakan coba lagi.');
        alihkan('admin/tour.php');
    }

    $aksi = (string)($_POST['aksi'] ?? '');
    $sceneDipilih = (int)($_POST['scene_id'] ?? $_GET['scene'] ?? 0);

    if ($aksi === 'lokasi_simpan') {
        $mapsUrl = trim((string)($_POST['gmaps_url'] ?? ''));
        $lat = trim((string)($_POST['gmaps_lat'] ?? ''));
        $lng = trim((string)($_POST['gmaps_lng'] ?? ''));
        $placeName = trim((string)($_POST['gmaps_place_name'] ?? ''));

        if ($mapsUrl === '' || !preg_match('#^https?://(?:[^./]+\.)*(?:google\.[^/]+|goo\.gl|g\.co)/#i', $mapsUrl)) {
            flash_set('gagal', 'Masukkan link Google Maps yang valid.');
            alihkan('admin/tour.php');
        }
        $location = google_maps_location_from_url($mapsUrl);
        if (!$location) {
            $expandedUrl = expand_google_maps_url($mapsUrl);
            $location = google_maps_location_from_url($expandedUrl);
        }
        if ($location) {
            $lat = (string)$location['lat'];
            $lng = (string)$location['lng'];
        }
        if (!is_numeric($lat) || !is_numeric($lng)) {
            flash_set('gagal', 'Tautan Google Maps tidak mengandung koordinat yang dapat dibaca.');
            alihkan('admin/tour.php');
        }
        if ((float)$lat < -90 || (float)$lat > 90 || (float)$lng < -180 || (float)$lng > 180) {
            flash_set('gagal', 'Koordinat lokasi tidak valid.');
            alihkan('admin/tour.php');
        }
        $gagal = false;
        foreach (
            [
                'gmaps_url' => $mapsUrl,
                'gmaps_lat' => (string)$lat,
                'gmaps_lng' => (string)$lng,
                'gmaps_place_name' => $placeName,
            ] as $kunci => $nilai
        ) {
            if (!db_ubah(
                'INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)',
                'ss',
                [$kunci, $nilai]
            )) {
                $gagal = true;
            }
        }
        flash_set(
            $gagal ? 'gagal' : 'sukses',
            $gagal ? 'Lokasi gagal disimpan.' : 'Lokasi berhasil disimpan.'
        );
    } elseif ($aksi === 'scene_simpan') {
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
$gmapsPlaceName = pengaturan('gmaps_place_name');
$gmapsUrl = pengaturan('gmaps_url');
$gmapsLat = pengaturan('gmaps_lat');
$gmapsLng = pengaturan('gmaps_lng');
$gmapsUrlJson = json_encode($gmapsUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$gmapsLatJson = json_encode($gmapsLat !== '' ? $gmapsLat : '-7.4241', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$gmapsLngJson = json_encode($gmapsLng !== '' ? $gmapsLng : '109.2409', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$gmapsPlaceNameJson = json_encode($gmapsPlaceName, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

admin_mulai('Virtual Tour', 'tour');
?>
<section class="blok-admin panel" aria-labelledby="judul-lokasi">
  <h2 id="judul-lokasi">Lokasi Google Maps</h2>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <style>
    #location-picker-form .location-link-row { display: flex; gap: 8px; align-items: center; }
    #location-picker-form .location-link-row input { flex: 1; min-width: 0; }
    .location-coordinate-details {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 10px;
      margin: 12px 0;
    }
    .location-coordinate-details div {
      border: 1px solid #d9d2c5;
      border-radius: 8px;
      padding: 9px 11px;
      background: rgba(255,255,255,.55);
    }
    .location-coordinate-details span { display: block; font-size: 12px; opacity: .75; }
    .location-coordinate-details strong { display: block; margin-top: 3px; word-break: break-word; }
    .location-summary-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
      margin-bottom: 14px;
    }
    .location-summary {
      border: 1px solid #d9d2c5;
      border-radius: 8px;
      padding: 11px 12px;
      background: rgba(255,255,255,.55);
    }
    .location-summary h3 { font-size: 14px; margin: 0 0 7px; }
    .location-summary p { margin: 3px 0; }
    #location-save-button:disabled { opacity: .55; cursor: not-allowed; }
    @media (max-width: 600px) { .location-coordinate-details { grid-template-columns: 1fr; } }
    @media (max-width: 700px) { .location-summary-grid { grid-template-columns: 1fr; } }
  </style>
  <form class="formulir" id="location-picker-form" method="post" action="<?= e(url('admin/tour.php')) ?>">
    <?= csrf_isi() ?>
    <input type="hidden" name="aksi" value="lokasi_simpan">
    <input type="hidden" id="gmaps-lat" name="gmaps_lat" value="<?= e($gmapsLat) ?>">
    <input type="hidden" id="gmaps-lng" name="gmaps_lng" value="<?= e($gmapsLng) ?>">
    <input type="hidden" id="gmaps-place-name" name="gmaps_place_name" value="<?= e($gmapsPlaceName) ?>">
    <input type="hidden" id="gmaps-preview-valid" value="0">
    <div class="location-summary-grid">
      <section class="location-summary" aria-labelledby="saved-location-title">
        <h3 id="saved-location-title">Lokasi tersimpan</h3>
        <p><strong><?= e($gmapsPlaceName ?: 'Belum ada lokasi') ?></strong></p>
        <p class="meta"><?= e(($gmapsLat ?: '-') . ' , ' . ($gmapsLng ?: '-')) ?></p>
      </section>
      <section class="location-summary" aria-labelledby="selected-location-title">
        <h3 id="selected-location-title">Lokasi terpilih</h3>
        <p><strong id="selected-location-name"><?= e($gmapsPlaceName ?: 'Belum dipilih') ?></strong></p>
        <p class="meta" id="selected-location-coordinate"><?= e(($gmapsLat ?: '-') . ' , ' . ($gmapsLng ?: '-')) ?></p>
      </section>
    </div>
    <div class="baris">
      <label for="gmaps-url">Link Google Maps</label>
      <div class="location-link-row">
        <input type="url" id="gmaps-url" name="gmaps_url" value="<?= e($gmapsUrl) ?>" placeholder="Tempel link Google Maps lokasi..." style="flex:1">
        <button type="button" id="location-preview-button" class="tombol-padat">Tampilkan</button>
      </div>
      <small>Koordinat dibaca dari link Google Maps, lalu lokasi ditampilkan melalui OpenStreetMap.</small>
    </div>
    <p id="location-link-status" class="meta"></p>
    <div id="location-picker" style="height:380px;width:100%;border-radius:8px;background:#ddd;margin-bottom:12px;"></div>
    <div class="location-coordinate-details" aria-live="polite">
      <div>
        <span>Nama tempat</span>
        <strong id="location-name-detail"><?= e($gmapsPlaceName ?: 'Belum dipilih') ?></strong>
      </div>
      <div>
        <span>Koordinat</span>
        <strong id="location-coordinate-detail"><?= e(($gmapsLat ?: '-') . ' , ' . ($gmapsLng ?: '-')) ?></strong>
      </div>
    </div>
    <p id="location-selection" class="meta" style="margin-bottom:12px"></p>
    <button type="submit" id="location-save-button" class="tombol-padat" disabled>Simpan lokasi</button>
  </form>
</section>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
  (() => {
    if (!window.L) return;
    const initialLat = Number(<?= $gmapsLatJson ?>);
    const initialLng = Number(<?= $gmapsLngJson ?>);
    const initialName = <?= $gmapsPlaceNameJson ?>;
    const latInput = document.getElementById('gmaps-lat');
    const lngInput = document.getElementById('gmaps-lng');
    const nameInput = document.getElementById('gmaps-place-name');
    const mapsUrlInput = document.getElementById('gmaps-url');
    const linkStatus = document.getElementById('location-link-status');
    const nameDetail = document.getElementById('location-name-detail');
    const coordinateDetail = document.getElementById('location-coordinate-detail');
    const selectionText = document.getElementById('location-selection');
    const selectedName = document.getElementById('selected-location-name');
    const selectedCoordinate = document.getElementById('selected-location-coordinate');
    const previewValid = document.getElementById('gmaps-preview-valid');
    const saveButton = document.getElementById('location-save-button');
    const savedUrl = <?= $gmapsUrlJson ?>;
    let validatedUrl = '';

    const setSaveState = (valid) => {
      previewValid.value = valid ? '1' : '0';
      saveButton.disabled = !valid;
    };

    const map = L.map('location-picker').setView([initialLat, initialLng], initialName ? 16 : 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    const marker = L.marker([initialLat, initialLng], { draggable: true }).addTo(map);

    const setLocation = (lat, lng, name) => {
      latInput.value = String(lat);
      lngInput.value = String(lng);
      if (name !== undefined) {
        nameInput.value = name;
      }
      nameDetail.textContent = nameInput.value || 'Belum ada nama';
      coordinateDetail.textContent = `${Number(lat).toFixed(7)}, ${Number(lng).toFixed(7)}`;
      selectedName.textContent = nameInput.value || 'Belum ada nama';
      selectedCoordinate.textContent = `${Number(lat).toFixed(7)} , ${Number(lng).toFixed(7)}`;
      selectionText.textContent = `Lokasi dipilih — Latitude: ${Number(lat).toFixed(7)} | Longitude: ${Number(lng).toFixed(7)}`;
    };
    setLocation(initialLat, initialLng, initialName);
    if (savedUrl && initialName && initialLat && initialLng) {
      validatedUrl = savedUrl;
      setSaveState(true);
    }

    const parseGoogleMapsUrl = (url) => {
      const patterns = [
        /@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/,
        /[?&](?:ll|q|query)=(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/,
        /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/
      ];
      for (const pattern of patterns) {
        const match = url.match(pattern);
        if (match) return { lat: Number(match[1]), lng: Number(match[2]) };
      }
      return null;
    };

    const nameFromGoogleUrl = (url) => {
      try {
        const parsed = new URL(url);
        const place = parsed.pathname.match(/\/place\/([^/]+)/);
        if (place) return decodeURIComponent(place[1].replace(/\+/g, ' '));
        const query = parsed.searchParams.get('query') || parsed.searchParams.get('q');
        if (query && !/^[-\d.,\s]+$/.test(query)) return query;
      } catch (error) {}
      return '';
    };

    const reverseGeocode = async (lat, lng) => {
      try {
        const response = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&lat=${encodeURIComponent(lat)}&lon=${encodeURIComponent(lng)}&accept-language=id`, {
          headers: { 'Accept': 'application/json' }
        });
        const result = await response.json();
        return result.display_name || nameFromGoogleUrl(mapsUrlInput.value) || 'Lokasi Google Maps';
      } catch (error) {
        return nameFromGoogleUrl(mapsUrlInput.value) || 'Lokasi Google Maps';
      }
    };

    document.getElementById('location-preview-button').addEventListener('click', async () => {
      const url = mapsUrlInput.value.trim();
      setSaveState(false);
      validatedUrl = '';
      linkStatus.textContent = 'Membaca link Google Maps...';
      let coordinates = parseGoogleMapsUrl(url);
      if (!coordinates && /(?:maps\.app\.goo\.gl|goo\.gl\/maps|g\.co\/)/i.test(url)) {
        const csrf = document.querySelector('#location-picker-form input[name="csrf"]')?.value || '';
        const formData = new FormData();
        formData.append('aksi', 'lokasi_resolve');
        formData.append('csrf', csrf);
        formData.append('gmaps_url', url);
        try {
          const response = await fetch(window.location.href, { method: 'POST', body: formData });
          const resolved = await response.json();
          if (resolved.ok) coordinates = { lat: Number(resolved.lat), lng: Number(resolved.lng) };
        } catch (error) {}
      }
      if (!coordinates) {
        linkStatus.textContent = 'Koordinat tidak ditemukan. Gunakan link yang memuat pin/lokasi. Link pendek maps.app.goo.gl perlu dibuka dan disalin sebagai link Google Maps panjang.';
        setSaveState(false);
        return;
      }
      if (coordinates.lat < -90 || coordinates.lat > 90 || coordinates.lng < -180 || coordinates.lng > 180) {
        linkStatus.textContent = 'Koordinat pada link Google Maps tidak valid.';
        setSaveState(false);
        return;
      }
      marker.setLatLng([coordinates.lat, coordinates.lng]);
      map.setView([coordinates.lat, coordinates.lng], 16);
      const name = await reverseGeocode(coordinates.lat, coordinates.lng);
      setLocation(coordinates.lat, coordinates.lng, name);
      validatedUrl = url;
      setSaveState(mapsUrlInput.value.trim() === validatedUrl);
      linkStatus.textContent = 'Lokasi berhasil dibaca.';
    });

    mapsUrlInput.addEventListener('input', () => {
      setSaveState(false);
      validatedUrl = '';
      linkStatus.textContent = 'Link berubah. Tekan Tampilkan lalu pastikan lokasi valid pada peta.';
    });
  })();
</script>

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
