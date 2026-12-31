/* The Final Leap — network bar + legal strip for product apps. One <script src=".../shared/v1/bar.js" defer></script> is all an app needs
   (bar.css is loaded by this script, so apps need no <link>). Options on the script tag:
   data-bar="off"      do not draw the top bar          data-legal="off"   do not draw the bottom legal strip
   Sign out: configured once in cms/shared-src/topbar.config.json (shown on every subdomain except those listed there). Optional per-app override: data-logout="off" or data-logout="/path".
   data-cta="off"      hide "Book a call"               data-name="Academy" label shown next to the brand (default: current product name)
   Generated from cms/shared-src/bar.src.js — do not edit in /shared. */
(function () {
  'use strict';
  if (window.__tflBar) return; window.__tflBar = 1;
  var D = {"base":"https://thefinalleap.top","products":[{"name":"Leap Assess","host":"assess.thefinalleap.top","url":"https://assess.thefinalleap.top/","blurb":"Skills and aptitude discovery"},{"name":"Engineering Excellence","host":"excellence.thefinalleap.top","url":"https://excellence.thefinalleap.top/","blurb":"Delivery telemetry and DORA scorecards"},{"name":"AI SDLC","host":"aisdlc.thefinalleap.top","url":"https://aisdlc.thefinalleap.top/","blurb":"An AI-first software lifecycle"},{"name":"Leap Discovery Studio","host":"studio.thefinalleap.top","url":"https://studio.thefinalleap.top/","blurb":"A discovery arcade for young learners"},{"name":"Leap Academy","host":"academy.thefinalleap.top","url":"https://academy.thefinalleap.top/","blurb":"Self-paced learning and certificates"},{"name":"LeapStars","host":"leapstars.thefinalleap.top","url":"https://leapstars.thefinalleap.top/","blurb":"Multi-tier referral programs"}],"links":[["About","/about-us/"],["Consulting","/consulting/"],["Training","/training/"],["Case Studies","/case-studies/"]],"legal":[["Home","/"],["Privacy","/legal/#privacy"],["Terms","/legal/#terms"],["Contact","/contact/"]],"signout":{"label":"Sign out","path":"/tfl-gate.php?_tflg=logout","all_subdomains":true,"except_subdomains":["www","academy"]}};
  var s = document.currentScript, opt = function (k) { return s && s.getAttribute('data-' + k); };
  var base = D.base, esc = function (x) { return String(x).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  /* load the stylesheet from the same place as this script (works on any host) */
  var src = s && s.src ? s.src : base + '/shared/v1/bar.js';
  var cssHref = src.replace(/bar\.js(\?.*)?$/, 'bar.css$1');
  /* the strips stay hidden until the stylesheet has arrived (no flash of unstyled bar); after 2 s they show regardless */
  var pending = [], shown = false;
  function reveal() { if (shown) return; shown = true; pending.forEach(function (n) { n.hidden = false; }); }
  var have = document.querySelector('link[data-tfl-bar]');
  if (!have) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = cssHref; l.setAttribute('data-tfl-bar', ''); l.onload = l.onerror = reveal; document.head.appendChild(l); setTimeout(reveal, 2000); } else { shown = true; }
  function track(n) { if (!shown) { n.hidden = true; pending.push(n); } }
  var host = location.hostname, current = null;
  D.products.forEach(function (p) { if (p.host === host) current = p; });
  var MARK = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" aria-hidden="true" focusable="false"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></svg>';
  /* Sign out link: rule comes from the shared config (D.signout); a data-logout attribute can override it per app. */
  function signout() {
    var o = opt('logout'), so = D.signout, path = null, label = 'Sign out';
    if (so) {
      label = so.label || label;
      var root = (base.replace(/^https?:\/\//, '').split('/')[0] || '').toLowerCase(), h = host.toLowerCase();
      if (so.all_subdomains && root && h !== root && h.slice(-root.length - 1) === '.' + root) {
        var sub = h.slice(0, -root.length - 1);
        if ((so.except_subdomains || []).indexOf(sub) < 0) path = so.path;
      }
    }
    if (o === 'off') path = null; else if (o) path = o;
    return /^\/[^\/\\]/.test(path || '') ? '<a class="tfl-bar-out" href="' + esc(path) + '">' + esc(label) + '</a>' : '';
  }
  function bar() {
    var pop = D.products.map(function (p) {
      return '<a href="' + esc(p.url) + '"' + (p === current ? ' aria-current="true"' : '') + '>' + esc(p.name) + '<small>' + esc(p.blurb) + '</small></a>';
    }).join('');
    var links = D.links.map(function (n) { return '<a class="tfl-bar-hide-sm" href="' + esc(base + n[1]) + '">' + esc(n[0]) + '</a>'; }).join('');
    var tag = opt('name') || (current ? current.name : '');
    var el = document.createElement('div'); el.className = 'tfl-bar'; el.setAttribute('role', 'region'); el.setAttribute('aria-label', 'The Final Leap');
    el.innerHTML = '<div class="tfl-bar-in"><a class="tfl-bar-brand" href="' + esc(base) + '/">' + MARK + '<span>The Final Leap</span></a>' +
      (tag ? '<span class="tfl-bar-tag">' + esc(tag) + '</span>' : '') +
      '<nav class="tfl-bar-links" aria-label="The Final Leap network"><details class="tfl-bar-menu"><summary>Platforms</summary><div class="tfl-bar-pop">' + pop + '</div></details>' + links +
      (opt('cta') === 'off' ? '' : '<a class="tfl-bar-cta tfl-bar-hide-sm" href="' + esc(base) + '/contact/#booking-form">Book a call</a>') +
      signout() + '</nav></div>';
    track(el);
    var first = document.body.firstElementChild;
    if (first && first.tagName === 'A' && /^#/.test(first.getAttribute('href') || '')) first.insertAdjacentElement('afterend', el); else document.body.insertBefore(el, document.body.firstChild);
    document.addEventListener('click', function (e) { var m = el.querySelector('details'); if (m && m.open && !m.contains(e.target)) m.open = false; });
    document.addEventListener('keydown', function (e) { var m = el.querySelector('details'); if (e.key === 'Escape' && m && m.open) { m.open = false; m.querySelector('summary').focus(); } });
  }
  function legal() {
    var el = document.createElement('div'); el.className = 'tfl-legal';
    el.innerHTML = '<div class="tfl-legal-in"><span>© <span data-year>' + new Date().getFullYear() + '</span> The Final Leap</span><nav aria-label="The Final Leap legal">' +
      D.legal.map(function (n) { return '<a href="' + esc(base + n[1]) + '">' + esc(n[0]) + '</a>'; }).join('') + '</nav></div>';
    track(el); document.body.appendChild(el);
  }
  function go() { if (opt('bar') !== 'off') bar(); if (opt('legal') !== 'off') legal(); }
  if (document.body) go(); else document.addEventListener('DOMContentLoaded', go);
})();
