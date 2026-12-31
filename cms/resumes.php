<?php
/* Job applications + resume files.
 * Files live OUTSIDE the public web paths: cms/data/resume/active and cms/data/resume/archive (deny-all .htaccess + router block + random file names).
 * Applicant details live in cms/data/applications.json (mode 0600). Nothing is ever deleted automatically: archival only MOVES a file and marks the record. */

const TFL_RESUME_MAX = 2097152;                           // 2 MB, enforced server-side
const TFL_RESUME_TYPES = [
    'pdf'  => ['mime' => 'application/pdf'],
    'doc'  => ['mime' => 'application/msword'],
    'docx' => ['mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
];
/* If a file name contains any of these as an inner "extension" (report.php.pdf) it is rejected outright: classic double-extension attack. */
const TFL_BAD_INNER_EXT = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'exe', 'dll', 'com', 'bat', 'cmd', 'msi', 'scr', 'sh', 'bash', 'cgi', 'pl', 'py', 'rb', 'js', 'jse', 'vbs', 'wsf', 'jar', 'html', 'htm', 'xhtml', 'svg', 'asp', 'aspx', 'jsp', 'htaccess', 'htpasswd', 'ini', 'lnk', 'hta', 'swf'];

function tfl_private_write_json($path, $data) {
    tfl_write_json($path, $data); @chmod($path, 0600);
}
/** Run $fn($data) while holding an exclusive lock; if it returns an array it is saved. Returns whatever $fn stored in $result by reference. */
function tfl_locked_json($file, $fn) {
    if (!is_dir(dirname($file))) @mkdir(dirname($file), 0775, true);
    $h = fopen($file . '.lock', 'c'); if (!$h) throw new RuntimeException('Cannot open lock file');
    try {
        flock($h, LOCK_EX);
        $data = tfl_read_json($file, []); $result = null;
        $new = $fn($data, $result);
        if (is_array($new)) tfl_private_write_json($file, $new);
        return $result;
    } finally { flock($h, LOCK_UN); fclose($h); }
}

/* ---------------------------------------------------------------- private storage */
function tfl_resume_dir($which) {
    $which = $which === 'archive' ? 'archive' : 'active';
    $root = TFL_DATA . '/resume'; $dir = $root . '/' . $which;
    foreach ([TFL_DATA, $root, $dir] as $d) if (!is_dir($d)) @mkdir($d, 0700, true);
    foreach ([$root, $dir] as $d) {
        if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n");
        if (!is_file($d . '/index.html')) @file_put_contents($d . '/index.html', '');
    }
    return $dir;
}
/** Path of a stored resume. $stored must be a generated file name (32 hex + extension): anything else is refused (path-traversal guard). */
function tfl_resume_path($stored, $which) {
    if (!preg_match('/^[a-f0-9]{32}\.(pdf|doc|docx)$/', (string)$stored)) throw new RuntimeException('Invalid stored file name');
    return tfl_resume_dir($which) . '/' . $stored;
}

/* ---------------------------------------------------------------- upload validation */
function tfl_resume_validate_upload($f) {
    $bad = function ($m) { return ['ok' => false, 'error' => $m]; };
    $err = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) return $bad('Your resume is larger than 2 MB. Please upload a smaller file.');
    if ($err !== UPLOAD_ERR_OK) return $bad('The resume could not be uploaded. Please try again.');
    $tmp = (string)($f['tmp_name'] ?? ''); $size = (int)($f['size'] ?? 0);
    $isUpload = is_uploaded_file($tmp) || (PHP_SAPI === 'cli' && getenv('TFL_TEST_MODE') === '1');   // CLI test mode only
    if ($tmp === '' || !$isUpload || !is_file($tmp)) return $bad('The resume could not be uploaded. Please try again.');
    $real = filesize($tmp); if ($real === false) return $bad('The resume could not be read.');
    if ($real <= 0) return $bad('The resume file is empty.');
    if ($real > TFL_RESUME_MAX || $size > TFL_RESUME_MAX) return $bad('Your resume is larger than 2 MB. Please upload a smaller file.');
    $orig = (string)($f['name'] ?? '');
    if ($orig === '' || strpos($orig, "\0") !== false || preg_match('/[\x00-\x1F\x7F]/', $orig)) return $bad('The file name is not valid.');
    $base = basename(str_replace('\\', '/', $orig));
    $parts = explode('.', strtolower($base));
    if (count($parts) < 2) return $bad('Please upload a PDF, DOC or DOCX file.');
    $ext = array_pop($parts);
    if (!isset(TFL_RESUME_TYPES[$ext])) return $bad('Please upload a PDF, DOC or DOCX file.');
    foreach ($parts as $inner) if (in_array(trim($inner), TFL_BAD_INNER_EXT, true)) return $bad('This file name is not allowed. Please rename the file and try again.');
    // content check: the bytes must match the claimed type (stops renamed executables / scripts / MIME spoofing)
    $h = fopen($tmp, 'rb'); $head = (string)fread($h, 4096); fclose($h);
    if (substr($head, 0, 2) === 'MZ' || substr($head, 0, 4) === "\x7fELF" || stripos(ltrim($head), '<?php') === 0 || (stripos($head, '<script') !== false && !in_array($ext, ['doc', 'docx'], true))) return $bad('This file type is not allowed.');
    $ok = false;
    if ($ext === 'pdf') $ok = strpos(substr($head, 0, 1024), '%PDF-') !== false;
    elseif ($ext === 'doc') $ok = substr($head, 0, 8) === "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1";             // OLE2 compound file
    elseif ($ext === 'docx') $ok = tfl_is_docx($tmp, $head);
    if (!$ok) return $bad("The file doesn't look like a valid " . strtoupper($ext) . ' document.');
    if (class_exists('finfo')) {                                                                            // second opinion from libmagic when available
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $allowed = ['pdf' => ['application/pdf'], 'doc' => ['application/msword', 'application/x-ole-storage', 'application/vnd.ms-office', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream', 'application/x-zip-compressed']][$ext];
        if ($mime && !in_array($mime, $allowed, true)) return $bad("The file doesn't look like a valid " . strtoupper($ext) . ' document.');
    }
    return ['ok' => true, 'ext' => $ext, 'mime' => TFL_RESUME_TYPES[$ext]['mime'], 'size' => $real, 'orig' => tfl_safe_name($base)];
}
function tfl_is_docx($path, $head) {
    if (substr($head, 0, 4) !== "PK\x03\x04") return false;
    if (class_exists('ZipArchive')) {
        $z = new ZipArchive();
        if ($z->open($path) !== true) return false;
        $ok = $z->locateName('[Content_Types].xml') !== false && $z->locateName('word/document.xml') !== false;
        $z->close(); return $ok;
    }
    $all = (string)@file_get_contents($path); return strpos($all, '[Content_Types].xml') !== false && strpos($all, 'word/') !== false;
}
function tfl_safe_name($n) {
    $n = preg_replace('/[^\p{L}\p{N}._ ()-]+/u', '_', $n); $n = trim(preg_replace('/\s+/u', ' ', $n), ' ._');
    if (mb_strlen($n) > 100) { $e = pathinfo($n, PATHINFO_EXTENSION); $n = mb_substr(pathinfo($n, PATHINFO_FILENAME), 0, 90) . ($e ? '.' . $e : ''); }
    return $n !== '' ? $n : 'resume';
}
/** Move the validated upload into private storage under a generated name. */
function tfl_resume_store($f, $v) {
    $dir = tfl_resume_dir('active');
    for ($i = 0; $i < 5; $i++) {                                           // new random name; retry on the (astronomically unlikely) collision
        $name = bin2hex(random_bytes(16)) . '.' . $v['ext']; $dest = $dir . '/' . $name;
        if (file_exists($dest)) continue;
        $moved = is_uploaded_file($f['tmp_name']) ? @move_uploaded_file($f['tmp_name'], $dest) : @rename($f['tmp_name'], $dest);
        if (!$moved) { $moved = @copy($f['tmp_name'], $dest); }
        if (!$moved) return null;
        @chmod($dest, 0600);
        return ['stored' => $name, 'orig' => $v['orig'], 'size' => $v['size'], 'mime' => $v['mime'], 'sha256' => hash_file('sha256', $dest)];
    }
    return null;
}

/* ---------------------------------------------------------------- applications ledger */
function tfl_apps_file() { return TFL_DATA . '/applications.json'; }
function tfl_app_add($r) {
    return tfl_locked_json(tfl_apps_file(), function ($data, &$result) use ($r) {
        $rec = ['id' => bin2hex(random_bytes(8)), 'created_at' => gmdate('c'), 'status' => 'active', 'archived_at' => null, 'notify_failed' => false] + $r;
        array_unshift($data, $rec); $result = $rec; return $data;
    });
}
function tfl_app_list($status = 'all') {
    $d = tfl_read_json(tfl_apps_file(), []);
    return array_values(array_filter($d, function ($a) use ($status) { return $status === 'all' || ($a['status'] ?? 'active') === $status; }));
}
function tfl_app_get($id) { foreach (tfl_read_json(tfl_apps_file(), []) as $a) if (($a['id'] ?? '') === $id) return $a; return null; }
function tfl_app_update($id, $patch) {
    return tfl_locked_json(tfl_apps_file(), function ($data, &$result) use ($id, $patch) {
        foreach ($data as $i => $a) if (($a['id'] ?? '') === $id) { $data[$i] = $patch + $a; $result = $data[$i]; return $data; }
        return null;
    });
}
/** Move the file between active/ and archive/ and flip the record. Never deletes. */
function tfl_app_set_archived($id, $archive) {
    $a = tfl_app_get($id); if (!$a) return null;
    $want = $archive ? 'archived' : 'active'; if (($a['status'] ?? 'active') === $want) return $a;
    if (!empty($a['resume']['stored'])) {
        $from = tfl_resume_path($a['resume']['stored'], $archive ? 'active' : 'archive'); $to = tfl_resume_path($a['resume']['stored'], $archive ? 'archive' : 'active');
        if (is_file($from)) { if (!@rename($from, $to)) { if (!@copy($from, $to)) throw new RuntimeException('Could not move the resume file'); @unlink($from); } @chmod($to, 0600); }
    }
    return tfl_app_update($id, ['status' => $want, 'archived_at' => $archive ? gmdate('c') : null]);
}

/* ---------------------------------------------------------------- archival settings + job */
function tfl_resume_settings() {
    $d = tfl_read_json(TFL_DATA . '/resume_settings.json', []);
    return ['archive_enabled' => !empty($d['archive_enabled']), 'retention_days' => max(30, min(3650, (int)($d['retention_days'] ?? 180))), 'last_run' => $d['last_run'] ?? null, 'last_archived' => (int)($d['last_archived'] ?? 0)];
}
function tfl_resume_save_settings($in) {
    $cur = tfl_resume_settings();
    $new = ['archive_enabled' => !empty($in['archive_enabled']), 'retention_days' => max(30, min(3650, (int)($in['retention_days'] ?? $cur['retention_days']))), 'last_run' => $cur['last_run'], 'last_archived' => $cur['last_archived']];
    tfl_private_write_json(TFL_DATA . '/resume_settings.json', $new); return $new;
}
/** Archive every active application older than the retention period (only when archival is enabled). Returns the number archived. */
function tfl_resume_run_archival($force = false) {
    $s = tfl_resume_settings(); if (!$s['archive_enabled'] && !$force) return ['ran' => false, 'archived' => 0];
    $cut = time() - $s['retention_days'] * 86400; $n = 0;
    foreach (tfl_app_list('active') as $a) {
        if (strtotime($a['created_at'] ?? 'now') <= $cut) { try { tfl_app_set_archived($a['id'], true); $n++; } catch (\Throwable $e) { error_log('[TFL archive] ' . $a['id'] . ': ' . $e->getMessage()); } }
    }
    $s['last_run'] = gmdate('c'); $s['last_archived'] = $n; tfl_private_write_json(TFL_DATA . '/resume_settings.json', $s);
    return ['ran' => true, 'archived' => $n];
}

/** Stream a stored resume to an authenticated admin (attachment, fixed content type, nosniff). The path comes from the record, never from the request. */
function tfl_app_download($id) {
    $a = tfl_app_get($id);
    if (!$a || empty($a['resume']['stored'])) { http_response_code(404); header('Content-Type: text/plain'); echo 'Not found'; return; }
    $p = tfl_resume_path($a['resume']['stored'], ($a['status'] ?? 'active') === 'archived' ? 'archive' : 'active');
    if (!is_file($p)) { http_response_code(404); header('Content-Type: text/plain'); echo 'File missing'; return; }
    $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION)); $name = tfl_safe_name($a['resume']['orig'] ?? ('resume.' . $ext));
    header('Content-Type: ' . (TFL_RESUME_TYPES[$ext]['mime'] ?? 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . filesize($p)); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
    readfile($p);
}

/** Application record safe to send to the admin UI (no storage file names or paths). */
function tfl_app_public($a) {
    $r = $a['resume'] ?? null;
    return ['id' => $a['id'], 'created_at' => $a['created_at'], 'status' => $a['status'] ?? 'active', 'archived_at' => $a['archived_at'] ?? null, 'job' => $a['job'] ?? '', 'job_slug' => $a['job_slug'] ?? '',
        'name' => $a['name'] ?? '', 'email' => $a['email'] ?? '', 'phone' => $a['phone'] ?? '', 'links' => $a['links'] ?? '', 'resume_link' => $a['resume_link'] ?? '', 'note' => $a['note'] ?? '',
        'resume' => $r ? ['name' => $r['orig'], 'size' => $r['size'], 'type' => strtoupper(pathinfo($r['stored'], PATHINFO_EXTENSION))] : null, 'notify_failed' => !empty($a['notify_failed'])];
}
