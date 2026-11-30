<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

$id = (int) ($_GET['id'] ?? 0);
$loan = PeminjamanModel::findDetail($id);
if (!$loan) {
    json_response(['ok' => false, 'message' => 'Transaksi peminjaman tidak ditemukan.'], 404);
}

$history = PeminjamanModel::historyLogs($id);
$units = PeminjamanModel::findLoanUnits($id);

json_response([
    'ok' => true,
    'loan' => $loan,
    'units' => $units,
    'history' => $history,
]);
