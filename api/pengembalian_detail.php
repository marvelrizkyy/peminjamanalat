<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PengembalianModel.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

$id = (int) ($_GET['id'] ?? 0);
$ret = PengembalianModel::findDetail($id);
if (!$ret) {
    json_response(['ok' => false, 'message' => 'Data pengembalian tidak ditemukan.'], 404);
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
