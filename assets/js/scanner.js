/**
 * Pemindai Barcode interaktif (USB/Manual + Camera BarcodeDetector + Image Scan)
 * serta aksi cepat persetujuan, penolakan, pengembalian, dan cetak nota.
 */
(function () {
  'use strict';

  const baseUrl = document.body.dataset.baseUrl || '';
  const userRole = document.body.dataset.role || 'admin';
  const portalPrefix = userRole === 'petugas' ? 'petugas' : 'admin';
  const esc = (v) => (window.SimpatiUI ? window.SimpatiUI.escapeHtml(v) : String(v ?? ''));
  const formatRp = (num) => 'Rp ' + Math.round(Number(num || 0)).toLocaleString('id-ID');

  const scanPanel = document.getElementById('scanner-panel');
  const scanForm = document.getElementById('barcode-scan-form');
  const codeInput = document.getElementById('scan-code-input');
  const focusBtn = document.getElementById('focus-scanner-btn');
  const resultContainer = document.getElementById('scan-result-container');
  const resultBody = document.getElementById('scan-result-body');
  const clearResultBtn = document.getElementById('clear-scan-result-btn');
  const cameraStartBtn = document.getElementById('camera-start-btn');
  const cameraStopBtn = document.getElementById('camera-stop-btn');
  const cameraStatus = document.getElementById('camera-status');
  const cameraWrap = document.getElementById('camera-viewport-wrap');
  const cameraVideo = document.getElementById('camera-video');
  const imageInput = document.getElementById('barcode-image-input');
  const historyWrap = document.getElementById('scan-history-wrap');
  const historyList = document.getElementById('scan-history-list');

  let mediaStream = null;
  let scanningLoopActive = false;
  let lastScannedCode = '';
  let lastScannedAt = 0;
  const sessionHistory = [];

  function playBeep() {
    try {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      const ctx = new Ctx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = 880;
      gain.gain.value = 0.08;
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.start();
      osc.stop(ctx.currentTime + 0.09);
    } catch (e) {}
  }

  function addHistory(code) {
    const clean = code.trim().toUpperCase();
    if (!clean) return;
    const idx = sessionHistory.indexOf(clean);
    if (idx !== -1) sessionHistory.splice(idx, 1);
    sessionHistory.unshift(clean);
    if (sessionHistory.length > 8) sessionHistory.pop();

    if (historyWrap && historyList) {
      historyWrap.hidden = false;
      historyList.innerHTML = sessionHistory
        .map((c) => `<button type="button" class="btn btn-outline btn-sm mono" data-quick-scan="${esc(c)}">${esc(c)}</button>`)
        .join('');
    }
  }

  function syncReturnCodeInputs(code) {
    document.querySelectorAll('.scan-return-code').forEach((inp) => {
      inp.value = code;
    });
  }

  async function lookupCode(rawCode) {
    const code = String(rawCode || '').trim();
    if (!code) return;

    if (codeInput) codeInput.value = code;
    syncReturnCodeInputs(code);
    if (resultContainer) resultContainer.hidden = false;
    if (clearResultBtn) clearResultBtn.hidden = false;
    resultBody.innerHTML = '<div class="skeleton-stack"><div class="skeleton-line" style="inline-size:55%;"></div><div class="skeleton-line" style="inline-size:88%;"></div><div class="skeleton-line" style="inline-size:72%;"></div></div>';
    if (scanPanel) {
      scanPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    try {
      const res = await fetch(`${baseUrl}/api/scan_barcode.php?code=${encodeURIComponent(code)}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();
      if (!data.ok) {
        resultBody.innerHTML = `<div class="alert alert-warning">${esc(data.message || 'Kode barcode tidak ditemukan.')}</div>`;
        return;
      }

      addHistory(code);
      if (data.match_type === 'unit') {
        renderUnitResult(data, code);
      } else if (data.match_type === 'alat') {
        renderToolResult(data, code);
      } else if (data.match_type === 'peminjaman') {
        renderLoanResult(data.loan, code, data.units || []);
      } else if (data.match_type === 'pengembalian') {
        renderReturnResult(data.pengembalian, data.units || []);
      }
    } catch (err) {
      resultBody.innerHTML = '<div class="alert alert-danger">Gagal menghubungi layanan pemindaian barcode.</div>';
    }
  }

  function unitStatusBadge(st) {
    switch (st) {
      case 'tersedia': return 'badge-success';
      case 'dipinjam': return 'badge-info';
      case 'rusak': return 'badge-warning';
      default: return 'badge-neutral';
    }
  }

  function renderUnitResult(data, scannedCode) {
    const u = data.unit;
    const t = data.tool || {};
    const pending = data.pending_loans || [];
    const active = data.active_loans || [];
    const barcodeSvg = window.SimpatiBarcode ? window.SimpatiBarcode.renderBarcodeSvg(u.barcode, 48) : '';

    const activeBorrowBanner = u.active_peminjaman_id
      ? `<div class="alert alert-warning mt-2">
          <div>
            Unit <strong class="mono">${esc(u.barcode)}</strong> sedang dipinjam pada transaksi
            <strong>#${esc(u.active_peminjaman_id)}</strong> oleh <strong>${esc(u.active_peminjam_nama)}</strong>
            (rencana kembali: <strong>${esc(u.active_tgl_kembali_rencana)}</strong>).
            <div class="flex-gap mt-1">
              <a href="${baseUrl}/${portalPrefix}/pengembalian.php?proses_id=${encodeURIComponent(u.active_peminjaman_id)}" class="btn btn-primary btn-sm">Proses Pengembalian #${esc(u.active_peminjaman_id)}</a>
              <a href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(u.active_peminjaman_id)}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Buka Nota</a>
            </div>
          </div>
        </div>`
      : '';

    const pendingHtml = pending.length
      ? pending
          .map(
            (l) => `
          <div style="padding:0.75rem;border:1px solid var(--border-subtle);border-radius:var(--radius-sm);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.65rem;">
            <div>
              <div class="fw-600"><span class="mono">#${esc(l.id_peminjaman)}</span> — ${esc(l.peminjam)}</div>
              <div class="text-muted" style="font-size:0.8rem;">Jumlah: <strong>${esc(l.jumlah)}</strong> &bull; Rencana kembali: ${esc(l.tgl_kembali_rencana)} &bull; Aktif: ${esc(l.aktif_user)}/3</div>
            </div>
            <div class="flex-gap">
              <button type="button" class="btn btn-success btn-sm" data-scan-approve='${esc(JSON.stringify({ id_peminjaman: l.id_peminjaman, peminjam: l.peminjam, nama_alat: u.nama_alat, jumlah: l.jumlah, stok_tersedia: t.stok_tersedia ?? u.stok }))}'>Setujui</button>
              <a class="btn btn-outline btn-sm" href="${baseUrl}/${portalPrefix}/peminjaman.php?status=menunggu">Pilih Unit di Peminjaman</a>
            </div>
          </div>`
          )
          .join('')
      : '<p class="text-muted" style="font-size:0.84rem;">Tidak ada pengajuan menunggu untuk jenis alat ini.</p>';

    resultBody.innerHTML = `
      <div style="display:flex;flex-wrap:wrap;gap:1rem;justify-content:space-between;align-items:flex-start;padding-block-end:1rem;border-block-end:1px solid var(--border-subtle);">
        <div>
          <span class="badge badge-primary">Unit Fisik Ditemukan (Barcode Unik)</span>
          <h3 style="margin-block:0.4rem 0.2rem;"><span class="mono">${esc(u.barcode)}</span> — ${esc(u.nama_alat)}</h3>
          <div class="text-muted mono" style="font-size:0.84rem;">Kode Alat: ${esc(u.kode_alat)} &bull; ${esc(u.nama_kategori)} &bull; Total Tersedia Alat Ini: ${esc(t.stok_tersedia ?? u.stok)} unit</div>
          <div class="flex-gap mt-1">
            <span class="badge ${unitStatusBadge(u.status_unit)}">Status Unit: ${esc(u.status_unit)}</span>
            <span class="badge badge-neutral">Kondisi Unit: ${esc(u.kondisi_unit)}</span>
          </div>
          ${userRole === 'admin' ? `<div class="flex-gap mt-2">
            <a href="${baseUrl}/admin/cetak_label.php?unit_ids=${encodeURIComponent(u.id_unit)}" class="btn btn-primary btn-sm">Cetak Label Unit Ini</a>
            <a href="${baseUrl}/admin/alat_units.php?id_alat=${encodeURIComponent(u.id_alat)}" class="btn btn-outline btn-sm">Kelola Unit Alat</a>
          </div>` : `<div class="flex-gap mt-2">
            <a href="${baseUrl}/petugas/alat.php?id_alat=${encodeURIComponent(u.id_alat)}" class="btn btn-outline btn-sm">Lihat Daftar Unit Alat</a>
          </div>`}
        </div>
        <div class="barcode-box">
          ${barcodeSvg}
          <div class="mono fw-700" style="font-size:0.82rem;">${esc(u.barcode)}</div>
        </div>
      </div>
      ${activeBorrowBanner}
      <div class="mt-2">
        <h4 style="font-size:0.9rem;margin-block-end:0.45rem;">Pengajuan Menunggu untuk ${esc(u.nama_alat)} (${pending.length})</h4>
        <div style="display:flex;flex-direction:column;gap:0.5rem;">${pendingHtml}</div>
      </div>
      ${active.length && !u.active_peminjaman_id ? `<div class="mt-2"><div class="text-muted" style="font-size:0.8rem;">Ada ${active.length} transaksi peminjaman aktif untuk jenis alat ini.</div></div>` : ''}
    `;
    syncReturnCodeInputs(scannedCode);
  }

  function renderToolResult(data, scannedCode) {
    const t = data.tool;
    const pending = data.pending_loans || [];
    const active = data.active_loans || [];
    const bcValue = t.barcode || t.kode_alat;
    const barcodeSvg = window.SimpatiBarcode ? window.SimpatiBarcode.renderBarcodeSvg(bcValue, 48) : '';

    const pendingHtml = pending.length
      ? pending
          .map(
            (l) => `
          <div style="padding:0.75rem;border:1px solid var(--border-subtle);border-radius:var(--radius-sm);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.65rem;">
            <div>
              <div class="fw-600"><span class="mono">#${esc(l.id_peminjaman)}</span> — ${esc(l.peminjam)}</div>
              <div class="text-muted" style="font-size:0.8rem;">Jumlah: <strong>${esc(l.jumlah)}</strong> &bull; Rencana kembali: ${esc(l.tgl_kembali_rencana)} &bull; Aktif: ${esc(l.aktif_user)}/3</div>
            </div>
            <div class="flex-gap">
              <button type="button" class="btn btn-success btn-sm" data-scan-approve='${esc(JSON.stringify({ id_peminjaman: l.id_peminjaman, peminjam: l.peminjam, nama_alat: t.nama_alat, jumlah: l.jumlah, stok_tersedia: t.stok_tersedia }))}'>Setujui</button>
              <button type="button" class="btn btn-danger btn-sm" data-scan-reject='${esc(JSON.stringify({ id_peminjaman: l.id_peminjaman, peminjam: l.peminjam, nama_alat: t.nama_alat, jumlah: l.jumlah }))}'>Tolak</button>
              <a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(l.id_peminjaman)}">Nota</a>
            </div>
          </div>`
          )
          .join('')
      : '<p class="text-muted" style="font-size:0.84rem;">Tidak ada pengajuan menunggu untuk alat ini.</p>';

    const activeHtml = active.length
      ? active
          .map(
            (l) => `
          <div style="padding:0.75rem;border:1px solid var(--border-subtle);border-radius:var(--radius-sm);display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0.65rem;">
            <div>
              <div class="fw-600"><span class="mono">#${esc(l.id_peminjaman)}</span> — ${esc(l.peminjam)}</div>
              <div class="text-muted" style="font-size:0.8rem;">Jumlah: <strong>${esc(l.jumlah)}</strong> &bull; Rencana kembali: ${esc(l.tgl_kembali_rencana)} ${Number(l.estimasi_terlambat) > 0 ? `<span class="badge badge-danger">Terlambat ${esc(l.estimasi_terlambat)} hr</span>` : ''}</div>
            </div>
            <div class="flex-gap">
              <button type="button" class="btn btn-primary btn-sm" data-scan-return='${esc(JSON.stringify({ id_peminjaman: l.id_peminjaman, peminjam: l.peminjam, nama_alat: t.nama_alat, jumlah: l.jumlah, tgl_kembali_rencana: l.tgl_kembali_rencana }))}'>Proses Pengembalian</button>
              <a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(l.id_peminjaman)}">Nota</a>
            </div>
          </div>`
          )
          .join('')
      : '<p class="text-muted" style="font-size:0.84rem;">Tidak ada peminjaman aktif yang sedang berlangsung untuk alat ini.</p>';

    resultBody.innerHTML = `
      <div style="display:flex;flex-wrap:wrap;gap:1rem;justify-content:space-between;align-items:flex-start;padding-block-end:1rem;border-block-end:1px solid var(--border-subtle);">
        <div>
          <span class="badge badge-success">Alat Ditemukan</span>
          <h3 style="margin-block:0.4rem 0.2rem;">${esc(t.nama_alat)}</h3>
          <div class="text-muted mono" style="font-size:0.84rem;">Kode: ${esc(t.kode_alat)} &bull; Barcode: ${esc(bcValue)} &bull; ${esc(t.nama_kategori)}</div>
          <div class="flex-gap mt-1">
            <span class="badge badge-primary">Stok Tersedia: ${esc(t.stok_tersedia)}</span>
            <span class="badge badge-info">Dipinjam: ${esc(t.sedang_dipinjam)}</span>
            <span class="badge badge-neutral">Kondisi: ${esc(t.kondisi)}</span>
          </div>
        </div>
        <div class="barcode-box">
          ${barcodeSvg}
          <div class="mono fw-700" style="font-size:0.8rem;">${esc(bcValue)}</div>
        </div>
      </div>

      <div class="mt-2">
        <h4 style="font-size:0.9rem;margin-block-end:0.45rem;">Pengajuan Menunggu Persetujuan (${pending.length})</h4>
        <div style="display:flex;flex-direction:column;gap:0.5rem;">${pendingHtml}</div>
      </div>

      <div class="mt-2">
        <h4 style="font-size:0.9rem;margin-block-end:0.45rem;">Sedang Dipinjam / Siap Dikembalikan (${active.length})</h4>
        <div style="display:flex;flex-direction:column;gap:0.5rem;">${activeHtml}</div>
      </div>
    `;
    syncReturnCodeInputs(scannedCode);
  }

  function renderLoanResult(l, scannedCode, units = []) {
    const actions = [];
    if (l.status === 'menunggu') {
      actions.push(`<button type="button" class="btn btn-success btn-sm" data-scan-approve='${esc(JSON.stringify({ id_peminjaman: l.id_peminjaman, peminjam: l.peminjam, nama_alat: l.nama_alat, jumlah: l.jumlah, stok_tersedia: l.stok_tersedia }))}'>Setujui</button>`);
      actions.push(`<button type="button" class="btn btn-danger btn-sm" data-scan-reject='${esc(JSON.stringify({ id_peminjaman: l.id_peminjaman, peminjam: l.peminjam, nama_alat: l.nama_alat, jumlah: l.jumlah }))}'>Tolak</button>`);
    } else if (l.status === 'disetujui') {
      actions.push(`<a class="btn btn-primary btn-sm" href="${baseUrl}/${portalPrefix}/pengembalian.php?proses_id=${encodeURIComponent(l.id_peminjaman)}">Proses Pengembalian (Verifikasi Unit)</a>`);
    }
    actions.push(`<a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(l.id_peminjaman)}">Buka / Cetak Nota</a>`);
    if (l.id_pengembalian) {
      actions.push(`<a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="${baseUrl}/${portalPrefix}/nota.php?type=pengembalian&id=${encodeURIComponent(l.id_pengembalian)}">Nota Pengembalian</a>`);
    }

    const unitBadges = units.length
      ? units.map((u) => `<span class="badge badge-primary mono">${esc(u.barcode_unit)}</span>`).join(' ')
      : '<span class="text-muted">Belum ditetapkan</span>';

    resultBody.innerHTML = `
      <span class="badge badge-info">Nota Peminjaman Ditemukan</span>
      <h3 style="margin-block:0.45rem 0.6rem;">Transaksi #${esc(l.id_peminjaman)} — ${esc(l.nama_alat)}</h3>
      <dl class="detail-grid">
        <div class="detail-item"><dt>Peminjam</dt><dd>${esc(l.peminjam)} (@${esc(l.username_peminjam)})</dd></div>
        <div class="detail-item"><dt>Status</dt><dd class="fw-700">${esc(String(l.status).toUpperCase())}</dd></div>
        <div class="detail-item"><dt>Jumlah Unit</dt><dd class="tabular-nums">${esc(l.jumlah)}</dd></div>
        <div class="detail-item"><dt>Barcode Unit</dt><dd>${unitBadges}</dd></div>
        <div class="detail-item"><dt>Tgl Pinjam</dt><dd class="tabular-nums">${esc(l.tgl_pinjam)}</dd></div>
        <div class="detail-item"><dt>Rencana Kembali</dt><dd class="tabular-nums">${esc(l.tgl_kembali_rencana)}</dd></div>
        <div class="detail-item"><dt>Denda</dt><dd class="tabular-nums fw-700">${esc(formatRp(l.denda))}</dd></div>
      </dl>
      <div class="flex-gap mt-3">${actions.join('')}</div>
    `;
    syncReturnCodeInputs(scannedCode);
  }

  function renderReturnResult(r, units = []) {
    const unitBadges = units.length
      ? units.map((u) => `<span class="badge badge-neutral mono">${esc(u.barcode_unit)} (${esc(u.kondisi_kembali || '-')})</span>`).join(' ')
      : '-';

    resultBody.innerHTML = `
      <span class="badge badge-success">Nota Pengembalian Ditemukan</span>
      <h3 style="margin-block:0.45rem 0.6rem;">Pengembalian #${esc(r.id_pengembalian)} (Peminjaman #${esc(r.id_peminjaman)})</h3>
      <dl class="detail-grid">
        <div class="detail-item"><dt>Peminjam</dt><dd>${esc(r.nama_peminjam)}</dd></div>
        <div class="detail-item"><dt>Alat</dt><dd>${esc(r.kode_alat)} — ${esc(r.nama_alat)}</dd></div>
        <div class="detail-item"><dt>Unit Dikembalikan</dt><dd>${unitBadges}</dd></div>
        <div class="detail-item"><dt>Tgl Kembali</dt><dd class="tabular-nums">${esc(r.tgl_kembali)}</dd></div>
        <div class="detail-item"><dt>Kondisi Kembali</dt><dd>${esc(r.kondisi_kembali)}</dd></div>
        <div class="detail-item"><dt>Terlambat</dt><dd class="tabular-nums">${esc(r.hari_terlambat)} hari</dd></div>
        <div class="detail-item"><dt>Denda</dt><dd class="tabular-nums fw-700">${esc(formatRp(r.denda))}</dd></div>
      </dl>
      <div class="flex-gap mt-3">
        <a class="btn btn-primary btn-sm" target="_blank" rel="noopener" href="${baseUrl}/${portalPrefix}/nota.php?type=pengembalian&id=${encodeURIComponent(r.id_pengembalian)}">Buka / Cetak Nota Pengembalian</a>
        <a class="btn btn-outline btn-sm" target="_blank" rel="noopener" href="${baseUrl}/${portalPrefix}/nota.php?type=peminjaman&id=${encodeURIComponent(r.id_peminjaman)}">Nota Peminjaman</a>
      </div>
    `;
  }

  // Form submit & Quick-scan chips
  if (scanForm) {
    scanForm.addEventListener('submit', (e) => {
      e.preventDefault();
      lookupCode(codeInput.value);
    });
  }

  document.addEventListener('click', (e) => {
    const qBtn = e.target.closest('[data-quick-scan]');
    if (qBtn) {
      lookupCode(qBtn.getAttribute('data-quick-scan'));
      return;
    }

    const appBtn = e.target.closest('[data-scan-approve]');
    if (appBtn) {
      const d = JSON.parse(appBtn.getAttribute('data-scan-approve') || '{}');
      document.getElementById('scan-approve-id').value = d.id_peminjaman || '';
      document.getElementById('scan-approve-note').value = '';
      document.getElementById('scan-approve-summary').innerHTML = `<strong>#${esc(d.id_peminjaman)}</strong> — ${esc(d.peminjam)} meminjam <strong>${esc(d.nama_alat)}</strong> (${esc(d.jumlah)} unit, stok tersedia: ${esc(d.stok_tersedia)}).`;
      document.getElementById('scan-approve-modal').showModal();
      return;
    }

    const rejBtn = e.target.closest('[data-scan-reject]');
    if (rejBtn) {
      const d = JSON.parse(rejBtn.getAttribute('data-scan-reject') || '{}');
      document.getElementById('scan-reject-id').value = d.id_peminjaman || '';
      document.getElementById('scan-reject-note').value = '';
      document.getElementById('scan-reject-summary').innerHTML = `Tolak pengajuan <strong>#${esc(d.id_peminjaman)}</strong> oleh <strong>${esc(d.peminjam)}</strong> (${esc(d.nama_alat)}, ${esc(d.jumlah)} unit).`;
      document.getElementById('scan-reject-modal').showModal();
      return;
    }

    const retBtn = e.target.closest('[data-scan-return]');
    if (retBtn) {
      const d = JSON.parse(retBtn.getAttribute('data-scan-return') || '{}');
      document.getElementById('scan-return-id').value = d.id_peminjaman || '';
      document.getElementById('scan-ret-note').value = '';
      document.getElementById('scan-return-summary').innerHTML = `<strong>#${esc(d.id_peminjaman)}</strong> — ${esc(d.peminjam)} mengembalikan <strong>${esc(d.nama_alat)}</strong> (${esc(d.jumlah)} unit).`;
      const retModal = document.getElementById('scan-return-modal');
      retModal.showModal();
      refreshScanReturnPreview(d.id_peminjaman);
    }
  });

  const scanRetDate = document.getElementById('scan-ret-date');
  async function refreshScanReturnPreview(loanIdOverride) {
    const id = loanIdOverride || document.getElementById('scan-return-id').value;
    const tgl = scanRetDate ? scanRetDate.value : '';
    const box = document.getElementById('scan-ret-denda-box');
    if (!id || !tgl || !box) return;
    try {
      const res = await fetch(`${baseUrl}/api/hitung_denda.php?id_peminjaman=${encodeURIComponent(id)}&tgl_kembali=${encodeURIComponent(tgl)}`);
      const data = await res.json();
      if (data.ok) {
        box.className = `alert ${Number(data.hari_terlambat) > 0 ? 'alert-warning' : 'alert-success'}`;
        box.innerHTML = `<div>Rencana: <strong>${esc(data.tgl_kembali_rencana)}</strong> &bull; Terlambat: <strong>${esc(data.hari_terlambat)} hari</strong> &bull; Denda: <strong>${esc(data.denda_formatted)}</strong></div>`;
      }
    } catch (e) {}
  }
  if (scanRetDate) {
    scanRetDate.addEventListener('change', () => refreshScanReturnPreview());
  }

  /* ========================================================================
     KAMERA LIVE & IMAGE BARCODE DETECTOR
     ======================================================================== */
  const hasBarcodeDetector = 'BarcodeDetector' in window;
  let detector = null;
  if (hasBarcodeDetector) {
    try {
      detector = new window.BarcodeDetector({
        formats: ['code_39', 'code_128', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'qr_code'],
      });
    } catch (e) {
      detector = new window.BarcodeDetector();
    }
  }

  function setStatus(type, msg) {
    if (!cameraStatus) return;
    cameraStatus.hidden = false;
    cameraStatus.className = `alert alert-${type} mt-2`;
    cameraStatus.innerHTML = `<div>${msg}</div>`;
  }

  function stopCamera() {
    scanningLoopActive = false;
    if (mediaStream) {
      mediaStream.getTracks().forEach((t) => t.stop());
      mediaStream = null;
    }
    if (cameraVideo) cameraVideo.srcObject = null;
    if (cameraWrap) cameraWrap.hidden = true;
    if (cameraStartBtn) cameraStartBtn.hidden = false;
    if (cameraStopBtn) cameraStopBtn.hidden = true;
  }

  async function scanVideoFrame() {
    if (!scanningLoopActive || !detector || !cameraVideo) return;
    if (cameraVideo.readyState >= 2) {
      try {
        const codes = await detector.detect(cameraVideo);
        if (codes && codes.length > 0 && codes[0].rawValue) {
          const val = codes[0].rawValue.trim();
          const now = Date.now();
          if (val && (val !== lastScannedCode || now - lastScannedAt > 2500)) {
            lastScannedCode = val;
            lastScannedAt = now;
            playBeep();
            setStatus('success', `Barcode terbaca: <strong class="mono">${esc(val)}</strong>`);
            await lookupCode(val);
          }
        }
      } catch (e) {}
    }
    if (scanningLoopActive) {
      window.requestAnimationFrame(scanVideoFrame);
    }
  }

  if (cameraStartBtn) {
    cameraStartBtn.addEventListener('click', async () => {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        setStatus('warning', 'Browser atau konteks saat ini tidak mendukung akses kamera. Gunakan scanner USB atau input manual.');
        return;
      }
      if (!hasBarcodeDetector || !detector) {
        setStatus('warning', 'API <code>BarcodeDetector</code> belum tersedia di browser ini (didukung Chrome/Edge). Gunakan scanner USB atau ketik kode barcode secara manual.');
        return;
      }

      try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'environment' },
          audio: false,
        });
        cameraVideo.srcObject = mediaStream;
        await cameraVideo.play();
        cameraWrap.hidden = false;
        cameraStartBtn.hidden = true;
        cameraStopBtn.hidden = false;
        scanningLoopActive = true;
        setStatus('info', 'Kamera aktif. Arahkan barcode ke dalam kotak bidik.');
        window.requestAnimationFrame(scanVideoFrame);
      } catch (err) {
        stopCamera();
        setStatus('danger', 'Tidak dapat mengakses kamera. Pastikan izin kamera diberikan atau gunakan scanner USB / input manual.');
      }
    });
  }

  if (cameraStopBtn) {
    cameraStopBtn.addEventListener('click', () => {
      stopCamera();
      setStatus('info', 'Kamera dihentikan. Anda tetap dapat menggunakan scanner USB atau input manual.');
    });
  }

  if (imageInput) {
    imageInput.addEventListener('change', async () => {
      const file = imageInput.files && imageInput.files[0];
      imageInput.value = '';
      if (!file) return;
      if (!hasBarcodeDetector || !detector) {
        setStatus('warning', 'Dekode gambar memerlukan <code>BarcodeDetector</code> (Chrome/Edge). Ketik kode barcode secara manual pada kolom pencarian.');
        return;
      }
      try {
        const bitmap = await createImageBitmap(file);
        const codes = await detector.detect(bitmap);
        if (codes && codes.length > 0 && codes[0].rawValue) {
          const val = codes[0].rawValue.trim();
          playBeep();
          setStatus('success', `Barcode dari gambar terbaca: <strong class="mono">${esc(val)}</strong>`);
          await lookupCode(val);
        } else {
          setStatus('warning', 'Barcode tidak terdeteksi pada gambar yang dipilih.');
        }
      } catch (e) {
        setStatus('danger', 'Gagal membaca gambar barcode.');
      }
    });
  }

  window.addEventListener('beforeunload', stopCamera);

  if (clearResultBtn) {
    clearResultBtn.addEventListener('click', () => {
      if (resultContainer) resultContainer.hidden = true;
      clearResultBtn.hidden = true;
      resultBody.innerHTML = '';
      if (codeInput) {
        codeInput.value = '';
        codeInput.focus();
      }
    });
  }

  if (focusBtn && codeInput) {
    focusBtn.addEventListener('click', () => {
      if (scanPanel) scanPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      codeInput.focus();
      codeInput.select();
    });
  }

  if (window.location.hash === '#scanner-panel' && codeInput && codeInput.value.trim() === '') {
    codeInput.focus();
  }

  window.SimpatiScanner = { lookupCode };

  if (codeInput && codeInput.value.trim() !== '') {
    lookupCode(codeInput.value.trim());
  }
})();
