<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/** Koneksi tunggal per permintaan. */
function db(): mysqli
{
    static $koneksi = null;
    if ($koneksi === null) {
        try {
            $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $koneksi->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('Koneksi database gagal: ' . $e->getMessage());
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "Koneksi database gagal. Periksa config/config.php.\n");
                exit(1);
            }
            http_response_code(503);
            $detail = MODE_DEBUG ? '<p><strong>Detail (mode debug):</strong> ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p><p>Periksa DB_HOST, DB_USER, DB_PASS, dan DB_NAME di config/config.php. Pastikan database sudah diimpor dari database.sql.</p>' : '';
            echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Layanan belum tersedia</title>'
                . '<body><p>Layanan belum tersedia. Silakan coba beberapa saat lagi.</p>' . $detail . '</body></html>';
            exit;
        }
    }
    return $koneksi;
}

function db_stmt(string $sql, string $tipe = '', array $param = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    if ($tipe !== '') {
        $stmt->bind_param($tipe, ...$param);
    }
    $stmt->execute();
    return $stmt;
}

/** Mengambil banyak baris. Jika gagal, mengembalikan array kosong dan menandai status error. */
function db_all(string $sql, string $tipe = '', array $param = []): array
{
    try {
        return db_stmt($sql, $tipe, $param)->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        error_log('SQL gagal: ' . $e->getMessage());
        $GLOBALS['db_gagal'] = true;
        return [];
    }
}

function db_baris(string $sql, string $tipe = '', array $param = []): ?array
{
    return db_all($sql, $tipe, $param)[0] ?? null;
}

/** Perintah tulis (INSERT, UPDATE, DELETE). Mengembalikan true jika berhasil. */
function db_ubah(string $sql, string $tipe = '', array $param = []): bool
{
    try {
        db_stmt($sql, $tipe, $param);
        return true;
    } catch (mysqli_sql_exception $e) {
        error_log('SQL ubah gagal: ' . $e->getMessage());
        return false;
    }
}

function db_error(): bool
{
    return !empty($GLOBALS['db_gagal']);
}
