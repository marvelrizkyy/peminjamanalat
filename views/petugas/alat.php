<?php
declare(strict_types=1);
?>

<?php if (($mode ?? 'tools') === 'units' && !empty($selectedTool)): ?>
  <div class="page-header">
    <div>
      <span class="page-kicker">Inventaris Read-Only &bull; Unit Fisik</span>
      <h1 class="page-title"><?= e($selectedTool['nama_alat']) ?> (<?= e($selectedTool['kode_alat']) ?>)</h1>
      <p class="page-subtitle">Daftar unit fisik beserta status ketersediaan dan kondisi terkini.</p>
    </div>
    <div class="page-actions">
      <a href="<?= e(base_url('petugas/alat.php')) ?>" class="btn btn-outline">Kembali ke Daftar Alat</a>
      <a href="<?= e(base_url('petugas/scan.php')) ?>" class="btn btn-teal"><?= icon('scan') ?> <span>Scan Unit</span></a>
    </div>
  </div>

  <section class="stats-grid" aria-label="Ringkasan Unit">
    <div class="stat-card"><div><div class="stat-label">Total Unit</div><div class="stat-value"><?= format_angka($unitStats['total_unit']) ?></div></div><div class="stat-icon stat-icon-blue"><?= icon('layers') ?></div></div>
    <div class="stat-card is-featured"><div><div class="stat-label">Tersedia</div><div class="stat-value"><?= format_angka($unitStats['unit_tersedia']) ?></div></div><div class="stat-icon"><?= icon('check') ?></div></div>
    <div class="stat-card"><div><div class="stat-label">Dipinjam</div><div class="stat-value"><?= format_angka($unitStats['unit_dipinjam']) ?></div></div><div class="stat-icon stat-icon-amber"><?= icon('borrow') ?></div></div>
    <div class="stat-card"><div><div class="stat-label">Rusak</div><div class="stat-value"><?= format_angka($unitStats['unit_rusak']) ?></div></div><div class="stat-icon stat-icon-rose"><?= icon('alert') ?></div></div>
  </section>

  <section class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Barcode Unit (<?= (int) $pagination['total'] ?>)</h2>
    </div>
    <?php if ($units === []): ?>
      <?php render_view('components/empty_state', ['title' => 'Unit Tidak Ditemukan', 'message' => 'Belum ada unit fisik tercatat untuk alat ini.', 'iconName' => 'barcode']); ?>
    <?php else: ?>
      <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar Unit Alat">
        <table class="data-table responsive-stack">
          <thead>
            <tr>
              <th>Barcode Unit</th>
              <th>Kondisi</th>
              <th>Status</th>
              <th>Catatan</th>
              <th class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($units as $u):
                $cm = kondisi_alat_meta((string) $u['kondisi_unit']);
                $sm = status_unit_meta((string) $u['status_unit']);
            ?>
              <tr>
                <td data-label="Barcode Unit" class="mono fw-700"><?= e($u['barcode']) ?></td>
                <td data-label="Kondisi"><span class="badge <?= e($cm['class']) ?>"><?= e($cm['label']) ?></span></td>
                <td data-label="Status"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                <td data-label="Catatan" class="text-muted"><?= e($u['catatan'] ?: '-') ?></td>
                <td class="td-actions">
                  <div class="table-actions">
                    <a href="<?= e(base_url('petugas/scan.php?code=' . urlencode((string) $u['barcode']))) ?>" class="btn btn-outline btn-sm">
                      <?= icon('scan') ?>
                      <span>Cek di Scanner</span>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php render_view('components/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
  </section>

<?php else: ?>
  <div class="page-header">
    <div>
      <span class="page-kicker">Inventaris Read-Only</span>
      <h1 class="page-title">Cek Ketersediaan Alat &amp; Unit</h1>
      <p class="page-subtitle">Pantau stok tersedia, sedang dipinjam, dan rincian barcode unit fisik untuk verifikasi loket.</p>
    </div>
    <div class="page-actions">
      <a href="<?= e(base_url('petugas/scan.php')) ?>" class="btn btn-teal"><?= icon('scan') ?> <span>Scan Barcode</span></a>
    </div>
  </div>

  <section class="filter-bar" aria-label="Filter Alat">
    <form method="GET" action="<?= e(base_url('petugas/alat.php')) ?>" class="filter-grid">
      <div class="field">
        <label for="ptg-alat-q">Cari Alat / Barcode</label>
        <input type="search" id="ptg-alat-q" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="Nama alat, kode, barcode unit...">
      </div>
      <div class="field">
        <label for="ptg-alat-kat">Kategori</label>
        <select id="ptg-alat-kat" name="id_kategori" class="select">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id_kategori'] ?>" <?= (string) $filters['id_kategori'] === (string) $cat['id_kategori'] ? 'selected' : '' ?>>
              <?= e($cat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="ptg-alat-kond">Kondisi</label>
        <select id="ptg-alat-kond" name="kondisi" class="select">
          <option value="">Semua Kondisi</option>
          <option value="baik" <?= $filters['kondisi'] === 'baik' ? 'selected' : '' ?>>Baik</option>
          <option value="rusak ringan" <?= $filters['kondisi'] === 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
          <option value="rusak berat" <?= $filters['kondisi'] === 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
        </select>
      </div>
      <div class="flex-gap">
        <button type="submit" class="btn btn-primary"><?= icon('filter') ?> <span>Filter</span></button>
        <a href="<?= e(base_url('petugas/alat.php')) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </section>

  <section class="card">
    <div class="card-header">
      <h2 class="card-title">Daftar Alat Tersedia (<?= (int) $pagination['total'] ?>)</h2>
    </div>
    <?php if ($tools === []): ?>
      <?php render_view('components/empty_state', ['title' => 'Alat Tidak Ditemukan', 'message' => 'Tidak ada alat yang sesuai dengan filter pencarian.', 'iconName' => 'tool']); ?>
    <?php else: ?>
      <div class="table-wrapper" tabindex="0" role="region" aria-label="Tabel Inventaris Alat">
        <table class="data-table responsive-stack">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama Alat</th>
              <th>Kategori</th>
              <th>Kondisi</th>
              <th>Tersedia</th>
              <th>Dipinjam</th>
              <th>Total Aset</th>
              <th class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tools as $tool):
                $cm = kondisi_alat_meta((string) $tool['kondisi']);
                $avail = ketersediaan_alat_meta((int) $tool['stok_tersedia'], (int) $tool['sedang_dipinjam']);
            ?>
              <tr>
                <td data-label="Kode" class="mono fw-700"><?= e($tool['kode_alat']) ?></td>
                <td data-label="Nama Alat" class="fw-600"><?= e($tool['nama_alat']) ?></td>
                <td data-label="Kategori"><?= e($tool['nama_kategori']) ?></td>
                <td data-label="Kondisi"><span class="badge <?= e($cm['class']) ?>"><?= e($cm['label']) ?></span></td>
                <td data-label="Tersedia"><span class="badge <?= e($avail['class']) ?> tabular-nums"><?= (int) $tool['stok_tersedia'] ?> unit</span></td>
                <td data-label="Dipinjam" class="tabular-nums"><?= (int) $tool['sedang_dipinjam'] ?></td>
                <td data-label="Total Aset" class="tabular-nums"><?= (int) $tool['total_aset'] ?></td>
                <td class="td-actions">
                  <div class="table-actions">
                    <a href="<?= e(base_url('petugas/alat.php?id_alat=' . (int) $tool['id_alat'])) ?>" class="btn btn-outline btn-sm">
                      <?= icon('layers') ?>
                      <span>Lihat Unit (<?= (int) $tool['total_aset'] ?>)</span>
                    </a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php render_view('components/pagination', ['pagination' => $pagination]); ?>
    <?php endif; ?>
  </section>
<?php endif; ?>
