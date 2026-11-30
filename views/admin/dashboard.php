<?php
declare(strict_types=1);

$totalUnitKondisi = max(1, (int) $stats['total_stok_tersedia']);
$namaUser = (string) ($currentUser['nama_lengkap'] ?? 'Administrator');
$unitRusakDanNonaktif = (int) ($stats['total_unit_rusak'] ?? 0) + (int) ($stats['total_unit_nonaktif'] ?? 0);

$makeInitials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: ['U'];
    $first = mb_substr($parts[0], 0, 1, 'UTF-8');
    $second = isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : mb_substr($parts[0], 1, 1, 'UTF-8');
    return strtoupper($first . $second);
};
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Halo, <?= e($namaUser) ?> &mdash; Ringkasan Inventaris</h1>
    <p class="page-subtitle">Pantau ketersediaan alat, unit fisik, persetujuan peminjaman, pengembalian, serta aktivitas terbaru.</p>
  </div>
</div>

<!-- Hero Row: 1 Kartu Teal Utama + 2 Kartu Putih + Panel Aksi Kuning -->
<section aria-label="Ringkasan Utama Inventaris" class="hero-kpi-shell">
  <div class="hero-kpi-cards">
    <a href="<?= e(base_url('admin/alat_units.php?status_unit=tersedia')) ?>" class="stat-card is-featured">
      <div>
        <div class="stat-label">Unit Tersedia</div>
        <div class="stat-value"><?= format_angka($stats['total_stok_tersedia']) ?></div>
        <div class="stat-meta">Dari <?= format_angka($stats['total_aset']) ?> total unit terdaftar</div>
      </div>
      <div class="stat-icon"><?= icon('check') ?></div>
    </a>

    <a href="<?= e(base_url('admin/alat.php')) ?>" class="stat-card">
      <div>
        <div class="stat-label">Jumlah Jenis Alat</div>
        <div class="stat-value"><?= format_angka($stats['total_alat']) ?></div>
        <div class="stat-meta"><?= format_angka($stats['total_kategori']) ?> kategori &bull; <?= format_angka($stats['total_pengguna']) ?> pengguna</div>
      </div>
      <div class="stat-icon stat-icon-blue"><?= icon('tool') ?></div>
    </a>

    <a href="<?= e(base_url('admin/peminjaman.php?status=menunggu')) ?>" class="stat-card <?= (int) $stats['peminjaman_menunggu'] > 0 ? 'stat-highlight' : '' ?>">
      <div>
        <div class="stat-label">Menunggu Persetujuan</div>
        <div class="stat-value"><?= format_angka($stats['peminjaman_menunggu']) ?></div>
        <div class="stat-meta"><?= format_angka($stats['total_sedang_dipinjam']) ?> unit sedang dipinjam</div>
      </div>
      <div class="stat-icon stat-icon-amber"><?= icon('clock') ?></div>
    </a>
  </div>

  <div class="hero-cta-panel">
    <a href="<?= e(base_url('admin/peminjaman.php?status=menunggu')) ?>" class="btn btn-primary" style="inline-size:100%;">
      <?= icon('borrow') ?>
      <span>Tinjau Pengajuan (<?= (int) $stats['peminjaman_menunggu'] ?>)</span>
    </a>
    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0.5rem;">
      <a href="<?= e(base_url('admin/alat.php#scanner-panel')) ?>" class="btn btn-teal btn-sm">
        <?= icon('scan') ?>
        <span>Scan Unit</span>
      </a>
      <a href="<?= e(base_url('admin/cetak_label.php')) ?>" class="btn btn-outline btn-sm">
        <?= icon('print') ?>
        <span>Cetak Label</span>
      </a>
    </div>
  </div>
</section>

<!-- Baris KPI Sekunder (Statistik Operasional & Unit Fisik) -->
<section aria-label="Statistik Inventaris dan Transaksi" class="stats-grid">
  <a href="<?= e(base_url('admin/alat_units.php')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Total Unit Barang</div>
      <div class="stat-value"><?= format_angka($stats['total_aset']) ?></div>
      <div class="stat-meta">Barcode unit unik</div>
    </div>
    <div class="stat-icon stat-icon-blue"><?= icon('layers') ?></div>
  </a>

  <a href="<?= e(base_url('admin/alat_units.php?status_unit=dipinjam')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Unit Sedang Dipinjam</div>
      <div class="stat-value"><?= format_angka($stats['total_sedang_dipinjam']) ?></div>
      <div class="stat-meta"><?= format_angka($stats['peminjaman_disetujui']) ?> transaksi aktif</div>
    </div>
    <div class="stat-icon stat-icon-sky"><?= icon('borrow') ?></div>
  </a>

  <a href="<?= e(base_url('admin/pengembalian.php')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Total Pengembalian</div>
      <div class="stat-value"><?= format_angka($stats['total_pengembalian']) ?></div>
      <div class="stat-meta">Denda: <?= e(format_rupiah($stats['total_denda'])) ?></div>
    </div>
    <div class="stat-icon stat-icon-emerald"><?= icon('return') ?></div>
  </a>

  <a href="<?= e(base_url('admin/alat_units.php?status_unit=rusak')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Unit Rusak / Nonaktif</div>
      <div class="stat-value"><?= format_angka($unitRusakDanNonaktif) ?></div>
      <div class="stat-meta"><?= format_angka($stats['total_unit_rusak']) ?> rusak &bull; <?= format_angka($stats['total_unit_nonaktif']) ?> nonaktif</div>
    </div>
    <div class="stat-icon stat-icon-rose"><?= icon('alert') ?></div>
  </a>

  <a href="<?= e(base_url('admin/alat.php?sort=stok_asc')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Stok Menipis (&le; <?= LOW_STOCK_THRESHOLD ?>)</div>
      <div class="stat-value"><?= format_angka($stats['stok_menipis']) ?></div>
      <div class="stat-meta">Jenis alat perlu dicek</div>
    </div>
    <div class="stat-icon stat-icon-amber"><?= icon('package') ?></div>
  </a>
</section>

<!-- 3 Panel Feed Referensi: Peminjaman Terbaru | Aktivitas Sistem | Stok Rendah & Kondisi -->
<div class="grid-saas-3">
  <section class="card" aria-labelledby="recent-loans-title">
    <div class="card-header">
      <h2 id="recent-loans-title" class="card-title">Peminjaman Terbaru</h2>
      <a href="<?= e(base_url('admin/peminjaman.php')) ?>" class="btn btn-ghost btn-sm" style="color:var(--primary);">Lihat Semua</a>
    </div>
    <div class="card-body">
      <div style="margin-block-end:0.85rem;">
        <input
          type="search"
          class="input"
          data-list-filter="#dash-recent-loans-list"
          placeholder="Filter cepat peminjaman..."
          aria-label="Filter cepat daftar peminjaman terbaru"
          style="min-block-size:38px;border-radius:10px;"
        >
      </div>
      <?php if ($recentLoans === []): ?>
        <?php render_view('components/empty_state', ['title' => 'Belum Ada Peminjaman', 'message' => 'Belum ada transaksi peminjaman tercatat.', 'iconName' => 'borrow']); ?>
      <?php else: ?>
        <ul id="dash-recent-loans-list" class="saas-list">
          <?php foreach ($recentLoans as $idx => $loan):
              $sm = status_peminjaman_meta((string) $loan['status']);
              $sqClass = ($idx % 2 === 0) ? 'code-square-teal' : 'code-square-yellow';
          ?>
            <li class="saas-list-item" data-filter-text="<?= e(strtolower($loan['peminjam'] . ' ' . $loan['nama_alat'] . ' ' . $loan['status'] . ' #' . $loan['id_peminjaman'])) ?>">
              <div class="saas-list-left">
                <span class="code-square <?= $sqClass ?>"><?= e($makeInitials((string) $loan['peminjam'])) ?></span>
                <div style="min-inline-size:0;">
                  <div class="saas-list-title"><?= e($loan['peminjam']) ?></div>
                  <div class="saas-list-sub"><?= (int) $loan['jumlah'] ?> unit &bull; <?= e($loan['nama_alat']) ?></div>
                </div>
              </div>
              <div class="saas-list-right">
                <span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span>
                <span class="text-muted tabular-nums" style="font-size:0.71rem;"><?= e(format_tanggal((string) $loan['tgl_kembali_rencana'])) ?></span>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </section>

  <section class="card" aria-labelledby="recent-activity-title">
    <div class="card-header">
      <h2 id="recent-activity-title" class="card-title">Aktivitas Terbaru</h2>
      <a href="<?= e(base_url('admin/log_aktivitas.php')) ?>" class="btn btn-ghost btn-sm" style="color:var(--primary);">Lihat Log</a>
    </div>
    <div class="card-body">
      <div style="margin-block-end:0.85rem;">
        <input
          type="search"
          class="input"
          data-list-filter="#dash-recent-activity-list"
          placeholder="Filter cepat aktivitas..."
          aria-label="Filter cepat aktivitas terbaru"
          style="min-block-size:38px;border-radius:10px;"
        >
      </div>
      <?php if ($recentActivities === []): ?>
        <?php render_view('components/empty_state', ['title' => 'Belum Ada Aktivitas', 'message' => 'Riwayat aktivitas sistem masih kosong.', 'iconName' => 'activity']); ?>
      <?php else: ?>
        <ul id="dash-recent-activity-list" class="saas-list">
          <?php foreach ($recentActivities as $idx => $act):
              $sqClass = ($idx % 2 === 0) ? 'code-square-soft' : 'code-square-teal';
          ?>
            <li class="saas-list-item" data-filter-text="<?= e(strtolower($act['nama_user'] . ' ' . $act['aktivitas'] . ' ' . ($act['keterangan'] ?? ''))) ?>">
              <div class="saas-list-left">
                <span class="code-square <?= $sqClass ?>"><?= e($makeInitials((string) $act['nama_user'])) ?></span>
                <div style="min-inline-size:0;">
                  <div class="saas-list-title"><?= e($act['nama_user']) ?></div>
                  <div class="saas-list-sub"><?= e($act['keterangan'] ?? $act['aktivitas']) ?></div>
                </div>
              </div>
              <div class="saas-list-right">
                <span class="badge badge-info" style="font-size:0.68rem;"><?= e($act['aktivitas']) ?></span>
                <time class="text-muted tabular-nums" style="font-size:0.7rem;"><?= e(format_tanggal((string) $act['waktu'], true)) ?></time>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </section>

  <div style="display:flex;flex-direction:column;gap:1.15rem;">
    <section class="card" aria-labelledby="low-stock-title">
      <div class="card-header">
        <h2 id="low-stock-title" class="card-title">Stok Menipis</h2>
        <a href="<?= e(base_url('admin/alat.php?sort=stok_asc')) ?>" class="btn btn-ghost btn-sm" style="color:var(--primary);">Kelola</a>
      </div>
      <div class="card-body">
        <?php if ($lowStockTools === []): ?>
          <?php render_view('components/empty_state', ['title' => 'Semua Stok Aman', 'message' => 'Seluruh alat memiliki stok memadai.', 'iconName' => 'check']); ?>
        <?php else: ?>
          <ul class="saas-list">
            <?php foreach ($lowStockTools as $idx => $tool):
                $km = ketersediaan_alat_meta((int) $tool['stok_tersedia'], (int) $tool['sedang_dipinjam']);
            ?>
              <li class="saas-list-item" style="padding:0.6rem 0.75rem;">
                <div class="saas-list-left">
                  <span class="mono fw-700 text-muted" style="font-size:0.78rem;"><?= str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                  <div style="min-inline-size:0;">
                    <div class="saas-list-title"><?= e($tool['nama_alat']) ?></div>
                    <div class="saas-list-sub mono"><?= e($tool['kode_alat']) ?> &bull; Dipinjam: <?= (int) $tool['sedang_dipinjam'] ?></div>
                  </div>
                </div>
                <div class="saas-list-right">
                  <span class="badge <?= e($km['class']) ?> tabular-nums"><?= (int) $tool['stok_tersedia'] ?> unit</span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </section>

    <section class="card" aria-labelledby="condition-summary-title">
      <div class="card-header">
        <h2 id="condition-summary-title" class="card-title">Kondisi Alat</h2>
        <span class="badge badge-neutral tabular-nums"><?= format_angka($stats['total_stok_tersedia']) ?> unit</span>
      </div>
      <div class="card-body" style="display:flex;flex-direction:column;gap:0.9rem;">
        <?php
          $condBlocks = [
              'baik' => ['label' => 'Baik', 'color' => '#2EAD79', 'badge' => 'badge-success'],
              'rusak ringan' => ['label' => 'Rusak Ringan', 'color' => '#E9A23B', 'badge' => 'badge-warning'],
              'rusak berat' => ['label' => 'Rusak Berat', 'color' => '#E05B5B', 'badge' => 'badge-danger'],
          ];
          foreach ($condBlocks as $cKey => $cMeta):
              $info = $conditionSummary[$cKey] ?? ['jumlah_jenis' => 0, 'total_unit' => 0];
              $pct = round(($info['total_unit'] / $totalUnitKondisi) * 100);
        ?>
          <div>
            <div class="flex-between" style="margin-block-end:0.3rem;font-size:0.8rem;">
              <span class="badge <?= e($cMeta['badge']) ?>"><?= e($cMeta['label']) ?></span>
              <strong class="tabular-nums"><?= format_angka($info['total_unit']) ?> unit (<?= $pct ?>%)</strong>
            </div>
            <div class="progress-track">
              <div class="progress-fill" style="inline-size:<?= $pct ?>%;background:<?= e($cMeta['color']) ?>;"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</div>

<!-- Grafik Interaktif -->
<div class="grid-2 grid-2-charts">
  <section class="card" aria-labelledby="chart-period-title">
    <div class="card-header">
      <div>
        <h2 id="chart-period-title" class="card-title">Tren Peminjaman &amp; Pengembalian</h2>
        <div class="text-muted" style="font-size:0.78rem;">Agregasi transaksi aktual dari database</div>
      </div>
      <div class="flex-gap" role="group" aria-label="Pilih periode grafik">
        <?php foreach (['7d' => '7 Hari', '30d' => '30 Hari', '6m' => '6 Bulan', '12m' => '12 Bulan'] as $pKey => $pLabel): ?>
          <button
            type="button"
            class="btn btn-sm <?= $period === $pKey ? 'btn-teal' : 'btn-outline' ?>"
            data-period-btn="<?= e($pKey) ?>"
          >
            <?= e($pLabel) ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card-body">
      <div class="flex-gap mb-2" style="font-size:0.8rem;font-weight:600;color:var(--text-secondary);">
        <span class="flex-gap"><span style="inline-size:11px;block-size:11px;border-radius:4px;background:#087F78;display:inline-block;"></span> Peminjaman</span>
        <span class="flex-gap"><span style="inline-size:11px;block-size:11px;border-radius:4px;background:#FFD34E;display:inline-block;"></span> Pengembalian</span>
      </div>
      <div id="period-chart-wrap" class="chart-container"></div>
    </div>
  </section>

  <section class="card" aria-labelledby="chart-status-title">
    <div class="card-header">
      <div>
        <h2 id="chart-status-title" class="card-title">Distribusi Status Peminjaman</h2>
        <div class="text-muted" style="font-size:0.78rem;">Proporsi status seluruh transaksi</div>
      </div>
    </div>
    <div class="card-body" style="display:flex;flex-direction:column;align-items:center;gap:1.1rem;">
      <div id="status-donut-wrap"></div>
      <div style="inline-size:100%;display:grid;grid-template-columns:repeat(2, minmax(0,1fr));gap:0.65rem;">
        <?php
          $statusItems = [
              ['label' => 'Menunggu', 'color' => '#FFD34E', 'val' => (int) ($statusDist['menunggu'] ?? 0)],
              ['label' => 'Disetujui', 'color' => '#087F78', 'val' => (int) ($statusDist['disetujui'] ?? 0)],
              ['label' => 'Dikembalikan', 'color' => '#2EAD79', 'val' => (int) ($statusDist['dikembalikan'] ?? 0)],
              ['label' => 'Ditolak', 'color' => '#E05B5B', 'val' => (int) ($statusDist['ditolak'] ?? 0)],
          ];
          foreach ($statusItems as $si):
        ?>
          <div style="display:flex;align-items:center;justify-content:space-between;padding:0.5rem 0.75rem;border-radius:var(--radius-md);border:1px solid var(--border-subtle);background:var(--bg-surface-soft);font-size:0.8rem;">
            <span class="flex-gap">
              <span style="inline-size:10px;block-size:10px;border-radius:50%;background:<?= e($si['color']) ?>;display:inline-block;"></span>
              <?= e($si['label']) ?>
            </span>
            <strong class="tabular-nums"><?= $si['val'] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
</div>

<script id="dashboard-chart-payload" type="application/json"><?= json_encode(['series' => $periodSeries, 'status_distribution' => $statusDist], JSON_UNESCAPED_UNICODE) ?></script>
