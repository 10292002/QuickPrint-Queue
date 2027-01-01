(function () {
  const base = document.body.dataset.base;
  const csrf = document.querySelector('meta[name="csrf"]').content;
  const byId = (id) => document.getElementById(id);
  const board = byId('queue-board');
  const search = byId('job-search');
  const next = { queued: 'Start printing', printing: 'Mark ready', ready: 'Complete pickup' };
  let data = { jobs: [], stats: {}, payments: [] };
  let last = '';

  const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => '&#' + c.charCodeAt(0) + ';');
  const button = (style, action, key, label, off) => `<button type="button" class="btn ${style}" data-action="${action}" data-key="${esc(key)}"${off ? ' disabled' : ''}>${label}</button>`;

  function card(job) {
    const date = new Date(job.created_at.replace(' ', 'T'));
    const rows = [
      ['Full name', job.name],
      ['File name', job.file_name],
      ['CPF (Copy per file)', job.copies],
      ['Size', `${job.paper_size}, ${job.print_color === 'color' ? 'Colored' : 'B&W'}, ${job.sides}-sided`],
      ['Date', date.toLocaleDateString()],
      ['Time', date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' })],
      ['Note', job.notes || 'None']
    ].map(([label, value]) => `<dt>${label}:</dt><dd>${esc(value)}</dd>`).join('');
    const badge = job.held ? '<strong class="pay-needed">PAYMENT NEEDED</strong>' : `<span class="status-pill status-${job.status}">${job.status}</span>`;
    return `<article class="board-card" data-status="${job.status}">
      <header class="job-top"><h3 class="job-queue">${esc(job.queue_no)}</h3>${badge}</header>
      <dl class="job-info">${rows}</dl>
      <div class="card-actions">
        <a class="btn btn-outline" href="${base}/staff/download.php?id=${Number(job.id)}"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg>Download</a>
        ${button('btn-primary', 'advance', job.id, next[job.status], job.held)}
        ${job.status !== 'ready' ? button('btn-danger', 'cancel', job.id, 'Cancel') : ''}
        ${job.held ? button('btn-success', 'counter', job.id, 'Paid at counter') : ''}
      </div>
    </article>`;
  }

  function renderJobs() {
    const term = search.value.trim().toLowerCase();
    const jobs = data.jobs.filter((job) => `${job.queue_no} ${job.name} ${job.file_name}`.toLowerCase().includes(term));
    const html = jobs.map(card).join('');
    if (html !== last || !html) board.innerHTML = last = html;
    byId('queue-empty').classList.toggle('hidden', jobs.length > 0);
  }

  async function load() {
    try {
      const result = await (await fetch(base + '/backend/api/board.php')).json();
      if (!result.ok) return;
      data = result;
      renderJobs();
      byId('queue-stats').innerHTML = Object.entries(data.stats).map(([label, value]) => `<div class="stat-card"><p class="stat-value">${value}</p><p class="stat-label">${label}</p></div>`).join('');
      byId('pay-list').innerHTML = data.payments.map((p) => `<li class="pay-item">
        <strong>${esc(p.name)}</strong>
        <span>Ref: ${esc(p.ref)}</span>
        <span>Queue: ${esc(p.queues)}</span>
        <span>Copies: ${Number(p.copies)}</span>
        <div class="card-actions">${button('btn-success', 'verify', p.ref, 'Verify')}${button('btn-danger', 'reject', p.ref, 'Reject')}</div>
      </li>`).join('') || '<li class="field-hint">No references waiting.</li>';
    } catch (error) {
      toast('Connection lost. Retrying.');
    }
  }

  function toast(message) {
    const box = byId('toast');
    box.textContent = message;
    box.classList.add('show');
    setTimeout(() => box.classList.remove('show'), 3000);
  }

  async function send(url, fields) {
    const body = new FormData();
    Object.entries(fields).forEach(([key, value]) => body.append(key, value));
    try {
      const result = await (await fetch(base + url, { method: 'POST', body, headers: { 'X-CSRF-Token': csrf } })).json();
      toast(result.ok ? 'Saved.' : 'Action failed: ' + result.error);
      load();
    } catch (error) {
      toast('Network error.');
    }
  }

  document.addEventListener('click', (event) => {
    const el = event.target.closest('[data-action]');
    if (!el) return;
    const { action, key } = el.dataset;
    if (action === 'cancel' && !confirm('Cancel this print job?')) return;
    if (action === 'counter' && !confirm('Confirm payment received at the counter?')) return;
    if (action === 'advance' && data.jobs.find((job) => String(job.id) === key)?.status === 'ready') {
      const pages = prompt('Number of pages per copy:');
      if (pages) send('/backend/api/board.php', { action: 'claim', job_id: key, pages });
      return;
    }
    if (action === 'advance' || action === 'cancel') send('/backend/api/jobs.php', { action, job_id: key });
    else send('/backend/api/board.php', { action, ref: key, job_id: key });
  });

  byId('limit-form').addEventListener('submit', (event) => {
    event.preventDefault();
    send('/backend/api/board.php', { action: 'limit', limit: byId('limit').value });
  });
  search.addEventListener('input', renderJobs);
  load();
  setInterval(load, 5000);
})();
