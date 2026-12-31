/* Shared site header + footer. Edit here and every page updates.
   Usage in a page:  <script src="…/assets/js/layout.js" data-part="header"></script>
                     <script src="…/assets/js/layout.js" data-part="footer"></script>
   <body data-page="home|about|consulting|training|case-studies|insights|careers|contact"> highlights the active link. */
(function () {
  var s = document.currentScript;
  if (!s) return;
  var part = s.getAttribute('data-part');
  function wireMenu() {
    var b = document.getElementById('tfl-menu-btn'), d = document.getElementById('tfl-drawer'), i = document.getElementById('tfl-menu-icon');
    if (!b || !d) return;
    function set(open) { d.classList.toggle('hidden', !open); b.setAttribute('aria-expanded', open); if (i) i.textContent = open ? 'close' : 'menu'; }
    b.addEventListener('click', function () { set(d.classList.contains('hidden')); });
    d.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
    window.addEventListener('resize', function () { if (window.innerWidth >= 1024) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !d.classList.contains('hidden')) { set(false); b.focus(); } });
  }
  if (!part) {                                   // header + footer are already in the HTML (rendered by the server): only wire behaviour
    var y = String(new Date().getFullYear()); [].slice.call(document.querySelectorAll('[data-year]')).forEach(function (n) { n.textContent = y; });
    wireMenu(); return;
  }
  /* Legacy mode (pages not rebuilt yet): data-part="header|footer" renders the chrome with document.write, as before. */
  var R = s.src.replace(/assets\/js\/layout\.js.*$/, '');            // site root, works on file:// and http://
  var page = document.body.getAttribute('data-page') || '';
  var C = window.TFL_CONFIG || {};
  var esc = function (x) { return String(x == null ? '' : x).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); };
  var u = function (p) { return R + p; };

  var NAV = [
    ['home', 'Home', 'index.html'], ['about', 'About Us', 'about-us/index.html'],
    ['consulting', 'Consulting', 'consulting/index.html'], ['training', 'Training', 'training/index.html'],
    ['case-studies', 'Case Studies', 'case-studies/index.html'], ['insights', 'Insights', 'insights/index.html'],
    ['careers', 'Careers', 'careers/index.html']
  ];
  (C.nav || []).forEach(function (n) { NAV.splice(NAV.length - 1, 0, ['x-' + n.href, esc(n.label), n.href]); });   // pages flagged "show in menu" go before Careers
  var CTA = u('contact/index.html#booking-form');

  var LOGO = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 250 60" class="h-10 w-auto" role="img" aria-label="The Final Leap — 10X Engineering & AI">' +
    '<g transform="translate(4,10)"><rect width="40" height="40" rx="10" fill="#1E4EC4"/>' +
    '<path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/>' +
    '<polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></g>' +
    '<text x="56" y="32" font-family="\'Plus Jakarta Sans\',Arial,sans-serif" font-weight="800" font-size="21" fill="#1D1A4E" letter-spacing="-0.5">The Final Leap</text>' +
    '<text x="57" y="46" font-family="\'Roboto Flex\',Arial,sans-serif" font-weight="600" font-size="9.5" fill="#ED9010" letter-spacing="1.3">10X ENGINEERING &amp; AI</text></svg>';
  var MARK = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" class="h-9 w-9" aria-hidden="true"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></svg>';

  function header() {
    var links = NAV.map(function (n) {
      var on = n[0] === page || (n[0].indexOf('x-') === 0 && n[2].split('/')[0] === page);
      return '<a href="' + u(n[2]) + '" class="whitespace-nowrap text-label-md font-label-md pb-1 transition-colors ' +
        (on ? 'text-primary font-semibold border-b-2 border-primary' : 'text-on-surface-variant font-medium hover:text-text-heading') + '"' +
        (on ? ' aria-current="page"' : '') + '>' + n[1] + '</a>';
    }).join('');
    var dlinks = NAV.map(function (n) {
      var on = n[0] === page;
      return '<a href="' + u(n[2]) + '" class="block py-3 text-label-md font-label-md border-b border-border-subtle/70 ' +
        (on ? 'text-primary font-semibold' : 'text-on-surface-variant font-medium') + '">' + n[1] + '</a>';
    }).join('');
    return '<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-border-subtle shadow-[0_4px_20px_-2px_rgba(29,26,78,0.06)]">' +
      '<div class="flex justify-between items-center gap-4 w-full px-6 lg:px-12 max-w-7xl mx-auto h-20">' +
      '<a href="' + u('index.html') + '" class="flex items-center shrink-0 transition-transform active:scale-[0.98]">' + LOGO + '</a>' +
      '<nav class="hidden lg:flex items-center gap-7" aria-label="Primary">' + links + '</nav>' +
      '<div class="flex items-center gap-3">' +
        '<a href="' + CTA + '" class="hidden sm:inline-flex items-center justify-center whitespace-nowrap bg-primary hover:bg-[#163CA0] text-white text-body-sm font-semibold px-5 py-2.5 rounded-lg shadow-sm transition-all active:scale-[0.98]">Book a Discovery Call</a>' +
        '<button id="tfl-menu-btn" type="button" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="tfl-drawer" class="lg:hidden p-2 rounded-lg text-text-heading hover:bg-surface-alt-ice"><span class="material-symbols-outlined text-3xl" id="tfl-menu-icon">menu</span></button>' +
      '</div></div>' +
      '<div id="tfl-drawer" class="hidden lg:hidden border-t border-border-subtle bg-white px-6 pb-5 pt-2 shadow-lg">' + dlinks +
      '<a href="' + CTA + '" class="mt-4 block text-center bg-primary text-white text-body-sm font-semibold py-3 rounded-lg">Book a Discovery Call</a></div></header>';
  }

  function col(title, items) {
    return '<h4 class="text-label-eyebrow font-label-eyebrow text-white uppercase tracking-wider mb-4">' + title + '</h4><ul class="space-y-2.5 text-body-sm">' +
      items.map(function (i) { return '<li><a class="text-outline-variant hover:text-white transition-colors" href="' + u(i[1]) + '">' + i[0] + '</a></li>'; }).join('') + '</ul>';
  }
  function office(tag, name, addr) {
    return '<div class="p-4 rounded-lg bg-white/5 border border-white/10 hover:border-white/20 transition-colors"><div class="flex items-center gap-2 text-white font-semibold text-label-md mb-2">' +
      '<span class="material-symbols-outlined text-accent-gold-warning text-lg">location_on</span><span>' + name + '</span><span class="ml-auto text-[10px] tracking-wider text-accent-gold-warning font-mono">' + tag + '</span></div>' +
      '<p class="text-body-sm text-outline-variant leading-relaxed">' + addr + '</p></div>';
  }
  function footer() {
    var email = C.email || 'support@thefinalleap.top', phone = C.phone || '+91 20 3502 7964', hours = C.hours || 'Mon–Sat, 9 AM – 7 PM IST';
    var tagline = C.tagline || 'Precision enterprise consulting, forward-deployed engineering, and verifiable outcome delivery for global software teams.';
    var linkedin = C.linkedin || 'https://linkedin.com';
    var offices = (C.offices && C.offices.length) ? C.offices : [
      { tag: 'HQ', country: 'India (Engineering Center)', address: 'RH 25, Phase 3, Manjri Greens, Manjri BK, Pune, MH, India – 412307' },
      { tag: 'AMER', country: 'United States', address: '100 Montgomery St, Suite 1800, San Francisco, CA 94104, USA' },
      { tag: 'EMEA', country: 'Germany', address: 'Taunusanlage 8, 60329 Frankfurt am Main, Germany' },
      { tag: 'APAC', country: 'New Zealand', address: '188 Quay Street, Auckland CBD, Auckland 1010, New Zealand' }];
    var courses = (C.courses && C.courses.length) ? C.courses.map(function (c) { return [esc(c.title), 'training/' + c.slug + '/index.html']; }) : [['Training Programs', 'training/index.html']];
    var services = (C.services && C.services.length) ? C.services.map(function (c) { return [esc(c.title), 'consulting/' + c.slug + '/index.html']; }) : [['Consulting', 'consulting/index.html']];
    var explore = [['About Us','about-us/index.html'],['Consulting','consulting/index.html'],['Training','training/index.html'],['Case Studies','case-studies/index.html'],['Insights','insights/index.html'],['Careers','careers/index.html'],['Contact','contact/index.html']];
    (C.nav || []).forEach(function (n) { explore.splice(explore.length - 2, 0, [esc(n.label), n.href]); });
    var company = services.concat([['Our Methodology','methodology/index.html'],['Open Roles','careers/index.html#open-roles'],['Security &amp; Compliance','legal/index.html#security']]);
    return '<footer class="bg-text-heading text-outline-variant"><div class="w-full px-6 lg:px-12 max-w-7xl mx-auto py-16">' +
      '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 mb-12">' +
        '<div class="lg:col-span-5"><a href="' + u('index.html') + '" class="flex items-center gap-3 mb-4">' + MARK + '<span class="text-headline-sm font-bold text-white tracking-tight">The Final Leap</span></a>' +
          '<p class="text-body-sm leading-relaxed max-w-sm mb-6">' + esc(tagline) + '</p>' +
          '<ul class="space-y-2.5 text-body-sm">' +
          '<li class="flex items-center gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-[18px]">mail</span><a class="text-white hover:text-accent-gold-warning transition-colors" href="mailto:' + esc(email) + '">' + esc(email) + '</a></li>' +
          '<li class="flex items-center gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-[18px]">call</span><a class="text-white hover:text-accent-gold-warning transition-colors" href="tel:' + esc(phone.replace(/[^+0-9]/g, '')) + '">' + esc(phone) + '</a></li>' +
          '<li class="flex items-center gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-[18px]">schedule</span><span>' + esc(hours) + '</span></li></ul>' +
          '<a href="' + CTA + '" class="inline-flex items-center mt-6 text-white text-body-sm font-semibold hover:text-accent-gold-warning transition-colors">Book a Discovery Call<span class="material-symbols-outlined ml-1.5 text-sm">arrow_forward</span></a></div>' +
        '<div class="lg:col-span-2">' + col('Explore', explore) + '</div>' +
        '<div class="lg:col-span-2">' + col('Programs', courses) + '</div>' +
        '<div class="lg:col-span-3">' + col('Company', company) + '</div>' +
      '</div>' +
      '<div class="mb-10"><span class="block mb-4 text-label-eyebrow uppercase tracking-wider font-mono text-accent-gold-warning">Global Operational Presence</span>' +
        '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">' + offices.map(function (o) { return office(esc(o.tag || ''), esc(o.country), esc(o.address || '')); }).join('') + '</div></div>' +
      '<div class="pt-8 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-4 text-xs">' +
        '<div>© ' + new Date().getFullYear() + ' The Final Leap. All rights reserved.</div>' +
        '<div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">' +
          '<a class="hover:text-white transition-colors" href="' + u('legal/index.html#privacy') + '">Privacy Policy</a>' +
          '<a class="hover:text-white transition-colors" href="' + u('legal/index.html#terms') + '">Terms of Service</a>' +
          '<a class="hover:text-white transition-colors" href="' + u('legal/index.html#security') + '">Security</a>' +
          '<a class="hover:text-white transition-colors" href="' + u('legal/index.html#compliance') + '">Compliance</a>' +
          '<a class="hover:text-white transition-colors inline-flex items-center gap-1" href="' + esc(linkedin) + '" target="_blank" rel="noopener noreferrer"><span class="material-symbols-outlined text-[16px]">public</span>LinkedIn</a>' +
        '</div></div></div></footer>';
  }

  document.write(part === 'header' ? header() : footer());

  if (part === 'header') document.addEventListener('DOMContentLoaded', wireMenu);
})();
