<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

Middleware::requireRole([Auth::ROLE_PEMINJAM]);
$user = Auth::user() ?? [];
$userId = (int) Auth::id();
$nama = (string) ($user['nama_lengkap'] ?? 'Peminjam');
$parts = preg_split('/\s+/', trim($nama)) ?: ['P'];
$initials = strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . (isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : ''));

$q = trim((string) ($_GET['q'] ?? ''));
$pdo = Database::getConnection();

$aktifStmt = $pdo->prepare('SELECT fn_pinjam_aktif(?)');
$aktifStmt->execute([$userId]);
$pinjamAktif = (int) $aktifStmt->fetchColumn();

$availToolsCount = (int) $pdo->query('SELECT COUNT(*) FROM v_inventaris_alat WHERE stok_tersedia > 0')->fetchColumn();

$historyCountStmt = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE id_user = ?');
$historyCountStmt->execute([$userId]);
$totalRiwayat = (int) $historyCountStmt->fetchColumn();

if ($q !== '') {
    $term = '%' . $q . '%';
    $catStmt = $pdo->prepare(
        'SELECT kode_alat, nama_alat, nama_kategori, kondisi, stok_tersedia, total_aset
         FROM v_inventaris_alat
         WHERE kode_alat LIKE ? OR nama_alat LIKE ? OR nama_kategori LIKE ?
         ORDER BY stok_tersedia DESC, nama_alat ASC
         LIMIT 24'
    );
    $catStmt->execute([$term, $term, $term]);
    $catalog = $catStmt->fetchAll();
} else {
    $catalog = $pdo->query(
        'SELECT kode_alat, nama_alat, nama_kategori, kondisi, stok_tersedia, total_aset
         FROM v_inventaris_alat
         ORDER BY stok_tersedia DESC, nama_alat ASC
         LIMIT 24'
    )->fetchAll();
}

$myLoansStmt = $pdo->prepare(
    'SELECT v.id_peminjaman, v.nama_alat, v.jumlah, v.barcode_unit, v.tgl_pinjam,
            v.tgl_kembali_rencana, v.tgl_kembali, v.denda, v.status
     FROM v_laporan_peminjaman v
     JOIN peminjaman p ON p.id_peminjaman = v.id_peminjaman
     WHERE p.id_user = ?
     ORDER BY p.id_peminjaman DESC
     LIMIT 12'
);
$myLoansStmt->execute([$userId]);
$myLoans = $myLoansStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title>Portal Peminjam | <?= e(APP_SHORT_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>">
</head>
<body data-base-url="<?= e(rtrim(base_url(), '/')) ?>" data-csrf="<?= e(Csrf::token()) ?>">
  <div id="app-shell" class="app-shell">
    <!-- Sidebar Sederhana Role Peminjam -->
    <aside class="sidebar-desktop" aria-label="Navigasi Peminjam">
      <div class="sidebar-brand">
        <a href="<?= e(base_url('peminjam/index.php')) ?>" class="brand-link">
          <span class="brand-mark"><?= icon('package') ?></span>
          <span class="brand-text-wrap">
            <span class="brand-name"><?= e(APP_SHORT_NAME) ?></span>
            <span class="brand-sub">Portal Peminjam</span>
          </span>
        </a>
      </div>

      <nav class="sidebar-nav" aria-label="Menu Peminjam">
        <div class="sidebar-section-label">Menu Peminjam</div>
        <a href="#katalog-alat" class="nav-link is-active" aria-current="page">
          <?= icon('tool') ?>
          <span class="nav-label">Katalog Alat</span>
        </a>
        <a href="#riwayat-peminjaman" class="nav-link">
          <?= icon('borrow') ?>
          <span class="nav-label">Riwayat Pinjaman</span>
          <?php if ($pinjamAktif > 0): ?>
            <span class="nav-badge tabular-nums"><?= $pinjamAktif ?>/<?= MAX_PINJAM_AKTIF ?></span>
          <?php endif; ?>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-profile-card">
          <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
          <span class="sidebar-profile-meta">
            <span class="sidebar-profile-name"><?= e($nama) ?></span>
            <span class="sidebar-profile-role">Peminjam</span>
          </span>
        </div>
        <form method="POST" action="<?= e(base_url('logout.php')) ?>">
          <?= Csrf::field() ?>
          <button type="submit" class="nav-link nav-link-danger">
            <?= icon('logout') ?>
            <span class="nav-label">Logout</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="main-column">
      <header class="topbar">
        <div class="topbar-left">
          <div class="topbar-title-group">
            <div class="topbar-heading">Portal Peminjam Alat</div>
            <nav class="breadcrumb" aria-label="Breadcrumb">
              <span>Peminjam</span>
              <span aria-hidden="true">/</span>
              <span class="breadcrumb-current" aria-current="page">Katalog &amp; Riwayat</span>
            </nav>
          </div>
        </div>
        <div class="topbar-right">
          <span class="topbar-date-chip"><?= icon('calendar') ?><span><?= e(format_tanggal(date('Y-m-d'))) ?></span></span>
          <span class="badge badge-primary">Role: Peminjam</span>
        </div>
      </header>

      <main class="page-content">
        <div class="page-header">
          <div>
            <span class="page-kicker">Portal Peminjam</span>
            <h1 class="page-title">Halo, <?= e($nama) ?></h1>
            <p class="page-subtitle">Lihat ketersediaan peralatan secara real-time, kuota aktif, dan status riwayat peminjaman Anda.</p>
          </div>
        </div>

        <section class="stats-grid" aria-label="Ringkasan Akun Peminjam">
          <div class="stat-card is-featured">
            <div>
              <div class="stat-label">Pinjaman Aktif Anda</div>
              <div class="stat-value"><?= $pinjamAktif ?> / <?= MAX_PINJAM_AKTIF ?></div>
              <div class="stat-meta">Batas maksimal pinjaman aktif</div>
            </div>
            <div class="stat-icon"><?= icon('borrow') ?></div>
          </div>

          <div class="stat-card">
            <div>
              <div class="stat-label">Jenis Alat Tersedia</div>
              <div class="stat-value"><?= format_angka($availToolsCount) ?></div>
              <div class="stat-meta">Siap diajukan peminjaman</div>
            </div>
            <div class="stat-icon stat-icon-emerald"><?= icon('tool') ?></div>
          </div>

          <div class="stat-card">
            <div>
              <div class="stat-label">Total Riwayat Pinjam</div>
              <div class="stat-value"><?= format_angka($totalRiwayat) ?></div>
              <div class="stat-meta">Tercatat pada akun Anda</div>
            </div>
            <div class="stat-icon stat-icon-blue"><?= icon('report') ?></div>
          </div>
        </section>

        <section id="katalog-alat" class="card mb-2" aria-labelledby="katalog-heading">
          <div class="card-header">
            <h2 id="katalog-heading" class="card-title">Katalog Ketersediaan Alat</h2>
            <search>
              <form method="GET" action="<?= e(base_url('peminjam/index.php')) ?>" class="flex-gap">
                <input type="search" name="q" class="input" value="<?= e($q) ?>" placeholder="Cari nama/kode alat..." style="min-block-size:36px;inline-size:min(220px, 100%);max-inline-size:100%;">
                <button type="submit" class="btn btn-primary btn-sm">Cari</button>
              </form>
            </search>
          </div>
          <?php if ($catalog === []): ?>
            <?php render_view('components/empty_state', ['title' => 'Alat Tidak Ditemukan', 'message' => 'Tidak ada alat yang sesuai dengan kata kunci Anda.', 'iconName' => 'tool']); ?>
          <?php else: ?>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="katalog-heading">
              <table class="data-table responsive-stack">
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Kondisi</th>
                    <th>Tersedia</th>
                    <th>Total Unit</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($catalog as $tool):
                      $cm = kondisi_alat_meta((string) $tool['kondisi']);
                      $stok = (int) $tool['stok_tersedia'];
                  ?>
                    <tr>
                      <td data-label="Kode" class="mono fw-700"><?= e($tool['kode_alat']) ?></td>
                      <td data-label="Nama Alat" class="fw-600"><?= e($tool['nama_alat']) ?></td>
                      <td data-label="Kategori"><?= e($tool['nama_kategori']) ?></td>
                      <td data-label="Kondisi"><span class="badge <?= e($cm['class']) ?>"><?= e($cm['label']) ?></span></td>
                      <td data-label="Tersedia">
                        <span class="badge <?= $stok > 0 ? 'badge-success' : 'badge-danger' ?> tabular-nums">
                          <?= $stok ?> tersedia
                        </span>
                      </td>
                      <td data-label="Total Unit" class="tabular-nums"><?= (int) $tool['total_aset'] ?> unit</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>

        <section id="riwayat-peminjaman" class="card" aria-labelledby="riwayat-peminjam-title">
          <div class="card-header">
            <h2 id="riwayat-peminjam-title" class="card-title">Riwayat Peminjaman &amp; Pengembalian Saya</h2>
          </div>
          <?php if ($myLoans === []): ?>
            <?php render_view('components/empty_state', ['title' => 'Belum Ada Riwayat', 'message' => 'Anda belum pernah mengajukan peminjaman alat.', 'iconName' => 'borrow']); ?>
          <?php else: ?>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="riwayat-peminjam-title">
              <table class="data-table responsive-stack">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Alat</th>
                    <th>Unit Barcode</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                    <th>Denda</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($myLoans as $ml): $sm = status_peminjaman_meta((string) $ml['status']); ?>
                    <tr>
                      <td data-label="ID" class="mono fw-700">#<?= (int) $ml['id_peminjaman'] ?></td>
                      <td data-label="Alat" class="fw-600"><?= e($ml['nama_alat']) ?></td>
                      <td data-label="Unit Barcode" class="mono" style="font-size:0.78rem;"><?= e($ml['barcode_unit'] ?: '-') ?></td>
                      <td data-label="Jumlah" class="tabular-nums"><?= (int) $ml['jumlah'] ?></td>
                      <td data-label="Tgl Pinjam" class="tabular-nums"><?= e(format_tanggal((string) $ml['tgl_pinjam'])) ?></td>
                      <td data-label="Rencana Kembali" class="tabular-nums"><?= e(format_tanggal((string) $ml['tgl_kembali_rencana'])) ?></td>
                      <td data-label="Status"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                      <td data-label="Denda" class="tabular-nums fw-600"><?= e(format_rupiah($ml['denda'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      </main>
    </div>
  </div>
</body>
</html>
