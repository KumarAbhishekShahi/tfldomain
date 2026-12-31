<?php
/* The Final Leap — admin API (PHP 7.4+, no database, no Composer).
 * All requests go to  admin/api.php?route=<route>.  Sessions use a HttpOnly SameSite=Strict cookie,
 * state-changing requests need the X-TFL-Admin header, and login attempts are rate-limited. */
declare(strict_types=0);
ini_set('display_errors', '0');
require_once dirname(__DIR__) . '/cms/bootstrap.php';

const TFL_SESSION_TTL = 28800;
const TFL_MAX_JSON = 4 * 1024 * 1024;
const TFL_MAX_UPLOAD = 5 * 1024 * 1024;

function out($data, $code = 200, $headers = []) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: DENY');
    foreach ($headers as $h) header($h);
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) { http_response_code(500); $json = json_encode(['error' => 'Server error: could not encode the response (' . json_last_error_msg() . ')', 'errors' => ['Could not encode the response']]); }
    echo $json; exit;
}
/** Regenerate the public pages after a save. The content is already stored by then, so a failure here is
 *  reported as a warning (rebuild_error) instead of a 500 that makes the save look like it failed. */
function rebuild_after_save() {
    try { tfl_build_all(); return null; }
    catch (Throwable $e) { error_log('[TFL admin] rebuild failed: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine()); return $e->getMessage(); }
}
function fail_msg($code, $msg, $errors = null) { out(['error' => $msg, 'errors' => $errors ?: [$msg]], $code); }
function is_https() { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'); }
function body_json($limit = TFL_MAX_JSON) {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) fail_msg(413, 'Request too large');
    $raw = file_get_contents('php://input'); if ($raw === '' || $raw === false) return [];
    $d = json_decode($raw, true); if (!is_array($d)) fail_msg(400, 'Invalid JSON'); return $d;
}

/* ---------------------------------------------------------------- credentials / sessions */
function admin_file() { return TFL_DATA . '/admin.json'; }
function admin_conf() { return tfl_read_json(admin_file(), []); }
function set_admin_password($pw) {
    $c = admin_conf(); $c['hash'] = password_hash($pw, PASSWORD_DEFAULT); $c['version'] = ($c['version'] ?? 0) + 1;
    tfl_write_json(admin_file(), $c); @chmod(admin_file(), 0600); return $c['version'];
}
function start_session() {
    if (!is_dir(TFL_DATA)) @mkdir(TFL_DATA, 0775, true);
    $sdir = TFL_DATA . '/sessions'; if (!is_dir($sdir)) @mkdir($sdir, 0700, true);
    if (is_dir($sdir) && is_writable($sdir)) session_save_path($sdir);
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
    session_name('tfl_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'httponly' => true, 'samesite' => 'Strict', 'secure' => is_https()]);
    ini_set('session.gc_maxlifetime', (string)TFL_SESSION_TTL); ini_set('session.use_strict_mode', '1');
    session_start();
}
function authed() {
    $c = admin_conf();
    if (empty($c['hash']) || empty($_SESSION['auth']) || ($_SESSION['v'] ?? 0) !== ($c['version'] ?? 0)) return false;
    if (time() - ($_SESSION['t'] ?? 0) > TFL_SESSION_TTL) { $_SESSION = []; return false; }
    return true;
}
function login_session() { session_regenerate_id(true); $c = admin_conf(); $_SESSION = ['auth' => 1, 'v' => $c['version'] ?? 0, 't' => time()]; }

function attempts_file() { return TFL_DATA . '/attempts.json'; }
function client_key() { return substr(hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'x'), 0, 16); }
function is_locked() {
    $a = tfl_read_json(attempts_file(), []); $k = client_key(); $recent = array_filter($a[$k] ?? [], function ($t) { return $t > time() - 300; });
    return count($recent) >= 5;
}
function note_fail() {
    $a = tfl_read_json(attempts_file(), []); $k = client_key(); $now = time();
    foreach ($a as $kk => $list) { $a[$kk] = array_values(array_filter($list, function ($t) use ($now) { return $t > $now - 300; })); if (!$a[$kk]) unset($a[$kk]); }
    $a[$k][] = $now; try { tfl_write_json(attempts_file(), $a); } catch (Exception $e) {}
}

/* ---------------------------------------------------------------- helpers */
function csrf_ok() {
    if (($_SERVER['HTTP_X_TFL_ADMIN'] ?? '') !== '1') return false;
    $o = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($o === '') return true;
    return (parse_url($o, PHP_URL_HOST) . ((($p = parse_url($o, PHP_URL_PORT)) ? ':' . $p : ''))) === ($_SERVER['HTTP_HOST'] ?? '');
}
function sniff_image($bytes) {
    if (strncmp($bytes, "\x89PNG\r\n\x1a\n", 8) === 0) return 'png';
    if (strncmp($bytes, "\xff\xd8\xff", 3) === 0) return 'jpg';
    if (strncmp($bytes, 'GIF87a', 6) === 0 || strncmp($bytes, 'GIF89a', 6) === 0) return 'gif';
    if (strncmp($bytes, 'RIFF', 4) === 0 && substr($bytes, 8, 4) === 'WEBP') return 'webp';
    return null;
}
function uploads_dir() { return TFL_ROOT . '/assets/uploads'; }
function ini_bytes($v) { $v = trim((string)$v); $n = (int)$v; switch (strtolower(substr($v, -1))) { case 'g': $n *= 1024; case 'm': $n *= 1024; case 'k': $n *= 1024; } return $n; }

function export_zip() {
    if (!class_exists('ZipArchive')) fail_msg(500, 'The PHP zip extension is not enabled on this server.');
    $tmp = tempnam(sys_get_temp_dir(), 'tfl'); $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) fail_msg(500, 'Could not create the zip file.');
    $skipTop = ['cms', 'admin', 'api', 'src', 'node_modules'];   // api/ is server-side PHP (forms): not part of a static export $skipFiles = ['package.json', 'package-lock.json', 'tailwind.config.js', 'router.php', 'README.md', '.htaccess', 'web.config'];
    $root = realpath(TFL_ROOT);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1)); $parts = explode('/', $rel);
        if (in_array($parts[0], $skipTop, true)) continue;
        $skip = false; foreach ($parts as $p) if ($p !== '' && $p[0] === '.') $skip = true; if ($skip) continue;
        if ($f->isDir()) { $z->addEmptyDir('the-final-leap/' . $rel); continue; }
        if (count($parts) === 1 && in_array($parts[0], $skipFiles, true)) continue;
        if (preg_match('/\.(php|tmp)$/i', $rel)) continue;
        $z->addFile($f->getPathname(), 'the-final-leap/' . $rel);
    }
    $z->close();
    header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="the-final-leap-site.zip"'); header('Content-Length: ' . filesize($tmp)); header('Cache-Control: no-store');
    readfile($tmp); @unlink($tmp); exit;
}

function diagnostics() {
    $chk = []; $add = function ($ok, $label, $detail = '') use (&$chk) { $chk[] = ['ok' => (bool)$ok, 'label' => $label, 'detail' => $detail]; };
    $add(PHP_VERSION_ID >= 70400, 'PHP 7.4 or newer', PHP_VERSION);
    foreach (['cms/content' => TFL_CONTENT, 'cms/data' => TFL_DATA, 'assets/uploads' => uploads_dir(), 'insights/ careers/ case-studies/ … (generated pages)' => TFL_ROOT, 'assets/js (site-config.js)' => TFL_ROOT . '/assets/js'] as $l => $p) {
        if (!is_dir($p)) @mkdir($p, 0775, true); $add(is_dir($p) && is_writable($p), "Writable: $l", $p);
    }
    $add(class_exists('ZipArchive'), 'zip extension (static export)', class_exists('ZipArchive') ? 'enabled' : 'missing — export disabled');
    $add(function_exists('mb_strlen'), 'mbstring extension', function_exists('mb_strlen') ? 'enabled' : 'missing — basic fallback in use');
    $up = min(ini_bytes(ini_get('upload_max_filesize')), ini_bytes(ini_get('post_max_size')));
    $add($up >= 2 * 1024 * 1024, 'Upload limit', 'effective max ' . round($up / 1048576, 1) . ' MB (raise upload_max_filesize / post_max_size for bigger images)');
    $ms = tfl_mail_status(); $add($ms['configured'], 'SMTP credentials set', $ms['configured'] ? ($ms['host'] . ':' . $ms['port'] . ' as ' . $ms['user']) : 'not set — forms and the newsletter cannot send email (see README: SMTP)');
    $add(function_exists('random_bytes') && is_writable(TFL_DATA), 'Private data folder writable (subscribers, resumes)', 'cms/data');
    $add(is_https() || in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true), 'HTTPS', is_https() ? 'on' : 'off — use HTTPS on a public site');
    return $chk;
}

/* ================================================================ routing */
header_remove('X-Powered-By');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST' && !empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) { $o = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']); if (in_array($o, ['PUT', 'DELETE'], true)) $method = $o; }
$route = trim((string)($_GET['route'] ?? ''), '/');
if (strpos($route, '?') !== false) {                                  // the admin UI sends e.g. route=applications?status=archived: split the query part out
    [$route, $qs] = explode('?', $route, 2); parse_str($qs, $extraQ);
    foreach ($extraQ as $k => $v) if ($k !== 'route') $_GET[$k] = $v;
    $route = trim($route, '/');
}
$r = $route === '' ? [''] : explode('/', $route);
$schema = tfl_schema(); $colls = $schema['collections'];

try {
    start_session();
    if ($method !== 'GET' && !csrf_ok()) fail_msg(403, 'Missing or invalid CSRF header');

    if ($r[0] === 'me') { $c = admin_conf(); out(['auth' => authed(), 'setup' => empty($c['hash']), 'needs_key' => TFL_SETUP_KEY !== '']); }
    if ($r[0] === 'setup' && $method === 'POST') {
        if (!empty(admin_conf()['hash'])) fail_msg(403, 'Admin is already set up.');
        $b = body_json(); $pw = (string)($b['password'] ?? '');
        if (TFL_SETUP_KEY !== '' && !hash_equals(TFL_SETUP_KEY, (string)($b['key'] ?? ''))) fail_msg(403, 'Incorrect setup key');
        if (mb_strlen($pw) < 10) fail_msg(400, 'Password must be at least 10 characters');
        set_admin_password($pw); login_session(); out(['ok' => true]);
    }
    if ($r[0] === 'login' && $method === 'POST') {
        if (is_locked()) fail_msg(429, 'Too many attempts. Try again in a few minutes.');
        $c = admin_conf(); $pw = (string)(body_json()['password'] ?? '');
        if (empty($c['hash']) || !password_verify($pw, $c['hash'])) { note_fail(); usleep(600000); fail_msg(401, 'Incorrect password'); }
        login_session(); out(['ok' => true]);
    }
    if (!authed()) fail_msg(401, 'Not signed in');

    switch ($r[0]) {
        case 'logout': $_SESSION = []; session_destroy(); out(['ok' => true]);
        case 'schema': out(['collections' => $colls, 'settings' => $schema['settings']]);
        case 'summary':
            $o = [];
            foreach ($colls as $k => $m) { $items = tfl_load($k); $o[$k] = ['total' => count($items), 'published' => count(array_filter($items, function ($x) { return ($x['status'] ?? 'published') === 'published'; }))]; }
            out($o);
        case 'rebuild': if ($method !== 'POST') fail_msg(405, 'POST required'); out(tfl_build_all());
        case 'diagnostics': out(diagnostics());
        case 'export': export_zip();
        case 'mail':
            if (($r[1] ?? '') === 'test' && $method === 'POST') {
                $to = tfl_valid_email(body_json()['to'] ?? ''); if ($to === '') fail_msg(422, 'Enter a valid email address');
                $res = tfl_send_mail(['to' => $to, 'subject' => 'Test email from The Final Leap admin', 'text' => "This is a test message sent from the admin panel at " . date('c') . ".\nIf you can read this, SMTP is working."]);
                if (!$res['ok']) fail_msg(502, 'Could not send the test email: ' . $res['error']);
                out(['ok' => true]);
            }
            out(tfl_mail_status());
        case 'subscribers': {
            $sub = $r[1] ?? '';
            if ($sub === 'export') {
                header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="subscribers-' . date('Ymd') . '.csv"'); header('Cache-Control: private, no-store'); header('X-Content-Type-Options: nosniff');
                $o = fopen('php://output', 'w'); fputcsv($o, ['email', 'subscribed_at', 'source', 'status']);
                foreach (tfl_subs_read() as $s) fputcsv($o, array_map(function ($v) { return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v; }, [$s['email'], $s['created_at'], $s['source'], $s['status']]));
                fclose($o); exit;
            }
            if ($method === 'GET') out(['rows' => tfl_subs_read(), 'counts' => tfl_subs_counts()]);
            $b = body_json(); $em = tfl_valid_email($b['email'] ?? ''); if ($em === '') fail_msg(422, 'Enter a valid email address');
            if ($sub === 'add' && $method === 'POST') { tfl_sub_add($em, 'admin'); out(['ok' => true, 'counts' => tfl_subs_counts()]); }
            if ($sub === 'remove' && $method === 'POST') { tfl_sub_remove($em); out(['ok' => true, 'counts' => tfl_subs_counts()]); }
            if ($sub === 'status' && $method === 'POST') { $s = ($b['status'] ?? '') === 'unsubscribed' ? 'unsubscribed' : 'active'; tfl_sub_set_status($em, $s); out(['ok' => true, 'counts' => tfl_subs_counts()]); }
            fail_msg(405, 'Method not allowed');
        }
        case 'newsletter': {
            $cur = date('Y-m'); $prev = date('Y-m', strtotime('first day of last month'));
            $month = (string)($_GET['month'] ?? $cur); if (!in_array($month, [$cur, $prev], true)) $month = $cur;
            $sub = $r[1] ?? '';
            if ($sub === '' && $method === 'GET') { $cfg = tfl_nl_config(); out(['config' => $cfg, 'month' => $month, 'months' => [$cur, $prev], 'articles' => tfl_nl_articles($month, $cfg), 'history' => tfl_nl_history(), 'counts' => tfl_subs_counts(), 'mail' => ['configured' => tfl_mail_status()['configured']], 'site_url_set' => tfl_nl_site() !== '', 'next' => tfl_nl_next_run($cfg)]); }
            if ($sub === '' && $method === 'PUT') { $b = body_json(); if (isset($b['month_excluded']) && is_array($b['month_excluded']) && in_array(($b['month'] ?? ''), [$cur, $prev], true)) { $ex = tfl_nl_config()['excluded']; $ex[$b['month']] = array_values($b['month_excluded']); $b['excluded'] = $ex; } else unset($b['excluded']); out(['config' => tfl_nl_save_config($b)]); }
            if ($sub === 'history' && $method === 'GET') out(tfl_nl_history());
            if ($sub === 'preview' && $method === 'POST') { $m = (string)(body_json()['month'] ?? $cur); if (!in_array($m, [$cur, $prev], true)) $m = $cur; out(tfl_nl_preview($m)); }
            if ($sub === 'test' && $method === 'POST') { $b = body_json(); $m = (string)($b['month'] ?? $cur); if (!in_array($m, [$cur, $prev], true)) $m = $cur; $res = tfl_nl_send_test($b['to'] ?? '', $m); if (!$res['ok']) fail_msg(502, 'Could not send the test: ' . $res['error']); out(['ok' => true]); }
            if ($sub === 'send' && $method === 'POST') {
                $m = (string)(body_json()['month'] ?? $cur); if (!in_array($m, [$cur, $prev], true)) fail_msg(422, 'You can only send the current or the previous month.');
                set_time_limit(120); $res = tfl_nl_send_month($m, 'admin', 40);
                if (($res['status'] ?? '') === 'error') fail_msg(422, $res['message'] ?? 'Could not send');
                out($res + ['history' => tfl_nl_history()]);
            }
            fail_msg(405, 'Method not allowed');
        }
        case 'applications': {
            $id = $r[1] ?? '';
            if ($id === '' && $method === 'GET') { $st = in_array(($_GET['status'] ?? ''), ['active', 'archived'], true) ? $_GET['status'] : 'all'; out(['rows' => array_map('tfl_app_public', tfl_app_list($st)), 'settings' => tfl_resume_settings()]); }
            if (!preg_match('/^[a-f0-9]{16}$/', $id)) fail_msg(400, 'Bad id');
            $act = $r[2] ?? '';
            if ($act === 'resume' && $method === 'GET') { tfl_app_download($id); exit; }
            if (($act === 'archive' || $act === 'restore') && $method === 'POST') { $x = tfl_app_set_archived($id, $act === 'archive'); if (!$x) fail_msg(404, 'Not found'); out(tfl_app_public($x)); }
            fail_msg(405, 'Method not allowed');
        }
        case 'resume-settings':
            if ($method === 'GET') out(tfl_resume_settings());
            if (($r[1] ?? '') === 'run' && $method === 'POST') out(tfl_resume_run_archival(true) + ['settings' => tfl_resume_settings()]);
            if ($method === 'PUT' || $method === 'POST') out(tfl_resume_save_settings(body_json()));
            fail_msg(405, 'Method not allowed');
        case 'preview': {
            $b = body_json(); [$html] = md_render(mb_substr((string)($b['markdown'] ?? ''), 0, 60000), '../'); out(['html' => $html]);
        }
        case 'settings':
            if ($method === 'GET') out(tfl_settings());
            if ($method === 'PUT' || $method === 'POST') { $s = tfl_save_settings(body_json()); if (($re = rebuild_after_save()) !== null) $s['rebuild_error'] = $re; out($s); }
            fail_msg(405, 'Method not allowed');
        case 'password': {
            if ($method !== 'POST') fail_msg(405, 'POST required'); $b = body_json(); $c = admin_conf();
            if (!password_verify((string)($b['current'] ?? ''), $c['hash'])) fail_msg(400, 'Current password is incorrect');
            $new = (string)($b['new'] ?? ''); if (mb_strlen($new) < 10) fail_msg(400, 'New password must be at least 10 characters');
            $v = set_admin_password($new); session_regenerate_id(true); $_SESSION['v'] = $v; out(['ok' => true]);
        }
        case 'uploads': {
            $dir = uploads_dir(); if (!is_dir($dir)) @mkdir($dir, 0775, true);
            if ($method === 'GET') {
                $files = []; foreach ((array)@scandir($dir) as $f) if (preg_match('/^[\w.-]+\.(png|jpe?g|gif|webp)$/i', $f)) $files[] = ['name' => $f, 'path' => 'assets/uploads/' . $f, 'm' => filemtime("$dir/$f")];
                usort($files, function ($a, $b) { return $b['m'] <=> $a['m']; }); out($files);
            }
            if ($method === 'POST' && !isset($r[1])) {
                if (empty($_FILES['file'])) fail_msg(400, 'No file received. The file may exceed the server upload limit (' . ini_get('upload_max_filesize') . ').');
                $f = $_FILES['file'];
                if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) fail_msg(413, 'Image is larger than the server limit (' . ini_get('upload_max_filesize') . ').');
                if ($f['error'] !== UPLOAD_ERR_OK) fail_msg(400, 'Upload failed (code ' . $f['error'] . ')');
                if ($f['size'] > TFL_MAX_UPLOAD) fail_msg(413, 'Image must be under 5 MB');
                $head = (string)file_get_contents($f['tmp_name'], false, null, 0, 16); $ext = sniff_image($head);
                if (!$ext) fail_msg(400, 'Only PNG, JPEG, GIF or WebP images are allowed');
                $stem = substr(tfl_slugify(pathinfo((string)$f['name'], PATHINFO_FILENAME)), 0, 40);
                $name = $stem . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (!@move_uploaded_file($f['tmp_name'], "$dir/$name")) fail_msg(500, 'Could not save the file — make assets/uploads writable.');
                @chmod("$dir/$name", 0644); out(['name' => $name, 'path' => 'assets/uploads/' . $name], 201);
            }
            if ($method === 'DELETE' && isset($r[1])) {
                if (!preg_match('/^[\w.-]+\.(png|jpe?g|gif|webp)$/i', $r[1])) fail_msg(400, 'bad name'); $p = "$dir/" . $r[1]; if (is_file($p)) @unlink($p); out(['ok' => true]);
            }
            fail_msg(405, 'Method not allowed');
        }
    }

    if (isset($colls[$r[0]])) {
        $coll = $r[0];
        if (!isset($r[1])) {
            if ($method === 'GET') out(tfl_load($coll));
            if ($method === 'POST') { $item = tfl_save($coll, body_json()); if (($re = rebuild_after_save()) !== null) $item['rebuild_error'] = $re; out($item, 201); }
        } else {
            $slug = $r[1];
            if ($method === 'GET') { $it = tfl_get($coll, $slug); $it ? out($it) : fail_msg(404, 'Not found'); }
            if ($method === 'PUT') { $item = tfl_save($coll, body_json(), $slug); if (($re = rebuild_after_save()) !== null) $item['rebuild_error'] = $re; out($item); }
            if ($method === 'DELETE') { $ok = tfl_delete($coll, $slug); $re = rebuild_after_save(); $ok ? out($re === null ? ['ok' => true] : ['ok' => true, 'rebuild_error' => $re]) : fail_msg(404, 'Not found'); }
        }
    }
    fail_msg(404, 'Unknown endpoint');
} catch (TflValidationError $e) {
    fail_msg(422, 'Please fix the highlighted problems', $e->errors);
} catch (Throwable $e) {
    error_log('[TFL admin] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    fail_msg(500, 'Server error: ' . $e->getMessage());
}
