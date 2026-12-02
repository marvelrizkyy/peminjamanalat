<?php
declare(strict_types=1);

$activeMenu = $activeMenu ?? 'dashboard';
$pendingBadgeCount = $pendingBadgeCount ?? 0;
$currentUser = $currentUser ?? [];
$nama = (string) ($currentUser['nama_lengkap'] ?? 'Administrator');
$parts = preg_split('/\s+/', trim($nama)) ?: ['A'];
$initials = strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . (isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : ''));

$menuGroups = [
    'Utama' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'url' => 'admin/dashboard.php', 'icon' => 'dashboard'],
    ],
    'Master Data' => [
        ['key' => 'users', 'label' => 'Data Pengguna', 'url' => 'admin/users.php', 'icon' => 'users'],
        ['key' => 'kategori', 'label' => 'Kategori Alat', 'url' => 'admin/kategori.php', 'icon' => 'category'],
        ['key' => 'alat', 'label' => 'Data Alat', 'url' => 'admin/alat.php', 'icon' => 'tool'],
        ['key' => 'cetak_label', 'label' => 'Cetak Label', 'url' => 'admin/cetak_label.php', 'icon' => 'print'],
    ],
    'Transaksi & Analitik' => [
        ['key' => 'peminjaman', 'label' => 'Data Peminjaman', 'url' => 'admin/peminjaman.php', 'icon' => 'borrow', 'badge' => $pendingBadgeCount],
        ['key' => 'pengembalian', 'label' => 'Data Pengembalian', 'url' => 'admin/pengembalian.php', 'icon' => 'return'],
        ['key' => 'laporan', 'label' => 'Laporan', 'url' => 'admin/laporan.php', 'icon' => 'report'],
        ['key' => 'log_aktivitas', 'label' => 'Log Aktivitas', 'url' => 'admin/log_aktivitas.php', 'icon' => 'activity'],
    ],
    'Sistem' => [
        ['key' => 'backup_restore', 'label' => 'Backup & Restore', 'url' => 'admin/backup_restore.php', 'icon' => 'refresh'],
    ],
    'Akun' => [
        ['key' => 'profil', 'label' => 'Profil', 'url' => 'admin/profil.php', 'icon' => 'profile'],
    ],
];

$brandSvg = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="15" rx="3"/><path d="M8 9h8"/><path d="M8 13h5"/><circle cx="17" cy="14" r="1.5" fill="#FFD34E" stroke="none"/></svg>';

$renderNavContent = static function () use ($menuGroups, $activeMenu): void {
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
          <?php if (!empty($item['badge']) && (int) $item['badge'] > 0): ?>
            <span class="nav-badge tabular-nums" title="Pengajuan menunggu"><?= (int) $item['badge'] ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach;
    endforeach;
};
?>

<!-- Sidebar Desktop Vertikal Minimalis -->
<aside class="sidebar-desktop no-print" aria-label="Navigasi Admin">
  <div class="sidebar-brand">
    <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="brand-link">
      <span class="brand-mark"><?= $brandSvg ?></span>
      <span class="brand-text-wrap">
        <span class="brand-name"><?= e(APP_SHORT_NAME) ?></span>
        <span class="brand-sub">Inventaris Alat</span>
      </span>
    </a>
  </div>

  <nav class="sidebar-nav" aria-label="Menu Utama Admin">
    <?php $renderNavContent(); ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= e(base_url('admin/profil.php')) ?>" class="sidebar-profile-card" title="Lihat Profil">
      <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
      <span class="sidebar-profile-meta">
        <span class="sidebar-profile-name"><?= e($nama) ?></span>
        <span class="sidebar-profile-role"><?= e((string) ($currentUser['role'] ?? 'admin')) ?></span>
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

<!-- Mobile Navigation Drawer (<dialog>) -->
<dialog id="mobile-drawer" class="mobile-drawer no-print" aria-label="Menu Navigasi Mobile">
  <div class="mobile-drawer-panel">
    <div class="sidebar-brand" style="padding-block-end:0.9rem;">
      <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="brand-link">
        <span class="brand-mark"><?= $brandSvg ?></span>
        <span class="brand-text-wrap">
          <span class="brand-name"><?= e(APP_SHORT_NAME) ?></span>
          <span class="brand-sub">Panel Admin</span>
        </span>
      </a>
      <button type="button" id="drawer-close-btn" class="btn btn-outline btn-icon" aria-label="Tutup menu" autofocus>
        <?= icon('x') ?>
      </button>
    </div>

    <nav class="sidebar-nav" aria-label="Menu Mobile Admin">
      <?php $renderNavContent(); ?>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-profile-card">
        <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
        <span class="sidebar-profile-meta">
          <span class="sidebar-profile-name"><?= e($nama) ?></span>
          <span class="sidebar-profile-role"><?= e((string) ($currentUser['role'] ?? 'admin')) ?></span>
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
