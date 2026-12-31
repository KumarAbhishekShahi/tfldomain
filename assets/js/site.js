/* Page behaviours (no dependencies). Each block activates only if its elements exist. */
var TFL_SELF = document.currentScript || document.querySelector('script[src*="assets/js/site.js"]');
var ROOT = TFL_SELF && TFL_SELF.src ? TFL_SELF.src.replace(/assets\/js\/site\.js.*$/, '') : '/';
document.addEventListener('DOMContentLoaded', function () {
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var MAIL = (window.TFL_CONFIG && window.TFL_CONFIG.email) || 'support@thefinalleap.top';
  function mailto(subject, lines) { location.href = 'mailto:' + MAIL + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(lines.join('\n')); }
  function toast(form, msg) { var n = $('.tfl-msg', form); if (!n) { n = document.createElement('p'); n.className = 'tfl-msg mt-4 text-body-sm font-medium text-primary'; form.appendChild(n); } n.textContent = msg; }

  /* ---- Case-study filter ---- */
  var fb = $$('.filter-btn'), cards = $$('.case-study-card');
  fb.forEach(function (btn) { btn.addEventListener('click', function () {
    fb.forEach(function (b) { b.classList.remove('bg-primary', 'text-on-primary', 'font-semibold'); b.classList.add('bg-surface-main', 'text-on-surface-variant', 'border', 'border-border-subtle'); });
    btn.classList.add('bg-primary', 'text-on-primary', 'font-semibold'); btn.classList.remove('bg-surface-main', 'text-on-surface-variant', 'border', 'border-border-subtle');
    var c = btn.getAttribute('data-category');
    cards.forEach(function (card) { var i = card.getAttribute('data-industry') || ''; card.style.display = (c === 'all' || i.split(' ').indexOf(c) > -1) ? 'flex' : 'none'; });
  }); });

  /* ---- Generic list filter (blog + jobs): [data-filter-scope] ---- */
  var scope = $('[data-filter-scope]');
  if (scope) {
    var items = $$('[data-item]', scope), q = $('#filter-search'), chips = $$('[data-chip]'), sel = $$('select[data-field]'),
        count = $('#filter-count'), empty = $('#filter-empty'), state = { chip: 'all' };
    function apply() {
      var term = q ? q.value.trim().toLowerCase() : '', shown = 0;
      items.forEach(function (it) {
        var ok = (state.chip === 'all' || (it.getAttribute('data-cat') || '').split('|').indexOf(state.chip) > -1) && (!term || it.textContent.toLowerCase().indexOf(term) > -1);
        sel.forEach(function (s) { if (s.value && ok) ok = (it.getAttribute('data-' + s.getAttribute('data-field')) || '').toLowerCase().indexOf(s.value.toLowerCase()) > -1; });
        it.classList.toggle('tfl-hidden', !ok); if (ok) shown++;
      });
      if (count) count.textContent = shown; if (empty) empty.classList.toggle('tfl-hidden', shown > 0);
    }
    chips.forEach(function (c) { c.addEventListener('click', function () {
      state.chip = c.getAttribute('data-chip');
      chips.forEach(function (x) { var on = x === c; x.classList.toggle('bg-primary', on); x.classList.toggle('text-white', on); x.classList.toggle('bg-white', !on); x.classList.toggle('text-on-surface-variant', !on); });
      apply(); }); });
    if (q) q.addEventListener('input', apply); sel.forEach(function (s) { s.addEventListener('change', apply); });
    var rs = $('#filter-reset'); if (rs) rs.addEventListener('click', function () { if (q) q.value = ''; sel.forEach(function (s) { s.value = ''; }); var all = chips[0]; if (all) all.click(); else apply(); });
  }

  /* ---- Forms: contact, job application, newsletter, and the cohort / portfolio enquiry dialogs.
     Everything is posted to api/forms.php (server-side validation, CSRF token, SMTP). The mailto: links stay in the HTML as a no-JS fallback. ---- */
  var EP = ROOT + 'api/forms.php', tok = null, tokAt = 0, ENQ = 'enquiry@thefinalleap.top', CAR = 'careers@thefinalleap.top';
  function getToken(force) {
    if (!force && tok && Date.now() - tokAt < 90 * 60000) { var wait = Math.max(0, 2600 - (Date.now() - tokAt)); return new Promise(function (r) { setTimeout(function () { r(tok); }, wait); }); }
    return fetch(EP + '?action=token', { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (j) {
      tok = j.token; tokAt = Date.now(); return new Promise(function (r) { setTimeout(function () { r(tok); }, 2600); }); });
  }
  function say(form, ok, msg) { var n = $('.tfl-msg', form); if (!n) { n = document.createElement('p'); n.className = 'tfl-msg'; n.setAttribute('role', 'status'); n.setAttribute('aria-live', 'polite'); form.appendChild(n); } n.className = 'tfl-msg ' + (ok ? 'ok' : 'err'); n.textContent = msg; }
  function busy(form, on) { var b = $('[type=submit]', form); if (b) { b.disabled = on; b.setAttribute('aria-busy', on ? 'true' : 'false'); } }
  function send(form, action, extra, fallbackMail, retried) {
    var fd = new FormData(form); fd.append('action', action); fd.append('page', location.pathname); Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
    busy(form, true);
    return getToken(!!retried).then(function (t) { fd.append('_token', t); return fetch(EP, { method: 'POST', body: fd, credentials: 'same-origin' }); })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Unexpected response from the server.' }; }); })
      .then(function (j) {
        if (!j.ok && j.retry === 'token' && !retried) return send(form, action, extra, fallbackMail, true);
        busy(form, false); say(form, !!j.ok, j.message || (j.ok ? 'Thank you.' : 'Something went wrong. Please try again.'));
        if (j.ok) { form.reset(); if (window.gtag) try { gtag('event', 'generate_lead', { form_name: action }); } catch (e) {} }
        return j;
      })
      .catch(function () { busy(form, false); say(form, false, "We couldn't reach the server. Please check your connection and try again, or email " + (fallbackMail || ENQ) + '.'); });
  }
  function valid(form) { if (form.checkValidity()) return true; if (form.reportValidity) form.reportValidity(); return false; }
  if ($('[data-form]')) getToken().catch(function () {});          // fetch the signed token early so a real person is never "too fast"

  var cf = $('#contact-form');
  if (cf) cf.addEventListener('submit', function (e) { e.preventDefault(); if (valid(cf)) send(cf, 'contact', {}, ENQ); });

  var af = $('#apply-form');
  if (af) af.addEventListener('submit', function (e) {
    e.preventDefault(); if (!valid(af)) return;
    var fi = af.elements.resume_file, f = fi && fi.files && fi.files[0], link = (af.elements.resume_link || {}).value || '';
    if (!f && !link.trim()) { say(af, false, 'Please attach your resume (PDF, DOC or DOCX, up to 2 MB) or add a resume link.'); if (fi) fi.focus(); return; }
    if (f && f.size > 2 * 1024 * 1024) { say(af, false, 'Your resume is larger than 2 MB. Please upload a smaller file.'); fi.focus(); return; }
    if (f && !/\.(pdf|docx?)$/i.test(f.name)) { say(af, false, 'Please upload a PDF, DOC or DOCX file.'); fi.focus(); return; }
    send(af, 'apply', { job: af.getAttribute('data-job') || '', job_slug: af.getAttribute('data-job-slug') || '' }, CAR);
  });

  $$('.newsletter-form').forEach(function (f) { f.addEventListener('submit', function (e) { e.preventDefault(); if (valid(f)) send(f, 'subscribe', { source: f.getAttribute('data-source') || 'insights' }, ENQ); }); });

  /* Enquiry dialogs: real <dialog> (focus trap, Esc, backdrop). Built on demand; the page itself is not changed. */
  function dialogFor(kind, ctx) {
    var cohort = kind === 'cohort', d = document.createElement('dialog'); d.className = 'tfl-dialog'; d.setAttribute('aria-labelledby', 'tfl-dlg-title');
    var title = cohort ? 'Inquire about this cohort' : 'Email your portfolio';
    d.innerHTML = '<form method="dialog" novalidate><h2 id="tfl-dlg-title"></h2><p class="tfl-sub"></p>' +
      '<label>Your name<input name="name" required autocomplete="name"/></label>' +
      '<label>Work email<input name="email" type="email" required autocomplete="email"/></label>' +
      (cohort ? '<label>Company (optional)<input name="company" autocomplete="organization"/></label>' : '<label>Portfolio or GitHub link<input name="portfolio_url" type="url" required placeholder="https://"/></label>') +
      '<label>' + (cohort ? 'Message (optional)' : 'Message (optional)') + '<textarea name="message" rows="3"></textarea></label>' +
      '<div class="tfl-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"/></label></div>' +
      '<div class="tfl-row"><button type="button" class="tfl-cancel">Cancel</button><button type="submit" class="tfl-go">Send</button></div><p class="tfl-msg" role="status" aria-live="polite"></p></form>';
    $('h2', d).textContent = title; $('.tfl-sub', d).textContent = cohort && ctx.course ? ctx.course : (cohort ? '' : 'Share a link to your work and a few words about you.'); if (!$('.tfl-sub', d).textContent) $('.tfl-sub', d).style.display = 'none';
    var form = $('form', d);
    $('.tfl-cancel', d).addEventListener('click', function () { d.close(); });
    d.addEventListener('close', function () { setTimeout(function () { if (d.parentNode) d.parentNode.removeChild(d); }, 0); if (ctx.opener && ctx.opener.focus) ctx.opener.focus(); });
    d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
    form.addEventListener('submit', function (e) {
      e.preventDefault(); if (!valid(form)) return;
      var extra = cohort ? { course: ctx.course || '', course_slug: ctx.slug || '' } : {};
      send(form, cohort ? 'cohort' : 'portfolio', extra, cohort ? ENQ : CAR).then(function (j) { if (j && j.ok) setTimeout(function () { try { d.close(); } catch (x) {} }, 2500); });
    });
    document.body.appendChild(d); d.showModal(); $('input', d).focus();
  }
  if (typeof HTMLDialogElement === 'function') {
    $$('a[data-cohort]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); getToken().catch(function () {}); dialogFor('cohort', { course: a.getAttribute('data-cohort'), slug: a.getAttribute('data-cohort-slug'), opener: a }); }); });
    $$('a[data-portfolio]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); getToken().catch(function () {}); dialogFor('portfolio', { opener: a }); }); });
  }

  /* ---- Article: table of contents + copy link ---- */
  var toc = $('#toc'), art = $('#article-body');
  if (toc && art && !toc.children.length) { $$('h2', art).forEach(function (h) { var a = document.createElement('a'); a.href = '#' + h.id; a.textContent = h.textContent;
    a.className = 'block py-1.5 text-body-sm text-on-surface-variant hover:text-primary transition-colors'; toc.appendChild(a); }); }
  var cl = $('#copy-link'); if (cl) cl.addEventListener('click', function () {
    var done = function () { cl.querySelector('span:last-child').textContent = 'Link copied'; };
    if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(done, done); else done(); });
});
