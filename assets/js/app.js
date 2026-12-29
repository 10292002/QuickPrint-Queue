(function () {
  function intro(el) {
    if (!el) return;
    var watcher = new MutationObserver(function () {
      if (el.querySelector('.skeleton-card')) return;
      watcher.disconnect();
      el.classList.add('intro');
      setTimeout(function () { el.classList.remove('intro'); }, 900);
    });
    watcher.observe(el, { childList: true });
  }

  function tabs() {
    var grid = document.querySelector('.dash-grid');
    if (!grid) return;
    var bar = document.createElement('div');
    bar.className = 'view-tabs container';
    [['new', 'New print', 'i-upload'], ['queue', 'My queue', 'i-list']].forEach(function (tab) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.dataset.tab = tab[0];
      btn.innerHTML = '<svg class="icon" aria-hidden="true"><use href="#' + tab[2] + '"/></svg>';
      btn.append(' ' + tab[1]);
      bar.append(btn);
    });
    function show(view) {
      grid.dataset.view = view;
      bar.querySelectorAll('button').forEach(function (b) {
        b.setAttribute('aria-pressed', String(b.dataset.tab === view));
      });
    }
    bar.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-tab]');
      if (btn) show(btn.dataset.tab);
    });
    grid.before(bar);
    show('new');
  }

  function printer() {
    var button = document.getElementById('upload-btn');
    if (!button) return;
    var overlay = document.createElement('div');
    overlay.className = 'printer hidden';
    overlay.setAttribute('role', 'status');
    overlay.innerHTML = '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M14 18V6h20v12"/><path class="sheet" d="M14 26h20v14H14z"/><path class="body" d="M6 18h36v16h-8v-7H14v7H6z"/></svg><p>Sending your file to the shop</p>';
    document.body.append(overlay);
    new MutationObserver(function () {
      overlay.classList.toggle('hidden', !button.disabled);
    }).observe(button, { attributes: true, attributeFilter: ['disabled'] });
  }

  tabs();
  printer();
  intro(document.getElementById('jobs-list'));
  intro(document.getElementById('board'));
})();

;
(function () {
  var KEY = 'qp-theme';
  var root = document.documentElement;

  function apply(mode) {
    root.setAttribute('data-theme', mode);
    var meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
      meta.setAttribute('content', mode);
    }
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', String(mode === 'dark'));
      var sun = btn.querySelector('.icon-sun');
      var moon = btn.querySelector('.icon-moon');
      if (sun) {
        sun.classList.toggle('hidden', mode === 'dark');
      }
      if (moon) {
        moon.classList.toggle('hidden', mode !== 'dark');
      }
    });
  }

  function stored() {
    try {
      return localStorage.getItem(KEY);
    } catch (err) {
      return null;
    }
  }

  var mode = stored();
  if (mode !== 'light' && mode !== 'dark') {
    mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  apply(mode);

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-theme-toggle]');
    if (btn) {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      try {
        localStorage.setItem(KEY, next);
      } catch (err) {
      }
      apply(next);
      return;
    }
    var toggle = e.target.closest('[data-nav-toggle]');
    if (toggle) {
      var links = document.getElementById('nav-links');
      if (links) {
        var open = links.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
      }
    }
  });

  document.addEventListener('click', function (e) {
    var links = document.getElementById('nav-links');
    if (!links || !links.classList.contains('open')) {
      return;
    }
    if (!e.target.closest('.nav-links') && !e.target.closest('[data-nav-toggle]')) {
      links.classList.remove('open');
      var toggle = document.querySelector('[data-nav-toggle]');
      if (toggle) {
        toggle.setAttribute('aria-expanded', 'false');
      }
    }
  });
})();
;
(function () {
  var base = document.body.getAttribute('data-base') || '';
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  var list = document.getElementById('jobs-list');
  var empty = document.getElementById('jobs-empty');
  var form = document.getElementById('upload-form');
  var errorsBox = document.getElementById('upload-errors');
  var successBox = document.getElementById('upload-success');
  var uploadBtn = document.getElementById('upload-btn');
  var prevStatuses = {};
  var firstLoad = true;
  var lastHtml = '';

  var STATUS_LABEL = {
    queued: 'Queued',
    printing: 'Printing',
    ready: 'Ready for pickup',
    completed: 'Claimed',
    cancelled: 'Cancelled'
  };

  var FLOW = ['queued', 'printing', 'ready', 'completed'];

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
    }, 4200);
  }

  function timeline(status) {
    if (status === 'cancelled') {
      return '';
    }
    var currentIndex = FLOW.indexOf(status);
    if (currentIndex === -1) {
      currentIndex = 0;
    }
    var html = '<div class="timeline" aria-label="Job progress">';
    FLOW.forEach(function (step, i) {
      var cls = i < currentIndex ? 'done' : (i === currentIndex ? 'current' : '');
      html += '<span class="tl-step ' + cls + '"><span class="tl-dot"></span>' + STATUS_LABEL[step] + '</span>';
      if (i < FLOW.length - 1) {
        html += '<span class="tl-bar"></span>';
      }
    });
    return html + '</div>';
  }

  function jobCard(job) {
    var cancellable = job.status === 'queued';
    var html = '<article class="job-card" data-status="' + esc(job.status) + '">';
    html += '<div class="job-top">';
    html += '<span class="job-queue">' + esc(job.queue_no) + '</span>';
    html += '<span class="status-pill status-' + esc(job.status) + '">' + STATUS_LABEL[job.status] + '</span>';
    html += '</div>';
    html += '<p class="job-file"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg>' + esc(job.file_name) + '</p>';
    html += '<p class="job-meta"><span>' + esc(job.copies) + ' copy/copies</span><span>' + esc(job.paper_size) + '</span><span>' + (job.print_color === 'color' ? 'Colored' : 'Black &amp; white') + '</span><span>' + (job.sides === 'double' ? 'Double-sided' : 'Single-sided') + '</span></p>';
    html += timeline(job.status);
    if (job.notes) {
      html += '<p class="job-notes">&ldquo;' + esc(job.notes) + '&rdquo;</p>';
    }
    html += '<div class="job-foot">';
    html += '<span class="job-est"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>Est. ready: ' + (job.status === 'ready' ? 'now — claim it today' : esc(formatDate(job.estimated_ready))) + '</span>';
    if (cancellable) {
      html += '<div class="job-actions"><button class="btn btn-danger" data-cancel="' + job.id + '" type="button">Cancel</button></div>';
    }
    html += '</div></article>';
    return html;
  }

  function renderJobs(jobs) {
    jobs.forEach(function (job) {
      var prev = prevStatuses[job.id];
      if (prev && prev !== 'ready' && job.status === 'ready') {
        toast(job.queue_no + ' is ready for pickup. Show your queue number at the counter.');
      }
      prevStatuses[job.id] = job.status;
    });
    Object.keys(prevStatuses).forEach(function (id) {
      if (!jobs.some(function (j) { return String(j.id) === id; })) {
        delete prevStatuses[id];
      }
    });
    var html = jobs.map(jobCard).join('');
    if (html !== lastHtml || firstLoad) {
      list.innerHTML = lastHtml = html;
    }
    empty.classList.toggle('hidden', jobs.length > 0);
    firstLoad = false;
  }

  function fetchJobs() {
    fetch(base + '/backend/api/jobs.php?scope=mine', { credentials: 'same-origin' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data.ok) {
          renderJobs(data.jobs || []);
        }
      })
      .catch(function () {
      });
  }

  function setLoading(loading) {
    uploadBtn.disabled = loading;
    uploadBtn.querySelector('.btn-label').textContent = loading ? 'Uploading…' : 'Upload & get queue number';
    uploadBtn.querySelector('.btn-spinner').classList.toggle('hidden', !loading);
  }

  function showErrors(messages) {
    errorsBox.innerHTML = messages.map(function (m) { return '<p>' + esc(m) + '</p>'; }).join('');
    errorsBox.classList.remove('hidden');
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      errorsBox.classList.add('hidden');
      successBox.classList.add('hidden');
      setLoading(true);
      var data = new FormData(form);
      fetch(form.getAttribute('action'), {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': csrf }
      })
        .then(function (res) { return res.json().then(function (body) { return { status: res.status, body: body }; }); })
        .then(function (result) {
          setLoading(false);
          if (result.body.ok) {
            form.reset();
            successBox.innerHTML = 'Upload successful. Your queue number is <span class="queue-big">' + esc(result.body.queue_no) + '</span>Estimated pickup: ' + esc(formatDate(result.body.estimated));
            successBox.classList.remove('hidden');
            fetchJobs();
          } else {
            showErrors(result.body.errors || ['Upload failed. Please try again.']);
          }
        })
        .catch(function () {
          setLoading(false);
          showErrors(['Network error. Please try again.']);
        });
    });
  }

  if (list) {
    list.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-cancel]');
      if (!btn) {
        return;
      }
      if (!window.confirm('Cancel this print job?')) {
        return;
      }
      var body = new FormData();
      body.append('action', 'cancel');
      body.append('job_id', btn.getAttribute('data-cancel'));
      fetch(base + '/backend/api/jobs.php', {
        method: 'POST',
        body: body,
        credentials: 'same-origin',
        headers: { 'X-CSRF-Token': csrf }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (data.ok) {
            toast('Print job cancelled.');
            fetchJobs();
          }
        })
        .catch(function () {
        });
    });
    fetchJobs();
    setInterval(fetchJobs, 5000);
  }
})();
;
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
;
(function () {
  var loader = document.getElementById('page-loader');
  if (loader) {
    setTimeout(function () {
      loader.classList.add('done');
    }, 1200);
  }

  var modal = document.getElementById('rules-modal');
  if (modal && modal.showModal) {
    var agree = document.getElementById('rules-agree');
    var submit = document.getElementById('rules-submit');
    submit.disabled = !agree.checked;
    agree.addEventListener('change', function () {
      submit.disabled = !agree.checked;
    });
    modal.addEventListener('cancel', function (e) {
      e.preventDefault();
    });
    modal.addEventListener('close', function () {
      modal.showModal();
    });
    modal.showModal();
  }

  document.addEventListener('click', function (e) {
    if (e.target.closest('.view-tabs button')) {
      window.scrollTo({ top: 0 });
    }
  });
})();
