/**
 * Generator barcode SVG Code 128 (Auto B/C) offline 100% tanpa dependensi eksternal.
 * Mendukung pencetakan tajam (crispEdges) untuk label aset unit maupun kode transaksi.
 */
(function () {
  'use strict';

  // Pola ISO/IEC 15417 Code 128 (nilai 0..105 memiliki 6 modul bar/space jumlah 11; 106 = STOP jumlah 13)
  const CODE128_PATTERNS = [
    '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312',
    '132212', '221213', '221312', '231212', '112232', '122132', '122231', '113222',
    '123122', '123221', '223211', '221132', '221231', '213212', '223112', '312131',
    '311222', '321122', '321221', '312212', '322112', '322211', '212123', '212321',
    '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
    '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121',
    '313121', '211331', '231131', '213113', '213311', '213131', '311123', '311321',
    '331121', '312113', '312311', '332111', '314111', '221411', '431111', '111224',
    '111422', '121124', '121421', '141122', '141221', '112214', '112412', '122114',
    '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
    '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112',
    '421211', '212141', '214121', '412121', '111143', '111341', '131141', '114113',
    '114311', '411113', '411311', '113141', '114131', '311141', '411131',
    '211412', // 103: START A
    '211214', // 104: START B
    '211232', // 105: START C
    '2331112' // 106: STOP
  ];

  const CODE_C_SWITCH = 99;
  const CODE_B_SWITCH = 100;
  const START_B = 104;
  const START_C = 105;
  const STOP_CODE = 106;

  function sanitizeText(raw) {
    const str = String(raw ?? '').trim() || 'ALT-000';
    let out = '';
    for (let i = 0; i < str.length; i++) {
      const code = str.charCodeAt(i);
      out += (code >= 32 && code <= 126) ? str[i] : '-';
    }
    return out || 'ALT-000';
  }

  function countLeadingDigits(str, index) {
    let count = 0;
    while (index + count < str.length) {
      const c = str.charCodeAt(index + count);
      if (c < 48 || c > 57) break;
      count++;
    }
    return count;
  }

  function encodeCode128(rawText) {
    const text = sanitizeText(rawText);
    const values = [];
    let i = 0;
    let mode = 'B';

    if (countLeadingDigits(text, 0) >= 4 || (text.length === 2 && countLeadingDigits(text, 0) === 2)) {
      values.push(START_C);
      mode = 'C';
    } else {
      values.push(START_B);
    }

    while (i < text.length) {
      if (mode === 'C') {
        const digits = countLeadingDigits(text, i);
        if (digits >= 2) {
          values.push(parseInt(text.slice(i, i + 2), 10));
          i += 2;
          continue;
        }
        values.push(CODE_B_SWITCH);
        mode = 'B';
      } else {
        const digits = countLeadingDigits(text, i);
        if (digits >= 4) {
          values.push(CODE_C_SWITCH);
          mode = 'C';
          continue;
        }
        values.push(text.charCodeAt(i) - 32);
        i += 1;
      }
    }

    let checksum = values[0];
    for (let idx = 1; idx < values.length; idx++) {
      checksum += values[idx] * idx;
    }
    values.push(checksum % 103);
    values.push(STOP_CODE);

    return { text, values };
  }

  function escapeAttr(val) {
    if (window.SimpatiUI && typeof window.SimpatiUI.escapeHtml === 'function') {
      return window.SimpatiUI.escapeHtml(val);
    }
    return String(val)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  function renderBarcodeSvg(codeText, height = 52, options = {}) {
    const { text, values } = encodeCode128(codeText);
    const moduleW = Number(options.moduleWidth) > 0 ? Number(options.moduleWidth) : 2;
    const quietModules = Number.isFinite(Number(options.quietZone)) ? Math.max(4, Number(options.quietZone)) : 10;
    const padY = Number.isFinite(Number(options.padY)) ? Math.max(0, Number(options.padY)) : 4;
    const barHeight = Number(height) > 0 ? Number(height) : 52;
    const maxWidth = options.responsive ? null : (Number(options.maxWidth) > 0 ? Number(options.maxWidth) : 280);

    let x = quietModules * moduleW;
    const bars = [];

    for (let idx = 0; idx < values.length; idx++) {
      const pattern = CODE128_PATTERNS[values[idx]];
      for (let j = 0; j < pattern.length; j++) {
        const w = parseInt(pattern[j], 10) * moduleW;
        if (j % 2 === 0) {
          bars.push(`<rect x="${x}" y="${padY}" width="${w}" height="${barHeight}" fill="#171717"/>`);
        }
        x += w;
      }
    }

    const totalW = x + quietModules * moduleW;
    const totalH = barHeight + padY * 2;
    const widthAttr = options.responsive
      ? 'width="100%"'
      : `width="${Math.min(maxWidth, totalW)}"`;
    const heightAttr = options.responsive
      ? ''
      : `height="${totalH}"`;

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${totalW} ${totalH}" ${widthAttr} ${heightAttr} shape-rendering="crispEdges" preserveAspectRatio="xMidYMid meet" role="img" aria-label="Barcode Code 128 ${escapeAttr(text)}"><rect x="0" y="0" width="${totalW}" height="${totalH}" fill="#ffffff"/>${bars.join('')}</svg>`;
  }

  window.SimpatiBarcode = { renderBarcodeSvg, encodeCode128, CODE128_PATTERNS };
})();
