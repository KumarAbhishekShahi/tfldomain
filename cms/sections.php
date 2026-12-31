<?php
/* Page-builder section renderers + case-study / course / service pages. */

function img_tag($path, $alt, $cls, $pre, $lazy = true) {
    $abs = TFL_ROOT . '/' . $path; $wh = '';
    if (is_file($abs) && ($sz = @getimagesize($abs))) $wh = ' width="' . $sz[0] . '" height="' . $sz[1] . '"';
    $img = '<img alt="' . e($alt) . '" class="tfl-img ' . e($cls) . '" src="' . $pre . e($path) . '"' . $wh . ' decoding="async"' . ($lazy ? ' loading="lazy"' : '') . '/>';
    $webp = preg_replace('/\.(png|jpe?g)$/i', '.webp', $path);
    if ($webp !== $path && is_file(TFL_ROOT . '/' . $webp)) return '<picture><source srcset="' . $pre . e($webp) . '" type="image/webp"/>' . $img . '</picture>';
    return $img;
}
function btn_html($b, $pre) {
    $styles = ['primary' => 'bg-primary text-white hover:bg-[#163CA0] shadow-sm', 'outline' => 'border border-primary text-primary bg-white hover:bg-surface-alt-ice', 'light' => 'bg-white text-primary hover:bg-surface-bright shadow-md'];
    $u = link_url($b['url'], $pre);
    return '<a href="' . e($u) . '"' . ext_attrs($u) . ' class="inline-flex items-center justify-center font-semibold px-7 py-3.5 rounded-lg transition-all active:scale-[0.98] ' . ($styles[$b['style'] ?? 'primary'] ?? $styles['primary']) . '">' . e($b['label']) . '</a>';
}
function bg_classes($bg) {
    if ($bg === 'ice') return ['bg-surface-alt-ice border-y border-border-subtle', false];
    if ($bg === 'dark') return ['bg-text-heading text-white', true];
    return ['bg-surface-main', false];
}
function sec_open($s, $extra = '') {
    [$cls, $dark] = bg_classes($s['bg'] ?? 'white');
    return ['<section ' . (!empty($s['anchor']) ? 'id="' . e($s['anchor']) . '" ' : '') . 'class="scroll-mt-24 py-16 lg:py-24 ' . $cls . ' ' . $extra . '"><div class="max-w-7xl mx-auto px-6 lg:px-12">', '</div></section>', $dark];
}
function sec_head($s, $dark, $center = false, $mb = 'mb-12') {
    if (empty($s['eyebrow']) && empty($s['title']) && empty($s['text'])) return '';
    $o = '<div class="max-w-3xl ' . ($center ? 'mx-auto text-center' : '') . ' ' . $mb . '">';
    if (!empty($s['eyebrow'])) $o .= '<span class="text-label-eyebrow font-label-eyebrow ' . ($dark ? 'text-accent-gold-warning' : 'text-primary') . ' uppercase font-semibold">' . e($s['eyebrow']) . '</span>';
    if (!empty($s['title'])) $o .= '<h2 class="font-headline-lg text-headline-lg-mobile md:text-headline-lg ' . ($dark ? 'text-white' : 'text-text-heading') . ' font-bold tracking-tight mt-2">' . e($s['title']) . '</h2>';
    if (!empty($s['text'])) $o .= '<p class="text-body-lg ' . ($dark ? 'text-outline-variant' : 'text-on-surface-variant') . ' mt-4">' . e($s['text']) . '</p>';
    return $o . '</div>';
}
function grid_cols($n) { return ['2' => 'md:grid-cols-2', '3' => 'md:grid-cols-2 lg:grid-cols-3', '4' => 'sm:grid-cols-2 lg:grid-cols-4'][(string)$n] ?? 'md:grid-cols-2 lg:grid-cols-3'; }
function stat_cards($items, $dark = false, $pre = '', $stack = false) {
    /* $stack = true  -> compact vertical column of centred cards (used by hero banners)
     * $stack = false -> responsive grid (figure sections, case studies, service outcomes) */
    $o = $stack
        ? '<div class="flex flex-col gap-4 max-w-sm mx-auto">'
        : '<div class="grid grid-cols-2 lg:grid-cols-' . min(4, max(1, count($items))) . ' gap-4">';
    foreach ($items as $it) {
        $hasImage = !empty($it['image']);
        $light = !($dark || $hasImage);
        $mt = $stack ? 'mt-0.5' : 'mt-1';
        $o .= '<div class="relative overflow-hidden rounded-xl ' . ($stack ? 'py-2 px-6' : 'p-6') . ' border ' . ($light ? 'bg-white border-border-subtle' : 'bg-text-heading border-white/10') . ($stack ? ' flex flex-col items-center text-center' : '') . '">'
            . ($hasImage ? '<img src="' . e($pre . $it['image']) . '" alt="' . e($it['image_alt'] ?: '') . '" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async"/><div class="absolute inset-0 ' . ($dark ? 'bg-text-heading/60' : 'bg-text-heading/55') . '"></div>' : '')
            . '<div class="relative text-headline-md font-bold ' . ($light ? 'text-primary' : 'text-accent-gold-warning') . ' leading-tight">' . e($it['value']) . '</div>'
            . (!empty($it['label']) ? '<div class="relative text-body-sm ' . $mt . ' ' . ($light ? 'text-text-heading' : 'text-white') . ' font-medium' . ($stack ? ' w-full' : '') . '">' . e($it['label']) . '</div>' : '')
            . (!empty($it['note']) ? '<div class="relative text-xs ' . $mt . ' ' . ($light ? 'text-on-surface-variant' : 'text-outline-variant') . '">' . e($it['note']) . '</div>' : '')
            . '</div>';
    }
    return $o . '</div>';
}

/* ---- one renderer per section type; each returns an HTML string ('' to skip) */
function sec_hero($s, $ctx, $pre) {
    $btns = ''; foreach ($s['buttons'] as $b) $btns .= btn_html($b, $pre);
    $badges = ''; foreach ($s['badges'] as $b) $badges .= '<span class="inline-flex items-center gap-2 text-body-sm text-on-surface-variant font-medium">' . ($b['icon'] ? '<span class="material-symbols-outlined text-primary text-xl">' . e($b['icon']) . '</span>' : '') . e($b['text']) . '</span>';
    $hasRight = $s['image'] !== '' || $s['stats'];
    if ($s['image']) {
        $right = '<div class="rounded-2xl border border-border-subtle bg-white p-2 shadow-[0_20px_50px_-12px_rgba(29,26,78,0.25)]">' . ($s['image_caption'] ? '<div class="flex items-center gap-2 px-3 py-2 bg-text-heading rounded-t-lg"><span class="w-3 h-3 rounded-full bg-red-500"></span><span class="w-3 h-3 rounded-full bg-yellow-400"></span><span class="w-3 h-3 rounded-full bg-green-500"></span><span class="ml-2 text-xs font-mono text-outline-variant">' . e($s['image_caption']) . '</span></div>' : '')
            . img_tag($s['image'], $s['image_alt'] ?: $s['title'], 'w-full rounded-lg ' . ($s['image_caption'] ? 'rounded-t-none' : ''), $pre, false) . '</div>';
    } elseif ($s['stats']) $right = stat_cards($s['stats'], false, $pre, true); // hero cards stack vertically
    else $right = '';
    $hl = $s['highlight'] ? ' <span class="text-primary">' . e($s['highlight']) . '</span>' : '';
    $background = !empty($s['background_image']) ? img_tag($s['background_image'], $s['background_alt'] ?: '', 'absolute inset-0 w-full h-full object-cover', $pre, false) . '<div class="absolute inset-0 bg-white/75"></div>' : '<div class="absolute inset-0 metric-grid-pattern"></div>';
    return t(<<<'H'
<section {{id}}class="scroll-mt-24 bg-surface-alt-ice border-b border-border-subtle relative overflow-hidden">{{background}}
<div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-16 lg:py-24 grid lg:grid-cols-12 gap-12 items-center"><div class="{{lcol}}">{{eyebrow}}
<h1 class="font-headline-xl text-headline-xl-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight">{{title}}{{hl}}</h1>{{text}}
{{btns}}{{badges}}</div>{{right}}</div></section>
H, ['id' => $s['anchor'] ? 'id="' . e($s['anchor']) . '" ' : '', 'background' => $background, 'lcol' => $hasRight ? 'lg:col-span-7' : 'lg:col-span-9',
        'eyebrow' => $s['eyebrow'] ? '<span class="inline-flex items-center gap-2 mb-5 px-3 py-1.5 rounded-full bg-white border border-border-subtle text-label-eyebrow font-label-eyebrow text-secondary uppercase font-semibold"><span class="w-2 h-2 rounded-full bg-secondary"></span>' . e($s['eyebrow']) . '</span>' : '',
        'title' => e($s['title']), 'hl' => $hl, 'text' => $s['text'] ? '<p class="text-body-lg text-on-surface-variant mt-5 max-w-2xl">' . nl2br(e($s['text'])) . '</p>' : '',
        'btns' => $btns ? '<div class="mt-8 flex flex-wrap gap-4">' . $btns . '</div>' : '', 'badges' => $badges ? '<div class="mt-8 pt-6 border-t border-border-subtle flex flex-wrap gap-x-8 gap-y-3">' . $badges . '</div>' : '',
        'right' => $right ? '<div class="lg:col-span-5">' . $right . '</div>' : '']);
}
function sec_text($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s); $center = $s['align'] === 'center';
    [$html] = md_render($s['body'], $pre);
    return $o . sec_head($s, $dark, $center, 'mb-8') . '<div class="max-w-3xl ' . ($center ? 'mx-auto text-center' : '') . ' prose-tfl ' . ($dark ? 'prose-invert-tfl' : '') . '">' . $html . '</div>' . $c;
}
function sec_cards($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s); $cards = '';
    foreach ($s['items'] as $i => $it) {
        $link = $it['link_label'] ? '<a href="' . e(link_url($it['link_url'], $pre)) . '"' . ext_attrs($it['link_url']) . ' class="inline-flex items-center text-primary text-body-sm font-semibold mt-5 group-hover:underline">' . e($it['link_label']) . '<span class="material-symbols-outlined ml-1 text-base">arrow_forward</span></a>' : '';
        $cards .= '<div class="group flex flex-col p-7 rounded-xl border ' . ($dark ? 'bg-white/5 border-white/10' : 'bg-white border-border-subtle hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)]') . ' transition-all">'
            . (!empty($it['image']) ? '<div class="-mx-7 -mt-7 mb-5 overflow-hidden rounded-t-xl">' . img_tag($it['image'], $it['image_alt'] ?: $it['title'], 'w-full h-40 object-cover', $pre) . '</div>' : '')
            . ($it['icon'] ? '<div class="w-12 h-12 rounded-lg ' . ($dark ? 'bg-white/10 text-accent-gold-warning' : 'bg-surface-alt-ice border border-border-subtle text-primary') . ' flex items-center justify-center mb-5"><span class="material-symbols-outlined text-[26px]">' . e($it['icon']) . '</span></div>' : '')
            . ($it['tag'] ? '<span class="text-xs font-mono uppercase tracking-wider ' . ($dark ? 'text-accent-gold-warning' : 'text-secondary') . ' mb-2">' . e($it['tag']) . '</span>' : '')
            . '<h3 class="font-headline-sm text-headline-sm ' . ($dark ? 'text-white' : 'text-text-heading') . ' font-bold mb-2">' . e($it['title']) . '</h3>'
            . ($it['text'] ? '<p class="text-body-sm ' . ($dark ? 'text-outline-variant' : 'text-on-surface-variant') . ' leading-relaxed">' . e($it['text']) . '</p>' : '') . $link . '</div>';
    }
    return $o . sec_head($s, $dark) . '<div class="grid gap-6 ' . grid_cols($s['columns']) . '">' . $cards . '</div>' . $c;
}
function steps_grid($items, $dark = false, $pre = '') {
    $n = count($items); $cols = $n >= 4 ? 'md:grid-cols-2 lg:grid-cols-4' : ($n == 3 ? 'md:grid-cols-3' : 'md:grid-cols-2'); $o = '<div class="grid gap-6 ' . $cols . '">';
    foreach ($items as $i => $it) $o .= '<div class="relative p-7 rounded-xl border ' . ($dark ? 'bg-white/5 border-white/10' : 'bg-white border-border-subtle') . '">' . (!empty($it['image']) ? '<div class="-mx-7 -mt-7 mb-5 overflow-hidden rounded-t-xl"><img src="' . e($pre . $it['image']) . '" alt="' . e($it['image_alt'] ?: $it['title']) . '" class="w-full h-36 object-cover" loading="lazy" decoding="async"/></div>' : '') . '<div class="flex items-center justify-between mb-4"><span class="w-10 h-10 rounded-full bg-primary text-white font-bold flex items-center justify-center">' . ($i + 1) . '</span>' . (!empty($it['kicker']) ? '<span class="text-xs font-mono uppercase tracking-wider ' . ($dark ? 'text-accent-gold-warning' : 'text-secondary') . '">' . e($it['kicker']) . '</span>' : '') . '</div><h3 class="font-headline-sm text-headline-sm ' . ($dark ? 'text-white' : 'text-text-heading') . ' font-bold mb-2">' . e($it['title']) . '</h3>' . (!empty($it['text']) ? '<p class="text-body-sm ' . ($dark ? 'text-outline-variant' : 'text-on-surface-variant') . ' leading-relaxed">' . e($it['text']) . '</p>' : '') . '</div>';
    return $o . '</div>';
}
function sec_steps($s, $ctx, $pre) { [$o, $c, $dark] = sec_open($s); return $o . sec_head($s, $dark) . steps_grid($s['items'], $dark, $pre) . $c; }
function sec_stats($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s, '!py-12 lg:!py-16'); $items = '';
    foreach ($s['items'] as $it) {
        $hasImage = !empty($it['image']);
        $items .= '<div class="relative overflow-hidden text-center px-4 ' . ($hasImage ? 'rounded-xl border border-border-subtle py-8 bg-text-heading' : '') . '">' . ($hasImage ? '<img src="' . e($pre . $it['image']) . '" alt="' . e($it['image_alt'] ?: '') . '" class="absolute inset-0 w-full h-full object-cover" loading="lazy" decoding="async"/><div class="absolute inset-0 bg-text-heading/55"></div>' : '') . '<div class="relative text-headline-xl font-extrabold ' . ($hasImage || $dark ? 'text-accent-gold-warning' : 'text-primary') . '">' . e($it['value']) . '</div>' . (!empty($it['label']) ? '<div class="relative mt-2 text-body-md ' . ($hasImage || $dark ? 'text-white' : 'text-on-surface-variant') . ' max-w-xs mx-auto">' . nl2br(e($it['label'])) . '</div>' : '') . (!empty($it['note']) ? '<div class="relative text-xs mt-1 ' . ($hasImage || $dark ? 'text-outline-variant' : 'text-outline') . '">' . e($it['note']) . '</div>' : '') . '</div>';
    }
    return $o . sec_head($s, $dark, true, 'mb-8') . '<div class="grid gap-8 md:grid-cols-' . min(4, max(1, count($s['items']))) . ' divide-y md:divide-y-0 md:divide-x ' . ($dark ? 'divide-white/10' : 'divide-border-subtle') . '">' . $items . '</div>' . $c;
}
function sec_split($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s); [$body] = md_render($s['body'], $pre);
    $bul = $s['bullets'] ? '<ul class="mt-6 space-y-3">' . implode('', array_map(function ($b) use ($dark) { return '<li class="flex gap-3"><span class="material-symbols-outlined text-primary text-xl shrink-0 mt-0.5">check_circle</span><span class="text-body-md ' . ($dark ? 'text-outline-variant' : 'text-on-surface-variant') . '">' . e($b) . '</span></li>'; }, $s['bullets'])) . '</ul>' : '';
    $btn = $s['button_label'] ? '<div class="mt-8">' . btn_html(['label' => $s['button_label'], 'url' => $s['button_url'] ?: '#', 'style' => 'primary'], $pre) . '</div>' : '';
    $text = '<div>' . sec_head($s, $dark, false, 'mb-6') . ($body ? '<div class="prose-tfl ' . ($dark ? 'prose-invert-tfl' : '') . '">' . $body . '</div>' : '') . $bul . $btn . '</div>';
    $img = $s['image'] ? '<div class="rounded-2xl border border-border-subtle bg-white p-2 shadow-[0_20px_50px_-12px_rgba(29,26,78,0.2)]">' . img_tag($s['image'], $s['image_alt'] ?: $s['title'], 'w-full rounded-lg', $pre) . '</div>' : '';
    if (!$img) return $o . '<div class="max-w-3xl">' . $text . '</div>' . $c;
    return $o . '<div class="grid lg:grid-cols-2 gap-12 items-center">' . ($s['image_side'] === 'left' ? $img . $text : $text . $img) . '</div>' . $c;
}
function sec_figure($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s);
    return $o . sec_head($s, $dark, true) . '<div class="rounded-2xl border border-border-subtle bg-white p-2 shadow-[0_20px_50px_-12px_rgba(29,26,78,0.2)] max-w-5xl mx-auto">' . img_tag($s['image'], $s['image_alt'] ?: $s['title'], 'w-full rounded-lg', $pre) . '</div>' . ($s['stats'] ? '<div class="max-w-5xl mx-auto mt-8">' . stat_cards($s['stats'], $dark, $pre) . '</div>' : '') . $c;
}
function sec_testimonials($s, $ctx, $pre) {
    $list = testimonials_for($ctx, $s['tag'], $s['limit'] ?: 3); if (!$list) return '';
    [$o, $c, $dark] = sec_open($s); $cards = ''; foreach ($list as $x) $cards .= testimonial_card($x, $pre);
    $cols = count($list) >= 3 ? 'md:grid-cols-2 lg:grid-cols-3' : (count($list) == 2 ? 'md:grid-cols-2' : 'max-w-2xl mx-auto');
    $background = !empty($s['background_image']) ? '<div class="absolute inset-0 overflow-hidden"><img src="' . e($pre . $s['background_image']) . '" alt="' . e($s['background_alt'] ?: '') . '" class="w-full h-full object-cover" loading="lazy" decoding="async"/><div class="absolute inset-0 bg-white/75"></div></div>' : '';
    return $background ? '<section ' . (!empty($s['anchor']) ? 'id="' . e($s['anchor']) . '" ' : '') . 'class="relative scroll-mt-24 py-16 lg:py-24 ' . bg_classes($s['bg'] ?? 'white')[0] . '">' . $background . '<div class="relative max-w-7xl mx-auto px-6 lg:px-12">' . sec_head($s, $dark, true) . '<div class="grid gap-6 ' . $cols . '">' . $cards . '</div></div></section>' : $o . sec_head($s, $dark, true) . '<div class="grid gap-6 ' . $cols . '">' . $cards . '</div>' . $c;
}
function home_case($c, $pre) {
    $image = !empty($c['cover']) ? '<a href="' . $pre . 'case-studies/' . e($c['slug']) . '/index.html" class="block mb-5 -mx-7 -mt-7 overflow-hidden"><img src="' . $pre . e($c['cover']) . '" alt="' . e($c['cover_alt'] ?: $c['title']) . '" class="w-full h-40 object-cover" loading="lazy" decoding="async"/></a>' : '';
    return t(<<<'H'
<div class="bg-surface-main border border-border-subtle rounded-xl p-7 flex flex-col justify-between shadow-sm hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] hover:border-primary transition-all duration-200">
<div>{{image}}<div class="flex items-center justify-between mb-4"><span class="text-xs font-semibold px-2.5 py-1 rounded bg-surface-alt-card text-text-heading border border-border-subtle">{{badge}}</span><span class="text-xs text-on-surface-variant font-mono">{{duration}}</span></div>
<h3 class="font-headline-sm text-headline-sm text-text-heading font-bold mb-3"><a class="hover:text-primary transition-colors" href="{{pre}}case-studies/{{slug}}/index.html">{{client}}</a></h3>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-6"><strong class="text-text-heading font-semibold">Challenge:</strong> {{challenge}}</p></div>
<div class="pt-4 border-t border-border-subtle"><span class="block text-xs uppercase font-label-eyebrow text-secondary font-bold">Outcome</span><span class="font-headline-md text-headline-sm text-primary font-bold">{{value}}</span><span class="block text-body-sm text-on-surface-variant mt-1 font-medium">{{label}}</span></div></div>
H, ['image' => $image, 'badge' => e($c['badge']), 'duration' => e($c['duration']), 'pre' => $pre, 'slug' => e($c['slug']), 'client' => e($c['client']), 'challenge' => e(first_sentence($c['challenge'])), 'value' => e($c['metric_value']), 'label' => e($c['metric_label'])]);
}
function home_post($p, $pre) {
    $tags = pill($p['category']); if (!empty($p['tags'][0])) $tags .= pill($p['tags'][0]);
    $image = !empty($p['cover']) ? '<a href="' . $pre . 'insights/' . e($p['slug']) . '/index.html" class="block"><img src="' . $pre . e($p['cover']) . '" alt="' . e($p['cover_alt'] ?: $p['title']) . '" class="w-full h-40 object-cover" loading="lazy" decoding="async"/></a>' : '';
    return '<article class="flex flex-col border border-border-subtle rounded-xl overflow-hidden hover:border-primary transition-all duration-200 group bg-surface-main">' . $image . '<div class="p-6 flex flex-col flex-1 justify-between"><div><div class="flex flex-wrap gap-2 mb-4">' . $tags . '</div><h3 class="font-headline-sm text-headline-sm text-text-heading font-bold mb-3 group-hover:text-primary transition-colors">' . e($p['title']) . '</h3></div><a class="inline-flex items-center text-primary font-headline-sm text-body-sm font-semibold mt-6" href="' . $pre . 'insights/' . e($p['slug']) . '/index.html">Read Article<span class="material-symbols-outlined ml-1 text-xs">arrow_forward</span></a></div></article>';
}
function sec_cases($s, $ctx, $pre) {
    $list = array_slice(sort_by($ctx['cases'], 'date'), 0, $s['limit'] ?: 3); if (!$list) return '';
    [$o, $c, $dark] = sec_open($s); $cards = ''; foreach ($list as $x) $cards .= home_case($x, $pre);
    $more = '<a class="hidden md:inline-flex items-center gap-1 text-primary font-semibold shrink-0" href="' . $pre . 'case-studies/index.html">Explore More Case Studies<span class="material-symbols-outlined">arrow_forward</span></a>';
    return $o . '<div class="flex items-end justify-between gap-6 flex-wrap">' . sec_head($s, $dark) . $more . '</div><div class="grid gap-6 md:grid-cols-3">' . $cards . '</div>' . $c;
}
function sec_posts($s, $ctx, $pre) {
    $list = array_slice(sort_by($ctx['posts'], 'date'), 0, $s['limit'] ?: 3); if (!$list) return '';
    [$o, $c, $dark] = sec_open($s); $cards = ''; foreach ($list as $x) $cards .= home_post($x, $pre);
    $more = '<a class="hidden md:inline-flex items-center gap-1 text-primary font-semibold shrink-0" href="' . $pre . 'insights/index.html">All Insights<span class="material-symbols-outlined">arrow_forward</span></a>';
    return $o . '<div class="flex items-end justify-between gap-6 flex-wrap">' . sec_head($s, $dark) . $more . '</div><div class="grid gap-6 md:grid-cols-3">' . $cards . '</div>' . $c;
}
function course_card($c, $pre) {
    $comp = ''; foreach ($c['competencies'] as $x) $comp .= '<li class="flex gap-2.5"><span class="material-symbols-outlined text-primary text-lg shrink-0">check_circle</span><span class="text-body-sm text-on-surface-variant">' . e($x) . '</span></li>';
    $image = !empty($c['image']) ? '<div class="-mx-7 -mt-7 mb-6 overflow-hidden rounded-t-xl">' . img_tag($c['image'], $c['image_alt'] ?: $c['title'], 'w-full h-44 object-cover', $pre) . '</div>' : '';
    return t(<<<'H'
<article class="flex flex-col bg-white border border-border-subtle rounded-xl p-7 hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] transition-all">
{{image}}
<div class="flex items-center justify-between mb-4"><span class="text-xs font-mono font-bold uppercase tracking-wider text-secondary">{{track}}</span><span class="inline-flex items-center gap-1 text-xs text-on-surface-variant font-medium"><span class="material-symbols-outlined text-base">schedule</span>{{dur}}</span></div>
<div class="w-12 h-12 rounded-lg bg-surface-alt-ice border border-border-subtle flex items-center justify-center text-primary mb-4"><span class="material-symbols-outlined text-[26px]">{{icon}}</span></div>
<h3 class="font-headline-sm text-headline-md text-text-heading font-bold mb-2"><a class="hover:text-primary transition-colors" href="{{href}}">{{title}}</a></h3>
<p class="text-body-sm text-on-surface-variant leading-relaxed mb-5">{{summary}}</p><ul class="space-y-2 mb-6">{{comp}}</ul>
<div class="mt-auto pt-5 border-t border-border-subtle flex items-center justify-between gap-3"><span class="text-xs font-mono uppercase text-on-surface-variant">{{aud}}</span><a class="inline-flex items-center gap-1 text-primary text-body-sm font-semibold shrink-0 hover:underline" href="{{href}}">Course details<span class="material-symbols-outlined text-base">arrow_forward</span></a></div></article>
H, ['image' => $image, 'track' => e($c['track']), 'dur' => e($c['duration_label']), 'icon' => e($c['icon']), 'href' => e($pre . 'training/' . $c['slug'] . '/index.html'), 'title' => e($c['title']), 'summary' => e($c['summary']), 'comp' => $comp, 'aud' => $c['audience'] ? 'Target: ' . e($c['audience']) : '']);
}
function sec_courses($s, $ctx, $pre) {
    $list = sort_order($ctx['courses']); if (!$list) return '';
    [$o, $c, $dark] = sec_open($s); $cards = ''; foreach ($list as $x) $cards .= course_card($x, $pre);
    $matrix = '';
    if ($s['matrix']) {
        $rows = ''; foreach ($list as $x) $rows .= '<tr class="border-t border-border-subtle align-top"><td class="p-4 font-semibold text-text-heading"><a class="hover:text-primary" href="' . e($pre . 'training/' . $x['slug'] . '/index.html') . '">' . e($x['title']) . '</a></td><td class="p-4 text-on-surface-variant">' . e($x['duration']) . '<div class="text-xs mt-1">' . e($x['format']) . '</div></td><td class="p-4 text-on-surface-variant">' . e(implode('; ', array_slice($x['prerequisites'], 0, 2))) . '</td><td class="p-4 text-on-surface-variant">' . e($x['key_outcome']) . '</td><td class="p-4 text-primary font-semibold whitespace-nowrap">' . e($x['impact']) . '</td></tr>';
        $matrix = '<div id="matrix" class="scroll-mt-24 mt-16"><h3 class="font-headline-md text-headline-md text-text-heading font-bold mb-2">Curriculum Matrix &amp; Delivery Specifications</h3><p class="text-on-surface-variant mb-6">Format, prerequisites and measured outcomes across every track.</p><div class="overflow-x-auto rounded-xl border border-border-subtle bg-white"><table class="w-full text-left text-body-sm min-w-[760px]"><thead class="bg-surface-alt-ice text-xs uppercase tracking-wider text-on-surface-variant"><tr><th class="p-4">Program</th><th class="p-4">Duration &amp; format</th><th class="p-4">Prerequisites</th><th class="p-4">Key outcome</th><th class="p-4">DORA focus</th></tr></thead><tbody>' . $rows . '</tbody></table></div></div>';
    }
    return $o . sec_head($s, $dark) . '<div class="grid gap-6 ' . (count($list) >= 3 ? 'md:grid-cols-2' : 'md:grid-cols-2') . '">' . $cards . '</div>' . $matrix . $c;
}
function sec_services($s, $ctx, $pre) {
    $list = sort_order($ctx['services']); if (!$list) return '';
    [$o, $c, $dark] = sec_open($s); $cards = '';
    foreach ($list as $i => $x) {
        $hl = ''; foreach ($x['highlights'] as $h) $hl .= '<li class="flex gap-2.5"><span class="material-symbols-outlined text-primary text-lg shrink-0">done</span><span class="text-body-sm text-on-surface-variant">' . e($h) . '</span></li>';
        $href = e($pre . 'consulting/' . $x['slug'] . '/index.html');
        $image = !empty($x['image']) ? '<div class="-mx-8 -mt-8 mb-6 overflow-hidden rounded-t-xl">' . img_tag($x['image'], $x['image_alt'] ?: $x['title'], 'w-full h-44 object-cover', $pre) . '</div>' : '';
        $cards .= '<article id="track-' . ($i + 1) . '" class="scroll-mt-24 flex flex-col bg-white border border-border-subtle rounded-xl p-8 hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] transition-all">' . $image . '<div class="flex items-center justify-between mb-5"><div class="w-12 h-12 rounded-lg bg-surface-alt-ice border border-border-subtle flex items-center justify-center text-primary"><span class="material-symbols-outlined text-[26px]">' . e($x['icon']) . '</span></div><span class="text-xs font-mono font-bold uppercase tracking-wider text-secondary">' . e($x['track']) . '</span></div><h3 class="font-headline-sm text-headline-md text-text-heading font-bold mb-2"><a class="hover:text-primary transition-colors" href="' . $href . '">' . e($x['title']) . '</a></h3><p class="text-body-sm text-on-surface-variant leading-relaxed mb-5">' . e($x['summary']) . '</p><ul class="space-y-2 mb-6">' . $hl . '</ul><a class="mt-auto inline-flex items-center gap-1 text-primary font-semibold hover:underline" href="' . $href . '">Explore this track<span class="material-symbols-outlined text-base">arrow_forward</span></a></article>';
    }
    return $o . sec_head($s, $dark) . '<div class="grid gap-6 md:grid-cols-2">' . $cards . '</div>' . $c;
}
function sec_team($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s); $cards = '';
    foreach ($s['members'] as $m) $cards .= '<div class="text-center bg-white border border-border-subtle rounded-xl p-7">' . ($m['image'] ? '<img src="' . $pre . e($m['image']) . '" alt="' . e($m['image_alt'] ?: $m['name']) . '" class="w-20 h-20 rounded-full object-cover mx-auto mb-4" loading="lazy" decoding="async"/>' : '<span class="w-20 h-20 rounded-full bg-primary text-white flex items-center justify-center text-2xl font-bold mx-auto mb-4">' . e(initials($m['name'])) . '</span>') . '<h3 class="font-headline-sm text-text-heading font-bold">' . e($m['name']) . '</h3><div class="text-body-sm text-primary font-medium mt-1">' . e($m['role']) . '</div>' . ($m['bio'] ? '<p class="text-body-sm text-on-surface-variant mt-3 leading-relaxed">' . e($m['bio']) . '</p>' : '') . '</div>';
    if (!empty($s['background_image'])) {
        [$bg, $dark] = bg_classes($s['bg'] ?? 'white');
        $image = img_tag($s['background_image'], $s['background_alt'] ?: '', 'absolute inset-0 w-full h-full object-cover', $pre, false);
        $overlay = '<div class="absolute inset-0 ' . ($dark ? 'bg-text-heading/75' : 'bg-white/75') . '"></div>';
        return '<section ' . (!empty($s['anchor']) ? 'id="' . e($s['anchor']) . '" ' : '') . 'class="scroll-mt-24 py-16 lg:py-24 relative overflow-hidden ' . $bg . '">' . $image . $overlay . '<div class="relative max-w-7xl mx-auto px-6 lg:px-12">' . sec_head($s, $dark, true) . '<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-' . min(4, max(1, count($s['members']))) . '">' . $cards . '</div></div></section>';
    }
    return $o . sec_head($s, $dark, true) . '<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-' . min(4, max(1, count($s['members']))) . '">' . $cards . '</div>' . $c;
}
function sec_faq($s, $ctx, $pre) { if (!$s['items']) return ''; [$o, $c, $dark] = sec_open($s); return $o . sec_head($s, $dark, true) . '<div class="max-w-3xl mx-auto">' . faq_html($s['items']) . '</div>' . $c; }
/** Same subscribe card as the Insights sidebar (heading, text, email + Subscribe), for pages that need a signup (e.g. Training). */
function sec_newsletter($s, $ctx, $pre) {
    [$o, $cl, $dark] = sec_open($s);
    return $o . '<div class="max-w-xl mx-auto"><div class="bg-surface-alt-ice border border-border-subtle rounded-xl p-6"><h3 class="font-headline-sm text-text-heading font-bold">' . e($s['title']) . '</h3>' . ($s['text'] !== '' ? '<p class="text-body-sm text-on-surface-variant mt-1">' . e($s['text']) . '</p>' : '') . newsletter('training') . '</div></div>' . $cl;
}
function sec_timeline($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s); $rows = '';
    foreach ($s['items'] as $it) $rows .= '<li class="relative pl-10 pb-10 last:pb-0"><span class="absolute left-0 top-1 w-4 h-4 rounded-full bg-primary ring-4 ring-primary-fixed"></span>' . ($it['kicker'] ? '<div class="text-xs font-mono uppercase tracking-wider text-secondary mb-1">' . e($it['kicker']) . '</div>' : '') . '<h3 class="font-headline-sm text-text-heading font-bold">' . e($it['title']) . '</h3>' . ($it['text'] ? '<p class="text-body-sm text-on-surface-variant mt-1 leading-relaxed">' . e($it['text']) . '</p>' : '') . '</li>';
    return $o . sec_head($s, $dark) . '<ol class="relative max-w-3xl border-l-2 border-border-subtle ml-2">' . $rows . '</ol>' . $c;
}
function sec_offices($s, $ctx, $pre) {
    $off = $ctx['settings']['offices']; if (!$off) return '';
    [$o, $c, $dark] = sec_open($s); $cards = '';
    foreach ($off as $x) $cards .= '<div class="bg-white border border-border-subtle rounded-xl p-6 hover:border-primary transition-colors"><div class="flex items-center justify-between mb-4"><span class="w-11 h-11 rounded-lg bg-surface-alt-ice border border-border-subtle flex items-center justify-center text-primary"><span class="material-symbols-outlined">' . e($x['icon']) . '</span></span><span class="text-xs font-mono font-bold tracking-wider text-secondary">' . e($x['tag']) . '</span></div><h3 class="font-headline-sm text-text-heading font-bold">' . e($x['country']) . '</h3><div class="text-body-sm text-primary font-medium">' . e($x['role']) . '</div><p class="text-body-sm text-on-surface-variant mt-3 leading-relaxed">' . nl2br(e($x['address'])) . '</p>' . ($x['zone'] ? '<div class="mt-3 text-xs font-mono text-on-surface-variant">Zone: ' . e($x['zone']) . '</div>' : '') . '</div>';
    return $o . sec_head($s, $dark, true) . '<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-' . min(4, max(1, count($off))) . '">' . $cards . '</div>' . $c;
}
function sec_contact_form($s, $ctx, $pre) {
    $st = $ctx['settings']; $email = $st['email'] ?: 'support@thefinalleap.top'; $phone = $st['phone'] ?: '+91 20 3502 7964'; $tel = preg_replace('/[^+0-9]/', '', $phone);
    $background = !empty($s['background_image']) ? img_tag($s['background_image'], $s['background_alt'] ?: '', 'absolute inset-0 w-full h-full object-cover', $pre, false) . '<div class="absolute inset-0 bg-white/75"></div>' : '';
    $inp = 'class="w-full h-11 px-4 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"';
    $opt = function ($a) { $o = ''; foreach ($a as $x) $o .= '<option>' . e($x) . '</option>'; return $o; };
    return t(<<<'H'
<section {{id}}class="scroll-mt-24 relative overflow-hidden py-16 lg:py-24 bg-surface-main">{{background}}<div class="relative max-w-7xl mx-auto px-6 lg:px-12">
<div class="max-w-3xl mb-12"><span class="text-label-eyebrow font-label-eyebrow text-secondary uppercase font-semibold">{{eyebrow}}</span><h1 class="font-headline-xl text-headline-xl-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight mt-2">{{title}}</h1><p class="text-body-lg text-on-surface-variant mt-4">{{text}}</p></div>
<div class="grid lg:grid-cols-12 gap-10"><div id="booking-form" class="lg:col-span-7 scroll-mt-28 bg-white border border-border-subtle rounded-2xl p-6 lg:p-9 shadow-sm">
<h2 class="font-headline-md text-headline-md text-text-heading font-bold">Consulting &amp; Intake Brief</h2><p class="text-body-sm text-on-surface-variant mt-1 mb-6">Direct submission to our forward-deployed engagement team.</p>
<form id="contact-form" data-form="contact" data-mail="{{email}}" class="space-y-5"><div class="grid sm:grid-cols-2 gap-5"><label class="block text-label-md font-medium text-text-heading mb-1.5">Name *<input id="contact-name" name="name" autocomplete="name" required class="mt-1.5 w-full h-11 px-4 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"/></label>
<label class="block text-label-md font-medium text-text-heading mb-1.5">Work Email *<input id="contact-email" name="email" autocomplete="email" type="email" required class="mt-1.5 w-full h-11 px-4 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"/></label></div>
<div class="grid sm:grid-cols-2 gap-5"><label class="block text-label-md font-medium text-text-heading">Company &amp; Role<input id="contact-role" name="role" autocomplete="organization" class="mt-1.5 w-full h-11 px-4 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none"/></label>
<label class="block text-label-md font-medium text-text-heading">Team Size<select id="team-size" name="team_size" class="mt-1.5 w-full h-11 px-3 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none">{{sizes}}</select></label></div>
<label class="block text-label-md font-medium text-text-heading">What are you looking to solve?<select id="problem-type" name="problem_type" class="mt-1.5 w-full h-11 px-3 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none">{{types}}</select></label>
<label class="block text-label-md font-medium text-text-heading">Project Details / Message<textarea id="project-details" name="message" rows="5" class="mt-1.5 w-full p-4 rounded-lg border border-border-subtle bg-white text-body-md focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none resize-none"></textarea></label>
<div class="tfl-hp" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"/></label></div><button type="submit" class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white font-semibold px-8 py-3.5 rounded-lg transition-colors">Book a Discovery Call<span class="material-symbols-outlined ml-2">arrow_forward</span></button>
<p class="flex items-center gap-2 text-xs text-on-surface-variant"><span class="material-symbols-outlined text-base text-primary">verified_user</span>Strict NDA and zero commercial spam</p><p class="tfl-msg text-body-sm" role="status" aria-live="polite"></p></form></div>
<aside class="lg:col-span-5"><div class="bg-text-heading text-white rounded-2xl p-8 lg:p-9"><div class="flex items-center gap-3 mb-4"><span class="material-symbols-outlined text-accent-gold-warning text-3xl">headset_mic</span><h2 class="font-headline-md text-headline-md font-bold">Senior Advisory Desk</h2></div>
<p class="text-outline-variant leading-relaxed mb-6">Our engagement leads are forward-deployed software architects, not commission sales reps. When you reach out, you talk directly with practitioners who solve pipeline bottlenecks.</p>
<ul class="space-y-5"><li class="flex gap-4"><span class="material-symbols-outlined text-accent-gold-warning">mail</span><div><div class="text-xs uppercase tracking-wider text-outline-variant">Direct transmission</div><a class="font-semibold hover:text-accent-gold-warning" href="mailto:{{email}}">{{email}}</a></div></li>
<li class="flex gap-4"><span class="material-symbols-outlined text-accent-gold-warning">call</span><div><div class="text-xs uppercase tracking-wider text-outline-variant">Advisory switchboard</div><a class="font-semibold hover:text-accent-gold-warning" href="tel:{{tel}}">{{phone}}</a></div></li>
<li class="flex gap-4"><span class="material-symbols-outlined text-accent-gold-warning">schedule</span><div><div class="text-xs uppercase tracking-wider text-outline-variant">Operating cadence</div><div class="font-semibold">{{hours}}</div><div class="text-xs text-outline-variant mt-0.5">Average technical triage SLA: &lt; 24 hours</div></div></li></ul>
<div class="mt-8 pt-6 border-t border-white/10"><div class="text-xs uppercase tracking-wider text-accent-gold-warning mb-3">Our operating guarantee</div><ul class="space-y-2.5 text-body-sm"><li class="flex gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-lg">check_circle</span>100% practitioner-led technical audit scoping</li><li class="flex gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-lg">check_circle</span>Clear architecture blueprints before any retainer</li><li class="flex gap-2.5"><span class="material-symbols-outlined text-accent-gold-warning text-lg">check_circle</span>DORA metric targets anchored to executive P&amp;L</li></ul></div></div></aside></div></div></section>
H, ['id' => $s['anchor'] ? 'id="' . e($s['anchor']) . '" ' : '', 'background' => $background, 'eyebrow' => e($s['eyebrow'] ?: 'Direct Technical Advisory'), 'title' => e($s['title'] ?: "Let's Talk About Your Team's AI Gap"), 'text' => e($s['text'] ?: 'Book a 30-minute discovery call with a senior practitioner, or send a message — we respond within one business day.'),
        'email' => e($email), 'tel' => e($tel), 'phone' => e($phone), 'hours' => e($st['hours'] ?: 'Mon–Sat 9AM–7PM IST'), 'sizes' => $opt(['1-10 engineers', '11-50 engineers', '51-200 engineers', '200+ engineers']),
        'types' => $opt(['AI Adoption Consulting', 'Engineering Excellence Consulting', 'Training Programs', 'Joint Engagement', 'Other'])]);
}
function sec_cta($s, $ctx, $pre) {
    $u = link_url($s['button_url'] ?: 'contact/index.html#booking-form', $pre); $u2 = $s['button2_label'] ? link_url($s['button2_url'] ?: '#', $pre) : '';
    return cta_band($pre, $s['title'], $s['text'], $s['button_label'] ?: 'Book a Discovery Call', $u, $s['button2_label'], $u2, $s['anchor'], $s['background_image'] ?? '', $s['background_alt'] ?? '');
}
function sec_html($s, $ctx, $pre) { return ($s['anchor'] ? '<div id="' . e($s['anchor']) . '"></div>' : '') . str_replace('{{root}}', $pre, $s['html']); }

/* ============================================================================
 * v5 sections: evidence band, inline diagram, comparison columns, diagnostic
 * checklist and metric matrix. Styles live in assets/css/site.css (tfl-*),
 * so they do not depend on a Tailwind rebuild.
 * ========================================================================== */

/** Shared head for v5 sections (own typography, independent of Tailwind config). */
function tfl5_head($s, $dark, $center = false) {
    if (empty($s['eyebrow']) && empty($s['title']) && empty($s['text'])) return '';
    $o = '<div class="' . ($center ? 'text-center mx-auto ' : '') . ($dark ? 'tfl-sec-dark ' : '') . '" style="max-width:' . ($center ? '48rem' : '52rem') . ';margin-bottom:2.5rem' . ($center ? ';margin-left:auto;margin-right:auto' : '') . '">';
    if (!empty($s['eyebrow'])) $o .= '<span class="tfl-kicker"><span class="bar"></span>' . e($s['eyebrow']) . '</span>';
    if (!empty($s['title'])) $o .= '<h2 class="tfl-sec-title">' . e($s['title']) . '</h2>';
    if (!empty($s['text'])) $o .= '<p class="tfl-sec-intro"' . ($center ? ' style="margin-left:auto;margin-right:auto"' : '') . '>' . e($s['text']) . '</p>';
    return $o . '</div>';
}

/** Statistics that carry their source — the fix for unattributed headline numbers. */
function sec_evidence($s, $ctx, $pre) {
    if (empty($s['items'])) return '';
    [$o, $c, $dark] = sec_open($s);
    $cards = '';
    foreach ($s['items'] as $it) {
        $src = e($it['source'] ?? '');
        if (!empty($it['source_url'])) $src = '<a href="' . e($it['source_url']) . '" rel="noopener nofollow" target="_blank">' . $src . '</a>';
        $cards .= '<div class="tfl-ev-card' . (!empty($it['accent']) ? ' is-accent' : '') . '">'
            . '<div class="tfl-ev-fig">' . e($it['figure']) . '</div>'
            . '<p class="tfl-ev-claim">' . e($it['claim']) . '</p>'
            . ($src !== '' ? '<div class="tfl-ev-src">Source: ' . $src . '</div>' : '')
            . '</div>';
    }
    $note = !empty($s['note']) ? '<p class="tfl-ev-note">' . e($s['note']) . '</p>' : '';
    return $o . tfl5_head($s, $dark) . '<div class="tfl-ev' . ($dark ? ' tfl-ev-dark' : '') . '">' . $cards . '</div>' . $note . $c;
}

/** Inline SVG diagram (falls back to <img> for raster files or a missing file). */
function sec_diagram($s, $ctx, $pre) {
    $path = $s['image'] ?? '';
    if ($path === '') return '';
    [$o, $c, $dark] = sec_open($s);
    $abs = TFL_ROOT . '/' . ltrim($path, '/');
    $art = '';
    if (preg_match('/\.svg$/i', $path) && is_file($abs)) {
        $svg = (string)file_get_contents($abs);
        $svg = preg_replace('/<\?xml.*?\?>/s', '', $svg);
        $svg = preg_replace('/<!DOCTYPE.*?>/s', '', $svg);
        /* keep ids unique when several diagrams share a page */
        $uid = substr(md5($path), 0, 6);
        $svg = preg_replace_callback('/(id="|url\(#|href="#)([A-Za-z][\w\-]*)/', function ($m) use ($uid) { return $m[1] . $m[2] . '-' . $uid; }, $svg);
        /* keep aria-labelledby pointing at the renamed title/desc ids */
        $svg = preg_replace_callback('/aria-labelledby="([^"]+)"/', function ($m) use ($uid) {
            $ids = preg_split('/\s+/', trim($m[1]));
            foreach ($ids as &$id) $id .= '-' . $uid;
            return 'aria-labelledby="' . implode(' ', $ids) . '"';
        }, $svg);
        $art = $svg;
    } else {
        $art = img_tag($path, $s['image_alt'] ?: ($s['title'] ?? ''), 'w-full rounded-lg', $pre);
    }
    $legend = '';
    if (!empty($s['legend'])) {
        $legend = '<ul class="tfl-legend">';
        foreach ($s['legend'] as $l) $legend .= '<li><span class="dot"></span><span>' . e($l) . '</span></li>';
        $legend .= '</ul>';
    }
    $cap = !empty($s['caption']) ? '<figcaption class="tfl-fig-cap">' . e($s['caption']) . '</figcaption>' : '';
    $width = ($s['width'] ?? 'wide') === 'narrow' ? '56rem' : '72rem';
    return $o . tfl5_head($s, $dark, true)
        . '<figure style="margin:0 auto;max-width:' . $width . '"><div class="tfl-fig">' . $art . '</div>' . $legend . $cap . '</figure>' . $c;
}

/** Two columns: what we will / will not, before / after, myth / reality. */
function sec_compare($s, $ctx, $pre) {
    [$o, $c, $dark] = sec_open($s);
    $col = function ($title, $lines, $kind) {
        $items = '';
        foreach ($lines as $l) $items .= '<li><span class="mk">' . ($kind === 'good' ? '&#10003;' : '&#10005;') . '</span><span>' . e($l) . '</span></li>';
        return '<div class="tfl-cmp-col is-' . $kind . '"><div class="tfl-cmp-h">' . e($title) . '</div><ul class="tfl-cmp-list">' . $items . '</ul></div>';
    };
    $html = '<div class="tfl-cmp">'
        . $col($s['left_title'] ?: 'We will', $s['left_items'] ?? [], 'good')
        . $col($s['right_title'] ?: 'We will not', $s['right_items'] ?? [], 'bad')
        . '</div>';
    $note = !empty($s['note']) ? '<p class="tfl-ev-note">' . e($s['note']) . '</p>' : '';
    return $o . tfl5_head($s, $dark) . $html . $note . $c;
}

/** Numbered self-diagnostic: a question plus why it matters, with a CTA band. */
function sec_checklist($s, $ctx, $pre) {
    if (empty($s['items'])) return '';
    [$o, $c, $dark] = sec_open($s);
    $rows = ''; $n = 0;
    foreach ($s['items'] as $it) {
        $n++;
        $rows .= '<div class="tfl-check-item"><span class="tfl-check-n">' . $n . '</span><div>'
            . '<div class="tfl-check-q">' . e($it['question']) . '</div>'
            . (!empty($it['why']) ? '<p class="tfl-check-why">' . e($it['why']) . '</p>' : '')
            . '</div></div>';
    }
    $foot = '';
    if (!empty($s['foot_text'])) {
        $u = link_url($s['foot_url'] ?: 'contact/index.html#booking-form', $pre);
        $foot = '<div class="tfl-check-foot"><p>' . e($s['foot_text']) . '</p>'
            . ($s['foot_label'] ? '<a href="' . e($u) . '">' . e($s['foot_label']) . '</a>' : '') . '</div>';
    }
    return $o . tfl5_head($s, $dark) . '<div class="tfl-check" style="max-width:56rem">' . $rows . '</div>'
        . ($foot ? '<div style="max-width:56rem">' . $foot . '</div>' : '') . $c;
}

/** Table section: header line + rows, each written as "a | b | c". */
function sec_matrix($s, $ctx, $pre) {
    if (empty($s['rows'])) return '';
    [$o, $c, $dark] = sec_open($s);
    $heads = array_map('trim', explode('|', (string)($s['headers'] ?? '')));
    $th = ''; foreach ($heads as $h) if ($h !== '') $th .= '<th>' . e($h) . '</th>';
    $tr = '';
    foreach ($s['rows'] as $row) {
        $cells = array_map('trim', explode('|', (string)$row));
        $tr .= '<tr>';
        foreach ($cells as $cell) $tr .= '<td>' . e($cell) . '</td>';
        $tr .= '</tr>';
    }
    $note = !empty($s['note']) ? '<p class="tfl-matrix-note">' . e($s['note']) . '</p>' : '';
    return $o . tfl5_head($s, $dark) . '<div class="tfl-matrix"><table>' . ($th ? '<thead><tr>' . $th . '</tr></thead>' : '') . '<tbody>' . $tr . '</tbody></table></div>' . $note . $c;
}

function render_sections($sections, $ctx, $pre) {
    $out = '';
    foreach ($sections as $s) { $fn = 'sec_' . $s['type']; if (function_exists($fn)) $out .= $fn($s, $ctx, $pre) . "\n"; }
    return $out;
}

/* ---------------------------------------------------------------- CASE STUDIES */
function case_card($c) {
    $image = !empty($c['cover']) ? '<a href="' . e($c['slug']) . '/index.html" class="block -mx-8 -mt-8 mb-6 overflow-hidden"><img src="../' . e($c['cover']) . '" alt="' . e($c['cover_alt'] ?: $c['title']) . '" class="w-full h-44 object-cover" loading="lazy" decoding="async"/></a>' : '';
    return t(<<<'H'
<article class="case-study-card bg-surface-main rounded-xl border border-border-subtle p-8 flex flex-col justify-between shadow-sm hover:border-primary hover:shadow-[0_8px_24px_-4px_rgba(30,78,196,0.12)] transition-all duration-200" data-industry="{{ind}}">
<div>{{image}}<div class="flex items-center justify-between gap-4 mb-5"><span class="px-3 py-1 rounded-full bg-surface-alt-ice text-primary border border-border-subtle font-label-eyebrow text-label-eyebrow tracking-wider uppercase">{{badge}}</span><span class="text-on-surface-variant font-body-sm text-body-sm flex items-center gap-1"><span class="material-symbols-outlined text-base">{{micon}}</span>{{meta}}</span></div>
<h2 class="text-text-heading font-headline-sm text-headline-sm mb-4 leading-snug"><a href="{{slug}}/index.html" class="hover:text-primary transition-colors">{{title}}</a></h2>
<div class="space-y-4 mb-8"><div class="bg-surface-alt-card rounded-lg p-4 border border-border-subtle"><div class="flex items-center gap-2 text-text-heading font-headline-sm text-sm font-semibold mb-1"><span class="material-symbols-outlined text-primary text-base">troubleshoot</span>The Challenge</div><p class="text-on-surface-variant font-body-sm text-body-sm">{{challenge}}</p></div>
<div class="bg-surface-alt-card rounded-lg p-4 border border-border-subtle"><div class="flex items-center gap-2 text-text-heading font-headline-sm text-sm font-semibold mb-1"><span class="material-symbols-outlined text-primary text-base">architecture</span>What We Did</div><p class="text-on-surface-variant font-body-sm text-body-sm">{{approach}}</p></div></div></div>
<div class="pt-6 border-t border-border-subtle flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"><div><p class="text-primary font-headline-lg text-headline-lg font-bold">{{value}}</p><p class="text-on-surface-variant font-body-sm text-body-sm">{{label}}</p></div>
<a class="inline-flex items-center gap-1.5 text-primary font-headline-sm text-label-md hover:underline shrink-0" href="{{slug}}/index.html">Read Synthesis<span class="material-symbols-outlined text-base">arrow_forward</span></a></div></article>
H, ['image' => $image, 'ind' => e(implode(' ', array_map('slug_of', $c['filters']))), 'badge' => e($c['badge']), 'micon' => e($c['meta_icon']), 'meta' => e($c['meta']), 'slug' => e($c['slug']), 'title' => e($c['title']), 'challenge' => e($c['challenge']), 'approach' => e($c['approach']), 'value' => e($c['metric_value']), 'label' => e($c['metric_label'])]);
}
function listing_cases($page, $ctx) {
    $cases = sort_by($ctx['cases'], 'date'); $labels = [];
    foreach (['BFSI & FinTech', 'Enterprise SaaS', 'Cloud Infrastructure', 'Regulated Industries'] as $l) foreach ($cases as $c) if (in_array($l, $c['filters'], true)) { $labels[$l] = 1; break; }
    foreach ($cases as $c) foreach ($c['filters'] as $l) $labels[$l] = 1;
    $on = 'filter-btn px-4 py-2 rounded-lg text-label-md font-label-md transition-colors bg-primary text-on-primary font-semibold';
    $off = 'filter-btn px-4 py-2 rounded-lg text-label-md font-label-md transition-colors bg-surface-main text-on-surface-variant border border-border-subtle hover:border-primary hover:text-primary';
    $f = '<button class="' . $on . '" data-category="all">All Engagements</button>'; foreach (array_keys($labels) as $l) $f .= '<button class="' . $off . '" data-category="' . e(slug_of($l)) . '">' . e($l) . '</button>';
    $cards = ''; foreach ($cases as $c) $cards .= case_card($c);
    if (!$cards) $cards = '<div class="md:col-span-2 text-center py-14 bg-surface-alt-card border border-border-subtle rounded-xl"><p class="font-semibold text-text-heading">Case studies are being written up.</p></div>';
    $cta = @file_get_contents(TFL_CMS . '/templates/case-cta-card.html') ?: '';
    $hero = t(page_hero($page, 'Verified Production Deployments', 'Case Studies: Measurable Outcomes, Not Slide Decks', 'Real engagements, anonymised for client confidentiality — each with a verified before-and-after.'), ['extra' => '']);
    return $hero . '<section class="py-16 lg:py-20"><div class="max-w-7xl mx-auto px-6 lg:px-12"><div id="filter-container" class="flex flex-wrap gap-3 mb-10">' . $f . '</div><div id="case-studies-grid" class="grid gap-8 md:grid-cols-2">' . $cards . $cta . '</div></div></section>';
}
function case_page($c, $cases, $ctx) {
    $others = array_slice(array_values(array_filter(sort_by($cases, 'date'), function ($o) use ($c) { return $o['slug'] !== $c['slug']; })), 0, 2);
    [$story] = md_render($c['story'], '../../'); $stats = [];
    foreach ($c['stats'] as $sline) { $p = explode('|', $sline, 2); $stats[] = ['value' => trim($p[1] ?? $p[0]), 'label' => isset($p[1]) ? trim($p[0]) : '']; }
    $cov = $c['cover'] ? '<img src="../../' . e($c['cover']) . '" alt="' . e($c['cover_alt'] ?: $c['title']) . '" class="w-full rounded-2xl border border-border-subtle object-cover max-h-[26rem] mb-10" decoding="async"/>' : '';
    $more = ''; foreach ($others as $o) $more .= '<a href="../' . e($o['slug']) . '/index.html" class="group block border border-border-subtle rounded-xl p-6 hover:border-primary transition-colors bg-white"><span class="text-xs font-mono uppercase tracking-wider text-secondary">' . e($o['badge']) . '</span><h3 class="mt-2 font-headline-sm text-text-heading font-bold leading-snug group-hover:text-primary transition-colors">' . e($o['title']) . '</h3><div class="mt-3 text-primary font-bold">' . e($o['metric_value']) . '</div></a>';
    $snap = ''; foreach ([['Client', $c['client']], ['Industry', $c['badge']], ['Format', $c['duration']], ['Published', fmt_date($c['date'])]] as $r) if ($r[1]) $snap .= '<div class="flex justify-between gap-4"><dt class="text-on-surface-variant">' . $r[0] . '</dt><dd class="text-text-heading font-medium text-right">' . e($r[1]) . '</dd></div>';
    $chips = '<span class="px-3 py-1 rounded-full bg-white text-primary border border-border-subtle font-label-eyebrow text-label-eyebrow tracking-wider uppercase">' . e($c['badge']) . '</span>' . ($c['duration'] ? '<span class="px-3 py-1 rounded-full bg-white text-on-surface-variant border border-border-subtle text-label-md">' . e($c['duration']) . '</span>' : '') . ($c['meta'] ? '<span class="px-3 py-1 rounded-full bg-white text-on-surface-variant border border-border-subtle text-label-md inline-flex items-center gap-1"><span class="material-symbols-outlined text-base">' . e($c['meta_icon']) . '</span>' . e($c['meta']) . '</span>' : '');
    $tes = ''; $tl = testimonials_for($ctx, $c['slug'], 2); if ($tl) { $tes = '<section class="max-w-6xl mx-auto px-6 lg:px-12 pb-14"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-6">What the client said</h2><div class="grid gap-6 md:grid-cols-2">'; foreach ($tl as $x) $tes .= testimonial_card($x, '../../'); $tes .= '</div></section>'; }
    $body = t(<<<'H'
<main>
<section class="bg-surface-alt-ice border-b border-border-subtle relative overflow-hidden pb-16"><div class="absolute inset-0 metric-grid-pattern"></div><div class="relative max-w-6xl mx-auto px-6 lg:px-12 py-12 lg:py-16">
<nav class="text-body-sm text-on-surface-variant mb-6"><a class="hover:text-primary" href="../../index.html">Home</a> / <a class="hover:text-primary" href="../index.html">Case Studies</a> / <span class="text-text-heading">{{client}}</span></nav>
<div class="flex flex-wrap gap-2 mb-4">{{chips}}</div>
<h1 class="font-headline-xl text-headline-lg-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight max-w-4xl">{{title}}</h1>
<div class="mt-8 inline-flex flex-col bg-white border border-border-subtle rounded-xl px-6 py-4 shadow-sm"><span class="text-xs uppercase tracking-wider text-secondary font-bold">Headline outcome</span><span class="text-headline-lg font-bold text-primary leading-tight">{{value}}</span><span class="text-body-sm text-on-surface-variant max-w-md">{{label}}</span></div></div></section>
{{stats}}
<div class="max-w-6xl mx-auto px-6 lg:px-12 py-14 grid lg:grid-cols-12 gap-12"><article class="lg:col-span-8"><div class="grid sm:grid-cols-2 gap-4 mb-10">
<div class="bg-surface-alt-card rounded-xl p-5 border border-border-subtle"><div class="flex items-center gap-2 text-text-heading font-semibold mb-2"><span class="material-symbols-outlined text-primary">troubleshoot</span>The Challenge</div><p class="text-body-sm text-on-surface-variant leading-relaxed">{{challenge}}</p></div>
<div class="bg-surface-alt-card rounded-xl p-5 border border-border-subtle"><div class="flex items-center gap-2 text-text-heading font-semibold mb-2"><span class="material-symbols-outlined text-primary">architecture</span>What We Did</div><p class="text-body-sm text-on-surface-variant leading-relaxed">{{approach}}</p></div></div>{{cover}}<div class="prose-tfl">{{story}}</div></article>
<aside class="lg:col-span-4"><div class="lg:sticky lg:top-28 space-y-6"><div class="border border-border-subtle rounded-xl p-6 bg-surface-alt-ice"><h3 class="font-headline-sm text-text-heading font-bold mb-4">Engagement snapshot</h3><dl class="space-y-3 text-body-sm">{{snap}}</dl></div>
<div class="bg-text-heading text-white rounded-xl p-6"><h3 class="font-headline-sm font-bold">Want similar results?</h3><p class="text-body-sm text-outline-variant mt-2 mb-4">30 minutes with a senior practitioner. Honest advice, no pitch deck.</p><a class="block text-center bg-accent-gold-warning text-text-heading font-semibold text-body-sm py-2.5 rounded-lg" href="../../contact/index.html#booking-form">Book a Discovery Call</a></div></div></aside></div>
{{tes}}{{more}}{{cta}}</main>
H, ['client' => e($c['client']), 'chips' => $chips, 'title' => e($c['title']), 'value' => e($c['metric_value']), 'label' => e($c['metric_label']), 'stats' => $stats ? '<section class="max-w-6xl mx-auto px-6 lg:px-12 -mt-8 relative">' . stat_cards($stats) . '</section>' : '', 'challenge' => e($c['challenge']), 'approach' => e($c['approach']), 'cover' => $cov, 'story' => $story, 'snap' => $snap, 'tes' => $tes,
        'more' => $more ? '<section class="max-w-6xl mx-auto px-6 lg:px-12 pb-16"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-6">More case studies</h2><div class="grid md:grid-cols-2 gap-6">' . $more . '</div></section>' : '', 'cta' => cta_band('../../')]);
    $url = tfl_abs('case-studies/' . $c['slug'] . '/');
    $node = ['@type' => 'Article', '@id' => $url . '#article', 'mainEntityOfPage' => ['@id' => $url . '#webpage'], 'headline' => tfl_clip($c['title'], 110), 'description' => tfl_clip($c['challenge'], 300), 'datePublished' => $c['date'],
        'author' => tfl_org_ref(), 'publisher' => tfl_org_ref(), 'inLanguage' => 'en', 'image' => tfl_img_abs($c['cover'] ?? '')];
    return shell(tfl_seo_title($c, $c['title'] . ' | The Final Leap'), tfl_seo_desc($c, tfl_clip($c['challenge'], 155)), 'case-studies', $body, 2, '', '', ['path' => 'case-studies/' . $c['slug'] . '/', 'type' => 'article', 'image' => $c['cover'] ?? '', 'image_alt' => $c['cover_alt'] ?: $c['title'],
        'published' => $c['date'], 'crumbs' => [['Home', ''], ['Case Studies', 'case-studies/'], [$c['client'], null]], 'ld' => [$node]]);
}

/* ---------------------------------------------------------------- COURSE + SERVICE DETAIL PAGES */
function detail_hero($crumbParent, $crumbHref, $kicker, $icon, $title, $tagline, $chips, $buttons, $pre = '../../', $image = '', $imageAlt = '') {
    $ch = ''; foreach ($chips as $c) if ($c[1] !== '') $ch .= '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-border-subtle text-body-sm text-text-heading font-medium"><span class="material-symbols-outlined text-primary text-base">' . $c[0] . '</span>' . e($c[1]) . '</span>';
    $imageHtml = $image ? '<div class="lg:col-span-4 rounded-2xl border border-border-subtle bg-white p-2 shadow-[0_20px_50px_-12px_rgba(29,26,78,0.2)]">' . img_tag($image, $imageAlt ?: $title, 'w-full h-64 lg:h-80 object-cover rounded-lg', $pre, false) . '</div>' : '';
    return t(<<<'H'
<section class="bg-surface-alt-ice border-b border-border-subtle relative overflow-hidden"><div class="absolute inset-0 metric-grid-pattern"></div><div class="relative max-w-7xl mx-auto px-6 lg:px-12 py-14 lg:py-20 {{grid}}">
<div class="{{textcol}}">
<nav class="text-body-sm text-on-surface-variant mb-6"><a class="hover:text-primary" href="{{pre}}index.html">Home</a> / <a class="hover:text-primary" href="{{href}}">{{parent}}</a> / <span class="text-text-heading">{{title}}</span></nav>
<div class="flex items-center gap-4 mb-4"><span class="w-14 h-14 rounded-xl bg-white border border-border-subtle flex items-center justify-center text-primary shadow-sm"><span class="material-symbols-outlined text-3xl">{{icon}}</span></span><span class="text-label-eyebrow font-label-eyebrow text-secondary uppercase font-semibold">{{kicker}}</span></div>
<h1 class="font-headline-xl text-headline-xl-mobile md:text-headline-xl text-text-heading font-extrabold tracking-tight max-w-4xl">{{title}}</h1>
<p class="text-body-lg text-on-surface-variant mt-4 max-w-3xl">{{tagline}}</p><div class="mt-6 flex flex-wrap gap-2.5">{{chips}}</div><div class="mt-8 flex flex-wrap gap-4">{{buttons}}</div></div>{{image}}</div></section>
H, ['pre' => $pre, 'href' => e($crumbHref), 'parent' => e($crumbParent), 'title' => e($title), 'icon' => e($icon), 'kicker' => e($kicker), 'tagline' => e($tagline), 'chips' => $ch, 'buttons' => $buttons, 'image' => $imageHtml, 'grid' => $image ? 'grid lg:grid-cols-12 gap-10 items-center' : '', 'textcol' => $image ? 'lg:col-span-8' : '']);
}
function side_card($title, $rows) {
    $o = '<div class="border border-border-subtle rounded-xl p-6 bg-surface-alt-ice"><h3 class="font-headline-sm text-text-heading font-bold mb-4">' . e($title) . '</h3><dl class="space-y-3 text-body-sm">';
    foreach ($rows as $r) if ($r[1] !== '') $o .= '<div class="flex justify-between gap-4"><dt class="text-on-surface-variant">' . e($r[0]) . '</dt><dd class="text-text-heading font-medium text-right">' . e($r[1]) . '</dd></div>';
    return $o . '</dl></div>';
}
function other_list($title, $items, $pre) {
    $o = '<div class="border border-border-subtle rounded-xl p-6"><h3 class="font-headline-sm text-text-heading font-bold mb-3">' . e($title) . '</h3><ul class="space-y-3">';
    foreach ($items as $it) $o .= '<li><a class="block group" href="' . e($it[1]) . '"><span class="text-body-sm font-semibold text-text-heading group-hover:text-primary">' . e($it[0]) . '</span>' . (!empty($it[2]) ? '<span class="block text-xs text-on-surface-variant">' . e($it[2]) . '</span>' : '') . '</a></li>';
    return $o . '</ul></div>';
}
function block($title, $inner) { return '<section class="mb-12"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-5">' . $title . '</h2>' . $inner . '</section>'; }

function course_page($c, $courses, $ctx) {
    $ordered = sort_order($courses); $mail = $ctx['settings']['email'] ?: 'support@thefinalleap.top';
    $enq = 'mailto:enquiry@thefinalleap.top?subject=' . rawurlencode('Cohort enquiry') . '&body=' . rawurlencode('Training track: ' . $c['title']); $cdata = ' data-cohort="' . e($c['title']) . '" data-cohort-slug="' . e($c['slug']) . '"';   // JS opens the enquiry form; mailto is the no-JS fallback
    $buttons = '<a class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white font-semibold px-7 py-3.5 rounded-lg transition-colors" href="' . e($enq) . '"' . $cdata . '>Inquire about this cohort<span class="material-symbols-outlined ml-2">mail</span></a><a class="inline-flex items-center border border-primary text-primary bg-white font-semibold px-7 py-3.5 rounded-lg" href="#curriculum">View curriculum</a>';
    $hero = detail_hero('Training', '../index.html', ($c['track'] ? $c['track'] . ' · ' : '') . $c['duration_label'], $c['icon'], $c['title'], $c['tagline'], [['schedule', $c['duration']], ['devices', $c['format']], ['group', $c['audience'] ? 'For ' . $c['audience'] : '']], $buttons, '../../', $c['image'] ?? '', $c['image_alt'] ?? '');
    [$ov] = md_render($c['overview'], '../../');
    $mods = '';
    foreach ($c['modules'] as $i => $m) {
        $tp = ''; foreach ($m['topics'] as $tt) $tp .= '<li class="flex gap-2.5"><span class="material-symbols-outlined text-primary text-lg shrink-0">chevron_right</span><span class="text-body-sm text-on-surface-variant">' . e($tt) . '</span></li>';
        $mods .= '<details class="group bg-white border border-border-subtle rounded-xl open:border-primary transition-colors"' . ($i === 0 ? ' open' : '') . '><summary class="flex items-center gap-4 cursor-pointer list-none p-5"><span class="w-9 h-9 rounded-full bg-primary text-white font-bold flex items-center justify-center shrink-0">' . ($i + 1) . '</span><span class="flex-1"><span class="block font-semibold text-text-heading">' . e($m['title']) . '</span>' . ($m['duration'] ? '<span class="block text-xs font-mono uppercase tracking-wider text-secondary mt-0.5">' . e($m['duration']) . '</span>' : '') . '</span><span class="material-symbols-outlined text-primary transition-transform group-open:rotate-180">expand_more</span></summary>' . ($tp ? '<ul class="px-5 pb-5 pl-[4.5rem] space-y-2">' . $tp . '</ul>' : '') . '</details>';
    }
    $tools = ''; foreach ($c['tools'] as $tl) $tools .= '<span class="text-sm font-mono px-3 py-1.5 rounded bg-surface-container text-text-heading">' . e($tl) . '</span>';
    $main = ($ov ? block('Course overview', '<div class="prose-tfl">' . $ov . '</div>') : '')
        . block('What you will be able to do', check_list($c['outcomes']))
        . ($mods ? '<section id="curriculum" class="scroll-mt-24 mb-12"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-5">Curriculum</h2><div class="space-y-3">' . $mods . '</div></section>' : '')
        . ($c['capstone'] ? block('Capstone project', '<div class="bg-surface-alt-ice border border-border-subtle rounded-xl p-6"><div class="flex gap-3"><span class="material-symbols-outlined text-secondary text-3xl">emoji_events</span><p class="text-body-md text-on-surface-variant leading-relaxed">' . e($c['capstone']) . '</p></div></div>') : '')
        . ($tools ? block('Tools &amp; technologies', '<div class="flex flex-wrap gap-2">' . $tools . '</div>') : '')
        . ($c['prerequisites'] ? block('Prerequisites', check_list($c['prerequisites'], 'task_alt')) : '')
        . ($c['faqs'] ? block('Frequently asked questions', faq_html($c['faqs'])) : '');
    $oth = []; foreach ($ordered as $o) if ($o['slug'] !== $c['slug']) $oth[] = [$o['title'], '../' . $o['slug'] . '/index.html', $o['duration_label']];
    $side = side_card('Course snapshot', [['Track', $c['track']], ['Duration', $c['duration']], ['Format', $c['format']], ['Audience', $c['audience']], ['Delivery', $c['cohort']], ['DORA focus', $c['impact']]])
        . '<div class="bg-text-heading text-white rounded-xl p-6"><h3 class="font-headline-sm font-bold">Bring this to your team</h3><p class="text-body-sm text-outline-variant mt-2 mb-4">Cohorts are tailored to your stack, compliance bounds and repository maturity.</p><a class="block text-center bg-accent-gold-warning text-text-heading font-semibold text-body-sm py-2.5 rounded-lg" href="' . e($enq) . '"' . $cdata . '>Inquire about cohorts</a></div>' . ($oth ? other_list('Other tracks', $oth, '../') : '');
    $tes = ''; $tl = testimonials_for($ctx, $c['tag'] ?: $c['slug'], 3); if (!$tl) $tl = testimonials_for($ctx, 'training', 3);
    if ($tl) { $tes = '<section class="bg-surface-alt-ice border-y border-border-subtle py-16"><div class="max-w-7xl mx-auto px-6 lg:px-12"><h2 class="font-headline-lg text-headline-lg text-text-heading font-bold tracking-tight text-center mb-10">What participants say</h2><div class="grid gap-6 md:grid-cols-' . min(3, count($tl)) . '">'; foreach ($tl as $x) $tes .= testimonial_card($x, '../../'); $tes .= '</div></div></section>'; }
    $body = '<main>' . $hero . '<div class="max-w-7xl mx-auto px-6 lg:px-12 py-14 lg:py-16 grid lg:grid-cols-12 gap-12"><div class="lg:col-span-8">' . $main . '</div><aside class="lg:col-span-4"><div class="lg:sticky lg:top-28 space-y-6">' . $side . '</div></aside></div>' . $tes . cta_band('../../', 'Upskill Your Engineering Organization for the AI Era', 'We deploy cohorts custom-tailored to your technical stack, compliance bounds, and repository maturity. Speak directly with our lead engineering partners.') . '</main>';
    $url = tfl_abs('training/' . $c['slug'] . '/');
    $node = ['@type' => 'Course', '@id' => $url . '#course', 'name' => $c['title'], 'description' => tfl_clip($c['summary'], 300), 'url' => $url, 'inLanguage' => 'en', 'provider' => ['@type' => 'Organization', 'name' => 'The Final Leap', '@id' => tfl_base() . '/#organization', 'sameAs' => tfl_base() . '/'], 'image' => tfl_img_abs($c['image'] ?? '')];
    if (!empty($c['outcomes'])) $node['teaches'] = array_slice($c['outcomes'], 0, 8);
    if (!empty($c['audience'])) $node['audience'] = ['@type' => 'Audience', 'audienceType' => $c['audience']];
    return shell(tfl_seo_title($c, $c['title'] . ' — Training | The Final Leap'), tfl_seo_desc($c, $c['summary']), 'training', $body, 2, '', '', ['path' => 'training/' . $c['slug'] . '/', 'image' => $c['image'] ?? '', 'image_alt' => $c['image_alt'] ?? '',
        'crumbs' => [['Home', ''], ['Training', 'training/'], [$c['title'], null]], 'faqs' => $c['faqs'] ?? [], 'ld' => [$node]]);
}

function service_page($sv, $services, $ctx) {
    $ordered = sort_order($services);
    $buttons = '<a class="inline-flex items-center bg-primary hover:bg-[#163CA0] text-white font-semibold px-7 py-3.5 rounded-lg transition-colors" href="../../contact/index.html#booking-form">Book a Discovery Call<span class="material-symbols-outlined ml-2">calendar_month</span></a>' . ($sv['phases'] ? '<a class="inline-flex items-center border border-primary text-primary bg-white font-semibold px-7 py-3.5 rounded-lg" href="#how-it-works">How it works</a>' : '');
    $hero = detail_hero('Consulting', '../index.html', $sv['track'] ?: 'Consulting', $sv['icon'], $sv['title'], $sv['tagline'], [], $buttons, '../../', $sv['card_image'] ?? '', $sv['card_image_alt'] ?? '');
    [$ov] = md_render($sv['overview'], '../../'); $img = $sv['image'] ? '<figure class="mb-12 rounded-2xl border border-border-subtle bg-white p-2 shadow-[0_20px_50px_-12px_rgba(29,26,78,0.2)]">' . img_tag($sv['image'], $sv['image_alt'] ?: $sv['title'], 'w-full rounded-lg', '../../') . '</figure>' : '';
    $dl = ''; foreach ($sv['deliverables'] as $d) $dl .= '<div class="flex gap-4 bg-white border border-border-subtle rounded-xl p-5"><span class="material-symbols-outlined text-primary text-3xl shrink-0">verified</span><div><div class="font-semibold text-text-heading">' . e($d['title']) . '</div>' . ($d['text'] ? '<p class="text-body-sm text-on-surface-variant mt-1">' . e($d['text']) . '</p>' : '') . '</div></div>';
    $ph = ''; foreach ($sv['phases'] as $i => $p) $ph .= '<li class="relative pl-12 pb-9 last:pb-0"><span class="absolute left-0 top-0 w-9 h-9 rounded-full bg-primary text-white font-bold flex items-center justify-center">' . ($i + 1) . '</span>' . ($p['kicker'] ? '<div class="text-xs font-mono uppercase tracking-wider text-secondary mb-1">' . e($p['kicker']) . '</div>' : '') . '<h3 class="font-headline-sm text-text-heading font-bold">' . e($p['title']) . '</h3>' . ($p['text'] ? '<p class="text-body-sm text-on-surface-variant mt-1 leading-relaxed">' . e($p['text']) . '</p>' : '') . '</li>';
    $main = ($ov ? block('Overview', '<div class="prose-tfl">' . $ov . '</div>') : '') . $img
        . ($sv['outcomes'] ? '<section class="mb-12">' . stat_cards($sv['outcomes'], false, '../../') . '</section>' : '')
        . ($ph ? '<section id="how-it-works" class="scroll-mt-24 mb-12"><h2 class="font-headline-md text-headline-md text-text-heading font-bold mb-6">How the engagement runs</h2><ol class="relative border-l-2 border-border-subtle ml-4 pl-0">' . $ph . '</ol></section>' : '')
        . ($dl ? block('What technical leadership receives', '<div class="grid gap-4 sm:grid-cols-2">' . $dl . '</div>') : '')
        . ($sv['ideal_for'] ? block('Ideal for', check_list($sv['ideal_for'], 'target')) : '')
        . ($sv['engagement'] ? block('Engagement model', check_list($sv['engagement'], 'handshake')) : '')
        . ($sv['faqs'] ? block('Frequently asked questions', faq_html($sv['faqs'])) : '');
    $oth = []; foreach ($ordered as $o) if ($o['slug'] !== $sv['slug']) $oth[] = [$o['title'], '../' . $o['slug'] . '/index.html', $o['track']];
    $cases = array_slice(sort_by($ctx['cases'], 'date'), 0, 2); $cl = []; foreach ($cases as $x) $cl[] = [$x['client'] . ' — ' . $x['metric_value'], '../../case-studies/' . $x['slug'] . '/index.html', $x['badge']];
    $side = '<div class="bg-text-heading text-white rounded-xl p-6"><h3 class="font-headline-sm font-bold">Talk to a senior partner</h3><p class="text-body-sm text-outline-variant mt-2 mb-4">Direct engagement with senior practitioners — no sales layer.</p><a class="block text-center bg-accent-gold-warning text-text-heading font-semibold text-body-sm py-2.5 rounded-lg" href="../../contact/index.html#booking-form">Schedule a consultation</a></div>' . ($oth ? other_list('Other consulting tracks', $oth, '../') : '') . ($cl ? other_list('Related case studies', $cl, '../../') : '');
    $tes = ''; $tl = testimonials_for($ctx, $sv['tag'] ?: $sv['slug'], 3); if (!$tl) $tl = testimonials_for($ctx, 'consulting', 3);
    if ($tl) { $tes = '<section class="bg-surface-alt-ice border-y border-border-subtle py-16"><div class="max-w-7xl mx-auto px-6 lg:px-12"><h2 class="font-headline-lg text-headline-lg text-text-heading font-bold tracking-tight text-center mb-10">What clients say</h2><div class="grid gap-6 md:grid-cols-' . min(3, count($tl)) . '">'; foreach ($tl as $x) $tes .= testimonial_card($x, '../../'); $tes .= '</div></div></section>'; }
    $body = '<main>' . $hero . '<div class="max-w-7xl mx-auto px-6 lg:px-12 py-14 lg:py-16 grid lg:grid-cols-12 gap-12"><div class="lg:col-span-8">' . $main . '</div><aside class="lg:col-span-4"><div class="lg:sticky lg:top-28 space-y-6">' . $side . '</div></aside></div>' . $tes . cta_band('../../', 'Ready to Measure the Impact of Your AI Tooling?') . '</main>';
    $url = tfl_abs('consulting/' . $sv['slug'] . '/');
    $node = ['@type' => 'Service', '@id' => $url . '#service', 'name' => $sv['title'], 'description' => tfl_clip($sv['summary'], 300), 'url' => $url, 'provider' => ['@type' => 'Organization', 'name' => 'The Final Leap', '@id' => tfl_base() . '/#organization', 'sameAs' => tfl_base() . '/'], 'image' => tfl_img_abs($sv['image'] ?: ($sv['card_image'] ?? ''))];
    if (!empty($sv['track'])) $node['serviceType'] = $sv['track'];
    return shell(tfl_seo_title($sv, $sv['title'] . ' — Consulting | The Final Leap'), tfl_seo_desc($sv, $sv['summary']), 'consulting', $body, 2, '', '', ['path' => 'consulting/' . $sv['slug'] . '/', 'image' => $sv['image'] ?: ($sv['card_image'] ?? ''), 'image_alt' => $sv['image_alt'] ?: ($sv['card_image_alt'] ?? ''),
        'crumbs' => [['Home', ''], ['Consulting', 'consulting/'], [$sv['title'], null]], 'faqs' => $sv['faqs'] ?? [], 'ld' => [$node]]);
}
