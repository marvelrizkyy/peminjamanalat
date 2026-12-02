<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/KategoriModel.php';
require_once __DIR__ . '/../models/AlatModel.php';
require_once __DIR__ . '/../models/AlatUnitModel.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);

$idAlat = max(0, (int) ($_GET['id_alat'] ?? 0));
$selectedTool = $idAlat > 0 ? AlatModel::findById($idAlat) : null;

if ($idAlat > 0 && $selectedTool) {
    $unitFilters = [
        'id_alat' => (string) $idAlat,
        'search' => trim((string) ($_GET['search'] ?? '')),
        'status_unit' => (string) ($_GET['status_unit'] ?? ''),
    ];
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $pagination = AlatUnitModel::paginate($unitFilters, $page, 15);
    $unitStats = AlatUnitModel::getStatsSummary($idAlat);

    render_portal_layout(Auth::ROLE_PETUGAS, 'petugas/alat', [
        'pageTitle' => 'Unit Alat — ' . $selectedTool['nama_alat'],
        'topbarHeading' => 'Portal Operasional Petugas',
        'activeMenu' => 'alat',
        'breadcrumbs' => [
            ['label' => 'Cek Alat', 'url' => 'petugas/alat.php'],
            ['label' => $selectedTool['kode_alat']],
        ],
        'mode' => 'units',
        'selectedTool' => $selectedTool,
        'unitFilters' => $unitFilters,
        'unitStats' => $unitStats,
        'pagination' => $pagination,
        'units' => $pagination['items'],
    ]);
    exit;
}

$filters = [
    'search' => trim((string) ($_GET['search'] ?? '')),
    'id_kategori' => (string) ($_GET['id_kategori'] ?? ''),
    'kondisi' => (string) ($_GET['kondisi'] ?? ''),
    'sort' => (string) ($_GET['sort'] ?? 'nama_asc'),
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$pagination = AlatModel::paginate($filters, $page, 12);
$categories = KategoriModel::all();

render_portal_layout(Auth::ROLE_PETUGAS, 'petugas/alat', [
    'pageTitle' => 'Cek Alat & Unit',
    'topbarHeading' => 'Portal Operasional Petugas',
    'activeMenu' => 'alat',
    'breadcrumbs' => [['label' => 'Cek Alat & Unit']],
    'mode' => 'tools',
    'filters' => $filters,
    'pagination' => $pagination,
    'tools' => $pagination['items'],
    'categories' => $categories,
]);
