<?php
declare(strict_types=1);
$portalPrefix = $portalPrefix ?? 'admin';
$scanUrl = $portalPrefix === 'petugas' ? 'petugas/scan.php' : 'admin/alat.php#scanner-panel';
$selfUrl = $portalPrefix . '/peminjaman.php';
$returnUrl = $portalPrefix . '/pengembalian.php';
$notaBase = $portalPrefix . '/nota.php';
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Transaksi Peminjaman</span>
    <h1 class="page-title"><?= e($portalPrefix === 'petugas' ? 'Peminjaman & Verifikasi' : 'Data Peminjaman') ?></h1>
    <p class="page-subtitle"><?= $portalPrefix === 'petugas' ? 'Verifikasi pengajuan melalui stored procedure <code>sp_setujui_peminjaman</code> dan <code>sp_tolak_peminjaman</code>.' : 'Tinjau data dan riwayat pengajuan peminjaman.' ?></p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url($scanUrl)) ?>" class="btn btn-outline">
      <?= icon('scan') ?>
      <span>Scan Barcode</span>
    </a>
    <a href="<?= e(base_url($selfUrl . '?status=menunggu')) ?>" class="btn btn-outline">
      <?= icon('clock') ?>
      <span>Filter Menunggu</span>
    </a>
    <a href="<?= e(base_url($returnUrl)) ?>" class="btn btn-primary">
      <?= icon('return') ?>
      <span>Data Pengembalian</span>
    </a>
  </div>
</div>

<section class="filter-bar" aria-label="Pencarian dan Filter Peminjaman">
  <search>
    <form method="GET" action="<?= e(base_url($selfUrl)) ?>" class="filter-grid">
      <div class="field">
        <label for="pinjam-search">Cari Transaksi / Barcode Unit</label>
        <input type="search" id="pinjam-search" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="ID, nama peminjam, alat, barcode unit...">
      </div>

      <div class="field">
        <label for="pinjam-status">Status</label>
        <select id="pinjam-status" name="status" class="select">
          <option value="">Semua Status</option>
          <option value="menunggu" <?= $filters['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
          <option value="disetujui" <?= $filters['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
          <option value="ditolak" <?= $filters['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
          <option value="dikembalikan" <?= $filters['status'] === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
        </select>
      </div>

      <div class="field">
        <label for="pinjam-user">Peminjam</label>
        <select id="pinjam-user" name="id_user" class="select">
          <option value="">Semua Peminjam</option>
          <?php foreach ($peminjamList as $pu): ?>
            <option value="<?= (int) $pu['id_user'] ?>" <?= (string) $filters['id_user'] === (string) $pu['id_user'] ? 'selected' : '' ?>>
              <?= e($pu['nama_lengkap']) ?> (@<?= e($pu['username']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="pinjam-alat">Alat</label>
        <select id="pinjam-alat" name="id_alat" class="select">
          <option value="">Semua Alat</option>
          <?php foreach ($alatList as $al): ?>
            <option value="<?= (int) $al['id_alat'] ?>" <?= (string) $filters['id_alat'] === (string) $al['id_alat'] ? 'selected' : '' ?>>
              <?= e($al['kode_alat']) ?> — <?= e($al['nama_alat']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="pinjam-tgl-awal">Dari Tanggal Pinjam</label>
        <input type="date" id="pinjam-tgl-awal" name="tgl_awal" class="input" value="<?= e($filters['tgl_awal']) ?>">
      </div>

      <div class="field">
        <label for="pinjam-tgl-akhir">Sampai Tanggal Pinjam</label>
        <input type="date" id="pinjam-tgl-akhir" name="tgl_akhir" class="input" value="<?= e($filters['tgl_akhir']) ?>">
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Filter</span>
        </button>
        <a href="<?= e(base_url($selfUrl)) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<section class="card" aria-labelledby="peminjaman-table-heading">
  <div class="card-header">
    <h2 id="peminjaman-table-heading" class="card-title">Daftar Transaksi Peminjaman (<?= (int) $pagination['total'] ?>)</h2>
  </div>

  <?php if ($loans === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Transaksi Peminjaman Kosong', 'message' => 'Tidak ada transaksi peminjaman yang sesuai dengan filter saat ini.', 'iconName' => 'borrow']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="peminjaman-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>ID</th>
            <th>Peminjam</th>
            <th>Alat &amp; Unit</th>
            <th>Jml</th>
            <th>Jadwal Pinjam</th>
            <th>Status &amp; Petugas</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($loans as $row):
              $sm = status_peminjaman_meta((string) $row['status']);
              $isPending = ($row['status'] === 'menunggu');
              $isApproved = ($row['status'] === 'disetujui');
          ?>
            <tr>
              <td data-label="ID">
                <div class="mono fw-700">#<?= (int) $row['id_peminjaman'] ?></div>
                <div class="text-muted tabular-nums" style="font-size:0.72rem;"><?= e(format_tanggal((string) $row['tgl_pengajuan'], true)) ?></div>
              </td>
              <td data-label="Peminjam">
                <div class="fw-600"><?= e($row['peminjam']) ?></div>
                <div class="text-muted" style="font-size:0.75rem;">Aktif: <?= (int) $row['aktif_user'] ?>/<?= MAX_PINJAM_AKTIF ?></div>
              </td>
              <td data-label="Alat &amp; Unit">
                <div class="fw-600"><?= e($row['nama_alat']) ?></div>
                <div class="text-muted mono" style="font-size:0.74rem;"><?= e($row['kode_alat']) ?> (Stok: <?= (int) $row['stok_tersedia'] ?>)</div>
                <?php if (!empty($row['barcode_unit']) && $row['barcode_unit'] !== '-'): ?>
                  <div class="mono" style="font-size:0.72rem;margin-block-start:0.2rem;color:var(--ink);">
                    <span class="badge badge-primary" style="font-size:0.68rem;">Unit: <?= e($row['barcode_unit']) ?></span>
                  </div>
                <?php endif; ?>
              </td>
              <td data-label="Jml" class="tabular-nums fw-600"><?= (int) $row['jumlah'] ?></td>
              <td data-label="Jadwal Pinjam" class="tabular-nums">
                <div class="fw-600"><?= e(format_tanggal((string) $row['tgl_pinjam'])) ?></div>
                <div class="text-muted" style="font-size:0.74rem;">Kembali: <?= e(format_tanggal((string) $row['tgl_kembali_rencana'])) ?></div>
              </td>
              <td data-label="Status &amp; Petugas">
                <span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span>
                <?php if (!empty($row['nama_petugas'])): ?>
                  <div class="text-muted" style="font-size:0.74rem;margin-top:0.2rem;">Petugas: <?= e($row['nama_petugas']) ?></div>
                <?php endif; ?>
                <?php if (!empty($row['catatan'])): ?>
                  <div class="text-muted" style="font-size:0.72rem;margin-top:0.12rem;"><?= e($row['catatan']) ?></div>
                <?php endif; ?>
              </td>
              <td class="td-actions">
                <div class="table-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-peminjaman-detail="<?= (int) $row['id_peminjaman'] ?>">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <a
                    href="<?= e(base_url($notaBase . '?type=peminjaman&id=' . (int) $row['id_peminjaman'])) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-outline btn-sm"
                    title="Cetak Nota Peminjaman"
                  >
                    <?= icon('receipt') ?>
                    <span>Nota</span>
                  </a>
                  <?php if ($portalPrefix === 'petugas' && $isPending): ?>
                    <button
                      type="button"
                      class="btn btn-success btn-sm"
                      data-peminjaman-approve='<?= e(json_encode([
                          'id_peminjaman' => (int) $row['id_peminjaman'],
                          'peminjam' => $row['peminjam'],
                          'nama_alat' => $row['nama_alat'],
                          'jumlah' => (int) $row['jumlah'],
                          'stok_tersedia' => (int) $row['stok_tersedia'],
                          'aktif_user' => (int) $row['aktif_user'],
                      ], JSON_UNESCAPED_UNICODE)) ?>'
                    >
                      <?= icon('check') ?>
                      <span>Setujui</span>
                    </button>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm"
                      data-peminjaman-reject='<?= e(json_encode([
                          'id_peminjaman' => (int) $row['id_peminjaman'],
                          'peminjam' => $row['peminjam'],
                          'nama_alat' => $row['nama_alat'],
                          'jumlah' => (int) $row['jumlah'],
                      ], JSON_UNESCAPED_UNICODE)) ?>'
                    >
                      <?= icon('x') ?>
                      <span>Tolak</span>
                    </button>
                  <?php elseif ($portalPrefix === 'petugas' && $isApproved): ?>
                    <a
                      href="<?= e(base_url($returnUrl . '?proses_id=' . (int) $row['id_peminjaman'])) ?>"
                      class="btn btn-primary btn-sm"
                    >
                      <?= icon('return') ?>
                      <span>Kembalikan</span>
                    </a>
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

<!-- Modal Detail & Riwayat Peminjaman -->
<dialog id="peminjaman-detail-modal" class="app-modal modal-lg" closedby="any" aria-labelledby="pinjam-detail-title">
  <div class="modal-header">
    <h1 id="pinjam-detail-title" class="modal-title">Detail &amp; Riwayat Transaksi</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="peminjaman-detail-body">
    <p class="text-muted">Memuat detail transaksi...</p>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-primary" data-dialog-close autofocus>Tutup</button>
  </div>
</dialog>

<?php if ($portalPrefix === 'petugas'): ?>
<!-- Modal Setujui Peminjaman -->
<dialog id="peminjaman-approve-modal" class="app-modal modal-lg" closedby="any" aria-labelledby="approve-modal-title">
  <div class="modal-header">
    <h1 id="approve-modal-title" class="modal-title">Setujui Pengajuan Peminjaman &amp; Pilih Unit Barcode</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="peminjaman-approve-form" method="POST" action="<?= e(base_url($selfUrl)) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="approve">
    <input type="hidden" name="id_peminjaman" id="approve-id-peminjaman" value="">
    <input type="hidden" name="unit_selection_active" id="approve-unit-selection-active" value="0">

    <div class="modal-body">
      <div id="approve-summary" class="alert alert-info"></div>

      <div id="approve-units-section" class="mt-2">
        <div class="flex-between mb-2" style="margin-block-end:0.5rem;">
          <div>
            <strong style="font-size:0.88rem;">Pilih Unit Fisik yang Dipinjamkan</strong>
            <div class="text-muted" style="font-size:0.76rem;">Scan barcode unit (mis. <code>ALT-002-001</code>) atau centang checkbox sejumlah pengajuan.</div>
          </div>
          <span class="badge badge-primary mono" id="approve-unit-counter">0 / 0 unit</span>
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-block-end:0.55rem;">
          <input type="search" id="approve-unit-scan-input" class="input mono" style="flex:1 1 220px;" placeholder="Scan / ketik barcode unit lalu Enter..." autocomplete="off" autocorrect="off" spellcheck="false">
          <button type="button" class="btn btn-outline btn-sm" id="approve-auto-pick-btn">Pilih Otomatis</button>
        </div>
        <div id="approve-unit-scan-feedback" class="alert alert-info mb-2" style="margin-block-end:0.55rem;" hidden></div>
        <div id="approve-unit-list" class="unit-picker-list">
          <p class="text-muted">Memuat daftar unit tersedia...</p>
        </div>
      </div>

      <div class="field mt-2">
        <label for="approve-catatan">Catatan Persetujuan (opsional)</label>
        <textarea id="approve-catatan" name="catatan" class="textarea" maxlength="255" placeholder="Catatan tambahan untuk peminjam..."></textarea>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close autofocus>Batal</button>
      <button type="submit" class="btn btn-success" id="approve-submit-btn">Konfirmasi Setujui</button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?php if ($portalPrefix === 'petugas'): ?>
<!-- Modal Tolak Peminjaman -->
<dialog id="peminjaman-reject-modal" class="app-modal" closedby="any" aria-labelledby="reject-modal-title">
  <div class="modal-header">
    <h1 id="reject-modal-title" class="modal-title">Tolak Pengajuan Peminjaman</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form method="POST" action="<?= e(base_url($selfUrl)) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="reject">
    <input type="hidden" name="id_peminjaman" id="reject-id-peminjaman" value="">

    <div class="modal-body">
      <div id="reject-summary" class="alert alert-warning"></div>
      <div class="field">
        <label for="reject-catatan">Alasan Penolakan <span aria-hidden="true">*</span></label>
        <textarea id="reject-catatan" name="catatan" class="textarea" maxlength="255" required placeholder="Contoh: Stok sedang diperbaiki / melewati jadwal praktikum..."></textarea>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
    </div>
  </form>
</dialog>
<?php endif; ?>
