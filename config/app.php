<?php
declare(strict_types=1);

/**
 * Konfigurasi utama aplikasi.
 * Mendeteksi BASE_URL secara otomatis agar berjalan mulus di sub-folder XAMPP maupun VirtualHost.
 */

date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SIMPATI — Sistem Peminjaman Alat');
define('APP_SHORT_NAME', 'SIMPATI');
define('APP_TAGLINE', 'Sistem Informasi Peminjaman & Pengembalian Alat');
define('APP_ROOT', dirname(__DIR__));
define('STORAGE_PATH', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
define('LOW_STOCK_THRESHOLD', 5);
define('DENDA_PER_HARI', 2000);
define('MAX_PINJAM_AKTIF', 3);

if (!defined('BASE_URL')) {
    $baseUrl = '';
    if (PHP_SAPI !== 'cli' && isset($_SERVER['DOCUMENT_ROOT'], $_SERVER['SCRIPT_FILENAME'])) {
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: '');
        $appRoot = str_replace('\\', '/', realpath(APP_ROOT) ?: '');
        if ($docRoot !== '' && $appRoot !== '' && str_starts_with(strtolower($appRoot), strtolower($docRoot))) {
            $relative = substr($appRoot, strlen($docRoot));
            $baseUrl = rtrim($relative, '/');
        }
    }
    define('BASE_URL', $baseUrl);
}
