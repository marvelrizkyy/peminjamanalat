<?php
declare(strict_types=1);
$quotaFull = ($pinjamAktif >= MAX_PINJAM_AKTIF);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Portal Peminjam</span>
    <h1 class="page-title">Halo, <?= e($nama) ?></h1>
    <p class="page-subtitle">Ajukan peminjaman alat secara mandiri, pantau kuota aktif (maksimal <?= MAX_PINJAM_AKTIF ?>), dan lihat nota transaksi Anda.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('peminjam/riwayat.php')) ?>" class="btn btn-outline">
      <?= icon('borrow') ?>
      <span>Semua Riwayat (<?= (int) $totalRiwayat ?>)</span>
    </a>
  </div>
</div>

<?php if ((int) ($overdueInfo['cnt'] ?? 0) > 0): ?>
  <div class="alert alert-danger mb-2" role="alert">
    <?= icon('alert') ?>
    <div>
      Anda memiliki <strong><?= (int) $overdueInfo['cnt'] ?> peminjaman melewati rencana pengembalian</strong>
      (estimasi denda berjalan: <strong><?= e(format_rupiah($overdueInfo['est_denda'])) ?></strong>). Segera kembalikan alat ke petugas.
    </div>
  </div>
<?php elseif ($quotaFull): ?>
  <div class="alert alert-warning mb-2" role="status">
    <?= icon('clock') ?>
    <div>
      Kuota peminjaman aktif Anda penuh (<strong><?= $pinjamAktif ?>/<?= MAX_PINJAM_AKTIF ?></strong>). Pengajuan baru dapat dilakukan setelah salah satu pinjaman selesai atau dibatalkan.
    </div>
  </div>
<?php endif; ?>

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
      <div class="stat-label">Menunggu Persetujuan</div>
      <div class="stat-value"><?= format_angka($menungguCount) ?></div>
      <div class="stat-meta">Dapat dibatalkan sebelum disetujui</div>
    </div>
    <div class="stat-icon stat-icon-amber"><?= icon('clock') ?></div>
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
    <div>
      <h2 id="katalog-heading" class="card-title">Katalog Ketersediaan Alat</h2>
      <div class="text-muted" style="font-size:0.8rem;">Pilih peralatan dengan stok tersedia lalu klik <strong>Ajukan Pinjam</strong>.</div>
    </div>
    <search>
      <form method="GET" action="<?= e(base_url('peminjam/index.php')) ?>" class="flex-gap">
        <select name="id_kategori" class="select" style="min-block-size:36px;inline-size:auto;max-inline-size:100%;" aria-label="Filter kategori">
          <option value="">Semua Kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id_kategori'] ?>" <?= (int) $catFilter === (int) $cat['id_kategori'] ? 'selected' : '' ?>>
              <?= e($cat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <input type="search" name="q" class="input" value="<?= e($q) ?>" placeholder="Cari nama/kode alat..." style="min-block-size:36px;inline-size:min(220px, 100%);max-inline-size:100%;">
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
        <?php if ($q !== '' || $catFilter > 0): ?>
          <a href="<?= e(base_url('peminjam/index.php')) ?>" class="btn btn-outline btn-sm">Reset</a>
        <?php endif; ?>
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
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($catalog as $tool):
              $cm = kondisi_alat_meta((string) $tool['kondisi']);
              $stok = (int) $tool['stok_tersedia'];
              $canRequest = $stok > 0 && !$quotaFull;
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
              <td class="td-actions">
                <div class="table-actions">
                  <?php if ($canRequest): ?>
                    <button
                      type="button"
                      class="btn btn-teal btn-sm"
                      data-pinjam-ajukan='<?= e(json_encode([
                          'id_alat' => (int) $tool['id_alat'],
                          'kode_alat' => $tool['kode_alat'],
                          'nama_alat' => $tool['nama_alat'],
                          'stok_tersedia' => $stok,
                      ], JSON_UNESCAPED_UNICODE)) ?>'
                    >
                      <?= icon('plus') ?>
                      <span>Ajukan Pinjam</span>
                    </button>
                  <?php elseif ($stok <= 0): ?>
                    <span class="badge badge-neutral">Stok Habis</span>
                  <?php else: ?>
                    <span class="badge badge-warning">Kuota Penuh</span>
                  <?php endif; ?>
                </div>
              </td>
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
    <a href="<?= e(base_url('peminjam/riwayat.php')) ?>" class="btn btn-outline btn-sm">Lihat Semua</a>
  </div>
  <?php if ($myLoans === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Belum Ada Riwayat', 'message' => 'Anda belum pernah mengajukan peminjaman alat.', 'iconName' => 'borrow']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="riwayat-peminjam-title">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>ID &amp; Alat</th>
            <th>Jml</th>
            <th>Jadwal Pinjam</th>
            <th>Status</th>
            <th>Denda</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($myLoans as $ml): $sm = status_peminjaman_meta((string) $ml['status']); ?>
            <tr>
              <td data-label="ID &amp; Alat">
                <div class="fw-600"><span class="mono fw-700">#<?= (int) $ml['id_peminjaman'] ?></span> &mdash; <?= e($ml['nama_alat']) ?></div>
                <?php if (!empty($ml['barcode_unit']) && $ml['barcode_unit'] !== '-'): ?>
                  <span class="badge badge-primary mono" style="font-size:0.68rem;margin-top:0.2rem;"><?= e($ml['barcode_unit']) ?></span>
                <?php endif; ?>
              </td>
              <td data-label="Jml" class="tabular-nums"><?= (int) $ml['jumlah'] ?></td>
              <td data-label="Jadwal Pinjam" class="tabular-nums">
                <div class="fw-600"><?= e(format_tanggal((string) $ml['tgl_pinjam'])) ?></div>
                <div class="text-muted" style="font-size:0.74rem;">Kembali: <?= e(format_tanggal((string) $ml['tgl_kembali_rencana'])) ?></div>
              </td>
              <td data-label="Status"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td data-label="Denda" class="tabular-nums fw-600"><?= e(format_rupiah($ml['denda'])) ?></td>
              <td class="td-actions">
                <div class="table-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-peminjaman-detail="<?= (int) $ml['id_peminjaman'] ?>">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <a href="<?= e(base_url('peminjam/nota.php?type=peminjaman&id=' . (int) $ml['id_peminjaman'])) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                    <?= icon('receipt') ?>
                    <span>Nota</span>
                  </a>
                  <?php if ($ml['status'] === 'menunggu'): ?>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm"
                      data-confirm-action="<?= e(base_url('peminjam/index.php')) ?>"
                      data-confirm-title="Batalkan Pengajuan?"
                      data-confirm-message="Yakin membatalkan pengajuan peminjaman #<?= (int) $ml['id_peminjaman'] ?> (<?= e($ml['nama_alat']) ?>)?"
                      data-confirm-variant="danger"
                      data-confirm-label="Ya, Batalkan"
                      data-confirm-fields='<?= e(json_encode(['action' => 'cancel_loan', 'id_peminjaman' => (int) $ml['id_peminjaman']])) ?>'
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
  <?php endif; ?>
</section>

<!-- Modal Ajukan Peminjaman -->
<dialog id="peminjam-submit-modal" class="app-modal" closedby="any" aria-labelledby="submit-loan-title">
  <div class="modal-header">
    <h1 id="submit-loan-title" class="modal-title">Ajukan Peminjaman Alat</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form method="POST" action="<?= e(base_url('peminjam/index.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="submit_loan">
    <input type="hidden" name="id_alat" id="submit-id-alat" value="">
    <div class="modal-body">
      <div id="submit-tool-summary" class="alert alert-info"></div>

      <div class="field">
        <label for="submit-jumlah">Jumlah Unit <span aria-hidden="true">*</span></label>
        <input type="number" id="submit-jumlah" name="jumlah" class="input" min="1" value="1" required>
        <span class="field-hint" id="submit-stok-hint">Minimal 1 unit.</span>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="submit-tgl-pinjam">Tanggal Pinjam <span aria-hidden="true">*</span></label>
          <input type="date" id="submit-tgl-pinjam" name="tgl_pinjam" class="input" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="field">
          <label for="submit-tgl-kembali">Rencana Kembali <span aria-hidden="true">*</span></label>
          <input type="date" id="submit-tgl-kembali" name="tgl_kembali_rencana" class="input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" required>
        </div>
      </div>

      <div class="field">
        <label for="submit-catatan">Keperluan / Catatan (opsional)</label>
        <textarea id="submit-catatan" name="catatan" class="textarea" maxlength="255" placeholder="Contoh: Praktikum Jaringan Lab 2..."></textarea>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-teal">Kirim Pengajuan</button>
    </div>
  </form>
</dialog>

<!-- Modal Detail Peminjaman -->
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
