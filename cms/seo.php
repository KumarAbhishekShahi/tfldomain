<?php
/* Technical SEO / GEO layer.
 * Everything here works on METADATA, markup attributes and structured data. It never rewrites the visible copy of a page.
 * Structured data is built only from fields that are already visible on the site (no invented authors, ratings, awards, addresses...). */

/* ---------------------------------------------------------------- build context */
function tfl_ctx_set($ctx) { $GLOBALS['TFL_CTX'] = $ctx; }
function tfl_ctx() { return $GLOBALS['TFL_CTX'] ?? ['settings' => ['site_url' => '', 'email' => '', 'phone' => '', 'linkedin' => '', 'tagline' => '', 'offices' => [], 'og_image' => '', 'breadcrumbs' => true, 'google_site_verification' => '', 'bing_site_verification' => '', 'ga_measurement_id' => ''], 'courses' => [], 'services' => [], 'pages' => []]; }
function tfl_base() { return rtrim((string)(tfl_ctx()['settings']['site_url'] ?? ''), '/'); }
function tfl_abs($rel) { $b = tfl_base(); return $b === '' ? '' : $b . '/' . ltrim((string)$rel, '/'); }

/** Plain-text clip at a word boundary (meta descriptions / titles). */
function tfl_clip($s, $max) {
    $s = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$s), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($s) <= $max) return $s;
    $cut = mb_substr($s, 0, $max - 1);
    if (($p = max(strrpos($cut, '. '), strrpos($cut, '; '))) !== false && $p > $max * 0.6) return rtrim(substr($cut, 0, $p + 1));
    $sp = strrpos($cut, ' '); if ($sp !== false && $sp > $max * 0.5) $cut = substr($cut, 0, $sp);
    return rtrim($cut, " ,;:-—–") . '…';
}

/** [width, height] of a local image given a root-relative path, or null. Cached. */
function tfl_img_info($rel) {
    static $cache = []; $rel = ltrim((string)$rel, '/');
    if (isset($cache[$rel])) return $cache[$rel];
    if ($rel === '' || strpos($rel, '..') !== false || !preg_match('~\.(jpe?g|png|webp|gif)$~i', $rel)) return $cache[$rel] = null;
    $p = TFL_ROOT . '/' . $rel; $i = is_file($p) ? @getimagesize($p) : false;
    return $cache[$rel] = ($i && $i[0] && $i[1]) ? [(int)$i[0], (int)$i[1]] : null;
}

/** Cache-busting version for first-party assets (content hash), so assets can be cached for a long time. */
function tfl_asset_ver($rel) {
    static $c = []; if (isset($c[$rel])) return $c[$rel];
    $p = TFL_ROOT . '/' . $rel; return $c[$rel] = is_file($p) ? substr(md5_file($p), 0, 8) : '1';
}

/* ---------------------------------------------------------------- head: meta, Open Graph, Twitter, JSON-LD */
function tfl_json($o) { return str_replace(['<', '>', '&'], ['\u003c', '\u003e', '\u0026'], json_encode($o, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)); }

/** $m keys: title, description, path ('' = home, 'training/x/'), canonical, type website|article, webpage ('WebPage'|'AboutPage'|'ContactPage'|'CollectionPage'),
 *  image (root-relative), image_alt, published, modified, section, tags[], noindex, crumbs [[label, path|null], ...], faqs [[q, a], ...], ld [extra nodes] */
function tfl_head_meta($m) {
    $ctx = tfl_ctx(); $st = $ctx['settings']; $base = tfl_base();
    $desc = tfl_clip($m['description'] ?? '', 160) ?: tfl_clip($st['tagline'] ?? '', 160);
    $title = trim(preg_replace('/\s+/u', ' ', (string)($m['title'] ?? 'The Final Leap')));
    $url = $m['canonical'] ?? ''; if ($url === '' && $base !== '' && isset($m['path'])) $url = $base . '/' . ltrim($m['path'], '/');
    $noindex = !empty($m['noindex']);
    $o = '<meta name="description" content="' . e($desc) . '"/>';
    $o .= '<meta name="robots" content="' . ($noindex ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1') . '"/>';
    if ($url !== '' && !$noindex) $o .= '<link rel="canonical" href="' . e($url) . '"/>';
    if (!empty($st['google_site_verification'])) $o .= '<meta name="google-site-verification" content="' . e($st['google_site_verification']) . '"/>';
    if (!empty($st['bing_site_verification'])) $o .= '<meta name="msvalidate.01" content="' . e($st['bing_site_verification']) . '"/>';
    $o .= '<meta name="theme-color" content="#1D1A4E"/>';

    // social image: page image -> site default; must be absolute
    $img = ltrim((string)($m['image'] ?? ''), '/'); if ($img === '' || !tfl_img_info($img)) $img = ltrim((string)($st['og_image'] ?? ''), '/'); if (!tfl_img_info($img)) $img = '';
    $imgUrl = ($img !== '' && $base !== '') ? $base . '/' . $img : ''; $imgAlt = $img === ltrim((string)($m['image'] ?? ''), '/') ? (string)($m['image_alt'] ?? '') : 'The Final Leap';
    $type = ($m['type'] ?? 'website') === 'article' ? 'article' : 'website';
    $o .= '<meta property="og:site_name" content="The Final Leap"/><meta property="og:type" content="' . $type . '"/><meta property="og:title" content="' . e($title) . '"/><meta property="og:description" content="' . e($desc) . '"/><meta property="og:locale" content="en_US"/>';
    if ($url !== '') $o .= '<meta property="og:url" content="' . e($url) . '"/>';
    if ($imgUrl !== '') { $wh = tfl_img_info($img); $o .= '<meta property="og:image" content="' . e($imgUrl) . '"/><meta property="og:image:width" content="' . $wh[0] . '"/><meta property="og:image:height" content="' . $wh[1] . '"/>' . ($imgAlt !== '' ? '<meta property="og:image:alt" content="' . e($imgAlt) . '"/>' : ''); }
    if ($type === 'article') {
        if (!empty($m['published'])) $o .= '<meta property="article:published_time" content="' . e($m['published']) . '"/>';
        if (!empty($m['modified'])) $o .= '<meta property="article:modified_time" content="' . e($m['modified']) . '"/>';
        if (!empty($m['section'])) $o .= '<meta property="article:section" content="' . e($m['section']) . '"/>';
        foreach (array_slice($m['tags'] ?? [], 0, 6) as $t) $o .= '<meta property="article:tag" content="' . e($t) . '"/>';
    }
    $o .= '<meta name="twitter:card" content="' . ($imgUrl !== '' ? 'summary_large_image' : 'summary') . '"/><meta name="twitter:title" content="' . e($title) . '"/><meta name="twitter:description" content="' . e($desc) . '"/>';
    if ($imgUrl !== '') $o .= '<meta name="twitter:image" content="' . e($imgUrl) . '"/>' . ($imgAlt !== '' ? '<meta name="twitter:image:alt" content="' . e($imgAlt) . '"/>' : '');

    $nodes = $base !== '' ? tfl_ld_nodes($m, $url, $desc, $imgUrl) : [];
    if ($nodes) $o .= '<script type="application/ld+json">' . tfl_json(['@context' => 'https://schema.org', '@graph' => $nodes]) . '</script>';
    return $o;
}

function tfl_org_node() {
    $st = tfl_ctx()['settings']; $base = tfl_base();
    $n = ['@type' => 'Organization', '@id' => $base . '/#organization', 'name' => 'The Final Leap', 'url' => $base . '/', 'logo' => ['@type' => 'ImageObject', 'url' => $base . '/assets/img/logo.svg']];
    if (!empty($st['tagline'])) $n['description'] = $st['tagline'];
    if (!empty($st['email'])) $n['email'] = $st['email'];
    if (!empty($st['phone'])) $n['telephone'] = $st['phone'];
    $hq = $st['offices'][0] ?? null;                                    // the first office listed in Settings (shown in the footer and on the contact page)
    if ($hq && !empty($hq['address'])) $n['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $hq['address']];
    $li = trim((string)($st['linkedin'] ?? ''));                        // only a real profile URL (a bare linkedin.com is not an organisation profile)
    if (preg_match('~^https://([a-z0-9-]+\.)?linkedin\.com/(company|school|showcase|in)/[^/\s]+~i', $li)) $n['sameAs'] = [$li];
    return $n;
}

function tfl_ld_nodes($m, $url, $desc, $imgUrl) {
    $base = tfl_base(); $path = $m['path'] ?? ''; $isHome = ($path === '' || $path === '/');
    $org = ['@id' => $base . '/#organization']; $site = ['@id' => $base . '/#website']; $nodes = [];
    if ($isHome) {
        $nodes[] = tfl_org_node();
        $nodes[] = ['@type' => 'WebSite', '@id' => $base . '/#website', 'url' => $base . '/', 'name' => 'The Final Leap', 'inLanguage' => 'en', 'publisher' => $org];
    }
    if ($url !== '') {
        $wp = ['@type' => $m['webpage'] ?? 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => $m['title'] ?? '', 'description' => $desc, 'inLanguage' => 'en', 'isPartOf' => $site];
        if ($imgUrl !== '') $wp['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $imgUrl];
        if (!empty($m['crumbs']) && count($m['crumbs']) > 1) $wp['breadcrumb'] = ['@id' => $url . '#breadcrumb'];
        if ($isHome) $wp['about'] = $org;
        $nodes[] = $wp;
    }
    if (!empty($m['crumbs']) && count($m['crumbs']) > 1 && $url !== '') {
        $items = []; $i = 1;
        foreach ($m['crumbs'] as $c) {
            $it = ['@type' => 'ListItem', 'position' => $i++, 'name' => $c[0]];
            if ($c[1] !== null) $it['item'] = $base . '/' . ltrim($c[1], '/');   // the last crumb (current page) has no link
            $items[] = $it;
        }
        $nodes[] = ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $items];
    }
    if (!empty($m['faqs'])) {
        $q = [];
        foreach ($m['faqs'] as $f) { if (trim((string)($f['q'] ?? '')) === '' || trim((string)($f['a'] ?? '')) === '') continue; $q[] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]]; }
        if ($q) $nodes[] = ['@type' => 'FAQPage', '@id' => $url . '#faq', 'mainEntity' => $q, 'isPartOf' => ['@id' => $url . '#webpage']];
    }
    foreach ($m['ld'] ?? [] as $n) { if ($n) $nodes[] = $n; }
    return $nodes;
}

/* ---------------------------------------------------------------- shared helpers for page builders */
function tfl_img_abs($rel) {            // absolute URL of a local image, falling back to the site's default social image
    $st = tfl_ctx()['settings']; $r = ltrim((string)$rel, '/');
    if ($r === '' || !tfl_img_info($r)) $r = ltrim((string)($st['og_image'] ?? ''), '/');
    return ($r !== '' && tfl_img_info($r) && tfl_base() !== '') ? tfl_base() . '/' . $r : '';
}
function tfl_seo_title($item, $fallback) {
    $t = trim((string)($item['seo_title'] ?? '')); if ($t !== '') return $t;
    $suffix = ' | The Final Leap';                                            // very long headlines: drop the brand suffix so the title is not cut off in results
    if (mb_strlen($fallback) > 66 && substr($fallback, -strlen($suffix)) === $suffix) return substr($fallback, 0, -strlen($suffix));
    return $fallback;
}
function tfl_seo_desc($item, $fallback) { $d = trim((string)($item['seo_description'] ?? '')); return $d !== '' ? $d : $fallback; }
function tfl_org_ref() { return ['@id' => tfl_base() . '/#organization']; }
/** Country = last comma-separated part of an office address (digits/postcodes stripped), used only to complete job locations that match an office. */
function tfl_country_of($address) { $p = array_map('trim', explode(',', (string)$address)); $c = end($p); $c = trim(preg_replace('/\s*[–-]\s*\d+$/u', '', $c)); return preg_match('/^[A-Za-z .]+$/', $c) ? $c : ''; }

/* ---------------------------------------------------------------- HTML post-processing (attributes only) */
/** Normalise internal links to directory URLs (…/index.html → …/) so the site has one URL per page. */
function tfl_clean_links($html) {
    return preg_replace_callback('~(<a\b[^>]*?\shref=")([^"#?]*?)index\.html((?:[#?][^"]*)?)(")~i', function ($m) {
        if (preg_match('~^(https?:|mailto:|tel:|//)~i', $m[2])) return $m[0];
        return $m[1] . ($m[2] === '' ? './' : $m[2]) . $m[3] . $m[4];
    }, $html);
}

/** Image attributes (width/height to prevent layout shift, async decoding, lazy-load except the LCP image), icon-font accessibility, main landmark id. */
function tfl_postprocess($html) {
    $first = true; $inMain = false;
    $html = preg_replace_callback('~<img\b[^>]*>~i', function ($m) use (&$first, &$inMain) {
        $tag = $m[0];
        if (!preg_match('~\ssrc="([^"]+)"~i', $tag, $s)) return $tag;
        $src = html_entity_decode($s[1]); $local = !preg_match('~^(https?:|data:|//)~i', $src);
        if ($local && !preg_match('~\swidth=~i', $tag) && !preg_match('~\sheight=~i', $tag)) {
            $rel = preg_replace('~^(\.\./)+~', '', $src); $rel = preg_replace('~^\./~', '', $rel); $wh = tfl_img_info($rel);
            if ($wh) $tag = preg_replace('~<img\b~i', '<img width="' . $wh[0] . '" height="' . $wh[1] . '"', $tag, 1);
        }
        if (!preg_match('~\sdecoding=~i', $tag)) $tag = preg_replace('~<img\b~i', '<img decoding="async"', $tag, 1);
        if ($first && $local) {                                                   // first image on the page = LCP candidate: load eagerly with high priority
            $first = false;
            $tag = preg_replace('~\sloading="lazy"~i', '', $tag);
            if (!preg_match('~\sfetchpriority=~i', $tag)) $tag = preg_replace('~<img\b~i', '<img fetchpriority="high"', $tag, 1);
        } elseif (!preg_match('~\sloading=~i', $tag)) $tag = preg_replace('~<img\b~i', '<img loading="lazy"', $tag, 1);
        return $tag;
    }, $html);
    // decorative icon-font ligatures must not be read aloud ("arrow_forward")
    $html = preg_replace('~<span class="(material-symbols-outlined[^"]*)"(?![^>]*aria-hidden)>~', '<span class="$1" aria-hidden="true">', $html);
    $html = preg_replace('~<main(?![^>]*\sid=)([^>]*)>~', '<main id="main-content"$1>', $html, 1);
    $html = preg_replace('~<nav class="text-body-sm text-on-surface-variant mb-6"(?![^>]*aria-label)>~', '<nav class="text-body-sm text-on-surface-variant mb-6" aria-label="Breadcrumb">', $html);   // existing visible breadcrumb trails
    return tfl_clean_links($html);
}

/* ---------------------------------------------------------------- sitemap + robots */
/** lastmod that only moves when a page's generated HTML actually changes (manifest cms/data/lastmod.json). $seed = the item's own date if it has one. */
function tfl_lastmod($rel, $html, $seed = '') {
    if (!isset($GLOBALS['TFL_LASTMOD'])) $GLOBALS['TFL_LASTMOD'] = tfl_read_json(TFL_DATA . '/lastmod.json', []);
    $man = &$GLOBALS['TFL_LASTMOD'];
    $h = md5(preg_replace('~(©\s*)\d{4}~u', '$1', $html));
    if (isset($man[$rel]) && $man[$rel]['h'] === $h) return $man[$rel]['m'];
    if (isset($man[$rel])) $m = date('Y-m-d');                                                       // changed since last build
    else { $p = TFL_ROOT . '/' . $rel; $m = $seed !== '' ? $seed : (is_file($p) ? date('Y-m-d', filemtime($p)) : date('Y-m-d')); }   // first sight: own date, else existing file time
    $man[$rel] = ['h' => $h, 'm' => $m];
    return $m;
}
function tfl_lastmod_save($keep) {   // keep = relative paths that still exist; drops the rest
    $man = $GLOBALS['TFL_LASTMOD'] ?? null; if ($man === null) return;
    foreach (array_keys($man) as $k) if (!in_array($k, $keep, true)) unset($man[$k]);
    tfl_write_json(TFL_DATA . '/lastmod.json', $man);
}
function tfl_sitemap_xml($entries) {   // [[url, lastmod], ...]
    usort($entries, function ($a, $b) { return strcmp($a[0], $b[0]); });
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($entries as $e) $x .= '<url><loc>' . e($e[0]) . '</loc><lastmod>' . e($e[1]) . '</lastmod></url>' . "\n";
    return $x . '</urlset>' . "\n";
}
function tfl_robots_txt($base) {
    $r = "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /cms/\nDisallow: /api/\nDisallow: /resume/\nDisallow: /subscribers\n";
    return $r . ($base !== '' ? "\nSitemap: $base/sitemap.xml\n" : '');
}
