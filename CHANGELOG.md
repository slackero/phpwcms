# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).

## [Unreleased]

### Added
- **Configuration compare page:** System → Configuration (`p=21`, superadmins only) compares `include/config/conf.inc.php` with `include/config/dist.conf.inc.php`, listing missing and extra parameters and offering grouped value and switch editing with translated hints and option selects. Secrets are masked, database/admin/white-label keys are protected, and writes are syntax-checked, rejected on a stale hash, backed up privately (20 newest kept) and applied atomically. Switch changes apply only when the complete *Values* form is submitted (`cc_switches_submitted`). Includes an AJAX test-email action; covered by `tests/core/test-config-compare.php` and `tests/core/test-system-nav.php`.

### Changed
- **Template sets:** layout templates now select a self-contained default template set (Admin → Templates → *Template set*). Sets live under `template/sets/<slug>/` and package `tmpl/` fallback templates, `custom/` overlays, `template_default.php` overrides, CSS/JS and bundled assets; the shipped `bootstrap-5` set bundles Bootstrap 5.3 and Bootstrap Icons, and localized set labels/descriptions live in each `set.php` manifest. The legacy templates are the physical `template/sets/legacy/` set; `template/inc_default/` is removed and the backend dashboard template moves to `template/startup.php`. Renderers resolve fallback and explicit content part templates through site paths and set `custom/` overlays; modules (Shop, Calendar, Glossary) and template/category settings overrides participate too, with set choices qualified as `<set>:<file>`. Set config applies to the whole layout template, existing rows without `set` keep `legacy`, fresh installs seed both shipped layout templates with `bootstrap-5`, set assets emit before template CSS, `{SET}` resolves to the active set path, and `tmpl/`, `module/`, `custom/` plus set PHP files are blocked by web server rules. Both updaters preserve modified old `template/inc_default/*.tmpl` files by migrating them to `template/sets/legacy/custom/tmpl/` and keep conflicting source files instead of deleting them; unmodified old files and the obsolete `template/inc_default/startup.php` are removed, and both updaters remove the empty `inc_default` directory. Custom content part dialogs hide list templates and keep the `<set>:` qualifier when listing set-provided templates. Template section selects and custom block section files resolve through set `custom/cntpart/template-sections/`, calendar shortcode templates keep precedence over set overrides, and legacy `startup.php` migration stays in the updater file backup and change report. Remove manual Bootstrap/Bootstrap Icons links from `htmlhead` after selecting the Bootstrap 5 set to avoid duplicate assets. Revision `r569` clears stored `BS5*.tmpl` content part and article summary template selections so active set fallbacks apply again; its revision report counts cleared content part rows and reset article rows; covered by `tests/update/test-r569.php`.
- **Ads module cleanup:** removed the orphaned `backend.editform.php` and `inc/processing.inc.php`; `backend.default.php` uses the campaign and adplace handlers.

### Removed
- **Opt-in Bootstrap 5 content part templates:** removed all `template/inc_cntpart/**/BS5*.tmpl` files (pre-release breaking change); the `bootstrap-5` set's `tmpl/` defaults replace the duplicate `BS5.tmpl` files and both updaters remove old copies during upgrade. FAQ, FE Login, Map and Recipe now ship as set fallbacks (`faq.tmpl`, `felogin.tmpl`, `map.tmpl`, `recipe.tmpl`) with renderer fallback support. Revision `r569` clears stored selections referencing removed BS5 templates; re-select a template afterwards where a removed variant had no shipped set equivalent.

### Fixed
- **Fresh install index page seeding:** setup now quotes the `NO_AUTO_VALUE_ON_ZERO` `sql_mode` value and aborts the import on failure, so the seeded Home category is stored as `acat_id=0` instead of `acat_id=1`. Revision `r568` removes the empty duplicate Home row left by 2.0.0-beta.12 fresh installs; rows with articles or child categories are left untouched. `tests/update/test-r568.php` covers the cleanup.
- **News sort date handling:** restored the `cnt_sort_date`/`cnt_sort_time` template data keys, read the `calendar_sort_date`/`calendar_sort_time` POST fields, and stopped storing a negative timestamp for an empty sort date.
- **SimplePie PHP 8.5 deprecations:** local vendor backport of upstream commits `48788f4ca7` (#949) and `51a716faca` (#979) removes the "Using null as an array offset" deprecation for scheme-less IRIs in `include/vendor/simplepie/simplepie/src/IRI.php`; re-apply after `composer update` until a SimplePie release ships both fixes. Covered by `tests/core/test-simplepie-iri-php85.php`.

## [2.0.0-beta.12] - 2026-12-24

### Added
- **Optional frontend PDF export (mPDF):** `?print=2` / `[PRINT_PDF]…[/PRINT_PDF]` render the page as PDF when `$phpwcms['enable_pdf'] = 1`. mPDF is not bundled; install it with `composer require mpdf/mpdf`, by extracting the `phpwcms-mpdf-addon.zip` release asset into `include/vendor-mpdf/`, or through the setup wizard step 5 checkbox, which downloads and extracts the matching asset (128 MB / 50k-file caps, traversal rejection, staging swap, non-fatal failure warning; `include/vendor-mpdf/` is skipped by both updaters and blocked by the shipped web-server rules). PDF rendering streams from memory with `Content-Disposition: inline`, buffers stray mPDF warnings, and fetches remote assets through an SSRF-guarded client (same-origin scheme/host/port, validated and pinned public IPs, no redirects, HTTPS-only GitHub downloads). `[PDF_SETTINGS]` in `pdf.tmpl` supports `PDF_file_prefix`, `PDF_font_size`, `PDF_page_format` and `PDF_orientation`. Legacy `$phpwcms['wkhtmltopdf_path']` is deprecated: when executable it is tried first and falls back to mPDF on failure. `tests/core/test-mpdf-addon-setup.php` covers addon extraction.
- **Optional release manifest signatures:** `build/sign-manifest.php` generates an Ed25519 keypair or signs `.update-manifest`; `build/make-release.sh` signs when `PHPWCMS_SIGNING_KEY` is set. When `update_manifest_public_key` (or `phpwcms_update::MANIFEST_PUBLIC_KEY`) is configured, the in-app updater and `setup/upgrade.php` require a valid `.update-manifest.sig` and fail closed. `.update-manifest.sig` is excluded from the manifest and never installed. `tests/update/test-manifest-signature.php` covers verification; GitHub Actions CI runs lint, core/update tests and PHPStan.
- **Single-file upload replace option:** the upload form gains a replace switch matching the FTP take-over behavior; shared `phpwcms_replace_file()` handles the swap and rollback for both upload paths.
- **File list `{FILE_CHANGEDATE}` tag:** exposes the file change timestamp in the file list content part, with `filemtime`/`f_created` fallback for legacy rows; shipped file list templates use static `@@tags@@` text.

### Changed
- **PHPStan level 6:** analysis now runs at level 6 with `.phpstan/phpstan-baseline-level6.neon` covering existing findings (mainly missing types), so new violations fail CI; the `phpstan` Makefile targets point at the level 6 baseline and a minimal mPDF stub keeps static analysis clean without the optional package installed.
- **Backend dark mode and accessibility:** hard-coded backend colours and Bootstrap 4 classes moved to Bootstrap 5.3 theme classes; TinyMCE skin and content CSS follow runtime theme changes; added skip link, landmark elements, ARIA labels, modal titles and `type="button"` on non-submit buttons. `act_download.php` returns 404 on errors instead of destroying the session, and standalone download links require the CSRF GET token.
- **Docker image tools:** Apache and FPM images allow read-only PDF/EPS/PS/XPS processing through Ghostscript in the ImageMagick policy (no write rights); a build-time check (`include/build/check-imagemagick-policy.php`) verifies Ghostscript availability and the policy. GD is built with AVIF support (`libavif-dev`, `--with-avif`) alongside WebP/JPEG/PNG, and `libheif-plugin-aomenc`/`libheif-plugin-x265` add AVIF/HEIC read and write to ImageMagick and Imagick.
- **Composer Dependencies:** `league/commonmark` 2.10.15 → 2.11.2, `netcarver/textile` 4.1.19 → 4.1.20, `mklkj/tinymce-i18n` 26.12.15 → 26.12.21, `voku/anti-xss` 4.2.1 → 4.2.2, `voku/portable-utf8` 7.0.0 → 7.2.1 (with `voku/portable-ascii` 3.0.1 → 3.1.2), `phpstan/phpstan` 2.4.0 → 2.4.1. Constraints state the installed versions as caret ranges. CommonMark 2.11.1 fixes advisory GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1); `composer audit` is clean.

### Fixed
- **Setup wizard Imagick WebP badge:** Imagick format detection now maps `WEBP` to the `WebP` badge label, so step 0 no longer shows WebP as unsupported.
- **Backend POST handling:** missing `$_POST` keys are defaulted across file, template, layout, user, group, profile, newsletter, guestbook, formmailer, news and module handlers to avoid undefined-key warnings on partial submissions; guarded comparisons and shop preference fallbacks use correct precedence.
- **Shop options:** option variant prices no longer leak into the next variant (`cart.items`, `show.orders`, `api.shop`); option 2 is read by the inner option index; `setStatus` is rejected as not implemented; form values no longer allow negative IDs/quantities.
- **Feed import:** the last import run is recorded for `cnt_prio` throttling; invalid template/author selections fall back to the first option; default author name uses the selected author and strips only the admin suffix.
- **Modules and frontend:** glossary filter keeps existing WHERE clauses; calendar end-date year default and error check fixed; IPTC timezone offset sign fixed; SVG DOCTYPE stripping rejects leftovers; `ASCD` sort uses `article_tstamp`; news pagination clamps page/count values; reCAPTCHA keys read from config.

### Security
- **Access control, upload and output hardening:** 2FA pending-login timeout and replay protection, session regeneration and CSRF-aware failure accounting; legacy MD5 password path removed; superadmin/system-group protection; ownership checks on structure, content-part, multi-upload, FTP take-over and AJAX endpoints; ads HTML5 archive entry/path/size limits and SVG sanitization; updater extraction path/archive validation; ImageMagick/NetPBM argument hardening; output escaping in RSS, sitemap, mail templates, admin listings and map editor; setup config download token and upgrade-auth hardening; captcha/form-validator `hash_equals`.
- **GitHub release asset redirects:** the updater and standalone upgrade host allowlists accept `release-assets.githubusercontent.com`, which GitHub now uses when redirecting release asset downloads (including the mPDF addon download from setup).

## [2.0.0-beta.11] - 2026-12-18

### Added
- **Configurable form field markup (CP 25):** checkbox, radio and checkboxcopy wrappers, inputs and labels take classes and attributes from `$template_default['settings']['form_field_markup'][<type>]` (`checkbox_bs`/`radio_bs` for B3–B5); built-in defaults stay unchanged. The setting also carries optional `class`/`attributes` defaults for input, textarea, select, list, upload, submit and reset; a field's own `class` still wins. Fixes the duplicate `class` attribute on list selects. Classes are HTML-escaped at every emission point; attributes are verbatim configuration-only.
- **jQuery 4.1 frontend option:** `jquery41` (`npm:jquery@^4.1.0`) ships `template/lib/jquery/jquery-4.1.0(.slim).min.js` with jQuery Migrate 4.0.2 and is selectable per template; the backend moves to jQuery 3.8.0. Existing 3.7.1, 3.8.0 and 4.0.0 copies stay selectable, nothing was removed, and unknown library names fall back along the shipped lines.
- **Custom content part field markup:** CP 60 field definitions accept `attributes` (verbatim, configuration only), and `bool` fields accept `wrapper_class` and `label_class`.
- **PHP 8.6 Analysis Target:** `make phpstan-analyse-86`, `composer phpstan:8.6` and `.phpstan/phpstan-php86.neon` analyse the codebase against PHP 8.6. PHP 8.6 adds `partitioned` to the `session_get_cookie_params()` stub shape, so the PHP 8.5 `samesite` finding now reports a different offset message; it is covered by the shared PHP 8.5+ baseline and the Lax default stays. Do not run the analysis under the PHP 8.6 runtime: PHPStan's `phpstan_turbo` extension does not load there.

### Changed
- **Custom content part field classes replace the built-in classes:** in a CP 60 field definition `class` now replaces the built-in control class instead of being appended, and an optional `attributes` string is emitted verbatim (configuration only). Third-party definitions that relied on the append behavior must include the Bootstrap base classes (`form-control form-control-sm`, `form-check-input`, …) in their `class` value.
- **Module web server rules match shipped files:** the `include/inc_module` rules in `.htaccess`, `_.htaccess`, `nginx.conf` and `web.config` no longer list alternate PHP extensions (`php[0-9]`, `phtml`, `pht`, `phar`, `phps`); no module ships such a file. Module PHP stays denied except `api.shop.php`, and module template assets stay reachable. The media and upload rules keep their extension list, because those directories receive user files. `web.config` gains an explicit module-template PHP rule because its private-directory rule is anchored to the root and does not reach a nested `template/`.
- **PHP 8.5 Baseline:** Raised the minimum PHP version from 8.4 to 8.5 across `composer.json` (`platform` 8.5.0, `require` `>=8.5`), `setup/upgrade.php` (`MIN_PHP_VERSION`), `setup/inc/step0.inc.php`, the `Dockerfile` and `Dockerfile.fpm` (`php:8.5-*`), the Makefile PHP fallback, README, requirements documentation and the bundled PHPStan profile. PHP 8.4 leaves active support on 2026-12-31. The default PHPStan profile now analyses at `phpVersion: 80500` and includes the former PHP 8.5 findings baseline; `phpstan-php85.neon`, `make phpstan-analyse-85` and `make phpstan-update-85` are removed. The PHP 8.6 analysis target stays.
- **Dependencies:** replaced the abandoned `greew/oauth2-azure-provider` with the Microsoft Entra ID provider from `ipwsystems/oauth2-entraid-provider` 2.0.0 (MIT), bundled in `include/inc_lib/classes/oauth2-entraid/` with its license. The provider class stays `IpwSystems\OAuth2\Client\Provider\EntraID`; constructor options are unchanged. `bin/get-oauth-token.php` keeps working because the authorization redirect and the token exchange run in one process, so the provider's PKCE code verifier stays in memory. `composer audit` is clean.
- **Composer Dependencies:** `tinymce/tinymce` 8.11.1 → 8.12.0, `mklkj/tinymce-i18n` 26.11.2 → 26.12.15, `league/commonmark` 2.10.11 → 2.10.15, `netcarver/textile` 4.1.13 → 4.1.19, `phpoffice/phpspreadsheet` 5.12.0 → 5.13.0, `league/oauth2-client` 2.9.1 → 2.10.0, `guzzlehttp/guzzle` 7.17.4 → 8.8.1, `guzzlehttp/psr7` 2.13.7 → 3.7.0, `guzzlehttp/promises` 2.6.2 → 3.2.0, `voku/portable-utf8` 6.1.2 → 7.0.0, `voku/anti-xss` 4.1.50 → 4.2.1, `voku/portable-ascii` 2.1.1 → 3.0.1. Constraints state the installed versions as caret ranges. `netcarver/textile` 4.1.19 includes the fix for advisory GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2. Bundling the Entra ID provider removes its `guzzlehttp/psr7` 2.x pin, which was blocking Guzzle 8 and `league/oauth2-client` 2.10.0.
- **Node Dependencies:** `flag-icons` 7.6.0 → 7.9.0 with bundled flag CSS URLs rewritten from `../flags/` to `img/flags/` and the package SVGs synced to `img/flags/` during the CSS build (250 updated, 14 new); `vanilla-cookieconsent` 3.3.0 → 3.3.1. Constraints aligned with installed versions: `ace-builds` 1.45.2, `bootstrap-icons` 1.13.2, `lightningcss` 1.33.0, `terser` 5.51.4, `video.js` 8.24.2. Major versions intentionally not adopted: `dropzone` 6, `video.js` 10 (ESM-only); jQuery 4.1 is available as an opt-in frontend library, not the default.
- **Database table prefix is configuration-only:** `$phpwcms['db_prepend']` now holds the full table prefix (for example `cmsgo` or `foo_phpwcms`) and `DB_PREPEND` is simply `<db_prepend>_`. The whitelabel-only `brand_table_prefix` key is retired: a license key no longer controls the schema, so an expired, invalid or missing key — or a server without the `sodium` extension — can no longer point the installation at nonexistent tables. The setup wizard exposes one *Table Prefix* field instead of the separate brand prefix. Custom prefixes from earlier releases are migrated by the standalone updater, which combines the legacy `db_prepend` namespace and `brand_table_prefix` value into one full prefix, persists it to `db_prepend`, and removes the legacy line; the default empty pair resolves to `phpwcms` and needs no rewrite. Until that migration runs, `dbcon.inc.php` still resolves the legacy pair, so in-app updates keep working; the CLI updater now detects the table prefix before authentication so legacy `cmsgo` tables can be found without manually editing `conf.inc.php` first. A license payload's legacy `brand_table_prefix` field is ignored.

### Fixed
- **File manager subfolder paste (#410):** cut file IDs are passed to the folder listing again, so the paste action is rendered for subfolders; paste targets are validated server-side (root or an existing, non-trashed folder, and non-admins may only target their own folders).
- **File manager folder targets and bulk actions:** upload, folder creation/edit and file-move targets are validated instead of silently falling back to root; folder moves reject cycles. Bulk actions only affect file rows owned by the user unless the user is a full admin, file transfers require an existing active target user, and single-action ownership checks follow the same rule.
- **File browser uploader messages:** Dropzone default, file-exists and CSRF failure messages keep their intended markup through a `clean_uploader_message()` allowlist; encoded tags are stripped after entity decoding, and the file name is escaped before entering the HTML alert.
- **WYSIWYG plain textarea defaults (#411):** the plain-textarea path no longer reads an undefined `$wysiwyg_editor['id']`, a literal value `0` is kept, and missing or invalid `$phpwcms['wysiwyg_editor']` values resolve to TinyMCE while an explicit `0` still disables the editor; the setup wizard writes the TinyMCE default.
- **Newsletter navigation:** the Communication submenu now orders entries by usage — create/send newsletter, subscribers, mailing list administration — without changing the `p=2`/`3`/`4` routes or permission gates.
- **Backend filter bars and toggle buttons (#415):** the subscribers template uses `$_userInfo` instead of the undefined `$_entry`, filter buttons submit again, the channel filter toggle is restored and preserved through a hidden input, module filter controls use `sm` sizing, and toggle titles are translated with `aria-pressed`/`aria-hidden`.
- **Line breaks in stored markup (#416):** `slweg()` no longer strips newlines and inner empty tags from editor values; cosmetic cleanup moved to `clean_wysiwyg_html()`, applied only to editor-backed fields, controlled by `$phpwcms['wysiwyg_strip_trailing']` (`basic` strips trailing `<br>`/`<p></p>`/`<p>&nbsp;</p>`, `all` strips any trailing empty tag, attributes on empty tags are kept), and custom fields with render `wysiwyg` get a real editor.
- **Final deletion of replaced files (#422):** *Move deleted files* also processes replaced files (`f_trash=5`) next to trashed files (`f_trash=9`).
- **PHPStan fixes and dead code:** the security check repair form posts its CSRF token again, the newsletter list prints the last sending date, `set_meta()` maps `true` to `http-equiv` correctly, templates no longer read variables before assignment, and `phpwcms_config()` types the runtime-merged installation config; setup-local `slweg()`/`clean_slweg()` were renamed to `setup_slweg()`/`setup_clean_slweg()` so PHPStan resolves the core signatures.
- **Newsletter send button:** the submit button stays disabled until a valid test email address is entered or the send confirmation checkbox is checked, explains why through its title, and blocks a submit attempt without either condition before the send card is shown.
- **Newsletter send confirmation:** the confirm checkbox now uses the Bootstrap alert wrapper around the `form-check` with compact `py-2 px-3` padding and the label follows the input instead of wrapping it, the duplicated `row` class is gone, the label is vertically centred, and the "save changes first" warning sits in the form grid above the action buttons instead of being duplicated below the form. The newsletter subject is a bold read-only input on a secondary background linked to its label, and the loop and pause labels are translatable.
- **Form field value format hint:** the CP 25 backend now shows the `label-|-value` line format, with the value optional, below the value box for checkbox, checkbox copy, radio, select, select email and list fields, and reveals it when a newly added field card switches to one of those types, so the format is discoverable without the documentation.
- **Docker image build:** `Dockerfile` no longer installs `opcache`; the `php:8.5` base image already ships Zend OPcache, and `docker-php-ext-install opcache` fails with `cp: cannot stat 'modules/*'` because the extension has no shared module to install.
- **PHPStan local release trees:** `.phpstan/phpstan.neon` excludes `../build/release/*`, so the gitignored release output trees no longer add thousands of false errors to every analysis profile.

### Security
- **Newsletter send hardening:** the sender status page now escapes recipient addresses and SMTP error text, the stored newsletter template name must be a plain directory below `inc_newsletter`, concurrent send requests for the same newsletter are serialized with a database advisory lock, and a failed queue update stops the batch instead of leaving sent recipients pending. Exceptions from the mailer are recorded as queue errors. Test batches no longer update the newsletter's last sending date or fall through into a real send when the loop limit is reached.
- **Guzzle proxy header advisory (GHSA-jxpx-53gf-mvvw, high):** `guzzlehttp/guzzle` 7.17.4 → 8.8.1 and `guzzlehttp/psr7` 2.13.7 → 3.7.0 fix the CLI proxy header handling issue (affected >=7.0.0,<7.19.1 and >=8.0.0,<8.8.1; fixed in 7.19.1 / 8.8.1); `composer audit` and `npm audit` are clean.
- **Textile quadratic backtracking advisory (GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2, medium):** `netcarver/textile` 4.1.13 → 4.1.19 fixes quadratic backtracking in note reference link tag handling (affected versions ≤4.1.16).
- **Vendor backports for GHSA-9fwh-fc64-58p8 (CVE-2026-111234, high) and GHSA-24jr-wwcr-xcgm (CVE-2026-142188, medium):** the shipped SimplePie 1.9.0 is patched locally to reject non-http(s) feed URLs in `File`, `Psr18Client` and `SimplePie::init()` instead of reading local paths, so redirects or feed discovery cannot expose files readable by the web server. The shipped HTMLPurifier 4.19.1 `URI.HostBlacklist` is patched to match host names case-insensitively. Affected upstream versions: SimplePie through 1.9.0 and HTMLPurifier through 4.19.1. No fixed Composer releases exist yet; both changes follow the upstream SimplePie commits and HTMLPurifier PR #504. Backports are covered by `tests/core/test-vendor-security-patches.php` and must be re-applied after `composer update` or `composer install` replaces the vendor tree.

## [2.0.0-beta.10] - 2026-12-08

### Added
- **Delete all stored form results:** the result tab of the form content part (CP 25) gains an administrator-only Delete button that removes every stored row for the form after confirmation. `include/inc_act/act_formresults.php` is POST-only, validates the form's CSRF token, requires an administrator session and an existing non-trashed form, repeats the scope inside the `DELETE`, and enforces a 10-second cooldown.

### Fixed
- **Browser paths in the web server rules:** the Apache content PHP rule answered 404 for `include/inc_tmpl/content/cnt51.open.php`, and the single-file exemptions blocked its map renderer `cnt51.map.php` on Apache, nginx and IIS. Both `cnt51` files stay reachable, matching `include/inc_act/` and the shop API. The `api.shop.php` exemption now requires exactly one directory between `include/inc_module/` and the file, so a nested `api.shop.php` remains blocked. `tests/web/path-protection.sh` covers the map renderer, module template assets and a nested shop API, and removes the fixture directories it creates.

## [2.0.0-beta.9] - 2026-12-07

### Added
- **SWFObject Vendored:** `template/lib/swfobject/swfobject.js` (2.2) now ships locally for the legacy Flash content parts. The Google CDN fallback is pinned with a SHA-384 `integrity` attribute. No CDN request in a stock installation.
- **Legacy jQuery Lines:** the latest 1.x and 2.x releases, jQuery 1.12.4 and 2.2.4 (with Migrate 1.4.1), are kept for old templates. They are listed in `$phpwcms['js_lib_deprecated']` and offered in the template editor only when `$phpwcms['enable_deprecated']` is on; an already stored `jquery-1.12`/`jquery-2.2` keeps loading without the flag. Both predate the jQuery 3.5 XSS fixes. Intermediate 1.x/2.x/3.0–3.6 builds and their wrappers are removed.

### Changed
- **Dependencies:** `mklkj/tinymce-i18n` 26.11.2 (tagged, was `dev-master`), `simplepie/simplepie` 1.9.0 (was `@dev`), `phpmailer/phpmailer` 7.5.0, `netcarver/textile` 4.1.13. `composer audit` is clean.
- **CDN Integrity:** jQuery CDN loaders are pinned with SHA-384 SRI. `renderHeadJS()` and `renderHeadCSS()` accept `url|sha384-…` for remote assets. HTTPS is forced for jQuery CDN, the swfobject fallback and video.js.
- **XSS Cleanup Call Sites:** login redirect, checklogin ref URL, BBCode hrefs, image titles and address search use context-specific `clean_slweg()`/`html()`. The public `xss_clean()` API keeps its `voku/anti-xss` implementation.

### Security
- **CKEditor 4.22.1 CVE-2024-24815 Hardening:** the vendored editor under `include/inc_ext/ckeditor/` remains on the last free release because 4.23+ is commercial LTS only and its patches are not open source. An independent fix is applied in `include/inc_ext/ckeditor/ckeditor.js`: CDATA bodies are emitted only when a raw-text end tag follows (`</script>`, `</script >`, `</script/>`, `</script foo>`), using HTML tag whitespace only, skipping quoted `>` inside end-tag attributes and honoring the script-data escaped/double-escaped comment states; unterminated CDATA is dropped instead of being re-parsed or serialized. CDATA lookup uses `Object.prototype.hasOwnProperty` so tags named `constructor`/`__proto__` are not treated as raw text. A regression test lives in `tests/core/test-ckeditor-cve-2024-24815.php`.

## [2.0.0-beta.8] - 2026-11-26

### Security
- **Stored script in the article structure list:** an article or content-part title saved by a backend user below administrator ran in an administrator's session when the structure list was opened and a tooltip was shown or a delete action was confirmed. The confirm flow had moved the values into `data-confirm`, which `bsConfirm()` inserted with `.html()`, and the HTML tooltips used `sanitize: false`, so one encoding layer was decoded by the attribute parser and the value was parsed as markup by the second. Confirm messages are now escaped as text in `bsConfirm()` before the newlines are turned into `<br>`, tooltips and popovers sanitize with an allowList that keeps the table markup the backend uses, and the tooltip values are encoded per value with the whole block emitted through `html($info, true)`. Structure and article aliases, content-part title, subtitle and comment are encoded as well, the content-part `$at` string is encoded where it is built, and the remaining `Tip()` handler in the index row now uses `js_tooltip_string()` so its content is text. `js_singlequote()` is deprecated: `js_string()` now escapes values for `<script>` blocks (including `</script>`, U+2028 and U+2029) and `js_inline_string()` for inline handlers, and every call site was converted. A regression test in `tests/core/test-tooltip-escaping.php` checks the helpers, the three tooltips and the repository-wide guard.

### Fixed
- **Canonical Links:** `<link rel="canonical">` was written only by the article renderer, so structure and listing views — category lists, glossary, catalog, guestbook, search and old `id=` URLs — carried none, while `og:url` was built from the request URL and could name a different URL than the canonical. The canonical URL is now resolved once after content parts and modules have rendered and is used for both tags: a structure or article override (`acat_canonical`, `article_canonical`) wins, then a module supplied `$content['opengraph']['url']` (shop detail page), then content part pagination, then the article alias or the structure alias. A structure that shows its only article implicitly keeps the structure URL, the bare site root stays its own canonical URL, and a structure without alias keeps its `id=` URL, so language-prefixed and slash aliases resolve unchanged. A relative `acat_canonical` no longer collapses to the site root (`ltrim('/')` trimmed a literal instead of the value). 404 responses carry `robots` `noindex` and `X-Robots-Tag: noindex, follow`, and generated URLs no longer follow the request host casing.

## [2.0.0-beta.7] – 2026/11/25

### Security
- **CommonMark HTML and Autolink Parsing:** `league/commonmark` is updated to 2.10.9. A real HTML tag that follows a backslash-escaped `<` or a code span is no longer rendered as text, and a GFM URL autolink that hits a PCRE backtracking or recursion limit is left as text together with any later URL autolinks in the same paragraph. Attribute names are converted to lowercase so `{Title=a title=b}` merges into `title="b"`, and `attributes/allow` matches entries case-insensitively. Closes GHSA-jj45-w5cj-2hc8.

### Changed
- **Dependencies:** TinyMCE is updated to 8.11.0. Dialogs opened inline from the toolbar stay at the top of the window, the caret can be placed and content removed around accordions, `editor.insertContent` keeps inline formatting when the selection covers the whole block, and Table Properties no longer drops cell spacing, border width or caption when fields are hidden through `table_appearance_options`.

## [2.0.0-beta.6] – 2026/11/25

### Security
- **Random Image Archive Visibility:** `img/random_image.php` served any image found in a directory below the private file archive, ignoring the file record. Files in the archive are now filtered through the same public, active, non-trashed and anonymous `f_granted=0` rule as `_getFileInfo()`, so an unregistered or private image is never returned. Directories outside the archive keep working. A request that already carries a logged-in frontend session may also receive granted images and is sent with no-cache headers. The useless `mt_srand()` call is gone.
- **Glossary Template Traversal:** the Glossary renderer concatenated the stored `glossary_template` below the module template directory and read it with `file_get_contents()`, so a stored `../../../../index.php` disclosed deployment files. The name is resolved through the new `phpwcms_template_file_path()`, which requires the canonical file to stay inside the template directory and rejects absolute paths, stream wrappers, traversal and symlink escapes.
- **Form Upload Active Types:** the distributed `content/form/.htaccess` blocked server scripts but not active documents. `.html`, `.htm`, `.xhtml`, `.svg`, `.xml`, `.js` and related types are denied too. The upload handler already rejects them through `form_upload_disallowed_extensions()`.
- **Password Reminder Tokens:** Content Part 28 replaced the account password during an anonymous reminder request and mailed the new value. The reminder now issues a single-use token, stores only its SHA-256 hash in `sysvalue`, expires it after one hour, and drops any older token for the account. The password changes only after the token is submitted with a new password (minimum 8 characters, entered twice); a used or expired token is rejected. Reminder and reset requests are rate limited per IP. Shipped templates use the new `{RESET_URL}` placeholder and no longer contain a password. A reset does not terminate other active frontend or backend sessions; those have to be logged out separately. `generic_string()` no longer reseeds the PRNG from the request time.
- **Ajax Toggle Authorization:** `include/inc_act/ajax_changer.php` toggled any column of any row for every logged-in backend user, including user administration flags. Toggles are limited to a whitelist of backend list columns, the id column is fixed per table, and the owner or permission rule of the screen that renders the toggle is enforced. Articles and content parts are limited to the owner, files to the owner unless the user has filecenter rights; structure and news toggles follow their sections (admin or article center, article center or news), user, usergroup, redirect, subscription, address and shop toggles require the matching permission. `usr_admin`, `usr_rechte` and similar columns are no longer reachable.
- **Form Export Authorization:** the non-API branch of `include/inc_act/act_export.php` checked login and CSRF but not the requested form, so any backend user could export the stored submissions and source IPs of any form id. The form must now belong to an article the user may edit; a validated direct-download API key still authorizes its own form.
- **Random Image Path Traversal:** `img/random_image.php` joined the unauthenticated `imgdir` parameter to `PHPWCMS_ROOT` and removed `../` once, so a value such as `....//` escaped the root. The value is resolved with `realpath()` through the new `phpwcms_image_dir_path()` and accepted only inside the root, which also rejects symlinks that leave it.
- **Frontend Image Grant Check:** `img/cmsimage.php` filtered only `f_public`, so images marked for logged-in frontend users (`f_granted=1`) were served anonymously. Both the numeric-ID and hash lookups add `f_granted=0` unless a frontend user session is logged in, matching `_getFileInfo()`. A backend session alone does not lift the restriction, so backend previews of granted images also return the empty image, and responses for a logged-in frontend user now carry no-cache headers.
- **Content Part 21 Local File Read:** the manual page address accepted `file://` and other local stream wrappers, and `include_url()` fetched the value with `file_get_contents()`, so an author could publish server files. Only `http` and `https` URLs are accepted when saving and in `include_url()`.
- **Private File Tooltip XSS:** the private file list and the file center rendered the file name and copyright into a tooltip that is inserted as HTML (`sanitize: false`). A copyright value such as `&lt;img onerror=...&gt;` survived `clean_slweg()` and `html()` and executed in an administrator session. Both values are double encoded now.
- **phpinfo Exposure:** the admin dispatch rendered `include/inc_tmpl/admin.phpinfo.tmpl.php` for `do=admin&p=15` without a permission check, so any logged-in backend user could read server paths, PHP configuration and extensions. The page now requires `usr_admin = 1`.
- **Article Ownership:** backend article, content part and visibility writes require article ownership now. Non-admin users can only save articles they own; the read path already filtered by `article_uid`, but the save, content part, type-change, move, insert and visibility actions updated by id without an owner clause. Administrators keep unrestricted access, and the new `artall` usergroup (revision `r567`) grants main-editor rights to selected users. Editing never transfers ownership: content parts keep their creator (`acontent_uid` is set on insert only) and an admin save without an owner selection keeps the stored article owner. The article and content part forms render read-only, including scripted submits, when the user may not save. Existing installations that rely on shared editing can set `$phpwcms['article_ownership'] = 0` to restore the previous behavior.
- **Private Storage Split:** `tmp`, `cache`, `log`, `backup` and `form` no longer live below the document root. `$phpwcms['storage_path']` (default `../phpwcms-storage`) points at a storage tree with mode `0700`; `default.inc.php` derives `PHPWCMS_STORAGE_ROOT`, `PHPWCMS_TEMP`, `PHPWCMS_CACHE`, `PHPWCMS_BACKUP`, `PHPWCMS_FORM` and `PHPWCMS_LOGDIR` from it. Private writers fail closed instead of falling back into `content/`. Revision `r565` moves existing data and leaves a deny file in a directory that could not be fully moved.
- **Form Uploads Are Private:** uploads are stored in `<storage_path>/form/` with mode `0600` and served only through the signed controller `formfile.php?t=<token>`. Tokens use `$phpwcms['form_token_key']` (fallback `db_pass`), so links keep working from any IP but break when the database password changes. `folder=` is an optional subdirectory below the form storage; absolute paths and `..` are rejected. Links in mail sent before this change pointed at `content/form/` and no longer resolve.
- **Default-Deny Web Server Configuration:** `.htaccess`, `_.htaccess`, `nginx.conf` and `web.config` deny `content/{tmp,cache,log,backup,form}`, internal `include/` directories, `upload/`, `tests/`, hidden files and sensitive extensions, and serve only an explicit public allowlist. Backups are no longer downloadable through `setup/upgrade.php?download=`; retrieve them over FTP/SSH.

### Fixed
- **Concurrent Backend Sessions:** every installation on one host used the same default `PHPSESSID` cookie, and cookies ignore the port, so two distinct backends at neighbouring paths or ports replaced each other's session on every request. The session cookie name is now derived from the database name and table prefix (`phpwcms_session_name()`, seeded from `db_table` and `db_prepend`), so moving the installation directory keeps sessions; renaming the database changes the name. `$phpwcms['session_name']` overrides it. Existing sessions use the old cookie name and require a new login after the update; the stale `PHPSESSID` cookie is expired on the next session start. If a session is already active before phpwcms applies the name (`session.auto_start=1`), the installation logs a warning and keeps the shared name. Setup and the standalone upgrader derive their cookie name from the installation directory (the backend uses the database name and prefix) and set `HttpOnly`, `SameSite=Lax`, a cookie path scoped to the installation and `Secure` when PHP sees a direct HTTPS request.

### Added
- **Backend Security Check:** Admin → Security Check (`p=20`) scans the private storage tree, the legacy `content/` directories, the per-directory protectors and the root server configuration, and repairs the safe subset (creates missing private directories and deny files) without deleting user data. Needed because the updater's `SKIP_PATHS` skip `content/`, `upload/`, `filearchive/`, `include/config/` and `setup/`, so protectors there are never refreshed by an update.

### Changed
- **Backend Navigation:** page layout, templates, template translations and custom content parts moved from Admin into a dedicated Design section, available with the matching design permission. System Update, Security Check, phpinfo, flush image cache and move deleted files moved into a superadmin-only System section; delegated admins no longer get the two maintenance actions.
- **Updater Paths:** the update engine and `setup/upgrade.php` keep backups and temporary files in `<storage_path>/backup/` and `<storage_path>/tmp/`, create them with `0700`/`0600`, and the upgrade form accepts a `storage_path` override. The unused `content/less/` directory is removed.

## [2.0.0-beta.5] – 2026/11/18

### Security
- **Form Upload Extension Check:** the public Form upload validated `which_ext()` of the raw multipart name but stored `sanitize_filename()` of it, so a name such as `marker.php.` had no extension for the deny list, and the cleaning removed the trailing dot, storing it as `<time>_marker.php` under `content/form/`. The PHP opening tag scan read only the first 8192 bytes, and the folder's `.htaccess` is inert when the web server runs with `AllowOverride None` (the stock Debian Apache default). The extension check and both accept/exclude regexps now run against the stored file name, so the trailing-dot name is denied as `.php`. The deny list also covers `php2`, `php6`, `php9`, `shtml` and `shtm`, the PHP opening tag scan reads the whole file in chunks instead of the first 8192 bytes, and the stored name carries a random component so it is no longer derivable from the response time. Revision `r563` quarantines existing uploads with an executable extension: it moves them, renamed with a `.quarantine` suffix, from `content/form` into `content/tmp/.form-upload-quarantine/<timestamp>/` and reports the list, so an administrator can review and restore them instead of losing them to a silent delete.

### Added
- **Installation-Owned Config Files:** `include/config/{conf.indexpage.inc.php,conf.template_default.inc.php,feeds.ini.php,sitemap.custom.ini,sitemap.custom.php,iptc.inc.php}` belong to the installation now. Only their `dist.*` templates are tracked, shipped in a release and replaced by an update. The setup wizard seeds copies of the five editable files; `iptc.inc.php` remains optional, and a missing required file falls back to its `dist.*` template through `phpwcms_user_config_path()`.

### Changed
- **Release Packages:** `build/make-release.sh` no longer ships the installation-owned config files and aborts when one reaches the staging directory. `include/config/custom_settings.php` (a cmsGo! leftover that no code loaded) is removed.
- **Upgrade Script:** the post-upgrade revision run bootstraps `PHPWCMS_ROOT`, `PHPWCMS_TEMP` and the database connection itself, skips with a logged reason when the table prefix does not match, and reports skipped revisions in the web log instead of "completed".

### Fixed
- **Index Page Template Reset on Update:** a database revision used to seed the index page row from a release-shipped `conf.indexpage.inc.php`, which a file deploy had overwritten with the dist default. That reset the index page template to the default template (GH #397). Revision `r562` now reads only the installation's own file and keeps the previously selected template. It also verifies the stored template: an ID that does not exist or is trashed is reset to `0` and logged with a hint to select the intended template again.

## [2.0.0-beta.4] – 2026/11/15

### Security
- **Host Header Poisoning of Mailed Links:** `get_url_origin()` believes `X-Forwarded-Host` only when the request comes from a `trusted_proxies` entry, validates the resulting host (RFC 3986 reg-name, label and port limits) and honours the new `$phpwcms['trusted_hosts']` allowlist. Every mailer that embeds an absolute link — password reminder, form double opt-in, newsletter verification, guestbook notification, e-card, profile notifications, feed import status and the backend newsletter send — now uses `phpwcms_mail_site_url()` and skips the mail when the site URL was derived from an unverified request host. The setup wizard now stores the detected URL in `site` when the field is left empty, so a fresh install has a canonical host; a URL entered by the operator must be an absolute `http(s)` URL without credentials, query or fragment and is stored with a normalised trailing slash. Closes GHSA-x5fx-f274-39p8.
- **Local File Disclosure via Form Attachments:** only a field declared as `upload` may carry `folder`, `name` and `attachment` metadata. The resolved file must exist and pass `realpath()` containment inside `PHPWCMS_ROOT`. Array POST values keep their values but never their keys, and the same gate protects the error-path file deletion. Closes GHSA-9mvh-hxj5-9fgg.
- **Newsletter Recipient Values:** `build_email_text()` escapes `###RECIPIENT_NAME###` and `###RECIPIENT_EMAIL###` when building the HTML part, so a subscriber name cannot inject markup into the newsletter body before it is converted to the plain text alternative.
- **SVG Metadata Parsing:** `SVGMetadataExtractor::getMetadata()` strips the DOCTYPE textually before a parser sees the file and passes `LIBXML_NONET` to `simplexml_load_string()`. External, parameter and notation entities are refused, and any unresolved entity reference invalidates the image. Adobe Illustrator files that declare their SVG namespaces as inline entities keep working, because their literal entity values are substituted before the declaration is dropped.
- **Inline Download of Uploaded Files:** Inline rendering is now limited by an extension allowlist (raster images, PDF, plain text/CSV, audio and video); every other extension is delivered as attachment. The stored MIME type, which is client controlled at upload through `X-Mime-Type` and `$_FILES`, no longer decides the disposition: `dl_file_resume()` re-detects the type with `fileinfo` and falls back to attachment when the detected type can execute scripts. `download.php?file=` ignores the `?type=` parameter for inline responses, sends `Content-Disposition` on the iOS range download path, and both delivery paths send `X-Content-Type-Options: nosniff`. Closes GHSA-rmf4-vf3j-hq8g.

### Added
- **PHP 8.5 Analysis Target:** `make phpstan-analyse-85`, `composer phpstan:8.5` and `.phpstan/phpstan-php85.neon` analyse the codebase against PHP 8.5. The 8.5 stubs type `session_get_cookie_params()['samesite']` as never falsy, so the single resulting finding is tracked in `.phpstan/phpstan-baseline-php85.neon` and the Lax default stays.
- **Changed-Files Archive Targets:** `make changed-archive FROM=<ref>` and `scripts/changed-archive.sh` / `scripts/changed-archive.ps1` pack the `HEAD` state of every file changed since a tag or commit, skipping deleted files, for lean release uploads. `ARCHIVE_FORMAT=zip` selects ZIP instead of `.tar.gz`.

### Changed
- **Vendor Patches:** `build/patches/` now carries the unreleased upstream HTML Purifier fixes — no `E_USER_ERROR` deprecation on PHP 8.4, spaced `aspect-ratio` and `border-radius` values that survive purification, `data:` URI rejection when no temp file can be created, `list-style` image URL case — and the UniversalFeedCreator fix that renders `<enclosure>` for RSS 2.0. Each patch documents its upstream commits, the excluded changes and the apply command; re-apply them after `composer install` or `composer update`.

### Fixed
- **Shop Checkout Payment Methods:** The preferences expose six payment methods but the frontend whitelist knew four, so enabling only PayPal or credit card left checkout without any option. Every enabled method is offered now, labels for both ship with the templates and fall back to a readable key for custom templates, orders re-check the chosen method against the current options, and the accepted card brands are whitelisted before they are stored. Prepayment is labelled "Advance payment" instead of "Cash with order".
- **Form Fallback Subject:** A form saved without a subject passed the site URL as `substr()` length, a `TypeError` on PHP 8 that returned HTTP 500, sent no mail and left the upload orphaned in `content/form/`. The fallback subject is the parsed site host now.

## [2.0.0-beta.3] – 2026/11/13

### Security
- **PHP Injection via Translation Tokens:** `i18n_substitute_text_token()` escaped apostrophes but not a preceding backslash, so an article editor could close the generated PHP string in `template/template_lang/` and execute code when the file was included. Entries are now written with `var_export()`, tokens containing control characters or more than 1024 characters are rejected, and generated language files stop growing above 1 MiB. Both limits are configurable through `i18n_token_max_length` and `i18n_lang_file_max_size`. See GHSA-xw8p-7592-hg99.
- **Setup Config Writer:** `write_conf_file()` emits string values with `var_export()` instead of wrapping hand-escaped text in quotes; the local `escape_quote()` helper is gone.

### Added
- **Index Page as Article Category:** The index page is stored as the regular article category row `acat_id = 0`, so it can be edited and ordered like any other category. `include/config/conf.indexpage.inc.php` remains a fallback and readable mirror. Revision `r562` seeds the row for existing installations.
- **Native AVIF and WebP Support:** AVIF and WebP files can be uploaded, processed and used like JPEG or PNG; the image extension integrity checks cover both formats.
- **Required PHP Extensions Enforced:** Setup and the updater now verify the extensions listed in `composer.json` and abort before changing files or the database. Setup requires PHP 8.4, matching the Composer platform check.
- **`clean_plain_utf8()` Helper:** New charset helper preserves valid UTF-8 and converts other input, used for UTF-8 and JSON output paths.
- **Docker:** The web image installs `bcmath`.

### Changed
- **voku/portable-utf8 Modernization:** Legacy charset converters, `strip_tags()` wrappers and entity decoding in core and setup now use the UTF-8 helpers; URL alias and slug generation is rebuilt on the same library. The legacy `ConvertCharset` class is dropped.
- **voku/anti-xss Filtering:** XSS filtering and HTML cleanup now use `voku/anti-xss`.
- **Image Zoom:** `image_zoom.php` is modernized and ships its recommended CSS inline; the HTML tag gets a `lang` attribute.
- **Duplicate Definitions Removed:** Obsolete `function_exists()` guards and duplicated function definitions are gone.

### Fixed
- **Filebrowser 500 on Upload:** The filebrowser includes the missing Tom Select assets, passes file tags through a hidden input and sanitizes `file_tags`, `file_longinfo` and `file_copyright` against literal `undefined`. Fixes #394.
- **PHP 8.5 Deprecations:** Reading of `$http_response_header` is replaced with `http_get_last_response_headers()`; `imagedestroy()`, `finfo_close()` and `curl_close()` calls become `unset()`; the dynamic `FeedItem::$updateDate` write is removed.
- **Forms, Markdown and Replacers:** A custom form anchor is no longer ignored when no jump target is set, `parse_markdown()` passes UTF-8 to CommonMark, and captured `{IMAGE*}` / `{RANDOM_*}` values are escaped.
- **Legacy IPTC Charset:** IPTC data without a 1:90 tag is decoded as Windows-1252 through `makeCharsetConversion()` instead of the deprecated `utf8_encode()`.
- **Deprecated Replacers:** Legacy replacer handling is hardened and no longer raises notices.

### Dependency Updates
- **Dependency Refresh:** `phpmailer/phpmailer` 7.1.1 -> 7.2.0, `phpoffice/phpspreadsheet` 5.10.0 -> 5.11.0, `tinymce/tinymce` 8.10.1 -> 8.10.2, `netcarver/textile` 4.1.8 -> 4.1.9, `guzzlehttp/psr7` 2.13.2 -> 2.13.3, plus the current `simplepie/simplepie` and `roave/security-advisories` snapshots. Constraints state the installed versions as caret ranges.

## [2.0.0-beta.2] – 2026/11/01

### Changed
- **PHP 8.4 Baseline:** Raised the minimum PHP version from 8.2 to 8.4 across `composer.json` (`platform` 8.4.27, `require` `>=8.4`), `setup/upgrade.php` (`MIN_PHP_VERSION`), the `Dockerfile` (`php:8.4-apache`), the Makefile PHP fallback, README badges and the documentation set. PHP 8.2 reaches end of life on 2026-12-31.
- **PHPStan Runs on PHP 8.4:** Pinned `phpVersion: 80400` in `.phpstan/phpstan.neon` so analysis matches the runtime target; full codebase still passes at level 5.
- **Composer Dependencies:** `enshrined/svg-sanitize` 1.0.0 → 1.1.1, `netcarver/textile` 4.1.5 → 4.1.6 (constraints lifted to caret ranges), `tinymce/tinymce` 8.9.3 → 8.10.1, `league/commonmark` 2.10.3 → 2.10.7, `php81_bc/strftime` 0.7.6 → 0.7.7, `phpstan/phpstan` 2.3.1 → 2.3.4, plus transitive `guzzlehttp/*`, `nette/*`, `maennchen/zipstream-php` and the `mklkj/tinymce-i18n`, `simplepie/simplepie`, `roave/security-advisories` dev snapshots.
- **Node Dependencies:** `ace-builds` 1.44.0 → 1.45.2, `bootstrap-icons` 1.13.1 → 1.13.2, `flag-icons` 7.5.0 → 7.6.0, `video.js` 8.24.1 → 8.24.2. Added `engines.node >=22`. Major versions (`dropzone` 6, `jQuery` 4, `video.js` 10) intentionally not adopted.
- **Redundant Polyfills Dropped:** Removed the explicit `symfony/polyfill-php73`, `php74`, `php80`, `php81`, `php82`, `php83`, `php84` and `polyfill-mbstring` requirements — all superseded by PHP 8.4 and the required `mbstring` extension. `symfony/polyfill-php80` remains as a transitive dependency of Guzzle, PSR-7 and CommonMark; `php81_bc/strftime` is kept because `strftime()` is not part of PHP 8.
- **Package Version:** `package.json` and `package-lock.json` now report `2.0.0-beta.2`, matching the release.

### Fixed
- **Unauthenticated `.phtml` Upload Leading to Remote Code Execution (Critical, CWE-434, CVE-2026-110025):** The public Form content part (`cnt23.article.inc.php`) validated uploads against a configurable extension denylist that did not cover `.phtml`, `.pht`, `.phar` or `.phps`, while `content/form/.htaccess` denied only `*.php`. An unauthenticated visitor could upload a `.phtml` file into the web-accessible `content/form/` folder and execute it on any server mapping that extension to the PHP handler. The default denylist now covers the script and executable extensions and is enforced unconditionally regardless of a form's `accept`/`exclude` settings, every upload is additionally verified by MIME type (`fileinfo`) and PHP opening-tag detection, and `content/form/.htaccess` denies all script and executable extensions, disables the PHP engines and sets `X-Content-Type-Options: nosniff`. Fixed in commit `8571cb47d`, first shipped with 2.0.0-beta.1; backported to 1.9.50 and 1.12.4. Reported by capivara-research. See [GHSA-2c7r-324f-fxm4](https://github.com/slackero/phpwcms/security/advisories/GHSA-2c7r-324f-fxm4) and [VulDB 417752](https://vuldb.com/vuln/417752).
- **PHP 8.4 Deprecations:** Removed the now-deprecated `curl_close()` calls in `setup/upgrade.php`, `include/inc_lib/update/update.api.php` and `include/inc_module/mod_feedimport/inc/functions.inc.php` (no-ops since PHP 8.0).
- **Obsolete `sysvalue_tstamp` Column and Bad Behavior Table:** The revision engine now drops the leftover `sysvalue_tstamp` column (`NOT NULL DEFAULT '0000-00-00 00:00:00'`, which made the revision marker INSERTs fail under strict `NO_ZERO_DATE`) before any marker insert, and `r554` also removes the `phpwcms_bad_behavior` table left from the Bad Behavior library removed in 1.5.

## [2.0.0-beta.1] – 2026/10/11

### Added
- **In-App Self-Update Engine:** Added a comprehensive automated update management engine in the administration backend (**Admin -> System Update** / `phpwcms.php?do=admin&p=18`).
  - Queries latest release packages directly from GitHub releases via the GitHub API.
  - Performs automated pre-update database dumps and file backups into `content/backup/`.
  - Supports staged, atomic file replacement with automated maintenance mode during the update process and automatic rollback on failure.
  - Verifies package integrity using `.update-manifest` files while preserving user configurations (`conf.inc.php`), `.htaccess`, `robots.txt`, and file archives.
- **Standalone Upgrade Tool (`setup/upgrade.php`):** Added an interactive CLI and web-based updater script capable of running database migrations (up through revision r561) and system upgrades independently of the main application. CLI flags: `--force`/`--reinstall` and `--allow-unverified` for legacy packages without an update manifest.
- **Database Revision r559:** Created `phpwcms_update_log` table for auditing update operations, and added `phpwcms_mailtemplates` table with group permissions (`admmailtpl`).
- **Master Email Layout & System Templates:** Added visual template management for system notification emails (**Admin -> Email Templates**).
  - Features modular sub-templates (`mail_layout`, `mail_header`, `mail_footer`) for custom branding.
  - Standardized modern responsive HTML layouts with localized greetings, notes, and signature footers.
  - Multi-charset support ensuring JSON template data encodes cleanly to `PHPWCMS_CHARSET`.
- **Cryptographic Whitelabel Branding:** Built-in whitelabel branding engine with cryptographic key verification, allowing customizable brand names, logos, links, copyright, and admin interface theming.
- **OAuth2 Refresh Token Generator CLI (`bin/get-oauth-token.php`):** Added a standalone CLI utility to obtain Google and Microsoft Azure XOAUTH2 refresh tokens with automated local callback capture and manual fallback.
- **AI Crawler Policy & LLM Context Standards:**
  - Added root-level `ai.txt` and `example.ai.txt` with bot-specific crawling rules, internal path protection (`/login.php`, `/filearchive/`, `/include/`, `/setup/`), and an EU TDM Article 4(3) reservation notice.
  - Added `llms.txt` and `example.llms.txt` adhering to the llmstxt.org specification, providing LLMs with project overviews, architectural maps, technical specifications, and development guidelines.
- **Full Multilingual Localization Parity:** Achieved 100% translation parity across all 35 supported European, regional, and Asian language packs, covering User Management, Messaging, Cookie Consent v3, Custom Content Parts, and the File Archive.
- **Bootstrap 5 UI Modernization:**
  - Implemented a centralized `data-confirm` modal dialog system replacing native browser `confirm()`.
  - Converted checkbox settings to accessible toggle switches across backend forms.
  - Added password visibility toggles with password manager attribute overrides (`data-1p-ignore`, `autocomplete="off"`).
  - Upgraded legacy FontAwesome markup across all backend templates to native FontAwesome 7 syntax.
  - Standardized list action button groups and table controls.
- **Backend Color Theme (Auto / Light / Dark):** Added color theme switching with automatic system detection, light, and dark modes, persisted in user profile variables (`usr_vars`), cookie, and localStorage.
- **Base Font Scaling:** Scaled backend root font size to `.875rem` for improved UI compactness across all interface components.
- **Docker Development Environment:** Added root-level `Dockerfile`, `docker-compose.yml`, and `.dockerignore` providing a complete local PHP 8.2 Apache environment with MariaDB 10.11, phpMyAdmin, Mailpit email capture (`:8026` Web UI, `:1026` SMTP), and the full graphics conversion toolchain (ImageMagick, GraphicsMagick, NetPBM, Ghostscript, Imagick, and GD).
- **Setup Database Auto-Creation & Auto-Detection:** Added automatic interactive database creation in setup when connecting to a server where the target database does not exist yet, alongside socket/port detection, timezone detection, browser language auto-detection, and auto SSL support.
- **Prism.js Highlighting Support:** Added modern code highlighting templates (`JavaScript-Prism.tmpl` and `PHP-Prism.tmpl`) under `template/inc_cntpart/code/example/` using Prism.js.
- **CodeQL Configuration:** Added `.github/codeql/codeql-config.yml` to exclude third-party vendor directories from security scans.
- **Complete Reference Documentation:** Added a 94-page documentation set under `docs/` covering concepts, requirements, installation and update paths, administration, backend, frontend rendering and replacement tags, templates, all 37 content part types and every shipped module. Ships `docs/llms.txt` (curated index with descriptions) and `docs/llms-full.txt` (all pages in one file) for AI agents, plus the authoring tooling in `docs/_authoring/` (format contract, `linkcheck.php`, `gen-llms.php`).

### Changed
- **PHP 8.2+ Architecture & Type Safety:** Comprehensive static analysis pass using PHPStan Level 5 across the entire codebase (1,157 files passing with 0 errors).
- **Hardened Asset Streaming:** Refactored updater asset downloads to use `stream_copy_to_stream` with strict HTTP 200 validation to prevent corrupt or partial file writes on non-200 responses.
- **Isolated Browser Functions:** Scoped local tree-rendering functions in `articlebrowser.php` with `articlebrowser_` prefix to eliminate global symbol table collisions with `admin.functions.inc.php`.
- **Typographic Language Standards:** Enforced typographic single quotes (`’` U+2019) for single-quoted strings and language-specific typographic double quotes (`„ “` German, etc.) across translation dictionaries.
- **Setup Navigation & Stepper Alignment:** Aligned all setup step headlines and card headers with the 1–7 numbered sequence of the stepped navigation wizard.
- **Setup Table Creation Workflow:** Improved setup database initialization to execute table creation immediately upon form submission and pre-fill the creation checkbox on empty databases.
- **Enhanced PHPMailer OAuth2 Integration:** Intercepted constructor validation errors to prevent error erasure during `preSend()`, supported exception options in `PhpwcmsMailer`, and preserved custom port and encryption settings for Google and Azure.
- **CDN Loading for Highlighters & Polyfills:** Modified SyntaxHighlighter, Prism.js, and legacy IE polyfills to load from CDN by default with local file fallbacks.
- **Release Identity 2.0.0-beta.1:** `PHPWCMS_VERSION` now reads `2.0.0-beta.1` (release date 2026/10/11, revision r561) in `include/inc_lib/revision/revision.php`, the standalone update API fallback, `package.json` and `package-lock.json`. The update engine already strips pre-release suffixes when comparing installed versions.
- **README Modernization:** Added release and revision badges plus a current-state line, extended the directory map with `docs/`, `tests/` and `bin/`, added a documentation section with entry points and the llms files, documented the local-first upgrade on a new table prefix (Method 4) including the subdomain switchover, and corrected the System Update URL (`p=18`) and the phpMyAdmin container credentials.
- **Composer Dependencies:** `tinymce/tinymce` 8.9.2 → 8.9.3, `phpstan/phpstan` 2.2.16 → 2.3.1, `roave/security-advisories` to the current snapshot; constraints kept at the installed versions (`^8.9.3`, `^2.3.1`).
- **Architecture Maps:** Refreshed the generated codebase map (`CLAUDE.md`), dependency graph (`DEPENDENCIES.md`) and `stacklit.json` — 129 modules / 257k lines after the documentation tree was added.

### Fixed
- **Migration Concurrency & Authentication:** Gated database migrations behind validated admin login and session checks, preventing concurrency race conditions and unauthorized schema adjustments.
- **Email Regex ReDoS (High):** Optimized the email validation pattern in `include/inc_js/phpwcms.js` to prevent potential Regular Expression Denial of Service (ReDoS) backtracking attacks. Added support for plus-addressing (`user+tag@domain.com`).
- **DOM XSS in Ads Module (High):** Cast input dimension fields (`width` and `height`) to integers using `parseInt()` in `include/inc_module/mod_ads/template/ads.js` before writing them to the document context via `document.write()`.
- **PHP 8.2 Database Exceptions in Setup:** Guarded setup table creation and seed data inserts with `CREATE TABLE IF NOT EXISTS`, `INSERT IGNORE INTO`, and exception handling to prevent uncaught `mysqli_sql_exception` fatal errors on existing tables or duplicate entries.
- **Input Group Element Heights:** Removed custom `.input-group-text` padding override in `phpwcms.css` that caused input group addons and buttons to render taller than standard text inputs.
- **Revision r554 Migration on Missing Tables:** Added table existence check in `phpwcms_revision_r554_update_datetime()` so migrations safely skip deprecated or optional tables without throwing missing table errors.
- **Content Part 1 `{IMAGE_HEIGHT}` Tag:** The Text w/image renderer filled the template tag with the configured image width instead of the height; templates using both `{IMAGE_WIDTH}` and `{IMAGE_HEIGHT}` received a doubled width value.
- **PHPStan Level 5 Clean:** Removed the provably-dead `DB_PREPEND` emptiness guard in `_dbNormalizeTable()`, checked the `realpath()` result before use in the documentation link checker, dropped three redundant `$configFile` checks in the standalone updater and stripped trailing whitespace plus the closing tag from the shop content part form. The baseline was regenerated at the current analyzer version with an unchanged identifier profile.

### Removed
- **GD 1.x Legacy Support:** Removed deprecated GD 1.x option from setup media configuration and core image library fallback lists in favor of GD2.
- **Obsolete Language Fragments:** Removed redundant `lang.pp.inc.php` and `lang.ext.inc.php` includes in `login.php`, `phpwcms.php`, `articlebrowser.php`, and `fileinfo.php` (already merged into main `lang.inc.php` language packs).
- **Unused Local Polyfills and Libraries:** Deleted legacy library directories to reduce repository bloat (`syntaxhighlighter`, `html5shiv`, `respond`, `swfobject`, `ie7-js`, and `nonverblaster`).

### Security
- **npm Audit Clean (36 advisories resolved):** All findings traced to `cookieconsent2@1.0.10-2` misdeclaring `gulp ^3.9.0` as a dependency, which pulled a vulnerable build-only tree (`gulp` 3.9, `node-sass`, `request`, `lodash`, `tar`, `semver` and more — 4 critical). The one file the asset build consumes is now vendored at `template/lib/cookieconsent2/cookieconsent.js`, `include/build/build-js.js` reads it locally, and the dependency is dropped; a rebuild produces a byte-identical `cookieconsent.min.js`. `@xmldom/xmldom` (via `video.js` → `mpd-parser`) was bumped as well. `npm audit` reports 0 vulnerabilities; `composer audit` is clean too.
- **Known Accepted Risk — CKEditor 4.22.1:** The vendored editor under `include/inc_ext/ckeditor/` remains on the last free release. Version 4.23+ is commercial LTS only, so CVE-2024-24815 stays unfixed; TinyMCE 8 is the default editor and CKEditor 4 remains an optional legacy choice. Recorded in `doc/codebase-scan-2026-10-11-dependency-audit.md`.

---

## [2.0.0-dev] – 2026/07/20

### Added
- **v2-dev branch**: New development branch `v2-dev` tracking the next major release of phpwcms.
- **Backend dashboard support section**: Added language-specific heading via `$BL['be_dashboard_support']` across all 7 backend language packs (de, en, es, fr, it, nl, pl) replacing a hardcoded PHP ternary.
- **Installer config support settings**: Added `$phpwcms['support']` variable to setup config templates (`setup.conf.inc.php`, `setup.func.inc.php`).

### Changed
- **Branding – login page**: Removed company name suffix from the copyright footer in `login.php`; now reads `Oliver Georgi.`.
- **Branding – HTML header comment**: Restored the standard open-source attribution comment block (`PHPWCMS_HEADER_COMMENT`) from `v1.10-dev` in `include/inc_lib/default.inc.php`.
- **Branding – README maintainer badge**: Updated badge from "pixels & points" to "Oliver Georgi".
- **Backend logo**: Replaced logo asset (`img/phpwcms-logo.svg`) with the official phpwcms SVG brand mark.
- **Backend header**: Restored backend header bar to white background (`#FFFFFF`) with standard gray link styling.
- **Backend sidebar**: Applied deep slate-blue (`#2b3e51`) background to the sidebar/left column with matching hover and border tones.
- **FontAwesome stylesheets**: Merged `fontawesome.brands.min.css`, `fontawesome.regular.min.css`, `fontawesome.solid.min.css`, and `fontawesome.min.css` directly into `phpwcms-fontawesome.css` (and its `.min.css` counterpart) to eliminate nested `@import` rules causing out-of-order glyph loading.

### Fixed
- **CSS icon glyphs**: Replaced raw UTF-8 FontAwesome private-use characters in `phpwcmsspecial.min.css` with safe backslash-escaped hex CSS values (e.g. `\f073`) to prevent corruption under non-UTF-8 served stylesheets.
- **MIME types and charset**: Enabled font/media MIME type definitions and `AddCharset UTF-8` directives for `.css`/`.js` in both `.htaccess` and `_.htaccess`.
- **German umlaut corruption**: Replaced literal `ü` in `include/inc_tmpl/admin.groups.tmpl.php` with the HTML entity `&uuml;` to prevent UTF-8 → ISO-8859-1 garbling in success messages.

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
