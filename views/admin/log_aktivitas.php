<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Audit Sistem</span>
    <h1 class="page-title">Log Aktivitas Sistem</h1>
    <p class="page-subtitle">Audit riwayat aktivitas pengguna dan perubahan status otomatis dari trigger database.</p>
  </div>
</div>

<section class="filter-bar" aria-label="Pencarian dan Filter Log Aktivitas">
  <search>
    <form method="GET" action="<?= e(base_url('admin/log_aktivitas.php')) ?>" class="filter-grid">
      <div class="field">
        <label for="log-search">Cari Log</label>
        <input type="search" id="log-search" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="Aktivitas, keterangan, atau pengguna...">
      </div>

      <div class="field">
        <label for="log-user">Pengguna</label>
        <select id="log-user" name="id_user" class="select">
          <option value="">Semua Pengguna</option>
          <?php foreach ($users as $u): ?>
            <option value="<?= (int) $u['id_user'] ?>" <?= (string) $filters['id_user'] === (string) $u['id_user'] ? 'selected' : '' ?>>
              <?= e($u['nama_lengkap']) ?> (<?= e($u['role']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="log-aktivitas">Jenis Aktivitas</label>
        <select id="log-aktivitas" name="aktivitas" class="select">
          <option value="">Semua Aktivitas</option>
          <?php foreach ($activities as $act): ?>
            <option value="<?= e($act) ?>" <?= $filters['aktivitas'] === $act ? 'selected' : '' ?>><?= e($act) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field">
        <label for="log-tgl-awal">Dari Tanggal</label>
        <input type="date" id="log-tgl-awal" name="tgl_awal" class="input" value="<?= e($filters['tgl_awal']) ?>">
      </div>

      <div class="field">
        <label for="log-tgl-akhir">Sampai Tanggal</label>
        <input type="date" id="log-tgl-akhir" name="tgl_akhir" class="input" value="<?= e($filters['tgl_akhir']) ?>">
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Terapkan</span>
        </button>
        <a href="<?= e(base_url('admin/log_aktivitas.php')) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<section class="card" aria-labelledby="log-table-heading">
  <div class="card-header">
    <h2 id="log-table-heading" class="card-title">Riwayat Aktivitas (<?= (int) $pagination['total'] ?>)</h2>
  </div>

  <?php if ($logs === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Log Aktivitas Kosong', 'message' => 'Tidak ada catatan aktivitas yang cocok dengan filter.', 'iconName' => 'activity']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="log-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>ID</th>
            <th>Waktu</th>
            <th>Nama Pengguna</th>
            <th>Aktivitas</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $log):
              $actUpper = strtoupper((string) $log['aktivitas']);
              $badgeClass = 'badge-primary';
              if (str_contains($actUpper, 'TOLAK') || str_contains($actUpper, 'HAPUS')) {
                  $badgeClass = 'badge-danger';
              } elseif (str_contains($actUpper, 'DISETUJUI') || str_contains($actUpper, 'DIKEMBALIKAN') || str_contains($actUpper, 'LOGIN')) {
                  $badgeClass = 'badge-success';
              } elseif (str_contains($actUpper, 'PENGAJUAN') || str_contains($actUpper, 'UBAH')) {
                  $badgeClass = 'badge-warning';
              }
          ?>
            <tr>
              <td data-label="ID" class="mono">#<?= (int) $log['id_log'] ?></td>
              <td data-label="Waktu" class="tabular-nums"><?= e(format_tanggal((string) $log['waktu'], true)) ?></td>
              <td data-label="Nama Pengguna">
                <div class="fw-600"><?= e($log['nama_user']) ?></div>
                <?php if (!empty($log['role'])): ?>
                  <div class="text-muted" style="font-size:0.75rem;">@<?= e($log['username']) ?> &bull; <?= e($log['role']) ?></div>
                <?php endif; ?>
              </td>
              <td data-label="Aktivitas"><span class="badge <?= e($badgeClass) ?>"><?= e($log['aktivitas']) ?></span></td>
              <td data-label="Keterangan"><?= e($log['keterangan'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php render_view('components/pagination', ['pagination' => $pagination]); ?>
  <?php endif; ?>
</section>
