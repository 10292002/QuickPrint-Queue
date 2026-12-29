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