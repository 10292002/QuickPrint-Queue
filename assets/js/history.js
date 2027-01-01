(function () {
  const url = document.body.dataset.base + '/backend/api/history.php';
  const dialog = document.createElement('dialog');
  dialog.id = 'history-modal';
  dialog.className = 'popup';
  dialog.innerHTML = `<button class="popup-x" type="button" data-close aria-label="Close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
    <h2>Claimed History</h2>
    <div id="history-totals" class="history-totals"></div>
    <h3>Amount per month</h3><div id="history-bar"></div>
    <h3>Print type</h3><div id="history-pie"></div>
    <form id="price-form" class="price-form">
      <label>B&amp;W price per page<input type="number" name="price_bw" min="0.25" step="0.25" required></label>
      <label>Colored price per page<input type="number" name="price_color" min="0.25" step="0.25" required></label>
      <button class="btn btn-primary" type="submit">Save prices</button>
    </form>
    <h3>Daily report</h3>
    <div class="price-form"><input type="date" id="report-date" aria-label="Report date"><button class="btn btn-outline" type="button" id="report-print">Print report</button></div>
    <p id="report-summary"></p>
    <div class="report-scroll"><table class="report"><thead><tr><th>Queue</th><th>Name</th><th>File</th><th>Copies</th><th>Amount</th><th>Status</th></tr></thead><tbody id="report-rows"></tbody></table></div>`;
  document.body.append(dialog);
  const byId = (id) => document.getElementById(id);
  const form = byId('price-form');
  const money = (value) => '₱' + Number(value).toLocaleString('en-PH', { minimumFractionDigits: 2 });
  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');

  function bar(months) {
    const values = Array.from({ length: 12 }, (_, i) => Number(months.find((m) => Number(m.month) === i + 1)?.amount || 0));
    const max = Math.max(...values, 1);
    return `<svg class="chart" viewBox="0 0 360 140" role="img" aria-label="Monthly claimed amounts">${values.map((v, i) => {
      const h = (v / max) * 110;
      return `<rect class="slice-a" x="${i * 30 + 5}" y="${120 - h}" width="20" height="${h}" rx="3"><title>${money(v)}</title></rect><text x="${i * 30 + 15}" y="136">${'JFMAMJJASOND'[i]}</text>`;
    }).join('')}</svg>`;
  }

  function pie(colors) {
    const count = (type) => Number(colors.find((c) => c.print_color === type)?.jobs || 0);
    const bw = count('bw');
    const color = count('color');
    const total = bw + color;
    if (!total) return '<p class="field-hint">No claimed jobs yet.</p>';
    const share = (color / total) * 100;
    return `<svg class="pie" viewBox="0 0 32 32" role="img" aria-label="Print type share"><circle class="pie-base" cx="16" cy="16" r="8"/><circle class="pie-part" cx="16" cy="16" r="8" pathLength="100" stroke-dasharray="${share} 100"/></svg>
      <p><span class="key-a">Colored: ${color}</span> <span class="key-b">B&amp;W: ${bw}</span></p>`;
  }

  async function load() {
    byId('history-totals').innerHTML = '<div class="sk sk-line"></div><div class="sk sk-line"></div>';
    const data = await (await fetch(url + '?date=' + byId('report-date').value)).json();
    if (!data.ok) return;
    byId('report-date').value = data.date;
    byId('history-totals').innerHTML = data.totals.map((t) => `<div class="stat-card"><p class="stat-label">${t.label}</p><p class="stat-value">${Number(t.jobs)}</p><p>${money(t.amount)}</p></div>`).join('');
    byId('history-bar').innerHTML = bar(data.months);
    byId('history-pie').innerHTML = pie(data.colors);
    form.price_bw.value = Number(data.prices.price_bw) || '';
    form.price_color.value = Number(data.prices.price_color) || '';
    const sum = data.report.reduce((total, row) => total + Number(row.amount || 0), 0);
    byId('report-summary').textContent = `${data.date}: ${data.report.length} printed jobs, ${money(sum)} claimed`;
    byId('report-rows').innerHTML = data.report.map((r) => `<tr><td>${esc(r.queue_no)}</td><td>${esc(r.user_name)}</td><td>${esc(r.file_name)}</td><td>${Number(r.copies)}</td><td>${r.amount === null ? 'Not claimed' : money(r.amount)}</td><td>${esc(r.status)}</td></tr>`).join('') || '<tr><td colspan="6">No printed jobs on this date.</td></tr>';
  }

  document.addEventListener('click', (event) => {
    if (!event.target.closest('[data-history]')) return;
    dialog.showModal();
    load();
  });
  byId('report-date').addEventListener('change', load);
  byId('report-print').addEventListener('click', () => window.print());
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const response = await fetch(url, { method: 'POST', body: new FormData(form), headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf"]').content } });
    const result = await response.json();
    const box = byId('toast');
    box.textContent = result.ok ? 'Prices saved.' : result.error;
    dialog.append(box);
    box.classList.add('show');
    setTimeout(() => { box.classList.remove('show'); document.body.append(box); }, 2500);
  });
})();
