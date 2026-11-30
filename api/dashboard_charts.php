<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/DashboardModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN], true);

$period = (string) ($_GET['period'] ?? '7d');
if (!in_array($period, ['7d', '30d', '6m', '12m'], true)) {
    $period = '7d';
}

json_response([
    'ok' => true,
    'series' => DashboardModel::getPeriodSeries($period),
    'status_distribution' => DashboardModel::getStatusDistribution(),
]);
