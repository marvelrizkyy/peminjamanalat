<?php
declare(strict_types=1);

/**
 * Redirect kompatibilitas ke halaman terpadu Data Alat & Scan Barcode.
 */

require_once __DIR__ . '/../core/bootstrap.php';

Middleware::requireRole([Auth::ROLE_ADMIN]);

$code = trim((string) ($_GET['code'] ?? ''));
$target = 'admin/alat.php' . ($code !== '' ? '?code=' . urlencode($code) : '') . '#scanner-panel';
redirect($target);
