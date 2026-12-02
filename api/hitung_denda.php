<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../services/PengembalianService.php';

Middleware::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_PETUGAS], true);

$idPeminjaman = (int) ($_GET['id_peminjaman'] ?? 0);
$tglKembali = trim((string) ($_GET['tgl_kembali'] ?? date('Y-m-d')));

$loan = PeminjamanModel::findDetail($idPeminjaman);
if (!$loan) {
    json_response(['ok' => false, 'message' => 'Transaksi peminjaman tidak ditemukan.'], 404);
}

$dt = DateTimeImmutable::createFromFormat('Y-m-d', $tglKembali);
if (!$dt || $dt->format('Y-m-d') !== $tglKembali) {
    json_response(['ok' => false, 'message' => 'Format tanggal pengembalian tidak valid.'], 422);
}

$calc = PengembalianService::calculatePreview(
    (string) $loan['tgl_kembali_rencana'],
    $tglKembali,
    (int) $loan['jumlah']
);

json_response([
    'ok' => true,
    'tgl_kembali_rencana' => $loan['tgl_kembali_rencana'],
    'jumlah' => (int) $loan['jumlah'],
    'hari_terlambat' => $calc['hari_terlambat'],
    'denda' => $calc['denda'],
    'denda_formatted' => format_rupiah($calc['denda']),
]);
