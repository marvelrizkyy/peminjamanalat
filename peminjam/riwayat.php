<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../services/LogService.php';
require_once __DIR__ . '/../services/PeminjamanService.php';

Middleware::requireRole([Auth::ROLE_PEMINJAM]);
$userId = (int) Auth::id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValidRequest();
    if (($_POST['action'] ?? '') === 'cancel_loan') {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $res = PeminjamanService::cancelByUser($idPeminjaman, $userId);
        if ($res['ok']) {
            LogService::record($userId, 'BATALKAN PENGAJUAN', "Peminjam membatalkan pengajuan Peminjaman ID {$idPeminjaman}");
        }
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
    }
    redirect('peminjam/riwayat.php');
}

$filters = [
    'search' => trim((string) ($_GET['search'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'id_user' => (string) $userId,
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$pagination = PeminjamanModel::paginate($filters, $page, 10);

render_portal_layout(Auth::ROLE_PEMINJAM, 'peminjam/riwayat', [
    'pageTitle' => 'Riwayat Pinjaman Saya',
    'topbarHeading' => 'Portal Peminjam Alat',
    'activeMenu' => 'riwayat',
    'breadcrumbs' => [['label' => 'Riwayat Pinjaman']],
    'pageScripts' => ['assets/js/pages.js'],
    'filters' => $filters,
    'pagination' => $pagination,
    'loans' => $pagination['items'],
]);
