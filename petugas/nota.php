<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);

$type = (string) ($_GET['type'] ?? 'peminjaman');
$id = (int) ($_GET['id'] ?? 0);

if (!in_array($type, ['peminjaman', 'pengembalian'], true) || $id <= 0) {
    Flash::add('error', 'Parameter nota tidak valid.');
    redirect('petugas/peminjaman.php');
}

if ($type === 'peminjaman') {
    $data = PeminjamanModel::findDetail($id);
    if (!$data) {
        Flash::add('error', 'Transaksi peminjaman tidak ditemukan untuk pencetakan nota.');
        redirect('petugas/peminjaman.php');
    }
    $units = PeminjamanModel::findLoanUnits($id);
    $backUrl = base_url('petugas/peminjaman.php');
} else {
    $data = PengembalianModel::findDetail($id);
    if (!$data) {
        Flash::add('error', 'Transaksi pengembalian tidak ditemukan untuk pencetakan nota.');
        redirect('petugas/pengembalian.php');
    }
    $units = PengembalianModel::findReturnUnits($id);
    if ($units === []) {
        $units = PeminjamanModel::findLoanUnits((int) $data['id_peminjaman']);
    }
    $backUrl = base_url('petugas/pengembalian.php');
}

render_view('admin/nota', [
    'type' => $type,
    'record' => $data,
    'units' => $units,
    'backUrl' => $backUrl,
]);
