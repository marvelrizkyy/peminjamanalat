<?php
declare(strict_types=1);

/**
 * Bootstrap aplikasi: memuat konfigurasi, memulai sesi aman, serta helper dasar.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Csrf.php';
require_once __DIR__ . '/Flash.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/Middleware.php';
require_once __DIR__ . '/../helpers/format.php';
require_once __DIR__ . '/../helpers/icons.php';

Auth::startSecureSession();

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
