<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PengembalianModel.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_PETUGAS, Auth::ROLE_PEMINJAM], true);

$id = (int) ($_GET['id'] ?? 0);
$ret = PengembalianModel::findDetail($id);
if (!$ret) {
    json_response(['ok' => false, 'message' => 'Data pengembalian tidak ditemukan.'], 404);
}
if (Auth::role() === Auth::ROLE_PEMINJAM) {
    $parentLoan = PeminjamanModel::findDetail((int) $ret['id_peminjaman']);
    if (!$parentLoan || (int) $parentLoan['id_user'] !== (int) Auth::id()) {
        json_response(['ok' => false, 'message' => 'Anda tidak diizinkan melihat detail pengembalian milik pengguna lain.'], 403);
    }
}

$units = PengembalianModel::findReturnUnits($id);
if ($units === []) {
    $units = PeminjamanModel::findLoanUnits((int) $ret['id_peminjaman']);
}

json_response([
    'ok' => true,
    'pengembalian' => $ret,
    'units' => $units,
]);
