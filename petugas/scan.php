<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';
require_once __DIR__ . '/../services/PeminjamanService.php';
require_once __DIR__ . '/../services/PengembalianService.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValidRequest();
    $action = (string) ($_POST['action'] ?? '');
    $returnCode = trim((string) ($_POST['return_code'] ?? ''));

    if ($action === 'approve') {
        $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $res = $idPinjam > 0
            ? PeminjamanService::approve($idPinjam, (int) Auth::id(), $catatan)
            : ['ok' => false, 'message' => 'ID peminjaman tidak valid.'];
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
    } elseif ($action === 'reject') {
        $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        if ($idPinjam <= 0 || $catatan === '') {
            Flash::add('error', 'Alasan penolakan wajib diisi.');
        } else {
            $res = PeminjamanService::reject($idPinjam, (int) Auth::id(), $catatan);
            Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
        }
    } elseif ($action === 'process_return') {
        $idPinjam = (int) ($_POST['id_peminjaman'] ?? 0);
        $tgl = trim((string) ($_POST['tgl_kembali'] ?? date('Y-m-d')));
        $kondisi = (string) ($_POST['kondisi_kembali'] ?? 'baik');
        $catatan = trim((string) ($_POST['catatan'] ?? ''));
        $res = $idPinjam > 0
            ? PengembalianService::processReturn($idPinjam, (int) Auth::id(), $tgl, $kondisi, $catatan)
            : ['ok' => false, 'message' => 'ID peminjaman tidak valid.'];
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
    }

    redirect('petugas/scan.php' . ($returnCode !== '' ? ('?code=' . urlencode($returnCode)) : ''));
}

render_portal_layout(Auth::ROLE_PETUGAS, 'petugas/scan', [
    'pageTitle' => 'Scan Barcode Loket',
    'topbarHeading' => 'Portal Operasional Petugas',
    'activeMenu' => 'scan',
    'breadcrumbs' => [['label' => 'Scan Barcode Loket']],
    'pageScripts' => ['assets/js/barcode.js', 'assets/js/scanner.js'],
    'initialCode' => trim((string) ($_GET['code'] ?? '')),
]);
