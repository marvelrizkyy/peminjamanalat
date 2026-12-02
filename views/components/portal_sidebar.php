<?php
declare(strict_types=1);

$portalRole = $portalRole ?? Auth::ROLE_PEMINJAM;
$isPetugas = ($portalRole === Auth::ROLE_PETUGAS);
$activeMenu = $activeMenu ?? 'beranda';
$pendingBadgeCount = (int) ($pendingBadgeCount ?? 0);
$activeLoanCount = (int) ($activeLoanCount ?? 0);
$currentUser = $currentUser ?? [];
$nama = (string) ($currentUser['nama_lengkap'] ?? ($isPetugas ? 'Petugas' : 'Peminjam'));
$parts = preg_split('/\s+/', trim($nama)) ?: [$isPetugas ? 'P' : 'M'];
$initials = strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . (isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : ''));

if ($isPetugas) {
    $homeUrl = 'petugas/index.php';
    $portalSub = 'Portal Petugas';
    $menuGroups = [
        'Utama' => [
            ['key' => 'beranda', 'label' => 'Beranda Petugas', 'url' => 'petugas/index.php', 'icon' => 'dashboard'],
        ],
        'Operasional Loket' => [
            ['key' => 'peminjaman', 'label' => 'Verifikasi Peminjaman', 'url' => 'petugas/peminjaman.php', 'icon' => 'borrow', 'badge' => $pendingBadgeCount > 0 ? (string) $pendingBadgeCount : ''],
            ['key' => 'peminjaman-offline', 'label' => 'Peminjaman Offline', 'url' => 'petugas/peminjaman_offline.php', 'icon' => 'barcode'],
            ['key' => 'pengembalian', 'label' => 'Proses Pengembalian', 'url' => 'petugas/pengembalian.php', 'icon' => 'return'],
            ['key' => 'scan', 'label' => 'Scan Barcode Loket', 'url' => 'petugas/scan.php', 'icon' => 'scan'],
            ['key' => 'alat', 'label' => 'Cek Alat & Unit', 'url' => 'petugas/alat.php', 'icon' => 'tool'],
        ],
        'Akun' => [
            ['key' => 'profil', 'label' => 'Profil Saya', 'url' => 'petugas/profil.php', 'icon' => 'profile'],
        ],
    ];
} else {
    $homeUrl = 'peminjam/index.php';
    $portalSub = 'Portal Peminjam';
    $menuGroups = [
        'Utama' => [
            ['key' => 'beranda', 'label' => 'Katalog Alat', 'url' => 'peminjam/index.php', 'icon' => 'tool'],
        ],
        'Transaksi Saya' => [
            ['key' => 'riwayat', 'label' => 'Riwayat Pinjaman', 'url' => 'peminjam/riwayat.php', 'icon' => 'borrow', 'badge' => $activeLoanCount > 0 ? ($activeLoanCount . '/' . MAX_PINJAM_AKTIF) : ''],
        ],
        'Akun' => [
            ['key' => 'profil', 'label' => 'Profil Saya', 'url' => 'peminjam/profil.php', 'icon' => 'profile'],
        ],
    ];
}

$brandSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="15" rx="3"/><path d="M8 9h8"/><path d="M8 13h5"/><circle cx="17" cy="14" r="1.5" fill="#FFD34E" stroke="none"/></svg>';

$renderPortalNav = static function () use ($menuGroups, $activeMenu): void {
    foreach ($menuGroups as $groupTitle => $items): ?>
      <div class="sidebar-section-label"><?= e($groupTitle) ?></div>
      <?php foreach ($items as $item):
          $isActive = $activeMenu === $item['key'];
      ?>
        <a
          href="<?= e(base_url($item['url'])) ?>"
          class="nav-link <?= $isActive ? 'is-active' : '' ?>"
          <?= $isActive ? 'aria-current="page"' : '' ?>
          title="<?= e($item['label']) ?>"
        >
          <?= icon($item['icon']) ?>
          <span class="nav-label"><?= e($item['label']) ?></span>
          <?php if (!empty($item['badge'])): ?>
            <span class="nav-badge tabular-nums"><?= e($item['badge']) ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach;
    endforeach;
};
?>

<aside class="sidebar-desktop no-print" aria-label="Navigasi <?= e($portalSub) ?>">
  <div class="sidebar-brand">
    <a href="<?= e(base_url($homeUrl)) ?>" class="brand-link">
      <span class="brand-mark"><?= $brandSvg ?></span>
      <span class="brand-text-wrap">
        <span class="brand-name"><?= e(APP_SHORT_NAME) ?></span>
        <span class="brand-sub"><?= e($portalSub) ?></span>
      </span>
    </a>
  </div>

  <nav class="sidebar-nav" aria-label="Menu <?= e($portalSub) ?>">
    <?php $renderPortalNav(); ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= e(base_url(($isPetugas ? 'petugas' : 'peminjam') . '/profil.php')) ?>" class="sidebar-profile-card" title="Lihat Profil">
      <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
      <span class="sidebar-profile-meta">
        <span class="sidebar-profile-name"><?= e($nama) ?></span>
        <span class="sidebar-profile-role"><?= e($isPetugas ? 'Petugas' : 'Peminjam') ?></span>
      </span>
    </a>
    <form method="POST" action="<?= e(base_url('logout.php')) ?>">
      <?= Csrf::field() ?>
      <button type="submit" class="nav-link nav-link-danger" title="Logout">
        <?= icon('logout') ?>
        <span class="nav-label">Logout</span>
      </button>
    </form>
  </div>
</aside>

<dialog id="mobile-drawer" class="mobile-drawer no-print" aria-label="Menu Navigasi Mobile">
  <div class="mobile-drawer-panel">
    <div class="sidebar-brand" style="padding-block-end:0.9rem;">
      <a href="<?= e(base_url($homeUrl)) ?>" class="brand-link">
        <span class="brand-mark"><?= $brandSvg ?></span>
        <span class="brand-text-wrap">
          <span class="brand-name"><?= e(APP_SHORT_NAME) ?></span>
          <span class="brand-sub"><?= e($portalSub) ?></span>
        </span>
      </a>
      <button type="button" id="drawer-close-btn" class="btn btn-outline btn-icon" aria-label="Tutup menu" autofocus>
        <?= icon('x') ?>
      </button>
    </div>

    <nav class="sidebar-nav" aria-label="Menu Mobile <?= e($portalSub) ?>">
      <?php $renderPortalNav(); ?>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-profile-card">
        <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
        <span class="sidebar-profile-meta">
          <span class="sidebar-profile-name"><?= e($nama) ?></span>
          <span class="sidebar-profile-role"><?= e($isPetugas ? 'Petugas' : 'Peminjam') ?></span>
        </span>
      </div>
      <form method="POST" action="<?= e(base_url('logout.php')) ?>">
        <?= Csrf::field() ?>
        <button type="submit" class="nav-link nav-link-danger">
          <?= icon('logout') ?>
          <span class="nav-label">Logout</span>
        </button>
      </form>
    </div>
  </div>
</dialog>
