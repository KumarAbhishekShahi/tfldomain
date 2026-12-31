<?php
/* Core renderers: helpers, page shell, blog / careers / case-study listings & detail pages, course & service detail pages.
   Templates are nowdocs with {{placeholders}}; every value inserted from content is escaped with e() unless it is already-built HTML. */

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function t($tpl, $vars) { $map = []; foreach ($vars as $k => $v) $map['{{' . $k . '}}'] = $v; return strtr($tpl, $map); }
function fmt_date($d) { try { return (new DateTime($d . ' 12:00:00 UTC'))->format('M j, Y'); } catch (Exception $x) { return $d; } }
function initials($n) { $n = preg_replace('/^(Dr|Mr|Ms|Mrs)\.?\s+/i', '', trim($n)); $p = preg_split('/\s+/', $n); $o = ''; foreach (array_slice($p, 0, 2) as $w) $o .= mb_strtoupper(mb_substr($w, 0, 1)); return $o ?: '?'; }
function jsonld($o) { return '<script type="application/ld+json">' . str_replace('<', '\u003c', json_encode($o, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '</script>'; }
function slug_of($l) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($l)), '-'); }
function sort_by($items, $key, $desc = true) {
    usort($items, function ($a, $b) use ($key, $desc) { $c = strcmp((string)($a[$key] ?? ''), (string)($b[$key] ?? '')); if ($c === 0) $c = strcmp($a['slug'] ?? '', $b['slug'] ?? ''); return $desc ? -$c : $c; });
    return $items;
}
function sort_order($items) { usort($items, function ($a, $b) { $c = ($a['order'] ?? 10) <=> ($b['order'] ?? 10); return $c ?: strcmp($a['title'] ?? $a['name'] ?? '', $b['title'] ?? $b['name'] ?? ''); }); return $items; }
function read_time($p) { return !empty($p['read']) ? (int)$p['read'] : md_read_minutes($p['body'] ?? ''); }
function first_sentence($s) { $p = preg_split('/(?<=[.!?])\s/', $s, 2); return $p[0]; }

/** Normalise an editor-entered link for a page at the given depth. */
function link_url($u, $pre) {
    $u = trim((string)$u); if ($u === '') return '#';
    if (preg_match('~^(https?:|mailto:|tel:|#|//)~i', $u)) return $u;
    $u = ltrim($u, '/'); $hash = ''; if (($p = strpos($u, '#')) !== false) { $hash = substr($u, $p); $u = substr($u, 0, $p); }
    if ($u === '' || $u === 'index.html') $u = 'index.html';
    elseif (substr($u, -1) === '/') $u .= 'index.html';
    elseif (strpos(basename($u), '.') === false) $u .= '/index.html';
    return $pre . $u . $hash;
}
function ext_attrs($u) { return preg_match('~^https?://~i', $u) ? ' target="_blank" rel="noopener noreferrer"' : ''; }

function shell($title, $desc, $page, $body, $depth, $extraHead = '', $canonical = '', $m = []) {
    $pre = str_repeat('../', $depth); $st = tfl_ctx()['settings'];
    $m['title'] = $title; $m['description'] = $desc; if ($canonical !== '') $m['canonical'] = $canonical;
    $ga = preg_match('/^G-[A-Z0-9]{6,14}$/', (string)($st['ga_measurement_id'] ?? '')) ? $st['ga_measurement_id'] : '';
    $analytics = $ga ? '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . $ga . '");addEventListener("load",function(){setTimeout(function(){var s=document.createElement("script");s.async=true;s.src="https://www.googletagmanager.com/gtag/js?id=' . $ga . '";document.head.appendChild(s)},1500)})</script>' : '';
    $v = function ($f) { return $f . '?v=' . tfl_asset_ver($f); };
    $html = t(<<<'H'
<!DOCTYPE html>
<html lang="en" class="scroll-smooth"><head>
<meta charset="utf-8"/><meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>{{title}}</title>{{head}}
<link rel="icon" type="image/svg+xml" href="{{pre}}assets/img/favicon.svg"/>
<link rel="preconnect" href="https://fonts.googleapis.com"/><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Roboto+Flex:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=block" rel="stylesheet"/>
<link rel="stylesheet" href="{{pre}}{{css1}}"/>
<link rel="stylesheet" href="{{pre}}{{css2}}"/>
<script src="{{pre}}{{cfg}}" defer></script>{{extra}}{{analytics}}
</head>
<body class="bg-surface-main text-on-surface antialiased font-body-md selection:bg-primary selection:text-white" data-page="{{page}}">
{{header}}
{{body}}
{{footer}}
<script src="{{pre}}{{js1}}" defer></script>
<script src="{{pre}}{{js2}}" defer></script>
</body></html>
H, ['title' => e($title), 'head' => tfl_head_meta($m), 'pre' => $pre, 'css1' => $v('assets/css/tailwind.css'), 'css2' => $v('assets/css/site.css'), 'cfg' => $v('assets/js/site-config.js'), 'extra' => $extraHead, 'analytics' => $analytics,
        'page' => e($page), 'header' => tfl_header($page, $pre), 'body' => $body, 'footer' => tfl_footer($pre), 'js1' => $v('assets/js/layout.js'), 'js2' => $v('assets/js/site.js')]);
    return tfl_postprocess($html);
}

/* ---------------------------------------------------------------- small shared pieces */
function pill($x) { return '<span class="text-xs px-2.5 py-0.5 rounded-full bg-surface-alt-card text-on-surface-variant font-medium">' . e($x) . '</span>'; }
function chip($cat, $label = null, $on = false) {
    return '<button type="button" data-chip="' . e($cat) . '" class="px-4 py-2 rounded-full border border-border-subtle text-label-md font-medium transition-colors ' . ($on ? 'bg-primary text-white' : 'bg-white text-on-surface-variant hover:border-primary') . '">' . e($label ?: $cat) . '</button>';
}
function cta_band($pre = '', $title = 'Ready to Take the Leap?', $text = "Book a 30-minute discovery call — we'll tell you honestly whether AI adoption will move the needle for your team, and how to measure it if it does.", $label = 'Book a Discovery Call', $url = null, $label2 = '', $url2 = '', $anchor = '', $backgroundImage = '', $backgroundAlt = '') {
    $url = $url ?: $pre . 'contact/index.html#booking-form';
    $second = $label2 ? '<a class="inline-flex items-center justify-center border border-white/60 text-white hover:bg-white/10 text-body-md font-semibold px-8 py-4 rounded-lg transition-all" href="' . e($url2) . '"' . ext_attrs($url2) . '>' . e($label2) . '</a>' : '';
    $background = $backgroundImage ? '<div class="absolute inset-0 overflow-hidden"><img src="' . e($pre . $backgroundImage) . '" alt="' . e($backgroundAlt) . '" class="w-full h-full object-cover" loading="lazy" decoding="async"/><div class="absolute inset-0 bg-primary/70"></div></div>' : '';
    return t(<<<'H'
<section {{id}}class="relative overflow-hidden bg-primary text-white py-16 lg:py-20">{{background}}<div class="relative max-w-4xl mx-auto px-6 lg:px-12 text-center">
<h2 class="font-headline-xl text-headline-lg-mobile md:text-headline-xl font-bold tracking-tight mb-4">{{title}}</h2>
{{text}}<div class="flex flex-wrap items-center justify-center gap-4"><a class="inline-flex items-center justify-center bg-white text-primary hover:bg-surface-bright text-body-md font-bold px-8 py-4 rounded-lg shadow-md transition-all active:scale-[0.98]" href="{{url}}"{{ext}}>{{label}}<span class="material-symbols-outlined ml-2 text-body-md">calendar_today</span></a>{{second}}</div></div></section>
H, ['id' => $anchor ? 'id="' . e($anchor) . '" ' : '', 'background' => $background, 'title' => e($title), 'text' => $text ? '<p class="text-body-lg text-primary-fixed max-w-2xl mx-auto mb-8">' . e($text) . '</p>' : '', 'url' => e($url), 'ext' => ext_attrs($url), 'label' => e($label), 'second' => $second]);
}
function cover($p, $pre, $cls = 'h-44') {
    $alt = !empty($p['cover_alt']) ? $p['cover_alt'] : ($p['title'] ?? '');
    $graphic = !empty($p['cover']) && ($p['cover_style'] ?? 'photo') === 'graphic';   // artwork with its own text: no crop-centre, no overlay, no label
    if ($graphic) return '<div class="relative ' . $cls . ' bg-[#1D1A4E] overflow-hidden"><img src="' . $pre . e($p['cover']) . '" alt="' . e($alt) . '" class="absolute inset-0 w-full h-full object-cover tfl-cover-left" loading="lazy" decoding="async"/></div>';
    $img = !empty($p['cover'])
        ? '<img src="' . $pre . e($p['cover']) . '" alt="' . e($alt) . '" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async"/><div class="absolute inset-0 bg-gradient-to-t from-[#1D1A4E]/80 to-transparent"></div>'
        : '<div class="absolute inset-0 metric-grid-pattern opacity-40 invert"></div><span class="material-symbols-outlined absolute right-4 top-4 text-white/25 text-[72px]">' . e($p['icon'] ?? 'article') . '</span>';
    return '<div class="relative ' . $cls . ' bg-gradient-to-br from-[#1D1A4E] via-[#243a8f] to-primary overflow-hidden flex items-end p-5">' . $img . '<span class="relative text-[11px] font-mono uppercase tracking-wider text-accent-gold-warning">' . e($p['category'] ?? '') . '</span></div>';
}
function newsletter($source = 'insights') {
    return '<form class="newsletter-form mt-4 space-y-3" data-form="subscribe" data-source="' . e($source) . '"><input name="email" type="email" required autocomplete="email" aria-label="Email address" placeholder="you@company.com" class="w-full h-11 px-4 rounded-lg border border-border-subtle bg-white text-body-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"/>'
        . '<div class="tfl-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"/></label></div>'
        . '<button class="w-full h-11 rounded-lg bg-primary hover:bg-[#163CA0] text-white text-body-sm font-semibold transition-colors" type="submit">Subscribe</button><p class="tfl-msg text-body-sm" role="status" aria-live="polite"></p></form>';
}
function check_list($items, $icon = 'check_circle', $cls = 'text-body-md text-on-surface-variant') {
    $o = '<ul class="space-y-3">'; foreach ($items as $i) $o .= '<li class="flex gap-3"><span class="material-symbols-outlined text-primary text-xl shrink-0 mt-0.5">' . $icon . '</span><span class="' . $cls . ' leading-relaxed">' . e($i) . '</span></li>'; return $o . '</ul>';
}
function faq_html($items) {
    $o = '<div class="space-y-3">';
    foreach ($items as $f) $o .= '<details class="group bg-white border border-border-subtle rounded-xl px-6 py-4 open:border-primary transition-colors"><summary class="flex items-center justify-between gap-4 cursor-pointer list-none font-semibold text-text-heading">' . e($f['q']) . '<span class="material-symbols-outlined text-primary transition-transform group-open:rotate-180">expand_more</span></summary><p class="mt-3 text-body-md text-on-surface-variant leading-relaxed">' . nl2br(e($f['a'])) . '</p></details>';
    return $o . '</div>';
}
function testimonial_card($x, $pre = '') {
    $avatar = !empty($x['image']) ? '<img src="' . $pre . e($x['image']) . '" alt="' . e($x['image_alt'] ?: $x['name']) . '" class="w-11 h-11 rounded-full object-cover" loading="lazy" decoding="async"/>' : '<span class="w-11 h-11 rounded-full bg-primary text-white flex items-center justify-center font-bold text-sm">' . e(initials($x['name'])) . '</span>';
    $who = e($x['name']) . '</div><div class="text-xs text-on-surface-variant">' . e(trim($x['role'] . ($x['role'] && $x['company'] ? ' · ' : '') . $x['company']));
    return t(<<<'H'
<figure class="flex flex-col bg-white border border-border-subtle rounded-xl p-7 hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] transition-all">
<span class="material-symbols-outlined text-secondary text-4xl mb-3">format_quote</span>
<blockquote class="text-body-md text-text-heading leading-relaxed flex-1">{{quote}}</blockquote>{{result}}
<figcaption class="flex items-center gap-3 mt-6 pt-5 border-t border-border-subtle">{{avatar}}<div><div class="text-body-sm font-semibold text-text-heading">{{who}}</div></div></figcaption></figure>
H, ['quote' => nl2br(e($x['quote'])), 'result' => !empty($x['result']) ? '<div class="mt-4 inline-flex items-center gap-1.5 self-start text-xs font-semibold text-primary bg-primary-fixed rounded-full px-3 py-1"><span class="material-symbols-outlined text-sm">trending_up</span>' . e($x['result']) . '</div>' : '', 'avatar' => $avatar, 'who' => $who]);
}
function testimonials_for($ctx, $tag = '', $limit = 3) {
    $all = array_filter($ctx['testimonials'], function ($x) { return ($x['status'] ?? 'published') === 'published'; });
    $all = sort_order(array_values($all));
    if ($tag !== '') $sel = array_values(array_filter($all, function ($x) use ($tag) { return in_array($tag, $x['tags'] ?? [], true); }));
    else $sel = array_values(array_filter($all, function ($x) { return !empty($x['featured']); }));
    return array_slice($sel, 0, $limit ?: 3);
}

/* ---------------------------------------------------------------- BLOG */
function post_card($p) {
    return t(<<<'H'
<article data-item data-cat="{{cats}}" class="group flex flex-col sm:flex-row bg-white border border-border-subtle rounded-xl overflow-hidden hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] transition-all">
<a href="{{slug}}/index.html" class="sm:w-60 shrink-0 block">{{cover}}</a>
<div class="p-6 flex flex-col flex-1"><div class="flex flex-wrap items-center gap-2 mb-3 text-xs text-on-surface-variant"><span>{{date}}</span><span>•</span><span>{{read}} min read</span></div>
<h3 class="font-headline-sm text-headline-sm text-text-heading font-bold mb-2 group-hover:text-primary transition-colors"><a href="{{slug}}/index.html">{{title}}</a></h3>
<p class="text-body-sm text-on-surface-variant leading-relaxed mb-4 line-clamp-3">{{excerpt}}</p>
<div class="mt-auto flex items-center justify-between"><span class="text-body-sm text-text-heading font-medium">{{author}}</span>
<a href="{{slug}}/index.html" class="inline-flex items-center text-primary text-body-sm font-semibold">Read article<span class="material-symbols-outlined ml-1 text-sm">arrow_forward</span></a></div></div></article>
H, ['cats' => e(implode('|', array_merge([$p['category']], $p['tags'] ?? []))), 'slug' => e($p['slug']), 'cover' => cover($p, '../', 'h-40 sm:h-full min-h-[10rem]'), 'date' => fmt_date($p['date']), 'read' => read_time($p), 'title' => e($p['title']), 'excerpt' => e($p['excerpt']), 'author' => e($p['author'])]);
}

function page_hero($page, $defEyebrow, $defTitle, $defText) {
    $background = !empty($page['hero_image']) ? '<img src="../' . e($page['hero_image']) . '" alt="' . e($page['hero_image_alt'] ?: '') . '" class="absolute inset-0 w-full h-full object-cover" decoding="async"/><div class="absolute inset-0 bg-white/75"></div>' : '<div class="absolute inset-0 metric-grid-pattern"></div>';
    return t(<<<'H'
<section class="bg-surface-alt-ice border-b border-border-subtle relative overflow-hidden">{{background}}
<div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-14 lg:py-20"><div class="max-w-3xl">
<span class="text-label-eyebrow font-label-eyebrow text-secondary uppercase font-semibold">{{eyebrow}}</span>
<h1 class="font-headline-xl text-headline-xl-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight mt-2">{{title}}</h1>
<p class="text-body-lg text-on-surface-variant mt-4">{{text}}</p></div>{{extra}}</div></section>
H, ['background' => $background, 'eyebrow' => e($page['hero_eyebrow'] ?: $defEyebrow), 'title' => e($page['hero_title'] ?: $defTitle), 'text' => e($page['hero_text'] ?: $defText), 'extra' => '{{extra}}']);
}

function listing_insights($page, $ctx) {
    $posts = sort_by($ctx['posts'], 'date');
    $feat = null; foreach ($posts as $p) if (!empty($p['featured'])) { $feat = $p; break; } if (!$feat && $posts) $feat = $posts[0];
    $rest = array_values(array_filter($posts, function ($p) use ($feat) { return $p !== $feat; }));
    $defaults = ['AI Value', 'AI Adoption', 'AI Strategy', 'Agentic AI & Governance', 'AI Operating Model', 'Engineering Excellence', 'DORA Metrics', 'ROI / Measurement', 'AI Careers & Training', 'Architecture', 'Adoption Playbooks'];
    $counts = []; foreach ($defaults as $c) $counts[$c] = 0;
    foreach ($posts as $p) $counts[$p['category']] = ($counts[$p['category']] ?? 0) + 1;
    $chips = chip('all', 'All Articles', true); foreach ($counts as $c => $n) $chips .= chip($c);
    $cats = ''; foreach ($counts as $c => $n) $cats .= '<li class="flex justify-between text-body-sm text-on-surface-variant"><span>' . e($c) . '</span><span class="font-mono">' . $n . '</span></li>';
    $popular = ''; foreach (array_slice($posts, 0, 4) as $i => $p) $popular .= '<li><a class="flex gap-3 group" href="' . e($p['slug']) . '/index.html"><span class="text-2xl font-bold text-secondary/70 w-7 shrink-0">' . ($i + 1) . '</span><span class="text-body-sm text-text-heading font-semibold group-hover:text-primary transition-colors leading-snug">' . e($p['title']) . '</span></a></li>';
    if ($feat) {
        $f = t(<<<'H'
<article data-item data-cat="{{cats}}" class="group bg-white border border-border-subtle rounded-xl overflow-hidden hover:border-primary transition-all">
<a href="{{slug}}/index.html" class="block">{{cover}}</a>
<div class="p-7 lg:p-8"><div class="flex flex-wrap items-center gap-2 mb-3"><span class="inline-flex items-center gap-1 text-xs font-semibold text-secondary uppercase tracking-wider"><span class="material-symbols-outlined text-sm">stars</span>Featured</span><span class="text-xs text-on-surface-variant">• {{date}} • {{read}} min read</span></div>
<h2 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg text-text-heading font-bold tracking-tight mb-3 group-hover:text-primary transition-colors"><a href="{{slug}}/index.html">{{title}}</a></h2>
<p class="text-body-md text-on-surface-variant leading-relaxed mb-5">{{excerpt}}</p>
<div class="flex items-center justify-between flex-wrap gap-4"><div class="flex items-center gap-3"><span class="w-10 h-10 rounded-full bg-primary text-white flex items-center justify-center text-sm font-bold">{{ini}}</span><div><div class="text-body-sm font-semibold text-text-heading">{{author}}</div><div class="text-xs text-on-surface-variant">{{role}}</div></div></div>
<a href="{{slug}}/index.html" class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white text-body-sm font-semibold px-5 py-2.5 rounded-lg transition-colors">Read article<span class="material-symbols-outlined ml-1.5 text-sm">arrow_forward</span></a></div></div></article>
H, ['cats' => e(implode('|', array_merge([$feat['category']], $feat['tags'] ?? []))), 'slug' => e($feat['slug']), 'cover' => cover($feat, '../', 'h-56'), 'date' => fmt_date($feat['date']), 'read' => read_time($feat), 'title' => e($feat['title']), 'excerpt' => e($feat['excerpt']), 'ini' => e(initials($feat['author'])), 'author' => e($feat['author']), 'role' => e($feat['role'])]);
    } else $f = '<div class="text-center py-16 bg-surface-alt-ice border border-border-subtle rounded-xl"><span class="material-symbols-outlined text-4xl text-outline">edit_note</span><h3 class="font-headline-sm text-text-heading font-bold mt-2">No articles published yet</h3><p class="text-body-sm text-on-surface-variant mt-1">Check back soon.</p></div>';
    $hero = t(page_hero($page, 'The Final Leap Journal', 'Insights & Engineering Field Notes', 'Practitioner-authored articles on AI adoption, DORA metrics and engineering excellence — data-backed, vendor-neutral, no fluff.'),
        ['extra' => '<div class="relative mt-8 max-w-xl"><span class="material-symbols-outlined absolute left-3.5 top-3 text-outline">search</span><input id="filter-search" type="search" placeholder="Search articles…" class="w-full h-12 pl-11 pr-4 bg-white border border-border-subtle rounded-lg focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-body-md"/></div>']);
    $cards = ''; foreach ($rest as $p) $cards .= post_card($p);
    return $hero . t(<<<'H'
<div data-filter-scope class="max-w-7xl mx-auto px-6 lg:px-12 py-12 lg:py-16">
<div class="flex flex-wrap gap-2 mb-10">{{chips}}</div>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-10"><div class="lg:col-span-8 space-y-8">{{feat}}{{cards}}
<div id="filter-empty" class="tfl-hidden text-center py-14 bg-surface-alt-ice border border-border-subtle rounded-xl"><span class="material-symbols-outlined text-4xl text-outline">search_off</span><h3 class="font-headline-sm text-text-heading font-bold mt-2">No matching articles</h3><p class="text-body-sm text-on-surface-variant mt-1">Try another keyword or category.</p><button id="filter-reset" class="mt-4 px-4 py-2 bg-primary text-white rounded-lg text-body-sm font-medium" type="button">Reset filters</button></div>
<p class="text-body-sm text-on-surface-variant">Showing <span id="filter-count" class="font-semibold text-text-heading">{{n}}</span> articles</p></div>
<aside class="lg:col-span-4 space-y-8 lg:sticky lg:top-28 self-start">
<div class="bg-surface-alt-ice border border-border-subtle rounded-xl p-6"><h3 class="font-headline-sm text-text-heading font-bold">Executive Engineering Briefing</h3><p class="text-body-sm text-on-surface-variant mt-1">Monthly field telemetry, benchmarks and architectural post-mortems. No sponsored content.</p>{{news}}</div>
<div class="border border-border-subtle rounded-xl p-6"><h3 class="font-headline-sm text-text-heading font-bold mb-4">Categories</h3><ul class="space-y-2">{{cats}}</ul></div>
<div class="border border-border-subtle rounded-xl p-6"><h3 class="font-headline-sm text-text-heading font-bold mb-4">Most Read</h3><ul class="space-y-4">{{popular}}</ul></div>
</aside></div></div>
H, ['chips' => $chips, 'feat' => $f, 'cards' => $cards, 'n' => count($posts), 'news' => newsletter('insights'), 'cats' => $cats, 'popular' => $popular]);
}

function post_page($p, $posts, $base) {
    $posts = sort_by($posts, 'date'); $i = 0; foreach ($posts as $k => $x) if ($x['slug'] === $p['slug']) $i = $k;
    $related = array_values(array_filter($posts, function ($q) use ($p) { return $q['slug'] !== $p['slug'] && ($q['category'] === $p['category'] || array_intersect($q['tags'] ?? [], $p['tags'] ?? [])); }));
    $related = array_slice($related, 0, 3);
    foreach ($posts as $q) { if (count($related) >= 3) break; if ($q['slug'] !== $p['slug'] && !in_array($q, $related, true)) $related[] = $q; }
    $newer = $i > 0 ? $posts[$i - 1] : null; $older = $i < count($posts) - 1 ? $posts[$i + 1] : null;
    [$bodyHtml, $heads] = md_render($p['body'], '../../');
    $toc = ''; foreach ($heads as $h) $toc .= '<a href="#' . e($h[0]) . '" class="block py-1.5 text-body-sm text-on-surface-variant hover:text-primary transition-colors">' . e($h[1]) . '</a>';
    $rel = ''; foreach ($related as $q) $rel .= '<a href="../' . e($q['slug']) . '/index.html" class="group block border border-border-subtle rounded-xl overflow-hidden hover:border-primary transition-colors bg-white">' . cover($q, '../../', 'h-28') . '<div class="p-5"><div class="text-xs text-on-surface-variant mb-2">' . read_time($q) . ' min read</div><h3 class="text-body-md font-bold text-text-heading leading-snug group-hover:text-primary transition-colors">' . e($q['title']) . '</h3></div></a>';
    $nav = '';
    if ($newer) $nav .= '<a href="../' . e($newer['slug']) . '/index.html" class="flex-1 border border-border-subtle rounded-xl p-5 hover:border-primary transition-colors"><span class="text-xs uppercase tracking-wider text-on-surface-variant">← Newer</span><span class="block mt-1 font-semibold text-text-heading text-body-sm">' . e($newer['title']) . '</span></a>';
    if ($older) $nav .= '<a href="../' . e($older['slug']) . '/index.html" class="flex-1 border border-border-subtle rounded-xl p-5 hover:border-primary transition-colors text-right"><span class="text-xs uppercase tracking-wider text-on-surface-variant">Older →</span><span class="block mt-1 font-semibold text-text-heading text-body-sm">' . e($older['title']) . '</span></a>';
    $heroImg = !empty($p['cover']) ? '<div class="max-w-4xl mx-auto px-6 lg:px-12 pt-10"><img src="../../' . e($p['cover']) . '" alt="' . e($p['cover_alt'] ?: $p['title']) . '" class="w-full rounded-2xl border border-border-subtle ' . (($p['cover_style'] ?? 'photo') === 'graphic' ? 'h-auto' : 'object-cover max-h-[26rem]') . '" decoding="async"/></div>' : '';
    $tags = ''; foreach ($p['tags'] ?? [] as $tg) $tags .= pill($tg);
    $body = t(<<<'H'
<main>
<section class="bg-surface-alt-ice border-b border-border-subtle"><div class="max-w-4xl mx-auto px-6 lg:px-12 py-12 lg:py-16">
<nav class="text-body-sm text-on-surface-variant mb-6" aria-label="Breadcrumb"><a class="hover:text-primary" href="../../index.html">Home</a> / <a class="hover:text-primary" href="../index.html">Insights</a> / <span class="text-text-heading">{{cat}}</span></nav>
<div class="flex flex-wrap gap-2 mb-4"><span class="text-xs px-3 py-1 rounded-full bg-primary text-white font-semibold">{{cat}}</span>{{tags}}</div>
<h1 class="font-headline-xl text-headline-lg-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight">{{title}}</h1>
<p class="text-body-lg text-on-surface-variant mt-4">{{excerpt}}</p>
<div class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3"><div class="flex items-center gap-3"><span class="w-11 h-11 rounded-full bg-primary text-white flex items-center justify-center font-bold">{{ini}}</span><div><div class="text-body-sm font-semibold text-text-heading">{{author}}</div><div class="text-xs text-on-surface-variant">{{role}}</div></div></div>
<div class="text-body-sm text-on-surface-variant flex items-center gap-4"><span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-base">calendar_today</span>{{date}}</span><span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-base">schedule</span>{{read}} min read</span></div></div></div></section>{{heroimg}}
<div class="max-w-6xl mx-auto px-6 lg:px-12 py-12 lg:py-16 grid grid-cols-1 lg:grid-cols-12 gap-12">
<article id="article-body" class="lg:col-span-8 prose-tfl">{{content}}</article>
<aside class="lg:col-span-4"><div class="lg:sticky lg:top-28 space-y-6">
<div class="border border-border-subtle rounded-xl p-5"><h3 class="text-label-eyebrow font-label-eyebrow uppercase tracking-wider text-on-surface-variant mb-2">On this page</h3><div id="toc">{{toc}}</div></div>
<button id="copy-link" type="button" class="w-full inline-flex items-center justify-center gap-2 border border-border-subtle rounded-lg py-2.5 text-body-sm font-medium text-text-heading hover:border-primary transition-colors"><span class="material-symbols-outlined text-base">link</span><span>Copy link</span></button>
<div class="bg-text-heading text-white rounded-xl p-6"><h3 class="font-headline-sm font-bold">Talk to a practitioner</h3><p class="text-body-sm text-outline-variant mt-2 mb-4">30 minutes. Honest advice on whether AI will move the needle for your team.</p><a class="block text-center bg-accent-gold-warning text-text-heading font-semibold text-body-sm py-2.5 rounded-lg" href="../../contact/index.html#booking-form">Book a Discovery Call</a></div>
</div></aside></div>
<section class="max-w-6xl mx-auto px-6 lg:px-12 pb-6"><div class="flex flex-col sm:flex-row gap-4">{{nav}}</div></section>
<section class="max-w-6xl mx-auto px-6 lg:px-12 py-14"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-6">Keep reading</h2><div class="grid grid-cols-1 md:grid-cols-3 gap-6">{{rel}}</div></section>
{{cta}}</main>
H, ['cat' => e($p['category']), 'tags' => $tags, 'title' => e($p['title']), 'excerpt' => e($p['excerpt']), 'ini' => e(initials($p['author'])), 'author' => e($p['author']), 'role' => e($p['role']), 'date' => fmt_date($p['date']), 'read' => read_time($p), 'heroimg' => $heroImg, 'content' => $bodyHtml, 'toc' => $toc, 'nav' => $nav, 'rel' => $rel, 'cta' => cta_band('../../')]);
    $url = tfl_abs('insights/' . $p['slug'] . '/');
    $isOrgAuthor = preg_match('/final\s*leap/i', (string)$p['author']);          // the "author" field holds the firm's name, so credit the organisation, not an invented person
    $node = ['@type' => 'BlogPosting', '@id' => $url . '#article', 'mainEntityOfPage' => ['@id' => $url . '#webpage'], 'headline' => tfl_clip($p['title'], 110), 'description' => tfl_clip($p['excerpt'], 300),
        'datePublished' => $p['date'], 'author' => $isOrgAuthor ? tfl_org_ref() : ['@type' => 'Person', 'name' => $p['author']], 'publisher' => tfl_org_ref(), 'inLanguage' => 'en', 'articleSection' => $p['category'],
        'wordCount' => str_word_count(strip_tags((string)$p['body'])), 'image' => tfl_img_abs($p['cover'] ?? '')];
    if (!empty($p['tags'])) $node['keywords'] = implode(', ', $p['tags']);
    return shell(tfl_seo_title($p, $p['title'] . ' | The Final Leap'), tfl_seo_desc($p, $p['excerpt']), 'insights', $body, 2, '', '', ['path' => 'insights/' . $p['slug'] . '/', 'type' => 'article', 'image' => $p['cover'] ?? '', 'image_alt' => $p['cover_alt'] ?: $p['title'],
        'published' => $p['date'], 'section' => $p['category'], 'tags' => $p['tags'] ?? [], 'crumbs' => [['Home', ''], ['Insights', 'insights/'], [$p['category'], null]], 'ld' => [$node]]);
}

/* ---------------------------------------------------------------- CAREERS */
function job_card($j) {
    $stack = ''; foreach ($j['stack'] ?? [] as $s) $stack .= '<span class="text-xs font-mono px-2 py-1 rounded bg-surface-container text-text-heading">' . e($s) . '</span>';
    return t(<<<'H'
<article data-item data-dept="{{dept}}" data-loc="{{loc}}" data-type="{{type}}" class="group bg-white border border-border-subtle rounded-xl p-6 lg:p-7 hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] transition-all">
<div class="flex flex-col lg:flex-row lg:items-start gap-5 lg:gap-8"><div class="w-12 h-12 rounded-lg bg-surface-alt-ice border border-border-subtle flex items-center justify-center text-primary shrink-0"><span class="material-symbols-outlined text-[26px]">{{icon}}</span></div>
<div class="flex-1 min-w-0"><div class="flex flex-wrap gap-2 mb-2"><span class="text-xs px-2.5 py-0.5 rounded-full bg-primary-fixed text-primary font-semibold">{{dept}}</span><span class="text-xs px-2.5 py-0.5 rounded-full bg-surface-alt-card text-on-surface-variant font-medium">{{type}}</span><span class="text-xs px-2.5 py-0.5 rounded-full bg-surface-alt-card text-on-surface-variant font-medium">{{exp}}</span></div>
<h3 class="font-headline-sm text-headline-md text-text-heading font-bold group-hover:text-primary transition-colors"><a href="{{slug}}/index.html">{{title}}</a></h3>
<p class="mt-1 text-body-sm text-on-surface-variant flex items-center gap-1"><span class="material-symbols-outlined text-base">location_on</span>{{loc}}</p>
<p class="mt-3 text-body-sm text-on-surface-variant leading-relaxed">{{summary}}</p><div class="mt-4 flex flex-wrap gap-2">{{stack}}</div></div>
<div class="flex lg:flex-col gap-3 shrink-0"><a href="{{slug}}/index.html" class="inline-flex items-center justify-center bg-primary hover:bg-[#163CA0] text-white text-body-sm font-semibold px-5 py-2.5 rounded-lg transition-colors whitespace-nowrap">View details &amp; apply</a><span class="text-xs text-on-surface-variant lg:text-center self-center">Posted {{posted}}</span></div></div></article>
H, ['dept' => e($j['dept']), 'loc' => e($j['loc']), 'type' => e($j['type']), 'icon' => e($j['icon']), 'exp' => e($j['exp']), 'slug' => e($j['slug']), 'title' => e($j['title']), 'summary' => e($j['summary']), 'stack' => $stack, 'posted' => fmt_date($j['posted'])]);
}
const TFL_BENEFITS = ["Work on production systems for banks, SaaS platforms and cloud infrastructure teams", "Hybrid or remote-friendly working, with flexible hours across time zones", "Learning budget for courses, conferences and certifications", "Latest hardware plus model / API credits for your own experimentation", "Health cover and paid leave aligned to your country of employment", "A practitioner-led culture: write code, present findings, own outcomes"];
const TFL_PROCESS = [["Apply", "Send your details and a link to your work (GitHub, portfolio or write-ups)."], ["Intro call", "A 30-minute conversation with a member of the team about your background and interests."], ["Technical deep-dive", "A practical session on a realistic problem — no whiteboard trivia."], ["Team & offer", "Meet future teammates, then receive a written decision within a week."]];

function listing_careers($page, $ctx) {
    $jobs = sort_by($ctx['jobs'], 'posted'); $n = count($jobs);
    $depts = []; $locs = [];
    foreach ($jobs as $j) { $depts[$j['dept']] = 1; foreach (($j['locs'] ?: [$j['loc']]) as $l) $locs[$l] = 1; }
    $d = array_keys($depts); sort($d, SORT_STRING); $l = array_keys($locs); sort($l, SORT_STRING);
    $cards = ''; foreach ($jobs as $j) $cards .= job_card($j);
    if (!$cards) $cards = '<div class="text-center py-14 bg-surface-alt-ice border border-border-subtle rounded-xl"><span class="material-symbols-outlined text-4xl text-outline">work_off</span><h3 class="font-headline-sm text-text-heading font-bold mt-2">No open roles right now</h3><p class="text-body-sm text-on-surface-variant mt-1">Send an open application below — we read every one.</p></div>';
    $opts = function ($arr) { $o = ''; foreach ($arr as $x) $o .= '<option>' . e($x) . '</option>'; return $o; };
    $values = [['terminal', 'Practitioner-Led', "Every consultant writes production code. We don't hire theoretical managers; our leadership designs inference architectures, sets linting pipelines, and pairs directly with enterprise tech leads."], ['query_stats', 'Measured Outcomes', 'We judge engagements by deployment cadence, cycle time reduction, and verified PR acceptance rates. Empirical telemetry is our only definition of victory.'], ['shield', 'Regulated-Industry Rigor', 'Our codebases live in banking, aerospace, and high-consequence SaaS. Air-gapped deployments, determinism tests, and zero-leakage LLM boundaries are standard practice.']];
    $vh = ''; foreach ($values as $v) $vh .= '<div class="p-7 bg-surface-alt-card border border-border-subtle rounded-xl"><div class="w-11 h-11 rounded-lg bg-white border border-border-subtle flex items-center justify-center text-primary mb-5"><span class="material-symbols-outlined">' . $v[0] . '</span></div><h3 class="font-headline-sm text-text-heading font-bold mb-2">' . $v[1] . '</h3><p class="text-body-sm text-on-surface-variant leading-relaxed">' . $v[2] . '</p></div>';
    $bh = ''; foreach (TFL_BENEFITS as $b) $bh .= '<div class="flex gap-3 bg-white border border-border-subtle rounded-lg p-5"><span class="material-symbols-outlined text-primary">check_circle</span><span class="text-body-sm text-on-surface-variant leading-relaxed">' . e($b) . '</span></div>';
    $ph = ''; foreach (TFL_PROCESS as $i => $p) $ph .= '<div class="bg-white border border-border-subtle rounded-xl p-6"><span class="w-8 h-8 rounded-full bg-accent-gold-warning text-text-heading font-bold text-sm flex items-center justify-center mb-4">' . ($i + 1) . '</span><h3 class="font-headline-sm text-text-heading font-bold mb-1">' . $p[0] . '</h3><p class="text-body-sm text-on-surface-variant">' . $p[1] . '</p></div>';
    return t(<<<'H'
<section class="bg-surface-alt-ice border-b border-border-subtle relative overflow-hidden"><div class="absolute inset-0 metric-grid-pattern"></div><div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-16 lg:py-24 grid lg:grid-cols-12 gap-10 items-center">
<div class="lg:col-span-8"><span class="text-label-eyebrow font-label-eyebrow text-secondary uppercase font-semibold">{{eyebrow}}</span>
<h1 class="font-headline-xl text-headline-xl-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight mt-2">{{title}}</h1>
<p class="text-body-lg text-on-surface-variant mt-4 max-w-2xl">{{text}}</p>
<div class="mt-8 flex flex-wrap gap-4"><a class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white font-semibold px-7 py-3.5 rounded-lg transition-colors" href="#open-roles">See open roles<span class="material-symbols-outlined ml-2">arrow_downward</span></a><a class="inline-flex items-center border border-primary text-primary hover:bg-white font-semibold px-7 py-3.5 rounded-lg transition-colors" href="#open-application">Open application</a></div></div>
<div class="lg:col-span-4 grid grid-cols-3 lg:grid-cols-1 gap-4"><div class="bg-white border border-border-subtle rounded-xl p-5"><div class="text-3xl font-bold text-primary">{{n}}</div><div class="text-body-sm text-on-surface-variant">Open roles</div></div>
<div class="bg-white border border-border-subtle rounded-xl p-5"><div class="text-3xl font-bold text-primary">{{offices}}</div><div class="text-body-sm text-on-surface-variant">Global offices</div></div>
<div class="bg-white border border-border-subtle rounded-xl p-5"><div class="text-3xl font-bold text-primary">Remote</div><div class="text-body-sm text-on-surface-variant">Friendly</div></div></div></div></section>
<section class="py-16 lg:py-20"><div class="max-w-7xl mx-auto px-6 lg:px-12"><div class="max-w-2xl mb-10"><span class="text-label-eyebrow font-label-eyebrow text-primary uppercase font-semibold">How we work</span><h2 class="font-headline-lg text-headline-lg text-text-heading font-bold tracking-tight mt-2">Engineering Culture</h2></div><div class="grid md:grid-cols-3 gap-6">{{values}}</div></div></section>
<section class="py-16 bg-surface-alt-ice border-y border-border-subtle"><div class="max-w-7xl mx-auto px-6 lg:px-12"><h2 class="font-headline-lg text-headline-lg text-text-heading font-bold tracking-tight mb-10">Why you'll like it here</h2><div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">{{benefits}}</div></div></section>
<section id="open-roles" class="py-16 lg:py-20"><div data-filter-scope class="max-w-5xl mx-auto px-6 lg:px-12">
<div class="mb-8"><span class="text-label-eyebrow font-label-eyebrow text-secondary uppercase font-semibold">Active technical openings</span><h2 class="font-headline-lg text-headline-lg text-text-heading font-bold tracking-tight mt-2">Open Roles</h2></div>
<div class="grid md:grid-cols-3 gap-3 mb-3"><div class="relative md:col-span-1"><span class="material-symbols-outlined absolute left-3 top-2.5 text-outline text-xl">search</span><input id="filter-search" type="search" placeholder="Search roles or skills" class="w-full h-11 pl-10 pr-3 rounded-lg border border-border-subtle bg-white text-body-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"/></div>
<select data-field="dept" aria-label="Filter roles by department" class="h-11 rounded-lg border border-border-subtle bg-white text-body-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"><option value="">All departments</option>{{depts}}</select>
<select data-field="loc" aria-label="Filter roles by location" class="h-11 rounded-lg border border-border-subtle bg-white text-body-sm focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"><option value="">All locations</option>{{locs}}</select></div>
<p class="text-body-sm text-on-surface-variant mb-6">Showing <span id="filter-count" class="font-semibold text-text-heading">{{n}}</span> of {{n}} roles</p>
<div class="space-y-5">{{cards}}</div>
<div id="filter-empty" class="tfl-hidden text-center py-12 bg-surface-alt-ice border border-border-subtle rounded-xl mt-5"><p class="font-semibold text-text-heading">No roles match your filters.</p><button id="filter-reset" type="button" class="mt-3 px-4 py-2 bg-primary text-white rounded-lg text-body-sm">Reset filters</button></div></div></section>
<section class="py-16 bg-surface-alt-ice border-y border-border-subtle"><div class="max-w-7xl mx-auto px-6 lg:px-12"><h2 class="font-headline-lg text-headline-lg text-text-heading font-bold tracking-tight mb-10">Our Hiring Process</h2><div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">{{process}}</div></div></section>
<section id="open-application" class="py-16 lg:py-20"><div class="max-w-4xl mx-auto px-6 lg:px-12"><div class="bg-text-heading text-white rounded-2xl p-8 lg:p-12 flex flex-col md:flex-row items-start md:items-center gap-6 justify-between"><div><h2 class="font-headline-md text-headline-md font-bold">Don't see your discipline?</h2><p class="text-outline-variant mt-2 max-w-lg">We always make room for exceptional distributed-systems builders, compiler experts and empirical technical leaders. Send your GitHub or code portfolio to our engineering desk.</p></div>
<a class="shrink-0 inline-flex items-center bg-accent-gold-warning text-text-heading font-semibold px-6 py-3 rounded-lg" href="mailto:careers@thefinalleap.top?subject=Open%20Application" data-portfolio>Email your portfolio<span class="material-symbols-outlined ml-2">send</span></a></div></div></section>
H, ['eyebrow' => e($page['hero_eyebrow'] ?: 'Careers at The Final Leap'), 'title' => e($page['hero_title'] ?: 'Build the Systems That Make AI Adoption Actually Work'), 'text' => e($page['hero_text'] ?: "We're a practitioner-led team — if you'd rather build and train than sit in a deck review, this is the kind of work we do."), 'n' => $n, 'offices' => max(1, count($ctx['settings']['offices'])), 'values' => $vh, 'benefits' => $bh, 'depts' => $opts($d), 'locs' => $opts($l), 'cards' => $cards, 'process' => $ph, 'email' => e($ctx['settings']['email'] ?: 'support@thefinalleap.top')]);
}

function ul_icons($items, $icon = 'check') {
    $o = '<ul class="space-y-3">'; foreach ($items as $i) $o .= '<li class="flex gap-3"><span class="material-symbols-outlined text-primary text-xl shrink-0 mt-0.5">' . $icon . '</span><span class="text-body-md text-on-surface-variant leading-relaxed">' . e($i) . '</span></li>'; return $o . '</ul>';
}
function job_page($j, $jobs, $ctx) {
    $ordered = sort_by($jobs, 'posted'); $others = array_slice(array_values(array_filter($ordered, function ($o) use ($j) { return $o['slug'] !== $j['slug']; })), 0, 3);
    $sec = function ($t, $c) { return '<section class="mb-10"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-4">' . $t . '</h2>' . $c . '</section>'; };
    $isInt = strtolower(trim((string)$j['type'])) === 'internship'; $grp = array_filter($jobs, function ($o) use ($isInt) { return (strtolower(trim((string)$o['type'])) === 'internship') === $isInt; }); $slugs = array_column($grp, 'slug'); sort($slugs, SORT_STRING); $jid = ($isInt ? 'TFL-INT-' : 'TFL-') . (101 + array_search($j['slug'], $slugs)); // internships have their own ID series so existing role IDs never shift
    $stackH = ''; foreach ($j['stack'] ?? [] as $s) $stackH .= '<span class="text-sm font-mono px-3 py-1.5 rounded bg-surface-container text-text-heading">' . e($s) . '</span>';
    $steps = TFL_PROCESS; if (!empty($j['process'])) { $steps = []; foreach ($j['process'] as $ln) { $pp = array_map('trim', explode('|', $ln, 2)); $steps[] = [e($pp[0]), e($pp[1] ?? '')]; } }
    $proc = '<ol class="space-y-4">'; foreach ($steps as $i => $p) $proc .= '<li class="flex gap-4"><span class="w-8 h-8 rounded-full bg-accent-gold-warning text-text-heading font-bold text-sm flex items-center justify-center shrink-0">' . ($i + 1) . '</span><div><div class="font-semibold text-text-heading">' . $p[0] . '</div><div class="text-body-sm text-on-surface-variant">' . $p[1] . '</div></div></li>'; $proc .= '</ol>';
    $snap = ''; foreach ([['Department', $j['dept']], ['Employment', $j['type']], ['Location', $j['loc']], ['Experience', $j['exp']], ['Posted', fmt_date($j['posted'])], ['Job ID', $jid]] as $r) if ($r[1]) $snap .= '<div class="flex justify-between gap-4"><dt class="text-on-surface-variant">' . $r[0] . '</dt><dd class="text-text-heading font-medium text-right">' . e($r[1]) . '</dd></div>';
    $oth = ''; foreach ($others as $o) $oth .= '<li><a class="block group" href="../' . e($o['slug']) . '/index.html"><span class="text-body-sm font-semibold text-text-heading group-hover:text-primary">' . e($o['title']) . '</span><span class="block text-xs text-on-surface-variant">' . e($o['loc']) . '</span></a></li>';
    $inp = 'class="mt-1.5 w-full h-11 px-4 rounded-lg border border-border-subtle focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"';
    $body = t(<<<'H'
<main>
<section class="bg-surface-alt-ice border-b border-border-subtle"><div class="max-w-6xl mx-auto px-6 lg:px-12 py-12 lg:py-14">
<nav class="text-body-sm text-on-surface-variant mb-6"><a class="hover:text-primary" href="../../index.html">Home</a> / <a class="hover:text-primary" href="../index.html">Careers</a> / <span class="text-text-heading">{{title}}</span></nav>
<div class="flex flex-wrap gap-2 mb-4"><span class="text-xs px-3 py-1 rounded-full bg-primary text-white font-semibold">{{dept}}</span><span class="text-xs px-3 py-1 rounded-full bg-white border border-border-subtle text-on-surface-variant">{{type}}</span><span class="text-xs px-3 py-1 rounded-full bg-white border border-border-subtle text-on-surface-variant">{{exp}}</span></div>
<h1 class="font-headline-xl text-headline-lg-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight">{{title}}</h1>
<p class="mt-3 text-body-lg text-on-surface-variant flex items-center gap-2"><span class="material-symbols-outlined">location_on</span>{{loc}}</p>
<div class="mt-6 flex flex-wrap gap-3"><a class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white font-semibold px-7 py-3 rounded-lg transition-colors" href="#apply">Apply now<span class="material-symbols-outlined ml-2">arrow_forward</span></a><a class="inline-flex items-center border border-primary text-primary bg-white font-semibold px-6 py-3 rounded-lg" href="../index.html#open-roles">All open roles</a></div></div></section>
<div class="max-w-6xl mx-auto px-6 lg:px-12 py-12 lg:py-16 grid lg:grid-cols-12 gap-12"><div class="lg:col-span-8">{{sections}}
<section id="apply" class="scroll-mt-28 border border-border-subtle rounded-2xl p-6 lg:p-8 bg-white shadow-sm"><h2 class="font-headline-md text-headline-md text-text-heading font-bold">Apply for this role</h2><p class="text-body-sm text-on-surface-variant mt-1 mb-6">Submit your details and attach your resume (PDF, DOC or DOCX, up to 2 MB).</p>
<form id="apply-form" data-form="apply" data-job="{{title}}" data-job-slug="{{slug}}" data-mail="{{email}}" class="space-y-4" enctype="multipart/form-data"><div class="grid sm:grid-cols-2 gap-4"><label class="block text-label-md font-medium text-text-heading">Full name *<input name="name" required {{inp}}/></label><label class="block text-label-md font-medium text-text-heading">Email *<input name="email" type="email" required {{inp}}/></label></div>
<div class="grid sm:grid-cols-2 gap-4"><label class="block text-label-md font-medium text-text-heading">Phone<input name="phone" type="tel" {{inp}}/></label><label class="block text-label-md font-medium text-text-heading">LinkedIn / GitHub<input name="links" placeholder="https://" {{inp}}/></label></div>
<label class="block text-label-md font-medium text-text-heading">Resume link (optional)<input name="resume_link" placeholder="https://" {{inp}}/></label>
<label class="block text-label-md font-medium text-text-heading">Resume file (PDF, DOC or DOCX, max 2 MB)<input name="resume_file" type="file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="tfl-file mt-1.5 w-full"/></label>
<label class="block text-label-md font-medium text-text-heading">Why this role?<textarea name="note" rows="4" autocomplete="off" class="mt-1.5 w-full p-4 rounded-lg border border-border-subtle focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none resize-none"></textarea></label>
<div class="tfl-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"/></label></div><button type="submit" class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white font-semibold px-7 py-3 rounded-lg transition-colors">Submit application<span class="material-symbols-outlined ml-2">send</span></button><p class="tfl-msg text-body-sm" role="status" aria-live="polite"></p></form></section></div>
<aside class="lg:col-span-4"><div class="lg:sticky lg:top-28 space-y-6"><div class="border border-border-subtle rounded-xl p-6 bg-surface-alt-ice"><h3 class="font-headline-sm text-text-heading font-bold mb-4">Job snapshot</h3><dl class="space-y-3 text-body-sm">{{snap}}</dl><a href="#apply" class="mt-5 block text-center bg-primary text-white font-semibold py-3 rounded-lg">Apply now</a></div>
<div class="border border-border-subtle rounded-xl p-6"><h3 class="font-headline-sm text-text-heading font-bold mb-3">Other openings</h3><ul class="space-y-3">{{others}}</ul></div></div></aside></div></main>
H, ['title' => e($j['title']), 'dept' => e($j['dept']), 'type' => e($j['type']), 'exp' => e($j['exp']), 'loc' => e($j['loc']), 'email' => e($ctx['settings']['email'] ?: 'support@thefinalleap.top'), 'slug' => e($j['slug']), 'inp' => $inp, 'snap' => $snap,
        'others' => $oth ?: '<li class="text-body-sm text-on-surface-variant">No other openings right now.</li>',
        'sections' => $sec('About the role', '<p class="text-body-md text-on-surface-variant leading-relaxed">' . e($j['about']) . '</p>') . $sec("What you'll do", ul_icons($j['resp'], 'arrow_right')) . $sec('What you bring', ul_icons($j['req']))
            . ($j['nice'] ? $sec('Nice to have', ul_icons($j['nice'], 'add_circle')) : '') . ($stackH ? $sec('Tech &amp; tools', '<div class="flex flex-wrap gap-2">' . $stackH . '</div>') : '')
            . $sec('What we offer', ul_icons(!empty($j['offer']) ? $j['offer'] : TFL_BENEFITS, 'workspace_premium'))
            . (!empty($j['who']) ? $sec('Who should join', ul_icons($j['who'], 'person_check')) : '') . (!empty($j['why']) ? $sec('Why join', ul_icons($j['why'], 'rocket_launch')) : '') . $sec('Hiring process', $proc)]);
    $url = tfl_abs('careers/' . $j['slug'] . '/'); $offices = $ctx['settings']['offices'] ?? [];
    $locs = []; $remote = false;
    foreach (($j['locs'] ?: [$j['loc']]) as $l) {
        if (preg_match('/^remote/i', $l)) { $remote = true; continue; }
        if (preg_match('/^hybrid$/i', $l)) continue;
        $addr = ['@type' => 'PostalAddress', 'addressLocality' => preg_replace('/\s*\(.*\)$/', '', $l)];
        foreach ($offices as $of) if (!empty($of['address']) && stripos($of['address'], $addr['addressLocality']) !== false && ($cn = tfl_country_of($of['address'])) !== '') { $addr['addressCountry'] = $cn; break; }
        $locs[] = ['@type' => 'Place', 'address' => $addr];
    }
    $descHtml = '<p>' . e($j['about']) . '</p>';
    foreach ([["What you'll do", $j['resp']], ['What you bring', $j['req']], ['Nice to have', $j['nice']], ['What we offer', $j['offer'] ?? []], ['Who should join', $j['who'] ?? []]] as $blk) if (!empty($blk[1])) $descHtml .= '<h3>' . e($blk[0]) . '</h3><ul>' . implode('', array_map(function ($x) { return '<li>' . e($x) . '</li>'; }, $blk[1])) . '</ul>';
    $emp = ['full-time' => 'FULL_TIME', 'part-time' => 'PART_TIME', 'contract' => 'CONTRACTOR', 'internship' => 'INTERN', 'temporary' => 'TEMPORARY'][strtolower(trim((string)$j['type']))] ?? null;
    $node = ['@type' => 'JobPosting', '@id' => $url . '#job', 'title' => $j['title'], 'description' => $descHtml, 'datePosted' => $j['posted'], 'hiringOrganization' => ['@type' => 'Organization', 'name' => 'The Final Leap', 'sameAs' => tfl_base() . '/', '@id' => tfl_base() . '/#organization'], 'directApply' => true, 'url' => $url];
    if ($emp) $node['employmentType'] = $emp;
    if ($locs) $node['jobLocation'] = count($locs) === 1 ? $locs[0] : $locs;
    if ($remote) $node['jobLocationType'] = 'TELECOMMUTE';
    return shell(tfl_seo_title($j, $j['title'] . ' — Careers | The Final Leap'), tfl_seo_desc($j, $j['summary']), 'careers', $body, 2, '', '', ['path' => 'careers/' . $j['slug'] . '/', 'image' => '', 'crumbs' => [['Home', ''], ['Careers', 'careers/'], [$j['title'], null]], 'ld' => [$node]]);
}
