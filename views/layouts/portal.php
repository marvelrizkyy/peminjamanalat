<?php
declare(strict_types=1);

$flashes = Flash::consumeAll();
$portalRole = $portalRole ?? Auth::ROLE_PEMINJAM;
$isPetugas = ($portalRole === Auth::ROLE_PETUGAS);
$pageTitle = $pageTitle ?? ($isPetugas ? 'Portal Petugas' : 'Portal Peminjam');
$topbarHeading = $topbarHeading ?? ($isPetugas ? 'Portal Operasional Petugas' : 'Portal Peminjam Alat');
$activeMenu = $activeMenu ?? 'beranda';
$breadcrumbs = $breadcrumbs ?? [['label' => $isPetugas ? 'Beranda' : 'Katalog']];
$currentUser = Auth::user() ?? [];

$pendingBadgeCount = 0;
$activeLoanCount = 0;
$notifications = [];
try {
    $pdo = Database::getConnection();
    if ($isPetugas) {
        $pendingBadgeCount = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'menunggu'")->fetchColumn();
        $notifStmt = $pdo->query(
            "SELECT p.id_peminjaman, p.status, p.jumlah, p.tgl_kembali_rencana,
                    u.nama_lengkap AS peminjam, a.nama_alat
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             JOIN alat a ON a.id_alat = p.id_alat
             WHERE p.status = 'menunggu'
                OR (p.status = 'disetujui' AND p.tgl_kembali_rencana < CURDATE())
             ORDER BY (p.status = 'disetujui') DESC, p.id_peminjaman DESC
             LIMIT 6"
        );
        $notifications = $notifStmt->fetchAll();
    } else {
        $stmtAktif = $pdo->prepare('SELECT fn_pinjam_aktif(?)');
        $stmtAktif->execute([(int) Auth::id()]);
        $activeLoanCount = (int) $stmtAktif->fetchColumn();
    }
} catch (Throwable) {
    $pendingBadgeCount = 0;
    $activeLoanCount = 0;
    $notifications = [];
}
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
<body data-base-url="<?= e(rtrim(base_url(), '/')) ?>" data-csrf="<?= e(Csrf::token()) ?>" data-role="<?= e($portalRole) ?>">
  <div id="app-shell" class="app-shell">
    <?php render_view('components/portal_sidebar', [
        'portalRole' => $portalRole,
        'activeMenu' => $activeMenu,
        'pendingBadgeCount' => $pendingBadgeCount,
        'activeLoanCount' => $activeLoanCount,
        'currentUser' => $currentUser,
    ]); ?>

    <div class="main-column">
      <?php render_view('components/portal_topbar', [
          'portalRole' => $portalRole,
          'topbarHeading' => $topbarHeading,
          'breadcrumbs' => $breadcrumbs,
          'currentUser' => $currentUser,
          'notifications' => $notifications,
      ]); ?>

      <main class="page-content" id="main-content">
        <?php render_view($contentView, get_defined_vars()); ?>
      </main>

      <footer class="app-footer no-print">
        <span>&copy; <?= date('Y') ?> <strong><?= e(APP_SHORT_NAME) ?></strong> &mdash; <?= e(APP_TAGLINE) ?></span>
        <span><?= e($isPetugas ? 'Portal Operasional Petugas' : 'Portal Layanan Peminjam') ?></span>
      </footer>
    </div>
  </div>

  <?php render_view('components/confirm_modal'); ?>

  <div id="toast-region" class="toast-region no-print" role="region" aria-label="Notifikasi"></div>
  <div id="toast-sr" class="visually-hidden" aria-live="polite"></div>
  <script id="initial-flashes" type="application/json"><?= json_encode($flashes, JSON_UNESCAPED_UNICODE) ?></script>

  <script src="<?= e(asset_url('assets/js/app.js')) ?>" defer></script>
  <?php if (!empty($pageScripts) && is_array($pageScripts)): ?>
    <?php foreach ($pageScripts as $scriptPath): ?>
      <script src="<?= e(asset_url($scriptPath)) ?>" defer></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
