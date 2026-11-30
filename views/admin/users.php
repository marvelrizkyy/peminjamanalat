<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Master Pengguna</span>
    <h1 class="page-title">Data Pengguna</h1>
    <p class="page-subtitle">Kelola akun Administrator, Petugas, dan Peminjam dengan otorisasi aman.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary" data-user-add>
      <?= icon('plus') ?>
      <span>Tambah Pengguna</span>
    </button>
  </div>
</div>

<section class="filter-bar" aria-label="Pencarian dan Filter Pengguna">
  <search>
    <form method="GET" action="<?= e(base_url('admin/users.php')) ?>" class="filter-grid">
      <div class="field">
        <label for="user-search">Cari Pengguna</label>
        <input type="search" id="user-search" name="search" class="input" value="<?= e($filters['search']) ?>" placeholder="Nama, username, atau no. telepon...">
      </div>

      <div class="field">
        <label for="user-filter-role">Role</label>
        <select id="user-filter-role" name="role" class="select">
          <option value="">Semua Role</option>
          <option value="admin" <?= $filters['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          <option value="petugas" <?= $filters['role'] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
          <option value="peminjam" <?= $filters['role'] === 'peminjam' ? 'selected' : '' ?>>Peminjam</option>
        </select>
      </div>

      <div class="field">
        <label for="user-filter-status">Status</label>
        <select id="user-filter-status" name="status" class="select">
          <option value="">Semua Status</option>
          <option value="aktif" <?= $filters['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
          <option value="nonaktif" <?= $filters['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
      </div>

      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('filter') ?>
          <span>Terapkan</span>
        </button>
        <a href="<?= e(base_url('admin/users.php')) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<section class="card" aria-labelledby="users-table-heading">
  <div class="card-header">
    <h2 id="users-table-heading" class="card-title">Daftar Pengguna (<?= (int) $pagination['total'] ?>)</h2>
  </div>

  <?php if ($users === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Pengguna Tidak Ditemukan', 'message' => 'Tidak ada akun pengguna yang cocok dengan filter pencarian.', 'iconName' => 'users']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="users-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>Nama Lengkap</th>
            <th>Username</th>
            <th>Role</th>
            <th>No. Telepon</th>
            <th>Pinjam Aktif</th>
            <th>Status</th>
            <th>Terdaftar</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u):
              $rm = role_meta((string) $u['role']);
              $isSelf = ((int) $u['id_user'] === (int) $currentAdminId);
              $isActive = ($u['status'] === 'aktif');
          ?>
            <tr>
              <td data-label="Nama Lengkap" class="fw-600">
                <?= e($u['nama_lengkap']) ?>
                <?php if ($isSelf): ?>
                  <span class="badge badge-info" style="margin-inline-start:0.3rem;">Anda</span>
                <?php endif; ?>
              </td>
              <td data-label="Username" class="mono">@<?= e($u['username']) ?></td>
              <td data-label="Role"><span class="badge <?= e($rm['class']) ?>"><?= e($rm['label']) ?></span></td>
              <td data-label="No. Telepon" class="tabular-nums"><?= e($u['no_telp'] ?: '-') ?></td>
              <td data-label="Pinjam Aktif" class="tabular-nums">
                <?= (int) $u['pinjam_aktif'] ?> / <?= MAX_PINJAM_AKTIF ?>
              </td>
              <td data-label="Status">
                <span class="badge <?= $isActive ? 'badge-success' : 'badge-danger' ?>">
                  <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td data-label="Terdaftar" class="tabular-nums"><?= e(format_tanggal((string) $u['created_at'])) ?></td>
              <td class="td-actions">
                <div class="table-actions">
                  <button type="button" class="btn btn-outline btn-sm" data-user-detail="<?= (int) $u['id_user'] ?>" title="Lihat detail">
                    <?= icon('eye') ?>
                    <span>Detail</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-user-edit='<?= e(json_encode([
                        'id_user' => (int) $u['id_user'],
                        'nama_lengkap' => $u['nama_lengkap'],
                        'username' => $u['username'],
                        'role' => $u['role'],
                        'no_telp' => $u['no_telp'] ?? '',
                        'status' => $u['status'],
                    ], JSON_UNESCAPED_UNICODE)) ?>'
                  >
                    <?= icon('edit') ?>
                    <span>Edit</span>
                  </button>
                  <?php if (!$isSelf): ?>
                    <button
                      type="button"
                      class="btn btn-outline btn-sm"
                      data-confirm-action="<?= e(base_url('admin/users.php')) ?>"
                      data-confirm-title="<?= $isActive ? 'Nonaktifkan Pengguna?' : 'Aktifkan Pengguna?' ?>"
                      data-confirm-message="<?= $isActive ? 'Pengguna yang dinonaktifkan tidak akan bisa login ke sistem.' : 'Pengguna akan diizinkan kembali mengakses sistem.' ?>"
                      data-confirm-variant="<?= $isActive ? 'warning' : 'success' ?>"
                      data-confirm-label="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>"
                      data-confirm-fields='<?= e(json_encode(['action' => 'toggle_status', 'id_user' => (int) $u['id_user']])) ?>'
                      title="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>"
                    >
                      <?= icon('power') ?>
                    </button>
                    <button
                      type="button"
                      class="btn btn-danger btn-sm"
                      data-confirm-action="<?= e(base_url('admin/users.php')) ?>"
                      data-confirm-title="Hapus Pengguna?"
                      data-confirm-message="Apakah Anda yakin ingin menghapus pengguna '<?= e($u['nama_lengkap']) ?>'? Data yang sudah memiliki transaksi peminjaman tidak dapat dihapus."
                      data-confirm-variant="danger"
                      data-confirm-label="Hapus Pengguna"
                      data-confirm-fields='<?= e(json_encode(['action' => 'delete', 'id_user' => (int) $u['id_user']])) ?>'
                      aria-label="Hapus <?= e($u['nama_lengkap']) ?>"
                    >
                      <?= icon('trash') ?>
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php render_view('components/pagination', ['pagination' => $pagination]); ?>
  <?php endif; ?>
</section>

<!-- Modal Tambah / Edit Pengguna -->
<dialog id="user-form-modal" class="app-modal" closedby="any" aria-labelledby="user-modal-title">
  <div class="modal-header">
    <h1 id="user-modal-title" class="modal-title">Tambah Pengguna</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="user-form" method="POST" action="<?= e(base_url('admin/users.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" id="user-form-action" value="create">
    <input type="hidden" name="id_user" id="user-form-id" value="">

    <div class="modal-body">
      <div class="field">
        <label for="user-nama">Nama Lengkap <span aria-hidden="true">*</span></label>
        <input type="text" id="user-nama" name="nama_lengkap" class="input" minlength="2" maxlength="100" required autocomplete="name" autofocus>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="user-username">Username <span aria-hidden="true">*</span></label>
          <input type="text" id="user-username" name="username" class="input" minlength="3" maxlength="50" pattern="[a-zA-Z0-9._\-]{3,50}" autocorrect="off" autocapitalize="none" spellcheck="false" required>
          <span class="field-hint">3–50 karakter, unik.</span>
        </div>
        <div class="field">
          <label for="user-telp">Nomor Telepon</label>
          <input type="tel" id="user-telp" name="no_telp" class="input" maxlength="15" autocomplete="tel" placeholder="0812xxxxxxxx">
        </div>
      </div>

      <div class="field">
        <label for="user-password" id="user-password-label">Password <span aria-hidden="true">*</span></label>
        <div class="input-with-action">
          <input type="password" id="user-password" name="password" class="input" minlength="8" maxlength="72" autocomplete="new-password" required>
          <button type="button" class="input-action-btn" data-toggle-password="user-password" aria-pressed="false" aria-label="Tampilkan password">
            <span class="icon-eye"><?= icon('eye') ?></span>
            <span class="icon-eye-off"><?= icon('eye-off') ?></span>
          </button>
        </div>
        <span class="field-hint" id="user-password-hint">Minimal 8 karakter. Diproses dengan password_hash().</span>
      </div>

      <div class="field-row">
        <div class="field">
          <label for="user-role">Role <span aria-hidden="true">*</span></label>
          <select id="user-role" name="role" class="select" required>
            <option value="peminjam">Peminjam</option>
            <option value="petugas">Petugas</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="field">
          <label for="user-status">Status <span aria-hidden="true">*</span></label>
          <select id="user-status" name="status" class="select" required>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
          </select>
        </div>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-primary" id="user-form-submit">Simpan Pengguna</button>
    </div>
  </form>
</dialog>

<!-- Modal Detail Pengguna -->
<dialog id="user-detail-modal" class="app-modal modal-lg" closedby="any" aria-labelledby="user-detail-title">
  <div class="modal-header">
    <h1 id="user-detail-title" class="modal-title">Detail Pengguna</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="user-detail-body">
    <p class="text-muted">Memuat detail pengguna...</p>
  </div>
  <div class="modal-footer">
    <button type="button" class="btn btn-primary" data-dialog-close autofocus>Tutup</button>
  </div>
</dialog>
