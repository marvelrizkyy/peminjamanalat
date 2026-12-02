<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Operasional Loket &bull; Role Petugas</span>
    <h1 class="page-title">Halo, <?= e($nama) ?></h1>
    <p class="page-subtitle">Ringkasan antrean verifikasi peminjaman, pengembalian jatuh tempo, dan scan barcode unit.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('petugas/peminjaman_offline.php')) ?>" class="btn btn-teal">
      <?= icon('borrow') ?>
      <span>Peminjaman Offline</span>
    </a>
    <a href="<?= e(base_url('petugas/scan.php')) ?>" class="btn btn-teal">
      <?= icon('scan') ?>
      <span>Scan Barcode</span>
    </a>
    <a href="<?= e(base_url('petugas/peminjaman.php?status=menunggu')) ?>" class="btn btn-primary">
      <?= icon('borrow') ?>
      <span>Verifikasi (<?= (int) $menungguCount ?>)</span>
    </a>
  </div>
</div>

<section class="stats-grid" aria-label="Ringkasan Tugas Petugas">
  <a href="<?= e(base_url('petugas/peminjaman.php?status=menunggu')) ?>" class="stat-card is-featured">
    <div>
      <div class="stat-label">Menunggu Verifikasi</div>
      <div class="stat-value"><?= format_angka($menungguCount) ?></div>
      <div class="stat-meta">Pengajuan status menunggu</div>
    </div>
    <div class="stat-icon"><?= icon('clock') ?></div>
  </a>

  <a href="<?= e(base_url('petugas/peminjaman.php?status=disetujui')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Sedang Dipinjam</div>
      <div class="stat-value"><?= format_angka($disetujuiCount) ?></div>
      <div class="stat-meta">Transaksi aktif berlangsung</div>
    </div>
    <div class="stat-icon stat-icon-blue"><?= icon('borrow') ?></div>
  </a>

  <a href="<?= e(base_url('petugas/pengembalian.php')) ?>" class="stat-card <?= $terlambatCount > 0 ? 'stat-highlight' : '' ?>">
    <div>
      <div class="stat-label">Melewati Tenggat</div>
      <div class="stat-value"><?= format_angka($terlambatCount) ?></div>
      <div class="stat-meta">Perlu proses pengembalian</div>
    </div>
    <div class="stat-icon stat-icon-rose"><?= icon('alert') ?></div>
  </a>

  <a href="<?= e(base_url('petugas/alat.php')) ?>" class="stat-card">
    <div>
      <div class="stat-label">Unit Tersedia</div>
      <div class="stat-value"><?= format_angka($tersediaUnit) ?></div>
      <div class="stat-meta">Siap diserahkan ke peminjam</div>
    </div>
    <div class="stat-icon stat-icon-emerald"><?= icon('check') ?></div>
  </a>
</section>

<section class="card" aria-labelledby="petugas-queue-title">
  <div class="card-header">
    <div>
      <h2 id="petugas-queue-title" class="card-title">Antrean Verifikasi &amp; Peminjaman Aktif (<?= count($pendingLoans) ?>)</h2>
      <div class="text-muted" style="font-size:0.8rem;">Klik Detail untuk riwayat lengkap, atau lanjutkan langsung ke verifikasi / pengembalian.</div>
    </div>
    <a href="<?= e(base_url('petugas/pengembalian.php')) ?>" class="btn btn-outline btn-sm">Semua Pengembalian</a>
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
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingLoans as $row):
              $sm = status_peminjaman_meta((string) $row['status']);
              $isLate = ($row['status'] === 'disetujui' && (int) $row['hari_telat'] > 0);
          ?>
            <tr>
              <td data-label="ID" class="mono fw-700">#<?= (int) $row['id_peminjaman'] ?></td>
              <td data-label="Peminjam" class="fw-600"><?= e($row['peminjam']) ?></td>
              <td data-label="Alat"><?= e($row['kode_alat']) ?> &mdash; <?= e($row['nama_alat']) ?></td>
              <td data-label="Jumlah" class="tabular-nums"><?= (int) $row['jumlah'] ?> unit</td>
              <td data-label="Tgl Pinjam" class="tabular-nums"><?= e(format_tanggal((string) $row['tgl_pinjam'])) ?></td>
              <td data-label="Rencana Kembali" class="tabular-nums">
                <?= e(format_tanggal((string) $row['tgl_kembali_rencana'])) ?>
                <?php if ($isLate): ?>
                  <span class="badge badge-danger" style="margin-inline-start:0.25rem;">Telat <?= (int) $row['hari_telat'] ?> hr</span>
                <?php endif; ?>
              </td>
              <td data-label="Status"><span class="badge <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td class="td-actions">
                <div class="table-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-peminjaman-detail="<?= (int) $row['id_peminjaman'] ?>">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <?php if ($row['status'] === 'menunggu'): ?>
                    <a href="<?= e(base_url('petugas/peminjaman.php?status=menunggu')) ?>" class="btn btn-success btn-sm">
                      <?= icon('check') ?>
                      <span>Verifikasi</span>
                    </a>
                  <?php else: ?>
                    <a href="<?= e(base_url('petugas/pengembalian.php?proses_id=' . (int) $row['id_peminjaman'])) ?>" class="btn btn-primary btn-sm">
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
