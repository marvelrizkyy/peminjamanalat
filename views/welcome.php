<?php
declare(strict_types=1);

$flashes = Flash::consumeAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title>Selamat Datang | <?= e(APP_SHORT_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
</head>
<body class="welcome-page">
  <header class="welcome-nav">
    <div class="welcome-container welcome-nav-inner">
      <a href="<?= e(base_url()) ?>" class="welcome-brand" aria-label="<?= e(APP_SHORT_NAME) ?> - Beranda">
        <span class="welcome-brand-mark" aria-hidden="true">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="15" rx="3"/><path d="M8 9h8"/><path d="M8 13h5"/><circle cx="17" cy="14" r="1.5" fill="#FFD34E" stroke="none"/></svg>
        </span>
        <span>
          <strong><?= e(APP_SHORT_NAME) ?></strong>
          <small>Sistem Peminjaman Alat</small>
        </span>
      </a>
      <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline welcome-nav-login">Masuk</a>
    </div>
  </header>

  <?php if ($flashes !== []): ?>
    <div class="welcome-container welcome-flashes">
      <?php foreach ($flashes as $flash): ?>
        <?php
          $alertClass = match ($flash['type']) {
              'success' => 'alert-success',
              'error' => 'alert-danger',
              'warning' => 'alert-warning',
              default => 'alert-info',
          };
        ?>
        <div class="alert <?= e($alertClass) ?>" role="alert">
          <?= icon($flash['type'] === 'success' ? 'check' : 'alert') ?>
          <div><?= e($flash['message']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <main>
    <section class="welcome-container welcome-hero">
      <div class="welcome-hero-copy">
        <span class="welcome-eyebrow"><span aria-hidden="true"></span> Inventaris dan transaksi dalam satu tempat</span>
        <h1>Urusan pinjam alat, <span>lebih tertata.</span></h1>
        <p class="welcome-lead">
          Temukan informasi alat, ajukan peminjaman, dan pantau pengembalian dengan alur yang jelas.
        </p>
        <div class="welcome-actions">
          <a href="<?= e(base_url('login.php')) ?>" class="btn btn-teal">
            <?= icon('lock') ?>
            <span>Masuk ke Sistem</span>
          </a>
          <a href="#cara-kerja" class="welcome-secondary-link">Lihat cara kerja <span aria-hidden="true">↓</span></a>
        </div>
        <p class="welcome-access-note">
          <span aria-hidden="true"><?= icon('shield') ?></span>
          Akses tersedia untuk akun yang telah terdaftar.
        </p>
      </div>

      <div class="welcome-visual" aria-hidden="true">
        <div class="welcome-visual-orbit"></div>
        <div class="welcome-floating-note">
          <span class="welcome-note-icon"><?= icon('check') ?></span>
          <span><strong>Setiap unit terdata</strong><small>Barcode untuk serah-terima</small></span>
        </div>
        <div class="welcome-inventory-card">
          <div class="welcome-card-topline">
            <span class="welcome-card-mark"><?= icon('tool') ?></span>
            <span><strong>Inventaris alat</strong><small>Kelola dengan lebih rapi</small></span>
            <span class="welcome-card-dots" aria-hidden="true">•••</span>
          </div>
          <div class="welcome-unit-row">
            <span class="welcome-unit-icon"><?= icon('package') ?></span>
            <span class="welcome-unit-copy"><strong>Unit fisik</strong><small>Identitas unik untuk setiap alat</small></span>
            <span class="welcome-unit-check"><?= icon('check') ?></span>
          </div>
          <div class="welcome-label-card">
            <div class="welcome-label-heading"><span>LABEL UNIT</span><span>SIMAPTI</span></div>
            <div class="welcome-barcode"></div>
            <div class="welcome-label-caption">SCAN • CATAT • LACAK</div>
          </div>
          <div class="welcome-card-footer">
            <span class="welcome-status-dot"></span>
            Mendukung alur peminjaman dan pengembalian
          </div>
        </div>
      </div>
    </section>

    <section id="cara-kerja" class="welcome-container welcome-how">
      <div class="welcome-section-heading">
        <span class="welcome-section-kicker">Sederhana dan transparan</span>
        <h2>Semua proses lebih mudah diikuti</h2>
        <p>Informasi dan status transaksi tersimpan rapi dari awal hingga alat kembali.</p>
      </div>
      <div class="welcome-steps">
        <article class="welcome-step">
          <span class="welcome-step-number">01</span>
          <span class="welcome-step-icon"><?= icon('search') ?></span>
          <h3>Temukan alat</h3>
          <p>Lihat informasi inventaris dan ketersediaan alat sebelum mengajukan.</p>
        </article>
        <article class="welcome-step">
          <span class="welcome-step-number">02</span>
          <span class="welcome-step-icon"><?= icon('borrow') ?></span>
          <h3>Ajukan peminjaman</h3>
          <p>Catat kebutuhan dan jadwal peminjaman melalui akun Anda.</p>
        </article>
        <article class="welcome-step">
          <span class="welcome-step-number">03</span>
          <span class="welcome-step-icon"><?= icon('return') ?></span>
          <h3>Pantau pengembalian</h3>
          <p>Ikuti status transaksi dan informasi pengembalian alat.</p>
        </article>
      </div>
    </section>
  </main>

  <footer class="welcome-footer">
    <div class="welcome-container">
      <span>&copy; <?= date('Y') ?> <?= e(APP_SHORT_NAME) ?></span>
      <span><?= e(APP_TAGLINE) ?></span>
    </div>
  </footer>
</body>
</html>
