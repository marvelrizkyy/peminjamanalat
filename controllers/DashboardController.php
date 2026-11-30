<?php
declare(strict_types=1);

final class DashboardController
{
    public static function index(): void
    {
        $stats = DashboardModel::getSummaryCounts();
        $period = (string) ($_GET['period'] ?? '7d');
        if (!in_array($period, ['7d', '30d', '6m', '12m'], true)) {
            $period = '7d';
        }

        $periodSeries = DashboardModel::getPeriodSeries($period);
        $statusDist = DashboardModel::getStatusDistribution();
        $conditionSummary = DashboardModel::getConditionSummary();
        $recentLoans = DashboardModel::getRecentLoans(6);
        $recentActivities = DashboardModel::getRecentActivities(7);
        $lowStockTools = DashboardModel::getLowStockTools(6);

        render_admin_layout('admin/dashboard', [
            'pageTitle' => 'Dashboard Admin',
            'activeMenu' => 'dashboard',
            'breadcrumbs' => [['label' => 'Dashboard']],
            'pageScripts' => ['assets/js/charts.js'],
            'stats' => $stats,
            'period' => $period,
            'periodSeries' => $periodSeries,
            'statusDist' => $statusDist,
            'conditionSummary' => $conditionSummary,
            'recentLoans' => $recentLoans,
            'recentActivities' => $recentActivities,
            'lowStockTools' => $lowStockTools,
        ]);
    }
}
