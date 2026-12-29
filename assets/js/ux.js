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
