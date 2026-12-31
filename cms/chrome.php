<?php
/* Server-rendered site header + footer (a faithful port of assets/js/layout.js).
 * Rendering these in PHP means every internal link exists in the static HTML, so search engines and AI crawlers that do not run
 * JavaScript can follow the navigation. layout.js now only wires the mobile menu (and still renders the chrome for old, un-rebuilt pages). */

function tfl_chrome_cfg() {
    $c = tfl_ctx(); $st = $c['settings']; $nav = [];
    foreach ($c['pages'] ?? [] as $p) if (!empty($p['nav']) && empty($p['system'])) $nav[] = ['label' => $p['nav_label'] ?: $p['title'], 'href' => $p['slug'] . '/index.html', 'order' => (int)$p['nav_order']];
    usort($nav, function ($a, $b) { return $a['order'] <=> $b['order']; });
    return ['nav' => $nav, 'st' => $st, 'courses' => sort_order($c['courses'] ?? []), 'services' => sort_order($c['services'] ?? [])];
}

const TFL_LOGO_SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 250 60" class="h-10 w-auto" role="img" aria-label="The Final Leap — 10X Engineering &amp; AI"><g transform="translate(4,10)"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></g><text x="56" y="32" font-family="\'Plus Jakarta Sans\',Arial,sans-serif" font-weight="800" font-size="21" fill="#1D1A4E" letter-spacing="-0.5">The Final Leap</text><text x="57" y="46" font-family="\'Roboto Flex\',Arial,sans-serif" font-weight="600" font-size="9.5" fill="#ED9010" letter-spacing="1.3">10X ENGINEERING &amp; AI</text></svg>';
const TFL_MARK_SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" class="h-9 w-9" aria-hidden="true"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></svg>';

function tfl_header($page, $pre) {
    $cfg = tfl_chrome_cfg(); $u = function ($p) use ($pre) { return $pre . $p; };
    $NAV = [['home', 'Home', 'index.html'], ['about', 'About Us', 'about-us/index.html'], ['consulting', 'Consulting', 'consulting/index.html'], ['training', 'Training', 'training/index.html'], ['case-studies', 'Case Studies', 'case-studies/index.html'], ['insights', 'Insights', 'insights/index.html'], ['careers', 'Careers', 'careers/index.html']];
    foreach ($cfg['nav'] as $n) array_splice($NAV, count($NAV) - 1, 0, [['x-' . $n['href'], e($n['label']), $n['href']]]);
    $CTA = $u('contact/index.html#booking-form'); $links = ''; $dlinks = '';
    foreach ($NAV as $n) {
        $on = $n[0] === $page || (strpos($n[0], 'x-') === 0 && explode('/', $n[2])[0] === $page);
        $links .= '<a href="' . $u($n[2]) . '" class="whitespace-nowrap text-label-md font-label-md pb-1 transition-colors ' . ($on ? 'text-primary font-semibold border-b-2 border-primary' : 'text-on-surface-variant font-medium hover:text-text-heading') . '"' . ($on ? ' aria-current="page"' : '') . '>' . $n[1] . '</a>';
        $don = $n[0] === $page;
        $dlinks .= '<a href="' . $u($n[2]) . '" class="block py-3 text-label-md font-label-md border-b border-border-subtle/70 ' . ($don ? 'text-primary font-semibold' : 'text-on-surface-variant font-medium') . '">' . $n[1] . '</a>';
    }
    return '<a class="tfl-skip" href="#main-content">Skip to main content</a>'
        . '<header class="sticky top-0 z-50 bg-white/95 backdrop-blur-md border-b border-border-subtle shadow-[0_4px_20px_-2px_rgba(29,26,78,0.06)]">'
        . '<div class="flex justify-between items-center gap-4 w-full px-6 lg:px-12 max-w-7xl mx-auto h-20">'
        . '<a href="' . $u('index.html') . '" class="flex items-center shrink-0 transition-transform active:scale-[0.98]">' . TFL_LOGO_SVG . '</a>'
        . '<nav class="hidden lg:flex items-center gap-7" aria-label="Primary">' . $links . '</nav>'
        . '<div class="flex items-center gap-3">'
        . '<a href="' . $CTA . '" class="hidden sm:inline-flex items-center justify-center whitespace-nowrap bg-primary hover:bg-[#163CA0] text-white text-body-sm font-semibold px-5 py-2.5 rounded-lg shadow-sm transition-all active:scale-[0.98]">Book a Discovery Call</a>'
        . '<button id="tfl-menu-btn" type="button" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="tfl-drawer" class="lg:hidden p-2 rounded-lg text-text-heading hover:bg-surface-alt-ice"><span class="material-symbols-outlined text-3xl" id="tfl-menu-icon" aria-hidden="true">menu</span></button>'
        . '</div></div>'
        . '<div id="tfl-drawer" class="hidden lg:hidden border-t border-border-subtle bg-white px-6 pb-5 pt-2 shadow-lg">' . $dlinks
        . '<a href="' . $CTA . '" class="mt-4 block text-center bg-primary text-white text-body-sm font-semibold py-3 rounded-lg">Book a Discovery Call</a></div></header>';
}

function tfl_footer($pre) {
    $cfg = tfl_chrome_cfg(); $st = $cfg['st']; $u = function ($p) use ($pre) { return $pre . $p; }; $CTA = $u('contact/index.html#booking-form');
    $email = $st['email'] ?: 'support@thefinalleap.top'; $phone = $st['phone'] ?: '+91 20 3502 7964'; $hours = $st['hours'] ?: 'Mon–Sat, 9 AM – 7 PM IST';
    $tagline = $st['tagline'] ?: 'Precision enterprise consulting, forward-deployed engineering, and verifiable outcome delivery for global software teams.';
    $linkedin = $st['linkedin'] ?: 'https://linkedin.com';
    $offices = !empty($st['offices']) ? $st['offices'] : [
        ['tag' => 'HQ', 'country' => 'India (Engineering Center)', 'address' => 'RH 25, Phase 3, Manjri Greens, Manjri BK, Pune, MH, India – 412307'],
        ['tag' => 'AMER', 'country' => 'United States', 'address' => '100 Montgomery St, Suite 1800, San Francisco, CA 94104, USA'],
        ['tag' => 'EMEA', 'country' => 'Germany', 'address' => 'Taunusanlage 8, 60329 Frankfurt am Main, Germany'],
        ['tag' => 'APAC', 'country' => 'New Zealand', 'address' => '188 Quay Street, Auckland CBD, Auckland 1010, New Zealand']];
    $courses = []; foreach ($cfg['courses'] as $c) $courses[] = [e($c['title']), 'training/' . $c['slug'] . '/index.html']; if (!$courses) $courses = [['Training Programs', 'training/index.html']];
    $services = []; foreach ($cfg['services'] as $c) $services[] = [e($c['title']), 'consulting/' . $c['slug'] . '/index.html']; if (!$services) $services = [['Consulting', 'consulting/index.html']];
    $explore = [['About Us', 'about-us/index.html'], ['Consulting', 'consulting/index.html'], ['Training', 'training/index.html'], ['Case Studies', 'case-studies/index.html'], ['Insights', 'insights/index.html'], ['Start Free (Students)', 'start/'], ['Free Courses', 'free/'], ['Extensions', 'extensions/'], ['Careers', 'careers/index.html'], ['Contact', 'contact/index.html']];
    foreach ($cfg['nav'] as $n) array_splice($explore, count($explore) - 2, 0, [[e($n['label']), $n['href']]]);
    $company = array_merge($services, [['Our Methodology', 'methodology/index.html'], ['Open Roles', 'careers/index.html#open-roles'], ['Security &amp; Compliance', 'legal/index.html#security']]);
    $col = function ($title, $items) use ($u) {
        $o = '<p class="text-label-eyebrow font-label-eyebrow text-white uppercase tracking-wider mb-4">' . $title . '</p><ul class="space-y-2.5 text-body-sm">';   // a label, not a heading: keeps the page's heading outline valid
        foreach ($items as $i) $o .= '<li><a class="text-outline-variant hover:text-white transition-colors" href="' . $u($i[1]) . '">' . $i[0] . '</a></li>';
        return $o . '</ul>';
    };
    $off = '';
    foreach ($offices as $o) $off .= '<div class="p-4 rounded-lg bg-white/5 border border-white/10 hover:border-white/20 transition-colors"><div class="flex items-center gap-2 text-white font-semibold text-label-md mb-2"><span class="material-symbols-outlined text-accent-gold-warning text-lg" aria-hidden="true">location_on</span><span>' . e($o['country']) . '</span><span class="ml-auto text-[10px] tracking-wider text-accent-gold-warning font-mono">' . e($o['tag'] ?? '') . '</span></div><p class="text-body-sm text-outline-variant leading-relaxed">' . e($o['address'] ?? '') . '</p></div>';
    return '<footer class="bg-text-heading text-outline-variant"><div class="w-full px-6 lg:px-12 max-w-7xl mx-auto py-16">'
        . '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 mb-12">'
        . '<div class="lg:col-span-5"><a href="' . $u('index.html') . '" class="flex items-center gap-3 mb-4">' . TFL_MARK_SVG . '<span class="text-headline-sm font-bold text-white tracking-tight">The Final Leap</span></a>'
        . '<p class="text-body-sm leading-relaxed max-w-sm mb-6">' . e($tagline) . '</p>'
        . '<ul class="space-y-2.5 text-body-sm">'
        . '<li class="flex items-center gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-[18px]" aria-hidden="true">mail</span><a class="text-white hover:text-accent-gold-warning transition-colors" href="mailto:' . e($email) . '">' . e($email) . '</a></li>'
        . '<li class="flex items-center gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-[18px]" aria-hidden="true">call</span><a class="text-white hover:text-accent-gold-warning transition-colors" href="tel:' . e(preg_replace('/[^+0-9]/', '', $phone)) . '">' . e($phone) . '</a></li>'
        . '<li class="flex items-center gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-[18px]" aria-hidden="true">schedule</span><span>' . e($hours) . '</span></li></ul>'
        . '<a href="' . $CTA . '" class="inline-flex items-center mt-6 text-white text-body-sm font-semibold hover:text-accent-gold-warning transition-colors">Book a Discovery Call<span class="material-symbols-outlined ml-1.5 text-sm" aria-hidden="true">arrow_forward</span></a></div>'
        . '<div class="lg:col-span-2">' . $col('Explore', $explore) . '</div>'
        . '<div class="lg:col-span-2">' . $col('Programs', $courses) . '</div>'
        . '<div class="lg:col-span-3">' . $col('Company', $company) . '</div>'
        . '</div>'
        . '<div class="mb-10"><span class="block mb-4 text-label-eyebrow uppercase tracking-wider font-mono text-accent-gold-warning">Global Operational Presence</span>'
        . '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">' . $off . '</div></div>'
        . '<div class="pt-8 border-t border-white/10 flex flex-col md:flex-row items-center justify-between gap-4 text-xs">'
        . '<div>© <span data-year>' . date('Y') . '</span> The Final Leap. All rights reserved.</div>'
        . '<div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">'
        . '<a class="hover:text-white transition-colors" href="' . $u('legal/index.html#privacy') . '">Privacy Policy</a>'
        . '<a class="hover:text-white transition-colors" href="' . $u('legal/index.html#terms') . '">Terms of Service</a>'
        . '<a class="hover:text-white transition-colors" href="' . $u('legal/index.html#security') . '">Security</a>'
        . '<a class="hover:text-white transition-colors" href="' . $u('legal/index.html#compliance') . '">Compliance</a>'
        . '<a class="hover:text-white transition-colors inline-flex items-center gap-1" href="' . e($linkedin) . '" target="_blank" rel="noopener noreferrer"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">public</span>LinkedIn</a>'
        . '</div></div></div></footer>';
}
