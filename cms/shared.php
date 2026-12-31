<?php
/* Shared resources for every Final Leap site and subdomain.
 *
 * Writes public_html/shared/v1/ (public, immutable-by-version):
 *   chrome.css chrome.js      full header + footer styles/behaviour (self-contained, .tfl-* only)
 *   bar.css bar.js            thin "network bar" + legal strip for product apps that keep their own header/footer
 *   tokens.css                brand design tokens (--tfl-*)
 *   header.html footer.html   server-side fragments with absolute URLs (for static pages / PHP includes)
 *   chrome.json               single source of nav, products, footer columns, contact, offices, legal links
 *   brand/                    logo, mark, favicon
 *   manifest.json             sha1 of every file (apps can pin / verify)
 * Everything is generated from the same CMS data as the main site (cms/content/*.json via cms/chrome.php), so one edit reaches all sites.
 * Sources live in cms/shared-src/ (blocked from the web). Private programs (headofengg, aihead, codility) are never listed (spec G4).
 */

const TFL_SHARED_DIR = 'shared/v1';
const TFL_SHARED_FALLBACK_BASE = 'https://thefinalleap.top';

function tfl_shared_base() {
    $b = rtrim((string)(tfl_ctx()['settings']['site_url'] ?? ''), '/');
    return $b !== '' ? $b : TFL_SHARED_FALLBACK_BASE;
}

/** Public product subdomains (G5), read from the Product Suite cards on the home page so the CMS stays the single source. */
function tfl_shared_products() {
    $out = [];
    foreach (tfl_ctx()['pages'] ?? [] as $p) {
        if (($p['slug'] ?? '') !== 'home') continue;
        foreach ($p['sections'] ?? [] as $s) {
            if (($s['type'] ?? '') !== 'cards' || ($s['anchor'] ?? '') !== 'products') continue;
            foreach ($s['items'] ?? [] as $it) {
                $u = (string)($it['link_url'] ?? '');
                if (!preg_match('~^https://([a-z0-9-]+\.thefinalleap\.top)/?$~i', $u, $m)) continue;
                if (preg_match('~^(headofengg|aihead|codility)\.~i', $m[1])) continue;             // G4: never public
                $short = ['assess' => 'Skills and aptitude discovery', 'excellence' => 'Delivery telemetry and DORA scorecards', 'aisdlc' => 'An AI-first software lifecycle', 'studio' => 'A discovery arcade for young learners', 'academy' => 'Self-paced learning and certificates', 'leapstars' => 'Multi-tier referral programs'];
                $blurb = $short[explode('.', strtolower($m[1]))[0]] ?? trim((string)($it['tag'] ?? ''));
                $out[] = ['name' => (string)$it['title'], 'host' => strtolower($m[1]), 'url' => rtrim($u, '/') . '/', 'blurb' => $blurb];
            }
        }
    }
    return $out;
}

function tfl_shared_svg($svg, $cls) { return $svg; }

/** Absolute-URL header fragment (same markup/classes as the stylesheet in chrome.css). */
function tfl_shared_header() {
    $cfg = tfl_chrome_cfg(); $base = tfl_shared_base();
    $u = function ($p) use ($base) { return e($base . '/' . $p); };
    $NAV = [['Home', ''], ['About Us', 'about-us/'], ['Consulting', 'consulting/'], ['Training', 'training/'], ['Case Studies', 'case-studies/'], ['Insights', 'insights/'], ['Careers', 'careers/']];
    foreach ($cfg['nav'] as $n) array_splice($NAV, count($NAV) - 1, 0, [[$n['label'], $n['slug'] ?? preg_replace('~/index\.html$~', '/', $n['href'])]]);
    $CTA = $u('contact/#booking-form'); $links = ''; $dlinks = '';
    foreach ($NAV as $n) { $links .= '<a href="' . $u($n[1]) . '">' . e($n[0]) . '</a>'; $dlinks .= '<a href="' . $u($n[1]) . '">' . e($n[0]) . '</a>'; }
    $logo = str_replace('class="h-10 w-auto"', 'class="tfl-logo-svg"', TFL_LOGO_SVG);
    return '<header class="tfl-head">' . "\n"
        . '  <div class="tfl-head-bar">' . "\n"
        . '    <a class="tfl-logo" href="' . $u('') . '" aria-label="The Final Leap — home">' . $logo . '</a>' . "\n"
        . '    <nav class="tfl-nav" aria-label="Primary">' . $links . '</nav>' . "\n"
        . '    <div class="tfl-head-actions">' . "\n"
        . '      <a class="tfl-cta tfl-cta-head" href="' . $CTA . '">Book a Discovery Call</a>' . "\n"
        . '      <button id="tflMenuBtn" type="button" class="tfl-iconbtn" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="tflDrawer"><span class="tfl-ms" id="tflMenuIcon" aria-hidden="true">menu</span></button>' . "\n"
        . '    </div>' . "\n"
        . '  </div>' . "\n"
        . '  <div id="tflDrawer" class="tfl-drawer">' . $dlinks . '<a class="tfl-cta" href="' . $CTA . '">Book a Discovery Call</a></div>' . "\n"
        . '</header>' . "\n";
}

/** The footer link columns, as data (also published in chrome.json). */
function tfl_shared_footer_data() {
    $cfg = tfl_chrome_cfg(); $st = $cfg['st'];
    $explore = [['About Us', 'about-us/'], ['Consulting', 'consulting/'], ['Training', 'training/'], ['Case Studies', 'case-studies/'], ['Insights', 'insights/'], ['Start Free (Students)', 'start/'], ['Free Courses', 'free/'], ['Extensions', 'extensions/'], ['Careers', 'careers/'], ['Contact', 'contact/']];
    foreach ($cfg['nav'] as $n) array_splice($explore, count($explore) - 2, 0, [[$n['label'], $n['slug'] ?? preg_replace('~/index\.html$~', '/', $n['href'])]]);
    $programs = []; foreach ($cfg['courses'] as $c) $programs[] = [$c['title'], 'training/' . $c['slug'] . '/']; if (!$programs) $programs = [['Training Programs', 'training/']];
    $services = []; foreach ($cfg['services'] as $c) $services[] = [$c['title'], 'consulting/' . $c['slug'] . '/']; if (!$services) $services = [['Consulting', 'consulting/']];
    $company = array_merge($services, [['Our Methodology', 'methodology/'], ['Open Roles', 'careers/#open-roles'], ['Security & Compliance', 'legal/#security']]);
    $offices = !empty($st['offices']) ? $st['offices'] : [
        ['tag' => 'HQ', 'country' => 'India (Engineering Center)', 'address' => 'RH 25, Phase 3, Manjri Greens, Manjri BK, Pune, MH, India – 412307'],
        ['tag' => 'AMER', 'country' => 'United States', 'address' => '100 Montgomery St, Suite 1800, San Francisco, CA 94104, USA'],
        ['tag' => 'EMEA', 'country' => 'Germany', 'address' => 'Taunusanlage 8, 60329 Frankfurt am Main, Germany'],
        ['tag' => 'APAC', 'country' => 'New Zealand', 'address' => '188 Quay Street, Auckland CBD, Auckland 1010, New Zealand']];
    return [
        'email' => $st['email'] ?: 'support@thefinalleap.top', 'phone' => $st['phone'] ?: '+91 20 3502 7964', 'hours' => $st['hours'] ?: 'Mon–Sat, 9 AM – 7 PM IST',
        'tagline' => $st['tagline'] ?: 'Precision enterprise consulting, forward-deployed engineering, and verifiable outcome delivery for global software teams.',
        'linkedin' => $st['linkedin'] ?: 'https://linkedin.com',
        'columns' => ['Explore' => $explore, 'Programs' => $programs, 'Company' => $company],
        'offices' => array_map(function ($o) { return ['tag' => $o['tag'] ?? '', 'country' => $o['country'] ?? '', 'address' => $o['address'] ?? '']; }, $offices),
        'legal' => [['Privacy Policy', 'legal/#privacy'], ['Terms of Service', 'legal/#terms'], ['Security', 'legal/#security'], ['Compliance', 'legal/#compliance']],
    ];
}

function tfl_shared_footer() {
    $d = tfl_shared_footer_data(); $base = tfl_shared_base();
    $u = function ($p) use ($base) { return e($base . '/' . $p); };
    $mark = str_replace('class="h-9 w-9"', 'class="tfl-foot-mark"', TFL_MARK_SVG);
    $ms = function ($n, $extra = '') { return '<span class="tfl-ms"' . $extra . ' aria-hidden="true">' . $n . '</span>'; };
    $col = function ($title, $items) use ($u) {
        $o = "      <div>\n        <h4>" . e($title) . "</h4>\n        <ul>\n";
        foreach ($items as $i) $o .= '          <li><a href="' . $u($i[1]) . '">' . e($i[0]) . '</a></li>' . "\n";
        return $o . "        </ul>\n      </div>\n";
    };
    $off = '';
    foreach ($d['offices'] as $o) $off .= '        <div class="tfl-office"><div class="tfl-office-head">' . $ms('location_on') . '<span>' . e($o['country']) . '</span><span class="tag">' . e($o['tag']) . '</span></div><p>' . e($o['address']) . '</p></div>' . "\n";
    $legal = '';
    foreach ($d['legal'] as $l) $legal .= '        <a href="' . $u($l[1]) . '">' . e($l[0]) . '</a>' . "\n";
    $legal .= '        <a href="' . e($d['linkedin']) . '" target="_blank" rel="noopener noreferrer">' . $ms('public', ' style="font-size:16px;color:inherit"') . ' LinkedIn</a>' . "\n";
    return '<footer class="tfl-foot">' . "\n  <div class=\"tfl-foot-inner\">\n    <div class=\"tfl-foot-grid\">\n      <div>\n"
        . '        <a class="tfl-foot-brand" href="' . $u('') . '">' . $mark . '<span>The Final Leap</span></a>' . "\n"
        . '        <p class="tfl-foot-blurb">' . e($d['tagline']) . "</p>\n        <ul class=\"tfl-contact\">\n"
        . '          <li>' . $ms('mail') . '<a href="mailto:' . e($d['email']) . '">' . e($d['email']) . '</a></li>' . "\n"
        . '          <li>' . $ms('call') . '<a href="tel:' . e(preg_replace('/[^+0-9]/', '', $d['phone'])) . '">' . e($d['phone']) . '</a></li>' . "\n"
        . '          <li>' . $ms('schedule') . '<span>' . e($d['hours']) . '</span></li>' . "\n        </ul>\n"
        . '        <a class="tfl-foot-call" href="' . $u('contact/#booking-form') . '">Book a Discovery Call' . $ms('arrow_forward') . "</a>\n      </div>\n"
        . $col('Explore', $d['columns']['Explore']) . $col('Programs', $d['columns']['Programs']) . $col('Company', $d['columns']['Company'])
        . "    </div>\n    <div class=\"tfl-offices\">\n      <span>Global Operational Presence</span>\n      <div class=\"tfl-office-grid\">\n" . $off . "      </div>\n    </div>\n"
        . "    <div class=\"tfl-foot-legal\">\n      <div>© <span data-year>" . date('Y') . "</span> The Final Leap. All rights reserved.</div>\n      <nav aria-label=\"Legal\">\n" . $legal . "      </nav>\n    </div>\n  </div>\n</footer>\n";
}

/** chrome.json: one machine-readable source for every consumer. */
function tfl_shared_json() {
    $cfg = tfl_chrome_cfg(); $base = tfl_shared_base(); $d = tfl_shared_footer_data();
    $nav = [['Home', '/'], ['About Us', '/about-us/'], ['Consulting', '/consulting/'], ['Training', '/training/'], ['Case Studies', '/case-studies/'], ['Insights', '/insights/'], ['Careers', '/careers/']];
    foreach ($cfg['nav'] as $n) array_splice($nav, count($nav) - 1, 0, [[$n['label'], '/' . ($n['slug'] ?? preg_replace('~/index\.html$~', '/', $n['href']))]]);
    $o = ['version' => 'v1', 'base' => $base, 'nav' => $nav, 'cta' => ['Book a Discovery Call', '/contact/#booking-form'], 'products' => tfl_shared_products(),
          'contact' => ['email' => $d['email'], 'phone' => $d['phone'], 'hours' => $d['hours'], 'linkedin' => $d['linkedin']], 'tagline' => $d['tagline'],
          'footer' => $d['columns'], 'offices' => $d['offices'], 'legal' => $d['legal']];
    return json_encode($o, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
}

function tfl_shared_src($f) { $p = TFL_CMS . '/shared-src/' . $f; if (!is_file($p)) throw new RuntimeException("Missing shared source $f"); return file_get_contents($p); }

/** All shared files as [path relative to public_html => contents]. */
function tfl_shared_files() {
    $base = tfl_shared_base(); $dir = TFL_SHARED_DIR . '/'; $f = [];
    $tokens = tfl_shared_src('tokens.css');
    $f[$dir . 'tokens.css'] = $tokens;
    $f[$dir . 'chrome.css'] = $tokens . tfl_shared_src('chrome.src.css');
    $f[$dir . 'bar.css'] = tfl_shared_src('bar.src.css');
    $f[$dir . 'chrome.js'] = tfl_shared_src('chrome.src.js');
    $data = ['base' => $base, 'products' => array_map(function ($p) { return ['name' => $p['name'], 'host' => $p['host'], 'url' => $p['url'], 'blurb' => $p['blurb']]; }, tfl_shared_products()),
             'links' => [['About', '/about-us/'], ['Consulting', '/consulting/'], ['Training', '/training/'], ['Case Studies', '/case-studies/']],
             'legal' => [['Home', '/'], ['Privacy', '/legal/#privacy'], ['Terms', '/legal/#terms'], ['Contact', '/contact/']],
             'signout' => null];
    // cms/shared-src/topbar.config.json is the single place to configure the top bar (links, legal strip, Sign out rule)
    $tc = json_decode((string) @file_get_contents(__DIR__ . '/shared-src/topbar.config.json'), true);
    if (is_array($tc)) {
        foreach (['links', 'legal', 'signout'] as $k) { if (isset($tc[$k])) $data[$k] = $tc[$k]; }
    }
    $f[$dir . 'bar.js'] = str_replace('/*TFL_DATA*/{}', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG), tfl_shared_src('bar.src.js'));
    $f[$dir . 'header.html'] = tfl_shared_header();
    $f[$dir . 'footer.html'] = tfl_shared_footer();
    $f[$dir . 'chrome.json'] = tfl_shared_json();
    foreach (['logo.svg', 'favicon.svg'] as $b) { $p = TFL_ROOT . '/assets/img/' . $b; if (is_file($p)) $f[$dir . 'brand/' . $b] = file_get_contents($p); }
    $f[$dir . 'brand/logo-mark.svg'] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></svg>' . "\n";
    $f['shared/.htaccess'] = tfl_shared_src('shared.htaccess');
    $f['shared/README.md'] = tfl_shared_src('README.shared.md');
    $f['shared/headers-snippet.conf'] = tfl_shared_src('headers-snippet.conf');
    $man = []; foreach ($f as $k => $v) if (strpos($k, $dir) === 0) $man[substr($k, strlen($dir))] = substr(sha1($v), 0, 12);
    $f[$dir . 'manifest.json'] = json_encode(['version' => 'v1', 'files' => $man], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    return $f;
}

/* ---------------------------------------------------------------- stamping (static / PHP pages on the main host) */

/** Replace the content between <!--TFL:NAME-->…<!--/TFL:NAME--> markers. Returns [newText, replacedCount]. */
function tfl_shared_stamp_text($text, $blocks) {
    $n = 0;
    foreach ($blocks as $name => $content) {
        $re = '~(<!--TFL:' . $name . '-->)(.*?)(<!--/TFL:' . $name . '-->)~s';
        $text = preg_replace_callback($re, function ($m) use ($content, &$n) { $n++; return $m[1] . "\n" . $content . $m[3]; }, $text);
    }
    return [$text, $n];
}

/** Blocks for pages served from the main host itself: root-relative /shared/v1/ asset URLs (no extra DNS, works on localhost too). */
function tfl_shared_blocks($assetBase = '/shared/v1/') {
    return [
        'HEAD' => '<link rel="stylesheet" href="' . $assetBase . 'chrome.css">' . "\n",
        'HEADER' => tfl_shared_header(),
        'FOOTER' => tfl_shared_footer(),
        'SCRIPTS' => '<script src="' . $assetBase . 'chrome.js" defer></script>' . "\n",
    ];
}

/** Re-stamp every file under the site root that carries TFL markers (skips cms/, node_modules/, shared/). Never touches content outside the markers. */
function tfl_shared_stamp_site() {
    $report = []; $blocks = tfl_shared_blocks();
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(TFL_ROOT, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $fi) {
        if (!$fi->isFile()) continue;
        $rel = substr($fi->getPathname(), strlen(TFL_ROOT) + 1);
        if (preg_match('~^(cms|node_modules|shared|admin|api)/~', $rel) || !preg_match('~\.(html|php)$~i', $rel)) continue;
        $txt = @file_get_contents($fi->getPathname());
        if ($txt === false || strpos($txt, '<!--TFL:') === false) continue;
        list($new, $n) = tfl_shared_stamp_text($txt, $blocks);
        if ($n && $new !== $txt) { $tmp = $fi->getPathname() . '.' . bin2hex(random_bytes(3)) . '.tmp'; if (@file_put_contents($tmp, $new) !== false && @rename($tmp, $fi->getPathname())) $report[] = $rel; else @unlink($tmp); }
    }
    return $report;
}

/** Write the shared folder (atomic per file, only when content changed). Returns the list of files written. */
function tfl_shared_write() {
    $written = [];
    foreach (tfl_shared_files() as $rel => $txt) {
        $path = TFL_ROOT . '/' . $rel; $dir = dirname($path);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) throw new RuntimeException("Cannot create folder $dir");
        if (is_file($path) && file_get_contents($path) === $txt) continue;
        $tmp = $path . '.' . bin2hex(random_bytes(3)) . '.tmp';
        if (@file_put_contents($tmp, $txt) === false || !@rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException("Cannot write $rel"); }
        $written[] = $rel;
    }
    return $written;
}
