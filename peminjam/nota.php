<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';

Middleware::requireRole([Auth::ROLE_PEMINJAM]);
$userId = (int) Auth::id();

$type = (string) ($_GET['type'] ?? 'peminjaman');
$id = (int) ($_GET['id'] ?? 0);

if (!in_array($type, ['peminjaman', 'pengembalian'], true) || $id <= 0) {
    Flash::add('error', 'Parameter nota tidak valid.');
    redirect('peminjam/riwayat.php');
}

if ($type === 'peminjaman') {
    $data = PeminjamanModel::findDetail($id);
    if (!$data || (int) $data['id_user'] !== $userId) {
        Flash::add('error', 'Nota peminjaman tidak ditemukan atau bukan milik akun Anda.');
        redirect('peminjam/riwayat.php');
    }
    $units = PeminjamanModel::findLoanUnits($id);
} else {
    $data = PengembalianModel::findDetail($id);
    if (!$data) {
        Flash::add('error', 'Nota pengembalian tidak ditemukan.');
        redirect('peminjam/riwayat.php');
    }
    $parentLoan = PeminjamanModel::findDetail((int) $data['id_peminjaman']);
    if (!$parentLoan || (int) $parentLoan['id_user'] !== $userId) {
        Flash::add('error', 'Nota pengembalian bukan milik akun Anda.');
        redirect('peminjam/riwayat.php');
    }
    $units = PengembalianModel::findReturnUnits($id);
    if ($units === []) {
        $units = PeminjamanModel::findLoanUnits((int) $data['id_peminjaman']);
    }
}

render_view('admin/nota', [
    'type' => $type,
    'record' => $data,
    'units' => $units,
    'backUrl' => base_url('peminjam/riwayat.php'),
]);
