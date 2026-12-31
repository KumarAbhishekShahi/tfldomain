<?php
/* Public form handling: contact, portfolio, cohort enquiry, job application, newsletter subscribe/unsubscribe.
 * Entry point: api/forms.php → tfl_forms_handle().
 * Protection: signed stateless CSRF token (the pages are static HTML, so the token is fetched by JS), same-origin check, honeypot,
 * minimum fill time, per-visitor rate limits, link-spam heuristic, strict server-side validation, header-injection-safe mail layer,
 * generic error messages (no paths, no SMTP details, no PHP errors). */

require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/resumes.php';
require_once __DIR__ . '/newsletter.php';

/* ---------------------------------------------------------------- secrets, tokens, limits */
function tfl_secret() {
    static $s = null; if ($s) return $s;
    $f = TFL_DATA . '/form.secret';
    if (!is_dir(TFL_DATA)) @mkdir(TFL_DATA, 0775, true);
    if (!is_file($f) && ($h = @fopen($f, 'x'))) { fwrite($h, bin2hex(random_bytes(32))); fclose($h); @chmod($f, 0600); }   // exclusive create: no race between first requests
    $s = trim((string)@file_get_contents($f));
    if (strlen($s) < 32) { $s = bin2hex(random_bytes(32)); error_log('[TFL forms] could not persist form.secret (is cms/data writable?)'); }
    return $s;
}
function tfl_form_token() { $ts = time(); $n = bin2hex(random_bytes(8)); return $ts . '.' . $n . '.' . hash_hmac('sha256', $ts . '.' . $n, tfl_secret()); }
function tfl_form_token_ok($t, $min = 2, $max = 7200) {
    if (!is_string($t) || !preg_match('/^(\d{9,12})\.([a-f0-9]{16})\.([a-f0-9]{64})$/', $t, $m)) return false;
    if (!hash_equals(hash_hmac('sha256', $m[1] . '.' . $m[2], tfl_secret()), $m[3])) return false;
    $age = time() - (int)$m[1]; return $age >= $min && $age <= $max;      // not a bot-speed submit, not stale
}
function tfl_allowed_hosts() {
    $h = [strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''))];
    $b = parse_url((string)(tfl_settings()['site_url'] ?? ''), PHP_URL_HOST); if ($b) { $b = strtolower($b); $h[] = $b; $h[] = 'www.' . $b; $h[] = preg_replace('/^www\./', '', $b); }
    return array_filter(array_unique($h));
}
function tfl_same_origin() {
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $k) {
        if (empty($_SERVER[$k])) continue;
        $host = strtolower((string)parse_url($_SERVER[$k], PHP_URL_HOST));
        return $host !== '' && in_array($host, tfl_allowed_hosts(), true);
    }
    return true;   // some privacy tools strip both headers; the signed token still protects the request
}
function tfl_client_key() { $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli'; return substr(hash_hmac('sha256', $ip, tfl_secret()), 0, 20); }   // hashed, never stored as an IP

/** Returns true if allowed. Sliding window: at most $max hits per $window seconds for this visitor and bucket. */
function tfl_rate_hit($bucket, $max, $window) {
    $file = TFL_DATA . '/ratelimit.json'; $key = $bucket . '|' . tfl_client_key(); $now = time();
    $h = @fopen($file . '.lock', 'c'); if (!$h) return true;
    flock($h, LOCK_EX);
    $d = tfl_read_json($file, []); if (!is_array($d)) $d = [];
    foreach ($d as $k => $times) { $d[$k] = array_values(array_filter($times, function ($t) use ($now) { return $t > $now - 86400; })); if (!$d[$k]) unset($d[$k]); }
    $recent = array_filter($d[$key] ?? [], function ($t) use ($now, $window) { return $t > $now - $window; });
    $ok = count($recent) < $max;
    if ($ok) { $d[$key][] = $now; }
    try { tfl_write_json($file, $d); } catch (\Throwable $e) {}
    flock($h, LOCK_UN); fclose($h);
    return $ok;
}

/* ---------------------------------------------------------------- validation helpers */
function tfl_clean_text($v, $max, $multi = false) {
    $v = str_replace(["\r\n", "\r"], "\n", (string)$v);
    $v = preg_replace($multi ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u' : '/[\x00-\x1F\x7F]/u', $multi ? '' : ' ', $v);
    if ($v === null) $v = '';
    $v = trim($multi ? preg_replace("/\n{3,}/", "\n\n", $v) : preg_replace('/\s+/u', ' ', $v));
    return mb_strlen($v) > $max ? mb_substr($v, 0, $max) : $v;
}
function tfl_valid_email($v) {
    $v = strtolower(trim((string)$v));
    if ($v === '' || strlen($v) > 254 || preg_match('/[\s,;<>"\'\\\\\x00-\x1F]/', $v)) return '';
    return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '';
}
function tfl_valid_url($v) {
    $v = trim((string)$v); if ($v === '') return '';
    if (!preg_match('~^https?://[^\s<>"\'`]{4,300}$~i', $v) || !filter_var($v, FILTER_VALIDATE_URL)) return '';
    return $v;
}
function tfl_url_count($s) { return preg_match_all('~https?://|www\.~i', (string)$s); }
function tfl_form_out($data, $code = 200) {
    if (!headers_sent()) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return true;
}
function tfl_fail($msg, $code = 422, $extra = []) { return tfl_form_out(array_merge(['ok' => false, 'message' => $msg], $extra), $code); }
function tfl_mail_fail_msg($to) { return "We couldn't send your message right now. Please try again in a few minutes, or email us directly at $to."; }

/* ---------------------------------------------------------------- dispatcher */
function tfl_forms_handle() {
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('X-Robots-Tag: noindex, nofollow');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET'; $action = (string)($_GET['action'] ?? ($_POST['action'] ?? ''));
    try {
        if ($method === 'GET' && $action === 'token') return tfl_form_out(['token' => tfl_form_token()]);
        if ($action === 'unsubscribe') return tfl_handle_unsubscribe($method);
        if ($method !== 'POST') return tfl_fail('Method not allowed', 405);
        $len = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($len > 3.5 * 1024 * 1024) return tfl_fail('The upload is too large.', 413);
        if (!tfl_same_origin()) return tfl_fail('This request was blocked. Please reload the page and try again.', 403);
        if (!tfl_form_token_ok($_POST['_token'] ?? '')) return tfl_fail('This page was open for too long. Please reload it and submit again.', 400, ['retry' => 'token']);
        if (trim((string)($_POST['website'] ?? '')) !== '') return tfl_form_out(['ok' => true, 'message' => 'Thank you.']);   // honeypot: look successful, do nothing
        $limits = ['contact' => [5, 3600], 'portfolio' => [5, 3600], 'cohort' => [5, 3600], 'apply' => [4, 3600], 'subscribe' => [8, 3600]];
        if (!isset($limits[$action])) return tfl_fail('Unknown request.', 400);
        if (!tfl_rate_hit($action, $limits[$action][0], $limits[$action][1])) return tfl_fail('Too many attempts. Please wait a while and try again.', 429);
        $fn = 'tfl_handle_' . $action; return $fn($_POST);
    } catch (\Throwable $e) {
        error_log('[TFL forms] ' . $action . ' failed: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
        return tfl_fail('Something went wrong on our side. Please try again later.', 500);
    }
}

/* ---------------------------------------------------------------- handlers */
function tfl_page_ctx($in) { return tfl_clean_text($in['page'] ?? '', 200); }

function tfl_handle_contact($in) {
    $name = tfl_clean_text($in['name'] ?? '', 120); $email = tfl_valid_email($in['email'] ?? '');
    $msg = tfl_clean_text($in['message'] ?? '', 4000, true);
    if ($name === '') return tfl_fail('Please enter your name.', 422, ['field' => 'name']);
    if ($email === '') return tfl_fail('Please enter a valid email address.', 422, ['field' => 'email']);
    if (tfl_url_count($msg) > 3) return tfl_fail('Your message contains too many links. Please remove some and try again.', 422, ['field' => 'message']);
    $to = tfl_mail_config()['enquiry_to'];
    $r = tfl_send_mail(['to' => $to, 'reply_to' => $email, 'reply_name' => $name, 'subject' => 'Discovery call request — ' . $name,
        'text' => tfl_mail_lines(['Name' => $name, 'Work email' => $email, 'Company & role' => tfl_clean_text($in['role'] ?? '', 160), 'Team size' => tfl_clean_text($in['team_size'] ?? '', 60),
            'Looking to solve' => tfl_clean_text($in['problem_type'] ?? '', 160), 'Message' => $msg, 'Sent from page' => tfl_page_ctx($in)])]);
    return $r['ok'] ? tfl_form_out(['ok' => true, 'message' => "Thank you — we've received your request and will reply to $email shortly."]) : tfl_fail(tfl_mail_fail_msg($to), 502);
}

function tfl_handle_portfolio($in) {
    $name = tfl_clean_text($in['name'] ?? '', 120); $email = tfl_valid_email($in['email'] ?? '');
    $url = tfl_valid_url($in['portfolio_url'] ?? ''); $msg = tfl_clean_text($in['message'] ?? '', 3000, true);
    if ($name === '') return tfl_fail('Please enter your name.', 422, ['field' => 'name']);
    if ($email === '') return tfl_fail('Please enter a valid email address.', 422, ['field' => 'email']);
    if ($url === '') return tfl_fail('Please enter a link to your portfolio (starting with https://).', 422, ['field' => 'portfolio_url']);
    if (tfl_url_count($msg) > 3) return tfl_fail('Your message contains too many links. Please remove some and try again.', 422, ['field' => 'message']);
    $to = tfl_mail_config()['careers_to'];
    $r = tfl_send_mail(['to' => $to, 'reply_to' => $email, 'reply_name' => $name, 'subject' => 'Open application — ' . $name,
        'text' => tfl_mail_lines(['Name' => $name, 'Email' => $email, 'Portfolio / GitHub' => $url, 'Message' => $msg, 'Sent from page' => tfl_page_ctx($in)])]);
    return $r['ok'] ? tfl_form_out(['ok' => true, 'message' => "Thank you — we've received your portfolio and will be in touch."]) : tfl_fail(tfl_mail_fail_msg($to), 502);
}

function tfl_handle_cohort($in) {
    $name = tfl_clean_text($in['name'] ?? '', 120); $email = tfl_valid_email($in['email'] ?? '');
    $course = tfl_clean_text($in['course'] ?? '', 160); $slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($in['course_slug'] ?? '')));
    $msg = tfl_clean_text($in['message'] ?? '', 3000, true);
    if ($name === '') return tfl_fail('Please enter your name.', 422, ['field' => 'name']);
    if ($email === '') return tfl_fail('Please enter a valid email address.', 422, ['field' => 'email']);
    if (tfl_url_count($msg) > 3) return tfl_fail('Your message contains too many links. Please remove some and try again.', 422, ['field' => 'message']);
    $to = tfl_mail_config()['enquiry_to'];
    $r = tfl_send_mail(['to' => $to, 'reply_to' => $email, 'reply_name' => $name, 'subject' => 'Cohort enquiry',    // exact subject required by the owner
        'text' => tfl_mail_lines(['Training track / cohort' => $course, 'Track slug' => $slug, 'Name' => $name, 'Work email' => $email, 'Company' => tfl_clean_text($in['company'] ?? '', 160),
            'Message' => $msg, 'Enquiry made from page' => tfl_page_ctx($in)])]);
    return $r['ok'] ? tfl_form_out(['ok' => true, 'message' => "Thank you — we've received your enquiry and will reply to $email."]) : tfl_fail(tfl_mail_fail_msg($to), 502);
}

function tfl_handle_apply($in) {
    $name = tfl_clean_text($in['name'] ?? '', 120); $email = tfl_valid_email($in['email'] ?? '');
    $job = tfl_clean_text($in['job'] ?? '', 160); $jobSlug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($in['job_slug'] ?? '')));
    $phone = tfl_clean_text($in['phone'] ?? '', 40); $links = tfl_clean_text($in['links'] ?? '', 300);
    $resumeLink = tfl_valid_url($in['resume_link'] ?? ''); $note = tfl_clean_text($in['note'] ?? '', 3000, true);
    if ($name === '') return tfl_fail('Please enter your full name.', 422, ['field' => 'name']);
    if ($email === '') return tfl_fail('Please enter a valid email address.', 422, ['field' => 'email']);
    if ($jobSlug === '' || $job === '') return tfl_fail('This application form is missing its role. Please reload the page.', 400);
    if (!empty($in['resume_link']) && $resumeLink === '') return tfl_fail('The resume link must start with https://', 422, ['field' => 'resume_link']);
    if (tfl_url_count($note) > 3) return tfl_fail('Your note contains too many links. Please remove some and try again.', 422, ['field' => 'note']);
    $file = $_FILES['resume_file'] ?? null; $hasFile = $file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if (!$hasFile && $resumeLink === '') return tfl_fail('Please attach your resume (PDF, DOC or DOCX, up to 2 MB).', 422, ['field' => 'resume_file']);
    $stored = null;
    if ($hasFile) {
        $v = tfl_resume_validate_upload($file);
        if (!$v['ok']) return tfl_fail($v['error'], 422, ['field' => 'resume_file']);
        $stored = tfl_resume_store($file, $v);          // moves the file to private storage under a random name
        if (!$stored) return tfl_fail('We could not save your resume. Please try again.', 500);
    }
    $rec = tfl_app_add(['job' => $job, 'job_slug' => $jobSlug, 'name' => $name, 'email' => $email, 'phone' => $phone, 'links' => $links, 'resume_link' => $resumeLink, 'note' => $note, 'resume' => $stored]);
    $to = tfl_mail_config()['careers_to'];
    $mailOpts = ['to' => $to, 'reply_to' => $email, 'reply_name' => $name, 'subject' => 'Application: ' . $job . ' — ' . $name,
        'text' => tfl_mail_lines(['Role' => $job, 'Name' => $name, 'Email' => $email, 'Phone' => $phone, 'LinkedIn / GitHub' => $links, 'Resume link' => $resumeLink, 'Note' => $note,
            'Resume file' => $stored ? $stored['orig'] . ' (' . round($stored['size'] / 1024) . ' KB) — attached, and stored in the admin under Applications' : '', 'Application ID' => $rec['id']])];
    if ($stored) $mailOpts['attachments'] = [[tfl_resume_path($stored['stored'], 'active'), $stored['orig']]];
    $r = tfl_send_mail($mailOpts);
    if (!$r['ok']) tfl_app_update($rec['id'], ['notify_failed' => true]);   // the application itself is safely stored; admin can see it
    return tfl_form_out(['ok' => true, 'message' => "Thank you, $name — your application for $job has been received."]);
}

function tfl_handle_subscribe($in) {
    $email = tfl_valid_email($in['email'] ?? '');
    if ($email === '') return tfl_fail('Please enter a valid email address.', 422, ['field' => 'email']);
    $src = preg_replace('/[^a-z0-9_-]/', '', strtolower((string)($in['source'] ?? 'site'))) ?: 'site';
    tfl_sub_add($email, substr($src, 0, 20));      // duplicates are ignored; the answer is identical either way (no list-membership leak)
    return tfl_form_out(['ok' => true, 'message' => "Thank you — you're subscribed."]);
}

/** Unsubscribe: GET shows a confirmation button (so mail scanners cannot unsubscribe people by prefetching), POST performs it (also RFC 8058 one-click). */
function tfl_handle_unsubscribe($method) {
    $email = tfl_valid_email($_GET['e'] ?? ($_POST['e'] ?? '')); $tok = (string)($_GET['t'] ?? ($_POST['t'] ?? ''));
    $page = function ($title, $body) { header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); http_response_code(200);
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/><meta name="robots" content="noindex,nofollow"/><title>' . e($title) . '</title></head><body style="font-family:system-ui,sans-serif;max-width:30rem;margin:15vh auto;padding:0 1.5rem;color:#1D1A4E;text-align:center"><h1 style="font-size:1.4rem">' . e($title) . '</h1>' . $body . '</body></html>'; return true; };
    if ($email === '' || !tfl_unsub_token_ok($email, $tok)) return $page('Link not valid', '<p>This unsubscribe link is not valid. Please use the link from the latest email.</p>');
    if ($method === 'POST') { tfl_sub_set_status($email, 'unsubscribed'); return $page("You've been unsubscribed", '<p>You will no longer receive the monthly briefing from The Final Leap.</p>'); }
    return $page('Unsubscribe from The Final Leap emails?', '<form method="post" action="?action=unsubscribe"><input type="hidden" name="e" value="' . e($email) . '"/><input type="hidden" name="t" value="' . e($tok) . '"/><p>' . e($email) . '</p><button type="submit" style="padding:.7rem 1.4rem;border:0;border-radius:.5rem;background:#1E4EC4;color:#fff;font-size:1rem;cursor:pointer">Confirm unsubscribe</button></form>');
}
