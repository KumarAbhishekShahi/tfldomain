# CR-0006 — Add the 10 LinkedIn AI articles to Insights (2026-11-27)

**Status:** DONE (built and verified locally; deploy pending). Builds on CR-0005. Next free CR number: CR-0007.
**Source:** `LinkedIn_AI_Articles.zip` (10 articles, 30 images 1600×900, README, feed posts).

## What changed

| Area | Change | Files |
|---|---|---|
| Content | 10 posts added (published 2026-11-27, author Kumar Abhishek Shahi, Co-Founder). Title = article H1; excerpt = its sub-heading; body = the article Markdown without the H1, sub-heading, cover line, `---` rules and hashtag line; hashtags became tags (max 6). Sources lines at the foot of each article are kept. | `cms/content/posts.json` |
| Featured | "88% of companies use AI. Only 6% are getting paid for it." is now the featured post. The `featured` flag on "Usage Isn't Value" was cleared so only one post is featured. | `cms/content/posts.json` |
| Images | 30 PNGs in `assets/img/` as `insights-<slug>-<name>.png` (passes `TFL_IMG_RE`). **Fix 2026-11-27:** first shipped in `assets/uploads/`, where they did not load on the live server; moved to `assets/img/`, the folder every other site image is served from. | `assets/img/insights-*.png` |
| Admin | **Category list** gains AI Value, AI Adoption, AI Strategy, Agentic AI & Governance, AI Operating Model. **New post field "Cover type"** (`cover_style`: photo / graphic). "graphic" is for artwork that carries its own text: the card keeps it left-aligned with no dark overlay or category label, and the article shows it uncropped. Existing posts default to "photo" (unchanged look). | `cms/schema.php` |
| Renderer | `cover()` and the article hero honour `cover_style`; the Insights category chips/sidebar list the new categories. | `cms/render.php` |
| Styles | Article `h3`, `figure` and in-body image styles; `.tfl-cover-left`. | `assets/css/site.css` |
| Bug fix | Article "On this page" list was built twice (server + `site.js`), so every post showed each heading twice. `site.js` now only builds it when the server didn't. | `assets/js/site.js` |
| SEO | `sitemap.xml`: 10 article URLs added; lastmod 2026-11-27 for changed pages. Server lastmod data was kept (no locally rebuilt sitemap). | `sitemap.xml` |

Every generated page changed, because `site.css` and `site.js` carry content-hash version strings.

## Rules respected
G1 (content via JSON + build), G2 (build logged no skipped items: 17 posts built), G3 (posts.json round-trips byte-identically), G4 (0 private-subdomain hits), G8, G11 (`shared/` unchanged), G15 (each article ends with its named, dated sources).

## Verification
- `php cms/build.php` → `{"pages":10,"posts":17,...,"files":41,"shared":0}`.
- `php -l` clean on `cms/schema.php`, `cms/render.php`; `site.js` parses.
- Headless Chrome screenshots of `/insights/` (desktop 1280 px, mobile 390 px) and two articles: covers, in-body charts, category chips and table of contents render correctly; TOC shows each heading once.
- All 30 image references resolve; no stray `**`, `---` or `#hashtag` text in the rendered articles.

## Owner notes
- The article pack's README says the first-person anecdotes ("Every board I've presented to…", "A CTO once told me…") are **composite scenarios to be replaced with real stories**. They are published as written; edit them in `/admin → Insights` if needed.
- Statistics were checked by the pack author in November 2026; charts marked "illustrative" keep that label in the images.

## Deploy
Upload `thefinalleap-CR-0005-0006-changed-files.zip` (cumulative: includes CR-0005) to the folder that contains `public_html`, extract with overwrite, then purge the cache. Check `/insights/`, one new article, and `/admin → Insights → Edit` (the "Cover type" field appears in the side panel). Then upload `thefinalleap-CR-0006-images-fix.zip` the same way (moves the article images to `assets/img/`). The old `assets/uploads/insights-*.png` copies, if present, can be deleted.
