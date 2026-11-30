<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Master Kategori</span>
    <h1 class="page-title">Kategori Alat</h1>
    <p class="page-subtitle">Kelompokkan peralatan inventaris berdasarkan jenis dan fungsi.</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-primary" data-kategori-add>
      <?= icon('plus') ?>
      <span>Tambah Kategori</span>
    </button>
  </div>
</div>

<section class="filter-bar" aria-label="Pencarian Kategori">
  <search>
    <form method="GET" action="<?= e(base_url('admin/kategori.php')) ?>" class="filter-grid">
      <div class="field">
        <label for="kat-search">Cari Kategori</label>
        <input type="search" id="kat-search" name="search" class="input" value="<?= e($search) ?>" placeholder="Nama kategori atau deskripsi...">
      </div>
      <div class="flex-gap">
        <button type="submit" class="btn btn-primary">
          <?= icon('search') ?>
          <span>Cari</span>
        </button>
        <a href="<?= e(base_url('admin/kategori.php')) ?>" class="btn btn-outline">Reset</a>
      </div>
    </form>
  </search>
</section>

<section class="card" aria-labelledby="kategori-table-heading">
  <div class="card-header">
    <h2 id="kategori-table-heading" class="card-title">Daftar Kategori (<?= count($categories) ?>)</h2>
  </div>

  <?php if ($categories === []): ?>
    <?php render_view('components/empty_state', ['title' => 'Kategori Tidak Ditemukan', 'message' => 'Belum ada kategori yang sesuai atau data masih kosong.', 'iconName' => 'category']); ?>
  <?php else: ?>
    <div class="table-wrapper" tabindex="0" role="region" aria-labelledby="kategori-table-heading">
      <table class="data-table responsive-stack">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nama Kategori</th>
            <th>Deskripsi</th>
            <th>Jumlah Jenis Alat</th>
            <th>Total Unit Stok</th>
            <th class="text-right">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($categories as $kat): ?>
            <tr>
              <td data-label="ID" class="mono">#<?= (int) $kat['id_kategori'] ?></td>
              <td data-label="Nama Kategori" class="fw-600"><?= e($kat['nama_kategori']) ?></td>
              <td data-label="Deskripsi" class="text-muted"><?= e($kat['deskripsi'] ?: '-') ?></td>
              <td data-label="Jumlah Jenis Alat">
                <a href="<?= e(base_url('admin/alat.php?id_kategori=' . (int) $kat['id_kategori'])) ?>" class="badge badge-primary tabular-nums">
                  <?= (int) $kat['jumlah_alat'] ?> alat
                </a>
              </td>
              <td data-label="Total Unit Stok" class="tabular-nums fw-600"><?= format_angka($kat['total_stok']) ?> unit</td>
              <td class="td-actions">
                <div class="table-actions">
                  <button
                    type="button"
                    class="btn btn-outline btn-sm"
                    data-kategori-edit='<?= e(json_encode([
                        'id_kategori' => (int) $kat['id_kategori'],
                        'nama_kategori' => $kat['nama_kategori'],
                        'deskripsi' => $kat['deskripsi'] ?? '',
                    ], JSON_UNESCAPED_UNICODE)) ?>'
                  >
                    <?= icon('edit') ?>
                    <span>Edit</span>
                  </button>
                  <button
                    type="button"
                    class="btn btn-danger btn-sm"
                    data-confirm-action="<?= e(base_url('admin/kategori.php')) ?>"
                    data-confirm-title="Hapus Kategori?"
                    data-confirm-message="Hapus kategori '<?= e($kat['nama_kategori']) ?>'? Penghapusan hanya diizinkan jika belum memiliki alat terkait."
                    data-confirm-variant="danger"
                    data-confirm-label="Hapus Kategori"
                    data-confirm-fields='<?= e(json_encode(['action' => 'delete', 'id_kategori' => (int) $kat['id_kategori']])) ?>'
                    aria-label="Hapus kategori <?= e($kat['nama_kategori']) ?>"
                  >
                    <?= icon('trash') ?>
                    <span>Hapus</span>
                  </button>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Modal Tambah / Edit Kategori -->
<dialog id="kategori-form-modal" class="app-modal" closedby="any" aria-labelledby="kategori-modal-title">
  <div class="modal-header">
    <h1 id="kategori-modal-title" class="modal-title">Tambah Kategori</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog"><?= icon('x') ?></button>
  </div>
  <form id="kategori-form" method="POST" action="<?= e(base_url('admin/kategori.php')) ?>" data-validate>
    <?= Csrf::field() ?>
    <input type="hidden" name="action" id="kategori-form-action" value="create">
    <input type="hidden" name="id_kategori" id="kategori-form-id" value="">

    <div class="modal-body">
      <div class="field">
        <label for="kategori-nama">Nama Kategori <span aria-hidden="true">*</span></label>
        <input type="text" id="kategori-nama" name="nama_kategori" class="input" minlength="2" maxlength="50" required autofocus>
      </div>

      <div class="field">
        <label for="kategori-deskripsi">Deskripsi</label>
        <textarea id="kategori-deskripsi" name="deskripsi" class="textarea" maxlength="255" placeholder="Deskripsi singkat peralatan dalam kategori ini..."></textarea>
      </div>
    </div>

    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close>Batal</button>
      <button type="submit" class="btn btn-primary">Simpan Kategori</button>
    </div>
  </form>
</dialog>
