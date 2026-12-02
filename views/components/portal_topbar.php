<?php
declare(strict_types=1);

$portalRole = $portalRole ?? Auth::ROLE_PEMINJAM;
$isPetugas = ($portalRole === Auth::ROLE_PETUGAS);
$topbarHeading = $topbarHeading ?? ($isPetugas ? 'Portal Operasional Petugas' : 'Portal Peminjam Alat');
$breadcrumbs = $breadcrumbs ?? [['label' => $isPetugas ? 'Beranda' : 'Katalog']];
$currentUser = $currentUser ?? [];
$notifications = $notifications ?? [];
$nama = (string) ($currentUser['nama_lengkap'] ?? ($isPetugas ? 'Petugas' : 'Peminjam'));
$parts = preg_split('/\s+/', trim($nama)) ?: [$isPetugas ? 'P' : 'M'];
$initials = strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . (isset($parts[1]) ? mb_substr($parts[1], 0, 1, 'UTF-8') : ''));
$notifCount = count($notifications);
$prefix = $isPetugas ? 'petugas' : 'peminjam';
?>
<header class="topbar no-print">
  <div class="topbar-left">
    <button
      type="button"
      id="drawer-open-btn"
      class="btn btn-outline btn-icon btn-mobile-menu"
      aria-label="Buka menu navigasi"
      aria-expanded="false"
      aria-controls="mobile-drawer"
    >
      <?= icon('menu') ?>
    </button>

    <div class="topbar-title-group">
      <div class="topbar-heading"><?= e($topbarHeading) ?></div>
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(base_url($prefix . '/index.php')) ?>"><?= e(ucfirst($prefix)) ?></a>
        <?php foreach ($breadcrumbs as $idx => $bc): ?>
          <span aria-hidden="true">/</span>
          <?php if (!empty($bc['url']) && $idx < count($breadcrumbs) - 1): ?>
            <a href="<?= e(base_url($bc['url'])) ?>"><?= e($bc['label']) ?></a>
          <?php else: ?>
            <span class="breadcrumb-current" aria-current="page"><?= e($bc['label']) ?></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>

  <div class="topbar-right">
    <form
      method="GET"
      action="<?= e(base_url($isPetugas ? 'petugas/alat.php' : 'peminjam/index.php')) ?>"
      class="topbar-search-form"
      role="search"
    >
      <input
        type="search"
        name="<?= $isPetugas ? 'search' : 'q' ?>"
        class="topbar-search-input"
        placeholder="<?= $isPetugas ? 'Cari alat / unit...' : 'Cari nama / kode alat...' ?>"
        aria-label="Cari peralatan"
      >
      <button type="submit" class="topbar-search-btn" aria-label="Cari alat">
        <?= icon('search') ?>
      </button>
    </form>

    <?php if ($isPetugas): ?>
      <button
        type="button"
        class="btn btn-ghost btn-icon notif-btn"
        popovertarget="notif-menu-popover"
        aria-label="Notifikasi antrean dan keterlambatan"
        title="Notifikasi"
      >
        <?= icon('bell') ?>
        <?php if ($notifCount > 0): ?>
          <span class="notif-dot tabular-nums"><?= $notifCount ?></span>
        <?php endif; ?>
      </button>

      <div id="notif-menu-popover" class="popover-menu" popover="auto" role="region" aria-label="Antrean dan Keterlambatan">
        <div class="menu-header-box flex-between">
          <strong style="font-size:0.84rem;">Antrean &amp; Tenggat</strong>
          <span class="badge <?= $notifCount > 0 ? 'badge-warning' : 'badge-neutral' ?>"><?= $notifCount ?></span>
        </div>
        <?php if ($notifications === []): ?>
          <div style="padding:0.75rem;font-size:0.82rem;color:var(--text-muted);text-align:center;">
            Tidak ada antrean mendesak saat ini.
          </div>
        <?php else: ?>
          <?php foreach ($notifications as $n):
              $isOverdue = ($n['status'] === 'disetujui');
              $targetUrl = $isOverdue
                  ? base_url('petugas/pengembalian.php?proses_id=' . (int) $n['id_peminjaman'])
                  : base_url('petugas/peminjaman.php?status=menunggu');
          ?>
            <a href="<?= e($targetUrl) ?>" class="menu-item-btn" style="flex-direction:column;align-items:flex-start;gap:0.15rem;">
              <div class="flex-between" style="inline-size:100%;">
                <span class="fw-700" style="font-size:0.8rem;">#<?= (int) $n['id_peminjaman'] ?> &bull; <?= e($n['peminjam']) ?></span>
                <span class="badge <?= $isOverdue ? 'badge-danger' : 'badge-warning' ?>" style="font-size:0.68rem;">
                  <?= $isOverdue ? 'Terlambat' : 'Menunggu' ?>
                </span>
              </div>
              <span style="font-size:0.75rem;color:var(--text-muted);">
                <?= e($n['nama_alat']) ?> (<?= (int) $n['jumlah'] ?> unit)
              </span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <button
      type="button"
      id="user-menu-trigger"
      class="user-trigger"
      popovertarget="user-menu-popover"
      aria-haspopup="menu"
    >
      <span class="avatar-circle" aria-hidden="true"><?= e($initials) ?></span>
      <span class="user-meta-inline">
        <span class="user-name-sm"><?= e($nama) ?></span>
      </span>
      <?= icon('chevron-down') ?>
    </button>

    <div id="user-menu-popover" class="popover-menu" popover="auto" role="menu" aria-label="Menu akun">
      <div class="menu-header-box">
        <div class="fw-700" style="font-size:0.84rem;"><?= e($nama) ?></div>
        <div class="text-muted" style="font-size:0.74rem;">@<?= e((string) ($currentUser['username'] ?? $prefix)) ?> &bull; <?= e(ucfirst($prefix)) ?></div>
        <div class="text-muted" style="font-size:0.71rem;margin-top:0.2rem;"><?= e(format_tanggal(date('Y-m-d'))) ?></div>
      </div>
      <a href="<?= e(base_url($prefix . '/profil.php')) ?>" class="menu-item-btn" role="menuitem">
        <?= icon('profile') ?>
        <span>Profil Saya</span>
      </a>
      <form method="POST" action="<?= e(base_url('logout.php')) ?>">
        <?= Csrf::field() ?>
        <button type="submit" class="menu-item-btn menu-item-danger" role="menuitem">
          <?= icon('logout') ?>
          <span>Logout</span>
        </button>
      </form>
    </div>
  </div>
</header>
