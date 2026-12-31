<?php
/* Central mail layer. EVERY email the website sends goes through tfl_send_mail() / tfl_mailer().
 *
 * SMTP settings are read ONLY on the server, never from the browser, in this order:
 *   1. environment variables (TFL_SMTP_HOST, TFL_SMTP_PORT, TFL_SMTP_SECURE, TFL_SMTP_USER, TFL_SMTP_PASS,
 *      TFL_MAIL_FROM, TFL_MAIL_FROM_NAME, TFL_MAIL_ENQUIRY_TO, TFL_MAIL_CAREERS_TO, TFL_SMTP_VERIFY_PEER)
 *   2. cms/data/smtp.local.php  (a PHP file that `return`s an array with the same keys in lower case; see smtp.local.php.example)
 *   3. built-in defaults (host smtp.thefinalleap.top, port 587, STARTTLS)
 * The SMTP password is never written to HTML, JS, logs, API responses or error messages. */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as TflMailException;

require_once __DIR__ . '/vendor/PHPMailer/Exception.php';
require_once __DIR__ . '/vendor/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/vendor/PHPMailer/SMTP.php';

function tfl_env($k) {
    $v = getenv($k);
    if ($v === false || $v === '') $v = $_SERVER[$k] ?? ($_ENV[$k] ?? false);   // Apache SetEnv / FPM pools expose it here
    return ($v === false || $v === '') ? null : (string)$v;
}

/** Effective mail configuration (includes the password: for internal use only, never output it). */
function tfl_mail_config() {
    static $cfg = null; if ($cfg !== null) return $cfg;
    $file = [];
    $p = TFL_DATA . '/smtp.local.php';
    if (is_file($p)) { $r = @include $p; if (is_array($r)) $file = $r; }
    $pick = function ($env, $key, $def) use ($file) { $v = tfl_env($env); if ($v !== null) return [$v, 'environment']; if (isset($file[$key]) && $file[$key] !== '') return [(string)$file[$key], 'file']; return [$def, 'default']; };
    $src = [];
    list($host, $src['host']) = $pick('TFL_SMTP_HOST', 'host', 'smtp.thefinalleap.top');
    list($port, $src['port']) = $pick('TFL_SMTP_PORT', 'port', '587');
    list($secure, $src['secure']) = $pick('TFL_SMTP_SECURE', 'secure', (int)$port === 465 ? 'ssl' : 'tls');
    list($user, $src['user']) = $pick('TFL_SMTP_USER', 'user', '');
    list($pass, $src['pass']) = $pick('TFL_SMTP_PASS', 'pass', '');
    list($from, $src['from']) = $pick('TFL_MAIL_FROM', 'from_email', $user !== '' && strpos($user, '@') !== false ? $user : 'enquiry@thefinalleap.top');
    list($fromName) = $pick('TFL_MAIL_FROM_NAME', 'from_name', 'The Final Leap');
    list($enq) = $pick('TFL_MAIL_ENQUIRY_TO', 'enquiry_to', 'enquiry@thefinalleap.top');
    list($car) = $pick('TFL_MAIL_CAREERS_TO', 'careers_to', 'careers@thefinalleap.top');
    list($verify) = $pick('TFL_SMTP_VERIFY_PEER', 'verify_peer', '1');
    $secure = strtolower($secure); if (!in_array($secure, ['tls', 'ssl', 'none'], true)) $secure = 'tls';
    return $cfg = ['host' => $host, 'port' => (int)$port, 'secure' => $secure, 'user' => $user, 'pass' => $pass, 'from' => $from, 'from_name' => $fromName,
        'enquiry_to' => $enq, 'careers_to' => $car, 'verify_peer' => !in_array(strtolower($verify), ['0', 'false', 'no', 'off'], true), 'timeout' => 12, 'source' => $src];
}

/** Safe-to-show status for the admin (no password, user partly masked). */
function tfl_mail_status() {
    $c = tfl_mail_config();
    $u = $c['user']; $masked = $u === '' ? '' : (strpos($u, '@') !== false ? substr($u, 0, 1) . '***@' . substr(strrchr($u, '@'), 1) : substr($u, 0, 1) . '***');
    return ['configured' => $c['user'] !== '' && $c['pass'] !== '', 'host' => $c['host'], 'port' => $c['port'], 'secure' => $c['secure'], 'user' => $masked,
        'from' => $c['from'], 'enquiry_to' => $c['enquiry_to'], 'careers_to' => $c['careers_to'], 'verify_peer' => $c['verify_peer'], 'password_set' => $c['pass'] !== '',
        'source' => ['host' => $c['source']['host'], 'user' => $c['source']['user'], 'pass' => $c['source']['pass']]];
}

/** Strip control characters / line breaks (header-injection defence) from a single-line value. */
function tfl_oneline($s, $max = 200) {
    $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$s); $s = trim(preg_replace('/\s+/u', ' ', (string)$s));
    return mb_strlen($s) > $max ? mb_substr($s, 0, $max) : $s;
}

/** Create a configured PHPMailer instance (reused for newsletters via SMTPKeepAlive). */
function tfl_mailer($keepAlive = false) {
    $c = tfl_mail_config();
    $m = new PHPMailer(true);
    $m->isSMTP(); $m->Host = $c['host']; $m->Port = $c['port']; $m->Timeout = $c['timeout']; $m->SMTPKeepAlive = $keepAlive;
    $m->SMTPAuth = $c['user'] !== ''; $m->Username = $c['user']; $m->Password = $c['pass'];
    $m->SMTPSecure = $c['secure'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : ($c['secure'] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
    $m->SMTPAutoTLS = $c['secure'] !== 'none';
    if (!$c['verify_peer']) $m->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
    $m->SMTPDebug = 0; $m->CharSet = 'UTF-8'; $m->Encoding = 'quoted-printable';
    $m->setFrom($c['from'], tfl_oneline($c['from_name'], 80)); $m->Sender = $c['from'];
    return $m;
}

/** Prepare a message on a mailer. $o: to (string|array), subject, text, html?, reply_to?, reply_name?, attachments? [[path, name]], headers? [name => value] */
function tfl_mail_prepare($m, $o) {
    $c = tfl_mail_config(); $m->setFrom($c['from'], tfl_oneline($o['from_name'] ?? $c['from_name'], 80)); $m->Sender = $c['from'];
    $m->clearAllRecipients(); $m->clearReplyTos(); $m->clearAttachments(); $m->clearCustomHeaders();
    foreach ((array)$o['to'] as $to) {
        $to = tfl_oneline($to, 254);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new TflMailException('Invalid recipient');
        $m->addAddress($to);
    }
    if (!empty($o['reply_to'])) {
        $rt = tfl_oneline($o['reply_to'], 254);
        if (filter_var($rt, FILTER_VALIDATE_EMAIL)) $m->addReplyTo($rt, str_replace(['"', '<', '>', ',', ';'], '', tfl_oneline($o['reply_name'] ?? '', 80)));
    }
    $m->Subject = tfl_oneline($o['subject'] ?? '', 200);
    if (!empty($o['html'])) { $m->isHTML(true); $m->Body = $o['html']; $m->AltBody = (string)($o['text'] ?? strip_tags($o['html'])); }
    else { $m->isHTML(false); $m->Body = (string)($o['text'] ?? ''); $m->AltBody = ''; }
    foreach ($o['attachments'] ?? [] as $a) { if (is_file($a[0])) $m->addAttachment($a[0], tfl_oneline($a[1] ?? basename($a[0]), 120)); }
    foreach ($o['headers'] ?? [] as $hn => $hv) { $hn = preg_replace('/[^A-Za-z0-9-]/', '', $hn); if ($hn !== '') $m->addCustomHeader($hn, tfl_oneline($hv, 500)); }
    return $m;
}

/** Send one email. Returns ['ok' => bool, 'error' => safe-for-admin text]. Details go to the server log only. */
function tfl_send_mail($o) {
    $c = tfl_mail_config();
    if ($c['user'] === '' || $c['pass'] === '') { error_log('[TFL mail] SMTP is not configured (set TFL_SMTP_USER / TFL_SMTP_PASS)'); return ['ok' => false, 'error' => 'Email is not configured on the server']; }
    try {
        $m = tfl_mail_prepare(tfl_mailer(false), $o); $m->send();
        return ['ok' => true, 'error' => ''];
    } catch (\Throwable $e) {
        $msg = isset($m) && $m->ErrorInfo ? $m->ErrorInfo : $e->getMessage();
        $msg = str_replace(array_filter([$c['pass']]), '***', (string)$msg);
        error_log('[TFL mail] send failed: ' . tfl_oneline($msg, 300));
        return ['ok' => false, 'error' => tfl_oneline($msg, 200)];
    }
}

/** Plain-text body helper: "Label: value" lines, values cleaned of control characters but keeping newlines in multi-line values. */
function tfl_mail_lines($pairs) {
    $out = [];
    foreach ($pairs as $k => $v) {
        $v = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', str_replace("\r\n", "\n", (string)$v)));
        if ($v === '') continue;
        $out[] = (strpos($v, "\n") !== false) ? $k . ":\n" . $v : $k . ': ' . $v;
    }
    return implode("\n", $out);
}
