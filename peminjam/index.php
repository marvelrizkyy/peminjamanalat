<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';
require_once __DIR__ . '/../models/KategoriModel.php';
require_once __DIR__ . '/../services/LogService.php';
require_once __DIR__ . '/../services/PeminjamanService.php';

Middleware::requireRole([Auth::ROLE_PEMINJAM]);
$user = Auth::user() ?? [];
$userId = (int) Auth::id();
$nama = (string) ($user['nama_lengkap'] ?? 'Peminjam');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::requireValidRequest();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'submit_loan') {
        $idAlat = (int) ($_POST['id_alat'] ?? 0);
        $jumlah = (int) ($_POST['jumlah'] ?? 0);
        $tglPinjam = trim((string) ($_POST['tgl_pinjam'] ?? ''));
        $tglKembali = trim((string) ($_POST['tgl_kembali_rencana'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $res = PeminjamanService::submit($userId, $idAlat, $jumlah, $tglPinjam, $tglKembali, $catatan);
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
    } elseif ($action === 'cancel_loan') {
        $idPeminjaman = (int) ($_POST['id_peminjaman'] ?? 0);
        $res = PeminjamanService::cancelByUser($idPeminjaman, $userId);
        if ($res['ok']) {
            LogService::record($userId, 'BATALKAN PENGAJUAN', "Peminjam membatalkan pengajuan Peminjaman ID {$idPeminjaman}");
        }
        Flash::add($res['ok'] ? 'success' : 'error', $res['message']);
    }

    redirect('peminjam/index.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$catFilter = max(0, (int) ($_GET['id_kategori'] ?? 0));
$pdo = Database::getConnection();

$aktifStmt = $pdo->prepare('SELECT fn_pinjam_aktif(?)');
$aktifStmt->execute([$userId]);
$pinjamAktif = (int) $aktifStmt->fetchColumn();

$waitStmt = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_user = ? AND status = 'menunggu'");
$waitStmt->execute([$userId]);
$menungguCount = (int) $waitStmt->fetchColumn();

$overdueStmt = $pdo->prepare(
    "SELECT COUNT(*) AS cnt,
            COALESCE(SUM(fn_hitung_denda(tgl_kembali_rencana, CURDATE(), jumlah)), 0) AS est_denda
     FROM peminjaman
     WHERE id_user = ? AND status = 'disetujui' AND tgl_kembali_rencana < CURDATE()"
);
$overdueStmt->execute([$userId]);
$overdueInfo = $overdueStmt->fetch() ?: ['cnt' => 0, 'est_denda' => 0];

$availToolsCount = (int) $pdo->query('SELECT COUNT(*) FROM v_inventaris_alat WHERE stok_tersedia > 0')->fetchColumn();

$historyCountStmt = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_user = ?');
$historyCountStmt->execute([$userId]);
$totalRiwayat = (int) $historyCountStmt->fetchColumn();

$where = [];
$params = [];
if ($q !== '') {
    $term = '%' . $q . '%';
    $where[] = '(v.kode_alat LIKE ? OR v.nama_alat LIKE ? OR v.nama_kategori LIKE ?)';
    array_push($params, $term, $term, $term);
}
if ($catFilter > 0) {
    $where[] = 'a.id_kategori = ?';
    $params[] = $catFilter;
}
$whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

$catStmt = $pdo->prepare(
    "SELECT v.id_alat, a.id_kategori, v.kode_alat, v.nama_alat, v.nama_kategori,
            v.kondisi, v.stok_tersedia, v.total_aset
     FROM v_inventaris_alat v
     JOIN alat a ON a.id_alat = v.id_alat
     {$whereSql}
     ORDER BY v.stok_tersedia DESC, v.nama_alat ASC
     LIMIT 36"
);
$catStmt->execute($params);
$catalog = $catStmt->fetchAll();

$categories = KategoriModel::all();

$myLoansStmt = $pdo->prepare(
    'SELECT v.id_peminjaman, v.nama_alat, v.jumlah, v.barcode_unit, v.tgl_pinjam,
            v.tgl_kembali_rencana, v.tgl_kembali, v.denda, v.status
     FROM v_laporan_peminjaman v
     JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
     WHERE p.id_user = ?
     ORDER BY p.id_peminjaman DESC
     LIMIT 8'
);
$myLoansStmt->execute([$userId]);
$myLoans = $myLoansStmt->fetchAll();

render_portal_layout(Auth::ROLE_PEMINJAM, 'peminjam/index', [
    'pageTitle' => 'Katalog & Beranda Peminjam',
    'topbarHeading' => 'Portal Peminjam Alat',
    'activeMenu' => 'beranda',
    'breadcrumbs' => [['label' => 'Katalog Alat']],
    'pageScripts' => ['assets/js/pages.js'],
    'nama' => $nama,
    'q' => $q,
    'catFilter' => $catFilter,
    'categories' => $categories,
    'pinjamAktif' => $pinjamAktif,
    'menungguCount' => $menungguCount,
    'overdueInfo' => $overdueInfo,
    'availToolsCount' => $availToolsCount,
    'totalRiwayat' => $totalRiwayat,
    'catalog' => $catalog,
    'myLoans' => $myLoans,
]);
