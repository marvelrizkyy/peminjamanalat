<?php
declare(strict_types=1);
$user = Auth::user() ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cetak <?= e($report['title']) ?> | <?= e(APP_SHORT_NAME) ?></title>
  <style>
    body {
      font-family: 'Plus Jakarta Sans', 'Inter', 'Segoe UI', Roboto, sans-serif;
      color: #202B2C;
      background: #ffffff;
      margin: 24px;
      font-size: 12.5px;
      line-height: 1.45;
    }
    .print-toolbar {
      display: flex;
      gap: 8px;
      justify-content: flex-end;
      margin-bottom: 16px;
    }
    .btn-print {
      background: #FFD34E;
      color: #202B2C;
      border: 0;
      padding: 8px 14px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 700;
    }
    .btn-close {
      background: #F5F7F5;
      color: #202B2C;
      border: 1px solid #E9EEEA;
      padding: 8px 14px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 600;
    }
    .doc-header {
      border-bottom: 2px solid #087F78;
      padding-bottom: 12px;
      margin-bottom: 14px;
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      gap: 16px;
    }
    .doc-title {
      font-size: 18px;
      font-weight: 700;
      margin: 0 0 4px 0;
    }
    .doc-sub {
      color: #536061;
      margin: 0;
    }
    .meta-box {
      background: #F5F7F5;
      border: 1px solid #E9EEEA;
      border-radius: 10px;
      padding: 8px 12px;
      margin-bottom: 14px;
      display: flex;
      flex-wrap: wrap;
      gap: 16px;
      font-size: 11.5px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }
    th, td {
      border: 1px solid #DCE3DD;
      padding: 6px 8px;
      text-align: left;
      font-variant-numeric: tabular-nums;
    }
    th {
      background: #F6F8F5;
      color: #536061;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
    }
    tr:nth-child(even) td {
      background: #FAFBFA;
    }
    .sign-block {
      margin-top: 28px;
      display: flex;
      justify-content: flex-end;
    }
    .sign-box {
      text-align: center;
      min-width: 220px;
    }
    .sign-space {
      height: 58px;
    }
    @media print {
      .print-toolbar { display: none; }
      body { margin: 10px; }
    }
  </style>
</head>
<body>
  <div class="print-toolbar">
    <button type="button" class="btn-close" id="close-print-btn">Tutup</button>
    <button type="button" class="btn-print" id="do-print-btn">Cetak Dokumen</button>
  </div>

  <header class="doc-header">
    <div>
      <h1 class="doc-title"><?= e($report['title']) ?></h1>
      <p class="doc-sub"><?= e(APP_TAGLINE) ?></p>
    </div>
    <div style="text-align:right;font-size:11.5px;color:#475569;">
      <div>Tanggal Cetak: <?= e(date('d/m/Y H:i')) ?> WIB</div>
      <div>Dicetak oleh: <?= e($user['nama_lengkap'] ?? 'Administrator') ?></div>
    </div>
  </header>

  <section class="meta-box">
    <?php foreach ($filterMeta as $k => $v): ?>
      <div><strong><?= e($k) ?>:</strong> <?= e($v) ?></div>
    <?php endforeach; ?>
  </section>

  <table>
    <thead>
      <tr>
        <?php foreach ($report['headers'] as $hdr): ?>
          <th><?= e($hdr) ?></th>
        <?php endforeach; ?>
      </tr>
    </thead>
    <tbody>
      <?php if ($report['export_rows'] === []): ?>
        <tr>
          <td colspan="<?= count($report['headers']) ?>" style="text-align:center;color:#64748b;padding:16px;">
            Tidak ada data untuk filter laporan yang dipilih.
          </td>
        </tr>
      <?php else: ?>
        <?php foreach ($report['export_rows'] as $row): ?>
          <tr>
            <?php foreach ($row as $cell): ?>
              <td><?= e($cell) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="sign-block">
    <div class="sign-box">
      <div>Mengetahui, Administrator</div>
      <div class="sign-space"></div>
      <div><strong><?= e($user['nama_lengkap'] ?? 'Administrator') ?></strong></div>
    </div>
  </div>

  <script>
    document.getElementById('do-print-btn').addEventListener('click', () => window.print());
    document.getElementById('close-print-btn').addEventListener('click', () => window.close());
    window.addEventListener('load', () => window.print());
  </script>
</body>
</html>
