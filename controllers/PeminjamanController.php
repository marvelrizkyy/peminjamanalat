<?php
declare(strict_types=1);

final class PeminjamanController
{
    public static function handleRequest(string $portal = 'admin'): void
    {
        $portalPrefix = $portal === 'petugas' ? 'petugas' : 'admin';
        $routeSelf = $portalPrefix . '/peminjaman.php';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            if ($portalPrefix !== 'petugas') {
                Flash::add('error', 'Persetujuan dan penolakan peminjaman hanya dapat dilakukan oleh Petugas.');
                redirect($routeSelf);
            }

            $action = (string) ($_POST['action'] ?? '');
            match ($action) {
                'approve' => self::approve($routeSelf),
                'reject' => self::reject($routeSelf),
                default => redirect($routeSelf),
            };
        }

        $filters = [
            'search' => trim((string) ($_GET['search'] ?? '')),
            'status' => (string) ($_GET['status'] ?? ''),
            'id_user' => (string) ($_GET['id_user'] ?? ''),
            'id_alat' => (string) ($_GET['id_alat'] ?? ''),
            'tgl_awal' => (string) ($_GET['tgl_awal'] ?? ''),
            'tgl_akhir' => (string) ($_GET['tgl_akhir'] ?? ''),
        ];
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $pagination = PeminjamanModel::paginate($filters, $page, 10);

        $peminjamList = UserModel::findForDropdown('peminjam');
        $alatList = AlatModel::findForDropdown();

        $viewData = [
            'pageTitle' => $portalPrefix === 'petugas' ? 'Peminjaman & Verifikasi' : 'Data Peminjaman',
            'activeMenu' => 'peminjaman',
            'breadcrumbs' => [['label' => $portalPrefix === 'petugas' ? 'Peminjaman & Verifikasi' : 'Data Peminjaman']],
            'pageScripts' => ['assets/js/pages.js'],
            'portalPrefix' => $portalPrefix,
            'filters' => $filters,
            'pagination' => $pagination,
            'loans' => $pagination['items'],
            'peminjamList' => $peminjamList,
            'alatList' => $alatList,
        ];

        if ($portalPrefix === 'petugas') {
            render_portal_layout(Auth::ROLE_PETUGAS, 'admin/peminjaman', $viewData);
        } else {
            render_admin_layout('admin/peminjaman', $viewData);
        }
    }

    private static function approve(string $routeSelf): void
    {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $unitIds = isset($_POST['unit_ids']) && is_array($_POST['unit_ids']) ? $_POST['unit_ids'] : [];
        $unitSelectionActive = ($_POST['unit_selection_active'] ?? '') === '1';

        if ($idPeminjaman <= 0) {
            Flash::add('error', 'ID peminjaman tidak valid.');
            redirect($routeSelf);
        }

        if ($unitSelectionActive && $unitIds === []) {
            Flash::add('error', 'Pilih atau pindai barcode unit yang akan dipinjam terlebih dahulu.');
            redirect($routeSelf);
        }

        $res = PeminjamanService::approve($idPeminjaman, (int) Auth::id(), $catatan, $unitIds);
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        redirect($routeSelf);
    }

    private static function reject(string $routeSelf): void
    {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        if ($idPeminjaman <= 0) {
            Flash::add('error', 'ID peminjaman tidak valid.');
            redirect($routeSelf);
        }

        $v = new Validator();
        $v->required('catatan', $catatan, 'Catatan penolakan')->maxLength('catatan', $catatan, 255, 'Catatan penolakan');
        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect($routeSelf);
        }

        $res = PeminjamanService::reject($idPeminjaman, (int) Auth::id(), $catatan);
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        redirect($routeSelf);
    }
}
