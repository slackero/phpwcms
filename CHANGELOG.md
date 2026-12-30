# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Changed
- **Composer Dependencies:** `league/commonmark` 2.11.1 → 2.13.0, `league/oauth2-client` 2.10.0 → 2.10.1, `netcarver/textile` 4.1.19 → 4.1.20, `phpmailer/phpmailer` 7.5.0 → 7.5.3, `phpoffice/phpspreadsheet` 5.13.0 → 5.14.0 and transitive `guzzlehttp/guzzle` 8.8.1 → 8.9.1, `guzzlehttp/psr7` 3.7.0 → 3.8.0, `guzzlehttp/promises` 3.2.0 → 3.3.0 and `nette/utils` 4.1.6 → 4.1.7. Constraints state the installed versions as caret ranges. Fixes advisories PKSA-xfng-ksst-nh51 / GHSA-5gh6-chcf-gvwv (CommonMark Embed fetching, medium), PKSA-pw3p-wnwk-mfk3 / GHSA-p23h-7qxh-jj2j (PHPMailer `base64EncodeWrapMB()`, medium) and PKSA-n1cr-865k-z8y6 / GHSA-hccp-p4jh-xqp3 (nette/utils `webalize()`, low); `composer audit` is clean.
- **Composer Dependencies:** `league/commonmark` 2.10.15 → 2.11.1, `mklkj/tinymce-i18n` 26.12.15 → 26.12.21, `phpstan/phpstan` 2.4.0 → 2.4.1. Constraints state the installed versions as caret ranges. CommonMark 2.11.1 fixes advisory GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1); `composer audit` is clean.

### Fixed
- **Backend symbol icons (#423):** the `img/symbole` SVGs are now 1:1 pixel reproductions of the original GIF icons. Same file names and canvas sizes, original colours and contrast, original plus/minus toggles, and only fully transparent or fully opaque pixels. The pale third-party vector recreations are gone; `img/symbole/README.md` documents the rule.
- **Broken article content visibility button:** `include/inc_tmpl/articlecontent.list.tmpl.php` referenced `img/button/visible_12x13_*.svg`, which never existed. The file is now shipped as a pixel-exact SVG, so the visibility toggle works again.
- **Backend button and calendar icons:** all `img/button` icons and the `img/dynCal` calendar buttons now use SVG files that are 1:1 pixel reproductions of the existing GIFs. Every reference in the backend, modules, help pages and JavaScript uses the `.svg` files, and the GIFs are removed. Custom templates or CSS that still reference the old `img/button/*.gif` or `img/dynCal/*.gif` paths must switch to `.svg`. `img/button/visible_12x13_*.svg`, which was referenced but never shipped, now exists.

---

## CDN-Replaced Libraries (How to host locally)

The following libraries have been migrated to CDN loading by default to reduce repository bloat. To run them locally, download the assets and place them in the following paths:

### 1. Prism.js
* **Download:** [PrismJS Download](https://prismjs.com/download.html)
* **Local Paths:**
  * `template/lib/prism/prism.css`
  * `template/lib/prism/prism.js`
  * `template/lib/prism/prism-autoloader.min.js`
* **Configuration:** Update Prism templates in `template/inc_cntpart/code/example/` to replace CDN links with local files.

### 2. SyntaxHighlighter
* **Local Paths:**
  * `template/lib/syntaxhighlighter/styles/shCoreDefault.css`
  * `template/lib/syntaxhighlighter/shCore.js`
  * `template/lib/syntaxhighlighter/shBrushJScript.js` (and other language brushes)
* **Configuration:** Update SyntaxHighlighter templates in `template/inc_cntpart/code/example/` to replace CDN links with local files.

### 3. SWFObject
* **Local Path:** `template/lib/swfobject/swfobject.js`
* **Configuration:** The loader in `include/inc_front/js.inc.php` automatically detects if the file exists at this path. If not found, it automatically falls back to CDN.

### 4. HTML5shiv & Respond.js
* **Local Paths:**
  * `template/lib/html5shiv/html5shiv.min.js`
  * `template/lib/respond/respond.min.js`
* **Configuration:** The loader in `include/inc_front/content.func.inc.php` automatically detects if the files exist at these paths. If not found, it automatically falls back to CDN.
