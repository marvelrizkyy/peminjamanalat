<?php
declare(strict_types=1);

$flashes = Flash::consumeAll();
$authView = $authView ?? 'login';
$pageTitle = $pageTitle ?? 'Masuk Sistem';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light">
  <title><?= e($pageTitle) ?> | <?= e(APP_SHORT_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/app.css')) ?>">
</head>
<body class="auth-body">
  <main class="auth-shell">
    <section class="auth-card">
      <div class="auth-card-inner">
        <div class="auth-brand">
          <span class="brand-mark" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="15" rx="3"/><path d="M8 9h8"/><path d="M8 13h5"/><circle cx="17" cy="14" r="1.5" fill="#FFD34E" stroke="none"/></svg>
          </span>
          <div>
            <div class="brand-name" style="font-size:1.15rem;"><?= e(APP_SHORT_NAME) ?></div>
            <div style="font-size:0.78rem;color:var(--text-muted);"><?= e(APP_TAGLINE) ?></div>
          </div>
        </div>

        <?php foreach ($flashes as $f): ?>
          <?php
            $alertClass = match ($f['type']) {
                'success' => 'alert-success',
                'error' => 'alert-danger',
                'warning' => 'alert-warning',
                default => 'alert-info',
            };
          ?>
          <div class="alert <?= e($alertClass) ?>" role="alert">
            <?= icon($f['type'] === 'success' ? 'check' : 'alert') ?>
            <div><?= e($f['message']) ?></div>
          </div>
        <?php endforeach; ?>

        <?php if ($authView === 'login'): ?>
          <h1 style="font-size:1.38rem;margin-block-end:0.35rem;">Selamat Datang Kembali</h1>
          <p class="text-muted" style="font-size:0.875rem;margin-block-end:1.35rem;">
            Masuk dengan akun aktif Anda untuk mengelola inventaris, label unit, dan peminjaman alat.
          </p>

          <?php if (empty($hasConfiguredAdmin)): ?>
            <div class="alert alert-warning" role="status">
              <?= icon('shield') ?>
              <div>
                <strong>Konfigurasi Awal Diperlukan:</strong> Akun Admin pada database belum menggunakan hash <code>password_hash()</code>.
                <?php if (in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1', 'localhost'], true)): ?>
                  Buka <a href="<?= e(base_url('setup_admin.php')) ?>" class="fw-700" style="text-decoration:underline;">Setup Admin Lokal</a> atau jalankan <code>scripts/setup_admin.php</code>.
                <?php else: ?>
                  Hubungi administrator server untuk menjalankan prosedur Setup Admin di README.
                <?php endif; ?>
              </div>
            </div>
          <?php endif; ?>

          <form method="POST" action="<?= e(base_url('login.php')) ?>" data-validate>
            <?= Csrf::field() ?>

            <div class="field">
              <label for="login-username">Username <span aria-hidden="true">*</span></label>
              <input
                type="text"
                id="login-username"
                name="username"
                class="input"
                autocomplete="username"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                enterkeyhint="next"
                required
                autofocus
                placeholder="Masukkan username"
              >
            </div>

            <div class="field">
              <label for="login-password">Password <span aria-hidden="true">*</span></label>
              <div class="input-with-action">
                <input
                  type="password"
                  id="login-password"
                  name="password"
                  class="input"
                  autocomplete="current-password"
                  enterkeyhint="done"
                  required
                  placeholder="Masukkan password"
                >
                <button
                  type="button"
                  class="input-action-btn"
                  data-toggle-password="login-password"
                  aria-pressed="false"
                  aria-label="Tampilkan password"
                >
                  <span class="icon-eye"><?= icon('eye') ?></span>
                  <span class="icon-eye-off"><?= icon('eye-off') ?></span>
                </button>
              </div>
            </div>

            <button type="submit" class="btn btn-primary" style="inline-size:100%;margin-block-start:0.5rem;">
              <?= icon('lock') ?>
              <span>Masuk Sistem</span>
            </button>
          </form>

        <?php elseif ($authView === 'setup'): ?>
          <h1 style="font-size:1.35rem;margin-block-end:0.35rem;">Buat / Atur Akun Admin</h1>
          <p class="text-muted" style="font-size:0.86rem;margin-block-end:1.25rem;">
            Masukkan username dan password baru untuk akun Admin (khusus akses lokal sebelum Admin aktif).
          </p>

          <form method="POST" action="<?= e(base_url('setup_admin.php')) ?>" data-validate>
            <?= Csrf::field() ?>

            <div class="field">
              <label for="setup-username">Username <span aria-hidden="true">*</span></label>
              <input
                type="text"
                id="setup-username"
                name="username"
                class="input"
                value="<?= e(!empty($adminAccounts) ? $adminAccounts[0]['username'] : 'admin') ?>"
                autocomplete="username"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                required
                autofocus
                placeholder="Contoh: admin"
              >
            </div>

            <div class="field">
              <label for="setup-password">Password (min. 6 karakter) <span aria-hidden="true">*</span></label>
              <div class="input-with-action">
                <input
                  type="password"
                  id="setup-password"
                  name="password"
                  class="input"
                  autocomplete="new-password"
                  minlength="6"
                  required
                  placeholder="Masukkan password admin"
                >
                <button type="button" class="input-action-btn" data-toggle-password="setup-password" aria-pressed="false" aria-label="Tampilkan password">
                  <span class="icon-eye"><?= icon('eye') ?></span>
                  <span class="icon-eye-off"><?= icon('eye-off') ?></span>
                </button>
              </div>
            </div>

            <div class="flex-between mt-2">
              <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline">Kembali ke Login</a>
              <button type="submit" class="btn btn-primary">Simpan Akun Admin</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <div id="toast-region" class="toast-region" role="region" aria-label="Notifikasi"></div>
  <div id="toast-sr" class="visually-hidden" aria-live="polite"></div>
  <script id="initial-flashes" type="application/json"><?= json_encode($flashes, JSON_UNESCAPED_UNICODE) ?></script>
  <script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
