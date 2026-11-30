<?php
declare(strict_types=1);

$title = $title ?? 'Data Tidak Ditemukan';
$message = $message ?? 'Belum ada data yang sesuai dengan kriteria pencarian atau filter saat ini.';
$iconName = $iconName ?? 'package';
?>
<div class="empty-state">
  <div class="empty-illustration" aria-hidden="true">
    <?= icon($iconName) ?>
  </div>
  <div class="fw-700" style="color:var(--text-primary);font-size:1rem;"><?= e($title) ?></div>
  <p style="max-inline-size:44ch;font-size:0.875rem;color:var(--text-secondary);"><?= e($message) ?></p>
</div>
