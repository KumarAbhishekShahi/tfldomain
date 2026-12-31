<?php
/* One-time, idempotent data upgrade (runs at the start of tfl_build_all, gated by cms/data/version.json).
 * It only touches METADATA and the Training page signup block, and backs up cms/content first:
 *   - Settings: public site URL (needed for canonical links, sitemap, structured data) and the default social-share image, only if empty
 *   - SEO titles for pages / long headlines (seo_title is used for <title> only; the visible page is unchanged)
 *   - Page meta descriptions, replaced ONLY when the stored text still equals the original wording (anything you edited is left alone)
 *   - Training page: adds the same "Subscribe" block that Insights has (a requested feature)
 * Nothing in page copy, articles, case studies, services or testimonials is modified. */
const TFL_DATA_VERSION = 2;

function tfl_upgrade() {
    $vf = TFL_DATA . '/version.json'; $v = tfl_read_json($vf, []);
    if ((int)($v['data'] ?? 0) >= TFL_DATA_VERSION) return;
    try {
        $bk = TFL_DATA . '/backup-before-v' . TFL_DATA_VERSION . '-' . date('Ymd-His');
        if (!is_dir($bk)) @mkdir($bk, 0775, true);
        foreach (glob(TFL_CONTENT . '/*.json') ?: [] as $f) @copy($f, $bk . '/' . basename($f));

        // ---- settings
        $sf = TFL_CONTENT . '/site.json'; $st = tfl_read_json($sf, []);
        if (empty($st['site_url'])) $st['site_url'] = 'https://thefinalleap.top';
        if (empty($st['og_image']) && is_file(TFL_ROOT . '/assets/img/og-default.jpg')) $st['og_image'] = 'assets/img/og-default.jpg';
        tfl_write_json($sf, $st);

        // ---- pages: SEO title (if empty), description (only if still original), Training signup block
        $seo = [
            'home' => ['AI Adoption Consulting & Engineering Training | The Final Leap', 'AI adoption consulting and engineering training that turns AI into measurable delivery.', 'AI adoption consulting and engineering training that turns AI spend into measurable delivery outcomes, measured with DORA metrics and led by practitioners.'],
            'about-us' => ['About The Final Leap | Practitioner-Led AI Engineering Firm', 'Practitioner-led enterprise AI consulting and engineering excellence.', 'Meet The Final Leap: a practitioner-led firm delivering enterprise AI adoption consulting and engineering excellence programs with measurable outcomes.'],
            'consulting' => ['AI Adoption & Engineering Excellence Consulting | The Final Leap', 'AI adoption and engineering excellence consulting.', 'AI adoption and value consulting plus engineering excellence consulting, built to show AI tooling investment in delivery metrics, not just usage dashboards.'],
            'training' => ['Hands-On AI Engineering Training Programs | The Final Leap', 'FDE Launchpad, AI Specialist, 10x Engineer and Leadership tracks.', 'Four hands-on engineering training tracks: FDE Launchpad, AI Specialist, 10x Engineer and Leadership, delivered as cohorts tailored to your stack.'],
            'contact' => ['Contact & Book a Discovery Call | The Final Leap', 'Book a discovery call with a senior practitioner.', "Book a discovery call with a senior practitioner at The Final Leap and tell us about your team's AI adoption and engineering challenges."],
            'legal' => ['Legal, Privacy & Terms | The Final Leap', 'Privacy, terms, security and compliance.', 'Privacy policy, terms of service, security and compliance information for The Final Leap.'],
            'methodology' => ['How We Measure AI Value in Engineering | The Final Leap', 'How we measure AI value in engineering: baseline, instrument, change, measure.', 'How we measure AI value in engineering: baseline, instrument, change, measure, using DORA metrics to separate AI usage from AI value.'],
            'insights' => ['Insights & Blog on AI Adoption and DORA Metrics | The Final Leap', 'Practitioner-authored articles on AI adoption, DORA metrics and engineering excellence.', 'Practitioner-authored articles on AI adoption, DORA metrics and engineering excellence from the team at The Final Leap.'],
            'careers' => ['Careers: Open Roles at The Final Leap', null, null],
            'case-studies' => ['Case Studies: Measurable AI Adoption Outcomes | The Final Leap', 'Client proof: measurable outcomes from AI adoption programs.', 'Client case studies showing measurable outcomes from AI adoption programs, from regulated fintech to cloud infrastructure and B2B SaaS.'],
        ];
        $pf = TFL_CONTENT . '/pages.json'; $pages = tfl_read_json($pf, []);
        foreach ($pages as &$p) {
            $slug = $p['slug'] ?? '';
            if (isset($seo[$slug])) {
                if (empty($p['seo_title'])) $p['seo_title'] = $seo[$slug][0];
                if ($seo[$slug][1] !== null && trim((string)($p['description'] ?? '')) === $seo[$slug][1]) $p['description'] = $seo[$slug][2];
            }
            if ($slug === 'training') {
                $has = false; foreach ($p['sections'] ?? [] as $s) if (($s['type'] ?? '') === 'newsletter') $has = true;
                if (!$has) {
                    $block = ['type' => 'newsletter', 'title' => 'Executive Engineering Briefing', 'text' => 'Monthly field telemetry, benchmarks and architectural post-mortems. No sponsored content.', 'anchor' => 'subscribe'];
                    $secs = $p['sections'] ?? []; $at = count($secs);
                    for ($i = count($secs) - 1; $i >= 0; $i--) if (($secs[$i]['type'] ?? '') === 'cta') { $at = $i; break; }
                    array_splice($secs, $at, 0, [$block]); $p['sections'] = $secs;
                }
            }
        }
        unset($p); tfl_write_json($pf, $pages);

        // ---- long headlines: a shorter <title> only (the visible headline is unchanged)
        $short = ['posts' => ['ai-skills-gap' => 'The AI Skills Gap: What Engineering Leaders Should Train For | The Final Leap', '10x-engineer-data' => "10x Engineer Isn't a Myth: Data on AI-Augmented Productivity"],
                  'cases' => ['fintech-regulated-pr-velocity' => 'Mid-Size Global Fintech: Accelerating Regulated PR Velocity', 'saas-legacy-code-grounded-rag' => 'Enterprise B2B SaaS: Legacy Code Bottlenecks via Grounded RAG', 'cloud-infrastructure-agentic-soc2' => 'Tier-1 Cloud Infrastructure: Scaling Agentic Execution']];
        $short['posts']['ai-skills-gap'] = 'The AI Skills Gap: What Engineering Leaders Should Train For';
        foreach ($short as $coll => $map) {
            $f = TFL_CONTENT . "/$coll.json"; $items = tfl_read_json($f, []); $ch = false;
            foreach ($items as &$it) if (isset($map[$it['slug'] ?? '']) && empty($it['seo_title'])) { $it['seo_title'] = $map[$it['slug']]; $ch = true; }
            unset($it); if ($ch) tfl_write_json($f, $items);
        }
        tfl_write_json($vf, ['data' => TFL_DATA_VERSION, 'upgraded_at' => gmdate('c'), 'backup' => basename($bk)]);
        @chmod($vf, 0640);
    } catch (\Throwable $e) {
        error_log('[TFL upgrade] failed: ' . $e->getMessage());
    }
}
