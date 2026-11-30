/**
 * Logika halaman Studio Cetak Label Unit Barang.
 * Menangani pemilih alat & jumlah unit unik, sinkronisasi otomatis ke DB saat Jml > unit DB,
 * pengaturan ukuran stiker + rangkap identik, serta pratinjau barcode Code 128 tajam untuk print.
 */
(function () {
  'use strict';

  const dataEl = document.getElementById('labelStudioData');
  const labelSheet = document.getElementById('labelSheet');
  if (!dataEl || !labelSheet) {
    return;
  }

  let payload = {};
  try {
    payload = JSON.parse(dataEl.textContent || '{}');
  } catch (e) {
    return;
  }

  const toolsMap = new Map();
  const toolsOrder = [];
  (payload.tools || []).forEach((t) => {
    const id = Number(t.id_alat);
    const toolObj = {
      id_alat: id,
      id_kategori: Number(t.id_kategori),
      kode_alat: String(t.kode_alat || ''),
      nama_alat: String(t.nama_alat || ''),
      nama_kategori: String(t.nama_kategori || ''),
      units: Array.isArray(t.units) ? t.units : [],
    };
    toolsMap.set(id, toolObj);
    toolsOrder.push(id);
  });

  const sizeSelect = document.getElementById('labelSizeSelect');
  const copiesInput = document.getElementById('labelCopiesInput');
  const toggleShowName = document.getElementById('toggleShowName');
  const toggleShowKode = document.getElementById('toggleShowKode');
  const toggleShowText = document.getElementById('toggleShowText');
  const btnSelectAll = document.getElementById('btnSelectAllTools');
  const btnReset = document.getElementById('btnResetTools');
  const searchInput = document.getElementById('toolSearchInput');
  const categoryFilter = document.getElementById('toolCategoryFilter');
  const syncBanner = document.getElementById('labelSyncBanner');
  const summaryEl = document.getElementById('labelPreviewSummary');
  const btnPrint = document.getElementById('btnPrintLabels');
  const filterEmptyEl = document.getElementById('labelFilterEmpty');
  const explicitBanner = document.getElementById('explicitUnitBanner');

  let explicitUnits = Array.isArray(payload.explicitUnits) ? payload.explicitUnits.slice() : [];
  let explicitMode = explicitUnits.length > 0;
  const syncTimers = new Map();
  const inFlightTools = new Set();

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function showToast(type, message) {
    const region = document.querySelector('.toast-region');
    if (!region || !message) {
      return;
    }
    const toast = document.createElement('div');
    toast.className = `toast toast-${type || 'info'}`;
    toast.setAttribute('role', 'status');
    toast.textContent = message;
    region.appendChild(toast);
    window.setTimeout(() => {
      toast.remove();
    }, 3800);
  }

  function setSyncBanner(message, tone) {
    if (!syncBanner) return;
    syncBanner.textContent = message || '';
    if (tone === 'error') {
      syncBanner.style.color = '#B91C1C';
    } else if (tone === 'success') {
      syncBanner.style.color = '#0F766E';
    } else {
      syncBanner.style.color = '';
    }
  }

  function getRowEl(idAlat) {
    return document.querySelector(`.label-tool-row[data-id-alat="${idAlat}"]`);
  }

  function getCheckboxEl(idAlat) {
    return document.getElementById(`check-tool-${idAlat}`);
  }

  function getQtyInputEl(idAlat) {
    return document.getElementById(`qty-tool-${idAlat}`);
  }

  function clampInt(raw, min, max, fallback) {
    const parsed = parseInt(String(raw ?? ''), 10);
    if (!Number.isFinite(parsed)) return fallback;
    return Math.min(max, Math.max(min, parsed));
  }

  function exitExplicitModeIfActive() {
    if (!explicitMode) return;
    explicitMode = false;
    explicitUnits = [];
    if (explicitBanner) {
      explicitBanner.style.display = 'none';
    }
  }

  function getBarHeightForSize(sizeKey) {
    switch (sizeKey) {
      case '40x25':
        return 30;
      case '70x40':
        return 50;
      case '58mm':
      case '50x30':
      default:
        return 38;
    }
  }

  function updateRowVisualState(idAlat) {
    const row = getRowEl(idAlat);
    const cb = getCheckboxEl(idAlat);
    const tool = toolsMap.get(idAlat);
    if (!row || !tool) return;

    row.classList.toggle('is-checked', Boolean(cb && cb.checked));
    row.classList.toggle('is-syncing', inFlightTools.has(idAlat));

    const countEl = row.querySelector('[data-db-count]');
    if (countEl) {
      const dbCount = tool.units.length;
      countEl.textContent = `${dbCount} unit di DB`;
      countEl.classList.toggle('is-empty', dbCount === 0);
    }
  }

  async function syncToolUnitsToTarget(idAlat, targetQty) {
    const tool = toolsMap.get(idAlat);
    if (!tool) return false;

    const cleanTarget = clampInt(targetQty, 1, 200, 1);
    if (cleanTarget <= tool.units.length) {
      return true;
    }

    const row = getRowEl(idAlat);
    inFlightTools.add(idAlat);
    if (row) row.classList.add('is-syncing');
    setSyncBanner(`Menambahkan unit baru untuk ${tool.nama_alat}...`, 'info');

    try {
      const csrfToken = document.body.dataset.csrf || '';
      const response = await fetch(payload.syncEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
          id_alat: idAlat,
          target_qty: cleanTarget,
          csrf_token: csrfToken,
        }),
      });

      const result = await response.json().catch(() => ({ ok: false, message: 'Respons server tidak valid.' }));
      if (!response.ok || !result.ok) {
        const errMsg = result.message || 'Gagal membuat unit baru di database.';
        setSyncBanner(errMsg, 'error');
        showToast('danger', errMsg);
        return false;
      }

      tool.units = Array.isArray(result.units) ? result.units : tool.units;
      updateRowVisualState(idAlat);
      if (result.created_count > 0) {
        setSyncBanner(result.message || `${result.created_count} unit baru disimpan ke DB.`, 'success');
        showToast('success', result.message);
      } else {
        setSyncBanner('', 'info');
      }
      renderPreview();
      return true;
    } catch (err) {
      const msg = 'Koneksi gagal saat menyinkronkan unit alat ke database.';
      setSyncBanner(msg, 'error');
      showToast('danger', msg);
      return false;
    } finally {
      inFlightTools.delete(idAlat);
      if (row) row.classList.remove('is-syncing');
    }
  }

  function scheduleToolSync(idAlat, rawQty, immediate) {
    const existingTimer = syncTimers.get(idAlat);
    if (existingTimer) {
      window.clearTimeout(existingTimer);
      syncTimers.delete(idAlat);
    }

    const tool = toolsMap.get(idAlat);
    if (!tool) return;
    const cleanTarget = clampInt(rawQty, 1, 200, 1);

    if (cleanTarget <= tool.units.length) {
      renderPreview();
      return;
    }

    if (immediate) {
      void syncToolUnitsToTarget(idAlat, cleanTarget);
      return;
    }

    const timerId = window.setTimeout(() => {
      syncTimers.delete(idAlat);
      void syncToolUnitsToTarget(idAlat, cleanTarget);
    }, 450);
    syncTimers.set(idAlat, timerId);
  }

  function collectUnitsForPreview() {
    if (explicitMode && explicitUnits.length > 0) {
      return explicitUnits.slice();
    }

    const selectedUnits = [];
    toolsOrder.forEach((idAlat) => {
      const cb = getCheckboxEl(idAlat);
      if (!cb || !cb.checked) return;

      const tool = toolsMap.get(idAlat);
      if (!tool || tool.units.length === 0) return;

      const qtyInput = getQtyInputEl(idAlat);
      const wanted = clampInt(qtyInput ? qtyInput.value : 1, 1, 200, 1);
      const sliceCount = Math.min(wanted, tool.units.length);
      for (let i = 0; i < sliceCount; i++) {
        selectedUnits.push(tool.units[i]);
      }
    });

    return selectedUnits;
  }

  function renderPreview() {
    const sizeKey = (sizeSelect && sizeSelect.value) || payload.defaultSize || '50x30';
    const copies = clampInt(copiesInput ? copiesInput.value : 1, 1, 20, 1);
    const showName = !toggleShowName || toggleShowName.checked;
    const showKode = !toggleShowKode || toggleShowKode.checked;
    const showText = !toggleShowText || toggleShowText.checked;

    labelSheet.setAttribute('data-size', sizeKey);

    const uniqueUnits = collectUnitsForPreview();
    if (uniqueUnits.length === 0) {
      labelSheet.innerHTML = '<div class="empty-state" style="width:100%;">Pilih minimal satu alat dan tentukan jumlah unit pada daftar di samping untuk melihat pratinjau label.</div>';
      if (summaryEl) {
        summaryEl.textContent = 'Belum ada unit dipilih.';
      }
      if (btnPrint) {
        btnPrint.disabled = true;
      }
      return;
    }

    const totalLabels = uniqueUnits.length * copies;
    const sizeInfo = (payload.sizes && payload.sizes[sizeKey]) || null;
    const sizeTitle = sizeInfo ? sizeInfo.label.split('(')[0].trim() : sizeKey;

    if (summaryEl) {
      summaryEl.textContent = copies > 1
        ? `${uniqueUnits.length} kode unik \u2022 ${totalLabels} total label (\u00d7${copies} rangkap) \u2022 ${sizeTitle}`
        : `${uniqueUnits.length} kode unik \u2022 ${totalLabels} label siap cetak \u2022 ${sizeTitle}`;
    }
    if (btnPrint) {
      btnPrint.disabled = false;
    }

    const barHeight = getBarHeightForSize(sizeKey);
    const barcodeApi = window.SimpatiBarcode;
    const cardsHtml = [];

    uniqueUnits.forEach((unit) => {
      const svg = barcodeApi && typeof barcodeApi.renderBarcodeSvg === 'function'
        ? barcodeApi.renderBarcodeSvg(unit.barcode, barHeight, {
            responsive: true,
            padY: 3,
            quietZone: 10,
            moduleWidth: 2,
          })
        : '';

      const topParts = [];
      if (showKode && unit.kode_alat) {
        topParts.push(`<span class="label-card-kode">${escapeHtml(unit.kode_alat)}</span>`);
      }
      if (showName && unit.nama_alat) {
        topParts.push(`<span class="label-card-name">${escapeHtml(unit.nama_alat)}</span>`);
      }

      const cardMarkup = `
        <article class="label-card" data-size="${escapeHtml(sizeKey)}">
          ${topParts.length > 0 ? `<div class="label-card-top">${topParts.join('')}</div>` : ''}
          <div class="label-card-barcode">${svg}</div>
          ${showText ? `<div class="label-card-text">${escapeHtml(unit.barcode)}</div>` : ''}
        </article>`;

      for (let c = 0; c < copies; c++) {
        cardsHtml.push(cardMarkup);
      }
    });

    labelSheet.innerHTML = cardsHtml.join('');
  }

  function applyToolFilters() {
    const q = (searchInput ? searchInput.value : '').trim().toLowerCase();
    const catId = (categoryFilter ? categoryFilter.value : '').trim();
    let visibleCount = 0;

    toolsOrder.forEach((idAlat) => {
      const row = getRowEl(idAlat);
      if (!row) return;
      const haystack = row.dataset.search || '';
      const rowCat = row.dataset.categoryId || '';
      const matchesQ = q === '' || haystack.includes(q);
      const matchesCat = catId === '' || rowCat === catId;
      const visible = matchesQ && matchesCat;
      row.style.display = visible ? '' : 'none';
      if (visible) visibleCount++;
    });

    if (filterEmptyEl) {
      filterEmptyEl.style.display = visibleCount === 0 ? '' : 'none';
    }
  }

  // Event listeners pada kontrol kiri
  toolsOrder.forEach((idAlat) => {
    const cb = getCheckboxEl(idAlat);
    const qtyInput = getQtyInputEl(idAlat);

    if (cb) {
      cb.addEventListener('change', () => {
        exitExplicitModeIfActive();
        updateRowVisualState(idAlat);

        if (cb.checked) {
          const wanted = clampInt(qtyInput ? qtyInput.value : 1, 1, 200, 1);
          const tool = toolsMap.get(idAlat);
          if (tool && wanted > tool.units.length) {
            void syncToolUnitsToTarget(idAlat, wanted);
            return;
          }
        }
        renderPreview();
      });
    }

    if (qtyInput) {
      qtyInput.addEventListener('input', () => {
        exitExplicitModeIfActive();
        if (cb && !cb.checked) {
          cb.checked = true;
          updateRowVisualState(idAlat);
        }
        scheduleToolSync(idAlat, qtyInput.value, false);
      });

      qtyInput.addEventListener('change', () => {
        exitExplicitModeIfActive();
        const normalized = clampInt(qtyInput.value, 1, 200, 1);
        qtyInput.value = String(normalized);
        if (cb && !cb.checked) {
          cb.checked = true;
          updateRowVisualState(idAlat);
        }
        scheduleToolSync(idAlat, normalized, true);
      });
    }
  });

  if (btnSelectAll) {
    btnSelectAll.addEventListener('click', () => {
      exitExplicitModeIfActive();
      toolsOrder.forEach((idAlat) => {
        const row = getRowEl(idAlat);
        const cb = getCheckboxEl(idAlat);
        const tool = toolsMap.get(idAlat);
        if (!row || row.style.display === 'none' || !cb) return;
        // Centang alat yang terlihat; sinkronkan unit bila alat masih 0 unit di DB
        cb.checked = true;
        updateRowVisualState(idAlat);
        if (tool && tool.units.length === 0) {
          const qtyInput = getQtyInputEl(idAlat);
          void syncToolUnitsToTarget(idAlat, clampInt(qtyInput ? qtyInput.value : 1, 1, 200, 1));
        }
      });
      renderPreview();
    });
  }

  if (btnReset) {
    btnReset.addEventListener('click', () => {
      exitExplicitModeIfActive();
      toolsOrder.forEach((idAlat) => {
        const cb = getCheckboxEl(idAlat);
        const qtyInput = getQtyInputEl(idAlat);
        const tool = toolsMap.get(idAlat);
        if (cb) cb.checked = false;
        if (qtyInput && tool) {
          qtyInput.value = String(Math.max(1, tool.units.length));
        }
        updateRowVisualState(idAlat);
      });
      setSyncBanner('', 'info');
      renderPreview();
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', applyToolFilters);
  }
  if (categoryFilter) {
    categoryFilter.addEventListener('change', applyToolFilters);
  }

  [sizeSelect, toggleShowName, toggleShowKode, toggleShowText].forEach((el) => {
    if (el) {
      el.addEventListener('change', renderPreview);
    }
  });

  if (copiesInput) {
    copiesInput.addEventListener('input', renderPreview);
    copiesInput.addEventListener('change', () => {
      copiesInput.value = String(clampInt(copiesInput.value, 1, 20, 1));
      renderPreview();
    });
  }

  if (btnPrint) {
    btnPrint.addEventListener('click', () => {
      window.print();
    });
  }

  renderPreview();
})();
