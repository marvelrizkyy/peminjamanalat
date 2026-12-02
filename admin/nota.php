<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN]);

$type = (string) ($_GET['type'] ?? 'peminjaman');
$id = (int) ($_GET['id'] ?? 0);

if (!in_array($type, ['peminjaman', 'pengembalian'], true) || $id <= 0) {
    Flash::add('error', 'Parameter nota tidak valid.');
    redirect('admin/peminjaman.php');
}

if ($type === 'peminjaman') {
    $data = PeminjamanModel::findDetail($id);
    if (!$data) {
        Flash::add('error', 'Transaksi peminjaman tidak ditemukan untuk pencetakan nota.');
        redirect('admin/peminjaman.php');
    }
    $units = PeminjamanModel::findLoanUnits($id);
} else {
    $data = PengembalianModel::findDetail($id);
    if (!$data) {
        Flash::add('error', 'Transaksi pengembalian tidak ditemukan untuk pencetakan nota.');
        redirect('admin/pengembalian.php');
    }
    $units = PengembalianModel::findReturnUnits($id);
    if ($units === []) {
        $units = PeminjamanModel::findLoanUnits((int) $data['id_peminjaman']);
    }
}

$format = (string) ($_GET['format'] ?? 'thermal');
if (!in_array($format, ['a5', 'thermal'], true)) {
    $format = 'thermal';
}

render_view('admin/nota', [
    'type' => $type,
    'record' => $data,
    'units' => $units,
    'format' => $format,
    'currentUser' => Auth::user() ?? [],
]);
