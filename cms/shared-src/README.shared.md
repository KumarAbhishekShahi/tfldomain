# The Final Leap — shared resources (`/shared/v1/`)

Public, versioned files used by the main site and every subdomain. **Generated** by `php cms/build.php` from the CMS content
(`cms/content/*.json`) and the sources in `cms/shared-src/`. Do not edit the files in `/shared/` by hand: the next build overwrites them.

| File | Purpose |
|---|---|
| `chrome.css`, `chrome.js` | Full header + footer styles and behaviour (self-contained; every class is `.tfl-*`). |
| `header.html`, `footer.html` | The header/footer markup (absolute URLs) to stamp into static pages or include from PHP. |
| `bar.js` (+ `bar.css`) | Thin top "network bar" + bottom legal strip for product apps that keep their own header/footer. One `<script>` tag is all an app needs. |
| `tokens.css` | Brand design tokens (`--tfl-*`). |
| `chrome.json` | Single source of nav, products, footer columns, contact, offices and legal links. |
| `brand/` | Logo, logo mark, favicon. |
| `manifest.json` | Short hash of every file. |
| `../headers-snippet.conf` | Baseline security headers to paste into an app's `.htaccess`. |

## Use it

**Product app with its own header (Tier B)** — one line in the page `<head>`:
```html
<script src="https://thefinalleap.top/shared/v1/bar.js" defer></script>
```
Options on the tag: `data-bar="off"`, `data-legal="off"`, `data-cta="off"`, `data-name="Academy"`.
If the app sends a Content-Security-Policy, allow `https://thefinalleap.top` in `script-src` and `style-src` (and `font-src` is not needed).

**Page that should carry the full site chrome (Tier A)** — put markers where the chrome goes, then stamp:
```html
<head> … <!--TFL:HEAD--><!--/TFL:HEAD--> …</head>
<body> <!--TFL:HEADER--><!--/TFL:HEADER--> … <!--TFL:FOOTER--><!--/TFL:FOOTER--> <!--TFL:SCRIPTS--><!--/TFL:SCRIPTS--> </body>
```
`php cms/tools/tfl-sync.php <folder> --from=https://thefinalleap.top/shared/v1 --assets=https://thefinalleap.top/shared/v1/`
fills (and later refreshes) everything between the markers. Pages on the main host are re-stamped automatically by every build.

## Rules
- Never list the private programs from spec G4 in anything published here. The generator filters the product list to the public subdomains.
- Never share a session cookie across apps; shared resources are public, stateless files.
- A breaking change goes to `/shared/v2/`; `/v1/` stays for the apps still on it.
