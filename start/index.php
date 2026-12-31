<?php
/**
 * thefinalleap.top/start — student landing page.
 * One file, no database, no JavaScript, no external fonts or scripts.
 * Weekly content lives in content.php. Sign-ups are saved to data/subscribers.csv.
 */
declare(strict_types=1);

$C   = require __DIR__ . '/content.php';
$tz  = new DateTimeZone('Asia/Kolkata');
$now = new DateTimeImmutable('now', $tz);
$dataDir = __DIR__ . '/data';

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Where the visitor came from: ?src=ig | yt | dm | li (kept short and safe). */
function source(): string {
    $raw = $_POST['src'] ?? $_GET['src'] ?? $_GET['utm_source'] ?? '';
    return substr(preg_replace('/[^a-z0-9_-]/i', '', (string)$raw), 0, 24);
}

// ── Block 1 form handler (POST → save → redirect, so refresh never re-submits) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email   = strtolower(trim((string)($_POST['email'] ?? '')));
    $isBot   = ($_POST['website'] ?? '') !== ''                       // honeypot field humans never see
            || (time() - (int)($_POST['t'] ?? 0)) < 2;                // submitted faster than a human can type
    $status  = 'error';

    if ($isBot) {
        $status = 'sent';                                             // pretend success, store nothing
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 254) {
        if (!is_dir($dataDir)) { @mkdir($dataDir, 0750, true); }
        $file = $dataDir . '/subscribers.csv';
        $fh   = @fopen($file, 'c+');
        if ($fh && flock($fh, LOCK_EX)) {
            $known = false;
            while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
                if (($row[1] ?? '') === $email) { $known = true; break; }
            }
            if (!$known) {
                fseek($fh, 0, SEEK_END);
                fputcsv($fh, [$now->format('c'), $email, source()], ',', '"', '\\');
            }
            flock($fh, LOCK_UN);
            fclose($fh);
            $status = 'sent';

            if (!$known && !empty($C['send_email'])) {
                $body = "Hi,\n\nHere is your free 90-day AI engineer roadmap:\n{$C['roadmap_url']}\n\n"
                      . "Free live classes every Saturday and Sunday, 7:00-8:30 pm IST:\n{$C['youtube_url']}\n\n"
                      . "New free courses every Friday: https://thefinalleap.top/start\n\n— The Final Leap\n";
                $headers = "From: {$C['mail_from']}\r\nContent-Type: text/plain; charset=UTF-8\r\n";
                @mail($email, 'Your free 90-day AI engineer roadmap', $body, $headers);
            }
        }
    }
    $q = ['roadmap' => $status];
    if (source() !== '') { $q['src'] = source(); }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($q) . '#roadmap', true, 303);
    exit;
}

// ── Block 2: next live session (Sat/Sun 19:00–20:30 IST) ──
$next = null; $isLive = false;
for ($i = 0; $i < 8 && !$next; $i++) {
    $day = $now->modify("+$i day");
    if ((int)$day->format('N') < 6) { continue; }               // 6 = Sat, 7 = Sun
    $start = $day->setTime(19, 0);
    $end   = $day->setTime(20, 30);
    if ($now < $end) { $next = $start; $isLive = $now >= $start; }
}
$nextTitle = $C['sessions'][$next->format('Y-m-d')] ?? 'Topic announced Friday';
$nextWhen  = $isLive ? 'Live now'
           : ($next->format('Y-m-d') === $now->format('Y-m-d') ? 'Today, 7:00 pm IST'
           : ($next->format('Y-m-d') === $now->modify('+1 day')->format('Y-m-d') ? 'Tomorrow, 7:00 pm IST'
           : $next->format('D j M') . ', 7:00 pm IST'));

// ── Block 3: sprint dates ──
$S = $C['sprint'];
$fmt = fn(string $d) => $d ? (new DateTimeImmutable($d, $tz))->format('j M Y') : '';
$sprintDates = ($S['starts'] && $S['ends']) ? $fmt($S['starts']) . ' – ' . $fmt($S['ends'])
             : ($S['starts'] ? 'Starts ' . $fmt($S['starts']) : 'Dates announced soon');

$roadmapStatus = $_GET['roadmap'] ?? '';
$src = source();
$ytSub = $C['youtube_url'] . '?sub_confirmation=1';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Become a job-ready AI engineer. Free. — The Final Leap</title>
<meta name="description" content="Free 90-day roadmap, free courses every Friday and free live classes every weekend for students and software engineers.">
<meta property="og:title" content="Become a job-ready AI engineer. Free.">
<meta property="og:description" content="Roadmaps, free courses and live classes for students and software engineers.">
<meta property="og:url" content="https://thefinalleap.top/start">
<meta property="og:type" content="website">
<meta name="theme-color" content="#1D1A4E">
<link rel="canonical" href="https://thefinalleap.top/start">
<link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Roboto+Flex:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
/* Shares the main site's design tokens (tailwind.config.js): primary #1E4EC4, heading #1D1A4E,
   secondary #ED9010, border #E5E7EB, ice #F5F8FE. Light theme only, like the main site. */
:root{--bg:#FFFFFF;--ice:#F5F8FE;--card:#fff;--ink:#1D1A4E;--body:#171c24;--muted:#616670;--line:#E5E7EB;--accent:#1E4EC4;--accent-d:#163CA0;--accent-ink:#fff;--gold:#ED9010;--ok:#0a7a4b;--err:#b42318;--yt:#e00000;--font-head:'Plus Jakarta Sans',Arial,sans-serif;--font-body:'Roboto Flex',system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
*{box-sizing:border-box}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--body);font:16px/1.55 var(--font-body)}
main,footer{max-width:34rem;margin:0 auto;padding:0 16px}
header{padding:32px 0 8px}
.brand{display:inline-flex;margin:0 0 16px}
.brand svg{height:40px;width:auto}
h1{font-family:var(--font-head);color:var(--ink);font-size:2rem;font-weight:800;line-height:1.15;margin:0 0 12px;letter-spacing:-.02em}
.sub{color:var(--muted);margin:0;font-size:1.05rem}
section{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:20px;margin:16px 0;box-shadow:0 4px 20px -2px rgba(29,26,78,.06)}
section:nth-of-type(even){background:var(--ice)}
h2{font-family:var(--font-head);color:var(--ink);font-size:1.2rem;font-weight:700;margin:0 0 4px;line-height:1.3}
.tag{display:inline-block;font-size:.72rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin-bottom:6px}
p{margin:8px 0}
.muted{color:var(--muted)}
label{display:block;font-weight:600;margin:14px 0 6px}
input[type=email]{width:100%;font:inherit;font-size:16px;padding:13px 14px;border:1px solid var(--line);border-radius:8px;background:#fff;color:var(--body)}
input[type=email]:focus{outline:2px solid var(--accent);outline-offset:1px}
.btn{display:block;width:100%;text-align:center;font:inherit;font-weight:600;padding:14px;border:0;border-radius:8px;background:var(--accent);color:var(--accent-ink);text-decoration:none;margin-top:10px;cursor:pointer;transition:background .15s}
.btn:hover{background:var(--accent-d)}
.btn:focus-visible{outline:3px solid var(--ink);outline-offset:2px}
.btn.yt{background:var(--yt)}
.btn.ghost{background:transparent;color:var(--accent);border:1.5px solid var(--accent)}
.hp{position:absolute;left:-9999px}
.note{border-radius:10px;padding:12px 14px;margin-top:12px;font-weight:600}
.note.ok{background:color-mix(in srgb,var(--ok) 12%,transparent);color:var(--ok)}
.note.err{background:color-mix(in srgb,var(--err) 12%,transparent);color:var(--err)}
.note a{color:inherit}
.next{border-top:1px solid var(--line);margin-top:14px;padding-top:12px}
.next b{display:block;font-size:1.05rem}
.live{color:var(--yt);font-weight:700}
ul{margin:8px 0;padding-left:20px}
li{margin:4px 0}
.honest{font-size:.92rem;border-left:3px solid var(--gold);padding:6px 0 6px 12px;margin-top:14px;color:var(--muted)}
.courses{list-style:none;padding:0;margin:8px 0 0}
.courses li{margin:0;border-top:1px solid var(--line)}
.courses li:first-child{border-top:0}
.courses a{display:block;padding:12px 0;color:var(--ink);text-decoration:none}
.courses a span{display:block;font-size:.88rem;color:var(--muted)}
.courses a:hover b{color:var(--accent)}
footer{padding:16px 16px 40px;text-align:center;color:var(--muted);font-size:.9rem}
footer nav{display:flex;flex-wrap:wrap;justify-content:center;gap:12px 24px;margin-bottom:10px}
footer a{color:var(--ink);font-weight:600}
</style>
<!--TFL:BAR-->
<script src="/shared/v1/bar.js" defer data-cta="off"></script>
<!--/TFL:BAR-->
</head>
<body>
<main>
  <header>
    <a class="brand" href="/" aria-label="The Final Leap — home"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 250 60" role="img" aria-label="The Final Leap — 10X Engineering &amp; AI"><g transform="translate(4,10)"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></g><text x="56" y="32" font-family="'Plus Jakarta Sans',Arial,sans-serif" font-weight="800" font-size="21" fill="#1D1A4E" letter-spacing="-0.5">The Final Leap</text><text x="57" y="46" font-family="'Roboto Flex',Arial,sans-serif" font-weight="600" font-size="9.5" fill="#ED9010" letter-spacing="1.3">10X ENGINEERING &amp; AI</text></svg></a>
    <h1>Become a job-ready AI engineer. Free.</h1>
    <p class="sub">Roadmaps, free courses and live classes for students and software engineers.</p>
  </header>

  <section id="roadmap">
    <span class="tag">Free · 90 days</span>
    <h2>Get the 90-day AI engineer roadmap</h2>
    <p class="muted">Week-by-week plan, delivered to your inbox.</p>
<?php if ($roadmapStatus === 'sent'): ?>
    <p class="note ok" role="status">Done — check your inbox. Want it right now? <a href="<?= h($C['roadmap_url']) ?>">Open the roadmap</a></p>
<?php else: ?>
    <form method="post" action="#roadmap">
      <label for="email">Your email</label>
      <input id="email" name="email" type="email" inputmode="email" autocomplete="email" placeholder="you@example.com" required>
      <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <input type="hidden" name="t" value="<?= time() ?>">
      <input type="hidden" name="src" value="<?= h($src) ?>">
      <button class="btn" type="submit">Send me the roadmap</button>
    </form>
  <?php if ($roadmapStatus === 'error'): ?>
    <p class="note err" role="alert">That email didn’t look right. Please check it and try again.</p>
  <?php endif; ?>
<?php endif; ?>
  </section>

  <section id="live">
    <span class="tag">Free · Live on YouTube</span>
    <h2>Free live classes</h2>
    <p>Every Saturday and Sunday, 7:00–8:30 pm IST on YouTube.</p>
    <div class="next">
      <span class="muted">Next session · <span class="<?= $isLive ? 'live' : '' ?>"><?= h($nextWhen) ?></span></span>
      <b><?= h($nextTitle) ?></b>
    </div>
    <a class="btn yt" href="<?= h($ytSub) ?>" rel="noopener">Subscribe on YouTube</a>
  </section>

  <section id="sprint">
    <span class="tag">Cohort</span>
    <h2>AI Job-Ready Sprint</h2>
    <p class="muted"><?= h($sprintDates) ?></p>
    <p><?= h($S['what']) ?></p>
<?php if (!empty($S['points'])): ?>
    <ul>
<?php foreach ($S['points'] as $pt): ?>
      <li><?= h($pt) ?></li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
    <p class="honest">Honest note: the projects are learning experiences. They are not a job or a guaranteed internship.</p>
<?php if ($S['signup_url']): ?>
    <a class="btn" href="<?= h($S['signup_url']) ?>" rel="noopener">Sign up for the Sprint</a>
<?php else: ?>
    <p class="muted"><b>Sign-ups open soon.</b> Get the roadmap above and you’ll hear first.</p>
<?php endif; ?>
  </section>

  <section id="courses">
    <span class="tag">Free Leap Friday · Updated <?= h((new DateTimeImmutable($C['courses']['updated'], $tz))->format('j M')) ?></span>
    <h2>This week’s free courses</h2>
    <p class="muted">A fresh list every Friday.</p>
    <ul class="courses">
<?php foreach ($C['courses']['items'] as $c): ?>
      <li><a href="<?= h($c['url']) ?>" rel="noopener"><b><?= h($c['title']) ?></b><span><?= h($c['by']) ?></span></a></li>
<?php endforeach; ?>
    </ul>
  </section>
</main>

<footer>
  <nav>
    <a href="<?= h($C['instagram_url']) ?>" rel="noopener">Instagram</a>
    <a href="<?= h($C['youtube_url']) ?>" rel="noopener">YouTube</a>
    <a href="/free/">Free Courses</a>
    <a href="/training/">Training</a>
  </nav>
  <p>© <?= $now->format('Y') ?> The Final Leap · <a href="/">thefinalleap.top</a></p>
</footer>
</body>
</html>
