<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_PETUGAS], true);

$idPeminjaman = (int) ($_GET['id_peminjaman'] ?? 0);
if ($idPeminjaman <= 0) {
    json_response(['ok' => false, 'message' => 'Parameter id_peminjaman tidak valid.'], 400);
}

$loan = PeminjamanModel::findDetail($idPeminjaman);
if (!$loan) {
    json_response(['ok' => false, 'message' => 'Transaksi peminjaman tidak ditemukan.'], 404);
}

$units = PeminjamanModel::findLoanUnits($idPeminjaman);

json_response([
    'ok' => true,
    'loan' => [
        'id_peminjaman' => (int) $loan['id_peminjaman'],
        'peminjam' => (string) $loan['peminjam'],
        'kode_alat' => (string) $loan['kode_alat'],
        'nama_alat' => (string) $loan['nama_alat'],
        'jumlah' => (int) $loan['jumlah'],
        'tgl_pinjam' => (string) $loan['tgl_pinjam'],
        'tgl_kembali_rencana' => (string) $loan['tgl_kembali_rencana'],
        'status' => (string) $loan['status'],
    ],
    'units' => $units,
]);
