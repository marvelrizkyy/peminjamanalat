<?php
declare(strict_types=1);

$isLoan = ($type === 'peminjaman');
$data = $record ?? $data ?? [];
$idDoc = $isLoan ? (int) $data['id_peminjaman'] : (int) $data['id_pengembalian'];
$notaCode = ($isLoan ? 'PJM-' : 'KMB-') . $idDoc;
$notaNumber = 'NOTA-' . ($isLoan ? 'PJM-' : 'KMB-') . str_pad((string) $idDoc, 6, '0', STR_PAD_LEFT);
$docTitle = $isLoan ? 'Nota Peminjaman Alat' : 'Nota Pengembalian & Denda Alat';
$backUrl = $backUrl ?? base_url($isLoan ? 'admin/peminjaman.php' : 'admin/pengembalian.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($notaNumber) ?> — <?= e($docTitle) ?> | <?= e(APP_SHORT_NAME) ?></title>
  <style>
    :root {
      --ink: #202B2C;
      --muted: #536061;
      --border: #E9EEEA;
      --border-strong: #DCE3DD;
      --primary: #087F78;
      --accent: #FFD34E;
      --bg: #F4F6F2;
    }
    * { box-sizing: border-box; }
    html, body {
      overflow-x: clip;
      max-width: 100%;
    }
    body {
      margin: 0;
      padding: 20px 14px 40px;
      font-family: 'Plus Jakarta Sans', 'Inter', 'Segoe UI', Roboto, sans-serif;
      color: var(--ink);
      background: var(--bg);
      font-size: 13px;
      line-height: 1.45;
    }
    .toolbar {
      max-width: 740px;
      margin: 0 auto 16px;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      justify-content: space-between;
      align-items: center;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 10px 14px;
      box-shadow: 0 8px 24px -8px rgba(32, 43, 44, 0.08);
    }
    .toolbar-group {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      align-items: center;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 10px;
      border: 1px solid var(--border-strong);
      background: #fff;
      color: var(--ink);
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
    }
    .btn:hover { background: #F5F7F5; }
    .btn-primary {
      background: var(--accent);
      border-color: var(--accent);
      color: var(--ink);
      font-weight: 700;
    }
    .btn-primary:hover { background: #F5C431; }
    .btn-active {
      background: var(--primary);
      border-color: var(--primary);
      color: #fff;
    }

    /* Lembar Nota A5 / Resmi */
    .nota-sheet {
      max-width: 740px;
      margin: 0 auto;
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 18px;
      padding: 26px 30px;
      box-shadow: 0 12px 30px -8px rgba(32, 43, 44, 0.08);
    }
    .nota-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      border-bottom: 1.5px solid var(--border-strong);
      padding-bottom: 14px;
      margin-bottom: 16px;
    }
    .brand-row {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .brand-badge {
      padding: 7px 11px;
      border-radius: 10px;
      background: var(--primary);
      color: #fff;
      font-family: inherit;
      font-weight: 800;
      display: grid;
      place-items: center;
      font-size: 13px;
    }
    .doc-title {
      font-size: 17px;
      font-weight: 800;
      margin: 0;
      letter-spacing: -0.01em;
    }
    .doc-sub {
      font-size: 11.5px;
      color: var(--muted);
      margin: 2px 0 0;
    }
    .nota-meta {
      text-align: right;
      font-size: 12px;
    }
    .nota-no {
      font-family: ui-monospace, Consolas, monospace;
      font-size: 13.5px;
      font-weight: 700;
      color: var(--primary);
    }
    .status-pill {
      display: inline-block;
      margin-top: 4px;
      padding: 3px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      background: #E6F4F2;
      color: #065D58;
    }
    .grid-info {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
      margin-bottom: 16px;
    }
    .info-box {
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 11px 13px;
      background: #F5F7F5;
    }
    .info-box h2 {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--muted);
      margin: 0 0 6px;
    }
    .kv {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      font-size: 12.5px;
      margin-bottom: 3px;
    }
    .kv span:first-child { color: var(--muted); }
    .kv strong { text-align: right; font-variant-numeric: tabular-nums; }

    table.items-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 16px;
    }
    table.items-table th,
    table.items-table td {
      border: 1px solid var(--border-strong);
      padding: 8px 10px;
      text-align: left;
      font-variant-numeric: tabular-nums;
    }
    table.items-table th {
      background: #F6F8F5;
      color: var(--muted);
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
    }
    .summary-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      padding: 12px 14px;
      border: 1px solid var(--border);
      border-radius: 12px;
      background: #F5F7F5;
      margin-bottom: 16px;
    }
    .denda-total {
      font-size: 17px;
      font-weight: 800;
      font-variant-numeric: tabular-nums;
    }
    .barcode-footer {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 20px;
      flex-wrap: wrap;
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px solid var(--border);
    }
    .barcode-wrap {
      text-align: center;
      padding: 8px 12px;
      border: 1px solid var(--border-strong);
      border-radius: 10px;
      background: #FFFFFF;
      color: #000000;
    }
    .sign-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 24px 32px;
      margin-left: auto;
      max-width: 100%;
    }
    .sign-col {
      text-align: center;
      min-width: 140px;
      font-size: 12px;
    }
    .sign-line {
      height: 52px;
      border-bottom: 1px solid #94a3b8;
      margin-bottom: 5px;
    }
    .note-rules {
      margin-top: 14px;
      font-size: 11px;
      color: var(--muted);
    }

    /* Mode Struk Thermal 78mm */
    .nota-sheet.is-thermal {
      max-width: 78mm;
      padding: 14px 12px;
      font-size: 11.5px;
      border-radius: 4px;
    }
    .nota-sheet.is-thermal .nota-header {
      flex-direction: column;
      align-items: center;
      text-align: center;
      border-bottom-style: dashed;
      padding-bottom: 10px;
      margin-bottom: 10px;
    }
    .nota-sheet.is-thermal .nota-meta { text-align: center; }
    .nota-sheet.is-thermal .grid-info {
      grid-template-columns: 1fr;
      gap: 8px;
      margin-bottom: 10px;
    }
    .nota-sheet.is-thermal .info-box {
      background: #fff;
      border-style: dashed;
      padding: 7px 8px;
    }
    .nota-sheet.is-thermal table.items-table th,
    .nota-sheet.is-thermal table.items-table td {
      padding: 5px 6px;
      font-size: 11px;
    }
    .thermal-item-row { display: none; }
    .nota-sheet.is-thermal .items-table thead,
    .nota-sheet.is-thermal .standard-item-row { display: none; }
    .nota-sheet.is-thermal .thermal-item-row { display: table-row; }
    .nota-sheet.is-thermal .thermal-item-row td {
      border-style: dashed;
      padding: 8px;
    }
    .thermal-item-details {
      display: grid;
      gap: 5px;
      overflow-wrap: anywhere;
    }
    .thermal-item-details > div {
      display: flex;
      justify-content: space-between;
      gap: 8px;
    }
    .thermal-item-details > div:first-child {
      padding-bottom: 5px;
      border-bottom: 1px dashed var(--border-strong);
      font-size: 12px;
    }
    .thermal-item-details > div > span {
      color: var(--muted);
    }
    .nota-sheet.is-thermal .summary-row {
      flex-direction: column;
      align-items: flex-start;
      gap: 6px;
      padding: 8px 10px;
    }
    .nota-sheet.is-thermal .barcode-footer {
      flex-direction: column;
      align-items: center;
      gap: 12px;
    }
    .nota-sheet.is-thermal .sign-grid {
      width: 100%;
      justify-content: space-between;
      gap: 12px;
      margin-left: 0;
    }
    .nota-sheet.is-thermal .sign-col { min-width: 110px; }

    @media print {
      body { background: #fff; padding: 0; }
      .toolbar { display: none !important; }
      .nota-sheet {
        box-shadow: none;
        border: 0;
        max-width: 100%;
        padding: 8px;
      }
      .nota-sheet.is-thermal {
        max-width: 78mm;
        margin: 0 auto;
      }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <div class="toolbar-group">
      <a href="<?= e($backUrl) ?>" class="btn">&larr; Kembali</a>
      <button type="button" class="btn <?= $format === 'a5' ? 'btn-active' : '' ?>" id="fmt-a5-btn">Format A5 Resmi</button>
      <button type="button" class="btn <?= $format === 'thermal' ? 'btn-active' : '' ?>" id="fmt-thermal-btn">Struk Thermal 78mm</button>
    </div>
    <div class="toolbar-group">
      <button type="button" class="btn btn-primary" id="print-nota-btn">Cetak Nota</button>
    </div>
  </div>

  <article id="nota-sheet" class="nota-sheet <?= $format === 'thermal' ? 'is-thermal' : '' ?>">
    <header class="nota-header">
      <div class="brand-row">
        <div class="brand-badge">SP</div>
        <div>
          <h1 class="doc-title"><?= e($docTitle) ?></h1>
          <p class="doc-sub"><?= e(APP_TAGLINE) ?></p>
        </div>
      </div>
      <div class="nota-meta">
        <div class="nota-no"><?= e($notaNumber) ?></div>
        <div>Dicetak: <?= e(date('d/m/Y H:i')) ?> WIB</div>
        <?php if ($isLoan): ?>
          <span class="status-pill">Status: <?= e((string) $data['status']) ?></span>
        <?php else: ?>
          <span class="status-pill">Ref Pinjam #<?= (int) $data['id_peminjaman'] ?></span>
        <?php endif; ?>
      </div>
    </header>

    <section class="grid-info">
      <div class="info-box">
        <h2>Identitas Peminjam</h2>
        <?php $namaPeminjam = $isLoan ? $data['peminjam'] : $data['nama_peminjam']; ?>
        <div class="kv"><span>Nama</span><strong><?= e($namaPeminjam) ?></strong></div>
        <div class="kv"><span>Username</span><strong>@<?= e($data['username_peminjam']) ?></strong></div>
        <div class="kv"><span>No. Telepon</span><strong><?= e($data['telp_peminjam'] ?: '-') ?></strong></div>
      </div>

      <div class="info-box">
        <h2>Informasi Waktu &amp; Petugas</h2>
        <?php if ($isLoan): ?>
          <div class="kv"><span>Tgl Pengajuan</span><strong><?= e(format_tanggal((string) $data['tgl_pengajuan'], true)) ?></strong></div>
          <div class="kv"><span>Tgl Pinjam</span><strong><?= e(format_tanggal((string) $data['tgl_pinjam'])) ?></strong></div>
          <div class="kv"><span>Rencana Kembali</span><strong><?= e(format_tanggal((string) $data['tgl_kembali_rencana'])) ?></strong></div>
          <div class="kv"><span>Petugas</span><strong><?= e($data['nama_petugas'] ?: '-') ?></strong></div>
        <?php else: ?>
          <div class="kv"><span>Tgl Pinjam</span><strong><?= e(format_tanggal((string) $data['tgl_pinjam'])) ?></strong></div>
          <div class="kv"><span>Rencana Kembali</span><strong><?= e(format_tanggal((string) $data['tgl_kembali_rencana'])) ?></strong></div>
          <div class="kv"><span>Tgl Dikembalikan</span><strong><?= e(format_tanggal((string) $data['tgl_kembali'])) ?></strong></div>
          <div class="kv"><span>Petugas Penerima</span><strong><?= e($data['nama_petugas']) ?></strong></div>
        <?php endif; ?>
      </div>
    </section>

    <table class="items-table">
      <thead>
        <tr>
          <th>Kode</th>
          <th>Barcode</th>
          <th>Nama Alat</th>
          <th>Kategori</th>
          <th>Kondisi</th>
          <th style="text-align:right;">Jumlah</th>
        </tr>
      </thead>
      <tbody>
        <tr class="standard-item-row">
          <td style="font-family:monospace;font-weight:700;"><?= e($data['kode_alat']) ?></td>
          <td style="font-family:monospace;"><?= e($data['barcode'] ?: $data['kode_alat']) ?></td>
          <td><strong><?= e($data['nama_alat']) ?></strong></td>
          <td><?= e($data['nama_kategori']) ?></td>
          <td><?= e(ucfirst((string) ($isLoan ? $data['kondisi_alat'] : $data['kondisi_kembali']))) ?></td>
          <td style="text-align:right;font-weight:700;"><?= (int) $data['jumlah'] ?> unit</td>
        </tr>
        <tr class="thermal-item-row">
          <td colspan="6">
            <div class="thermal-item-details">
              <div><strong><?= e($data['nama_alat']) ?></strong><strong><?= (int) $data['jumlah'] ?> unit</strong></div>
              <div><span>Kode alat</span><strong><?= e($data['kode_alat']) ?></strong></div>
              <div><span>Barcode</span><strong><?= e($data['barcode'] ?: $data['kode_alat']) ?></strong></div>
              <div><span>Kategori</span><strong><?= e($data['nama_kategori']) ?></strong></div>
              <div><span>Kondisi</span><strong><?= e(ucfirst((string) ($isLoan ? $data['kondisi_alat'] : $data['kondisi_kembali']))) ?></strong></div>
            </div>
          </td>
        </tr>
        <?php if (!empty($units)): ?>
          <tr>
            <td colspan="6" style="background:#f8fafc;font-size:11.5px;">
              <strong>Daftar Barcode Unit:</strong>
              <?php foreach ($units as $idx => $u):
                  $uCode = (string) ($u['barcode_unit'] ?? $u['barcode'] ?? '');
                  $uKond = (string) ($u['kondisi_kembali'] ?? $u['kondisi_unit'] ?? '');
              ?>
                <span style="display:inline-block;font-family:monospace;font-weight:700;padding:2px 8px;margin:2px 4px 2px 0;border:1px solid #DCE3DD;background:#fff;border-radius:999px;">
                  <?= e($uCode) ?><?= $uKond !== '' ? ' (' . e(ucfirst($uKond)) . ')' : '' ?>
                </span>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <div class="summary-row">
      <div>
        <div style="font-size:11.5px;color:var(--muted);">Catatan Transaksi</div>
        <div><?= e($data['catatan'] ?: '-') ?></div>
      </div>
      <?php if (!$isLoan): ?>
        <div style="text-align:right;">
          <div style="font-size:11.5px;color:var(--muted);">
            Keterlambatan: <strong><?= (int) $data['hari_terlambat'] ?> hari</strong> (&times; <?= e(format_rupiah(DENDA_PER_HARI)) ?>/hr/unit)
          </div>
          <div class="denda-total">Total Denda: <?= e(format_rupiah($data['denda'])) ?></div>
        </div>
      <?php else: ?>
        <div style="text-align:right;">
          <div style="font-size:11.5px;color:var(--muted);">Tarif Denda Keterlambatan</div>
          <div style="font-weight:700;"><?= e(format_rupiah(DENDA_PER_HARI)) ?> / hari / unit</div>
        </div>
      <?php endif; ?>
    </div>

    <div class="barcode-footer">
      <div class="barcode-wrap">
        <div id="nota-barcode-target" data-barcode-val="<?= e($notaCode) ?>"></div>
        <div style="font-family:monospace;font-size:11.5px;font-weight:700;margin-top:2px;"><?= e($notaCode) ?></div>
      </div>

      <div class="sign-grid">
        <div class="sign-col">
          <div>Peminjam</div>
          <div class="sign-line"></div>
          <strong><?= e($namaPeminjam) ?></strong>
        </div>
        <div class="sign-col">
          <div>Petugas / Admin</div>
          <div class="sign-line"></div>
          <strong><?= e($data['nama_petugas'] ?: ($currentUser['nama_lengkap'] ?? 'Administrator')) ?></strong>
        </div>
      </div>
    </div>

    <div class="note-rules">
      * Simpan nota ini sebagai bukti sah transaksi peminjaman/pengembalian alat. Barcode <code style="font-family:monospace;"><?= e($notaCode) ?></code> dapat dipindai langsung di menu Scan Barcode.
    </div>
  </article>

  <script src="<?= e(asset_url('assets/js/barcode.js')) ?>"></script>
  <script>
    (function () {
      const target = document.getElementById('nota-barcode-target');
      if (target && window.SimpatiBarcode) {
        target.innerHTML = window.SimpatiBarcode.renderBarcodeSvg(target.getAttribute('data-barcode-val'), 40);
      }

      const sheet = document.getElementById('nota-sheet');
      const a5Btn = document.getElementById('fmt-a5-btn');
      const thBtn = document.getElementById('fmt-thermal-btn');

      a5Btn.addEventListener('click', () => {
        sheet.classList.remove('is-thermal');
        a5Btn.classList.add('btn-active');
        thBtn.classList.remove('btn-active');
      });

      thBtn.addEventListener('click', () => {
        sheet.classList.add('is-thermal');
        thBtn.classList.add('btn-active');
        a5Btn.classList.remove('btn-active');
      });

      document.getElementById('print-nota-btn').addEventListener('click', () => window.print());
    })();
  </script>
</body>
</html>
