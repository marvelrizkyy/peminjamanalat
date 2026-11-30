<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

Middleware::requireRole([Auth::ROLE_PETUGAS]);
$user = Auth::user() ?? [];
$nama = (string) ($user['nama_lengkap'] ?? 'Petugas');
$parts = preg_split('/\s+/', trim($nama)) ?: ['P'];
$initials = strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . (isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : ''));

$pdo = Database::getConnection();
$menungguCount = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'")->fetchColumn();
$disetujuiCount = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'disetujui'")->fetchColumn();
$tersediaUnit = (int) $pdo->query('SELECT COALESCE(SUM(stok_tersedia), 0) FROM v_inventaris_alat')->fetchColumn();

$pendingLoans = $pdo->query(
    "SELECT p.id_peminjaman, u.nama_lengkap AS peminjam, a.kode_alat, a.nama_alat,
            p.jumlah, p.tgl_pinjam, p.tgl_kembali_rencana, p.status
     FROM peminjaman p
     JOIN users u ON u.id_user = p.id_user
     JOIN alat a ON a.id_alat = p.id_alat
     WHERE p.status IN ('menunggu', 'disetujui')
     ORDER BY (p.status = 'menunggu') DESC, p.id_peminjaman DESC
     LIMIT 8"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title>Portal Petugas | <?= e(APP_SHORT_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/app.css')) ?>">
</head>
<body data-base-url="<?= e(rtrim(base_url(), '/')) ?>" data-csrf="<?= e(Csrf::token()) ?>">
  <div id="app-shell" class="app-shell">
    <!-- Sidebar Vertikal Khusus Role Petugas (tanpa menu Admin) -->
    <aside class="sidebar-desktop" aria-label="Navigasi Petugas">
      <div class="sidebar-brand">
        <a href="<?= e(base_url('petugas/index.php')) ?>" class="brand-link">
          <span class="brand-mark"><?= icon('borrow') ?></span>
          <span class="brand-text-wrap">
            <span class="brand-name"><?= e(APP_SHORT_NAME) ?></span>
            <span class="brand-sub">Portal Petugas</span>
          </span>
        </a>
      </div>

      <nav class="sidebar-nav" aria-label="Menu Petugas">
        <div class="sidebar-section-label">Utama</div>
        <a href="<?= e(base_url('petugas/index.php')) ?>" class="nav-link is-active" aria-current="page">
          <?= icon('dashboard') ?>
          <span class="nav-label">Beranda Petugas</span>
          <?php if ($menungguCount > 0): ?>
            <span class="nav-badge tabular-nums"><?= $menungguCount ?></span>
          <?php endif; ?>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-profile-card">
          <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
          <span class="sidebar-profile-meta">
            <span class="sidebar-profile-name"><?= e($nama) ?></span>
            <span class="sidebar-profile-role">Petugas</span>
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
            <div class="topbar-heading">Portal Operasional Petugas</div>
            <nav class="breadcrumb" aria-label="Breadcrumb">
              <span>Petugas</span>
              <span aria-hidden="true">/</span>
              <span class="breadcrumb-current" aria-current="page">Beranda</span>
            </nav>
          </div>
        </div>
        <div class="topbar-right">
          <span class="topbar-date-chip"><?= icon('calendar') ?><span><?= e(format_tanggal(date('Y-m-d'))) ?></span></span>
          <span class="badge badge-info">Role: Petugas</span>
        </div>
      </header>

      <main class="page-content">
        <div class="page-header">
          <div>
            <span class="page-kicker">Akses Terkontrol &bull; Role Petugas</span>
            <h1 class="page-title">Halo, <?= e($nama) ?></h1>
            <p class="page-subtitle">Ringkasan antrean verifikasi peminjaman &amp; pengembalian aktif berbasis data asli database.</p>
          </div>
        </div>

        <section class="stats-grid" aria-label="Ringkasan Tugas Petugas">
          <div class="stat-card is-featured">
            <div>
              <div class="stat-label">Menunggu Verifikasi</div>
              <div class="stat-value"><?= format_angka($menungguCount) ?></div>
              <div class="stat-meta">Pengajuan status menunggu</div>
            </div>
            <div class="stat-icon"><?= icon('clock') ?></div>
          </div>

          <div class="stat-card">
            <div>
              <div class="stat-label">Sedang Dipinjam</div>
              <div class="stat-value"><?= format_angka($disetujuiCount) ?></div>
              <div class="stat-meta">Transaksi menunggu kembali</div>
            </div>
            <div class="stat-icon stat-icon-blue"><?= icon('borrow') ?></div>
          </div>

          <div class="stat-card">
            <div>
              <div class="stat-label">Unit Tersedia</div>
              <div class="stat-value"><?= format_angka($tersediaUnit) ?></div>
              <div class="stat-meta">Siap disetujui &amp; diserahkan</div>
            </div>
            <div class="stat-icon stat-icon-emerald"><?= icon('check') ?></div>
          </div>
        </section>

        <div class="alert alert-info">
          <?= icon('shield') ?>
          <div>
            Arsitektur autentikasi, RBAC, serta layanan stored procedure (<code>sp_setujui_peminjaman_unit</code>, <code>sp_proses_pengembalian</code>) telah aktif. Menu khusus Administrator tidak ditampilkan pada portal ini sesuai hak akses Petugas.
          </div>
        </div>

        <section class="card" aria-labelledby="petugas-queue-title">
          <div class="card-header">
            <h2 id="petugas-queue-title" class="card-title">Antrean Pengajuan &amp; Peminjaman Aktif (<?= count($pendingLoans) ?>)</h2>
          </div>
          <?php if ($pendingLoans === []): ?>
            <?php render_view('components/empty_state', ['title' => 'Tidak Ada Antrean', 'message' => 'Belum ada pengajuan menunggu atau peminjaman aktif saat ini.', 'iconName' => 'borrow']); ?>
          <?php else: ?>
            <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="petugas-queue-title">
              <table class="data-table responsive-stack">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Peminjam</th>
                    <th>Alat</th>
                    <th>Jumlah</th>
                    <th>Tgl Pinjam</th>
                    <th>Rencana Kembali</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($pendingLoans as $row): $sm = status_peminjaman_meta((string) $row['status']); ?>
                    <tr>
                      <td data-label="ID" class="mono fw-700">#<?= (int) $row['id_peminjaman'] ?></td>
                      <td data-label="Peminjam" class="fw-600"><?= e($row['peminjam']) ?></td>
                      <td data-label="Alat"><?= e($row['kode_alat']) ?> &mdash; <?= e($row['nama_alat']) ?></td>
                      <td data-label="Jumlah" class="tabular-nums"><?= (int) $row['jumlah'] ?> unit</td>
                      <td data-label="Tgl Pinjam" class="tabular-nums"><?= e(format_tanggal((string) $row['tgl_pinjam'])) ?></td>
                      <td data-label="Rencana Kembali" class="tabular-nums"><?= e(format_tanggal((string) $row['tgl_kembali_rencana'])) ?></td>
                      <td data-label="Status"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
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
