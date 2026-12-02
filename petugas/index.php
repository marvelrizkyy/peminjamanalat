<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);
$user = Auth::user() ?? [];
$nama = (string) ($user['nama_lengkap'] ?? 'Petugas');

$pdo = Database::getConnection();
$menungguCount = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'")->fetchColumn();
$disetujuiCount = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'disetujui'")->fetchColumn();
$terlambatCount = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'disetujui' AND tgl_kembali_rencana < CURDATE()")->fetchColumn();
$tersediaUnit = (int) $pdo->query('SELECT COALESCE(SUM(stok_tersedia), 0) FROM v_inventaris_alat')->fetchColumn();

$pendingLoans = $pdo->query(
    "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.kode_alat, a.nama_alat,
            p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status,
            GREATEST(DATEDIFF(CURDATE(), p.tgl_kembali_rencana), 0) AS hari_telat
     FROM peminjaman p
     JOIN users u ON u.id_user = p.id_user
     JOIN alat a ON a.id_alat = p.id_alat
     WHERE p.status IN ('menunggu', 'disetujui')
     ORDER BY (p.status = 'menunggu') DESC, (p.tgl_kembali_rencana < CURDATE()) DESC, p.id_peminjaman DESC
     LIMIT 10"
)->fetchAll();

render_portal_layout(Auth::ROLE_PETUGAS, 'petugas/index', [
    'pageTitle' => 'Beranda Petugas',
    'topbarHeading' => 'Portal Operasional Petugas',
    'activeMenu' => 'beranda',
    'breadcrumbs' => [['label' => 'Beranda']],
    'pageScripts' => ['assets/js/pages.js'],
    'nama' => $nama,
    'menungguCount' => $menungguCount,
    'disetujuiCount' => $disetujuiCount,
    'terlambatCount' => $terlambatCount,
    'tersediaUnit' => $tersediaUnit,
    'pendingLoans' => $pendingLoans,
]);
