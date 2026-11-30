<?php
declare(strict_types=1);
?>
<dialog id="global-confirm-modal" class="app-modal" closedby="any" aria-labelledby="confirm-modal-title">
  <div class="modal-header">
    <h1 id="confirm-modal-title" class="modal-title">Konfirmasi Tindakan</h1>
    <button type="button" class="btn btn-ghost btn-icon" data-dialog-close aria-label="Tutup dialog">
      <?= icon('x') ?>
    </button>
  </div>
  <form id="confirm-modal-form" method="POST" action="">
    <?= Csrf::field() ?>
    <div id="confirm-modal-payload"></div>
    <div class="modal-body">
      <p id="confirm-modal-message" style="font-size:0.95rem;color:var(--text-secondary);"></p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-dialog-close autofocus>Batal</button>
      <button type="submit" id="confirm-modal-submit" class="btn btn-danger">Ya, Lanjutkan</button>
    </div>
  </form>
</dialog>
