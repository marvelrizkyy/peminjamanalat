<?php
declare(strict_types=1);

final class LogAktivitasController
{
    public static function index(): void
    {
        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'id_user' => (string) ($_GET['id_user'] ?? ''),
            'aktivitas' => (string) ($_GET['aktivitas'] ?? ''),
            'tgl_awal' => (string) ($_GET['tgl_awal'] ?? ''),
            'tgl_akhir' => (string) ($_GET['tgl_akhir'] ?? ''),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $pagination = LogAktivitasModel::paginate($filters, $page, 15);
        $users = UserModel::findForDropdown();
        $activities = LogAktivitasModel::distinctActivities();

        render_admin_layout('admin/log_aktivitas', [
            'pageTitle' => 'Log Aktivitas',
            'activeMenu' => 'log_aktivitas',
            'breadcrumbs' => [['label' => 'Log Aktivitas']],
            'filters' => $filters,
            'pagination' => $pagination,
            'logs' => $pagination['items'],
            'users' => $users,
            'activities' => $activities,
        ]);
    }
}
