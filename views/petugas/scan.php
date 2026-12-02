<?php
declare(strict_types=1);
$initialCode = $initialCode ?? '';
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Loket Pemindaian</span>
    <h1 class="page-title">Scan Barcode Loket</h1>
    <p class="page-subtitle">Pindai barcode unit fisik (<code>ALT-002-001</code>), kode alat (<code>ALT-001</code>), atau kode nota (<code>PJM-x</code> / <code>KMB-x</code>) saat serah-terima maupun pengembalian.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('petugas/peminjaman.php?status=menunggu')) ?>" class="btn btn-outline">
      <?= icon('borrow') ?>
      <span>Antrean Verifikasi</span>
    </a>
    <a href="<?= e(base_url('petugas/pengembalian.php')) ?>" class="btn btn-primary">
      <?= icon('return') ?>
      <span>Proses Pengembalian</span>
    </a>
  </div>
</div>

<section id="scanner-panel" class="card mb-2" aria-labelledby="scanner-input-heading">
  <div class="card-header">
    <div>
      <h2 id="scanner-input-heading" class="card-title">Scan Barcode Unit, Alat &amp; Nota</h2>
      <div class="text-muted" style="font-size:0.8rem;">Mendukung scanner USB, kamera perangkat, atau unggah foto barcode.</div>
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
            placeholder="Arahkan scanner USB atau ketik mis. ALT-002-001 / PJM-3"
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

<!-- Modal Aksi Cepat Scanner -->
<dialog id="scan-approve-modal" class="app-modal" closedby="any" aria-labelledby="scan-approve-title">
  <div class="modal-header">
    <h1 id="scan-approve-title" class="modal-title">Setujui Peminjaman</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form method="POST" action="<?= e(base_url('petugas/scan.php')) ?>" data-validate>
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
  <form method="POST" action="<?= e(base_url('petugas/scan.php')) ?>" data-validate>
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
  <form method="POST" action="<?= e(base_url('petugas/scan.php')) ?>" data-validate>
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
