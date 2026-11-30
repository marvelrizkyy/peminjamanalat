<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

$id = (int) ($_GET['id'] ?? 0);
$tool = AlatModel::findById($id);
if (!$tool) {
    json_response(['ok' => false, 'message' => 'Alat tidak ditemukan.'], 404);
}

$recentLoans = AlatModel::recentLoansForTool($id, 5);
$units = AlatUnitModel::findByTool($id, 100);
$unitStats = AlatUnitModel::getStatsSummary($id);

json_response([
    'ok' => true,
    'tool' => $tool,
    'unit_stats' => $unitStats,
    'units' => $units,
    'recent_loans' => $recentLoans,
]);
