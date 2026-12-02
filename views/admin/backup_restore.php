<?php
declare(strict_types=1);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Administrasi Database</span>
    <h1 class="page-title">Backup &amp; Restore</h1>
    <p class="page-subtitle">Simpan salinan data aplikasi dan pulihkan data yang belum tersedia.</p>
  </div>
</div>

<?php if (!empty($safetyBackupName)): ?>
  <div class="alert alert-info mb-2" role="status">
    <div>
      Backup otomatis sebelum restore sudah dibuat.
      <a href="<?= e(base_url('admin/backup_restore.php?download_safety=' . rawurlencode($safetyBackupName))) ?>">
        Unduh salinan pengaman
      </a>
    </div>
  </div>
<?php endif; ?>

<section class="card mb-2" aria-labelledby="backup-heading">
  <div class="card-header">
    <div>
      <h2 id="backup-heading" class="card-title">Buat Backup</h2>
      <p class="text-muted" style="font-size:0.82rem;">Unduh snapshot data seluruh tabel aplikasi dalam format JSON SIMPATI. Restore membutuhkan struktur database/migrasi aplikasi yang sesuai.</p>
    </div>
  </div>
  <div class="card-body">
    <form method="POST" action="<?= e(base_url('admin/backup_restore.php')) ?>">
      <?= Csrf::field() ?>
      <input type="hidden" name="action" value="download_backup">
      <button type="submit" class="btn btn-primary">
        <?= icon('report') ?>
        <span>Unduh Backup Database</span>
      </button>
    </form>
  </div>
</section>

<section class="card" aria-labelledby="restore-heading">
  <div class="card-header">
    <div>
      <h2 id="restore-heading" class="card-title">Restore Data</h2>
      <p class="text-muted" style="font-size:0.82rem;">Pulihkan data dari file backup SIMPATI yang sebelumnya diunduh.</p>
    </div>
  </div>
  <div class="card-body">
    <div class="alert alert-warning mb-2" role="note">
      <div>
        Restore menggunakan mode merge: baris baru ditambahkan, sedangkan baris yang memiliki ID atau nilai unik yang sama akan dilewati. Data yang ada tidak ditimpa atau dihapus. Salinan otomatis database saat ini dibuat sebelum proses restore.
      </div>
    </div>

    <form method="POST" action="<?= e(base_url('admin/backup_restore.php')) ?>" enctype="multipart/form-data">
      <?= Csrf::field() ?>
      <input type="hidden" name="action" value="restore_merge">
      <div class="field">
        <label for="backup-file">File backup SIMPATI (.json)</label>
        <input type="file" id="backup-file" name="backup_file" class="input" accept=".json,application/json" required>
        <small class="field-hint">Ukuran maksimum 35 MB. File backup hanya menambahkan data yang belum ada.</small>
      </div>
      <label class="checkbox-label mb-2">
        <input type="checkbox" name="confirm_restore" value="1" required>
        <span>Saya memahami bahwa restore akan menambahkan data baru dan melewati data duplikat.</span>
      </label>
      <button type="submit" class="btn btn-teal">
        <?= icon('refresh') ?>
        <span>Restore (Merge)</span>
      </button>
    </form>
  </div>
</section>
