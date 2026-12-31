/* The Final Leap — shared chrome behaviour: mobile menu, current-page highlight, footer year. No dependencies. Generated; do not edit in /shared. */
(function () {
  'use strict';
  function ready(fn) { if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn(); }
  ready(function () {
    var b = document.getElementById('tflMenuBtn'), d = document.getElementById('tflDrawer'), i = document.getElementById('tflMenuIcon');
    function set(open) { if (!d || !b) return; d.classList.toggle('open', open); b.setAttribute('aria-expanded', String(open)); if (i) i.textContent = open ? 'close' : 'menu'; }
    if (b && d) {
      b.addEventListener('click', function () { set(!d.classList.contains('open')); });
      d.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('a')) set(false); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && d.classList.contains('open')) { set(false); b.focus(); } });
      window.addEventListener('resize', function () { if (window.innerWidth > 1100) set(false); });
    }
    var y = String(new Date().getFullYear());
    [].slice.call(document.querySelectorAll('.tfl-foot [data-year], .tfl-legal [data-year]')).forEach(function (n) { n.textContent = y; });
    /* highlight the nav link for the section we are in (same site only) */
    [].slice.call(document.querySelectorAll('.tfl-nav a, .tfl-drawer a:not(.tfl-cta)')).forEach(function (a) {
      var u; try { u = new URL(a.href, location.href); } catch (e) { return; }
      if (u.origin !== location.origin || u.pathname === '/') return;
      if (location.pathname.indexOf(u.pathname) === 0) { a.classList.add('is-current'); a.setAttribute('aria-current', 'page'); }
    });
  });
})();
