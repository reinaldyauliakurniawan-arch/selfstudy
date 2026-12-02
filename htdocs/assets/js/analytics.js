/* Progress: trend chart (Chart.js) with Normal/TOEFL tabs + table for screen readers; sortable tables. */
(function () {
  'use strict';
  const css = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim();

  const box = document.getElementById('trend');
  if (box && window.Chart) {
    const data = JSON.parse(box.dataset.trend);
    const L = JSON.parse(box.dataset.lang);
    const canvas = document.getElementById('trend-chart');
    const empty = document.getElementById('trend-empty');
    const tbody = document.querySelector('#trend-table tbody');
    const panel = document.getElementById('trend-panel');
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let chart = null;
    Chart.defaults.font.family = css('--font');
    Chart.defaults.color = css('--muted');

    function draw(series) {
      const pts = data[series];
      const range = series === 'toefl' ? [310, 677] : [0, 100];
      tbody.innerHTML = '';
      pts.forEach((p) => {
        const tr = tbody.insertRow();
        tr.insertCell().textContent = p.date;
        tr.insertCell().textContent = p.title;
        const td = tr.insertCell();
        td.className = 'num';
        td.textContent = p.score;
      });
      if (chart) { chart.destroy(); chart = null; }
      const enough = pts.length >= 2;
      canvas.parentElement.hidden = !enough;
      empty.hidden = enough;
      if (!enough) return;
      chart = new Chart(canvas, {
        type: 'line',
        data: {
          labels: pts.map((p) => p.date),
          datasets: [{
            label: L['progress.score'],
            data: pts.map((p) => p.score),
            borderColor: css('--brand-green'),
            backgroundColor: css('--brand-green'),
            pointRadius: 4,
            pointHoverRadius: 6,
            borderWidth: 2.5,
            tension: 0.2,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: reduce ? false : { duration: 300 },
          scales: {
            y: { min: range[0], max: range[1], grid: { color: css('--border') }, ticks: { precision: 0 } },
            x: { grid: { display: false } },
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: css('--ink'),
              callbacks: {
                title: (items) => pts[items[0].dataIndex].title,
                label: (item) => pts[item.dataIndex].date + ' · ' + L['progress.score'] + ': ' + item.parsed.y,
              },
            },
          },
        },
      });
    }

    box.querySelectorAll('[data-series]').forEach((tab) => tab.addEventListener('click', () => {
      box.querySelectorAll('[data-series]').forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
      panel.setAttribute('aria-labelledby', tab.id);
      draw(tab.dataset.series);
    }));
    draw('normal');
  }

  // Sortable tables: <table data-sortable> with <button class="sort" data-col data-type="num|text">
  document.querySelectorAll('table[data-sortable]').forEach((table) => {
    table.querySelectorAll('button.sort').forEach((btn) => {
      btn.addEventListener('click', () => {
        const col = +btn.dataset.col;
        const th = btn.closest('th');
        const asc = th.getAttribute('aria-sort') !== 'ascending';
        table.querySelectorAll('th[aria-sort]').forEach((x) => x.removeAttribute('aria-sort'));
        th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
        const rows = [...table.tBodies[0].rows];
        const val = (tr) => tr.cells[col].dataset.sort ?? tr.cells[col].textContent.trim();
        rows.sort((a, b) => {
          let x = val(a);
          let y = val(b);
          if (btn.dataset.type === 'num') { x = x === '' ? -Infinity : +x; y = y === '' ? -Infinity : +y; return asc ? x - y : y - x; }
          return asc ? x.localeCompare(y) : y.localeCompare(x);
        });
        rows.forEach((r) => table.tBodies[0].appendChild(r));
      });
    });
  });
})();
