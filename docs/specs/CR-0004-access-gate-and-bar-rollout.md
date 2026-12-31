# CR-0004 — Bar rollout to all apps, /start, and the access gate

**Date:** 2026-11-21 · **Status:** implemented · **Builds on:** CR-0003 (shared resources)

## Scope
1. **Network bar** (`shared/v1/bar.js`) added to the four apps that had no change in CR-0003: clm, codility, aihead, headofengg (`data-cta="off" data-legal="off"`).
2. **`/start`** loads the same bar (marker block `TFL:BAR`, CTA strip off). Own header/footer/CSS kept. G7 amended.
3. **Access gate** — one file, `tfl-gate.php`, plus `tfl-gate.config.php`, on every subdomain app except academy (which has its own login).
   Sites: assess, collaterals, studio, excellence, leapstars (PHP apps, "app" mode) and aisdlc, clm, codility, aihead, headofengg (static, "static" mode).

## Gate behaviour
- Login page: user id + access key. Only a bcrypt hash of the key is stored (`tfl-gate.config.php`).
- On success a signed, expiring (12 h), HttpOnly, SameSite=Lax cookie (Secure on HTTPS) scoped to the app path. Logout: `/tfl-gate.php?_tflg=logout`.
- 5 failed attempts in 15 min from one IP → 15 min lock-out (counters in `../.tflgate_<site>/`, falling back to `_gate_data/` or the temp dir). Forged/expired cookies, open-redirect `next` values, and cross-origin form posts are rejected.
- **App mode:** `tflg_enforce()` is the first statement of each app's bootstrap (before sessions, DB and CSP). JSON/`api.php` callers get `401 {"error":"login_required"}`. CLI (cron) is untouched.
- **Static mode:** `.htaccess` routes every request to `tfl-gate.php`, which serves only html/css/js/json/images/fonts. Everything else (`.py`, `.md`, `.zip`, dotfiles, extension-less files such as `access-details`, config) answers 404. Without mod_rewrite the site stays closed.
- **Exemptions** (config `exempt`): leapstars only — `cron.php` (own key), `data-deletion.php`, `privacy.php`, `terms.php`, `manifest.php`, `auth/callback.php` (needed by Meta/Google review and OAuth redirects).
- **Off switch:** `'enabled' => false` in `tfl-gate.config.php`.
- **Rotate credentials:** `php tfl-gate.php --set-key`, then paste the printed hash into the config (new `secret` value logs everyone out).
- Responses carry `X-Robots-Tag: noindex`; login pages are `no-store`.

## Addendum (same day)
- **Sign out link and the top bar settings live in ONE file:** `cms/shared-src/topbar.config.json` (bar links, legal strip, Sign out rule). The build bakes it into `shared/v1/bar.js`. Sign out shows on every `*.thefinalleap.top` subdomain except those in `except_subdomains` (`www`, `academy`); no per-app change is needed. A script tag can still override with `data-logout="off"` or `data-logout="/path"`. Add a new subdomain: nothing to do. Add something else to the bar: change the config (or `bar.src.js` once) and rebuild.
- **Footer:** `Extensions` (`extensions/`) added to the main-site footer "Explore" column (`cms/chrome.php`, after Free Courses). All generated pages rebuilt; the only change in each is that one link. Closes known risk 7 for the footer (the sitemap entry is still open).
- Leapstars member pages have no bar (their own nav), so no gate sign-out button there; use the URL.

## Rules
- G14 (new): every non-academy subdomain app keeps `tfl-gate.php` and its bootstrap hook; never ship real credentials in a zip other than the bcrypt hash.
- G4 unchanged: private program names stay out of `shared/`.

## Known limits
- Sites are protected by one shared user id per site (no per-person accounts).
- Static assets of PHP apps (images, css) are still directly fetchable by URL; pages and data are not.
- The login page is brand-styled but self-contained (no dependency on the shared bar).
