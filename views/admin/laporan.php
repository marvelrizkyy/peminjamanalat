<?php
declare(strict_types=1);

$exportQuery = static function (string $exportType) use ($type, $filters): string {
    $params = array_merge($filters, ['jenis' => $type, 'export' => $exportType]);
    $params = array_filter($params, static fn($v): bool => $v !== '' && $v !== null);
    return base_url('admin/laporan.php?' . http_build_query($params));
};
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Analitik &amp; Ekspor</span>
    <h1 class="page-title">Pusat Laporan</h1>
    <p class="page-subtitle">Laporan resmi berbasis data aktual database dengan cetak langsung, ekspor PDF, dan ekspor Excel (.xlsx).</p>
  </div>
  <div class="page-actions">
    <a href="<?= e($exportQuery('print')) ?>" target="_blank" rel="noopener" class="btn btn-outline">
      <?= icon('print') ?>
      <span>Cetak Laporan</span>
    </a>
    <a href="<?= e($exportQuery('pdf')) ?>" class="btn btn-danger">
      <?= icon('pdf') ?>
      <span>Export PDF</span>
    </a>
    <a href="<?= e($exportQuery('excel')) ?>" class="btn btn-success">
      <?= icon('excel') ?>
      <span>Export Excel</span>
    </a>
  </div>
</div>

<!-- Tabs Jenis Laporan -->
<nav class="tab-bar" aria-label="Jenis Laporan">
  <?php foreach ($types as $tKey => $tLabel): ?>
    <a
      href="<?= e(base_url('admin/laporan.php?jenis=' . urlencode($tKey))) ?>"
      class="tab-item <?= $type === $tKey ? 'is-active' : '' ?>"
      <?= $type === $tKey ? 'aria-current="page"' : '' ?>
    >
      <?= e($tLabel) ?>
    </a>
  <?php endforeach; ?>
</nav>

<section class="filter-bar" aria-label="Filter Laporan">
  <search>
    <form method="GET" action="<?= e(base_url('admin/laporan.php')) ?>" class="filter-grid">
      <input type="hidden" name="jenis" value="<?= e($type) ?>">

      <div class="field">
        <label for="lap-search">Pencarian</label>
        <input type="search" id="lap-search" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="Kata kunci...">
      </div>

      <?php if ($type !== 'alat'): ?>
        <div class="field">
          <label for="lap-tgl-awal">Tanggal Awal</label>
          <input type="date" id="lap-tgl-awal" name="tgl_awal" class="input" value="<?= e($filters['tgl_awal']) ?>">
        </div>

        <div class="field">
          <label for="lap-tgl-akhir">Tanggal Akhir</label>
          <input type="date" id="lap-tgl-akhir" name="tgl_akhir" class="input" value="<?= e($filters['tgl_akhir']) ?>">
        </div>
      <?php endif; ?>

      <?php if (in_array($type, ['alat', 'peminjaman', 'pengembalian', 'keterlambatan', 'denda'], true)): ?>
        <div class="field">
          <label for="lap-kategori">Kategori</label>
          <select id="lap-kategori" name="id_kategori" class="select">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $kat): ?>
              <option value="<?= (int) $kat['id_kategori'] ?>" <?= (string) $filters['id_kategori'] === (string) $kat['id_kategori'] ? 'selected' : '' ?>>
                <?= e($kat['nama_kategori']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>

      <?php if ($type !== 'aktivitas'): ?>
        <div class="field">
          <label for="lap-status"><?= $type === 'alat' ? 'Kondisi' : ($type === 'pengembalian' || $type === 'denda' ? 'Kondisi Kembali' : 'Status') ?></label>
          <select id="lap-status" name="status" class="select">
            <option value="">Semua</option>
            <?php if ($type === 'alat' || $type === 'pengembalian' || $type === 'denda'): ?>
              <option value="baik" <?= $filters['status'] === 'baik' ? 'selected' : '' ?>>Baik</option>
              <option value="rusak ringan" <?= $filters['status'] === 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
              <option value="rusak berat" <?= $filters['status'] === 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
            <?php elseif ($type === 'keterlambatan'): ?>
              <option value="disetujui" <?= $filters['status'] === 'disetujui' ? 'selected' : '' ?>>Aktif Terlambat</option>
              <option value="dikembalikan" <?= $filters['status'] === 'dikembalikan' ? 'selected' : '' ?>>Sudah Dikembalikan</option>
            <?php else: ?>
              <option value="menunggu" <?= $filters['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
              <option value="disetujui" <?= $filters['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
              <option value="ditolak" <?= $filters['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
              <option value="dikembalikan" <?= $filters['status'] === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
            <?php endif; ?>
          </select>
        </div>
      <?php endif; ?>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Tampilkan</span>
        </button>
        <a href="<?= e(base_url('admin/laporan.php?jenis=' . urlencode($type))) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<!-- Ringkasan KPI Laporan -->
<section class="stats-grid" aria-label="Ringkasan Hasil Laporan">
  <?php foreach ($report['kpis'] as $kpi): ?>
    <div class="stat-card">
      <div>
        <div class="stat-label"><?= e($kpi['label']) ?></div>
        <div class="stat-value" style="font-size:1.35rem;"><?= e($kpi['value']) ?></div>
      </div>
      <div class="stat-icon stat-icon-blue"><?= icon('report') ?></div>
    </div>
  <?php endforeach; ?>
</section>

<section class="card" aria-labelledby="laporan-table-heading">
  <div class="card-header">
    <h2 id="laporan-table-heading" class="card-title"><?= e($report['title']) ?> (<?= count($report['export_rows']) ?> baris)</h2>
    <span class="text-muted" style="font-size:0.8rem;"><?= e($report['summary_line']) ?></span>
  </div>

  <?php if ($report['export_rows'] === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Tidak Ada Data Laporan', 'message' => 'Tidak ada catatan untuk filter laporan yang dipilih.', 'iconName' => 'report']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="laporan-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <?php foreach ($report['headers'] as $hdr): ?>
              <th><?= e($hdr) ?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($report['export_rows'] as $row): ?>
            <tr>
              <?php foreach ($row as $ci => $cell): ?>
                <td data-label="<?= e($report['headers'][$ci] ?? '') ?>" class="tabular-nums">
                  <?= e($cell) ?>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
