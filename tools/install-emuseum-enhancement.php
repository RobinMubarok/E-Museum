<?php
declare(strict_types=1);

/*
 * Jalankan sekali dari terminal Laragon setelah isi ZIP digabung ke root E-Museum:
 * php tools/install-emuseum-enhancement.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Installer hanya boleh dijalankan dari terminal.\n");
}

$rootInput = $argv[1] ?? dirname(__DIR__);
$root = realpath($rootInput);
if ($root === false || !is_dir($root)) {
    fwrite(STDERR, "Folder project tidak ditemukan: {$rootInput}\n");
    exit(1);
}

$required = [
    'includes/header.php',
    'tour.php',
    'admin/tour.php',
    'assets/css/emuseum-enhancements.css',
    'assets/js/panorama-360.js',
    'assets/images/logo-emuseum.png',
    'assets/images/museum-wayang-360.jpg',
];
foreach ($required as $relative) {
    if (!is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
        fwrite(STDERR, "File wajib tidak ditemukan: {$relative}\nPastikan ZIP diekstrak/merge ke folder project E-Museum.\n");
        exit(1);
    }
}

$read = static function (string $relative) use ($root): string {
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $content = file_get_contents($path);
    if ($content === false) throw new RuntimeException("Gagal membaca {$relative}");
    return $content;
};
$write = static function (string $relative, string $content) use ($root): void {
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    if (file_put_contents($path, $content) === false) throw new RuntimeException("Gagal menulis {$relative}");
};
$backup = static function (string $relative) use ($root): void {
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    $backupPath = $path . '.bak-emuseum-20261223';
    if (!file_exists($backupPath) && !copy($path, $backupPath)) {
        throw new RuntimeException("Gagal membuat backup {$relative}");
    }
};

try {
    $header = $read('includes/header.php');
    $tour = $read('tour.php');
    $adminTour = $read('admin/tour.php');
    $changeHeader = false;
    $changeTour = false;
    $changeAdmin = false;

    if (strpos($header, 'assets/css/emuseum-enhancements.css') === false) {
        $pattern = '/<link\s+rel=["\']stylesheet["\']\s+href=["\'][^"]*assets\/css\/style\.css[^"]*["\']\s*\/?>/i';
        $updated = preg_replace_callback($pattern, static function (array $m): string {
            return $m[0] . "\n  <link rel=\"stylesheet\" href=\"<?= e(url('assets/css/emuseum-enhancements.css')) ?>?v=20261223a\">";
        }, $header, 1, $count);
        if ($count !== 1 || !is_string($updated)) {
            throw new RuntimeException('Lokasi pemanggilan assets/css/style.css pada includes/header.php tidak dikenali. Tidak ada file yang diubah.');
        }
        $header = $updated;
        $changeHeader = true;
    }

    if (strpos($tour, 'data-panorama-360=') === false) {
        $updated = str_replace('data-react-pano=', 'data-panorama-360=', $tour, $count);
        if ($count !== 1) {
            throw new RuntimeException('Penanda data-react-pano pada tour.php tidak ditemukan tepat satu kali. Tidak ada file yang diubah.');
        }
        $tour = $updated;
        $changeTour = true;
    }

    if (strpos($tour, 'data-pano-360-viewport') === false) {
        $updated = str_replace('class="pano-viewport" data-pano tabindex=', 'class="pano-viewport" data-pano-360-viewport tabindex=', $tour, $count);
        if ($count !== 1) {
            throw new RuntimeException('Penanda data-pano pada tour.php tidak ditemukan tepat satu kali. Tidak ada file yang diubah.');
        }
        $tour = $updated;
        $changeTour = true;
    }

    if (strpos($tour, 'assets/js/panorama-360.js') === false) {
        $needle = "<?php require __DIR__ . '/includes/footer.php'; ?>";
        $insert = "<script src=\"<?= e(url('assets/js/panorama-360.js')) ?>?v=20261223a\" defer></script>\n" . $needle;
        $updated = str_replace($needle, $insert, $tour, $count);
        if ($count !== 1) {
            throw new RuntimeException('Titik penyisipan script pada tour.php tidak ditemukan tepat satu kali. Tidak ada file yang diubah.');
        }
        $tour = $updated;
        $changeTour = true;
    }

    $oldHelp = 'Panorama selebar dua layar. Posisi 0 sampai 50% adalah area yang terlihat saat tur dibuka.';
    $newHelp = 'Untuk panorama 360°, X adalah posisi melingkar (0–100% mengelilingi ruangan), sedangkan Y adalah elevasi (0% atas, 50% sejajar mata, 100% bawah).';
    if (strpos($adminTour, $oldHelp) !== false) {
        $adminTour = str_replace($oldHelp, $newHelp, $adminTour);
        $changeAdmin = true;
    }

    if ($changeHeader) $backup('includes/header.php');
    if ($changeTour) $backup('tour.php');
    if ($changeAdmin) $backup('admin/tour.php');
    if ($changeHeader) $write('includes/header.php', $header);
    if ($changeTour) $write('tour.php', $tour);
    if ($changeAdmin) $write('admin/tour.php', $adminTour);

    echo "Pemasangan enhancement selesai.\n";
    echo "- Logo baru dimuat melalui assets/css/emuseum-enhancements.css.\n";
    echo "- Virtual Tour memakai viewer 360° WebGL pada tour.php.\n";
    echo "- Koordinat hotspot dijelaskan sebagai bujur/elevasi 360°.\n";
    echo "- Backup file asli dibuat dengan akhiran .bak-emuseum-20261223.\n";
    echo "\nLangkah berikutnya: login admin > Virtual Tour > pilih scene yang sesuai > unggah assets/images/museum-wayang-360.jpg.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Pemasangan gagal: " . $e->getMessage() . "\n");
    exit(1);
}
