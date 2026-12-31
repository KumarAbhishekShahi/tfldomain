/* The Final Leap — admin UI (vanilla JS). Forms are generated from the server schema (admin/api.php?route=schema). */
(function () {
  'use strict';
  var $app = document.getElementById('app'), SCHEMA = null, state = { dirty: false, last: location.hash };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  var today = function () { return new Date().toISOString().slice(0, 10); };
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var ICONS = ['monitoring','psychology','speed','warning','account_balance','route','query_stats','terminal','schema','school','groups','edit_note','security','cloud_sync','domain','insights','rocket_launch','shield','hub','code','analytics','lightbulb','article','verified','handshake','target','timer','bug_report','restart_alt','trending_up','workspace_premium','support_agent','mail','call','public'];

  /* ------------------------------------------------------------ API */
  function api(method, route, body) {
    var o = { method: method === 'GET' ? 'GET' : 'POST', credentials: 'same-origin', headers: { 'X-TFL-Admin': '1' } };
    if (method === 'PUT' || method === 'DELETE') o.headers['X-HTTP-Method-Override'] = method;
    if (body instanceof FormData) o.body = body; else if (body !== undefined) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(body); }
    return fetch('api.php?route=' + encodeURIComponent(route).replace(/%2F/g, '/'), o).then(function (r) {
      return r.text().then(function (txt) {
        var d = {}; try { d = JSON.parse(txt); } catch (e) { d = { error: 'The server returned an unexpected response. Check PHP error logs.' }; }
        if (r.status === 401 && ['login', 'me'].indexOf(route) < 0) { showLogin(); throw { handled: true }; }
        if (!r.ok) throw { status: r.status, message: d.error || 'Request failed', errors: d.errors || [] };
        return d;
      });
    });
  }
  function toast(msg, bad) { var t = $('#toast'), d = document.createElement('div'); d.textContent = msg; if (bad) d.className = 'bad'; t.appendChild(d); setTimeout(function () { d.remove(); }, bad ? 7000 : 3200); }
  /* The content is stored before the public pages are regenerated; if regenerating fails, say so instead of a generic error. */
  function savedToast(msg, r) { if (r && r.rebuild_error) toast('Saved, but the public pages could not be regenerated: ' + r.rebuild_error, true); else toast(msg); }
  function fail(e) { if (!e || e.handled) return; toast(e.message || 'Something went wrong', true); }
  var slugify = function (t) { return String(t).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80); };

  /* ------------------------------------------------------------ layout */
  var COLL_ORDER = ['pages', 'posts', 'cases', 'testimonials', 'courses', 'services', 'jobs'];
  function frame(active, html) {
    var nav = [['#/', 'dashboard', 'Dashboard']].concat(COLL_ORDER.map(function (k) { return ['#/' + k, SCHEMA.collections[k].icon, SCHEMA.collections[k].label]; })).concat([['#/media', 'image', 'Media Library'], ['#/applications', 'work', 'Applications'], ['#/subscribers', 'group', 'Subscribers'], ['#/newsletter', 'mail', 'Newsletter'], ['#/settings', 'settings', 'Settings']]);
    $app.innerHTML = '<div class="layout"><aside class="side"><h1><span class="ms">rocket_launch</span> The Final Leap</h1>' +
      nav.map(function (n) { return '<a class="nav ' + (n[0] === active ? 'on' : '') + '" href="' + n[0] + '"><span class="ms">' + n[1] + '</span>' + esc(n[2]) + '</a>'; }).join('') +
      '<div class="sp"></div><a class="nav" href="../" target="_blank" rel="noopener"><span class="ms">open_in_new</span>View site</a><a class="nav" href="#" id="logout"><span class="ms">logout</span>Sign out</a></aside><main class="content">' + html + '</main></div>';
    $('#logout').onclick = function (e) { e.preventDefault(); api('POST', 'logout', {}).then(showLogin).catch(fail); };
  }

  /* ------------------------------------------------------------ login / setup */
  function showLogin(setup, needsKey) {
    state.dirty = false;
    $app.innerHTML = '<div class="login"><div class="card"><h2 class="title">' + (setup === true ? 'Create your admin password' : 'Admin sign in') + '</h2><p class="sub">The Final Leap content manager</p>' +
      (setup === true ? '<div class="hint" style="margin-bottom:14px">First-time setup: choose a strong password (10+ characters). Do this now — whoever completes this step controls the admin.</div>' + (needsKey ? '<label class="f"><span class="l">Setup key (from cms/config.php)</span><input type="password" id="key"/></label>' : '') : '') +
      '<label class="f"><span class="l">' + (setup === true ? 'New password' : 'Password') + '</span><input type="password" id="pw" autocomplete="' + (setup === true ? 'new-password' : 'current-password') + '" autofocus/></label>' +
      '<div id="lerr" class="errbox" style="display:none"></div><button class="btn pri" id="go" style="width:100%;justify-content:center">' + (setup === true ? 'Create password &amp; sign in' : 'Sign in') + '</button></div></div>';
    var go = function () {
      var b = $('#go'); b.disabled = true;
      api('POST', setup === true ? 'setup' : 'login', { password: $('#pw').value, key: $('#key') ? $('#key').value : '' }).then(function () { start(); })
        .catch(function (e) { var x = $('#lerr'); if (x) { x.style.display = 'block'; x.textContent = e.message || 'Failed'; } b.disabled = false; });
    };
    $('#go').onclick = go; $('#pw').onkeydown = function (e) { if (e.key === 'Enter') go(); };
  }

  /* ------------------------------------------------------------ generic field renderer */
  var uid = 0;
  function label(f, req) { return esc(f.l || '') + (f.req || req ? ' <span class="req">*</span>' : ''); }
  function hint(f) { return f.hint ? '<small>' + esc(f.hint) + '</small>' : ''; }

  function fieldHtml(k, f, v) {
    var id = 'f' + (++uid), a = ' data-k="' + esc(k) + '" data-t="' + f.t + '"', req = f.req, h = hint(f), wrapA = ' data-f="' + esc(k) + '"';
    var val = (v === undefined || v === null) ? (f.def !== undefined ? f.def : '') : v;
    switch (f.t) {
      case 'checkbox': return '<label class="f chk"' + wrapA + '><input type="checkbox"' + a + (val && val !== '0' ? ' checked' : '') + '/><span class="l">' + esc(f.l) + '</span></label>';
      case 'textarea': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><textarea' + a + ' rows="' + (f.rows || 4) + '">' + esc(val) + '</textarea>' + h + '</label>';
      case 'html': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><textarea' + a + ' rows="' + (f.rows || 10) + '" style="font-family:ui-monospace,Menlo,monospace;font-size:13px">' + esc(val) + '</textarea>' + h + '</label>';
      case 'lines': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><textarea' + a + ' rows="' + Math.max(3, Math.min(8, (val || []).length + 1)) + '">' + esc((Array.isArray(val) ? val : []).join('\n')) + '</textarea>' + h + '</label>';
      case 'tags': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span>' + (f.lines ? '<textarea' + a + ' data-lines="1" rows="4">' + esc((Array.isArray(val) ? val : []).join('\n')) + '</textarea>' : '<input type="text"' + a + ' value="' + esc((Array.isArray(val) ? val : []).join(', ')) + '"/>') + h + '</label>';
      case 'select': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><select' + a + '>' + f.opts.map(function (o) { return '<option' + (String(o) === String(val) ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('') + '</select>' + h + '</label>';
      case 'date': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><input type="date"' + a + ' value="' + esc(val) + '"/>' + h + '</label>';
      case 'number': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><input type="number" min="0" max="999"' + a + ' value="' + esc(val === '' ? 0 : val) + '"/>' + h + '</label>';
      case 'icon': return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><span class="iconrow"><span class="ms ip">' + esc(val || 'image') + '</span><input type="text"' + a + ' value="' + esc(val) + '" list="dl_icons"/></span>' + h + '</label>';
      case 'image': return '<div class="f"' + wrapA + '><span class="l" style="display:block;font-weight:700;font-size:13px;margin-bottom:6px;color:#1D1A4E">' + label(f) + '</span><div class="imgf"' + a + ' data-v="' + esc(val) + '"></div>' + h + '</div>';
      case 'md': return '<div class="f"' + wrapA + '><span class="l" style="display:block;font-weight:700;font-size:13px;margin-bottom:6px;color:#1D1A4E">' + label(f) + '</span><div class="tb"></div><div class="md"><textarea' + a + ' spellcheck="true">' + esc(val) + '</textarea><div class="pv prose-tfl"></div></div>' + h +
        '<details class="help"><summary>Formatting help</summary><p><code>## Heading</code> · <code>### Sub-heading</code> · <code>**bold**</code> · <code>*italic*</code> · <code>[text](https://…)</code> · <code>- bullet</code> · <code>1. numbered</code> · <code>&gt; quote</code> · <code>![alt](assets/uploads/file.png)</code> · <code>:::callout Title | Text</code> (booking CTA box). Blank line between paragraphs.</p></details></div>';
      case 'repeat': return repeatHtml(k, f, val);
      case 'sections': return sectionsHtml(k, f, val);
      default: return '<label class="f"' + wrapA + '><span class="l">' + label(f) + '</span><input type="text"' + a + (f.list ? ' list="dl' + id + '"' : '') + ' value="' + esc(val) + '"/>' + (f.list ? '<datalist id="dl' + id + '">' + f.list.map(function (o) { return '<option value="' + esc(o) + '">'; }).join('') + '</datalist>' : '') + h + '</label>';
    }
  }

  function repeatHtml(k, f, rows) {
    rows = Array.isArray(rows) ? rows : [];
    return '<div class="f rep"' + ' data-f="' + esc(k) + '"><span class="l" style="display:block;font-weight:700;font-size:13px;margin-bottom:6px;color:#1D1A4E">' + label(f) + '</span>' + hint(f) +
      '<div class="rep-body" data-k="' + esc(k) + '" data-t="repeat" data-max="' + (f.max || 30) + '">' + rows.map(function (r) { return repRowHtml(f, r); }).join('') + '</div><button type="button" class="btn sm" data-add="1"><span class="ms">add</span>Add item</button></div>';
  }
  function repRowHtml(f, r) {
    var inner = Object.keys(f.fields).map(function (sk) { return fieldHtml(sk, f.fields[sk], (r || {})[sk]); }).join('');
    return '<div class="rep-row"><div class="rep-tools"><button type="button" class="btn sm" data-up title="Move up">↑</button><button type="button" class="btn sm" data-down title="Move down">↓</button><button type="button" class="btn sm bad" data-rm title="Remove">✕</button></div><div class="rep-fields">' + inner + '</div></div>';
  }

  function sectionsHtml(k, f, list) {
    list = Array.isArray(list) ? list : [];
    var types = f.types;
    var opts = Object.keys(types).map(function (t) { return '<option value="' + t + '">' + esc(types[t].label) + '</option>'; }).join('');
    return '<div class="f secs" data-f="' + esc(k) + '"><span class="l" style="display:block;font-weight:700;font-size:15px;margin-bottom:4px;color:#1D1A4E">' + label(f) + '</span><small style="display:block;margin-bottom:12px;color:#616670">Build the page from blocks. The site header and footer are added automatically. Use ↑ ↓ to reorder.</small>' +
      '<div class="sec-body" data-k="' + esc(k) + '" data-t="sections">' + list.map(function (s) { return secCardHtml(f, s); }).join('') + '</div>' +
      '<div class="sec-add"><select class="sec-type">' + opts + '</select><button type="button" class="btn pri sm" data-addsec><span class="ms">add</span>Add section</button></div></div>';
  }
  function secCardHtml(f, s) {
    var T = f.types[s.type]; if (!T) return '';
    var title = s.title || s.eyebrow || (s.items && s.items[0] && (s.items[0].title || '')) || '';
    return '<div class="sec-card" data-type="' + esc(s.type) + '"><div class="sec-head"><span class="ms">' + esc(T.icon) + '</span><b>' + esc(T.label) + '</b><span class="sec-sum">' + esc(String(title).slice(0, 60)) + '</span><span class="sp"></span>' +
      '<button type="button" class="btn sm" data-up>↑</button><button type="button" class="btn sm" data-down>↓</button><button type="button" class="btn sm" data-toggle>Collapse</button><button type="button" class="btn sm bad" data-rm>Remove</button></div>' +
      '<div class="sec-fields">' + Object.keys(T.fields).map(function (sk) { return fieldHtml(sk, T.fields[sk], s[sk]); }).join('') + '</div></div>';
  }

  /* collect values from a container for a field map */
  function collect(root, fields) {
    var out = {};
    Object.keys(fields).forEach(function (k) {
      var el = $$('[data-k="' + k + '"]', root).filter(function (n) { return ownedBy(n, root); })[0];
      if (el) out[k] = readEl(el, fields[k]);
    });
    return out;
  }
  function ownedBy(n, root) { // direct field of `root` (not of a nested repeat/section row)
    var p = n.parentElement; while (p && p !== root) { if (p.matches('.rep-row, .sec-card')) return false; p = p.parentElement; } return p === root;
  }
  function readEl(el, f) {
    switch (f.t) {
      case 'checkbox': return el.checked;
      case 'number': return parseInt(el.value || '0', 10) || 0;
      case 'tags': return el.getAttribute('data-lines') ? el.value.split('\n').map(function (x) { return x.trim(); }).filter(Boolean) : el.value.split(',').map(function (x) { return x.trim(); }).filter(Boolean);
      case 'lines': return el.value.split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
      case 'image': return el.getAttribute('data-v') || '';
      case 'repeat': return $$(':scope > .rep-row', el).map(function (row) { return collect($('.rep-fields', row), f.fields); });
      case 'sections': return $$(':scope > .sec-card', el).map(function (card) { var t = card.getAttribute('data-type'), o = collect($('.sec-fields', card), f.types[t].fields); o.type = t; return o; });
      default: return el.value;
    }
  }

  /* wire up dynamic widgets inside a root (images, md editors, repeat buttons, icon preview) */
  function wire(root, fields, mark) {
    own(root, '.imgf').forEach(function (box) { if (!box._w) { box._w = 1; imageField(box, mark); } });
    own(root, '.f > .tb').forEach(function (tb) { var wrap = tb.parentElement; if (!wrap._w) { wrap._w = 1; mdEditor(wrap, mark); } });
    own(root, '.iconrow input').forEach(function (i) { if (!i._w) { i._w = 1; i.addEventListener('input', function () { i.previousElementSibling.textContent = i.value || 'image'; }); } });
    own(root, '.rep').forEach(function (rep) {
      if (rep._w) return; rep._w = 1; var body = $('.rep-body', rep), key = body.getAttribute('data-k');
      var def = findField(fields, key, body); if (!def) return;
      $('[data-add]', rep).onclick = function () {
        if ($$(':scope > .rep-row', body).length >= (def.max || 30)) return toast('Maximum reached', true);
        var d = document.createElement('div'); d.innerHTML = repRowHtml(def, {}); var row = d.firstChild; body.appendChild(row); wire(row, def.fields, mark); mark();
      };
      body.addEventListener('click', function (e) { rowTools(e, body, '.rep-row', mark); });
      $$(':scope > .rep-row', body).forEach(function (row) { wire(row, def.fields, mark); });
    });
    own(root, '.secs').forEach(function (sx) {
      if (sx._w) return; sx._w = 1; var body = $('.sec-body', sx), key = body.getAttribute('data-k'), def = findField(fields, key, body);
      $('[data-addsec]', sx).onclick = function () {
        var t = $('.sec-type', sx).value, d = document.createElement('div'); d.innerHTML = secCardHtml(def, { type: t }); var card = d.firstChild; body.appendChild(card);
        wire($('.sec-fields', card), def.types[t].fields, mark); mark(); card.scrollIntoView({ behavior: 'smooth', block: 'center' });
      };
      body.addEventListener('click', function (e) {
        var tg = e.target.closest('[data-toggle]'); if (tg && tg.closest('.sec-card').parentElement === body) { var c = tg.closest('.sec-card'); c.classList.toggle('collapsed'); tg.textContent = c.classList.contains('collapsed') ? 'Expand' : 'Collapse'; return; }
        rowTools(e, body, '.sec-card', mark);
      });
      $$(':scope > .sec-card', body).forEach(function (card) { var t = card.getAttribute('data-type'); wire($('.sec-fields', card), def.types[t].fields, mark); });
    });
  }
  function findField(fields, key) { return fields[key]; }
  function own(root, sel) { return $$(sel, root).filter(function (n) { return ownedBy(n, root); }); }
  function rowTools(e, body, sel, mark) {
    var b = e.target.closest('[data-up],[data-down],[data-rm]'); if (!b) return; var row = b.closest(sel); if (!row || row.parentElement !== body) return;
    if (b.hasAttribute('data-rm')) { if (sel === '.sec-card' && !confirm('Remove this section?')) return; row.remove(); }
    else if (b.hasAttribute('data-up') && row.previousElementSibling) body.insertBefore(row, row.previousElementSibling);
    else if (b.hasAttribute('data-down') && row.nextElementSibling) body.insertBefore(row.nextElementSibling, row);
    mark();
  }

  /* ---- images */
  function upload(file) {
    if (file.size > 5 * 1024 * 1024) { toast('Image must be under 5 MB', true); return Promise.reject({ handled: true }); }
    var fd = new FormData(); fd.append('file', file); return api('POST', 'uploads', fd);
  }
  function picker(onPick) {
    var m = document.createElement('div'); m.className = 'modal';
    m.innerHTML = '<div class="box"><div class="bar"><div class="grow"><h3 style="margin:0">Choose an image</h3></div><label class="btn pri" style="cursor:pointer"><span class="ms">upload</span>Upload new<input type="file" accept="image/png,image/jpeg,image/webp,image/gif" hidden/></label><button class="btn" data-close type="button">Close</button></div><div class="lib" id="lib">Loading…</div></div>';
    document.body.appendChild(m);
    var close = function () { m.remove(); }; $('[data-close]', m).onclick = close; m.addEventListener('click', function (e) { if (e.target === m) close(); });
    var pick = function (p) { close(); onPick(p); };
    $('input', m).onchange = function (e) { if (e.target.files[0]) upload(e.target.files[0]).then(function (r) { pick(r.path); }).catch(fail); };
    var site = [{ name: 'dashboard.png', path: 'assets/img/dashboard.png' }, { name: 'benchmark-before-after.png', path: 'assets/img/benchmark-before-after.png' }, { name: 'process-4-step.png', path: 'assets/img/process-4-step.png' }];
    api('GET', 'uploads').then(function (fs) {
      var all = fs.concat(site);
      $('#lib', m).innerHTML = all.map(function (f) { return '<button type="button" data-p="' + esc(f.path) + '" title="' + esc(f.name) + '"><img src="../' + esc(f.path) + '" alt=""/></button>'; }).join('');
      $$('[data-p]', m).forEach(function (b) { b.onclick = function () { pick(b.getAttribute('data-p')); }; });
    }).catch(fail);
  }
  function imageField(box, mark) {
    var draw = function () {
      var v = box.getAttribute('data-v');
      box.innerHTML = (v ? '<img src="../' + esc(v) + '" alt=""/>' : '<span class="ms" style="font-size:40px;color:#9aa1b8">image</span>') + '<div><button type="button" class="btn sm" data-a="pick">' + (v ? 'Change' : 'Choose / upload') + '</button> ' + (v ? '<button type="button" class="btn sm bad" data-a="rm">Remove</button>' : '') + '</div>';
      $('[data-a="pick"]', box).onclick = function () { picker(function (p) { box.setAttribute('data-v', p); mark(); draw(); }); };
      var rm = $('[data-a="rm"]', box); if (rm) rm.onclick = function () { box.setAttribute('data-v', ''); mark(); draw(); };
    };
    draw();
  }

  /* ---- markdown editor */
  function mdEditor(wrap, mark) {
    var ta = $('textarea', wrap), pv = $('.pv', wrap), tb = $('.tb', wrap), timer;
    var fire = function () { ta.dispatchEvent(new Event('input', { bubbles: true })); };
    var wrapSel = function (a, b, ph) { var s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e) || ph; ta.setRangeText(a + sel + b, s, e, 'select'); ta.focus(); fire(); };
    var line = function (prefix, ph) { var s = ta.selectionStart, before = ta.value.slice(0, s), nl = (before === '' || before.endsWith('\n\n')) ? '' : (before.endsWith('\n') ? '\n' : '\n\n'); ta.setRangeText(nl + prefix + (ta.value.slice(s, ta.selectionEnd) || ph) + '\n', s, ta.selectionEnd, 'end'); ta.focus(); fire(); };
    [['H2', function () { line('## ', 'Heading'); }], ['H3', function () { line('### ', 'Sub-heading'); }], ['Bold', function () { wrapSel('**', '**', 'bold text'); }], ['Italic', function () { wrapSel('*', '*', 'italic'); }],
     ['• List', function () { line('- ', 'Item'); }], ['1. List', function () { line('1. ', 'Item'); }], ['Quote', function () { line('> ', 'Quote'); }],
     ['Link', function () { var u = prompt('Link URL (https://… or a page path like contact/):'); if (u) wrapSel('[', '](' + u + ')', 'link text'); }],
     ['Image', function () { picker(function (p) { line('![Describe the image](' + p + ')', ''); }); }],
     ['CTA box', function () { line(':::callout Ready to talk? | Book a discovery call with a senior practitioner.', ''); }]].forEach(function (b) {
      var x = document.createElement('button'); x.type = 'button'; x.textContent = b[0]; x.onclick = b[1]; tb.appendChild(x); });
    var render = function () { api('POST', 'preview', { markdown: ta.value }).then(function (r) { pv.innerHTML = r.html || '<p style="color:#9aa1b8">Live preview…</p>'; }).catch(function () {}); };
    ta.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(render, 400); mark(); }); render();
  }

  /* ------------------------------------------------------------ dashboard / list */
  function dashboard() {
    api('GET', 'summary').then(function (s) {
      var cards = COLL_ORDER.map(function (k) { var m = SCHEMA.collections[k]; return '<a class="card stat" href="#/' + k + '" style="text-decoration:none"><span class="ms" style="color:#ED9010">' + m.icon + '</span><b>' + s[k].total + '</b><span>' + esc(m.label) + ' · ' + s[k].published + ' live</span></a>'; }).join('');
      var quick = ['posts', 'cases', 'testimonials', 'courses', 'services', 'pages', 'jobs'].map(function (k) { return '<a class="btn pri" href="#/' + k + '/new"><span class="ms">add</span>New ' + esc(SCHEMA.collections[k].single) + '</a>'; }).join(' ');
      frame('#/', '<h2 class="title">Dashboard</h2><p class="sub">Add and edit everything on your website. Each save regenerates the affected pages immediately; the header and footer are shared by every page.</p><div class="grid3">' + cards + '</div><div class="card"><h3 style="margin-top:0">Quick actions</h3><div class="bar">' + quick + '</div></div>');
    }).catch(fail);
  }
  function list(coll) {
    var M = SCHEMA.collections[coll], tk = M.titleKey || 'title';
    api('GET', coll).then(function (items) {
      var dk = M.date; items.sort(function (a, b) { return coll === 'courses' || coll === 'services' || coll === 'pages' ? (a.order - b.order || String(a[tk]).localeCompare(b[tk])) : String(b[dk] || '').localeCompare(String(a[dk] || '')); });
      frame('#/' + coll, '<div class="bar"><div class="grow"><h2 class="title" style="margin:0">' + esc(M.label) + '</h2></div><input type="text" id="q" placeholder="Search…" style="max-width:220px"/><select id="st" style="max-width:150px"><option value="">All statuses</option><option>published</option><option>draft</option></select><a class="btn pri" href="#/' + coll + '/new"><span class="ms">add</span>New ' + esc(M.single) + '</a></div><div id="tbl"></div>');
      var url = function (x) { return coll === 'pages' ? (x.slug === 'home' ? '' : x.slug + '/') : coll === 'testimonials' ? null : M.dir + '/' + x.slug + '/'; };
      var draw = function () {
        var q = $('#q').value.toLowerCase(), st = $('#st').value;
        var rows = items.filter(function (x) { return (!st || x.status === st) && (!q || JSON.stringify(x).toLowerCase().indexOf(q) > -1); });
        $('#tbl').innerHTML = !rows.length ? '<div class="card empty">Nothing here yet.</div>' : '<table><thead><tr><th>Title</th><th>Status</th><th></th></tr></thead><tbody>' + rows.map(function (x) {
          var sub = M.sub.map(function (s) { return x[s]; }).filter(Boolean).join(' · '), u = url(x);
          return '<tr><td><div class="t">' + esc(x[tk]) + (x.system ? ' <span class="badge sys">built-in</span>' : '') + '</div><div class="s">' + esc(String(sub).slice(0, 110)) + '</div></td><td><span class="badge ' + esc(x.status) + '">' + esc(x.status || 'published') + '</span></td><td><div class="tools">' +
            (u !== null && x.status !== 'draft' ? '<a class="btn sm" target="_blank" rel="noopener" href="../' + esc(u) + '">View</a>' : '') + '<a class="btn sm" href="#/' + coll + '/edit/' + esc(x.slug) + '">Edit</a>' + (x.system ? '' : '<button class="btn sm bad" data-del="' + esc(x.slug) + '" data-t="' + esc(x[tk]) + '">Delete</button>') + '</div></td></tr>';
        }).join('') + '</tbody></table>';
        $$('[data-del]').forEach(function (b) { b.onclick = function () { if (!confirm('Delete "' + b.getAttribute('data-t') + '"? Its page is removed from the site.')) return; api('DELETE', coll + '/' + b.getAttribute('data-del')).then(function (r) { savedToast('Deleted', r); list(coll); }).catch(fail); }; });
      };
      $('#q').oninput = draw; $('#st').onchange = draw; draw();
    }).catch(fail);
  }

  /* ------------------------------------------------------------ form */
  function form(coll, slug) {
    var M = SCHEMA.collections[coll], fields = M.fields;
    var load = slug ? api('GET', coll + '/' + slug) : Promise.resolve({});
    load.then(function (item) {
      var isNew = !slug, sys = !!item.system, listing = item.kind === 'listing';
      var keys = Object.keys(fields), mainK = keys.filter(function (k) { return !fields[k].side; }), sideK = keys.filter(function (k) { return fields[k].side; });
      if (sys) sideK = sideK.filter(function (k) { return ['slug', 'status', 'nav', 'nav_label', 'nav_order'].indexOf(k) < 0; });
      var show = function (k) { var f = fields[k]; if (f.showIf && !(f.showIf[0] === 'kind' && (item.kind || 'sections') === f.showIf[1])) return false; return true; };
      var vals = function (k) { var v = item[k]; if (v === undefined && isNew && k === 'date') v = today(); if (v === undefined && isNew && (k === 'posted')) v = today(); return v; };
      var viewUrl = coll === 'pages' ? (slug === 'home' ? '' : slug + '/') : (M.dir && coll !== 'testimonials' ? M.dir + '/' + slug + '/' : null);
      frame('#/' + coll, '<div class="bar"><div class="grow"><h2 class="title" style="margin:0">' + (isNew ? 'New ' : 'Edit ') + esc(M.single) + (sys ? ' <span class="badge sys">built-in</span>' : '') + '</h2></div><a class="btn" href="#/' + coll + '">Cancel</a>' +
        (!isNew && viewUrl !== null && item.status !== 'draft' ? '<a class="btn" target="_blank" rel="noopener" href="../' + esc(viewUrl) + '"><span class="ms">open_in_new</span>View</a>' : '') + '<button class="btn pri" id="save" type="button"><span class="ms">save</span>Save</button></div><div id="errs"></div>' +
        '<datalist id="dl_icons">' + ICONS.map(function (i) { return '<option value="' + i + '">'; }).join('') + '</datalist>' +
        '<div class="formgrid' + (coll === 'pages' ? ' wide' : '') + '"><div class="card formmain">' + (coll === 'pages' && listing ? '<div class="hint" style="margin-bottom:16px">This page lists items automatically. Edit the banner text below; sections you add appear after the list.</div>' : '') + mainK.filter(show).map(function (k) { return fieldHtml(k, fields[k], vals(k)); }).join('') + '</div>' +
        (sideK.length ? '<div class="card sticky formside">' + sideK.map(function (k) { return fieldHtml(k, fields[k], vals(k)); }).join('') + '<div class="hint">Icons: any name from <a href="https://fonts.google.com/icons" target="_blank" rel="noopener">Material Symbols</a>.</div></div>' : '') + '</div>');
      state.dirty = false; var mark = function () { state.dirty = true; };
      var mainEl = $('.formmain'), sideEl = $('.formside');
      wire(mainEl, fields, mark); if (sideEl) wire(sideEl, fields, mark);
      mainEl.addEventListener('input', mark); mainEl.addEventListener('change', mark); if (sideEl) { sideEl.addEventListener('input', mark); sideEl.addEventListener('change', mark); }
      if (isNew && fields.slug) {
        var t = $('[data-k="' + (M.titleKey || 'title') + '"]'), s = $('[data-k="slug"]'), touched = false;
        if (t && s) { s.addEventListener('input', function () { touched = true; }); t.addEventListener('input', function () { if (!touched) s.value = slugify(t.value); }); }
      }
      $('#save').onclick = function () {
        var body = Object.assign({}, collect(mainEl, pick(fields, mainK)), sideEl ? collect(sideEl, pick(fields, sideK)) : {});
        if (sys) { body.slug = slug; body.status = 'published'; }
        var btn = $('#save'); btn.disabled = true;
        (isNew ? api('POST', coll, body) : api('PUT', coll + '/' + slug, body)).then(function (saved) {
          state.dirty = false; savedToast('Saved — site pages regenerated', saved);
          if (isNew || saved.slug !== slug) location.hash = '#/' + coll + '/edit/' + saved.slug; else form(coll, saved.slug);
        }).catch(function (e) {
          btn.disabled = false; if (e && e.handled) return; var msgs = (e && e.errors && e.errors.length) ? e.errors : [e.message];
          $('#errs').innerHTML = '<div class="errbox"><b>' + esc(e.message) + '</b><ul>' + msgs.map(function (m) { return '<li>' + esc(m) + '</li>'; }).join('') + '</ul></div>';
          $$('.f.err').forEach(function (n) { n.classList.remove('err'); }); msgs.forEach(function (m) { var key = String(m).split(':')[0].split(' ')[0].split('›')[0].trim(); var n = $('.formmain [data-f="' + key + '"], .formside [data-f="' + key + '"]'); if (n) n.classList.add('err'); });
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      };
    }).catch(function (e) { fail(e); location.hash = '#/' + coll; });
  }
  function pick(fields, keys) { var o = {}; keys.forEach(function (k) { o[k] = fields[k]; }); return o; }

  /* ------------------------------------------------------------ media / settings */
  function media() {
    api('GET', 'uploads').then(function (fs) {
      frame('#/media', '<div class="bar"><div class="grow"><h2 class="title" style="margin:0">Media Library</h2><p class="sub" style="margin:4px 0 0">PNG, JPEG, WebP or GIF · up to 5 MB each.</p></div><label class="btn pri" style="cursor:pointer"><span class="ms">upload</span>Upload image<input id="up" type="file" accept="image/png,image/jpeg,image/webp,image/gif" multiple hidden/></label></div><div class="card"><div class="lib" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr))">' +
        (fs.length ? fs.map(function (f) { return '<div><img src="../' + esc(f.path) + '" alt="" style="width:100%;height:110px;object-fit:cover;border-radius:8px;border:1px solid #e2e6f0"/><div style="font-size:12px;margin:6px 0;word-break:break-all;color:#616670">' + esc(f.path) + '</div><button class="btn sm" data-copy="' + esc(f.path) + '">Copy path</button> <button class="btn sm bad" data-rm="' + esc(f.name) + '">Delete</button></div>'; }).join('') : '<p class="empty" style="grid-column:1/-1">No uploaded images yet.</p>') + '</div></div>');
      $('#up').onchange = function (e) { Promise.all(Array.prototype.map.call(e.target.files, upload)).then(function () { toast('Uploaded'); media(); }).catch(fail); };
      $$('[data-copy]').forEach(function (b) { b.onclick = function () { (navigator.clipboard ? navigator.clipboard.writeText(b.getAttribute('data-copy')) : Promise.resolve()).then(function () { toast('Path copied'); }); }; });
      $$('[data-rm]').forEach(function (b) { b.onclick = function () { if (confirm('Delete this image?')) api('DELETE', 'uploads/' + b.getAttribute('data-rm')).then(media).catch(fail); }; });
    }).catch(fail);
  }
  function settings() {
    Promise.all([api('GET', 'settings'), api('GET', 'diagnostics').catch(function (e) { if (e && e.handled) throw e; return [{ ok: false, label: 'Server check could not run', detail: (e && e.message) || 'unknown error' }]; }), api('GET', 'mail').catch(function () { return null; })]).then(function (r) {
      var s = r[0], diag = r[1], mail = r[2], fields = SCHEMA.settings;
      frame('#/settings', '<h2 class="title">Settings</h2><p class="sub">Site-wide details used by the footer, contact page and sitemap.</p><div id="errs"></div><div class="card formmain" style="margin-bottom:20px">' + Object.keys(fields).map(function (k) { return fieldHtml(k, fields[k], s[k]); }).join('') + '<button class="btn pri" id="ss" type="button">Save settings</button></div>' +
        '<div class="card" style="margin-bottom:20px"><h3 style="margin-top:0">Change admin password</h3><div class="row2"><label class="f"><span class="l">Current password</span><input type="password" id="pc" autocomplete="current-password"/></label><label class="f"><span class="l">New password (10+ characters)</span><input type="password" id="pn" autocomplete="new-password"/></label></div><button class="btn pri" id="sp" type="button">Update password</button></div>' +
        '<div class="card" style="margin-bottom:20px"><h3 style="margin-top:0">Publishing tools</h3><p class="sub" style="margin-bottom:14px">Pages regenerate automatically on every save. Use these after editing files by hand or to deploy to static hosting.</p><div class="bar"><button class="btn" id="rb" type="button"><span class="ms">refresh</span>Rebuild all pages</button><a class="btn" href="api.php?route=export"><span class="ms">download</span>Download static site (.zip)</a></div></div>' +
        (mail ? '<div class="card" style="margin-bottom:20px"><h3 style="margin-top:0">Email (SMTP)</h3><p class="sub" style="margin-bottom:12px">All website email (contact, cohort enquiries, portfolio, applications, newsletter) is sent through this server. The password is set on the server and is never shown here.</p><ul class="diag"><li class="' + (mail.configured ? 'ok' : 'no') + '"><span class="ms">' + (mail.configured ? 'check_circle' : 'error') + '</span><b>' + (mail.configured ? 'Credentials set' : 'Credentials NOT set') + '</b><span>' + esc(mail.host + ':' + mail.port + ' (' + mail.secure + ') · user ' + (mail.user || '—') + ' · password ' + (mail.password_set ? 'set' : 'missing')) + '</span></li><li class="ok"><span class="ms">alternate_email</span><b>Routing</b><span>Contact &amp; cohort enquiries → ' + esc(mail.enquiry_to) + ' · Careers &amp; portfolio → ' + esc(mail.careers_to) + ' · From ' + esc(mail.from) + '</span></li></ul><div class="row2" style="margin-top:12px"><label class="f"><span class="l">Send a test email to</span><input type="email" id="mt" placeholder="you@example.com"/></label><div style="align-self:end"><button class="btn" id="mts" type="button"><span class="ms">send</span>Send test email</button></div></div></div>' : '') +
        '<div class="card"><h3 style="margin-top:0">Server check</h3><ul class="diag">' + diag.map(function (d) { return '<li class="' + (d.ok ? 'ok' : 'no') + '"><span class="ms">' + (d.ok ? 'check_circle' : 'error') + '</span><b>' + esc(d.label) + '</b><span>' + esc(d.detail) + '</span></li>'; }).join('') + '</ul></div>');
      var mainEl = $('.formmain'); wire(mainEl, fields, function () {});
      $('#ss').onclick = function () { api('PUT', 'settings', collect(mainEl, fields)).then(function (r) { savedToast('Settings saved — site regenerated', r); }).catch(function (e) { fail(e && e.errors && e.errors[0] ? { message: e.errors.join('; ') } : e); }); };
      $('#sp').onclick = function () { api('POST', 'password', { current: $('#pc').value, 'new': $('#pn').value }).then(function () { toast('Password updated'); $('#pc').value = $('#pn').value = ''; }).catch(fail); };
      $('#rb').onclick = function () { api('POST', 'rebuild', {}).then(function (x) { toast('Rebuilt ' + x.files + ' files'); }).catch(fail); };
      if ($('#mts')) $('#mts').onclick = function () { var b = $('#mts'); b.disabled = true; api('POST', 'mail/test', { to: $('#mt').value }).then(function () { b.disabled = false; toast('Test email sent'); }).catch(function (e) { b.disabled = false; fail(e); }); };
    }).catch(fail);
  }


  /* ------------------------------------------------------------ applications (resumes) */
  function fmtDate(iso) { if (!iso) return '—'; var d = new Date(iso); return isNaN(d) ? esc(iso) : d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) + ' ' + d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' }); }
  function kb(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB'; }
  function applications(filter) {
    filter = filter || 'active';
    api('GET', 'applications?status=' + filter).then(function (d) {
      var st = d.settings;
      frame('#/applications', '<div class="bar"><div class="grow"><h2 class="title" style="margin:0">Applications</h2><p class="sub" style="margin:4px 0 0">Job applications and resumes. Files are stored privately (never publicly reachable) and are only archived, never deleted.</p></div></div>' +
        '<div class="bar" style="margin:14px 0">' + ['active', 'archived', 'all'].map(function (f) { return '<button class="btn sm ' + (f === filter ? 'pri' : '') + '" data-f="' + f + '">' + f.charAt(0).toUpperCase() + f.slice(1) + '</button>'; }).join(' ') + '</div>' +
        '<div class="card" style="padding:0;overflow-x:auto"><table><thead><tr><th>Received</th><th>Applicant</th><th>Role</th><th>Resume</th><th>Status</th><th></th></tr></thead><tbody>' +
        (d.rows.length ? d.rows.map(function (a) {
          return '<tr><td>' + fmtDate(a.created_at) + '</td><td><b>' + esc(a.name) + '</b><br/><a href="mailto:' + esc(a.email) + '">' + esc(a.email) + '</a>' + (a.phone ? '<br/>' + esc(a.phone) : '') + (a.links ? '<br/><span style="font-size:12px;color:#616670;word-break:break-all">' + esc(a.links) + '</span>' : '') + '</td><td>' + esc(a.job) + '</td><td>' +
            (a.resume ? '<a class="btn sm" href="api.php?route=applications/' + esc(a.id) + '/resume"><span class="ms">download</span>' + esc(a.resume.type) + ' · ' + kb(a.resume.size) + '</a><div style="font-size:12px;color:#616670;margin-top:4px;word-break:break-all">' + esc(a.resume.name) + '</div>' : '—') +
            (a.resume_link ? '<div style="margin-top:6px;font-size:12px"><a href="' + esc(a.resume_link) + '" target="_blank" rel="noopener noreferrer">Resume link</a></div>' : '') + '</td>' +
            '<td>' + (a.status === 'archived' ? '<span class="pill">Archived ' + fmtDate(a.archived_at) + '</span>' : '<span class="pill ok">Active</span>') + (a.notify_failed ? '<div class="pill bad" title="The email to careers@ could not be sent; the application is stored here.">Email not delivered</div>' : '') + '</td>' +
            '<td><button class="btn sm" data-arch="' + esc(a.id) + '" data-to="' + (a.status === 'archived' ? 'restore' : 'archive') + '">' + (a.status === 'archived' ? 'Restore' : 'Archive') + '</button></td></tr>' +
            (a.note ? '<tr><td></td><td colspan="5" style="color:#3b3f4a;white-space:pre-wrap;font-size:13px">' + esc(a.note) + '</td></tr>' : '');
        }).join('') : '<tr><td colspan="6" class="empty" style="padding:28px;text-align:center">No ' + (filter === 'all' ? '' : filter + ' ') + 'applications yet.</td></tr>') + '</tbody></table></div>' +
        '<div class="card" style="margin-top:20px"><h3 style="margin-top:0">Resume archival</h3><p class="sub" style="margin-bottom:12px">When enabled, active applications older than the retention period are moved to a separate private archive folder and marked Archived. They stay available here to administrators.</p>' +
        '<div class="row2"><label class="f"><span class="l"><input type="checkbox" id="ae" ' + (st.archive_enabled ? 'checked' : '') + '/> Archival enabled</span></label><label class="f"><span class="l">Retention period (days, 30–3650)</span><input type="number" id="ar" min="30" max="3650" value="' + esc(st.retention_days) + '"/></label></div>' +
        '<div class="bar"><button class="btn pri" id="as" type="button">Save archival settings</button><button class="btn" id="ar2" type="button"><span class="ms">inventory_2</span>Run archival now</button><span class="sub">' + (st.last_run ? 'Last run ' + fmtDate(st.last_run) + ' · archived ' + esc(st.last_archived) : 'Never run') + '</span></div><p class="hint" style="margin-top:10px">Runs automatically once a day if the maintenance cron job is set up (see README).</p></div>');
      $$('[data-f]').forEach(function (b) { b.onclick = function () { applications(b.getAttribute('data-f')); }; });
      $$('[data-arch]').forEach(function (b) { b.onclick = function () { api('POST', 'applications/' + b.getAttribute('data-arch') + '/' + b.getAttribute('data-to'), {}).then(function () { toast(b.getAttribute('data-to') === 'archive' ? 'Archived' : 'Restored'); applications(filter); }).catch(fail); }; });
      $('#as').onclick = function () { api('PUT', 'resume-settings', { archive_enabled: $('#ae').checked, retention_days: $('#ar').value }).then(function () { toast('Archival settings saved'); applications(filter); }).catch(fail); };
      $('#ar2').onclick = function () { if (!confirm('Archive all active applications older than the retention period now?')) return; api('POST', 'resume-settings/run', {}).then(function (r) { toast('Archived ' + r.archived + ' application(s)'); applications(filter); }).catch(fail); };
    }).catch(fail);
  }

  /* ------------------------------------------------------------ subscribers */
  function subscribers() {
    api('GET', 'subscribers').then(function (d) {
      frame('#/subscribers', '<div class="bar"><div class="grow"><h2 class="title" style="margin:0">Subscribers</h2><p class="sub" style="margin:4px 0 0">' + esc(d.counts.active) + ' active · ' + esc(d.counts.unsubscribed) + ' unsubscribed. Stored in a private text file on the server.</p></div><a class="btn" href="api.php?route=subscribers/export"><span class="ms">download</span>Export CSV</a></div>' +
        '<div class="card" style="margin:16px 0"><div class="bar"><input type="email" id="sa" placeholder="Add an email address" style="flex:1;min-width:220px"/><button class="btn pri" id="sab" type="button"><span class="ms">person_add</span>Add subscriber</button></div></div>' +
        '<div class="card" style="padding:0;overflow-x:auto"><table><thead><tr><th>Email</th><th>Subscribed</th><th>Source</th><th>Status</th><th></th></tr></thead><tbody>' +
        (d.rows.length ? d.rows.slice().reverse().map(function (s) { return '<tr><td>' + esc(s.email) + '</td><td>' + fmtDate(s.created_at) + '</td><td>' + esc(s.source) + '</td><td><span class="pill ' + (s.status === 'active' ? 'ok' : '') + '">' + esc(s.status) + '</span></td><td style="white-space:nowrap"><button class="btn sm" data-st="' + esc(s.email) + '" data-to="' + (s.status === 'active' ? 'unsubscribed' : 'active') + '">' + (s.status === 'active' ? 'Unsubscribe' : 'Resubscribe') + '</button> <button class="btn sm bad" data-rm="' + esc(s.email) + '">Remove</button></td></tr>'; }).join('') : '<tr><td colspan="5" class="empty" style="padding:28px;text-align:center">No subscribers yet.</td></tr>') + '</tbody></table></div>');
      $('#sab').onclick = function () { api('POST', 'subscribers/add', { email: $('#sa').value }).then(function () { toast('Added'); subscribers(); }).catch(fail); };
      $$('[data-st]').forEach(function (b) { b.onclick = function () { api('POST', 'subscribers/status', { email: b.getAttribute('data-st'), status: b.getAttribute('data-to') }).then(function () { subscribers(); }).catch(fail); }; });
      $$('[data-rm]').forEach(function (b) { b.onclick = function () { if (confirm('Remove ' + b.getAttribute('data-rm') + ' from the list permanently?')) api('POST', 'subscribers/remove', { email: b.getAttribute('data-rm') }).then(function () { toast('Removed'); subscribers(); }).catch(fail); }; });
    }).catch(fail);
  }

  /* ------------------------------------------------------------ newsletter */
  function newsletter(month) {
    api('GET', 'newsletter' + (month ? '?month=' + encodeURIComponent(month) : '')).then(function (d) {
      var c = d.config, hrs = []; for (var i = 0; i < 24; i++) hrs.push(i);
      var days = '<option value="0"' + (c.schedule_day === 0 ? ' selected' : '') + '>Last day of the month</option>'; for (var k = 1; k <= 28; k++) days += '<option value="' + k + '"' + (c.schedule_day === k ? ' selected' : '') + '>Day ' + k + '</option>';
      var hist = d.history.slice(0, 12);
      frame('#/newsletter', '<div class="bar"><div class="grow"><h2 class="title" style="margin:0">Monthly newsletter</h2><p class="sub" style="margin:4px 0 0">Sends subscribers the Insights articles published in the month. Content is taken as published; nothing is rewritten.</p></div></div>' +
        '<div class="card" style="margin:16px 0"><ul class="diag"><li class="' + (d.mail.configured ? 'ok' : 'no') + '"><span class="ms">' + (d.mail.configured ? 'check_circle' : 'error') + '</span><b>SMTP</b><span>' + (d.mail.configured ? 'configured' : 'not configured on the server') + '</span></li><li class="' + (d.site_url_set ? 'ok' : 'no') + '"><span class="ms">' + (d.site_url_set ? 'check_circle' : 'error') + '</span><b>Public site URL</b><span>' + (d.site_url_set ? 'set' : 'missing — set it in Settings (article links need it)') + '</span></li><li class="ok"><span class="ms">group</span><b>Active subscribers</b><span>' + esc(d.counts.active) + '</span></li><li class="' + (c.enabled ? 'ok' : 'no') + '"><span class="ms">schedule</span><b>Automatic monthly send</b><span>' + (c.enabled ? 'enabled · next: ' + esc(d.next.at) + ' (server time) for ' + esc(d.next.month) + (d.next.overdue ? ' — due now' : '') : 'disabled (you can still send manually)') + '</span></li></ul></div>' +
        '<div class="card formmain" style="margin-bottom:20px"><h3 style="margin-top:0">Settings</h3><label class="f"><span class="l"><input type="checkbox" id="ne" ' + (c.enabled ? 'checked' : '') + '/> Enable the automatic monthly send (needs the cron job, see README)</span></label>' +
        '<div class="row2"><label class="f"><span class="l">Sender name</span><input id="nf" value="' + esc(c.from_name) + '" maxlength="80"/></label><label class="f"><span class="l">Reply-to address (optional)</span><input id="nr" type="email" value="' + esc(c.reply_to) + '"/></label></div>' +
        '<label class="f"><span class="l">Subject — use {month} and {year}</span><input id="ns" value="' + esc(c.subject) + '" maxlength="160"/></label>' +
        '<label class="f"><span class="l">Intro text</span><textarea id="ni" rows="3">' + esc(c.intro) + '</textarea></label>' +
        '<label class="f"><span class="l">Footer text (an unsubscribe link is always added)</span><textarea id="nt" rows="3">' + esc(c.footer) + '</textarea></label>' +
        '<div class="row2"><label class="f"><span class="l">Send on</span><select id="nd">' + days + '</select></label><label class="f"><span class="l">At hour (server time)</span><select id="nh">' + hrs.map(function (h) { return '<option value="' + h + '"' + (c.schedule_hour === h ? ' selected' : '') + '>' + (h < 10 ? '0' : '') + h + ':00</option>'; }).join('') + '</select></label></div>' +
        '<button class="btn pri" id="nsave" type="button">Save settings</button></div>' +
        '<div class="card" style="margin-bottom:20px"><div class="bar"><h3 style="margin:0" class="grow">Articles for ' + esc(d.month) + '</h3><select id="nm">' + d.months.map(function (m) { return '<option ' + (m === d.month ? 'selected' : '') + '>' + esc(m) + '</option>'; }).join('') + '</select></div>' +
        '<p class="sub" style="margin:8px 0 12px">Published Insights articles dated in this month. Untick any you do not want included.</p>' +
        (d.articles.length ? d.articles.map(function (a) { return '<label style="display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-top:1px solid #e2e6f0"><input type="checkbox" data-art="' + esc(a.slug) + '" ' + (a.included ? 'checked' : '') + ' style="margin-top:4px"/><span><b>' + esc(a.title) + '</b><br/><span style="font-size:12px;color:#616670">' + esc(a.date) + ' · ' + esc(a.category) + '</span></span></label>'; }).join('') : '<p class="empty">No articles published in this month yet.</p>') +
        '<div class="bar" style="margin-top:14px"><button class="btn" id="nsel" type="button">Save selection</button><button class="btn" id="npv" type="button"><span class="ms">visibility</span>Preview</button><input id="nto" type="email" placeholder="Send a test to…" style="min-width:200px"/><button class="btn" id="ntb" type="button"><span class="ms">send</span>Send test</button><button class="btn pri" id="nsend" type="button"><span class="ms">mail</span>Send to all subscribers now</button></div><div id="nprog" class="hint" style="margin-top:10px"></div><div id="npreview"></div></div>' +
        '<div class="card" style="padding:0;overflow-x:auto"><table><thead><tr><th>Month</th><th>Status</th><th>Sent</th><th>Failed</th><th>How</th><th>Started</th><th>Finished</th></tr></thead><tbody>' +
        (hist.length ? hist.map(function (h) { return '<tr><td>' + esc(h.month) + '</td><td><span class="pill ' + (h.status === 'sent' ? 'ok' : (h.status === 'failed' || h.status === 'partial' ? 'bad' : '')) + '">' + esc(h.status) + '</span>' + (h.note ? '<div style="font-size:12px;color:#616670">' + esc(h.note) + '</div>' : '') + (h.last_error ? '<div style="font-size:12px;color:#B3261E">' + esc(h.last_error) + '</div>' : '') + '</td><td>' + esc(h.sent) + ' / ' + esc(h.total) + '</td><td>' + esc(h.failed) + '</td><td>' + esc(h.trigger) + '</td><td>' + fmtDate(h.started_at) + '</td><td>' + fmtDate(h.finished_at) + '</td></tr>'; }).join('') : '<tr><td colspan="7" class="empty" style="padding:24px;text-align:center">Nothing sent yet.</td></tr>') + '</tbody></table></div>');
      var mval = d.month, excluded = function () { return $$('[data-art]').filter(function (x) { return !x.checked; }).map(function (x) { return x.getAttribute('data-art'); }); };
      var cfgBody = function () { return { enabled: $('#ne').checked, from_name: $('#nf').value, reply_to: $('#nr').value, subject: $('#ns').value, intro: $('#ni').value, footer: $('#nt').value, schedule_day: $('#nd').value, schedule_hour: $('#nh').value, month: mval, month_excluded: excluded() }; };
      var err = function (e) { fail(e && e.errors && e.errors[0] ? { message: e.errors.join('; ') } : e); };
      $('#nm').onchange = function () { newsletter($('#nm').value); };
      $('#nsave').onclick = function () { api('PUT', 'newsletter', cfgBody()).then(function () { toast('Newsletter settings saved'); newsletter(mval); }).catch(err); };
      $('#nsel').onclick = function () { api('PUT', 'newsletter', cfgBody()).then(function () { toast('Selection saved'); }).catch(err); };
      $('#npv').onclick = function () { api('PUT', 'newsletter', cfgBody()).then(function () { return api('POST', 'newsletter/preview', { month: mval }); }).then(function (p) { $('#npreview').innerHTML = '<p class="sub" style="margin:14px 0 6px"><b>Subject:</b> ' + esc(p.subject) + ' · ' + esc(p.articles) + ' article(s)</p><iframe sandbox="" style="width:100%;height:560px;border:1px solid #e2e6f0;border-radius:8px;background:#fff" title="Newsletter preview"></iframe>'; $('#npreview iframe').srcdoc = p.html; }).catch(err); };
      $('#ntb').onclick = function () { api('PUT', 'newsletter', cfgBody()).then(function () { return api('POST', 'newsletter/test', { to: $('#nto').value, month: mval }); }).then(function () { toast('Test email sent'); }).catch(err); };
      $('#nsend').onclick = function () {
        if (!confirm('Send the ' + mval + ' newsletter to all ' + d.counts.active + ' active subscriber(s) now? This can only be done once per month.')) return;
        var b = $('#nsend'); b.disabled = true; var pr = $('#nprog');
        api('PUT', 'newsletter', cfgBody()).then(function () {
          (function step() { api('POST', 'newsletter/send', { month: mval }).then(function (r) {
            if (r.status === 'in_progress') { pr.textContent = 'Sending… ' + r.sent + ' delivered, ' + r.remaining + ' to go'; return step(); }
            b.disabled = false; pr.textContent = ''; toast(r.message || ('Finished: ' + r.status + ' (' + (r.sent || 0) + ' delivered' + (r.failed ? ', ' + r.failed + ' failed' : '') + ')')); newsletter(mval);
          }).catch(function (e) { b.disabled = false; pr.textContent = ''; fail(e); }); })();
        }).catch(function (e) { b.disabled = false; err(e); });
      };
    }).catch(fail);
  }

  /* ------------------------------------------------------------ router */
  function route() {
    var h = location.hash || '#/', p = h.replace(/^#\//, '').split('/');
    if (h === '#/' || h === '#') return dashboard();
    if (SCHEMA.collections[p[0]]) { if (!p[1]) return list(p[0]); if (p[1] === 'new') return form(p[0]); if (p[1] === 'edit' && p[2]) return form(p[0], decodeURIComponent(p[2])); }
    if (p[0] === 'media') return media(); if (p[0] === 'settings') return settings(); if (p[0] === 'applications') return applications(); if (p[0] === 'subscribers') return subscribers(); if (p[0] === 'newsletter') return newsletter(); dashboard();
  }
  function start() {
    api('GET', 'me').then(function (m) {
      if (m.setup) return showLogin(true, m.needs_key);
      if (!m.auth) return showLogin();
      return api('GET', 'schema').then(function (s) { SCHEMA = s; route(); });
    }).catch(fail);
  }
  window.addEventListener('hashchange', function () {
    if (!SCHEMA) return; if (state.dirty && !confirm('You have unsaved changes. Leave this page?')) { location.hash = state.last; return; }
    state.dirty = false; state.last = location.hash; route();
  });
  window.addEventListener('beforeunload', function (e) { if (state.dirty) { e.preventDefault(); e.returnValue = ''; } });
  start();
})();
