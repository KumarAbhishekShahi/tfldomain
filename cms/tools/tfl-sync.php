<?php
/* tfl-sync — refresh the shared Final Leap header/footer inside a site that keeps its own copy of the files (static pages, subdomains).
 *
 *   php tfl-sync.php <file-or-folder> [more…] --from=<folder or URL of shared/v1> [--assets=<URL prefix>] [--dry-run] [--check]
 *
 *   --from     where the generated fragments live: a local folder (e.g. /path/public_html/shared/v1) or https://thefinalleap.top/shared/v1
 *   --assets   prefix for chrome.css / chrome.js in the stamped <link>/<script> (default: the --from URL, or /shared/v1/ for a local folder)
 *   --dry-run  show what would change, write nothing
 *   --check    exit status 1 if anything is out of date (for CI / pre-deploy)
 *
 * Only text between <!--TFL:NAME--> and <!--/TFL:NAME--> markers (HEAD, HEADER, FOOTER, SCRIPTS) is replaced; everything else is byte-for-byte untouched.
 * Standalone: no CMS, no composer, PHP 7.4+. Safe to run repeatedly (idempotent).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$args = array_slice($argv, 1); $targets = []; $opt = ['from' => '', 'assets' => '', 'dry-run' => false, 'check' => false];
foreach ($args as $a) {
    if (preg_match('~^--(from|assets)=(.*)$~', $a, $m)) $opt[$m[1]] = $m[2];
    elseif ($a === '--dry-run') $opt['dry-run'] = true;
    elseif ($a === '--check') $opt['check'] = true;
    else $targets[] = $a;
}
if (!$targets || $opt['from'] === '') { fwrite(STDERR, "Usage: php tfl-sync.php <file-or-folder>… --from=<folder|URL of shared/v1> [--assets=<prefix>] [--dry-run] [--check]\n"); exit(2); }

$from = rtrim($opt['from'], '/');
$isUrl = (bool)preg_match('~^https?://~i', $from);
$assets = $opt['assets'] !== '' ? $opt['assets'] : ($isUrl ? $from . '/' : '/shared/v1/');
if (substr($assets, -1) !== '/') $assets .= '/';

function tfl_fetch($path) {
    if (preg_match('~^https?://~i', $path)) {
        if (function_exists('curl_init')) {
            $c = curl_init($path); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_FAILONERROR => true]);
            $r = curl_exec($c); curl_close($c); return $r;
        }
        return @file_get_contents($path, false, stream_context_create(['http' => ['timeout' => 20]]));
    }
    return @file_get_contents($path);
}
$header = tfl_fetch($from . '/header.html'); $footer = tfl_fetch($from . '/footer.html');
if (!is_string($header) || !is_string($footer) || strpos($header, 'tfl-head') === false || strpos($footer, 'tfl-foot') === false) { fwrite(STDERR, "Could not read valid header.html / footer.html from $from\n"); exit(2); }

$blocks = [
    'HEAD' => '<link rel="stylesheet" href="' . $assets . 'chrome.css">' . "\n",
    'HEADER' => $header, 'FOOTER' => $footer,
    'SCRIPTS' => '<script src="' . $assets . 'chrome.js" defer></script>' . "\n",
];

$files = [];
foreach ($targets as $t) {
    if (is_file($t)) { $files[] = $t; continue; }
    if (!is_dir($t)) { fwrite(STDERR, "Not found: $t\n"); exit(2); }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($t, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $fi) { $p = $fi->getPathname(); if ($fi->isFile() && preg_match('~\.(html|php)$~i', $p) && !preg_match('~/(node_modules|vendor|storage|\.git)/~', $p)) $files[] = $p; }
}
$changed = 0; $seen = 0;
foreach ($files as $f) {
    $txt = file_get_contents($f); if ($txt === false || strpos($txt, '<!--TFL:') === false) continue;
    $new = $txt; $hit = 0;
    foreach ($blocks as $name => $content) {
        $new = preg_replace_callback('~(<!--TFL:' . $name . '-->)(.*?)(<!--/TFL:' . $name . '-->)~s', function ($m) use ($content, &$hit) { $hit++; return $m[1] . "\n" . $content . $m[3]; }, $new);
    }
    if (!$hit) continue; $seen++;
    if ($new === $txt) { echo "ok       $f\n"; continue; }
    $changed++; echo ($opt['dry-run'] || $opt['check'] ? "WOULD    " : "updated  ") . "$f\n";
    if (!$opt['dry-run'] && !$opt['check']) { $tmp = $f . '.' . bin2hex(random_bytes(3)) . '.tmp'; if (file_put_contents($tmp, $new) === false || !rename($tmp, $f)) { @unlink($tmp); fwrite(STDERR, "Cannot write $f\n"); exit(1); } }
}
echo "\n$seen file(s) with TFL markers, $changed " . ($opt['dry-run'] || $opt['check'] ? 'out of date' : 'updated') . ".\n";
exit($opt['check'] && $changed ? 1 : 0);
