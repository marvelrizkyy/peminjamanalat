/**
 * Handler interaktif halaman Admin (Modal CRUD, Detail AJAX, Barcode SVG, Approve/Reject, Pengembalian + Hitung Denda).
 */
(function () {
  'use strict';

  const baseUrl = document.body.dataset.baseUrl || '';
  const userRole = document.body.dataset.role || 'admin';
  const portalPrefix = (userRole === 'petugas' || userRole === 'peminjam') ? userRole : 'admin';
  const esc = (v) => (window.SimpatiUI ? window.SimpatiUI.escapeHtml(v) : String(v ?? ''));

  const formatRp = (num) => {
    const val = Math.round(Number(num || 0));
    return 'Rp ' + val.toLocaleString('id-ID');
  };

  /* ========================================================================
     1. DATA PENGGUNA (Tambah / Edit / Detail AJAX)
     ======================================================================== */
  const userModal = document.getElementById('user-form-modal');
  if (userModal) {
    const uForm = document.getElementById('user-form');
    const uTitle = document.getElementById('user-modal-title');
    const uAction = document.getElementById('user-form-action');
    const uId = document.getElementById('user-form-id');
    const uNama = document.getElementById('user-nama');
    const uUser = document.getElementById('user-username');
    const uTelp = document.getElementById('user-telp');
    const uPwd = document.getElementById('user-password');
    const uPwdLabel = document.getElementById('user-password-label');
    const uPwdHint = document.getElementById('user-password-hint');
    const uRole = document.getElementById('user-role');
    const uStatus = document.getElementById('user-status');

    document.querySelectorAll('[data-user-add]').forEach((btn) => {
      btn.addEventListener('click', () => {
        uForm.reset();
        uTitle.textContent = 'Tambah Pengguna';
        uAction.value = 'create';
        uId.value = '';
        uPwd.required = true;
        uPwdLabel.innerHTML = 'Password <span aria-hidden="true">*</span>';
        uPwdHint.textContent = 'Minimal 8 karakter. Diproses dengan password_hash().';
        userModal.showModal();
      });
    });

    document.querySelectorAll('[data-user-edit]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const data = JSON.parse(btn.getAttribute('data-user-edit') || '{}');
        uForm.reset();
        uTitle.textContent = `Edit Pengguna: ${data.nama_lengkap || ''}`;
        uAction.value = 'update';
        uId.value = data.id_user || '';
        uNama.value = data.nama_lengkap || '';
        uUser.value = data.username || '';
        uTelp.value = data.no_telp || '';
        uRole.value = data.role || 'peminjam';
        uStatus.value = data.status || 'aktif';
        uPwd.required = false;
        uPwd.value = '';
        uPwdLabel.textContent = 'Password Baru (opsional)';
        uPwdHint.textContent = 'Kosongkan jika tidak ingin mengubah password pengguna.';
        userModal.showModal();
      });
    });
  }

  const userDetailModal = document.getElementById('user-detail-modal');
  const userDetailBody = document.getElementById('user-detail-body');
  if (userDetailModal && userDetailBody) {
    document.querySelectorAll('[data-user-detail]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-user-detail');
        userDetailBody.innerHTML = '<div class="skeleton-stack"><div class="skeleton-line" style="inline-size:65%;"></div><div class="skeleton-line" style="inline-size:92%;"></div><div class="skeleton-line" style="inline-size:78%;"></div></div>';
        userDetailModal.showModal();

        try {
          const res = await fetch(`${baseUrl}/api/user_detail.php?id=${encodeURIComponent(id)}`);
          const payload = await res.json();
          if (!payload.ok) {
            userDetailBody.innerHTML = `<div class="alert alert-danger">${esc(payload.message)}</div>`;
            return;
          }
          const u = payload.user;
          const rel = payload.relations || {};
          const loans = payload.recent_loans || [];

          const loansHtml = loans.length
            ? `<div class="table-wrapper mt-2"><table class="data-table"><thead><tr><th>ID</th><th>Alat</th><th>Qty</th><th>Tgl Pinjam</th><th>Status</th></tr></thead><tbody>${loans
                .map(
                  (l) =>
                    `<tr><td class="mono">#${esc(l.id_peminjaman)}</td><td>${esc(l.nama_alat)}</td><td class="tabular-nums">${esc(l.jumlah)}</td><td>${esc(l.tgl_pinjam)}</td><td><span class="badge badge-neutral">${esc(l.status)}</span></td></tr>`
                )
                .join('')}</tbody></table></div>`
            : '<p class="text-muted mt-1">Belum ada riwayat peminjaman.</p>';

          userDetailBody.innerHTML = `
            <dl class="detail-grid">
              <div class="detail-item"><dt>Nama Lengkap</dt><dd>${esc(u.nama_lengkap)}</dd></div>
              <div class="detail-item"><dt>Username</dt><dd class="mono">@${esc(u.username)}</dd></div>
              <div class="detail-item"><dt>Role</dt><dd>${esc(u.role)}</dd></div>
              <div class="detail-item"><dt>Status</dt><dd>${esc(u.status)}</dd></div>
              <div class="detail-item"><dt>No. Telepon</dt><dd>${esc(u.no_telp || '-')}</dd></div>
              <div class="detail-item"><dt>Pinjaman Aktif</dt><dd>${esc(u.pinjam_aktif)} / 3</dd></div>
              <div class="detail-item"><dt>Total Pengajuan</dt><dd>${esc(rel.as_peminjam || 0)} transaksi</dd></div>
              <div class="detail-item"><dt>Terdaftar</dt><dd>${esc(u.created_at)}</dd></div>
            </dl>
            <h2 style="font-size:0.95rem;margin-block-start:1.25rem;">Riwayat Peminjaman Terbaru</h2>
            ${loansHtml}
          `;
        } catch (err) {
          userDetailBody.innerHTML = '<div class="alert alert-danger">Gagal memuat detail pengguna.</div>';
        }
      });
    });
  }

  /* ========================================================================
     2. KATEGORI ALAT (Tambah / Edit)
     ======================================================================== */
  const katModal = document.getElementById('kategori-form-modal');
  if (katModal) {
    const kForm = document.getElementById('kategori-form');
    const kTitle = document.getElementById('kategori-modal-title');
    const kAction = document.getElementById('kategori-form-action');
    const kId = document.getElementById('kategori-form-id');
    const kNama = document.getElementById('kategori-nama');
    const kDesc = document.getElementById('kategori-deskripsi');

    document.querySelectorAll('[data-kategori-add]').forEach((btn) => {
      btn.addEventListener('click', () => {
        kForm.reset();
        kTitle.textContent = 'Tambah Kategori Alat';
        kAction.value = 'create';
        kId.value = '';
        katModal.showModal();
      });
    });

    document.querySelectorAll('[data-kategori-edit]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const data = JSON.parse(btn.getAttribute('data-kategori-edit') || '{}');
        kForm.reset();
        kTitle.textContent = `Edit Kategori: ${data.nama_kategori || ''}`;
        kAction.value = 'update';
        kId.value = data.id_kategori || '';
        kNama.value = data.nama_kategori || '';
        kDesc.value = data.deskripsi || '';
        katModal.showModal();
      });
    });
  }

  /* ========================================================================
     3. DATA ALAT (Tambah / Edit / Detail + Barcode SVG)
     ======================================================================== */
  const alatModal = document.getElementById('alat-form-modal');
  if (alatModal) {
    const aForm = document.getElementById('alat-form');
    const aTitle = document.getElementById('alat-modal-title');
    const aAction = document.getElementById('alat-form-action');
    const aId = document.getElementById('alat-form-id');
    const aKat = document.getElementById('alat-kategori');
    const aKode = document.getElementById('alat-kode');
    const aBarcode = document.getElementById('alat-barcode');
    const aNama = document.getElementById('alat-nama');
    const aStok = document.getElementById('alat-stok');
    const aStokLabel = document.getElementById('alat-stok-label');
    const aStokHint = document.getElementById('alat-stok-hint');
    const aKondisi = document.getElementById('alat-kondisi');
    const aKet = document.getElementById('alat-keterangan');

    if (aBarcode) {
      aBarcode.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
        }
      });
    }

    document.querySelectorAll('[data-alat-add]').forEach((btn) => {
      btn.addEventListener('click', () => {
        aForm.reset();
        aTitle.textContent = 'Tambah Alat Baru';
        aAction.value = 'create';
        aId.value = '';
        aStok.value = '1';
        aStok.readOnly = false;
        aStok.required = true;
        if (aStokLabel) aStokLabel.innerHTML = 'Jumlah Unit Awal <span aria-hidden="true">*</span>';
        if (aStokHint) aStokHint.textContent = 'Menentukan jumlah unit fisik awal yang langsung dibuatkan barcode unik.';
        alatModal.showModal();
      });
    });

    document.querySelectorAll('[data-alat-edit]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const data = JSON.parse(btn.getAttribute('data-alat-edit') || '{}');
        aForm.reset();
        aTitle.textContent = `Edit Alat: ${data.nama_alat || ''}`;
        aAction.value = 'update';
        aId.value = data.id_alat || '';
        aKat.value = String(data.id_kategori || '');
        aKode.value = data.kode_alat || '';
        aBarcode.value = data.barcode || '';
        aNama.value = data.nama_alat || '';
        aStok.value = String(data.stok ?? 0);
        aStok.readOnly = true;
        aStok.required = false;
        if (aStokLabel) aStokLabel.textContent = 'Stok Tersedia (Sinkron Unit)';
        if (aStokHint) aStokHint.textContent = 'Kelola tambah/hapus/nonaktifkan unit fisik melalui menu Unit agar stok & barcode sinkron.';
        aKondisi.value = data.kondisi || 'baik';
        aKet.value = data.keterangan || '';
        alatModal.showModal();
      });
    });
  }

  const unitStatusClass = (status) => {
    switch (status) {
      case 'tersedia': return 'badge-success';
      case 'dipinjam': return 'badge-info';
      case 'rusak': return 'badge-warning';
      default: return 'badge-neutral';
    }
  };

  const alatDetailModal = document.getElementById('alat-detail-modal');
  const alatDetailBody = document.getElementById('alat-detail-body');
  if (alatDetailModal && alatDetailBody) {
    document.querySelectorAll('[data-alat-detail]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-alat-detail');
        alatDetailBody.innerHTML = '<div class="skeleton-stack"><div class="skeleton-line" style="inline-size:65%;"></div><div class="skeleton-line" style="inline-size:92%;"></div><div class="skeleton-line" style="inline-size:78%;"></div></div>';
        alatDetailModal.showModal();

        try {
          const res = await fetch(`${baseUrl}/api/alat_detail.php?id=${encodeURIComponent(id)}`);
          const payload = await res.json();
          if (!payload.ok) {
            alatDetailBody.innerHTML = `<div class="alert alert-danger">${esc(payload.message)}</div>`;
            return;
          }
          const t = payload.tool;
          const units = payload.units || [];
          const stats = payload.unit_stats || {};
          const loans = payload.recent_loans || [];
          const bcValue = t.barcode || t.kode_alat;
          const barcodeSvg = window.SimpatiBarcode ? window.SimpatiBarcode.renderBarcodeSvg(bcValue, 52) : '';

          const unitsHtml = units.length
            ? `<div class="table-wrapper mt-1" style="max-block-size:240px;overflow:auto;"><table class="data-table"><thead><tr><th>Barcode Unit</th><th>Kondisi</th><th>Status</th><th class="text-right">Label</th></tr></thead><tbody>${units
                .map(
                  (u) =>
                    `<tr><td class="mono fw-700">${esc(u.barcode)}</td><td>${esc(u.kondisi_unit)}</td><td><span class="badge ${unitStatusClass(u.status_unit)}">${esc(u.status_unit)}</span></td><td class="text-right"><a href="${baseUrl}/admin/cetak_label.php?unit_ids=${esc(u.id_unit)}" class="btn btn-outline btn-sm">Label</a></td></tr>`
                )
                .join('')}</tbody></table></div>`
            : '<p class="text-muted mt-1">Belum ada unit fisik terdaftar untuk jenis alat ini.</p>';

          const loansHtml = loans.length
            ? `<div class="table-wrapper mt-2"><table class="data-table"><thead><tr><th>ID</th><th>Peminjam</th><th>Qty</th><th>Tgl Pinjam</th><th>Status</th></tr></thead><tbody>${loans
                .map(
                  (l) =>
                    `<tr><td class="mono">#${esc(l.id_peminjaman)}</td><td>${esc(l.peminjam)}</td><td class="tabular-nums">${esc(l.jumlah)}</td><td>${esc(l.tgl_pinjam)}</td><td><span class="badge badge-neutral">${esc(l.status)}</span></td></tr>`
                )
                .join('')}</tbody></table></div>`
            : '<p class="text-muted mt-1">Alat ini belum memiliki riwayat peminjaman.</p>';

          alatDetailBody.innerHTML = `
            <div style="display:flex;flex-wrap:wrap;gap:1.25rem;align-items:flex-start;justify-content:space-between;">
              <dl class="detail-grid" style="flex:1 1 320px;">
                <div class="detail-item"><dt>Kode Alat</dt><dd class="mono fw-700">${esc(t.kode_alat)}</dd></div>
                <div class="detail-item"><dt>Nama Alat</dt><dd class="fw-600">${esc(t.nama_alat)}</dd></div>
                <div class="detail-item"><dt>Kategori</dt><dd>${esc(t.nama_kategori)}</dd></div>
                <div class="detail-item"><dt>Kondisi Umum</dt><dd>${esc(t.kondisi)}</dd></div>
                <div class="detail-item"><dt>Unit Tersedia</dt><dd class="tabular-nums fw-700">${esc(stats.unit_tersedia ?? t.stok_tersedia)} unit</dd></div>
                <div class="detail-item"><dt>Sedang Dipinjam</dt><dd class="tabular-nums">${esc(stats.unit_dipinjam ?? t.sedang_dipinjam)} unit</dd></div>
                <div class="detail-item"><dt>Rusak / Nonaktif</dt><dd class="tabular-nums">${esc(stats.unit_rusak ?? 0)} rusak / ${esc(stats.unit_nonaktif ?? 0)} nonaktif</dd></div>
                <div class="detail-item"><dt>Total Unit Terdaftar</dt><dd class="tabular-nums fw-700">${esc(stats.total_unit ?? t.total_aset)} unit</dd></div>
              </dl>
              <div class="barcode-box" id="printable-barcode-card">
                <div style="font-size:0.74rem;font-weight:700;text-transform:uppercase;">${esc(t.nama_alat)}</div>
                ${barcodeSvg}
                <div class="mono fw-700" style="font-size:0.85rem;">${esc(bcValue)}</div>
                <div class="flex-gap no-print">
                  <a href="${baseUrl}/admin/cetak_label.php?id_alat=${esc(t.id_alat)}" class="btn btn-outline btn-sm">Cetak Label</a>
                  <a href="${baseUrl}/admin/alat_units.php?id_alat=${esc(t.id_alat)}" class="btn btn-primary btn-sm">Kelola Unit</a>
                </div>
              </div>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;margin-block-start:1.25rem;">
              <h2 style="font-size:0.95rem;margin:0;">Daftar Unit Barcode (${esc(units.length)} ditampilkan)</h2>
              <div class="flex-gap">
                <a href="${baseUrl}/admin/cetak_label.php?id_alat=${esc(t.id_alat)}" class="btn btn-outline btn-sm">Cetak Semua Label</a>
                <a href="${baseUrl}/admin/alat_units.php?id_alat=${esc(t.id_alat)}" class="btn btn-primary btn-sm">Tambah / Kelola Unit</a>
              </div>
            </div>
            ${unitsHtml}
            <h2 style="font-size:0.95rem;margin-block-start:1.25rem;">Riwayat Peminjaman Terbaru</h2>
            ${loansHtml}
          `;
        } catch (err) {
          alatDetailBody.innerHTML = '<div class="alert alert-danger">Gagal memuat detail alat.</div>';
        }
      });
    });
  }

  /* ========================================================================
     3B. MANAJEMEN UNIT BARANG (Tambah / Edit Kondisi / Preview / Bulk Label)
     ======================================================================== */
  const unitAddModal = document.getElementById('unit-add-modal');
  if (unitAddModal) {
    const uaForm = document.getElementById('unit-add-form');
    const uaAlat = document.getElementById('unit-add-alat');
    document.querySelectorAll('[data-unit-add]').forEach((btn) => {
      btn.addEventListener('click', () => {
        uaForm.reset();
        const defAlat = btn.getAttribute('data-default-alat');
        if (uaAlat && defAlat && defAlat !== '0') {
          uaAlat.value = defAlat;
        }
        unitAddModal.showModal();
      });
    });
  }

  const unitEditModal = document.getElementById('unit-edit-modal');
  if (unitEditModal) {
    const ueForm = document.getElementById('unit-edit-form');
    const ueId = document.getElementById('unit-edit-id');
    const ueSum = document.getElementById('unit-edit-summary');
    const ueKondisi = document.getElementById('unit-edit-kondisi');
    const ueStatus = document.getElementById('unit-edit-status');
    const ueCatatan = document.getElementById('unit-edit-catatan');

    document.querySelectorAll('[data-unit-edit]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const data = JSON.parse(btn.getAttribute('data-unit-edit') || '{}');
        ueForm.reset();
        ueId.value = data.id_unit || '';
        ueSum.innerHTML = `Unit <strong class="mono">${esc(data.barcode)}</strong> — <strong>${esc(data.nama_alat)}</strong>`;
        ueKondisi.value = data.kondisi_unit || 'baik';
        ueStatus.value = data.status_unit === 'tidak aktif' ? 'tidak aktif' : '';
        ueCatatan.value = data.catatan || '';
        unitEditModal.showModal();
      });
    });
  }

  const unitPreviewModal = document.getElementById('unit-barcode-preview-modal');
  const unitPreviewBody = document.getElementById('unit-bc-preview-body');
  if (unitPreviewModal && unitPreviewBody) {
    document.querySelectorAll('[data-preview-unit-barcode]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const data = JSON.parse(btn.getAttribute('data-preview-unit-barcode') || '{}');
        const svg = window.SimpatiBarcode ? window.SimpatiBarcode.renderBarcodeSvg(data.barcode, 56, { responsive: true }) : '';
        unitPreviewBody.innerHTML = `
          <div class="barcode-box" style="margin:0 auto;max-inline-size:320px;">
            <div style="font-size:0.8rem;font-weight:700;">${esc(data.nama_alat)}</div>
            <div class="mono text-muted" style="font-size:0.72rem;margin-block-end:0.35rem;">${esc(data.kode_alat)}</div>
            ${svg}
            <div class="mono fw-700" style="font-size:0.95rem;margin-block-start:0.25rem;">${esc(data.barcode)}</div>
          </div>
        `;
        unitPreviewModal.showModal();
      });
    });
  }

  const selectAllUnits = document.getElementById('unit-select-all');
  const bulkPrintBtn = document.getElementById('bulk-print-label-btn');
  const bulkPrintCount = document.getElementById('bulk-print-count');
  const unitCheckboxes = Array.from(document.querySelectorAll('.unit-print-checkbox'));
  if (bulkPrintBtn && unitCheckboxes.length > 0) {
    const syncUnitSelection = () => {
      const checked = unitCheckboxes.filter((cb) => cb.checked).map((cb) => cb.value);
      if (bulkPrintCount) bulkPrintCount.textContent = String(checked.length);
      bulkPrintBtn.disabled = checked.length === 0;
      if (selectAllUnits) {
        selectAllUnits.checked = checked.length > 0 && checked.length === unitCheckboxes.length;
        selectAllUnits.indeterminate = checked.length > 0 && checked.length < unitCheckboxes.length;
      }
    };
    if (selectAllUnits) {
      selectAllUnits.addEventListener('change', () => {
        unitCheckboxes.forEach((cb) => {
          cb.checked = selectAllUnits.checked;
        });
        syncUnitSelection();
      });
    }
    unitCheckboxes.forEach((cb) => cb.addEventListener('change', syncUnitSelection));
    bulkPrintBtn.addEventListener('click', () => {
      const checked = unitCheckboxes.filter((cb) => cb.checked).map((cb) => cb.value);
      if (checked.length > 0) {
        window.location.href = `${baseUrl}/admin/cetak_label.php?unit_ids=${encodeURIComponent(checked.join(','))}`;
      }
    });
  }

  /* ========================================================================
     4. DATA PEMINJAMAN (Detail & Riwayat / Setujui / Tolak)
     ======================================================================== */
  const pinjamDetailModal = document.getElementById('peminjaman-detail-modal');
  const pinjamDetailBody = document.getElementById('peminjaman-detail-body');
  if (pinjamDetailModal && pinjamDetailBody) {
    document.querySelectorAll('[data-peminjaman-detail]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-peminjaman-detail');
        pinjamDetailBody.innerHTML = '<div class="skeleton-stack"><div class="skeleton-line" style="inline-size:65%;"></div><div class="skeleton-line" style="inline-size:92%;"></div><div class="skeleton-line" style="inline-size:78%;"></div></div>';
        pinjamDetailModal.showModal();

        try {
          const res = await fetch(`${baseUrl}/api/peminjaman_detail.php?id=${encodeURIComponent(id)}`);
          const payload = await res.json();
          if (!payload.ok) {
            pinjamDetailBody.innerHTML = `<div class="alert alert-danger">${esc(payload.message)}</div>`;
            return;
          }
          const l = payload.loan;
          const loanUnits = payload.units || [];
          const hist = payload.history || [];

          const unitsHtml = loanUnits.length
            ? `<div class="table-wrapper mt-1"><table class="data-table"><thead><tr><th>Barcode Unit</th><th>Status Unit</th><th>Kondisi Saat Ini</th><th>Kondisi Kembali</th></tr></thead><tbody>${loanUnits
                .map(
                  (u) =>
                    `<tr><td class="mono fw-700">${esc(u.barcode_unit)}</td><td><span class="badge ${unitStatusClass(u.status_unit)}">${esc(u.status_unit)}</span></td><td>${esc(u.kondisi_unit)}</td><td>${esc(u.kondisi_kembali || '-')}</td></tr>`
                )
                .join('')}</tbody></table></div>`
            : `<p class="text-muted mt-1">Belum ada penetapan unit fisik (menunggu persetujuan / data legacy).</p>`;

          const histHtml = hist.length
            ? `<ul style="display:flex;flex-direction:column;gap:0.5rem;margin-block-start:0.5rem;">${hist
                .map(
                  (h) =>
                    `<li style="padding:0.55rem 0.75rem;border-radius:var(--radius-sm);background:var(--bg-surface-subtle);font-size:0.84rem;">
                      <div class="flex-between"><strong>${esc(h.aktivitas)}</strong><span class="text-muted tabular-nums" style="font-size:0.76rem;">${esc(h.waktu)}</span></div>
                      <div class="text-muted">${esc(h.keterangan || '-')} • Oleh: ${esc(h.nama_lengkap || 'Sistem')}</div>
                    </li>`
                )
                .join('')}</ul>`
            : '<p class="text-muted mt-1">Belum ada log riwayat terkait.</p>';

          pinjamDetailBody.innerHTML = `
            <dl class="detail-grid">
              <div class="detail-item"><dt>ID Peminjaman</dt><dd class="mono fw-700">#${esc(l.id_peminjaman)}</dd></div>
              <div class="detail-item"><dt>Status</dt><dd class="fw-700">${esc(String(l.status).toUpperCase())}</dd></div>
              <div class="detail-item"><dt>Peminjam</dt><dd>${esc(l.peminjam)} (@${esc(l.username_peminjam)})</dd></div>
              <div class="detail-item"><dt>Pinjaman Aktif Peminjam</dt><dd>${esc(l.aktif_user)} / 3</dd></div>
              <div class="detail-item"><dt>Alat</dt><dd>${esc(l.kode_alat)} — ${esc(l.nama_alat)} (${esc(l.nama_kategori)})</dd></div>
              <div class="detail-item"><dt>Jumlah / Stok Saat Ini</dt><dd class="tabular-nums">${esc(l.jumlah)} unit (Tersedia: ${esc(l.stok_tersedia)} unit)</dd></div>
              <div class="detail-item"><dt>Tanggal Pengajuan</dt><dd class="tabular-nums">${esc(l.tgl_pengajuan)}</dd></div>
              <div class="detail-item"><dt>Tanggal Pinjam</dt><dd class="tabular-nums">${esc(l.tgl_pinjam)}</dd></div>
              <div class="detail-item"><dt>Rencana Kembali</dt><dd class="tabular-nums">${esc(l.tgl_kembali_rencana)}</dd></div>
              <div class="detail-item"><dt>Petugas Verifikasi</dt><dd>${esc(l.nama_petugas || '-')}</dd></div>
              <div class="detail-item"><dt>Tanggal Dikembalikan</dt><dd class="tabular-nums">${esc(l.tgl_kembali || '-')}</dd></div>
              <div class="detail-item"><dt>Denda</dt><dd class="tabular-nums fw-700">${esc(formatRp(l.denda))}</dd></div>
            </dl>
            <h2 style="font-size:0.95rem;margin-block-start:1rem;">Unit Fisik Dipinjam (${esc(loanUnits.length)})</h2>
            ${unitsHtml}
            <div class="mt-2" style="padding:0.75rem;border-radius:var(--radius-sm);background:var(--bg-surface-subtle);">
              <strong style="font-size:0.82rem;">Catatan Peminjaman:</strong>
              <span class="text-muted">${esc(l.catatan || '-')}</span>
            </div>
            <div class="flex-gap mt-2">
              <a href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(l.id_peminjaman)}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Cetak Nota Peminjaman</a>
              ${l.id_pengembalian ? `<a href="${baseUrl}/${portalPrefix}/nota.php?type=pengembalian&id=${encodeURIComponent(l.id_pengembalian)}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Cetak Nota Pengembalian</a>` : ''}
            </div>
            <h2 style="font-size:0.95rem;margin-block-start:1.25rem;">Riwayat Log Transaksi</h2>
            ${histHtml}
          `;
        } catch (err) {
          pinjamDetailBody.innerHTML = '<div class="alert alert-danger">Gagal memuat detail peminjaman.</div>';
        }
      });
    });
  }

  const approveModal = document.getElementById('peminjaman-approve-modal');
  if (approveModal) {
    const appForm = document.getElementById('peminjaman-approve-form');
    const appId = document.getElementById('approve-id-peminjaman');
    const appActiveInput = document.getElementById('approve-unit-selection-active');
    const appSum = document.getElementById('approve-summary');
    const appNote = document.getElementById('approve-catatan');
    const appCounter = document.getElementById('approve-unit-counter');
    const appScanInput = document.getElementById('approve-unit-scan-input');
    const appAutoBtn = document.getElementById('approve-auto-pick-btn');
    const appScanFeedback = document.getElementById('approve-unit-scan-feedback');
    const appUnitList = document.getElementById('approve-unit-list');

    let requiredQty = 0;

    const showApproveFeedback = (kind, msg) => {
      if (!appScanFeedback) return;
      appScanFeedback.className = `alert ${kind}`;
      appScanFeedback.textContent = msg;
      appScanFeedback.hidden = false;
    };

    const syncApproveCounter = () => {
      if (!appUnitList || !appCounter) return;
      const checkboxes = Array.from(appUnitList.querySelectorAll('input[name="unit_ids[]"]'));
      const checkedCount = checkboxes.filter((cb) => cb.checked).length;
      checkboxes.forEach((cb) => {
        const label = cb.closest('.unit-picker-item');
        if (label) label.classList.toggle('is-selected', cb.checked);
      });
      appCounter.textContent = `${checkedCount} / ${requiredQty} unit`;
      appCounter.className = `badge mono ${checkedCount === requiredQty ? 'badge-success' : 'badge-warning'}`;
    };

    if (appScanInput) {
      appScanInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          const code = appScanInput.value.trim().toUpperCase();
          if (!code || !appUnitList) return;
          const checkboxes = Array.from(appUnitList.querySelectorAll('input[name="unit_ids[]"]'));
          const match = checkboxes.find((cb) => (cb.dataset.barcode || '').toUpperCase() === code);
          if (!match) {
            showApproveFeedback('alert-danger', `Barcode '${code}' tidak tersedia atau sedang dipinjam/rusak.`);
          } else if (match.checked) {
            showApproveFeedback('alert-warning', `Unit '${code}' sudah dipilih sebelumnya.`);
          } else {
            const currentChecked = checkboxes.filter((cb) => cb.checked).length;
            if (currentChecked >= requiredQty) {
              showApproveFeedback('alert-warning', `Sudah mencapai jumlah pengajuan (${requiredQty} unit). Hapus centang unit lain jika ingin mengganti.`);
            } else {
              match.checked = true;
              syncApproveCounter();
              showApproveFeedback('alert-success', `Unit '${code}' berhasil ditambahkan!`);
            }
          }
          appScanInput.value = '';
        }
      });
    }

    if (appAutoBtn) {
      appAutoBtn.addEventListener('click', () => {
        if (!appUnitList) return;
        const checkboxes = Array.from(appUnitList.querySelectorAll('input[name="unit_ids[]"]'));
        checkboxes.forEach((cb, idx) => {
          cb.checked = idx < requiredQty;
        });
        syncApproveCounter();
        if (appScanFeedback) appScanFeedback.hidden = true;
      });
    }

    if (appForm) {
      appForm.addEventListener('submit', (e) => {
        if (appActiveInput && appActiveInput.value === '1' && appUnitList) {
          const checkedCount = appUnitList.querySelectorAll('input[name="unit_ids[]"]:checked').length;
          if (checkedCount !== requiredQty) {
            e.preventDefault();
            showApproveFeedback('alert-danger', `Pilih tepat ${requiredQty} unit barang (saat ini dipilih: ${checkedCount} unit).`);
          }
        }
      });
    }

    document.querySelectorAll('[data-peminjaman-approve]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const d = JSON.parse(btn.getAttribute('data-peminjaman-approve') || '{}');
        appId.value = d.id_peminjaman || '';
        appNote.value = '';
        requiredQty = Number(d.jumlah || 0);
        if (appScanInput) appScanInput.value = '';
        if (appScanFeedback) appScanFeedback.hidden = true;
        if (appActiveInput) appActiveInput.value = '0';

        const cukup = Number(d.stok_tersedia) >= requiredQty;
        appSum.className = `alert ${cukup ? 'alert-info' : 'alert-danger'}`;
        appSum.innerHTML = `<div><strong>#${esc(d.id_peminjaman)}</strong> — Peminjam: <strong>${esc(d.peminjam)}</strong> (Aktif: ${esc(d.aktif_user)}/3)<br>Alat: <strong>${esc(d.nama_alat)}</strong> • Diminta: <strong>${esc(requiredQty)}</strong> • Stok tersedia: <strong>${esc(d.stok_tersedia)}</strong>${!cukup ? '<br><span class="fw-700">Peringatan: Stok tidak mencukupi (SP akan menolak persetujuan).</span>' : ''}</div>`;
        if (appUnitList) {
          appUnitList.innerHTML = '<div class="text-muted">Memuat unit fisik tersedia...</div>';
        }
        approveModal.showModal();

        try {
          const res = await fetch(`${baseUrl}/api/alat_units_available.php?id_peminjaman=${encodeURIComponent(d.id_peminjaman)}`);
          const payload = await res.json();
          if (!payload.ok || !appUnitList) return;
          const availUnits = payload.units || [];
          if (availUnits.length === 0) {
            appUnitList.innerHTML = '<div class="text-danger fw-600">Tidak ada unit berstatus tersedia &amp; baik untuk alat ini.</div>';
            if (appActiveInput) appActiveInput.value = '0';
            syncApproveCounter();
            return;
          }
          if (appActiveInput) appActiveInput.value = '1';
          appUnitList.innerHTML = availUnits
            .map(
              (u, idx) =>
                `<label class="unit-picker-item">
                  <input type="checkbox" name="unit_ids[]" value="${esc(u.id_unit)}" data-barcode="${esc(u.barcode)}" ${idx < requiredQty ? 'checked' : ''} style="accent-color:var(--ink);">
                  <span class="mono fw-700">${esc(u.barcode)}</span>
                </label>`
            )
            .join('');
          appUnitList.querySelectorAll('input[name="unit_ids[]"]').forEach((cb) => {
            cb.addEventListener('change', syncApproveCounter);
          });
          syncApproveCounter();
        } catch (err) {
          if (appUnitList) {
            appUnitList.innerHTML = '<div class="text-danger">Gagal memuat daftar unit tersedia.</div>';
          }
        }
      });
    });

  }

  const rejectModal = document.getElementById('peminjaman-reject-modal');
  if (rejectModal) {
    const rejId = document.getElementById('reject-id-peminjaman');
    const rejSum = document.getElementById('reject-summary');
    const rejNote = document.getElementById('reject-catatan');

    document.querySelectorAll('[data-peminjaman-reject]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const d = JSON.parse(btn.getAttribute('data-peminjaman-reject') || '{}');
        rejId.value = d.id_peminjaman || '';
        rejNote.value = '';
        rejSum.innerHTML = `<div>Anda akan menolak pengajuan <strong>#${esc(d.id_peminjaman)}</strong> oleh <strong>${esc(d.peminjam)}</strong> untuk alat <strong>${esc(d.nama_alat)}</strong> (${esc(d.jumlah)} unit).</div>`;
        rejectModal.showModal();
      });
    });
  }

  /* ========================================================================
     5. DATA PENGEMBALIAN (Detail & Proses Pengembalian + Per-Unit Verifikasi)
     ======================================================================== */
  const retProcessModal = document.getElementById('pengembalian-process-modal');
  if (retProcessModal) {
    const retLoanSelect = document.getElementById('ret-id-peminjaman');
    const retDateInput = document.getElementById('ret-tgl-kembali');
    const retDefaultKondisi = document.getElementById('ret-kondisi');
    const retPreview = document.getElementById('ret-denda-preview');
    const retUnitsSection = document.getElementById('ret-units-section');
    const retUnitRows = document.getElementById('ret-unit-rows');
    const retUnitScanInput = document.getElementById('ret-unit-scan-input');
    const retUnitScanFeedback = document.getElementById('ret-unit-scan-feedback');
    const retVerifyCount = document.getElementById('ret-unit-verify-count');
    const retAllBaikBtn = document.getElementById('ret-all-baik-btn');

    let verifiedSet = new Set();

    const syncVerifyCount = () => {
      if (!retUnitRows || !retVerifyCount) return;
      const totalRows = retUnitRows.querySelectorAll('[data-unit-barcode]').length;
      const verified = retUnitRows.querySelectorAll('[data-unit-barcode].is-verified').length;
      retVerifyCount.textContent = `${verified} / ${totalRows} terverifikasi`;
      retVerifyCount.className = `badge mono ${totalRows > 0 && verified === totalRows ? 'badge-success' : 'badge-info'}`;
    };

    const loadLoanUnits = async () => {
      if (!retLoanSelect || !retUnitsSection || !retUnitRows) return;
      const loanId = retLoanSelect.value;
      verifiedSet = new Set();
      if (retUnitScanFeedback) retUnitScanFeedback.hidden = true;
      if (!loanId) {
        retUnitsSection.hidden = true;
        retUnitRows.innerHTML = '';
        return;
      }

      try {
        const res = await fetch(`${baseUrl}/api/peminjaman_units.php?id_peminjaman=${encodeURIComponent(loanId)}`);
        const payload = await res.json();
        const units = payload.ok ? (payload.units || []) : [];
        if (units.length === 0) {
          retUnitsSection.hidden = true;
          retUnitRows.innerHTML = '';
          return;
        }
        const defK = retDefaultKondisi ? retDefaultKondisi.value : 'baik';
        retUnitsSection.hidden = false;
        retUnitRows.innerHTML = `<div class="table-wrapper" style="max-block-size:240px;overflow:auto;"><table class="data-table"><thead><tr><th>Barcode Unit</th><th>Verifikasi</th><th>Kondisi Kembali</th><th>Catatan Unit</th></tr></thead><tbody>${units
          .map(
            (u) =>
              `<tr data-unit-barcode="${esc(String(u.barcode_unit).toUpperCase())}">
                <td class="mono fw-700">${esc(u.barcode_unit)}</td>
                <td><span class="badge badge-neutral js-verify-pill">Belum scan</span></td>
                <td>
                  <select name="unit_kondisi[${esc(u.id_unit)}]" class="select js-unit-kondisi-select" style="min-inline-size:135px;padding:0.35rem 0.5rem;">
                    <option value="baik" ${defK === 'baik' ? 'selected' : ''}>Baik (Tersedia)</option>
                    <option value="rusak ringan" ${defK === 'rusak ringan' ? 'selected' : ''}>Rusak Ringan</option>
                    <option value="rusak berat" ${defK === 'rusak berat' ? 'selected' : ''}>Rusak Berat</option>
                  </select>
                </td>
                <td><input type="text" name="unit_catatan[${esc(u.id_unit)}]" class="input" maxlength="120" placeholder="Opsional..." style="padding:0.35rem 0.5rem;"></td>
              </tr>`
          )
          .join('')}</tbody></table></div>`;
        syncVerifyCount();
      } catch (err) {
        retUnitsSection.hidden = true;
      }
    };

    if (retUnitScanInput) {
      retUnitScanInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          const code = retUnitScanInput.value.trim().toUpperCase();
          if (!code || !retUnitRows) return;
          const row = Array.from(retUnitRows.querySelectorAll('tr[data-unit-barcode]')).find(
            (tr) => (tr.dataset.unitBarcode || '').toUpperCase() === code
          );
          if (!row) {
            if (retUnitScanFeedback) {
              retUnitScanFeedback.className = 'alert alert-danger';
              retUnitScanFeedback.textContent = `Barcode '${code}' bukan unit yang dipinjam pada transaksi #${retLoanSelect.value}!`;
              retUnitScanFeedback.hidden = false;
            }
          } else {
            verifiedSet.add(code);
            row.classList.add('is-verified');
            row.style.background = 'var(--accent-soft)';
            const pill = row.querySelector('.js-verify-pill');
            if (pill) {
              pill.className = 'badge badge-success js-verify-pill';
              pill.textContent = 'Terverifikasi';
            }
            if (retUnitScanFeedback) {
              retUnitScanFeedback.className = 'alert alert-success';
              retUnitScanFeedback.textContent = `Unit '${code}' cocok dengan transaksi peminjaman.`;
              retUnitScanFeedback.hidden = false;
            }
            syncVerifyCount();
          }
          retUnitScanInput.value = '';
        }
      });
    }

    if (retDefaultKondisi) {
      retDefaultKondisi.addEventListener('change', () => {
        if (!retUnitRows) return;
        retUnitRows.querySelectorAll('.js-unit-kondisi-select').forEach((sel) => {
          sel.value = retDefaultKondisi.value;
        });
      });
    }

    if (retAllBaikBtn) {
      retAllBaikBtn.addEventListener('click', () => {
        if (retDefaultKondisi) retDefaultKondisi.value = 'baik';
        if (retUnitRows) {
          retUnitRows.querySelectorAll('.js-unit-kondisi-select').forEach((sel) => {
            sel.value = 'baik';
          });
        }
      });
    }

    const updateDendaPreview = async () => {
      if (!retLoanSelect || !retDateInput || !retPreview) return;
      const loanId = retLoanSelect.value;
      const tgl = retDateInput.value;
      if (!loanId || !tgl) {
        retPreview.className = 'alert alert-info';
        retPreview.innerHTML = '<div>Pilih transaksi dan tanggal pengembalian untuk menghitung keterlambatan &amp; denda.</div>';
        return;
      }
      try {
        const res = await fetch(`${baseUrl}/api/hitung_denda.php?id_peminjaman=${encodeURIComponent(loanId)}&tgl_kembali=${encodeURIComponent(tgl)}`);
        const data = await res.json();
        if (!data.ok) {
          retPreview.className = 'alert alert-danger';
          retPreview.textContent = data.message || 'Gagal menghitung denda.';
          return;
        }
        const late = Number(data.hari_terlambat || 0);
        retPreview.className = `alert ${late > 0 ? 'alert-warning' : 'alert-success'}`;
        retPreview.innerHTML = `<div>
          Rencana kembali: <strong>${esc(data.tgl_kembali_rencana)}</strong> &bull; Jumlah: <strong>${esc(data.jumlah)} unit</strong><br>
          Keterlambatan: <strong>${late} hari</strong> &bull; Total Denda (<code>fn_hitung_denda</code>): <strong>${esc(data.denda_formatted)}</strong>
        </div>`;
      } catch (err) {
        retPreview.className = 'alert alert-danger';
        retPreview.textContent = 'Gagal terhubung untuk kalkulasi denda.';
      }
    };

    document.querySelectorAll('[data-pengembalian-open]').forEach((btn) => {
      btn.addEventListener('click', () => {
        retProcessModal.showModal();
        updateDendaPreview();
        loadLoanUnits();
      });
    });

    if (retLoanSelect) {
      retLoanSelect.addEventListener('change', () => {
        updateDendaPreview();
        loadLoanUnits();
      });
    }
    if (retDateInput) retDateInput.addEventListener('change', updateDendaPreview);

    const preselect = Number(retProcessModal.getAttribute('data-preselect-id') || '0');
    if (preselect > 0 && retLoanSelect && retLoanSelect.value) {
      retProcessModal.showModal();
      updateDendaPreview();
      loadLoanUnits();
    }
  }

  const retDetailModal = document.getElementById('pengembalian-detail-modal');
  const retDetailBody = document.getElementById('pengembalian-detail-body');
  if (retDetailModal && retDetailBody) {
    document.querySelectorAll('[data-pengembalian-detail]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const id = btn.getAttribute('data-pengembalian-detail');
        retDetailBody.innerHTML = '<div class="skeleton-stack"><div class="skeleton-line" style="inline-size:65%;"></div><div class="skeleton-line" style="inline-size:92%;"></div><div class="skeleton-line" style="inline-size:78%;"></div></div>';
        retDetailModal.showModal();

        try {
          const res = await fetch(`${baseUrl}/api/pengembalian_detail.php?id=${encodeURIComponent(id)}`);
          const payload = await res.json();
          if (!payload.ok) {
            retDetailBody.innerHTML = `<div class="alert alert-danger">${esc(payload.message)}</div>`;
            return;
          }
          const r = payload.pengembalian;
          const retUnits = payload.units || [];
          const retUnitsHtml = retUnits.length
            ? `<div class="table-wrapper mt-1"><table class="data-table"><thead><tr><th>Barcode Unit</th><th>Kondisi Kembali</th><th>Status Sekarang</th><th>Catatan Unit</th></tr></thead><tbody>${retUnits
                .map(
                  (u) =>
                    `<tr><td class="mono fw-700">${esc(u.barcode_unit)}</td><td>${esc(u.kondisi_kembali)}</td><td><span class="badge ${unitStatusClass(u.status_unit)}">${esc(u.status_unit)}</span></td><td>${esc(u.catatan || '-')}</td></tr>`
                )
                .join('')}</tbody></table></div>`
            : '';

          retDetailBody.innerHTML = `
            <dl class="detail-grid">
              <div class="detail-item"><dt>ID Pengembalian</dt><dd class="mono fw-700">#${esc(r.id_pengembalian)}</dd></div>
              <div class="detail-item"><dt>ID Peminjaman</dt><dd class="mono">#${esc(r.id_peminjaman)}</dd></div>
              <div class="detail-item"><dt>Peminjam</dt><dd>${esc(r.nama_peminjam)} (@${esc(r.username_peminjam)})</dd></div>
              <div class="detail-item"><dt>Alat</dt><dd>${esc(r.kode_alat)} — ${esc(r.nama_alat)} (${esc(r.nama_kategori)})</dd></div>
              <div class="detail-item"><dt>Jumlah Unit</dt><dd class="tabular-nums">${esc(r.jumlah)} unit</dd></div>
              <div class="detail-item"><dt>Tgl Pinjam</dt><dd class="tabular-nums">${esc(r.tgl_pinjam)}</dd></div>
              <div class="detail-item"><dt>Rencana Kembali</dt><dd class="tabular-nums">${esc(r.tgl_kembali_rencana)}</dd></div>
              <div class="detail-item"><dt>Tanggal Kembali</dt><dd class="tabular-nums fw-700">${esc(r.tgl_kembali)}</dd></div>
              <div class="detail-item"><dt>Ringkasan Kondisi</dt><dd>${esc(r.kondisi_kembali)}</dd></div>
              <div class="detail-item"><dt>Hari Terlambat</dt><dd class="tabular-nums">${esc(r.hari_terlambat)} hari</dd></div>
              <div class="detail-item"><dt>Denda</dt><dd class="tabular-nums fw-700">${esc(formatRp(r.denda))}</dd></div>
              <div class="detail-item"><dt>Petugas Pengembalian</dt><dd>${esc(r.nama_petugas)}</dd></div>
            </dl>
            ${retUnits.length ? `<h2 style="font-size:0.95rem;margin-block-start:1rem;">Rincian Unit Dikembalikan</h2>${retUnitsHtml}` : ''}
            <div class="mt-2" style="padding:0.75rem;border-radius:var(--radius-sm);background:var(--bg-surface-subtle);">
              <strong style="font-size:0.82rem;">Catatan Pengembalian:</strong>
              <span class="text-muted">${esc(r.catatan || '-')}</span>
            </div>
            <div class="flex-gap mt-2">
              <a href="${baseUrl}/${portalPrefix}/nota.php?type=pengembalian&id=${encodeURIComponent(r.id_pengembalian)}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Cetak Nota Pengembalian</a>
              <a href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(r.id_peminjaman)}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Nota Peminjaman</a>
            </div>
          `;
        } catch (err) {
          retDetailBody.innerHTML = '<div class="alert alert-danger">Gagal memuat detail pengembalian.</div>';
        }
      });
    });
  }

  /* ========================================================================
     6. PORTAL PEMINJAM (Modal Ajukan Peminjaman Mandiri)
     ======================================================================== */
  const submitLoanModal = document.getElementById('peminjam-submit-modal');
  if (submitLoanModal) {
    const sIdAlat = document.getElementById('submit-id-alat');
    const sToolName = document.getElementById('submit-tool-summary');
    const sJumlah = document.getElementById('submit-jumlah');
    const sStokHint = document.getElementById('submit-stok-hint');
    const sTglPinjam = document.getElementById('submit-tgl-pinjam');
    const sTglKembali = document.getElementById('submit-tgl-kembali');

    document.querySelectorAll('[data-pinjam-ajukan]').forEach((btn) => {
      btn.addEventListener('click', () => {
        let d = {};
        try {
          d = JSON.parse(btn.getAttribute('data-pinjam-ajukan') || '{}');
        } catch (e) {}

        const stok = Math.max(1, Number(d.stok_tersedia || 1));
        if (sIdAlat) sIdAlat.value = String(d.id_alat || '');
        if (sToolName) {
          sToolName.innerHTML = `Mengajukan peminjaman untuk <strong>${esc(d.nama_alat)}</strong> (<span class="mono">${esc(d.kode_alat)}</span>) &bull; Tersedia <strong>${esc(stok)} unit</strong>.`;
        }
        if (sJumlah) {
          sJumlah.max = String(stok);
          sJumlah.value = '1';
        }
        if (sStokHint) {
          sStokHint.textContent = `Maksimal sesuai stok tersedia saat ini: ${stok} unit.`;
        }
        if (sTglPinjam && sTglKembali && !sTglKembali.value) {
          sTglKembali.min = sTglPinjam.value;
        }
        submitLoanModal.showModal();
      });
    });

    if (sTglPinjam && sTglKembali) {
      sTglPinjam.addEventListener('change', () => {
        sTglKembali.min = sTglPinjam.value;
        if (sTglKembali.value && sTglKembali.value < sTglPinjam.value) {
          sTglKembali.value = sTglPinjam.value;
        }
      });
    }
  }

})();
