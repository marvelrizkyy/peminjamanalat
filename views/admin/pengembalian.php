<?php
declare(strict_types=1);
$portalPrefix = $portalPrefix ?? 'admin';
$scanUrl = $portalPrefix === 'petugas' ? 'petugas/scan.php' : 'admin/alat.php#scanner-panel';
$selfUrl = $portalPrefix . '/pengembalian.php';
$notaBase = $portalPrefix . '/nota.php';
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Transaksi Pengembalian</span>
    <h1 class="page-title"><?= e($portalPrefix === 'petugas' ? 'Proses Pengembalian' : 'Data Pengembalian') ?></h1>
    <p class="page-subtitle">Pantau pengembalian, keterlambatan, dan perhitungan denda otomatis (<?= format_rupiah(DENDA_PER_HARI) ?>/hari/unit) melalui <code>sp_proses_pengembalian</code>.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url($scanUrl)) ?>" class="btn btn-outline">
      <?= icon('scan') ?>
      <span>Scan Barcode</span>
    </a>
    <?php if ($portalPrefix === 'petugas'): ?>
      <button type="button" class="btn btn-primary" data-pengembalian-open>
        <?= icon('return') ?>
        <span>Proses Pengembalian (<?= count($activeLoans) ?>)</span>
      </button>
    <?php endif; ?>
  </div>
</div>

<!-- Ringkasan Pengembalian -->
<section class="stats-grid" aria-label="Ringkasan Pengembalian">
  <div class="stat-card">
    <div>
      <div class="stat-label">Total Pengembalian</div>
      <div class="stat-value"><?= format_angka($summary['total_pengembalian']) ?></div>
      <div class="stat-meta">Transaksi telah dikembalikan</div>
    </div>
    <div class="stat-icon stat-icon-emerald"><?= icon('return') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Pengembalian Terlambat</div>
      <div class="stat-value"><?= format_angka($summary['total_terlambat']) ?></div>
      <div class="stat-meta">Total <?= format_angka($summary['total_hari_terlambat']) ?> hari keterlambatan</div>
    </div>
    <div class="stat-icon stat-icon-amber"><?= icon('clock') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Total Denda</div>
      <div class="stat-value"><?= e(format_rupiah($summary['total_denda'])) ?></div>
      <div class="stat-meta">Tarif <?= e(format_rupiah(DENDA_PER_HARI)) ?> / hari / unit</div>
    </div>
    <div class="stat-icon stat-icon-rose"><?= icon('alert') ?></div>
  </div>
  <div class="stat-card">
    <div>
      <div class="stat-label">Menunggu Dikembalikan</div>
      <div class="stat-value"><?= count($activeLoans) ?></div>
      <div class="stat-meta">Peminjaman berstatus disetujui</div>
    </div>
    <div class="stat-icon stat-icon-sky"><?= icon('borrow') ?></div>
  </div>
</section>

<section class="filter-bar" aria-label="Pencarian dan Filter Pengembalian">
  <search>
    <form method="GET" action="<?= e(base_url($selfUrl)) ?>" class="filter-grid">
      <div class="field">
        <label for="kembali-search">Cari Pengembalian / Barcode Unit</label>
        <input type="search" id="kembali-search" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="ID, peminjam, alat, barcode unit...">
      </div>

      <div class="field">
        <label for="kembali-kondisi">Kondisi Kembali</label>
        <select id="kembali-kondisi" name="kondisi" class="select">
          <option value="">Semua Kondisi</option>
          <option value="baik" <?= $filters['kondisi'] === 'baik' ? 'selected' : '' ?>>Baik</option>
          <option value="rusak ringan" <?= $filters['kondisi'] === 'rusak ringan' ? 'selected' : '' ?>>Rusak Ringan</option>
          <option value="rusak berat" <?= $filters['kondisi'] === 'rusak berat' ? 'selected' : '' ?>>Rusak Berat</option>
        </select>
      </div>

      <div class="field">
        <label for="kembali-tgl-awal">Dari Tanggal Kembali</label>
        <input type="date" id="kembali-tgl-awal" name="tgl_awal" class="input" value="<?= e($filters['tgl_awal']) ?>">
      </div>

      <div class="field">
        <label for="kembali-tgl-akhir">Sampai Tanggal Kembali</label>
        <input type="date" id="kembali-tgl-akhir" name="tgl_akhir" class="input" value="<?= e($filters['tgl_akhir']) ?>">
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Terapkan</span>
        </button>
        <a href="<?= e(base_url($selfUrl)) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<section class="card" aria-labelledby="pengembalian-table-heading">
  <div class="card-header">
    <h2 id="pengembalian-table-heading" class="card-title">Riwayat Pengembalian (<?= (int) $pagination['total'] ?>)</h2>
  </div>

  <?php if ($returns === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Data Pengembalian Kosong', 'message' => 'Belum ada transaksi pengembalian yang sesuai dengan filter.', 'iconName' => 'return']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="pengembalian-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>ID</th>
            <th>Peminjam &amp; Alat</th>
            <th>Tgl Kembali</th>
            <th>Kondisi</th>
            <th>Terlambat &amp; Denda</th>
            <th>Petugas &amp; Catatan</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($returns as $ret):
              $cm = kondisi_alat_meta((string) $ret['kondisi_kembali']);
              $late = (int) $ret['hari_terlambat'];
          ?>
            <tr>
              <td data-label="ID">
                <div class="mono fw-700">#<?= (int) $ret['id_pengembalian'] ?></div>
                <div class="text-muted mono" style="font-size:0.72rem;">Pinjam #<?= (int) $ret['id_peminjaman'] ?></div>
              </td>
              <td data-label="Peminjam &amp; Alat">
                <div class="fw-600"><?= e($ret['nama_peminjam']) ?></div>
                <div class="text-muted" style="font-size:0.78rem;"><?= e($ret['nama_alat']) ?> (<span class="mono"><?= e($ret['kode_alat']) ?></span>) &bull; <?= (int) $ret['jumlah'] ?> unit</div>
                <?php if (!empty($ret['barcode_unit']) && $ret['barcode_unit'] !== '-'): ?>
                  <div class="mono" style="font-size:0.72rem;margin-block-start:0.2rem;">
                    <span class="badge badge-primary" style="font-size:0.68rem;">Unit: <?= e($ret['barcode_unit']) ?></span>
                  </div>
                <?php endif; ?>
              </td>
              <td data-label="Tgl Kembali">
                <div class="tabular-nums fw-600"><?= e(format_tanggal((string) $ret['tgl_kembali'])) ?></div>
                <div class="text-muted tabular-nums" style="font-size:0.74rem;">Rencana: <?= e(format_tanggal((string) $ret['tgl_kembali_rencana'])) ?></div>
              </td>
              <td data-label="Kondisi"><span class="badge <?= e($cm['class']) ?>"><?= e($cm['label']) ?></span></td>
              <td data-label="Terlambat &amp; Denda" class="tabular-nums">
                <div>
                  <?php if ($late > 0): ?>
                    <span class="badge badge-danger"><?= $late ?> hari</span>
                  <?php else: ?>
                    <span class="badge badge-success">Tepat waktu</span>
                  <?php endif; ?>
                </div>
                <div class="fw-700 <?= (float) $ret['denda'] > 0 ? 'text-danger' : '' ?>" style="margin-top:0.2rem;font-size:0.8rem;">
                  <?= e(format_rupiah($ret['denda'])) ?>
                </div>
              </td>
              <td data-label="Petugas &amp; Catatan">
                <div class="fw-600" style="font-size:0.82rem;"><?= e($ret['nama_petugas']) ?></div>
                <?php if (!empty($ret['catatan'])): ?>
                  <div class="text-muted" style="font-size:0.74rem;margin-top:0.12rem;"><?= e($ret['catatan']) ?></div>
                <?php endif; ?>
              </td>
              <td class="td-actions">
                <div class="table-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-pengembalian-detail="<?= (int) $ret['id_pengembalian'] ?>">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <a
                    href="<?= e(base_url($notaBase . '?type=pengembalian&id=' . (int) $ret['id_pengembalian'])) ?>"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-outline btn-sm"
                    title="Cetak Nota Pengembalian"
                  >
                    <?= icon('receipt') ?>
                    <span>Nota</span>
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

<?php if ($portalPrefix === 'petugas'): ?>
<!-- Modal Proses Pengembalian -->
<dialog
  id="pengembalian-process-modal"
  class="app-modal modal-lg"
  closedby="any"
  aria-labelledby="kembali-process-title"
  data-preselect-id="<?= (int) $preselectLoanId ?>"
>
  <div class="modal-header">
    <h1 id="kembali-process-title" class="modal-title">Proses Pengembalian Alat &amp; Verifikasi Unit</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="pengembalian-process-form" method="POST" action="<?= e(base_url($selfUrl)) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="process_return">

    <div class="modal-body">
      <?php if ($activeLoans === []): ?>
        <div class="alert alert-info">
          <?= icon('check') ?>
          <div>Saat ini tidak ada transaksi peminjaman berstatus <strong>disetujui</strong> yang menunggu pengembalian.</div>
        </div>
      <?php else: ?>
        <div class="field">
          <label for="ret-id-peminjaman">Pilih Transaksi Peminjaman (Disetujui) <span aria-hidden="true">*</span></label>
          <select id="ret-id-peminjaman" name="id_peminjaman" class="select" required autofocus>
            <option value="">-- Pilih Transaksi --</option>
            <?php foreach ($activeLoans as $al): ?>
              <option
                value="<?= (int) $al['id_peminjaman'] ?>"
                <?= $preselectLoanId === (int) $al['id_peminjaman'] ? 'selected' : '' ?>
              >
                #<?= (int) $al['id_peminjaman'] ?> — <?= e($al['peminjam']) ?> • <?= e($al['nama_alat']) ?> (<?= (int) $al['jumlah'] ?> unit<?= !empty($al['barcode_unit']) && $al['barcode_unit'] !== '-' ? ': ' . e($al['barcode_unit']) : '' ?>, rencana: <?= e($al['tgl_kembali_rencana']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field-row">
          <div class="field">
            <label for="ret-tgl-kembali">Tanggal Dikembalikan <span aria-hidden="true">*</span></label>
            <input type="date" id="ret-tgl-kembali" name="tgl_kembali" class="input" value="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="field">
            <label for="ret-kondisi">Kondisi Default Saat Kembali <span aria-hidden="true">*</span></label>
            <select id="ret-kondisi" name="kondisi_kembali" class="select" required>
              <option value="baik">Baik</option>
              <option value="rusak ringan">Rusak Ringan</option>
              <option value="rusak berat">Rusak Berat</option>
            </select>
          </div>
        </div>

        <div id="ret-denda-preview" class="alert alert-info" role="status">
          <?= icon('clock') ?>
          <div>Pilih transaksi dan tanggal pengembalian untuk melihat kalkulasi keterlambatan &amp; denda via <code>fn_hitung_denda</code>.</div>
        </div>

        <div id="ret-units-section" class="mt-2" hidden>
          <div class="flex-between" style="margin-block-end:0.45rem;">
            <div>
              <strong style="font-size:0.88rem;">Verifikasi Barcode &amp; Kondisi Per Unit</strong>
              <div class="text-muted" style="font-size:0.76rem;">Scan barcode setiap unit yang kembali dan tentukan kondisi per unit (mis. 2 baik, 1 rusak ringan).</div>
            </div>
            <span class="badge badge-info mono" id="ret-unit-verify-count">0 / 0 terverifikasi</span>
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-block-end:0.5rem;">
            <input type="search" id="ret-unit-scan-input" class="input mono" style="flex:1 1 220px;" placeholder="Scan barcode unit untuk verifikasi lalu Enter..." autocomplete="off" autocorrect="off" spellcheck="false">
            <button type="button" class="btn btn-outline btn-sm" id="ret-all-baik-btn">Set Semua Baik</button>
          </div>
          <div id="ret-unit-scan-feedback" class="alert alert-info" style="margin-block-end:0.5rem;" hidden></div>
          <div id="ret-unit-rows"></div>
        </div>

        <div class="field mt-2">
          <label for="ret-catatan">Catatan Pengembalian (opsional)</label>
          <textarea id="ret-catatan" name="catatan" class="textarea" maxlength="255" placeholder="Contoh: Lengkap dengan kabel daya, kondisi bersih..."></textarea>
        </div>
      <?php endif; ?>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <?php if ($activeLoans !== []): ?>
        <button type="submit" class="btn btn-success">Proses &amp; Pulihkan Stok</button>
      <?php endif; ?>
    </div>
  </form>
</dialog>
<?php endif; ?>

<!-- Modal Detail Pengembalian -->
<dialog id="pengembalian-detail-modal" class="app-modal modal-lg" closedby="any" aria-labelledby="kembali-detail-title">
  <div class="modal-header">
    <h1 id="kembali-detail-title" class="modal-title">Detail Transaksi Pengembalian</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="pengembalian-detail-body">
    <p class="text-muted">Memuat detail pengembalian...</p>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-primary" data-dialog-close autofocus>Tutup</button>
  </div>
</dialog>
