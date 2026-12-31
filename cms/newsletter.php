<?php
/* Newsletter: subscribers (secure text file), monthly digest of the current month's Insights articles, admin config, history, cron entry point.
 *
 * Subscribers: cms/data/subscribers.txt, one tab-separated line per person:  email <TAB> created_at(UTC ISO) <TAB> source <TAB> status(active|unsubscribed)
 *   - exclusive file lock on every change, atomic replace, file mode 0600, folder is denied to the web (cms/.htaccess + router).
 * Duplicate monthly sends are prevented three ways: a history record per month (sent/skipped = final), a non-blocking send lock, and a per-month
 * sent-log of delivered addresses (an interrupted or partial run resumes without re-mailing anyone). */

/* ---------------------------------------------------------------- subscribers */
function tfl_subs_file() { return TFL_DATA . '/subscribers.txt'; }

function tfl_subs_parse($raw) {
    $rows = [];
    foreach (preg_split('/\R/', (string)$raw) as $line) {
        if ($line === '' || $line[0] === '#') continue;
        $p = explode("\t", $line);
        if (count($p) < 2 || !filter_var($p[0], FILTER_VALIDATE_EMAIL)) continue;
        $rows[] = ['email' => $p[0], 'created_at' => $p[1], 'source' => $p[2] ?? 'site', 'status' => ($p[3] ?? 'active') === 'unsubscribed' ? 'unsubscribed' : 'active'];
    }
    return $rows;
}
function tfl_subs_read() { return is_file(tfl_subs_file()) ? tfl_subs_parse(@file_get_contents(tfl_subs_file())) : []; }

/** Lock, load, let $fn(&$rows, &$result) change the rows (return true to save), save atomically. */
function tfl_subs_mutate($fn) {
    if (!is_dir(TFL_DATA)) @mkdir(TFL_DATA, 0775, true);
    $h = fopen(tfl_subs_file() . '.lock', 'c'); if (!$h) throw new RuntimeException('Cannot open subscribers lock');
    try {
        flock($h, LOCK_EX);
        $rows = tfl_subs_read(); $result = null;
        if ($fn($rows, $result) === true) {
            $txt = "# The Final Leap subscribers: email, subscribed_at (UTC), source, status. Private file. Do not publish.\n";
            foreach ($rows as $r) $txt .= $r['email'] . "\t" . $r['created_at'] . "\t" . preg_replace('/[^a-z0-9_-]/', '', $r['source']) . "\t" . $r['status'] . "\n";
            $tmp = tfl_subs_file() . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($tmp, $txt) === false) throw new RuntimeException('Cannot write subscribers');
            @chmod($tmp, 0600);
            if (!@rename($tmp, tfl_subs_file())) { @unlink($tmp); throw new RuntimeException('Cannot replace subscribers file'); }
        }
        return $result;
    } finally { flock($h, LOCK_UN); fclose($h); }
}
/** 'added' | 'exists' | 'resubscribed' */
function tfl_sub_add($email, $source = 'site') {
    $email = strtolower(trim($email));
    return tfl_subs_mutate(function (&$rows, &$res) use ($email, $source) {
        foreach ($rows as $i => $r) if (strtolower($r['email']) === $email) {
            if ($r['status'] === 'unsubscribed') { $rows[$i]['status'] = 'active'; $res = 'resubscribed'; return true; }
            $res = 'exists'; return false;
        }
        $rows[] = ['email' => $email, 'created_at' => gmdate('c'), 'source' => $source, 'status' => 'active']; $res = 'added'; return true;
    });
}
function tfl_sub_set_status($email, $status) {
    $email = strtolower(trim($email));
    return tfl_subs_mutate(function (&$rows, &$res) use ($email, $status) {
        foreach ($rows as $i => $r) if (strtolower($r['email']) === $email) { $rows[$i]['status'] = $status; $res = true; return true; }
        $res = false; return false;
    });
}
function tfl_sub_remove($email) {
    $email = strtolower(trim($email));
    return tfl_subs_mutate(function (&$rows, &$res) use ($email) {
        $n = count($rows); $rows = array_values(array_filter($rows, function ($r) use ($email) { return strtolower($r['email']) !== $email; })); $res = $n - count($rows); return $res > 0;
    });
}
function tfl_unsub_token($email) { return substr(hash_hmac('sha256', 'unsub|' . strtolower($email), tfl_secret()), 0, 32); }
function tfl_unsub_token_ok($email, $t) { return is_string($t) && preg_match('/^[a-f0-9]{32}$/', $t) && hash_equals(tfl_unsub_token($email), $t); }

/* ---------------------------------------------------------------- config + history */
function tfl_nl_defaults() {
    return ['enabled' => false, 'from_name' => 'The Final Leap', 'reply_to' => '', 'subject' => 'The Final Leap: new in Insights, {month} {year}',
        'intro' => 'New articles from The Final Leap this month.', 'footer' => 'You are receiving this email because you subscribed to the Executive Engineering Briefing on thefinalleap.top.',
        'schedule_day' => 0, 'schedule_hour' => 9, 'excluded' => []];
}
function tfl_nl_config() {
    $d = tfl_read_json(TFL_DATA . '/newsletter.json', []); $def = tfl_nl_defaults(); $c = array_merge($def, is_array($d) ? $d : []);
    $c['enabled'] = !empty($c['enabled']); $c['schedule_day'] = max(0, min(28, (int)$c['schedule_day'])); $c['schedule_hour'] = max(0, min(23, (int)$c['schedule_hour']));
    $c['excluded'] = is_array($c['excluded']) ? $c['excluded'] : [];
    return $c;
}
function tfl_nl_save_config($in) {
    $c = tfl_nl_config(); $err = [];
    $c['enabled'] = !empty($in['enabled']);
    $c['from_name'] = tfl_oneline($in['from_name'] ?? $c['from_name'], 80) ?: 'The Final Leap';
    $rt = trim((string)($in['reply_to'] ?? '')); if ($rt !== '' && !tfl_valid_email($rt)) $err[] = 'reply_to: enter a valid email address or leave it empty'; else $c['reply_to'] = $rt === '' ? '' : tfl_valid_email($rt);
    $c['subject'] = tfl_oneline($in['subject'] ?? $c['subject'], 160); if ($c['subject'] === '') $err[] = 'subject: required';
    $c['intro'] = tfl_clean_text($in['intro'] ?? '', 1500, true); $c['footer'] = tfl_clean_text($in['footer'] ?? '', 1000, true);
    $c['schedule_day'] = max(0, min(28, (int)($in['schedule_day'] ?? 0))); $c['schedule_hour'] = max(0, min(23, (int)($in['schedule_hour'] ?? 9)));
    if (isset($in['excluded']) && is_array($in['excluded'])) { $ex = []; foreach ($in['excluded'] as $m => $slugs) if (preg_match('/^\d{4}-\d{2}$/', $m) && is_array($slugs)) $ex[$m] = array_values(array_filter(array_map(function ($s) { return preg_replace('/[^a-z0-9-]/', '', (string)$s); }, $slugs))); $c['excluded'] = $ex; }
    if ($err) throw new TflValidationError($err);
    tfl_private_write_json(TFL_DATA . '/newsletter.json', $c); return $c;
}
function tfl_nl_history() { return tfl_read_json(TFL_DATA . '/newsletter_history.json', []); }
function tfl_nl_history_update($month, $fn) {
    return tfl_locked_json(TFL_DATA . '/newsletter_history.json', function ($h, &$res) use ($month, $fn) {
        $idx = null; foreach ($h as $i => $r) if (($r['month'] ?? '') === $month) { $idx = $i; break; }
        $rec = $idx === null ? null : $h[$idx]; $new = $fn($rec); if ($new === null) { $res = $rec; return null; }
        if ($idx === null) array_unshift($h, $new); else $h[$idx] = $new;
        $res = $new; return $h;
    });
}

/* ---------------------------------------------------------------- articles of a month */
function tfl_nl_month_valid($m) { return is_string($m) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $m); }
/** Published Insights posts dated in $month (not in the future). Each: slug,title,excerpt,date,category,included. */
function tfl_nl_articles($month, $cfg = null) {
    $cfg = $cfg ?: tfl_nl_config(); $ex = $cfg['excluded'][$month] ?? []; $today = date('Y-m-d'); $out = [];
    foreach (tfl_published(tfl_build_load('posts')) as $p) {
        if (substr($p['date'], 0, 7) !== $month || $p['date'] > $today) continue;
        $out[] = ['slug' => $p['slug'], 'title' => $p['title'], 'excerpt' => $p['excerpt'], 'date' => $p['date'], 'category' => $p['category'], 'included' => !in_array($p['slug'], $ex, true)];
    }
    usort($out, function ($a, $b) { return strcmp($b['date'], $a['date']); });
    return $out;
}

/* ---------------------------------------------------------------- composing */
function tfl_nl_site() { return rtrim((string)(tfl_settings()['site_url'] ?? ''), '/'); }
function tfl_nl_unsub_url($email) { return tfl_nl_site() . '/api/forms.php?action=unsubscribe&e=' . rawurlencode($email) . '&t=' . tfl_unsub_token($email); }
function tfl_nl_subject($cfg, $month) {
    $dt = DateTime::createFromFormat('!Y-m', $month);
    return tfl_oneline(str_replace(['{month}', '{year}'], [$dt ? $dt->format('F') : '', $dt ? $dt->format('Y') : ''], $cfg['subject']), 200);
}
/** @return array [subject, html, text] for one recipient. Article content is used exactly as published (title, excerpt, date, category). */
function tfl_nl_compose($month, $cfg, $articles, $unsubUrl) {
    $base = tfl_nl_site(); $subject = tfl_nl_subject($cfg, $month);
    $list = array_values(array_filter($articles, function ($a) { return $a['included']; }));
    $intro = trim($cfg['intro']); $footer = trim($cfg['footer']); $items = ''; $txt = '';
    foreach ($list as $a) {
        $u = $base . '/insights/' . $a['slug'] . '/'; $meta = fmt_date($a['date']) . ($a['category'] !== '' ? ' · ' . $a['category'] : '');
        $items .= '<tr><td style="padding:22px 0;border-top:1px solid #E3E8F2"><div style="font-size:12px;color:#6B7280;letter-spacing:.04em;text-transform:uppercase">' . e($meta) . '</div>'
            . '<h2 style="margin:6px 0 8px;font-size:19px;line-height:1.35"><a href="' . e($u) . '" style="color:#1D1A4E;text-decoration:none">' . e($a['title']) . '</a></h2>'
            . '<p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#3B3F4A">' . e($a['excerpt']) . '</p>'
            . '<a href="' . e($u) . '" style="font-size:14px;font-weight:700;color:#1E4EC4;text-decoration:none">Read the article &rarr;</a></td></tr>';
        $txt .= $a['title'] . "\n" . $meta . "\n" . $a['excerpt'] . "\n" . $u . "\n\n";
    }
    $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/><title>' . e($subject) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#F4F6FB;font-family:Arial,Helvetica,sans-serif;color:#1D1A4E"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F4F6FB"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#FFFFFF;border-radius:12px"><tr><td style="padding:28px 32px 8px">'
        . '<div style="font-size:22px;font-weight:800;color:#1D1A4E">The Final Leap</div>'
        . ($intro !== '' ? '<p style="margin:16px 0 0;font-size:15px;line-height:1.65;color:#3B3F4A">' . nl2br(e($intro)) . '</p>' : '') . '</td></tr>'
        . '<tr><td style="padding:8px 32px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $items . '</table></td></tr>'
        . '<tr><td style="padding:20px 32px 28px;border-top:1px solid #E3E8F2;font-size:12px;line-height:1.6;color:#6B7280">' . ($footer !== '' ? nl2br(e($footer)) . '<br/><br/>' : '')
        . '<a href="' . e($unsubUrl) . '" style="color:#6B7280">Unsubscribe</a> &middot; <a href="' . e($base . '/') . '" style="color:#6B7280">thefinalleap.top</a></td></tr></table></td></tr></table></body></html>';
    $text = ($intro !== '' ? $intro . "\n\n" : '') . $txt . ($footer !== '' ? $footer . "\n\n" : '') . 'Unsubscribe: ' . $unsubUrl . "\n";
    return [$subject, $html, $text];
}
function tfl_nl_message($month, $cfg, $articles, $email) {
    $u = tfl_nl_unsub_url($email); [$subject, $html, $text] = tfl_nl_compose($month, $cfg, $articles, $u);
    $o = ['to' => $email, 'subject' => $subject, 'html' => $html, 'text' => $text, 'from_name' => $cfg['from_name'],
        'headers' => ['List-Unsubscribe' => '<' . $u . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click', 'Precedence' => 'bulk']];
    if ($cfg['reply_to'] !== '') $o['reply_to'] = $cfg['reply_to'];
    return $o;
}
function tfl_nl_preview($month) {
    $cfg = tfl_nl_config(); $arts = tfl_nl_articles($month, $cfg);
    [$subject, $html, $text] = tfl_nl_compose($month, $cfg, $arts, tfl_nl_site() . '/api/forms.php?action=unsubscribe');
    return ['subject' => $subject, 'html' => $html, 'text' => $text, 'articles' => count(array_filter($arts, function ($a) { return $a['included']; })), 'site_url_set' => tfl_nl_site() !== ''];
}
function tfl_nl_send_test($to, $month) {
    $to = tfl_valid_email($to); if ($to === '') return ['ok' => false, 'error' => 'Enter a valid email address'];
    if (tfl_nl_site() === '') return ['ok' => false, 'error' => 'Set the public site URL in Settings first'];
    $cfg = tfl_nl_config(); $arts = tfl_nl_articles($month, $cfg); $o = tfl_nl_message($month, $cfg, $arts, $to); $o['subject'] = '[TEST] ' . $o['subject'];
    return tfl_send_mail($o);
}

/* ---------------------------------------------------------------- sending */
function tfl_nl_sentlog($month) { return TFL_DATA . '/newsletter_sent/' . $month . '.txt'; }
function tfl_nl_sent_set($month) { $f = tfl_nl_sentlog($month); return is_file($f) ? array_flip(array_filter(array_map('trim', file($f)))) : []; }

/**
 * Send (or resume) the digest for $month. $limit = max recipients in this call (0 = all, for cron/CLI).
 * Returns ['status' => sent|partial|failed|skipped|already_sent|in_progress|busy|disabled|error, 'sent' => n, 'remaining' => n, ...]
 */
function tfl_nl_send_month($month, $trigger = 'admin', $limit = 0) {
    if (!tfl_nl_month_valid($month)) return ['status' => 'error', 'message' => 'Invalid month'];
    if (tfl_nl_site() === '') return ['status' => 'error', 'message' => 'Set the public site URL in Settings first (links in the email need it).'];
    $c = tfl_mail_config(); if ($c['user'] === '' || $c['pass'] === '') return ['status' => 'error', 'message' => 'SMTP is not configured on the server (see the Email panel).'];
    if (!is_dir(TFL_DATA . '/newsletter_sent')) @mkdir(TFL_DATA . '/newsletter_sent', 0700, true);
    $lock = fopen(TFL_DATA . '/newsletter.send.lock', 'c'); if (!$lock) return ['status' => 'error', 'message' => 'Cannot create the send lock'];
    if (!flock($lock, LOCK_EX | LOCK_NB)) { fclose($lock); return ['status' => 'busy', 'message' => 'A send is already running'];}
    try {
        $cfg = tfl_nl_config();
        $rec = tfl_nl_history_update($month, function ($r) { return null; });                       // read only
        if ($rec && in_array($rec['status'], ['sent', 'skipped'], true)) return ['status' => 'already_sent', 'message' => 'This month has already been sent.', 'sent' => (int)$rec['sent']];
        $arts = tfl_nl_articles($month, $cfg);
        $slugs = $rec['articles'] ?? null;                                                          // a resumed run keeps the same article set
        if ($slugs === null) $slugs = array_values(array_map(function ($a) { return $a['slug']; }, array_filter($arts, function ($a) { return $a['included']; })));
        foreach ($arts as &$a) $a['included'] = in_array($a['slug'], $slugs, true); unset($a);
        $subs = array_values(array_filter(tfl_subs_read(), function ($s) { return $s['status'] === 'active'; }));
        if (!$subs) return ['status' => 'skipped', 'message' => 'There are no active subscribers yet, so nothing was sent.', 'sent' => 0];
        if (!$slugs) {
            tfl_nl_history_update($month, function ($r) use ($month, $trigger, $subs) { return ['id' => bin2hex(random_bytes(6)), 'month' => $month, 'status' => 'skipped', 'trigger' => $trigger, 'started_at' => gmdate('c'), 'finished_at' => gmdate('c'), 'total' => count($subs), 'sent' => 0, 'failed' => 0, 'articles' => [], 'subject' => '', 'note' => 'No published articles for this month']; });
            return ['status' => 'skipped', 'message' => 'No published articles for this month, so nothing was sent.', 'sent' => 0];
        }
        $sentSet = tfl_nl_sent_set($month);
        $queue = array_values(array_filter($subs, function ($s) use ($sentSet) { return !isset($sentSet[strtolower($s['email'])]); }));
        $subject = tfl_nl_subject($cfg, $month);
        tfl_nl_history_update($month, function ($r) use ($month, $trigger, $slugs, $subs, $subject) {
            $base = $r ?: ['id' => bin2hex(random_bytes(6)), 'month' => $month, 'started_at' => gmdate('c'), 'sent' => 0, 'failed' => 0];
            return ['status' => 'sending', 'trigger' => $r['trigger'] ?? $trigger, 'articles' => $slugs, 'subject' => $subject, 'total' => max((int)($r['total'] ?? 0), count($subs)), 'finished_at' => null, 'updated_at' => gmdate('c')] + $base;
        });
        $mailer = tfl_mailer(true); $sent = 0; $failed = 0; $n = 0; $lastErr = '';
        foreach ($queue as $s) {
            if ($limit > 0 && $n >= $limit) break;
            $n++;
            try { tfl_mail_prepare($mailer, tfl_nl_message($month, $cfg, $arts, $s['email'])); $mailer->send(); $sent++; @file_put_contents(tfl_nl_sentlog($month), strtolower($s['email']) . "\n", FILE_APPEND | LOCK_EX); @chmod(tfl_nl_sentlog($month), 0600); }
            catch (\Throwable $e) { $failed++; $lastErr = tfl_oneline(str_replace(array_filter([$c['pass']]), '***', $mailer->ErrorInfo ?: $e->getMessage()), 200); error_log('[TFL newsletter] send failed for one recipient: ' . $lastErr); try { $mailer->smtpClose(); } catch (\Throwable $x) {} }
            usleep(120000);
        }
        try { $mailer->smtpClose(); } catch (\Throwable $x) {}
        $setNow = tfl_nl_sent_set($month); $delivered = count($setNow);
        $remaining = count(array_filter($subs, function ($s) use ($setNow) { return !isset($setNow[strtolower($s['email'])]); }));
        if ($remaining === 0) $final = 'sent';
        elseif ($failed > 0) $final = $delivered > 0 ? 'partial' : 'failed';
        else $final = 'in_progress';                                   // batch limit reached, more to send
        tfl_nl_history_update($month, function ($r) use ($final, $delivered, $failed, $lastErr) {
            $r['status'] = $final === 'in_progress' ? 'sending' : $final; $r['sent'] = $delivered; $r['failed'] = $failed; $r['updated_at'] = gmdate('c');
            if ($final !== 'in_progress') $r['finished_at'] = gmdate('c'); if ($lastErr !== '') $r['last_error'] = $lastErr; return $r;
        });
        return ['status' => $final, 'sent' => $delivered, 'failed' => $failed, 'remaining' => $remaining, 'batch' => $sent];
    } finally { flock($lock, LOCK_UN); fclose($lock); }
}

/** Entry point for cron (daily or hourly). Sends the current month's digest once, when the configured day/hour has arrived. */
function tfl_nl_cron() {
    $cfg = tfl_nl_config(); if (!$cfg['enabled']) return ['status' => 'disabled'];
    $now = new DateTimeImmutable('now'); $month = $now->format('Y-m'); $last = (int)$now->format('t');
    $day = $cfg['schedule_day'] === 0 ? $last : min($cfg['schedule_day'], $last);
    $due = (int)$now->format('j') > $day || ((int)$now->format('j') === $day && (int)$now->format('G') >= $cfg['schedule_hour']);
    if (!$due) return ['status' => 'not_due', 'month' => $month, 'day' => $day];
    return tfl_nl_send_month($month, 'cron', 0) + ['month' => $month];
}

/** Human-readable next scheduled send (server time), based on the config and whether this month was already sent. */
function tfl_nl_next_run($cfg = null) {
    $cfg = $cfg ?: tfl_nl_config(); $now = new DateTimeImmutable('now');
    foreach ([0, 1] as $add) {
        $d = $now->modify('first day of this month')->modify("+$add month"); $month = $d->format('Y-m'); $last = (int)$d->format('t');
        $day = $cfg['schedule_day'] === 0 ? $last : min($cfg['schedule_day'], $last);
        $when = $d->setDate((int)$d->format('Y'), (int)$d->format('n'), $day)->setTime($cfg['schedule_hour'], 0);
        $done = false; foreach (tfl_nl_history() as $h) if (($h['month'] ?? '') === $month && in_array($h['status'], ['sent', 'skipped'], true)) $done = true;
        if (!$done && ($when > $now || $add === 0)) return ['month' => $month, 'at' => $when->format('Y-m-d H:i'), 'overdue' => $when <= $now];
    }
    return ['month' => '', 'at' => '', 'overdue' => false];
}
function tfl_subs_counts() { $a = 0; $u = 0; foreach (tfl_subs_read() as $s) { if ($s['status'] === 'active') $a++; else $u++; } return ['active' => $a, 'unsubscribed' => $u, 'total' => $a + $u]; }
