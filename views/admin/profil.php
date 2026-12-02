<?php
declare(strict_types=1);
$portalPrefix = $portalPrefix ?? 'admin';
$roleTitle = ucfirst($portalPrefix === 'admin' ? 'Administrator' : $portalPrefix);
$rm = role_meta((string) $profile['role']);
?>

<div class="page-header">
  <div>
    <span class="page-kicker">Akun <?= e($roleTitle) ?></span>
    <h1 class="page-title">Profil <?= e($roleTitle) ?></h1>
    <p class="page-subtitle">Perbarui identitas akun dan ubah password Anda secara aman.</p>
  </div>
</div>

<div class="grid-2 grid-2-equal">
  <section class="card" aria-labelledby="profil-info-heading">
    <div class="card-header">
      <h2 id="profil-info-heading" class="card-title">Informasi Akun &amp; Biodata</h2>
      <div class="flex-gap">
        <span class="badge <?= e($rm['class']) ?>"><?= e($rm['label']) ?></span>
        <span class="badge <?= $profile['status'] === 'aktif' ? 'badge-success' : 'badge-danger' ?>">
          <?= e(ucfirst((string) $profile['status'])) ?>
        </span>
      </div>
    </div>
    <div class="card-body">
      <dl class="detail-grid mb-2" style="padding-block-end:1rem;border-block-end:1px solid var(--border-subtle);">
        <div class="detail-item">
          <dt>Role Akun</dt>
          <dd><?= e(ucfirst((string) $profile['role'])) ?></dd>
        </div>
        <div class="detail-item">
          <dt>Status Akun</dt>
          <dd><?= e(ucfirst((string) $profile['status'])) ?></dd>
        </div>
        <div class="detail-item">
          <dt>Terdaftar Sejak</dt>
          <dd class="tabular-nums"><?= e(format_tanggal((string) $profile['created_at'], true)) ?></dd>
        </div>
      </dl>

      <form method="POST" action="<?= e(base_url($portalPrefix . '/profil.php')) ?>" data-validate>
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="field">
          <label for="profil-nama">Nama Lengkap <span aria-hidden="true">*</span></label>
          <input type="text" id="profil-nama" name="nama_lengkap" class="input" value="<?= e($profile['nama_lengkap']) ?>" minlength="2" maxlength="100" required autocomplete="name">
        </div>

        <div class="field">
          <label for="profil-username">Username <span aria-hidden="true">*</span></label>
          <input type="text" id="profil-username" name="username" class="input" value="<?= e($profile['username']) ?>" minlength="3" maxlength="50" pattern="[a-zA-Z0-9._\-]{3,50}" autocorrect="off" autocapitalize="none" spellcheck="false" required autocomplete="username">
          <span class="field-hint">Username harus unik di seluruh pengguna.</span>
        </div>

        <div class="field">
          <label for="profil-telp">Nomor Telepon</label>
          <input type="tel" id="profil-telp" name="no_telp" class="input" value="<?= e($profile['no_telp'] ?? '') ?>" maxlength="15" autocomplete="tel" placeholder="0812xxxxxxxx">
        </div>

        <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
      </form>
    </div>
  </section>

  <section class="card" aria-labelledby="profil-pwd-heading">
    <div class="card-header">
      <h2 id="profil-pwd-heading" class="card-title">Keamanan &amp; Ubah Password</h2>
    </div>
    <div class="card-body">
      <div class="alert alert-info">
        <?= icon('shield') ?>
        <div>Perubahan password diverifikasi terhadap password lama Anda menggunakan <code>password_verify()</code> dan disimpan dengan <code>password_hash()</code>.</div>
      </div>

      <form method="POST" action="<?= e(base_url($portalPrefix . '/profil.php')) ?>" data-validate>
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="change_password">

        <div class="field">
          <label for="pwd-current">Password Lama <span aria-hidden="true">*</span></label>
          <div class="input-with-action">
            <input type="password" id="pwd-current" name="current_password" class="input" autocomplete="current-password" required>
            <button type="button" class="input-action-btn" data-toggle-password="pwd-current" aria-pressed="false" aria-label="Tampilkan password lama">
              <span class="icon-eye"><?= icon('eye') ?></span>
              <span class="icon-eye-off"><?= icon('eye-off') ?></span>
            </button>
          </div>
        </div>

        <div class="field">
          <label for="pwd-new">Password Baru (min. 8 karakter) <span aria-hidden="true">*</span></label>
          <div class="input-with-action">
            <input type="password" id="pwd-new" name="new_password" class="input" minlength="8" maxlength="72" autocomplete="new-password" required>
            <button type="button" class="input-action-btn" data-toggle-password="pwd-new" aria-pressed="false" aria-label="Tampilkan password baru">
              <span class="icon-eye"><?= icon('eye') ?></span>
              <span class="icon-eye-off"><?= icon('eye-off') ?></span>
            </button>
          </div>
        </div>

        <div class="field">
          <label for="pwd-confirm">Konfirmasi Password Baru <span aria-hidden="true">*</span></label>
          <input type="password" id="pwd-confirm" name="confirm_password" class="input" minlength="8" maxlength="72" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary">Perbarui Password</button>
      </form>
    </div>
  </section>
</div>
