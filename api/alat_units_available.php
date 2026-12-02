<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_PETUGAS], true);

$idPeminjaman = (int) ($_GET['id_peminjaman'] ?? 0);
$idAlat = (int) ($_GET['id_alat'] ?? 0);
$requiredQty = 0;
$toolName = '';
$kodeAlat = '';

if ($idPeminjaman > 0) {
    $loan = PeminjamanModel::findDetail($idPeminjaman);
    if (!$loan) {
        json_response(['ok' => false, 'message' => 'Transaksi peminjaman tidak ditemukan.'], 404);
    }
    $idAlat = (int) $loan['id_alat'];
    $requiredQty = (int) $loan['jumlah'];
    $toolName = (string) $loan['nama_alat'];
    $kodeAlat = (string) $loan['kode_alat'];
}

if ($idAlat <= 0) {
    json_response(['ok' => false, 'message' => 'Parameter id_alat atau id_peminjaman diperlukan.'], 400);
}

$units = AlatUnitModel::findAvailableForTool($idAlat);

json_response([
    'ok' => true,
    'id_alat' => $idAlat,
    'kode_alat' => $kodeAlat,
    'nama_alat' => $toolName,
    'required_qty' => $requiredQty,
    'available_count' => count($units),
    'units' => $units,
]);
