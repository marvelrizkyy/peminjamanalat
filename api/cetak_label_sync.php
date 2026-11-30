<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';
require_once __DIR__ . '/../services/LogService.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode permintaan tidak valid. Gunakan POST.'], 405);
}

$rawBody = file_get_contents('php://input');
$body = [];
if (is_string($rawBody) && trim($rawBody) !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $body = $decoded;
    }
}
if ($body === []) {
    $body = $_POST;
}

$submittedCsrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $body['csrf_token'] ?? $_POST['csrf_token'] ?? null;
if (!Csrf::verify(is_string($submittedCsrf) ? $submittedCsrf : null)) {
    json_response(['ok' => false, 'message' => 'Token keamanan CSRF tidak valid. Muat ulang halaman lalu coba lagi.'], 403);
}

$idAlat = (int) ($body['id_alat'] ?? 0);
$targetQty = (int) ($body['target_qty'] ?? 0);

if ($idAlat <= 0 || $targetQty < 1 || $targetQty > 200) {
    json_response([
        'ok' => false,
        'message' => 'Parameter id_alat atau jumlah unit tidak valid (rentang 1 sampai 200 unit).',
    ], 422);
}

$tool = AlatModel::findById($idAlat);
if ($tool === null) {
    json_response(['ok' => false, 'message' => 'Jenis alat tidak ditemukan di database.'], 404);
}

try {
    $existingUnits = AlatUnitModel::findActiveUnitsByTool($idAlat);
    $existingCount = count($existingUnits);
    $createdCount = 0;

    if ($targetQty > $existingCount) {
        $diff = $targetQty - $existingCount;
        $created = AlatUnitModel::createUnits(
            $idAlat,
            $diff,
            'baik',
            'Auto-generated dari halaman Cetak Label'
        );
        $createdCount = count($created);

        LogService::record(
            Auth::id(),
            'TAMBAH UNIT ALAT',
            sprintf(
                'Menambahkan %d unit otomatis untuk %s (%s) melalui halaman Cetak Label (total unit aktif: %d).',
                $createdCount,
                (string) $tool['nama_alat'],
                (string) $tool['kode_alat'],
                $existingCount + $createdCount
            )
        );
    }

    $activeUnits = AlatUnitModel::findActiveUnitsByTool($idAlat);
    $formattedUnits = [];
    foreach ($activeUnits as $unit) {
        $formattedUnits[] = [
            'id_unit' => (int) $unit['id_unit'],
            'id_alat' => (int) $unit['id_alat'],
            'barcode' => (string) $unit['barcode'],
            'kondisi_unit' => (string) $unit['kondisi_unit'],
            'status_unit' => (string) $unit['status_unit'],
            'kode_alat' => (string) $unit['kode_alat'],
            'nama_alat' => (string) $unit['nama_alat'],
            'nama_kategori' => (string) $unit['nama_kategori'],
        ];
    }

    json_response([
        'ok' => true,
        'id_alat' => $idAlat,
        'created_count' => $createdCount,
        'total_units' => count($formattedUnits),
        'units' => $formattedUnits,
        'message' => $createdCount > 0
            ? sprintf('%d kode unik baru berhasil dibuat & disimpan ke DB untuk %s.', $createdCount, (string) $tool['nama_alat'])
            : 'Jumlah unit di database sudah mencukupi.',
    ]);
} catch (Throwable $e) {
    json_response([
        'ok' => false,
        'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Gagal menyinkronkan jumlah unit alat ke database.',
    ], 422);
}
