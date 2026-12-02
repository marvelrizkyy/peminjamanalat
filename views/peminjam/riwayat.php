<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Transaksi Akun Saya</span>
    <h1 class="page-title">Riwayat Peminjaman &amp; Pengembalian</h1>
    <p class="page-subtitle">Pantau seluruh status pengajuan, barcode unit yang dipinjam, denda, dan cetak nota bukti transaksi Anda.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('peminjam/index.php')) ?>" class="btn btn-teal"><?= icon('plus') ?> <span>Ajukan Pinjam Alat</span></a>
  </div>
</div>

<section class="filter-bar" aria-label="Filter Riwayat Pinjaman">
  <form method="GET" action="<?= e(base_url('peminjam/riwayat.php')) ?>" class="filter-grid">
    <div class="field">
      <label for="pmj-riwayat-q">Cari Alat / Barcode Unit</label>
      <input type="search" id="pmj-riwayat-q" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="ID transaksi, nama alat, barcode unit...">
    </div>
    <div class="field">
      <label for="pmj-riwayat-status">Status</label>
      <select id="pmj-riwayat-status" name="status" class="select">
        <option value="">Semua Status</option>
        <option value="menunggu" <?= $filters['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
        <option value="disetujui" <?= $filters['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
        <option value="ditolak" <?= $filters['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
        <option value="dikembalikan" <?= $filters['status'] === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
      </select>
    </div>
    <div class="flex-gap">
      <button type="submit" class="btn btn-primary"><?= icon('filter') ?> <span>Filter</span></button>
      <a href="<?= e(base_url('peminjam/riwayat.php')) ?>" class="btn btn-outline">Reset</a>
    </div>
  </form>
</section>

<section class="card">
  <div class="card-header">
    <h2 class="card-title">Daftar Pinjaman Saya (<?= (int) $pagination['total'] ?>)</h2>
  </div>
  <?php if ($loans === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Belum Ada Data', 'message' => 'Tidak ada transaksi peminjaman pada akun Anda sesuai filter ini.', 'iconName' => 'borrow']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-label="Daftar Riwayat Pinjaman Saya">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>ID</th>
            <th>Alat &amp; Unit</th>
            <th>Jumlah</th>
            <th>Tgl Pinjam</th>
            <th>Rencana Kembali</th>
            <th>Status</th>
            <th>Denda</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($loans as $row): $sm = status_peminjaman_meta((string) $row['status']); ?>
            <tr>
              <td data-label="ID" class="mono fw-700">#<?= (int) $row['id_peminjaman'] ?></td>
              <td data-label="Alat">
                <div class="fw-600"><?= e($row['nama_alat']) ?></div>
                <div class="text-muted mono" style="font-size:0.74rem;"><?= e($row['kode_alat']) ?></div>
                <?php if (!empty($row['barcode_unit']) && $row['barcode_unit'] !== '-'): ?>
                  <span class="badge badge-primary mono" style="font-size:0.68rem;margin-top:0.2rem;"><?= e($row['barcode_unit']) ?></span>
                <?php endif; ?>
              </td>
              <td data-label="Jumlah" class="tabular-nums"><?= (int) $row['jumlah'] ?></td>
              <td data-label="Tgl Pinjam" class="tabular-nums"><?= e(format_tanggal((string) $row['tgl_pinjam'])) ?></td>
              <td data-label="Rencana Kembali" class="tabular-nums"><?= e(format_tanggal((string) $row['tgl_kembali_rencana'])) ?></td>
              <td data-label="Status"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td data-label="Denda" class="tabular-nums fw-600"><?= e(format_rupiah($row['denda'])) ?></td>
              <td class="td-actions">
                <div class="table-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-peminjaman-detail="<?= (int) $row['id_peminjaman'] ?>">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <a href="<?= e(base_url('peminjam/nota.php?type=peminjaman&id=' . (int) $row['id_peminjaman'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                    <?= icon('receipt') ?>
                    <span>Nota</span>
                  </a>
                  <?php if ($row['status'] === 'menunggu'): ?>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm"
                      data-confirm-action="<?= e(base_url('peminjam/riwayat.php')) ?>"
                      data-confirm-title="Batalkan Pengajuan?"
                      data-confirm-message="Yakin membatalkan pengajuan #<?= (int) $row['id_peminjaman'] ?>?"
                      data-confirm-variant="danger"
                      data-confirm-label="Ya, Batalkan"
                      data-confirm-fields='<?= e(json_encode(['action' => 'cancel_loan', 'id_peminjaman' => (int) $row['id_peminjaman']])) ?>'
                    >
                      <?= icon('x') ?>
                      <span>Batalkan</span>
                    </button>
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
