<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_PETUGAS, Auth::ROLE_PEMINJAM], true);

$id = (int) ($_GET['id'] ?? 0);
$loan = PeminjamanModel::findDetail($id);
if (!$loan) {
    json_response(['ok' => false, 'message' => 'Transaksi peminjaman tidak ditemukan.'], 404);
}
if (Auth::role() === Auth::ROLE_PEMINJAM && (int) $loan['id_user'] !== (int) Auth::id()) {
    json_response(['ok' => false, 'message' => 'Anda tidak diizinkan melihat detail transaksi milik pengguna lain.'], 403);
}

$history = PeminjamanModel::historyLogs($id);
$units = PeminjamanModel::findLoanUnits($id);

json_response([
    'ok' => true,
    'loan' => $loan,
    'units' => $units,
    'history' => $history,
]);
