/* TISH: native navigation without ripple or forced layout. */
(function () {
  const nav = document.querySelector('[data-tish-nav-motion]');
  if (!nav) return;

  nav.querySelectorAll('.nav-btn.active').forEach(function (link) {
    link.setAttribute('aria-current', 'page');
  });

  nav.addEventListener('pointerdown', function (event) {
    const link = event.target.closest('.nav-btn');
    if (!link || !nav.contains(link)) return;

    nav.querySelectorAll('.nav-btn').forEach(function (item) {
      item.classList.remove('tish-nav-pending');
    });

    link.classList.add('tish-nav-pending');
  }, { passive: true });

  window.addEventListener('pageshow', function () {
    nav.querySelectorAll('.tish-nav-pending').forEach(function (item) {
      item.classList.remove('tish-nav-pending');
    });
  });
})();
