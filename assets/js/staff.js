(function () {
  var base = document.body.getAttribute('data-base') || '';
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  var board = document.getElementById('board');
  var empty = document.getElementById('board-empty');
  var stats = document.getElementById('stats');

  var STATUS_LABEL = {
    queued: 'Queued',
    printing: 'Printing',
    ready: 'Ready',
    completed: 'Claimed',
    cancelled: 'Cancelled'
  };

  var NEXT_ACTION = {
    queued: { label: 'Start printing', className: 'btn-primary', next: 'printing' },
    printing: { label: 'Mark ready', className: 'btn-success', next: 'ready' },
    ready: { label: 'Complete pickup', className: 'btn-outline', next: 'completed' }
  };

  function esc(value) {
    var div = document.createElement('div');
    div.textContent = value == null ? '' : String(value);
    return div.innerHTML;
  }

  function formatDate(value) {
    if (!value) {
      return '';
    }
    var d = new Date(String(value).replace(' ', 'T'));
    if (isNaN(d.getTime())) {
      return '';
    }
    return d.toLocaleString(undefined, {
      month: 'short',
      day: 'numeric',
      hour: 'numeric',
      minute: '2-digit'
    });
  }

  function toast(message) {
    var el = document.getElementById('toast');
    if (!el) {
      return;
    }
    el.textContent = message;
    el.classList.add('show');
    setTimeout(function () {
      el.classList.remove('show');
    }, 3200);
  }

  function renderStats(data) {
    var items = [
      { label: 'Queued', value: data.queued },
      { label: 'Printing', value: data.printing },
      { label: 'Ready', value: data.ready },
      { label: 'Claimed today', value: data.completed }
    ];
    stats.innerHTML = items.map(function (item) {
      return '<div class="stat-card"><p class="stat-value">' + item.value + '</p><p class="stat-label">' + item.label + '</p></div>';
    }).join('');
  }

  function boardCard(job) {
    var action = NEXT_ACTION[job.status];
    var html = '<article class="board-card" data-status="' + esc(job.status) + '">';
    html += '<div class="job-top">';
    html += '<span class="job-queue">' + esc(job.queue_no) + '</span>';
    html += '<span class="status-pill status-' + esc(job.status) + '">' + STATUS_LABEL[job.status] + '</span>';
    html += '</div>';
    html += '<p class="job-file"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg>' + esc(job.file_name) + '</p>';
    html += '<p class="job-meta"><span>' + esc(job.copies) + ' copy/copies</span><span>' + esc(job.paper_size) + '</span><span>' + (job.print_color === 'color' ? 'Colored' : 'B&amp;W') + '</span><span>' + (job.sides === 'double' ? 'Double-sided' : 'Single-sided') + '</span></p>';
    if (job.notes) {
      html += '<p class="job-notes">&ldquo;' + esc(job.notes) + '&rdquo;</p>';
    }
    html += '<p class="job-est"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>Est. ready: ' + esc(formatDate(job.estimated_ready)) + '</p>';
    html += '<div class="job-actions mt-sm">';
    if (job.status !== 'completed') {
      html += '<a class="btn btn-outline" href="' + base + '/staff/download.php?id=' + Number(job.id) + '"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg>Download</a>';
    }
    if (action) {
      html += '<button class="btn ' + action.className + '" data-advance="' + job.id + '" data-next="' + action.next + '" type="button">' + action.label + '</button>';
    }
    if (job.status === 'queued' || job.status === 'printing') {
      html += '<button class="btn btn-danger" data-cancel="' + job.id + '" type="button">Cancel</button>';
    }
    html += '</div></article>';
    return html;
  }

  function fetchBoard() {
    fetch(base + '/backend/api/jobs.php?scope=queue', { credentials: 'same-origin' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data.ok) {
          return;
        }
        renderStats(data.stats || {});
        board.innerHTML = (data.jobs || []).map(boardCard).join('');
        empty.classList.toggle('hidden', (data.jobs || []).length > 0);
      })
      .catch(function () {
      });
  }

  function postAction(btn, action) {
    var body = new FormData();
    body.append('action', action);
    body.append('job_id', btn.getAttribute(action === 'advance' ? 'data-advance' : 'data-cancel'));
    fetch(base + '/backend/api/jobs.php', {
      method: 'POST',
      body: body,
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': csrf }
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.ok) {
          toast(action === 'advance' ? 'Job moved to "' + STATUS_LABEL[data.status] + '".' : 'Job cancelled.');
          fetchBoard();
        }
      })
      .catch(function () {
      });
  }

  if (board) {
    board.addEventListener('click', function (e) {
      var advance = e.target.closest('[data-advance]');
      if (advance) {
        postAction(advance, 'advance');
        return;
      }
      var cancel = e.target.closest('[data-cancel]');
      if (cancel && window.confirm('Cancel this print job?')) {
        postAction(cancel, 'cancel');
      }
    });
    fetchBoard();
    setInterval(fetchBoard, 5000);
  }
})();