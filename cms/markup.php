<?php
/* Tiny, safe Markdown subset -> HTML (all input is HTML-escaped first).
 *  ## / ### headings, paragraphs, - bullets, 1. lists, > quotes, **bold**, *italic*, `code`,
 *  [text](url), ![alt](image) and a callout line:  :::callout Title | Supporting text            */

function md_slugify($t) { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$t)), '-'); }

function md_esc($s, $quotes = false) { return htmlspecialchars((string)$s, $quotes ? ENT_QUOTES | ENT_SUBSTITUTE : ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function md_safe_url($u, $pre) {
    $u = trim(html_entity_decode($u, ENT_QUOTES, 'UTF-8'));
    $low = strtolower($u);
    foreach (['javascript:', 'data:', 'vbscript:'] as $bad) if (strpos($low, $bad) === 0) return '#';
    foreach (['http://', 'https://', 'mailto:', 'tel:', '#', '//'] as $ok) if (strpos($low, $ok) === 0) return $u;
    return $pre . ltrim($u, '/');
}

function md_inline($text, $pre = '') {
    $t = md_esc($text);
    $t = preg_replace('/`([^`]+)`/u', '<code class="px-1.5 py-0.5 rounded bg-surface-container text-[0.9em] font-mono">$1</code>', $t);
    $t = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/u', function ($m) use ($pre) {
        return '<img alt="' . md_esc(html_entity_decode($m[1]), true) . '" src="' . md_esc(md_safe_url($m[2], $pre), true) . '" class="rounded-lg"/>';
    }, $t);
    $t = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/u', function ($m) use ($pre) {
        $ext = preg_match('#^https?://#i', html_entity_decode($m[2])) ? ' target="_blank" rel="noopener noreferrer"' : '';
        return '<a class="text-primary underline underline-offset-2 hover:no-underline" href="' . md_esc(md_safe_url($m[2], $pre), true) . '"' . $ext . '>' . $m[1] . '</a>';
    }, $t);
    $t = preg_replace('/\*\*([^*]+)\*\*/u', '<strong>$1</strong>', $t);
    $t = preg_replace('/(?<![*\w])\*([^*\n]+)\*(?![*\w])/u', '<em>$1</em>', $t);
    return $t;
}

/** @return array [html, headings[[id,text],...]] */
function md_render($md, $pre = '', $contactHref = null) {
    $contactHref = $contactHref ?: $pre . 'contact/index.html#booking-form';
    $out = []; $heads = []; $used = []; $para = [];
    $lines = explode("\n", str_replace("\r\n", "\n", (string)$md));
    $n = count($lines); $i = 0;
    $flush = function () use (&$out, &$para, $pre) {
        if ($para) { $out[] = '<p>' . md_inline(implode(' ', array_map('trim', $para)), $pre) . '</p>'; $para = []; }
    };
    while ($i < $n) {
        $ln = $lines[$i]; $s = trim($ln);
        if ($s === '') { $flush(); $i++; continue; }
        if (preg_match('/^(#{2,3})\s+(.*)$/u', $s, $m)) {
            $flush(); $text = trim($m[2]); $base = md_slugify($text) ?: 'section'; $hid = $base; $k = 2;
            while (isset($used[$hid])) { $hid = $base . '-' . $k; $k++; }
            $used[$hid] = 1; $tag = 'h' . strlen($m[1]);
            if (strlen($m[1]) == 2) $heads[] = [$hid, preg_replace('/[*`]/', '', $text)];
            $out[] = "<$tag id=\"$hid\">" . md_inline($text, $pre) . "</$tag>"; $i++; continue;
        }
        if (preg_match('/^[-*]\s+/', $s)) {
            $flush(); $items = [];
            while ($i < $n && preg_match('/^\s*[-*]\s+/', $lines[$i])) { $items[] = preg_replace('/^\s*[-*]\s+/', '', $lines[$i]); $i++; }
            $out[] = '<ul>' . implode('', array_map(function ($x) use ($pre) { return '<li>' . md_inline($x, $pre) . '</li>'; }, $items)) . '</ul>'; continue;
        }
        if (preg_match('/^\d+[.)]\s+/', $s)) {
            $flush(); $items = [];
            while ($i < $n && preg_match('/^\s*\d+[.)]\s+/', $lines[$i])) { $items[] = preg_replace('/^\s*\d+[.)]\s+/', '', $lines[$i]); $i++; }
            $out[] = '<ol>' . implode('', array_map(function ($x) use ($pre) { return '<li>' . md_inline($x, $pre) . '</li>'; }, $items)) . '</ol>'; continue;
        }
        if ($s[0] === '>') {
            $flush(); $q = [];
            while ($i < $n && substr(trim($lines[$i]), 0, 1) === '>') { $q[] = trim(substr(trim($lines[$i]), 1)); $i++; }
            $out[] = '<blockquote>' . md_inline(implode(' ', $q), $pre) . '</blockquote>'; continue;
        }
        if (preg_match('/^:::callout\s+(.*?)\s*\|\s*(.*)$/u', $s, $m)) {
            $flush();
            $out[] = '<div class="bg-surface-alt-ice border border-border-subtle rounded-xl p-6 !mt-10"><h3 class="font-headline-sm text-text-heading font-bold">' . md_esc($m[1]) . '</h3><p class="text-body-sm text-on-surface-variant mt-1 mb-4">' . md_esc($m[2]) . '</p><a class="inline-flex items-center bg-primary text-white text-body-sm font-semibold px-5 py-2.5 rounded-lg no-underline" href="' . md_esc($contactHref, true) . '">Book a Discovery Call<span class="material-symbols-outlined ml-1.5 text-sm">arrow_forward</span></a></div>';
            $i++; continue;
        }
        if (preg_match('/^!\[[^\]]*\]\([^)\s]+\)$/u', $s)) { $flush(); $out[] = '<figure>' . md_inline($s, $pre) . '</figure>'; $i++; continue; }
        $para[] = $ln; $i++;
    }
    $flush();
    return [implode("\n", $out), $heads];
}

function md_words($md) { return preg_match_all('/\w+/u', (string)$md); }
function md_read_minutes($md) { return max(1, (int)round(md_words($md) / 200)); }
