/**
 * Engine grafik SVG Modern SaaS (tanpa dependensi eksternal).
 * Palet harmonis: Teal (#087F78), Accent Yellow (#FFD34E), Success (#2EAD79), Danger (#E05B5B).
 */
(function () {
  'use strict';

  const tooltip = document.createElement('div');
  tooltip.className = 'chart-tooltip';
  tooltip.setAttribute('role', 'status');
  tooltip.setAttribute('aria-hidden', 'true');
  document.body.appendChild(tooltip);

  function showTooltip(evt, html) {
    tooltip.innerHTML = html;
    tooltip.classList.add('is-visible');
    const pad = 12;
    const x = Math.min(window.innerWidth - tooltip.offsetWidth - pad, evt.clientX + pad);
    const y = Math.max(pad, evt.clientY - tooltip.offsetHeight - 10);
    tooltip.style.left = `${x}px`;
    tooltip.style.top = `${y}px`;
  }

  function hideTooltip() {
    tooltip.classList.remove('is-visible');
  }

  function renderPeriodBarChart(container, data) {
    if (!container || !data || !Array.isArray(data.labels)) return;
    const labels = data.labels;
    const pinjam = data.peminjaman || [];
    const kembali = data.pengembalian || [];

    const maxVal = Math.max(1, ...pinjam, ...kembali);
    const steps = 4;
    const yMax = Math.ceil(maxVal / steps) * steps;

    const W = 680;
    const H = 260;
    const padL = 38;
    const padR = 16;
    const padT = 18;
    const padB = 34;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;
    const count = labels.length || 1;
    const groupW = plotW / count;
    const barW = Math.max(6, Math.min(20, groupW * 0.34));
    const gap = Math.max(3, barW * 0.24);

    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
    svg.setAttribute('width', '100%');
    svg.setAttribute('height', '260');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', 'Grafik jumlah peminjaman dan pengembalian berdasarkan periode');

    for (let i = 0; i <= steps; i++) {
      const val = Math.round((yMax / steps) * i);
      const y = padT + plotH - (plotH * i) / steps;

      const line = document.createElementNS(svgNS, 'line');
      line.setAttribute('x1', padL);
      line.setAttribute('x2', W - padR);
      line.setAttribute('y1', y);
      line.setAttribute('y2', y);
      line.setAttribute('stroke', i === 0 ? '#DCE3DD' : '#E9EEEA');
      line.setAttribute('stroke-width', '1.25');
      line.setAttribute('stroke-dasharray', i === 0 ? '' : '4 4');
      svg.appendChild(line);

      const txt = document.createElementNS(svgNS, 'text');
      txt.setAttribute('x', padL - 8);
      txt.setAttribute('y', y + 4);
      txt.setAttribute('text-anchor', 'end');
      txt.setAttribute('font-size', '11');
      txt.setAttribute('font-family', 'Plus Jakarta Sans, Inter, sans-serif');
      txt.setAttribute('font-weight', '600');
      txt.setAttribute('fill', '#667373');
      txt.textContent = val;
      svg.appendChild(txt);
    }

    const labelEvery = count > 16 ? Math.ceil(count / 8) : 1;

    labels.forEach((lbl, idx) => {
      const pVal = Number(pinjam[idx] || 0);
      const kVal = Number(kembali[idx] || 0);
      const cx = padL + idx * groupW + groupW / 2;

      const pH = (pVal / yMax) * plotH;
      const kH = (kVal / yMax) * plotH;

      const rectP = document.createElementNS(svgNS, 'rect');
      rectP.setAttribute('x', (cx - barW - gap / 2).toFixed(1));
      rectP.setAttribute('y', (padT + plotH - Math.max(pVal > 0 ? 4 : 0, pH)).toFixed(1));
      rectP.setAttribute('width', barW.toFixed(1));
      rectP.setAttribute('height', Math.max(pVal > 0 ? 4 : 0, pH).toFixed(1));
      rectP.setAttribute('rx', '5');
      rectP.setAttribute('fill', '#087F78');
      rectP.style.cursor = 'pointer';

      const rectK = document.createElementNS(svgNS, 'rect');
      rectK.setAttribute('x', (cx + gap / 2).toFixed(1));
      rectK.setAttribute('y', (padT + plotH - Math.max(kVal > 0 ? 4 : 0, kH)).toFixed(1));
      rectK.setAttribute('width', barW.toFixed(1));
      rectK.setAttribute('height', Math.max(kVal > 0 ? 4 : 0, kH).toFixed(1));
      rectK.setAttribute('rx', '5');
      rectK.setAttribute('fill', '#FFD34E');
      rectK.style.cursor = 'pointer';

      const escLbl = window.SimpatiUI ? window.SimpatiUI.escapeHtml(lbl) : lbl;
      const tipHtml = `<strong>${escLbl}</strong><br>Peminjaman: <b>${pVal}</b><br>Pengembalian: <b>${kVal}</b>`;
      [rectP, rectK].forEach((r) => {
        r.addEventListener('mousemove', (evt) => showTooltip(evt, tipHtml));
        r.addEventListener('mouseleave', hideTooltip);
      });

      svg.appendChild(rectP);
      svg.appendChild(rectK);

      if (idx % labelEvery === 0 || idx === count - 1) {
        const xl = document.createElementNS(svgNS, 'text');
        xl.setAttribute('x', cx.toFixed(1));
        xl.setAttribute('y', H - 10);
        xl.setAttribute('text-anchor', 'middle');
        xl.setAttribute('font-size', '11');
        xl.setAttribute('font-family', 'Plus Jakarta Sans, Inter, sans-serif');
        xl.setAttribute('font-weight', '600');
        xl.setAttribute('fill', '#667373');
        xl.textContent = lbl;
        svg.appendChild(xl);
      }
    });

    container.innerHTML = '';
    container.appendChild(svg);
  }

  function renderStatusDonutChart(container, statusMap) {
    if (!container || !statusMap) return;
    const segments = [
      { key: 'menunggu', label: 'Menunggu', color: '#FFD34E', count: Number(statusMap.menunggu || 0) },
      { key: 'disetujui', label: 'Disetujui', color: '#087F78', count: Number(statusMap.disetujui || 0) },
      { key: 'dikembalikan', label: 'Dikembalikan', color: '#2EAD79', count: Number(statusMap.dikembalikan || 0) },
      { key: 'ditolak', label: 'Ditolak', color: '#E05B5B', count: Number(statusMap.ditolak || 0) },
    ];
    const total = segments.reduce((acc, s) => acc + s.count, 0);

    const size = 194;
    const cx = size / 2;
    const cy = size / 2;
    const radius = 69;
    const strokeW = 24;
    const circumference = 2 * Math.PI * radius;

    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', `0 0 ${size} ${size}`);
    svg.setAttribute('width', '194');
    svg.setAttribute('height', '194');
    svg.setAttribute('role', 'img');
    svg.setAttribute('aria-label', 'Distribusi status transaksi peminjaman');

    const bgTrack = document.createElementNS(svgNS, 'circle');
    bgTrack.setAttribute('cx', cx);
    bgTrack.setAttribute('cy', cy);
    bgTrack.setAttribute('r', radius);
    bgTrack.setAttribute('fill', 'none');
    bgTrack.setAttribute('stroke', '#EEF2EE');
    bgTrack.setAttribute('stroke-width', strokeW);
    svg.appendChild(bgTrack);

    let offsetAcc = 0;
    segments.forEach((seg) => {
      if (total === 0 || seg.count === 0) return;
      const frac = seg.count / total;
      const segLen = Math.max(0, frac * circumference - (total > seg.count ? 2 : 0));

      const arc = document.createElementNS(svgNS, 'circle');
      arc.setAttribute('cx', cx);
      arc.setAttribute('cy', cy);
      arc.setAttribute('r', radius);
      arc.setAttribute('fill', 'none');
      arc.setAttribute('stroke', seg.color);
      arc.setAttribute('stroke-width', strokeW);
      arc.setAttribute('stroke-linecap', 'round');
      arc.setAttribute('stroke-dasharray', `${segLen.toFixed(2)} ${circumference.toFixed(2)}`);
      arc.setAttribute('stroke-dashoffset', (-offsetAcc).toFixed(2));
      arc.setAttribute('transform', `rotate(-90 ${cx} ${cy})`);
      arc.style.cursor = 'pointer';

      const pct = Math.round(frac * 100);
      arc.addEventListener('mousemove', (evt) => {
        showTooltip(evt, `<strong>${seg.label}</strong>: ${seg.count} transaksi (${pct}%)`);
      });
      arc.addEventListener('mouseleave', hideTooltip);

      svg.appendChild(arc);
      offsetAcc += frac * circumference;
    });

    const centerNum = document.createElementNS(svgNS, 'text');
    centerNum.setAttribute('x', cx);
    centerNum.setAttribute('y', cy - 2);
    centerNum.setAttribute('text-anchor', 'middle');
    centerNum.setAttribute('font-size', '26');
    centerNum.setAttribute('font-family', 'Plus Jakarta Sans, Inter, sans-serif');
    centerNum.setAttribute('font-weight', '800');
    centerNum.setAttribute('fill', '#202B2C');
    centerNum.textContent = total;
    svg.appendChild(centerNum);

    const centerLabel = document.createElementNS(svgNS, 'text');
    centerLabel.setAttribute('x', cx);
    centerLabel.setAttribute('y', cy + 17);
    centerLabel.setAttribute('text-anchor', 'middle');
    centerLabel.setAttribute('font-size', '10.5');
    centerLabel.setAttribute('font-family', 'Plus Jakarta Sans, Inter, sans-serif');
    centerLabel.setAttribute('font-weight', '600');
    centerLabel.setAttribute('fill', '#667373');
    centerLabel.textContent = 'Transaksi';
    svg.appendChild(centerLabel);

    container.innerHTML = '';
    container.appendChild(svg);
  }

  window.SimpatiCharts = {
    renderPeriodBarChart,
    renderStatusDonutChart,
  };

  /* Auto-inisialisasi grafik dashboard & tombol switcher periode */
  const payloadEl = document.getElementById('dashboard-chart-payload');
  const barWrap = document.getElementById('period-chart-wrap');
  const donutWrap = document.getElementById('status-donut-wrap');
  const baseUrl = document.body.dataset.baseUrl || '';

  if (payloadEl) {
    try {
      const initialData = JSON.parse(payloadEl.textContent || '{}');
      if (barWrap && initialData.series) renderPeriodBarChart(barWrap, initialData.series);
      if (donutWrap && initialData.status_distribution) renderStatusDonutChart(donutWrap, initialData.status_distribution);
    } catch (e) {}
  }

  const periodBtns = Array.from(document.querySelectorAll('[data-period-btn]'));
  periodBtns.forEach((btn) => {
    btn.addEventListener('click', async () => {
      const p = btn.getAttribute('data-period-btn') || '7d';
      periodBtns.forEach((b) => {
        const active = b === btn;
        b.classList.toggle('btn-teal', active);
        b.classList.toggle('btn-outline', !active);
      });
      try {
        const res = await fetch(`${baseUrl}/api/dashboard_charts.php?period=${encodeURIComponent(p)}`, {
          headers: { Accept: 'application/json' },
        });
        const json = await res.json();
        if (json.ok) {
          if (barWrap && json.series) renderPeriodBarChart(barWrap, json.series);
          if (donutWrap && json.status_distribution) renderStatusDonutChart(donutWrap, json.status_distribution);
        }
      } catch (e) {}
    });
  });
})();
