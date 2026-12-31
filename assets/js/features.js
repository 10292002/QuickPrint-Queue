(function () {
  const base = document.body.dataset.base;
  const api = base + '/backend/api/users.php';
  const csrf = document.querySelector('meta[name="csrf"]')?.content || '';
  const byId = (id) => document.getElementById(id);

  async function request(url, options) {
    const response = await fetch(url, { credentials: 'same-origin', ...options });
    const data = await response.json();
    if (!data.ok) throw new Error(data.error);
    return data;
  }

  function toast(message) {
    const box = byId('toast');
    box.textContent = message;
    box.classList.add('show');
    setTimeout(() => box.classList.remove('show'), 3200);
  }

  async function openProfile() {
    const form = byId('profile-form');
    const fields = form.querySelectorAll('input, select, button');
    fields.forEach((el) => { el.disabled = true; });
    form.reset();
    form.querySelector('.form-errors').classList.add('hidden');
    byId('profile-modal').showModal();
    try {
      const { user } = await request(api);
      ['name', 'email', 'gender', 'contact_no', 'course_section'].forEach((key) => { form.elements[key].value = user[key]; });
      fields.forEach((el) => { el.disabled = false; });
    } catch (error) {
      toast(error.message);
    }
  }

  async function openDetails(id) {
    const body = byId('details-body');
    body.innerHTML = '<div class="sk sk-title"></div>' + '<div class="sk sk-line"></div>'.repeat(8);
    byId('details-modal').showModal();
    try {
      const { user } = await request(api + '?id=' + id);
      const list = document.createElement('dl');
      list.className = 'details';
      [
        ['Full name', user.name], ['Email', user.email],
        ['Gender', user.gender === 'unspecified' ? 'Not specified' : user.gender],
        ['Contact number', user.contact_no || 'Not set'], ['Course and section', user.course_section || 'Not set'],
        ['Role', user.role], ['Completed print jobs', user.printed_jobs], ['Copies printed', user.printed_copies],
        ['Active jobs', user.active_jobs], ['Cancelled jobs', user.cancelled_jobs],
        ['Registered', user.created_at], ['Rules accepted', user.rules_accepted_at || 'Not yet']
      ].filter(([label]) => user.role !== 'staff' || label !== 'Course and section').forEach(([label, value]) => {
        const term = document.createElement('dt');
        const detail = document.createElement('dd');
        term.textContent = label;
        detail.textContent = value;
        list.append(term, detail);
      });
      body.replaceChildren(list);
    } catch (error) {
      body.textContent = error.message;
    }
  }

  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open]');
    const details = event.target.closest('[data-details]');
    if (event.target.closest('[data-close]')) event.target.closest('dialog').close();
    if (details) openDetails(details.dataset.details);
    if (opener) opener.dataset.open === 'profile-modal' ? openProfile() : byId(opener.dataset.open).showModal();
  });

  byId('profile-form')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const errors = form.querySelector('.form-errors');
    try {
      await request(form.getAttribute('action'), { method: 'POST', body: new FormData(form), headers: { 'X-CSRF-Token': csrf } });
      location.reload();
    } catch (error) {
      errors.textContent = error.message;
      errors.classList.remove('hidden');
      errors.scrollIntoView({ block: 'center' });
    }
  });

  byId('user-search')?.addEventListener('input', (event) => {
    const term = event.target.value.toLowerCase();
    document.querySelectorAll('.user-row').forEach((row) => {
      row.classList.toggle('hidden', !row.querySelector('.user-main').textContent.toLowerCase().includes(term));
    });
  });

  byId('batch-form')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.target;
    const button = byId('upload-btn');
    const errors = byId('upload-errors');
    const success = byId('upload-success');
    const files = [...byId('file').files];
    const queued = [];
    const failed = [];
    errors.classList.add('hidden');
    success.classList.add('hidden');
    if (!files.length) failed.push('Please choose a file to upload.');
    button.disabled = true;
    for (const file of files) {
      const body = new FormData(form);
      body.set('file', file);
      try {
        const data = await (await fetch(form.getAttribute('action'), { method: 'POST', body, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } })).json();
        data.ok ? queued.push(data.queue_no + ': ' + file.name) : failed.push(file.name + ': ' + data.errors.join(' '));
      } catch (error) {
        failed.push(file.name + ': Upload failed. Check My queue before retrying.');
      }
    }
    button.disabled = false;
    [[success, queued], [errors, failed]].forEach(([box, lines]) => {
      box.replaceChildren(...lines.map((line) => Object.assign(document.createElement('p'), { textContent: line })));
      box.classList.toggle('hidden', !lines.length);
    });
    if (!failed.length) form.reset();
  });
})();
