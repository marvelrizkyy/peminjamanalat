<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';
require_once __DIR__ . '/../models/PeminjamanModel.php';
require_once __DIR__ . '/../models/PengembalianModel.php';

Middleware::requireRole([Auth::ROLE_ADMIN, Auth::ROLE_PETUGAS], true);

$rawCode = trim((string) ($_GET['code'] ?? ''));
if ($rawCode === '') {
    json_response(['ok' => false, 'message' => 'Masukkan atau pindai kode barcode terlebih dahulu.'], 422);
}

$upper = strtoupper($rawCode);

// 1. Cek format barcode Nota Peminjaman: PJM-<id>
if (preg_match('/^PJM-0*([1-9][0-9]*)$/', $upper, $m)) {
    $idPeminjaman = (int) $m[1];
    $loan = PeminjamanModel::findDetail($idPeminjaman);
    if (!$loan) {
        json_response(['ok' => false, 'message' => "Transaksi peminjaman #{$idPeminjaman} ({$rawCode}) tidak ditemukan."], 404);
    }
    json_response([
        'ok' => true,
        'match_type' => 'peminjaman',
        'scanned_code' => $rawCode,
        'loan' => $loan,
        'units' => PeminjamanModel::findLoanUnits($idPeminjaman),
        'history' => PeminjamanModel::historyLogs($idPeminjaman),
    ]);
}

// 2. Cek format barcode Nota Pengembalian: KMB-<id>
if (preg_match('/^KMB-0*([1-9][0-9]*)$/', $upper, $m)) {
    $idPengembalian = (int) $m[1];
    $ret = PengembalianModel::findDetail($idPengembalian);
    if (!$ret) {
        json_response(['ok' => false, 'message' => "Transaksi pengembalian #{$idPengembalian} ({$rawCode}) tidak ditemukan."], 404);
    }
    $units = PengembalianModel::findReturnUnits($idPengembalian);
    if ($units === []) {
        $units = PeminjamanModel::findLoanUnits((int) $ret['id_peminjaman']);
    }
    json_response([
        'ok' => true,
        'match_type' => 'pengembalian',
        'scanned_code' => $rawCode,
        'pengembalian' => $ret,
        'units' => $units,
    ]);
}

// 3. Cek barcode unit fisik individual (contoh: ALT-002-001)
$unit = AlatUnitModel::findByBarcode($rawCode);
if ($unit) {
    $idAlat = (int) $unit['id_alat'];
    $tool = AlatModel::findById($idAlat);
    $pendingLoans = PeminjamanModel::findForToolByStatuses($idAlat, ['menunggu']);
    $activeLoans = PeminjamanModel::findForToolByStatuses($idAlat, ['disetujui']);
    $recentLoans = AlatModel::recentLoansForTool($idAlat, 5);

    json_response([
        'ok' => true,
        'match_type' => 'unit',
        'scanned_code' => $rawCode,
        'unit' => $unit,
        'tool' => $tool,
        'pending_loans' => $pendingLoans,
        'active_loans' => $activeLoans,
        'recent_loans' => $recentLoans,
    ]);
}

// 4. Fallback ke barcode/kode jenis barang pada master alat
$tool = AlatModel::findByBarcodeOrCode($rawCode);
if (!$tool) {
    json_response([
        'ok' => false,
        'message' => "Barcode atau kode '{$rawCode}' tidak ditemukan pada unit fisik, master alat, maupun nota transaksi.",
    ], 404);
}

$idAlat = (int) $tool['id_alat'];
$pendingLoans = PeminjamanModel::findForToolByStatuses($idAlat, ['menunggu']);
$activeLoans = PeminjamanModel::findForToolByStatuses($idAlat, ['disetujui']);
$recentLoans = AlatModel::recentLoansForTool($idAlat, 5);

json_response([
    'ok' => true,
    'match_type' => 'alat',
    'scanned_code' => $rawCode,
    'tool' => $tool,
    'pending_loans' => $pendingLoans,
    'active_loans' => $activeLoans,
    'recent_loans' => $recentLoans,
]);
