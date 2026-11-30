<?php
declare(strict_types=1);

$selectedIdAlat = $selectedTool ? (int) $selectedTool['id_alat'] : 0;
$returnInputs = function () use ($filters, $selectedIdAlat): string {
    return '<input type="hidden" name="return_id_alat" value="' . (int) $selectedIdAlat . '">'
        . '<input type="hidden" name="return_search" value="' . e($filters['search']) . '">'
        . '<input type="hidden" name="return_status" value="' . e($filters['status_unit']) . '">'
        . '<input type="hidden" name="return_kondisi" value="' . e($filters['kondisi_unit']) . '">';
};
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Inventaris &bull; Unit Fisik</span>
    <h1 class="page-title">
      <?php if ($selectedTool): ?>
        <?= e($selectedTool['nama_alat']) ?> <span class="mono" style="font-size:0.8em;">(<?= e($selectedTool['kode_alat']) ?>)</span>
      <?php else: ?>
        Manajemen Unit Barang
      <?php endif; ?>
    </h1>
    <p class="page-subtitle">
      <?php if ($selectedTool): ?>
        Daftar unit fisik individual untuk <strong><?= e($selectedTool['nama_alat']) ?></strong>. Setiap unit memiliki barcode permanen dan riwayat status tersendiri.
      <?php else: ?>
        Kelola seluruh unit fisik barang per item beserta barcode unik Code 128, kondisi, status ketersediaan, dan cetak label.
      <?php endif; ?>
    </p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('admin/alat.php')) ?>" class="btn btn-outline">
      <?= icon('chevron-left') ?>
      <span>Kembali ke Data Alat</span>
    </a>
    <a href="<?= e(base_url('admin/cetak_label.php' . ($selectedIdAlat > 0 ? '?id_alat=' . $selectedIdAlat : ''))) ?>" class="btn btn-outline">
      <?= icon('print') ?>
      <span>Cetak Label</span>
    </a>
    <button type="button" class="btn btn-primary" data-unit-add data-default-alat="<?= $selectedIdAlat ?>">
      <?= icon('plus') ?>
      <span>Tambah Unit</span>
    </button>
  </div>
</div>

<!-- Kartu Statistik Unit Fisik -->
<section class="stats-grid" aria-label="Ringkasan Unit Barang">
  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Total Unit</span>
      <span class="stat-icon stat-accent-primary"><?= icon('layers') ?></span>
    </div>
    <div class="stat-value"><?= format_angka($stats['total_unit']) ?></div>
    <div class="stat-foot"><?= $selectedTool ? 'Total unit terdaftar untuk alat ini' : 'Total aset fisik terdaftar' ?></div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Unit Tersedia</span>
      <span class="stat-icon stat-accent-success"><?= icon('check') ?></span>
    </div>
    <div class="stat-value"><?= format_angka($stats['unit_tersedia']) ?></div>
    <div class="stat-foot">Siap dipinjam &amp; kondisi baik</div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Sedang Dipinjam</span>
      <span class="stat-icon stat-accent-info"><?= icon('borrow') ?></span>
    </div>
    <div class="stat-value"><?= format_angka($stats['unit_dipinjam']) ?></div>
    <div class="stat-foot">Terkait transaksi disetujui</div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Unit Rusak</span>
      <span class="stat-icon stat-accent-warning"><?= icon('alert') ?></span>
    </div>
    <div class="stat-value"><?= format_angka($stats['unit_rusak']) ?></div>
    <div class="stat-foot">Tidak tersedia untuk pinjam</div>
  </article>

  <article class="stat-card">
    <div class="stat-top">
      <span class="stat-label">Tidak Aktif</span>
      <span class="stat-icon stat-accent-danger"><?= icon('power') ?></span>
    </div>
    <div class="stat-value"><?= format_angka($stats['unit_nonaktif']) ?></div>
    <div class="stat-foot">Arsip / barcode tidak didaur ulang</div>
  </article>
</section>

<!-- Filter Bar -->
<section class="filter-bar" aria-label="Filter Daftar Unit Barang">
  <search>
    <form method="GET" action="<?= e(base_url('admin/alat_units.php')) ?>" class="filter-grid">
      <div class="field">
        <label for="unit-search">Cari Barcode / Catatan</label>
        <input type="search" id="unit-search" name="search" class="input mono" value="<?= e($filters['search']) ?>" placeholder="Contoh: ALT-002-001">
      </div>

      <div class="field">
        <label for="unit-filter-alat">Jenis Alat</label>
        <select id="unit-filter-alat" name="id_alat" class="select">
          <option value="">Semua Jenis Alat</option>
          <?php foreach ($tools as $t): ?>
            <option value="<?= (int) $t['id_alat'] ?>" <?= (string) $filters['id_alat'] === (string) $t['id_alat'] ? 'selected' : '' ?>>
              <?= e($t['kode_alat'] . ' - ' . $t['nama_alat']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="unit-filter-status">Status Unit</label>
        <select id="unit-filter-status" name="status_unit" class="select">
          <option value="">Semua Status</option>
          <option value="tersedia" <?= $filters['status_unit'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
          <option value="dipinjam" <?= $filters['status_unit'] === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
          <option value="rusak" <?= $filters['status_unit'] === 'rusak' ? 'selected' : '' ?>>Rusak</option>
          <option value="tidak aktif" <?= $filters['status_unit'] === 'tidak aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
        </select>
      </div>

      <div class="field">
        <label for="unit-filter-kondisi">Kondisi Unit</label>
        <select id="unit-filter-kondisi" name="kondisi_unit" class="select">
          <option value="">Semua Kondisi</option>
          <option value="baik" <?= $filters['kondisi_unit'] === 'baik' ? 'selected' : '' ?>>Baik</option>
          <option value="rusak ringan" <?= $filters['kondisi_unit'] === 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
          <option value="rusak berat" <?= $filters['kondisi_unit'] === 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
        </select>
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Terapkan</span>
        </button>
        <a href="<?= e(base_url('admin/alat_units.php')) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<!-- Tabel Unit Barang + Aksi Cetak Label Massal -->
<section class="card" aria-labelledby="unit-table-heading">
  <div class="card-header">
    <div>
      <h2 id="unit-table-heading" class="card-title">Daftar Unit Fisik (<?= (int) $pagination['total'] ?> unit)</h2>
      <div class="text-muted" style="font-size:0.78rem;">Centang unit di bawah untuk mencetak label sekaligus.</div>
    </div>
    <div class="flex-gap">
      <button type="button" class="btn btn-primary btn-sm" id="bulk-print-label-btn" disabled>
        <?= icon('print') ?>
        <span>Cetak Label Terpilih (<span id="bulk-print-count">0</span>)</span>
      </button>
    </div>
  </div>

  <?php if ($units === []): ?>
    <?php render_view('components/empty_state', [
        'title' => 'Belum Ada Unit',
        'message' => 'Tidak ada unit barang yang cocok dengan filter atau belum ada unit fisik yang dibuat.',
        'iconName' => 'layers',
    ]); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="unit-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th style="inline-size:42px;">
              <input type="checkbox" id="unit-select-all" aria-label="Pilih semua unit di halaman ini" style="width:16px;height:16px;accent-color:var(--ink);">
            </th>
            <th>Barcode Unit</th>
            <th>Jenis Alat</th>
            <th>Kondisi</th>
            <th>Status Unit</th>
            <th>Catatan</th>
            <th>Dibuat</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($units as $unit):
              $cm = kondisi_alat_meta((string) $unit['kondisi_unit']);
              $sm = status_unit_meta((string) $unit['status_unit']);
              $isBorrowed = $unit['status_unit'] === 'dipinjam';
              $isInactive = $unit['status_unit'] === 'tidak aktif';
          ?>
            <tr>
              <td data-label="Pilih">
                <input
                  type="checkbox"
                  class="unit-print-checkbox"
                  value="<?= (int) $unit['id_unit'] ?>"
                  aria-label="Pilih label <?= e($unit['barcode']) ?>"
                  style="width:16px;height:16px;accent-color:var(--ink);"
                >
              </td>
              <td data-label="Barcode Unit">
                <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;">
                  <span class="badge badge-primary mono fw-700"><?= e($unit['barcode']) ?></span>
                  <button
                    type="button"
                    class="btn btn-ghost btn-sm"
                    data-preview-unit-barcode='<?= e(json_encode([
                        'barcode' => $unit['barcode'],
                        'nama_alat' => $unit['nama_alat'],
                        'kode_alat' => $unit['kode_alat'],
                    ], JSON_UNESCAPED_UNICODE)) ?>'
                    title="Lihat Barcode Code 128"
                  >
                    <?= icon('barcode') ?>
                  </button>
                </div>
              </td>
              <td data-label="Jenis Alat">
                <div class="fw-600"><?= e($unit['nama_alat']) ?></div>
                <div class="mono text-muted" style="font-size:0.74rem;"><?= e($unit['kode_alat']) ?> • <?= e($unit['nama_kategori']) ?></div>
              </td>
              <td data-label="Kondisi"><span class="badge <?= e($cm['class']) ?>"><?= e($cm['label']) ?></span></td>
              <td data-label="Status Unit"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td data-label="Catatan" class="text-muted" style="max-inline-size:210px;white-space:normal;font-size:0.82rem;">
                <?= e($unit['catatan'] ?: '-') ?>
              </td>
              <td data-label="Dibuat" class="text-muted" style="font-size:0.8rem;"><?= e(format_tanggal((string) $unit['created_at'])) ?></td>
              <td class="td-actions">
                <div class="table-actions">
                  <a href="<?= e(base_url('admin/cetak_label.php?unit_ids=' . (int) $unit['id_unit'])) ?>" class="btn btn-outline btn-sm" title="Cetak label satuan">
                    <?= icon('print') ?>
                    <span>Label</span>
                  </a>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-unit-edit='<?= e(json_encode([
                        'id_unit' => (int) $unit['id_unit'],
                        'barcode' => $unit['barcode'],
                        'nama_alat' => $unit['nama_alat'],
                        'kondisi_unit' => $unit['kondisi_unit'],
                        'status_unit' => $unit['status_unit'],
                        'catatan' => $unit['catatan'] ?? '',
                    ], JSON_UNESCAPED_UNICODE)) ?>'
                    <?= $isBorrowed ? 'disabled title="Sedang dipinjam"' : '' ?>
                  >
                    <?= icon('edit') ?>
                    <span>Kondisi</span>
                  </button>
                  <?php if (!$isInactive): ?>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm"
                      data-confirm-action="<?= e(base_url('admin/alat_units.php')) ?>"
                      data-confirm-title="Nonaktifkan Unit <?= e($unit['barcode']) ?>?"
                      data-confirm-message="Unit <?= e($unit['barcode']) ?> (<?= e($unit['nama_alat']) ?>) akan ditandai Tidak Aktif dan tidak dapat dipinjam. Barcode ini tetap terkunci di arsip dan tidak akan digunakan ulang."
                      data-confirm-variant="danger"
                      data-confirm-label="Nonaktifkan Unit"
                      data-confirm-fields='<?= e(json_encode([
                          'action' => 'deactivate',
                          'id_unit' => (int) $unit['id_unit'],
                          'return_id_alat' => $selectedIdAlat,
                          'return_search' => $filters['search'],
                          'return_status' => $filters['status_unit'],
                          'return_kondisi' => $filters['kondisi_unit'],
                      ])) ?>'
                      <?= $isBorrowed ? 'disabled title="Tidak dapat dinonaktifkan saat sedang dipinjam"' : '' ?>
                    >
                      <?= icon('power') ?>
                      <span>Nonaktif</span>
                    </button>
                  <?php else: ?>
                    <form method="POST" action="<?= e(base_url('admin/alat_units.php')) ?>" style="display:inline;">
                      <?= Csrf::field() ?>
                      <input type="hidden" name="action" value="activate">
                      <input type="hidden" name="id_unit" value="<?= (int) $unit['id_unit'] ?>">
                      <?= $returnInputs() ?>
                      <button type="submit" class="btn btn-success btn-sm">
                        <?= icon('check') ?>
                        <span>Aktifkan</span>
                      </button>
                    </form>
                  <?php endif; ?>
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

<!-- Modal Tambah Unit (1 atau Banyak Sekaligus) -->
<dialog id="unit-add-modal" class="app-modal" closedby="any" aria-labelledby="unit-add-title">
  <div class="modal-header">
    <h1 id="unit-add-title" class="modal-title">Tambah Unit Barang &amp; Barcode Otomatis</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="unit-add-form" method="POST" action="<?= e(base_url('admin/alat_units.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="create_units">
    <?= $returnInputs() ?>

    <div class="modal-body">
      <div class="alert alert-info">
        Sistem akan membuat barcode unik berurutan (contoh: <code>ALT-002-016</code>, <code>ALT-002-017</code>, ...) secara otomatis dalam transaksi database dan memperbarui stok tersedia.
      </div>

      <div class="field">
        <label for="unit-add-alat">Jenis Alat <span aria-hidden="true">*</span></label>
        <select id="unit-add-alat" name="id_alat" class="select" required autofocus>
          <option value="">-- Pilih Jenis Alat --</option>
          <?php foreach ($tools as $t): ?>
            <option value="<?= (int) $t['id_alat'] ?>" <?= $selectedIdAlat === (int) $t['id_alat'] ? 'selected' : '' ?>>
              <?= e($t['kode_alat'] . ' - ' . $t['nama_alat'] . ' (Stok: ' . (int) $t['stok'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="unit-add-qty">Jumlah Unit Baru <span aria-hidden="true">*</span></label>
          <input type="number" id="unit-add-qty" name="jumlah_unit" class="input tabular-nums" min="1" max="200" step="1" value="1" required>
          <span class="field-hint">Isi 1 untuk satuan, atau mis. 10 untuk generate massal.</span>
        </div>

        <div class="field">
          <label for="unit-add-kondisi">Kondisi Awal <span aria-hidden="true">*</span></label>
          <select id="unit-add-kondisi" name="kondisi_unit" class="select" required>
            <option value="baik">Baik (langsung Tersedia)</option>
            <option value="rusak ringan">Rusak Ringan (status Rusak)</option>
            <option value="rusak berat">Rusak Berat (status Rusak)</option>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="unit-add-catatan">Catatan Unit (opsional)</label>
        <textarea id="unit-add-catatan" name="catatan" class="textarea" maxlength="255" placeholder="Mis. Pengadaan batch November, rak B2..."></textarea>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-primary">Generate Unit &amp; Barcode</button>
    </div>
  </form>
</dialog>

<!-- Modal Edit Kondisi Unit -->
<dialog id="unit-edit-modal" class="app-modal" closedby="any" aria-labelledby="unit-edit-title">
  <div class="modal-header">
    <h1 id="unit-edit-title" class="modal-title">Ubah Kondisi Unit</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="unit-edit-form" method="POST" action="<?= e(base_url('admin/alat_units.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="update_unit">
    <input type="hidden" name="id_unit" id="unit-edit-id" value="">
    <?= $returnInputs() ?>

    <div class="modal-body">
      <div class="alert alert-info" id="unit-edit-summary">Memuat unit...</div>

      <div class="field-row">
        <div class="field">
          <label for="unit-edit-kondisi">Kondisi Unit <span aria-hidden="true">*</span></label>
          <select id="unit-edit-kondisi" name="kondisi_unit" class="select" required autofocus>
            <option value="baik">Baik</option>
            <option value="rusak ringan">Rusak Ringan</option>
            <option value="rusak berat">Rusak Berat</option>
          </select>
          <span class="field-hint">Unit rusak otomatis ditandai tidak bisa dipinjam.</span>
        </div>

        <div class="field">
          <label for="unit-edit-status">Status Aktif</label>
          <select id="unit-edit-status" name="status_unit" class="select">
            <option value="">Aktif (sesuai kondisi)</option>
            <option value="tidak aktif">Tidak Aktif (Arsip)</option>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="unit-edit-catatan">Catatan Unit</label>
        <textarea id="unit-edit-catatan" name="catatan" class="textarea" maxlength="255"></textarea>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-primary">Simpan Perubahan Unit</button>
    </div>
  </form>
</dialog>

<!-- Modal Preview Barcode Code 128 -->
<dialog id="unit-barcode-preview-modal" class="app-modal" closedby="any" aria-labelledby="unit-bc-preview-title">
  <div class="modal-header">
    <h1 id="unit-bc-preview-title" class="modal-title">Pratinjau Barcode Label Unit</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <div class="modal-body text-center" id="unit-bc-preview-body"></div>
  <div class="modal-footer">
    <button type="button" class="btn btn-primary" data-dialog-close autofocus>Tutup</button>
  </div>
</dialog>
