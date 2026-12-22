<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e(?string $teks): string
{
    return htmlspecialchars((string)$teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alamat dasar situs. Dalam mode 'auto', dihitung dari lokasi proyek terhadap DOCUMENT_ROOT. */
function base_url(): string
{
    if (BASE_URL !== 'auto') {
        return rtrim(BASE_URL, '/');
    }
    static $dasar = null;
    if ($dasar === null) {
        $akar = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $proyek = realpath(__DIR__ . '/..');
        $dasar = '';
        if ($akar !== false && $proyek !== false) {
            $akar = rtrim(str_replace('\\', '/', $akar), '/');
            $proyek = rtrim(str_replace('\\', '/', $proyek), '/');
            if (str_starts_with(strtolower($proyek), strtolower($akar))) {
                $dasar = substr($proyek, strlen($akar));
            }
        }
    }
    return $dasar;
}

function url(string $jalur = ''): string
{
    return base_url() . '/' . ltrim($jalur, '/');
}

function berkas_url(?string $berkas): string
{
    return $berkas ? url('assets/uploads/' . $berkas) : '';
}

function alihkan(string $jalur): never
{
    header('Location: ' . url($jalur));
    exit;
}

/** Memecah teks biasa menjadi paragraf. Baris kosong menjadi pemisah. */
function paragraf(?string $teks): string
{
    $teks = trim((string)$teks);
    if ($teks === '') {
        return '';
    }
    $keluaran = '';
    foreach (preg_split("/\R\s*\R/", $teks) as $blok) {
        $keluaran .= '<p>' . nl2br(e(trim($blok))) . '</p>';
    }
    return $keluaran;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_isi(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals((string)$_SESSION['csrf'], (string)$_POST['csrf']);
}

function flash_set(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function flash_ambil(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function admin_wajib_masuk(): void
{
    if (empty($_SESSION['admin_id'])) {
        alihkan('admin/login.php');
    }
}

function pengaturan(string $kunci): string
{
    $baris = db_baris('SELECT nilai FROM pengaturan WHERE kunci = ?', 's', [$kunci]);
    return (string)($baris['nilai'] ?? '');
}

function info_museum(string $kunci): ?array
{
    return db_baris('SELECT * FROM info_museum WHERE kunci = ?', 's', [$kunci]);
}

/** Menyimpan berkas unggahan yang sudah divalidasi. Mengembalikan jalur relatif atau null. */
function unggah(array $berkas, array $izin, string $subdir): ?string
{
    if (($berkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($berkas['size'] ?? 0) > MAKS_UKURAN_BERKAS || !is_uploaded_file($berkas['tmp_name'])) {
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($berkas['tmp_name']);
    if (!isset($izin[$mime])) {
        return null;
    }
    $dir = UPLOAD_DIR . $subdir . '/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }
    $nama = bin2hex(random_bytes(12)) . '.' . $izin[$mime];
    if (!move_uploaded_file($berkas['tmp_name'], $dir . $nama)) {
        return null;
    }
    return $subdir . '/' . $nama;
}

function hapus_berkas(?string $berkas): void
{
    if (!$berkas) {
        return;
    }
    $lokasi = realpath(UPLOAD_DIR . $berkas);
    $akar = realpath(UPLOAD_DIR);
    if ($lokasi && $akar && str_starts_with($lokasi, $akar . DIRECTORY_SEPARATOR) && is_file($lokasi)) {
        unlink($lokasi);
    }
}

/** Pemutar audio dengan kontrol kaca cair (React LiquidAudioPlayer). Dipakai di halaman publik. */
function pemutar_audio(string $sumber, string $label): string
{
    $src = berkas_url($sumber);
    $propsJson = e(json_encode([
        'src' => $src,
        'label' => $label,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $srcAttr = e($src);
    $namaLabel = e($label);
    return <<<HTML
<div data-react-audio="{$propsJson}">
  <div class="pemutar" data-pemutar>
    <audio preload="metadata" src="{$srcAttr}" aria-label="{$namaLabel}"></audio>
    <button type="button" class="glass tombol-putar" aria-label="Putar audio {$namaLabel}">Putar</button>
    <div class="pemutar-tengah">
      <input type="range" class="geser geser-audio" min="0" max="100" step="0.1" value="0" aria-label="Posisi audio">
      <span class="waktu">0:00 / 0:00</span>
    </div>
    <label class="volume-label">Volume
      <input type="range" class="geser geser-volume" min="0" max="1" step="0.05" value="1">
    </label>
  </div>
</div>
HTML;
}

function kartu_koleksi(array $koleksi): string
{
    $judul = e($koleksi['judul']);
    $foto = $koleksi['foto']
        ? '<img src="' . e(berkas_url($koleksi['foto'])) . '" alt="Foto ' . $judul . '" width="600" height="400" loading="lazy">'
        : '<div class="foto-kosong" role="img" aria-label="Foto belum tersedia">Foto belum tersedia</div>';
    $meta = implode(' · ', array_filter([(string)$koleksi['jenis'], (string)$koleksi['kategori']]));
    $metaHtml = $meta !== '' ? '<p class="kartu-koleksi__meta">' . e($meta) . '</p>' : '';
    $tautan = e(url('koleksi-detail.php?id=' . (int)$koleksi['id']));
    return '<article class="kartu-koleksi">'
        . '<div class="kartu-koleksi__media">' . $foto . '</div>'
        . '<div class="isi-kartu">' . $metaHtml . '<h3>' . $judul . '</h3>'
        . '<a class="glass" href="' . $tautan . '">Lihat detail<span class="sr-only"> ' . $judul . '</span></a>'
        . '</div></article>';
}
