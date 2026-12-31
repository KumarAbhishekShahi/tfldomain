<?php
/* JSON content store + schema-driven validation. Content lives in cms/content/*.json */
require_once __DIR__ . '/schema.php';

class TflValidationError extends Exception {
    public $errors;
    public function __construct($errors) { parent::__construct(implode('; ', $errors)); $this->errors = $errors; }
}

const TFL_SLUG_RE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
const TFL_ICON_RE = '/^[a-z0-9_]{2,40}$/';
/* Uploads stay raster-only (user-supplied SVG can carry script). Curated art shipped with the
   theme may live in assets/img/ or assets/img/art/ and may be SVG, which the diagram section inlines. */
const TFL_IMG_RE = '~^assets/(uploads/[A-Za-z0-9._-]+\.(png|jpe?g|webp|gif)|img/(art/)?[A-Za-z0-9._-]+\.(png|jpe?g|webp|gif|svg))$~';
const TFL_URL_RE = '~^(https?://[^\s<>"\']+|mailto:[^\s<>"\']+|tel:[+0-9() .-]+|#[A-Za-z0-9_-]*|[A-Za-z0-9._\~/#?=&%:+@-]+)$~';
// slugs that would collide with real folders / files
const TFL_RESERVED = ['admin', 'assets', 'cms', 'src', 'node_modules', 'insights', 'careers', 'case-studies', 'consulting', 'training', 'contact', 'about-us', 'legal', 'index', 'home', 'api', 'sitemap', 'robots'];

function tfl_slugify($t) {
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)$t)), '-');
    return trim(substr($s, 0, 80), '-') ?: 'item';
}
function tfl_str($v) { return is_scalar($v) ? (string)$v : ''; }

/* ---------------------------------------------------------------- persistence */
function tfl_file($coll) { return TFL_CONTENT . '/' . $coll . '.json'; }
function tfl_read_json($path, $default = []) {
    if (!is_file($path)) return $default;
    $d = json_decode((string)file_get_contents($path), true);
    return is_array($d) ? $d : $default;
}
function tfl_write_json($path, $data) {
    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) throw new RuntimeException("Cannot create folder: $dir");
    $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) === false) throw new RuntimeException("Cannot write to $dir — check folder permissions.");
    if (!@rename($tmp, $path)) { @unlink($tmp); throw new RuntimeException("Cannot replace $path — check file permissions."); }
}
function tfl_lock() {
    if (!is_dir(TFL_DATA)) @mkdir(TFL_DATA, 0775, true);
    $h = @fopen(TFL_DATA . '/.lock', 'c'); if ($h) flock($h, LOCK_EX); return $h;
}
function tfl_unlock($h) { if ($h) { flock($h, LOCK_UN); fclose($h); } }

function tfl_load($coll) {
    $items = tfl_read_json(tfl_file($coll), []);
    return array_values(array_filter($items, 'is_array'));
}
function tfl_get($coll, $slug) { foreach (tfl_load($coll) as $x) if (($x['slug'] ?? '') === $slug) return $x; return null; }

/* ---------------------------------------------------------------- validation */
function tfl_clean_value($f, $v, &$errs, $path) {
    $kind = $f['t']; $req = !empty($f['req']); $max = $f['max'] ?? 0;
    switch ($kind) {
        case 'checkbox': return !empty($v) && $v !== 'false' && $v !== '0';
        case 'number':
            if ($v === '' || $v === null) return (int)($f['def'] ?? 0);
            if (!is_numeric($v)) { $errs[] = "$path: must be a number"; return 0; }
            return max(0, min(999, (int)$v));
        case 'lines': case 'tags':
            $items = is_array($v) ? $v : preg_split('/\R/', tfl_str($v));
            $out = [];
            foreach ($items as $x) { $x = trim(preg_replace('/\s+/u', ' ', tfl_str($x))); if ($x !== '') { if (mb_strlen($x) > 400) { $errs[] = "$path: a line is too long"; continue; } $out[] = $x; } }
            if ($req && !$out) $errs[] = "$path: add at least one line";
            return array_slice($out, 0, $max ?: 30);
        case 'repeat':
            $out = [];
            foreach ((is_array($v) ? $v : []) as $i => $row) {
                if (!is_array($row)) continue;
                $sub = tfl_clean_fields($f['fields'], $row, $errs, "$path #" . (count($out) + 1), true);
                if ($sub !== null) $out[] = $sub;
            }
            if ($req && !$out) $errs[] = "$path: add at least one item";
            return array_slice($out, 0, $max ?: 30);
        case 'sections':
            $out = [];
            foreach ((is_array($v) ? $v : []) as $row) {
                if (!is_array($row)) continue;
                $type = tfl_str($row['type'] ?? '');
                if (!isset($f['types'][$type])) { $errs[] = "$path: unknown section type"; continue; }
                $sub = tfl_clean_fields($f['types'][$type]['fields'], $row, $errs, 'section ' . (count($out) + 1) . ' (' . $f['types'][$type]['label'] . ')', false);
                $sub['type'] = $type; $out[] = $sub;
            }
            return array_slice($out, 0, $max ?: 40);
    }
    // scalar kinds
    $s = tfl_str($v);
    if (!mb_check_encoding($s, 'UTF-8')) $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    $multiline = in_array($kind, ['textarea', 'md', 'html'], true);
    $s = $multiline ? trim(str_replace("\r\n", "\n", $s)) : trim(preg_replace('/\s+/u', ' ', $s));
    if ($s === '' && isset($f['def']) && $kind !== 'select') $s = (string)$f['def'];
    if ($kind === 'select' && ($s === '' || !in_array($s, $f['opts'], true))) $s = (string)($f['def'] ?? $f['opts'][0]);
    if ($s === '') { if ($req) $errs[] = "$path: required"; return ''; }
    $lim = $max ?: ($kind === 'text' ? 200 : ($multiline ? 3000 : 400));
    if (mb_strlen($s) > $lim) { $errs[] = "$path: too long (max $lim characters)"; return ''; }
    switch ($kind) {
        case 'slug': if (!preg_match(TFL_SLUG_RE, $s)) { $errs[] = "$path: use lowercase letters, numbers and hyphens"; return ''; } break;
        case 'icon': if (!preg_match(TFL_ICON_RE, $s)) { $errs[] = "$path: use a Material Symbols name like \"monitoring\""; return ''; } break;
        case 'image': if (!preg_match(TFL_IMG_RE, $s)) { $errs[] = "$path: invalid image path"; return ''; } break;
        case 'url': if (!preg_match(TFL_URL_RE, $s) || preg_match('/^(javascript|data|vbscript):/i', $s)) { $errs[] = "$path: not a valid link"; return ''; } break;
        case 'date': $d = DateTime::createFromFormat('Y-m-d', $s); if (!$d || $d->format('Y-m-d') !== $s) { $errs[] = "$path: use YYYY-MM-DD"; return ''; } break;
    }
    return $s;
}

/** Clean an assoc array against a field map. For repeat rows returns null when the row is entirely empty. */
function tfl_clean_fields($fields, $raw, &$errs, $prefix = '', $isRow = false) {
    $out = []; $local = []; $hasContent = false;
    foreach ($fields as $k => $f) {
        $before = count($local);
        $val = tfl_clean_value($f, $raw[$k] ?? null, $local, $prefix === '' ? $k : "$prefix › $k");
        $out[$k] = $val;
        if ($isRow && !in_array($f['t'], ['checkbox', 'select', 'number'], true) && $val !== '' && $val !== [] && $val !== (string)($f['def'] ?? '')) $hasContent = true; // default-only values (e.g. the icon) don't make a row "filled"
    }
    if ($isRow && !$hasContent) return null;
    foreach ($local as $e) $errs[] = $e;
    return $out;
}

function tfl_clean($coll, $raw) {
    $fields = tfl_schema()['collections'][$coll]['fields']; $errs = [];
    $out = tfl_clean_fields($fields, $raw, $errs);
    if ($errs) throw new TflValidationError($errs);
    return $out;
}

/* ---------------------------------------------------------------- CRUD */
function tfl_unique_slug($items, $base, $exclude = null) {
    $slug = $base; $n = 2; $taken = [];
    foreach ($items as $x) if (($x['slug'] ?? '') !== $exclude) $taken[$x['slug']] = 1;
    while (isset($taken[$slug])) { $slug = $base . '-' . $n; $n++; }
    return $slug;
}
function tfl_title_key($coll) { return tfl_schema()['collections'][$coll]['titleKey'] ?? 'title'; }

function tfl_save($coll, $raw, $oldSlug = null) {
    $lock = tfl_lock();
    try {
        $item = tfl_clean($coll, $raw); $items = tfl_load($coll);
        $existing = null;
        if ($oldSlug !== null) { foreach ($items as $x) if ($x['slug'] === $oldSlug) $existing = $x; if (!$existing) throw new TflValidationError(['item not found']); }
        $want = $item['slug'] ?: tfl_slugify($item[tfl_title_key($coll)] ?? ($item['title'] ?? 'item'));
        if ($coll === 'pages') {
            if ($existing && !empty($existing['system'])) { $want = $existing['slug']; $item['status'] = 'published'; $item['nav'] = false; }
            elseif (in_array($want, TFL_RESERVED, true)) throw new TflValidationError(["slug: \"$want\" is reserved — choose another"]);
            $item['kind'] = $existing['kind'] ?? 'sections'; $item['system'] = !empty($existing['system']);
            if ($item['kind'] !== 'listing') { $item['hero_eyebrow'] = $item['hero_title'] = $item['hero_text'] = ''; }
        }
        if (($item['slug'] ?? '') !== '' && $item['slug'] !== $oldSlug) { foreach ($items as $x) if ($x['slug'] === $item['slug'] && $x['slug'] !== $oldSlug) throw new TflValidationError(["slug: \"{$item['slug']}\" is already in use"]); }
        $item['slug'] = tfl_unique_slug($items, $want, $oldSlug);
        if ($coll === 'posts' && !empty($item['featured'])) foreach ($items as &$x) if ($x['slug'] !== $oldSlug) $x['featured'] = false; unset($x);
        if ($oldSlug !== null) { foreach ($items as $i => $x) if ($x['slug'] === $oldSlug) $items[$i] = $item; } else $items[] = $item;
        tfl_write_json(tfl_file($coll), array_values($items));
        return $item;
    } finally { tfl_unlock($lock); }
}

function tfl_delete($coll, $slug) {
    $lock = tfl_lock();
    try {
        $items = tfl_load($coll); $keep = [];
        foreach ($items as $x) {
            if ($x['slug'] === $slug) { if ($coll === 'pages' && !empty($x['system'])) throw new TflValidationError(['Built-in pages cannot be deleted — set them to draft-free edits only.']); continue; }
            $keep[] = $x;
        }
        if (count($keep) === count($items)) return false;
        tfl_write_json(tfl_file($coll), $keep); return true;
    } finally { tfl_unlock($lock); }
}

/* ---------------------------------------------------------------- settings */
function tfl_settings() {
    $d = tfl_read_json(TFL_CONTENT . '/site.json', []); $errs = [];
    $out = tfl_clean_fields(tfl_schema()['settings'], $d, $errs);
    $out['site_url'] = rtrim($out['site_url'], '/');
    if (!$out['offices'] && !isset($d['offices'])) $out['offices'] = [];
    if ($out['og_image'] === '' && is_file(TFL_ROOT . '/assets/img/og-default.jpg')) $out['og_image'] = 'assets/img/og-default.jpg';
    return $out;
}
function tfl_save_settings($raw) {
    $errs = []; $out = tfl_clean_fields(tfl_schema()['settings'], $raw, $errs);
    if ($out['site_url'] !== '' && !preg_match('~^https?://~i', $out['site_url'])) {
        if (preg_match('~^(?:www\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)+(?::\d+)?(?:/.*)?$~i', $out['site_url'])) $out['site_url'] = 'https://' . $out['site_url']; // typed "example.com" -> https://example.com
        else $errs[] = 'site_url: enter a full URL like https://example.com';
    }
    if ($errs) throw new TflValidationError($errs);
    $out['site_url'] = rtrim($out['site_url'], '/');
    $lock = tfl_lock(); try { tfl_write_json(TFL_CONTENT . '/site.json', $out); } finally { tfl_unlock($lock); }
    return $out;
}
