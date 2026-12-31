<?php
// Place in public_html/free/index.php  ->  https://thefinalleap.top/free
// Every sub-folder inside /free is listed automatically as a course card.
// To customise a course, add an entry below (key = exact folder name). Optional.
$meta = [
  'Math for AI'        => ['title' => 'Math for AI', 'icon' => '∑', 'desc' => 'Build the mathematical foundations behind machine learning and AI: the essentials, without the fluff.'],
  'GenAISystemDesign'  => ['title' => 'GenAI System Design', 'icon' => '⚙', 'desc' => 'Learn how to design scalable, production-grade generative AI systems, step by step.'],
  'HowGenAIWorks'      => ['title' => 'How Generative AI Really Works', 'icon' => '✦', 'desc' => 'The 8 research papers behind ChatGPT, Claude and Gemini — Word2Vec to RLHF — in plain English, with 20+ interactive labs.'],
];
$hidden = ['cgi-bin', 'assets', 'images', 'img', 'css', 'js', 'node_modules', 'vendor', 'tmp'];

$courses = [];
foreach (scandir(__DIR__) as $d) {
  if ($d[0] === '.' || $d[0] === '_' || !is_dir(__DIR__.'/'.$d) || in_array(strtolower($d), $hidden, true)) continue;
  $pretty = preg_replace('/(?<=[a-z])(?=[A-Z])|(?<=[A-Z])(?=[A-Z][a-z])/', ' ', str_replace(['-', '_'], ' ', $d));
  $m = $meta[$d] ?? [];
  $courses[] = [
    'title' => $m['title'] ?? $pretty,
    'icon'  => $m['icon']  ?? '★',
    'desc'  => $m['desc']  ?? 'Free course: open to start learning.',
    'url'   => '/free/'.rawurlencode($d).'/',
  ];
}
usort($courses, fn($a, $b) => strcasecmp($a['title'], $b['title']));
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Free Courses – The Final Leap</title>
<meta name="description" content="Free AI courses from The Final Leap: Math for AI, GenAI System Design, How Generative AI Really Works, and more.">
<meta name="theme-color" content="#1D1A4E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Roboto+Flex:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=block">
<!--TFL:HEAD-->
<link rel="stylesheet" href="/shared/v1/chrome.css">
<!--/TFL:HEAD-->
<style>
:root{
  color-scheme:light;
  --primary:#1E4EC4; --primary-hover:#163CA0; --gold:#ED9010;
  --heading:#1D1A4E; --muted:#616670; --border:#E5E7EB; --ice:#F5F8FE;
  --foot-text:#C4C5D6; --foot-gold:#FCD576;
  --white:#fff;
}
*{box-sizing:border-box}
body{margin:0;background:#fff;color:#3B3F4A;font-family:"Plus Jakarta Sans",ui-sans-serif,system-ui,-apple-system,"Segoe UI",Arial,sans-serif;font-size:16px;line-height:1.6;-webkit-font-smoothing:antialiased}
a{color:var(--primary);text-decoration:none}
a:hover{text-decoration:underline}
h1,h2{font-family:"Plus Jakarta Sans",system-ui,sans-serif;color:var(--heading);letter-spacing:-.015em;line-height:1.2;margin:0}
.ms{font-family:"Material Symbols Outlined";font-weight:normal;font-style:normal;line-height:1;vertical-align:-.18em;-webkit-font-feature-settings:'liga'}
.wrap{width:100%;max-width:1280px;margin:0 auto;padding:0 max(24px,env(safe-area-inset-right,0px)) 0 max(24px,env(safe-area-inset-left,0px))}
.skip{position:absolute;left:-9999px}
.skip:focus{left:12px;top:10px;z-index:99;background:#fff;padding:10px 14px;border-radius:4px;border:2px solid var(--primary)}
/* ---------- Site chrome: header (mirrors cms/chrome.php) ---------- */
.read-bar{height:3px;background:var(--border)}
.read-bar span{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--primary),var(--gold));transition:width .12s linear}

/* ---------- Buttons (site scale: 4px radius, 14px/600) ---------- */
.btn{display:inline-flex;align-items:center;gap:7px;border-radius:4px;border:1px solid transparent;font-family:"Plus Jakarta Sans",system-ui,sans-serif;font-weight:600;font-size:14px;padding:10px 20px;cursor:pointer;transition:.15s ease;text-decoration:none;line-height:1.2}
.btn:hover{text-decoration:none}
.btn-primary{background:var(--primary);color:#fff}
.btn-primary:hover{background:var(--primary-hover);color:#fff}
.btn-ghost{background:var(--white);color:var(--heading);border-color:var(--border)}
.btn-ghost:hover{border-color:var(--primary);color:var(--primary)}
.btn-gold{background:var(--gold);color:#3b2302}
.btn-gold:hover{background:#d87f08;color:#3b2302}
.btn-sm{padding:7px 14px;font-size:13px}

/* ---------- Site chrome: footer (mirrors cms/chrome.php) ---------- */

/* ---------- page ---------- */
.hero{background:var(--ice);border-bottom:1px solid var(--border);padding:64px 0 56px;text-align:center}
.hero .eyebrow{font-family:"Roboto Flex",system-ui,sans-serif;font-size:12px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin:0 0 14px}
.hero h1{font-size:clamp(2rem,4.6vw,3rem);font-weight:800;margin-bottom:14px}
.hero p{max-width:40rem;margin:0 auto;color:var(--muted);font-size:17px;line-height:1.7}
.crumb{font-size:13px;color:var(--muted);font-family:"Roboto Flex",system-ui,sans-serif;padding:16px 0 0}
.crumb a{color:var(--muted)}
.crumb span[aria-current]{color:var(--heading);font-weight:600}
main{padding:48px 0 72px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(19rem,1fr));gap:24px}
.card{display:flex;flex-direction:column;background:#fff;border:1px solid var(--border);border-radius:8px;padding:28px;transition:border-color .18s,box-shadow .18s,transform .18s;color:inherit}
.card:hover,.card:focus-visible{border-color:var(--primary);box-shadow:0 14px 34px rgba(29,26,78,.10);transform:translateY(-3px);text-decoration:none}
.icon{width:52px;height:52px;border-radius:8px;display:grid;place-items:center;font-size:1.5rem;color:#fff;background:var(--primary);margin-bottom:18px}
.free{font-family:"Roboto Flex",system-ui,sans-serif;font-size:11px;font-weight:600;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin-bottom:8px}
.card h2{font-size:1.25rem;font-weight:700;margin-bottom:8px}
.card p{margin:0 0 22px;color:var(--muted);font-size:14.5px;line-height:1.65;flex:1}
.card .go{display:inline-flex;align-items:center;gap:6px;align-self:flex-start;background:var(--primary);color:#fff;font-size:14px;font-weight:600;padding:10px 20px;border-radius:4px}
.card:hover .go{background:var(--primary-hover)}
.empty{text-align:center;color:var(--muted);padding:3rem 0}
:focus-visible{outline:3px solid var(--primary);outline-offset:3px}
@media(prefers-reduced-motion:reduce){.card{transition:none}.card:hover{transform:none}}
</style>
</head>
<body>
<a class="skip" href="#courses">Skip to courses</a>
<!--TFL:HEADER-->
<header class="tfl-head">
  <div class="tfl-head-bar">
    <a class="tfl-logo" href="https://thefinalleap.top/" aria-label="The Final Leap — home"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 250 60" class="tfl-logo-svg" role="img" aria-label="The Final Leap — 10X Engineering &amp; AI"><g transform="translate(4,10)"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></g><text x="56" y="32" font-family="'Plus Jakarta Sans',Arial,sans-serif" font-weight="800" font-size="21" fill="#1D1A4E" letter-spacing="-0.5">The Final Leap</text><text x="57" y="46" font-family="'Roboto Flex',Arial,sans-serif" font-weight="600" font-size="9.5" fill="#ED9010" letter-spacing="1.3">10X ENGINEERING &amp; AI</text></svg></a>
    <nav class="tfl-nav" aria-label="Primary"><a href="https://thefinalleap.top/">Home</a><a href="https://thefinalleap.top/about-us/">About Us</a><a href="https://thefinalleap.top/consulting/">Consulting</a><a href="https://thefinalleap.top/training/">Training</a><a href="https://thefinalleap.top/case-studies/">Case Studies</a><a href="https://thefinalleap.top/insights/">Insights</a><a href="https://thefinalleap.top/careers/">Careers</a></nav>
    <div class="tfl-head-actions">
      <a class="tfl-cta tfl-cta-head" href="https://thefinalleap.top/contact/#booking-form">Book a Discovery Call</a>
      <button id="tflMenuBtn" type="button" class="tfl-iconbtn" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="tflDrawer"><span class="tfl-ms" id="tflMenuIcon" aria-hidden="true">menu</span></button>
    </div>
  </div>
  <div id="tflDrawer" class="tfl-drawer"><a href="https://thefinalleap.top/">Home</a><a href="https://thefinalleap.top/about-us/">About Us</a><a href="https://thefinalleap.top/consulting/">Consulting</a><a href="https://thefinalleap.top/training/">Training</a><a href="https://thefinalleap.top/case-studies/">Case Studies</a><a href="https://thefinalleap.top/insights/">Insights</a><a href="https://thefinalleap.top/careers/">Careers</a><a class="tfl-cta" href="https://thefinalleap.top/contact/#booking-form">Book a Discovery Call</a></div>
</header>
<!--/TFL:HEADER-->

<div class="wrap">
  <p class="crumb"><a href="/">Home</a> <span aria-hidden="true">&rsaquo;</span> <span aria-current="page">Free courses</span></p>
</div>

<section class="hero">
  <div class="wrap">
    <p class="eyebrow">100% free &middot; no sign-up</p>
    <h1>Free courses to start your AI journey</h1>
    <p>Self-paced, interactive and open to everyone. Pick a course and start learning today.</p>
  </div>
</section>

<main id="courses">
  <div class="wrap">
  <?php if (!$courses): ?>
    <p class="empty">New free courses are coming soon. Please check back!</p>
  <?php else: ?>
    <div class="grid" aria-label="Free courses">
    <?php foreach ($courses as $c): ?>
      <a class="card" href="<?= e($c['url']) ?>">
        <div class="icon" aria-hidden="true"><?= e($c['icon']) ?></div>
        <div class="free">Free course</div>
        <h2><?= e($c['title']) ?></h2>
        <p><?= e($c['desc']) ?></p>
        <span class="go">Start learning <span class="ms" aria-hidden="true">arrow_forward</span></span>
      </a>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
  </div>
</main>

<!--TFL:FOOTER-->
<footer class="tfl-foot">
  <div class="tfl-foot-inner">
    <div class="tfl-foot-grid">
      <div>
        <a class="tfl-foot-brand" href="https://thefinalleap.top/"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" class="tfl-foot-mark" aria-hidden="true"><rect width="40" height="40" rx="10" fill="#1E4EC4"/><path d="M12 28L20 18L28 24L34 14" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><polygon points="34,14 34,20 28,14" fill="#ED9010"/><circle cx="20" cy="18" r="2.5" fill="#ED9010"/><circle cx="28" cy="24" r="2.5" fill="#ED9010"/></svg><span>The Final Leap</span></a>
        <p class="tfl-foot-blurb">Precision enterprise consulting, forward-deployed engineering, and verifiable outcome delivery for global software teams.</p>
        <ul class="tfl-contact">
          <li><span class="tfl-ms" aria-hidden="true">mail</span><a href="mailto:support@thefinalleap.top">support@thefinalleap.top</a></li>
          <li><span class="tfl-ms" aria-hidden="true">call</span><a href="tel:+912035027964">+91 20 3502 7964</a></li>
          <li><span class="tfl-ms" aria-hidden="true">schedule</span><span>Mon–Sat, 9 AM – 7 PM IST</span></li>
        </ul>
        <a class="tfl-foot-call" href="https://thefinalleap.top/contact/#booking-form">Book a Discovery Call<span class="tfl-ms" aria-hidden="true">arrow_forward</span></a>
      </div>
      <div>
        <h4>Explore</h4>
        <ul>
          <li><a href="https://thefinalleap.top/about-us/">About Us</a></li>
          <li><a href="https://thefinalleap.top/consulting/">Consulting</a></li>
          <li><a href="https://thefinalleap.top/training/">Training</a></li>
          <li><a href="https://thefinalleap.top/case-studies/">Case Studies</a></li>
          <li><a href="https://thefinalleap.top/insights/">Insights</a></li>
          <li><a href="https://thefinalleap.top/start/">Start Free (Students)</a></li>
          <li><a href="https://thefinalleap.top/free/">Free Courses</a></li>
          <li><a href="https://thefinalleap.top/extensions/">Extensions</a></li>
          <li><a href="https://thefinalleap.top/careers/">Careers</a></li>
          <li><a href="https://thefinalleap.top/contact/">Contact</a></li>
        </ul>
      </div>
      <div>
        <h4>Programs</h4>
        <ul>
          <li><a href="https://thefinalleap.top/training/fde-launchpad/">FDE Launchpad</a></li>
          <li><a href="https://thefinalleap.top/training/ai-specialist/">AI Specialist</a></li>
          <li><a href="https://thefinalleap.top/training/10x-engineer/">10x Engineer</a></li>
          <li><a href="https://thefinalleap.top/training/leadership-track/">Leadership Track</a></li>
        </ul>
      </div>
      <div>
        <h4>Company</h4>
        <ul>
          <li><a href="https://thefinalleap.top/consulting/ai-adoption-value-consulting/">AI Adoption &amp; Value Consulting</a></li>
          <li><a href="https://thefinalleap.top/consulting/engineering-excellence-consulting/">Engineering Excellence Consulting</a></li>
          <li><a href="https://thefinalleap.top/methodology/">Our Methodology</a></li>
          <li><a href="https://thefinalleap.top/careers/#open-roles">Open Roles</a></li>
          <li><a href="https://thefinalleap.top/legal/#security">Security &amp; Compliance</a></li>
        </ul>
      </div>
    </div>
    <div class="tfl-offices">
      <span>Global Operational Presence</span>
      <div class="tfl-office-grid">
        <div class="tfl-office"><div class="tfl-office-head"><span class="tfl-ms" aria-hidden="true">location_on</span><span>India</span><span class="tag">HQ</span></div><p>RH 25, Phase 3, Manjri Greens, Manjri BK, Pune, MH, India – 412307</p></div>
        <div class="tfl-office"><div class="tfl-office-head"><span class="tfl-ms" aria-hidden="true">location_on</span><span>United States</span><span class="tag">AMER</span></div><p>100 Montgomery St, Suite 1800, San Francisco, CA 94104, USA</p></div>
        <div class="tfl-office"><div class="tfl-office-head"><span class="tfl-ms" aria-hidden="true">location_on</span><span>Germany</span><span class="tag">EMEA</span></div><p>Taunusanlage 8, 60329 Frankfurt am Main, Germany</p></div>
        <div class="tfl-office"><div class="tfl-office-head"><span class="tfl-ms" aria-hidden="true">location_on</span><span>New Zealand</span><span class="tag">APAC</span></div><p>188 Quay Street, Auckland CBD, Auckland 1010, New Zealand</p></div>
      </div>
    </div>
    <div class="tfl-foot-legal">
      <div>© <span data-year>2026</span> The Final Leap. All rights reserved.</div>
      <nav aria-label="Legal">
        <a href="https://thefinalleap.top/legal/#privacy">Privacy Policy</a>
        <a href="https://thefinalleap.top/legal/#terms">Terms of Service</a>
        <a href="https://thefinalleap.top/legal/#security">Security</a>
        <a href="https://thefinalleap.top/legal/#compliance">Compliance</a>
        <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer"><span class="tfl-ms" style="font-size:16px;color:inherit" aria-hidden="true">public</span> LinkedIn</a>
      </nav>
    </div>
  </div>
</footer>
<!--/TFL:FOOTER-->
<!--TFL:SCRIPTS-->
<script src="/shared/v1/chrome.js" defer></script>
<!--/TFL:SCRIPTS-->
</body>
</html>
