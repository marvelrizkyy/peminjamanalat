<?php
declare(strict_types=1);
$initialCode = $initialCode ?? '';
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Inventaris &amp; Barcode Unit</span>
    <h1 class="page-title">Data Alat &amp; Scan Barcode</h1>
    <p class="page-subtitle">Kelola inventaris dari view <code>v_inventaris_alat</code> sekaligus pindai barcode unit, alat, atau nota transaksi.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('admin/alat_units.php')) ?>" class="btn btn-outline">
      <?= icon('layers') ?>
      <span>Kelola Semua Unit</span>
    </a>
    <button type="button" class="btn btn-teal" id="focus-scanner-btn">
      <?= icon('scan') ?>
      <span>Scan Barcode</span>
    </button>
    <button type="button" class="btn btn-primary" data-alat-add>
      <?= icon('plus') ?>
      <span>Tambah Alat</span>
    </button>
  </div>
</div>

<!-- Panel Scan Barcode Terintegrasi -->
<section id="scanner-panel" class="card mb-2" aria-labelledby="scanner-input-heading">
  <div class="card-header">
    <div>
      <h2 id="scanner-input-heading" class="card-title">Scan Barcode Unit, Alat &amp; Nota</h2>
      <div class="text-muted" style="font-size:0.8rem;">Pindai barcode unit (<code>ALT-002-001</code>), kode jenis alat (<code>ALT-001</code>), atau kode nota (<code>PJM-x</code> / <code>KMB-x</code>) dengan scanner USB, kamera, atau gambar.</div>
    </div>
    <div class="flex-gap">
      <span class="badge badge-primary">USB / Kamera / Manual</span>
      <button type="button" id="clear-scan-result-btn" class="btn btn-outline btn-sm" hidden>Tutup Hasil</button>
    </div>
  </div>
  <div class="card-body">
    <form id="barcode-scan-form" autocomplete="off">
      <div style="display:flex;flex-wrap:wrap;gap:0.65rem;align-items:center;">
        <div style="flex:1 1 280px;min-inline-size:0;max-inline-size:100%;display:flex;flex-wrap:wrap;gap:0.5rem;">
          <input
            type="search"
            id="scan-code-input"
            name="code"
            class="input mono"
            style="flex:1 1 200px;min-inline-size:0;"
            value="<?= e($initialCode) ?>"
            placeholder="Arahkan scanner USB atau ketik mis. ALT-001 / PJM-3"
            autocorrect="off"
            autocapitalize="characters"
            spellcheck="false"
            aria-label="Kode barcode alat atau nota"
          >
          <button type="submit" class="btn btn-primary">
            <?= icon('scan') ?>
            <span>Scan / Cari</span>
          </button>
        </div>

        <div class="flex-gap">
          <button type="button" id="camera-start-btn" class="btn btn-outline">
            <?= icon('camera') ?>
            <span>Aktifkan Kamera</span>
          </button>
          <button type="button" id="camera-stop-btn" class="btn btn-danger" hidden>
            <?= icon('x') ?>
            <span>Matikan Kamera</span>
          </button>
          <label class="btn btn-outline" for="barcode-image-input" style="cursor:pointer;">
            <?= icon('barcode') ?>
            <span>Scan Gambar</span>
          </label>
          <input type="file" id="barcode-image-input" accept="image/*" class="visually-hidden">
        </div>
      </div>
    </form>

    <div id="camera-status" class="alert alert-info mt-2" role="status" hidden></div>

    <div id="camera-viewport-wrap" hidden style="position:relative;max-inline-size:480px;border-radius:var(--radius-md);overflow:hidden;border:2px solid var(--accent);background:#000;margin-block-start:0.85rem;">
      <video id="camera-video" playsinline muted style="inline-size:100%;max-block-size:260px;object-fit:cover;display:block;"></video>
      <div style="position:absolute;inset:18% 12%;border:2px dashed #087F78;border-radius:12px;pointer-events:none;box-shadow:0 0 0 9999px rgba(32,43,44,0.28);"></div>
    </div>

    <div class="mt-2" id="scan-history-wrap" hidden>
      <div class="text-muted fw-600" style="font-size:0.78rem;margin-block-end:0.35rem;">Riwayat Scan Sesi Ini:</div>
      <div id="scan-history-list" class="flex-gap"></div>
    </div>

    <div id="scan-result-container" hidden style="margin-block-start:1rem;padding-block-start:1rem;border-block-start:1px solid var(--border-subtle);">
      <div id="scan-result-body"></div>
    </div>
  </div>
</section>

<section class="filter-bar" aria-label="Pencarian dan Filter Inventaris Alat">
  <search>
    <form method="GET" action="<?= e(base_url('admin/alat.php')) ?>" class="filter-grid">
      <div class="field">
        <label for="alat-search">Cari Alat / Barcode Unit</label>
        <input type="search" id="alat-search" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="Kode, barcode unit (ALT-002-001), atau nama alat...">
      </div>

      <div class="field">
        <label for="alat-filter-kategori">Kategori</label>
        <select id="alat-filter-kategori" name="id_kategori" class="select">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $kat): ?>
            <option value="<?= (int) $kat['id_kategori'] ?>" <?= (string) $filters['id_kategori'] === (string) $kat['id_kategori'] ? 'selected' : '' ?>>
              <?= e($kat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="alat-filter-kondisi">Kondisi</label>
        <select id="alat-filter-kondisi" name="kondisi" class="select">
          <option value="">Semua Kondisi</option>
          <option value="baik" <?= $filters['kondisi'] === 'baik' ? 'selected' : '' ?>>Baik</option>
          <option value="rusak ringan" <?= $filters['kondisi'] === 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
          <option value="rusak berat" <?= $filters['kondisi'] === 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
        </select>
      </div>

      <div class="field">
        <label for="alat-filter-sort">Urutkan</label>
        <select id="alat-filter-sort" name="sort" class="select">
          <option value="terbaru" <?= $filters['sort'] === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
          <option value="stok_asc" <?= $filters['sort'] === 'stok_asc' ? 'selected' : '' ?>>Stok Terendah</option>
          <option value="stok_desc" <?= $filters['sort'] === 'stok_desc' ? 'selected' : '' ?>>Stok Tertinggi</option>
          <option value="nama_asc" <?= $filters['sort'] === 'nama_asc' ? 'selected' : '' ?>>Nama (A–Z)</option>
          <option value="kode_asc" <?= $filters['sort'] === 'kode_asc' ? 'selected' : '' ?>>Kode Alat (A–Z)</option>
        </select>
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Terapkan</span>
        </button>
        <a href="<?= e(base_url('admin/alat.php')) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<section class="card" aria-labelledby="alat-table-heading">
  <div class="card-header">
    <h2 id="alat-table-heading" class="card-title">Inventaris Alat (<?= (int) $pagination['total'] ?>)</h2>
  </div>

  <?php if ($tools === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Alat Tidak Ditemukan', 'message' => 'Tidak ada alat yang sesuai dengan filter pencarian.', 'iconName' => 'tool']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="alat-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Barcode</th>
            <th>Nama Alat</th>
            <th>Kategori</th>
            <th>Kondisi</th>
            <th>Tersedia</th>
            <th>Dipinjam</th>
            <th>Total Aset</th>
            <th>Ketersediaan</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tools as $tool):
              $cm = kondisi_alat_meta((string) $tool['kondisi']);
              $avail = ketersediaan_alat_meta((int) $tool['stok_tersedia'], (int) $tool['sedang_dipinjam']);
              $bcText = (string) ($tool['barcode'] ?: $tool['kode_alat']);
          ?>
            <tr>
              <td data-label="Kode" class="mono fw-600"><?= e($tool['kode_alat']) ?></td>
              <td data-label="Barcode">
                <button
                  type="button"
                  class="btn btn-ghost btn-sm mono"
                  data-quick-scan="<?= e($bcText) ?>"
                  title="Pindai & cek transaksi untuk <?= e($bcText) ?>"
                  style="padding:0.2rem 0.45rem;min-block-size:30px;"
                >
                  <?= icon('barcode') ?>
                  <span><?= e($bcText) ?></span>
                </button>
              </td>
              <td data-label="Nama Alat">
                <div class="fw-600"><?= e($tool['nama_alat']) ?></div>
                <div class="text-muted mono" style="font-size:0.74rem;">
                  Total <?= (int) $tool['total_aset'] ?> unit
                  <?php if ((int) ($tool['unit_rusak'] ?? 0) > 0): ?>
                    • <span style="color:var(--danger);"><?= (int) $tool['unit_rusak'] ?> rusak</span>
                  <?php endif; ?>
                </div>
              </td>
              <td data-label="Kategori"><?= e($tool['nama_kategori']) ?></td>
              <td data-label="Kondisi"><span class="badge <?= e($cm['class']) ?>"><?= e($cm['label']) ?></span></td>
              <td data-label="Tersedia" class="tabular-nums fw-700"><?= (int) $tool['stok_tersedia'] ?></td>
              <td data-label="Dipinjam" class="tabular-nums"><?= (int) $tool['sedang_dipinjam'] ?></td>
              <td data-label="Total Aset" class="tabular-nums"><?= (int) $tool['total_aset'] ?></td>
              <td data-label="Ketersediaan"><span class="badge <?= e($avail['class']) ?>"><?= e($avail['label']) ?></span></td>
              <td class="td-actions">
                <div class="table-actions">
                  <a href="<?= e(base_url('admin/alat_units.php?id_alat=' . (int) $tool['id_alat'])) ?>" class="btn btn-teal btn-sm" title="Kelola daftar unit &amp; tambah unit barcode">
                    <?= icon('layers') ?>
                    <span>Unit (<?= (int) $tool['total_aset'] ?>)</span>
                  </a>
                  <button type="button" class="btn btn-outline btn-sm" data-quick-scan="<?= e($bcText) ?>" title="Cek transaksi barcode">
                    <?= icon('scan') ?>
                    <span>Scan</span>
                  </button>
                  <button type="button" class="btn btn-outline btn-sm" data-alat-detail="<?= (int) $tool['id_alat'] ?>">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-alat-edit='<?= e(json_encode([
                        'id_alat' => (int) $tool['id_alat'],
                        'id_kategori' => (int) $tool['id_kategori'],
                        'kode_alat' => $tool['kode_alat'],
                        'barcode' => $tool['barcode'] ?? '',
                        'nama_alat' => $tool['nama_alat'],
                        'stok' => (int) $tool['stok_tersedia'],
                        'kondisi' => $tool['kondisi'],
                        'keterangan' => $tool['keterangan'] ?? '',
                    ], JSON_UNESCAPED_UNICODE)) ?>'
                  >
                    <?= icon('edit') ?>
                    <span>Edit</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    data-confirm-action="<?= e(base_url('admin/alat.php')) ?>"
                    data-confirm-title="Hapus Alat?"
                    data-confirm-message="Yakin ingin menghapus alat '<?= e($tool['nama_alat']) ?>'? Alat yang sudah pernah dipinjam tidak dapat dihapus."
                    data-confirm-variant="danger"
                    data-confirm-label="Hapus Alat"
                    data-confirm-fields='<?= e(json_encode(['action' => 'delete', 'id_alat' => (int) $tool['id_alat']])) ?>'
                    aria-label="Hapus <?= e($tool['nama_alat']) ?>"
                  >
                    <?= icon('trash') ?>
                  </button>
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

<!-- Modal Tambah / Edit Alat -->
<dialog id="alat-form-modal" class="app-modal" closedby="any" aria-labelledby="alat-modal-title">
  <div class="modal-header">
    <h1 id="alat-modal-title" class="modal-title">Tambah Alat</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="alat-form" method="POST" action="<?= e(base_url('admin/alat.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" id="alat-form-action" value="create">
    <input type="hidden" name="id_alat" id="alat-form-id" value="">

    <div class="modal-body">
      <div class="field-row">
        <div class="field">
          <label for="alat-kategori">Kategori <span aria-hidden="true">*</span></label>
          <select id="alat-kategori" name="id_kategori" class="select" required autofocus>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach ($categories as $kat): ?>
              <option value="<?= (int) $kat['id_kategori'] ?>"><?= e($kat['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="alat-kode">Kode Alat <span aria-hidden="true">*</span></label>
          <input type="text" id="alat-kode" name="kode_alat" class="input mono" minlength="2" maxlength="20" autocorrect="off" autocapitalize="characters" spellcheck="false" required placeholder="Contoh: ALT-010">
        </div>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="alat-nama">Nama Alat <span aria-hidden="true">*</span></label>
          <input type="text" id="alat-nama" name="nama_alat" class="input" minlength="2" maxlength="100" required>
        </div>

        <div class="field">
          <label for="alat-barcode">Barcode Jenis Barang</label>
          <input type="text" id="alat-barcode" name="barcode" class="input mono" maxlength="30" autocorrect="off" spellcheck="false" placeholder="Opsional (otomatis = kode alat)">
          <span class="field-hint">Barcode per unit fisik otomatis berbentuk <code>&lt;KODE_ALAT&gt;-001</code>, <code>-002</code>, dst.</span>
        </div>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="alat-stok" id="alat-stok-label">Jumlah Unit Awal <span aria-hidden="true">*</span></label>
          <input type="number" id="alat-stok" name="stok" class="input tabular-nums" min="0" step="1" value="1" required>
          <span class="field-hint" id="alat-stok-hint">Menentukan jumlah unit fisik awal yang langsung dibuatkan barcode unik.</span>
        </div>

        <div class="field">
          <label for="alat-kondisi">Kondisi <span aria-hidden="true">*</span></label>
          <select id="alat-kondisi" name="kondisi" class="select" required>
            <option value="baik">Baik</option>
            <option value="rusak ringan">Rusak Ringan</option>
            <option value="rusak berat">Rusak Berat</option>
          </select>
        </div>
      </div>

      <div class="field">
        <label for="alat-keterangan">Keterangan</label>
        <textarea id="alat-keterangan" name="keterangan" class="textarea" maxlength="255" placeholder="Catatan spesifikasi atau lokasi penyimpanan..."></textarea>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-primary">Simpan Alat</button>
    </div>
  </form>
</dialog>

<!-- Modal Detail & Barcode Alat -->
<dialog id="alat-detail-modal" class="app-modal modal-lg" closedby="any" aria-labelledby="alat-detail-title">
  <div class="modal-header">
    <h1 id="alat-detail-title" class="modal-title">Detail Inventaris &amp; Barcode Alat</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="alat-detail-body">
    <p class="text-muted">Memuat detail alat...</p>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-primary" data-dialog-close autofocus>Tutup</button>
  </div>
</dialog>

<!-- Modal Aksi Cepat Scanner (Setujui / Tolak / Kembalikan) -->
<dialog id="scan-approve-modal" class="app-modal" closedby="any" aria-labelledby="scan-approve-title">
  <div class="modal-header">
    <h1 id="scan-approve-title" class="modal-title">Setujui Peminjaman</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form method="POST" action="<?= e(base_url('admin/alat.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="approve">
    <input type="hidden" name="id_peminjaman" id="scan-approve-id" value="">
    <input type="hidden" name="return_code" class="scan-return-code" value="">
    <div class="modal-body">
      <div id="scan-approve-summary" class="alert alert-info"></div>
      <div class="field">
        <label for="scan-approve-note">Catatan Persetujuan (opsional)</label>
        <textarea id="scan-approve-note" name="catatan" class="textarea" maxlength="255"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close autofocus>Batal</button>
      <button type="submit" class="btn btn-success">Konfirmasi Setujui</button>
    </div>
  </form>
</dialog>

<dialog id="scan-reject-modal" class="app-modal" closedby="any" aria-labelledby="scan-reject-title">
  <div class="modal-header">
    <h1 id="scan-reject-title" class="modal-title">Tolak Peminjaman</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form method="POST" action="<?= e(base_url('admin/alat.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="reject">
    <input type="hidden" name="id_peminjaman" id="scan-reject-id" value="">
    <input type="hidden" name="return_code" class="scan-return-code" value="">
    <div class="modal-body">
      <div id="scan-reject-summary" class="alert alert-warning"></div>
      <div class="field">
        <label for="scan-reject-note">Alasan Penolakan <span aria-hidden="true">*</span></label>
        <textarea id="scan-reject-note" name="catatan" class="textarea" maxlength="255" required></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
    </div>
  </form>
</dialog>

<dialog id="scan-return-modal" class="app-modal" closedby="any" aria-labelledby="scan-return-title">
  <div class="modal-header">
    <h1 id="scan-return-title" class="modal-title">Proses Pengembalian Alat</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form method="POST" action="<?= e(base_url('admin/alat.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="process_return">
    <input type="hidden" name="id_peminjaman" id="scan-return-id" value="">
    <input type="hidden" name="return_code" class="scan-return-code" value="">
    <div class="modal-body">
      <div id="scan-return-summary" class="alert alert-info"></div>
      <div class="field-row">
        <div class="field">
          <label for="scan-ret-date">Tanggal Dikembalikan <span aria-hidden="true">*</span></label>
          <input type="date" id="scan-ret-date" name="tgl_kembali" class="input" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="field">
          <label for="scan-ret-kondisi">Kondisi Alat Saat Kembali <span aria-hidden="true">*</span></label>
          <select id="scan-ret-kondisi" name="kondisi_kembali" class="select" required>
            <option value="baik">Baik</option>
            <option value="rusak ringan">Rusak Ringan</option>
            <option value="rusak berat">Rusak Berat</option>
          </select>
        </div>
      </div>
      <div id="scan-ret-denda-box" class="alert alert-info">Menghitung keterlambatan &amp; denda...</div>
      <div class="field">
        <label for="scan-ret-note">Catatan Pengembalian (opsional)</label>
        <textarea id="scan-ret-note" name="catatan" class="textarea" maxlength="255"></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-success">Proses &amp; Pulihkan Stok</button>
    </div>
  </form>
</dialog>
