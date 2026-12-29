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