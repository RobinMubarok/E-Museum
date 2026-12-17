<?php
declare(strict_types=1);

// Jalankan dari terminal: php tools/buat-admin.php <username> <sandi>
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan dari terminal.');
}

require __DIR__ . '/../includes/db.php';

$username = $argv[1] ?? '';
$sandi = $argv[2] ?? '';

if ($username === '' || strlen($sandi) < 8) {
    fwrite(STDERR, "Pemakaian: php tools/buat-admin.php <username> <sandi minimal 8 karakter>\n");
    exit(1);
}

$hash = password_hash($sandi, PASSWORD_DEFAULT);
$ok = db_ubah(
    'INSERT INTO admin (username, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)',
    'ss',
    [$username, $hash]
);

echo $ok ? "Admin '{$username}' siap digunakan.\n" : "Gagal membuat admin. Periksa koneksi database.\n";
exit($ok ? 0 : 1);
