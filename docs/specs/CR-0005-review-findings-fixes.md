# CR-0005 — Fix the site findings from the consulting-kit review (2026-11-27)

**Status:** DONE (built and verified locally; deploy pending). Next free CR number: CR-0006.
**Source:** "The Final Leap — Consulting Delivery Kit: Document Inventory", Part B (12 findings) and its citation verification log.

## Acceptance criteria and what was done

| # | Finding | Change | Files |
|---|---|---|---|
| 1 | `/training/` and `/about-us/` served WordPress theme boilerplate on the live server, but the generated pages in the code are correct. So the server has stray files that win over `index.html`. | `.htaccess`: `DirectoryIndex index.html index.php` (was `index.php index.html`). No folder in this site has both files, so `/start/` and `/free/` (index.php only) are unaffected. **Also delete any stray `index.php` / WordPress files in `training/` and `about-us/` on the server** (see Deploy). | `.htaccess` |
| 2 | `/contact/` returned an error once | Re-check showed it loads; no code change. Test the booking form after deploy. | — |
| 3 | McKinsey 2025 figures (39%) | Updated to the 2026 edition: 37% attribute some EBIT impact; ~6% high performers. URL now `/our-insights/the-state-of-ai`. | `pages.json` (home + consulting evidence) |
| 4 | 211-million-line study unnamed | Named: GitClear, AI Copilot Code Quality (2025). The "roughly doubling" wording was replaced by what the report states (churn and copy-paste rising, refactoring falling). | `pages.json` (home checklist) |
| 5 | DORA reports named without a location | Captions now give `dora.dev/insights/balancing-ai-tensions` and `dora.dev/roi-ai-report`. The unsourced "independent stress-testing" sentence was removed. | `pages.json` (home diagrams) |
| 6 | 4,800-developer / 9.4× study unnamed | Replaced with three linked randomised trials (Peng 2023, Paradis 2025, METR 2025). Excerpt rewritten. | `posts.json` (10x-engineer-data) |
| 7 | Course figures without basis (−60%, −55%, +450%, 3.4×) | Training hero stats now show durations and the metric each cohort is measured on. Course "DORA focus" now names the metric with no number. The 10x key outcome "Tripled throughput" became a before/after report. Matrix header renamed "DORA impact" → "DORA focus". | `pages.json` (training hero), `courses.json`, `cms/sections.php` |
| 8 | +608/−85/−82/−87 labelled inconsistently | Labelled "Illustrative composite" everywhere: consulting figure (eyebrow was "Field Proof"), case-studies figure (eyebrow was "Benchmark"), and the Track 02 outcome notes. | `pages.json`, `services.json` |
| 9 | ~90% / ~6% without sources; mis-attributed | Corrected to what the sources say: 90% of technology professionals use AI at work (DORA 2025); ~6% of organisations are AI high performers (McKinsey 2026). Sources added on home, about, consulting and Track 01. | `pages.json`, `services.json` |
| 10 | Legal page lacked retention, DPA, breach, transfer and DPDP terms | Privacy section rewritten: data collected (including CVs), no AI training use, retention periods, rights with a 30-day reply, grievance contact and Data Protection Board, breach notice, cross-border processing, processors. Terms now mention a DPA and define "illustrative". Compliance now states alignment is not certification and names NIST AI RMF, ISO/IEC 42001, EU AI Act, RBI FREE-AI, SR 26-2, DPDP and GDPR. | `pages.json` (legal) |
| 11 | No current model-risk/regulator references | Regulated-organisations FAQ and the legal Compliance section name NIST AI RMF, ISO/IEC 42001, RBI FREE-AI, SR 26-2 and EU AI Act. | `pages.json` |
| 12 | Interns could touch client data | All six internship postings gain a "Confidentiality first" offer line: NDA/IP agreement, and no client data or systems. | `jobs.json` |

## Owner decisions needed before deploy
- **Retention periods** (24 months for enquiries, 12 months for applications) and the **30-day reply** are proposed defaults. Change them in `/admin → Pages → Legal` if they differ from practice.
- Have a lawyer confirm the privacy text against DPDP Rules phase dates (14 Nov 2026, 14 May 2027) and GDPR.

## Rules respected
G1 (no hand-edited HTML; all copy via `cms/content/*.json`, then `php cms/build.php`), G2 (build logged no skipped items), G3 (re-encoded files round-trip byte-identically; `services.json`, which is 2-space indented, was edited as text only), G4 (0 private-subdomain hits), G8 (no subdomain app touched), G11 (`shared/` unchanged: `"shared":0`).

## Verification
- `php cms/build.php` → `{"pages":10,"posts":7,"jobs":2,"cases":3,"courses":4,"services":2,"testimonials":8,"files":31,"shared":0}` (same counts as before).
- `php -l cms/sections.php` clean.
- Diff against a build of the untouched zip: only the 17 generated pages listed in the deploy zip changed, plus `.htaccess`, `cms/sections.php` and five content files.
- Grep of public output for `9.4x`, `4,800`, `state-of-ai-2025`, `Lead Time: -60`, `+450%`, `Engineering ROI: 3.4`, `Field Proof`, `DORA impact` → 0 hits.

## Deploy (cPanel)
1. Back up the current `public_html` (cPanel → File Manager → Compress, or Backup Wizard).
2. Upload `thefinalleap-CR-0005-changed-files.zip` to the folder that contains `public_html` and extract it, overwriting. It contains only the changed files, under `public_html/`, and never touches `cms/data/`.
3. In `public_html/training/` and `public_html/about-us/`, delete anything other than `index.html` and the course sub-folders (for example a stray `index.php`, `wp-*` files or `.htaccess`). Also check the server's root for leftover WordPress files (`wp-config.php`, `wp-content/`) and remove them if WordPress is not in use.
4. Clear any server or CDN cache (cPanel LiteSpeed/Cloudflare "Purge everything").
5. Optional: log in to `/admin` and save any item; the server rebuilds every page from the new content.
6. Check in a private window: `/`, `/training/`, `/about-us/`, `/consulting/`, `/legal/#privacy`, `/insights/10x-engineer-data/`, `/contact/` (send one test enquiry).
