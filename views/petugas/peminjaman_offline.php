<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Operasional Loket</span>
    <h1 class="page-title">Peminjaman Offline</h1>
    <p class="page-subtitle">Pilih peminjam, lalu scan label barcode setiap unit yang diserahkan.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(base_url('petugas/peminjaman.php')) ?>" class="btn btn-outline">
      <?= icon('borrow') ?>
      <span>Peminjaman &amp; Verifikasi</span>
    </a>
  </div>
</div>

<form id="peminjaman-offline-form" method="POST" action="<?= e(base_url('petugas/peminjaman_offline.php')) ?>" data-validate>
  <?= Csrf::field() ?>
  <input type="hidden" name="action" value="create_offline">

  <section class="card mb-2" aria-labelledby="offline-data-heading">
    <div class="card-header">
      <div>
        <h2 id="offline-data-heading" class="card-title">Data Peminjaman</h2>
        <div class="text-muted" style="font-size:0.8rem;">Pilih akun peminjam yang sudah terdaftar dan aktif.</div>
      </div>
    </div>
    <div class="card-body">
      <div class="field">
        <label for="offline-id-user">Peminjam <span aria-hidden="true">*</span></label>
        <select id="offline-id-user" name="id_user" class="select" required>
          <option value="">-- Pilih Peminjam Aktif --</option>
          <?php if ($activePeminjamList === []): ?>
            <option value="" disabled>Tidak ada akun peminjam aktif</option>
          <?php endif; ?>
          <?php foreach ($activePeminjamList as $peminjam): ?>
            <option value="<?= (int) $peminjam['id_user'] ?>">
              <?= e($peminjam['nama_lengkap']) ?> (@<?= e($peminjam['username']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="offline-tgl-pinjam">Tanggal Pinjam <span aria-hidden="true">*</span></label>
          <input type="date" id="offline-tgl-pinjam" name="tgl_pinjam" class="input" value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>" required>
        </div>
        <div class="field">
          <label for="offline-tgl-kembali">Rencana Kembali <span aria-hidden="true">*</span></label>
          <input type="date" id="offline-tgl-kembali" name="tgl_kembali_rencana" class="input" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" min="<?= date('Y-m-d') ?>" required>
        </div>
      </div>
    </div>
  </section>

  <section class="card mb-2" aria-labelledby="offline-scan-heading">
    <div class="card-header">
      <div>
        <h2 id="offline-scan-heading" class="card-title">Scan Unit yang Diserahkan</h2>
        <div class="text-muted" style="font-size:0.8rem;">Gunakan scanner USB atau ketik barcode unit lalu tekan Enter. Scan semua unit dari jenis alat yang sama.</div>
      </div>
      <span id="offline-unit-count" class="badge badge-primary">0 unit</span>
    </div>
    <div class="card-body">
      <div class="flex-gap" style="align-items:flex-end;">
        <div class="field" style="flex:1 1 260px;">
          <label for="offline-barcode-input">Barcode Unit</label>
          <input
            type="search"
            id="offline-barcode-input"
            class="input mono"
            placeholder="Scan barcode, mis. ALT-002-001"
            autocomplete="off"
            autocorrect="off"
            autocapitalize="characters"
            spellcheck="false"
          >
        </div>
        <button type="button" id="offline-scan-button" class="btn btn-primary">
          <?= icon('scan') ?>
          <span>Tambah Unit</span>
        </button>
      </div>
      <div id="offline-scan-feedback" class="alert alert-info mt-2" role="status" hidden></div>
      <div id="offline-unit-list" class="unit-picker-list mt-2" aria-live="polite">
        <p class="text-muted">Belum ada unit. Scan barcode untuk menambahkannya.</p>
      </div>
    </div>
  </section>

  <section class="card mb-2" aria-labelledby="offline-note-heading">
    <div class="card-header">
      <h2 id="offline-note-heading" class="card-title">Catatan</h2>
    </div>
    <div class="card-body">
      <div class="field">
        <label for="offline-catatan">Keperluan / Catatan (opsional)</label>
        <textarea id="offline-catatan" name="catatan" class="textarea" maxlength="230" placeholder="Catatan tambahan untuk transaksi..."></textarea>
      </div>
    </div>
  </section>

  <div class="page-actions">
    <button type="submit" id="offline-submit-button" class="btn btn-teal">
      <?= icon('check') ?>
      <span>Proses Peminjaman</span>
    </button>
  </div>
</form>
