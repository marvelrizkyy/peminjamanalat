<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

$filters = [
    'id_alat' => (int) ($_GET['id_alat'] ?? 0),
    'status_unit' => trim((string) ($_GET['status_unit'] ?? '')),
    'kondisi_unit' => trim((string) ($_GET['kondisi_unit'] ?? '')),
    'search' => trim((string) ($_GET['search'] ?? '')),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = min(200, max(5, (int) ($_GET['per_page'] ?? 50)));

$result = AlatUnitModel::paginate($filters, $page, $perPage);
$stats = AlatUnitModel::getStatsSummary($filters['id_alat'] > 0 ? $filters['id_alat'] : null);

json_response([
    'ok' => true,
    'stats' => $stats,
    'pagination' => [
        'total' => $result['total'],
        'page' => $result['page'],
        'per_page' => $result['per_page'],
        'total_pages' => $result['total_pages'],
    ],
    'units' => $result['items'],
]);
