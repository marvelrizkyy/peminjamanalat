<?php
declare(strict_types=1);

$page = (int) ($pagination['page'] ?? 1);
$totalPages = (int) ($pagination['total_pages'] ?? 1);
$total = (int) ($pagination['total'] ?? 0);
$perPage = (int) ($pagination['per_page'] ?? 10);

if ($total === 0) {
    return;
}

$from = (($page - 1) * $perPage) + 1;
$to = min($total, $page * $perPage);
$startPage = max(1, $page - 2);
$endPage = min($totalPages, $page + 2);
?>
<div class="pagination-bar no-print">
  <div>
    Menampilkan <strong class="tabular-nums"><?= $from ?>–<?= $to ?></strong> dari <strong class="tabular-nums"><?= $total ?></strong> data
  </div>
  <?php if ($totalPages > 1): ?>
    <nav class="pagination-links" aria-label="Navigasi halaman">
      <a
        href="<?= e(current_query_with(['page' => max(1, $page - 1)])) ?>"
        class="page-btn <?= $page <= 1 ? 'is-disabled' : '' ?>"
        aria-label="Halaman sebelumnya"
      >
        <?= icon('chevron-left') ?>
      </a>

      <?php if ($startPage > 1): ?>
        <a href="<?= e(current_query_with(['page' => 1])) ?>" class="page-btn">1</a>
        <?php if ($startPage > 2): ?>
          <span class="page-btn is-disabled">...</span>
        <?php endif; ?>
      <?php endif; ?>

      <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
        <a
          href="<?= e(current_query_with(['page' => $i])) ?>"
          class="page-btn tabular-nums <?= $i === $page ? 'is-active' : '' ?>"
          <?= $i === $page ? 'aria-current="page"' : '' ?>
        >
          <?= $i ?>
        </a>
      <?php endfor; ?>

      <?php if ($endPage < $totalPages): ?>
        <?php if ($endPage < $totalPages - 1): ?>
          <span class="page-btn is-disabled">...</span>
        <?php endif; ?>
        <a href="<?= e(current_query_with(['page' => $totalPages])) ?>" class="page-btn tabular-nums"><?= $totalPages ?></a>
      <?php endif; ?>

      <a
        href="<?= e(current_query_with(['page' => min($totalPages, $page + 1)])) ?>"
        class="page-btn <?= $page >= $totalPages ? 'is-disabled' : '' ?>"
        aria-label="Halaman berikutnya"
      >
        <?= icon('chevron-right') ?>
      </a>
    </nav>
  <?php endif; ?>
</div>
