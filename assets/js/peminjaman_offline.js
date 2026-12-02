(function () {
  'use strict';

  const form = document.getElementById('peminjaman-offline-form');
  const scanInput = document.getElementById('offline-barcode-input');
  const scanButton = document.getElementById('offline-scan-button');
  const scanFeedback = document.getElementById('offline-scan-feedback');
  const unitList = document.getElementById('offline-unit-list');
  const unitCount = document.getElementById('offline-unit-count');
  const submitButton = document.getElementById('offline-submit-button');

  if (!form || !scanInput || !scanButton || !scanFeedback || !unitList || !unitCount) return;

  const baseUrl = document.body.dataset.baseUrl || '';
  const esc = (value) => (window.SimpatiUI ? window.SimpatiUI.escapeHtml(value) : String(value ?? ''));
  const selectedUnits = new Map();
  let scanning = false;

  const showFeedback = (type, message) => {
    scanFeedback.className = `alert alert-${type} mt-2`;
    scanFeedback.textContent = message;
    scanFeedback.hidden = false;
  };

  const renderUnits = () => {
    unitCount.textContent = `${selectedUnits.size} unit`;
    unitList.innerHTML = selectedUnits.size
      ? Array.from(selectedUnits.values()).map((unit) => `
          <div class="unit-picker-item">
            <span class="mono fw-700">${esc(unit.barcode)}</span>
            <span>${esc(unit.kode_alat)} — ${esc(unit.nama_alat)}</span>
            <button type="button" class="btn btn-ghost btn-sm" data-remove-unit="${esc(unit.barcode)}" aria-label="Hapus unit ${esc(unit.barcode)}">
              ${esc('Hapus')}
            </button>
            <input type="hidden" name="unit_ids[]" value="${esc(unit.id_unit)}">
          </div>`
        ).join('')
      : '<p class="text-muted">Belum ada unit. Scan barcode untuk menambahkannya.</p>';
  };

  const scanUnit = async () => {
    const code = scanInput.value.trim();
    if (!code || scanning) return;

    const normalizedCode = code.toUpperCase();
    if (selectedUnits.has(normalizedCode)) {
      showFeedback('warning', `Barcode ${code} sudah dipilih.`);
      scanInput.select();
      return;
    }

    scanning = true;
    scanButton.disabled = true;
    scanInput.disabled = true;

    try {
      const response = await fetch(`${baseUrl}/api/scan_barcode.php?code=${encodeURIComponent(code)}`, {
        headers: { Accept: 'application/json' },
      });
      const payload = await response.json();
      if (!response.ok || !payload.ok) {
        showFeedback('danger', payload.message || 'Barcode tidak dapat dibaca.');
        return;
      }
      if (payload.match_type !== 'unit' || !payload.unit) {
        showFeedback('warning', 'Barcode tersebut bukan label unit fisik. Scan barcode unit, bukan kode jenis alat.');
        return;
      }

      const unit = payload.unit;
      if (unit.status_unit !== 'tersedia' || unit.kondisi_unit !== 'baik' || Number(unit.active_peminjaman_id || 0) > 0) {
        showFeedback('warning', `Unit ${unit.barcode} tidak tersedia atau kondisinya tidak baik.`);
        return;
      }

      const firstUnit = selectedUnits.values().next().value;
      if (firstUnit && Number(firstUnit.id_alat) !== Number(unit.id_alat)) {
        showFeedback('warning', 'Dalam satu transaksi, scan unit dari jenis alat yang sama. Selesaikan transaksi ini sebelum memilih alat lain.');
        return;
      }

      selectedUnits.set(normalizedCode, unit);
      renderUnits();
      showFeedback('success', `Unit ${unit.barcode} berhasil ditambahkan.`);
      scanInput.value = '';
    } catch (error) {
      showFeedback('danger', 'Gagal menghubungi layanan barcode. Periksa koneksi lalu coba lagi.');
    } finally {
      scanning = false;
      scanButton.disabled = false;
      scanInput.disabled = false;
      scanInput.focus();
    }
  };

  scanButton.addEventListener('click', scanUnit);
  scanInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
      event.preventDefault();
      scanUnit();
    }
  });

  unitList.addEventListener('click', (event) => {
    const button = event.target.closest('[data-remove-unit]');
    if (!button) return;
    selectedUnits.delete(button.getAttribute('data-remove-unit').toUpperCase());
    renderUnits();
    scanInput.focus();
  });

  form.addEventListener('submit', (event) => {
    if (selectedUnits.size === 0) {
      event.preventDefault();
      showFeedback('warning', 'Scan minimal satu barcode unit sebelum memproses peminjaman.');
      scanInput.focus();
      return;
    }
    if (submitButton) {
      submitButton.disabled = true;
      submitButton.querySelector('span').textContent = 'Memproses...';
    }
  });

  scanInput.focus();
})();
