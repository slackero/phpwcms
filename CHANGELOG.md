# Changelog

All notable changes to this project will be documented in this file.

## [1.12.14] - 2026-12-30

### Changed
- **Composer Dependencies:** `league/commonmark` 2.11.1 → 2.13.0, `league/oauth2-client` 2.10.0 → 2.10.1, `netcarver/textile` 4.1.19 → 4.1.20, `phpmailer/phpmailer` 7.5.0 → 7.5.3, `phpoffice/phpspreadsheet` 5.13.0 → 5.14.0 and transitive `guzzlehttp/guzzle` 8.8.1 → 8.9.1, `guzzlehttp/psr7` 3.7.0 → 3.8.0, `guzzlehttp/promises` 3.2.0 → 3.3.0 and `nette/utils` 4.1.6 → 4.1.7. Constraints state the installed versions as caret ranges. Fixes advisories PKSA-xfng-ksst-nh51 / GHSA-5gh6-chcf-gvwv (CommonMark Embed fetching, medium), PKSA-pw3p-wnwk-mfk3 / GHSA-p23h-7qxh-jj2j (PHPMailer `base64EncodeWrapMB()`, medium) and PKSA-n1cr-865k-z8y6 / GHSA-hccp-p4jh-xqp3 (nette/utils `webalize()`, low); `composer audit` is clean.
- **Composer Dependencies:** `league/commonmark` 2.10.15 → 2.11.1, `mklkj/tinymce-i18n` 26.12.15 → 26.12.21, `phpstan/phpstan` 2.4.0 → 2.4.1. Constraints state the installed versions as caret ranges. CommonMark 2.11.1 fixes advisory GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1); `composer audit` is clean.

### Fixed
- **Backend symbol icons (#423):** the `img/symbole` SVGs are now 1:1 pixel reproductions of the original GIF icons. Same file names and canvas sizes, original colours and contrast, original plus/minus toggles, and only fully transparent or fully opaque pixels. The pale third-party vector recreations are gone; `img/symbole/README.md` documents the rule.
- **Broken article content visibility button:** `include/inc_tmpl/articlecontent.list.tmpl.php` referenced `img/button/visible_12x13_*.svg`, which never existed. The file is now shipped as a pixel-exact SVG, so the visibility toggle works again.
- **Backend button and calendar icons:** all `img/button` icons and the `img/dynCal` calendar buttons now use SVG files that are 1:1 pixel reproductions of the existing GIFs. Every reference in the backend, modules, help pages and JavaScript uses the `.svg` files, and the GIFs are removed. Custom templates or CSS that still reference the old `img/button/*.gif` or `img/dynCal/*.gif` paths must switch to `.svg`. `img/button/visible_12x13_*.svg`, which was referenced but never shipped, now exists.

## [1.12.13] - 2026-12-18

### Changed
- **Composer Dependencies:** `tinymce/tinymce` 8.11.1 → 8.12.0, `mklkj/tinymce-i18n` 26.12.7 → 26.12.15, `league/commonmark` 2.10.11 → 2.10.15, `netcarver/textile` 4.1.13 → 4.1.19, `phpoffice/phpspreadsheet` 5.12.0 → 5.13.0, `algo26-matthias/idna-convert` 4.2.2 → 5.0.0, `league/oauth2-client` 2.9.1 → 2.10.0, `guzzlehttp/guzzle` 7.17.4 → 8.8.1, `guzzlehttp/psr7` 2.13.7 → 3.7.0, `guzzlehttp/promises` 2.6.2 → 3.2.0. `netcarver/textile` 4.1.19 includes the fix for advisory GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2. Constraints state the installed versions as caret ranges.
- **Dependencies:** replaced the abandoned `greew/oauth2-azure-provider` with the Microsoft Entra ID provider from `ipwsystems/oauth2-entraid-provider` 2.0.0 (MIT), bundled in `include/inc_lib/classes/oauth2-entraid/` with its license. The provider class stays `IpwSystems\OAuth2\Client\Provider\EntraID`; constructor options are unchanged. Bundling removes its `guzzlehttp/psr7` 2.x pin, unblocking Guzzle 8 and `league/oauth2-client` 2.10.0. `composer audit` is clean.
- **Icons:** replaced the bundled FamFamFam Silk GIF/PNG icons with the SVG recreations from [nismo-camassia/famfamfam-silk-svg](https://github.com/nismo-camassia/famfamfam-silk-svg) v1.3.6 (CC BY 4.0). Backend, module and setup icon references now use `.svg`; the legacy file names are kept and the mapping is documented in `img/famfamfam/README.md`. The language flags in `img/famfamfam/lang/` are SVG too, taken from the `flag-icons` set used by phpwcms 2.
- **Backend icons:** replaced the `img/icons` and `img/symbole` GIFs with SVG assets from the same Silk set; phpwcms-specific layout, label and toggle graphics were redrawn as SVG. Dynamic paths for file type icons, tree toggles, pagination icons, media players and file-list templates now emit `.svg`. Old `.gif` paths under these directories are gone; custom templates or CSS that still reference them must switch to `.svg`. `extimg()` now returns `.svg` file names.

### Fixed
- **File manager subfolder paste (#410):** cut file IDs are passed to the folder listing again, so the paste action is rendered for subfolders; paste targets are validated server-side (root or an existing, non-trashed folder, and non-admins may only target their own folders).
- **File manager folder targets and bulk actions:** upload, folder creation/edit and file-move targets are validated instead of silently falling back to root; folder moves reject cycles. Bulk actions only affect file rows owned by the user unless the user is a full admin, file transfers require an existing active target user, and single-action ownership checks follow the same rule.
- **WYSIWYG plain textarea defaults (#411):** the plain-textarea path no longer reads an undefined `$wysiwyg_editor['id']`, a literal value `0` is kept, and missing or invalid `$phpwcms['wysiwyg_editor']` values resolve to TinyMCE while an explicit `0` still disables the editor.

### Security
- **Guzzle proxy header advisory (GHSA-jxpx-53gf-mvvw, high):** `guzzlehttp/guzzle` 7.17.4 → 8.8.1 and `guzzlehttp/psr7` 2.13.7 → 3.7.0 fix the CLI proxy header handling issue (affected >=7.0.0,<7.19.1 and >=8.0.0,<8.8.1; fixed in 7.19.1 / 8.8.1); `composer audit` is clean.
- **Textile quadratic backtracking advisory (GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2, medium):** `netcarver/textile` 4.1.13 → 4.1.19 fixes quadratic backtracking in note reference link tag handling (affected versions ≤4.1.16).
- **Vendor backports for GHSA-9fwh-fc64-58p8 (CVE-2026-111234, high) and GHSA-24jr-wwcr-xcgm (CVE-2026-142188, medium):** the shipped SimplePie 1.9.0 is patched locally to reject non-http(s) feed URLs in `File`, `Psr18Client` and `SimplePie::init()` instead of reading local paths, so redirects or feed discovery cannot expose files readable by the web server. The shipped HTMLPurifier 4.19.1 `URI.HostBlacklist` is patched to match host names case-insensitively. Affected upstream versions: SimplePie through 1.9.0 and HTMLPurifier through 4.19.1. No fixed Composer releases exist yet; both changes follow the upstream SimplePie commits and HTMLPurifier PR #504. Backports are covered by `tests/core/test-vendor-security-patches.php` and must be re-applied after `composer update` or `composer install` replaces the vendor tree.

## [1.12.12] - 2026-12-08

### Fixed
- **Web server hardening browser paths:** Apache, nginx and IIS denied `include/inc_act/`, so backend actions posted to `include/inc_act/act_structure.php` and other action endpoints answered 404. `include/inc_act/` stays reachable again, while the private engine directories remain blocked. The `cnt51` file-list popup, its map renderer `cnt51.map.php`, module template assets and the shop `api.shop.php` are reachable; the shop API exemption is limited to one module directory, so a nested `api.shop.php` stays blocked. The shipped `_.htaccess` also denies PHP and alternate PHP extensions in `content/`, `upload/`, `filearchive/`, `picture/` and `template/`, matching `.htaccess`.

## [1.12.11] - 2026-12-07

### Security
- **CSRF Validation:** `validate_csrf_tokens()` now validates every `POST` request, even with an empty body, validates the GET token for `GET`, and rejects other HTTP methods. Posted token names are limited to the generated form token and the `csrf_<32 hex>` pattern instead of being used as arbitrary session keys, and all token comparisons use `hash_equals()`. The AJAX connector requires a backend login and a CSRF token for cache flushes; `act_guestbook.php` requires article ownership or administrator permission for the requested guestbook.
- **Article Image File Binding:** the article editor accepted a foreign file id for the summary and list image and stored its hash, exposing private archive files through the public image cache. Bindings are now checked with `phpwcms_file_binding_sql()` and dropped when the file is not visible to the user. The same guard covers content parts 1, 2, 16, 27, 29, 31 and 50, custom file fields, news attachments and shop product images/files. `get_cached_image()` fails closed when an archive file has no active, public, non-restricted record, and image visibility lookups are memoized per request. Closes GHSA-h3r6-wcj9-5rx6.
- **Download and Media Endpoints:** `download.php?file=` only accepts 32-hex storage names, resolves the record through `_getFileInfo()`, ignores the client-supplied `type`, and always sends `Content-Disposition: attachment` for non-inline types including `ios=1`. `img/cmsimage.php` always queries the file record for a 32-character hash, caps resize dimensions at 4096, parses SVG with `LIBXML_NONET`, and sends `Content-Security-Policy: default-src 'none'; sandbox` plus `nosniff` for SVG. `img/mapimage.php` and `image_resized.php` confine paths to their public directories and clamp dimensions. Completes the GHSA-9wxr-jcrj-j6vc fix.
- **SSRF in Feed Import and Remote Includes:** `include_url()`, CP 22 RSS feeds, CP 18 URL checks and `mod_feedimport` use the new `phpwcms_assert_safe_url()`/`phpwcms_safe_http_get()` guard. Only `http`/`https` URLs are fetched, DNS results must be publicly routable, redirects are revalidated, and responses are size- and time-limited. Feed thumbnails are stored only after `getimagesize()` and MIME validation.
- **Template Traversal:** article summary templates and CP 8, 18, 22 and 23 templates are confined with `phpwcms_template_file_path()`; stored names are sanitized on save.
- **Feed Import Trigger and Permalink:** the trigger URL uses a per-feed CSPRNG secret instead of `md5(cnt_id . cnt_text)`, and imported permalinks/source-link labels are escaped and restricted to `http`/`https`. Completes the GHSA-6rq2-q6p6-m79v fix.
- **Email Header Handling:** form-mailer values reject CR/LF, the charset is allowlisted, and `$_POST['recipient']` is ignored in favour of the server-configured recipient; the referer check compares parsed hosts.
- **User Administration:** only superadmins may grant the administrator flag or modify existing administrator accounts; the update statement also requires `usr_admin=0` for non-superadmins.
- **CKEditor 4.22.1:** hardened CDATA parsing for CVE-2024-24815 without copying commercial 4.23+ code, with a regression test.
- **Web Server Rules:** Apache, nginx and IIS reject setup/setup.conf.inc.php, private template subdirectories, alternate PHP extensions in content, upload, archive, picture, template and img directories, and development files case-insensitively. `.htaccess` disables directory browsing, sends baseline security headers, and uses Apache 2.4/2.2 authorization syntax in directory deny files. The setup installer only downloads `conf.inc.php` before installation and sanitizes `db_prepend` to `[A-Za-z0-9_]`.

### Fixed
- **Form export values:** multi-value form results no longer crash XLSX export with `Unable to bind unstringable array`; arrays are flattened, named sub-values keep their key, and HTML/XLSX exports neutralize formula prefixes.
- **TinyMCE Editor Assets:** the default WYSIWYG editor loads TinyMCE and its language packs from `include/vendor/`, which the web server default-deny of 1.12.9 made unreachable, so the editor never initialized in the backend. `include/vendor/tinymce/` and `include/vendor/mklkj/tinymce-i18n/` are exempt again in Apache, nginx and IIS, the vendor deny file grants both paths and still blocks PHP inside them, the nginx and IIS public allowlists cover them, and `tests/web/path-protection.sh` checks both paths.
- **CP Images:** a payload saved without images no longer reads undefined keys or passes `null` to `count()`; `{IMAGE_COUNT}` is computed from the listed images.
- **Empty Content Part Payloads:** file list, e-card and form email content parts tolerate empty or foreign payload data instead of raising warnings.
- **Backend Dialogs:** confirm dialogs show literal `\n` and HTML entities correctly through `confirm_plain()`, `js_confirm_message()` and `html_js_confirm()`.
- **Profile Editor:** a stored WYSIWYG value of `0` now means the configured default editor, and profile saves merge `usr_vars` instead of replacing it.

### Changed
- **PHP Dependencies:** tinymce-i18n 26.11.2, SimplePie 1.9.0, PHPMailer 7.5.0, Textile 4.1.13, TinyMCE 8.11.1 and CommonMark 2.10.11; `composer audit` reports no advisories.

## [1.12.10] - 2026-11-26

### Security
- **Inline JavaScript escaping in the backend:** article and content-part titles reached the article structure list through `js_singlequote()`, which only HTML-encodes quotes. The HTML parser decodes `&#39;` before the inline handler is compiled, so a backend user below administrator could store `X'+((document.title='…'),'')+'` as an article title, content-part title, subtitle or comment and run script in an administrator's session when the list was opened, a row was hovered, or a delete action was confirmed. Inline handler values now use `js_inline_string()`, `Tip()` tooltip values use `js_tooltip_string()` so tooltip markup is shown as text, and `js_string()` covers `<script>` blocks, where it also neutralises `</script>`, U+2028 and U+2029. The private file confirms, the file category, newsletter, subscriber, template, page layout, module (ads, calendar, feed import, glossary, shop) and front-end link handlers were converted in the same pass, and `js_singlequote()` is deprecated. A regression test in `tests/core/test-tooltip-escaping.php` now fails when a new output path uses it.

## [1.12.9] - 2026-11-25

### Security
## [1.12.8] - 2026-11-18

### Security
- **Form Upload Extension Check:** the public Form upload validated `which_ext()` of the raw multipart name but stored `sanitize_filename()` of it, so a name such as `marker.php.` had no extension for the deny list, and the cleaning removed the trailing dot, storing it as `<time>_marker.php` under `content/form/`. The PHP opening tag scan read only the first 8192 bytes, and the folder's `.htaccess` is inert when the web server runs with `AllowOverride None` (the stock Debian Apache default). The extension check and both accept/exclude regexps now run against the stored file name, so the trailing-dot name is denied as `.php`. The deny list also covers `php2`, `php6`, `php9`, `shtml` and `shtm`, the PHP opening tag scan reads the whole file in chunks instead of the first 8192 bytes, and the stored name carries a random component so it is no longer derivable from the response time. Revision `r563` quarantines existing uploads with an executable extension: it moves them, renamed with a `.quarantine` suffix, from `content/form` into `content/tmp/.form-upload-quarantine/<timestamp>/` and reports the list, so an administrator can review and restore them instead of losing them to a silent delete.

## [1.12.7] - 2026-11-15

### Security
- **Host Header Poisoning of Mailed Links:** `get_url_origin()` believes `X-Forwarded-Host` only when the request comes from a `trusted_proxies` entry, validates the resulting host (RFC 3986 reg-name, label and port limits) and honours the new `$phpwcms['trusted_hosts']` allowlist. Every mailer that embeds an absolute link — password reminder, form double opt-in, newsletter verification, guestbook notification, e-card, profile notifications, feed import status and the backend newsletter send — now uses `phpwcms_mail_site_url()` and skips the mail when the site URL was derived from an unverified request host. The setup wizard now stores the detected URL in `site` when the field is left empty, so a fresh install has a canonical host; a URL entered by the operator must be an absolute `http(s)` URL without credentials, query or fragment and is stored with a normalised trailing slash. Closes GHSA-x5fx-f274-39p8.
- **Local File Disclosure via Form Attachments:** only a field declared as `upload` may carry `folder`, `name` and `attachment` metadata. The resolved file must exist and pass `realpath()` containment inside `PHPWCMS_ROOT`. Array POST values keep their values but never their keys, and the same gate protects the error-path file deletion. Closes GHSA-9mvh-hxj5-9fgg.
- **Inline Download of Uploaded Files:** Inline rendering is now limited by an extension allowlist (raster images, PDF, plain text/CSV, audio and video); every other extension is delivered as attachment. The stored MIME type, which is client controlled at upload through `X-Mime-Type` and `$_FILES`, no longer decides the disposition: `dl_file_resume()` re-detects the type with `fileinfo` and falls back to attachment when the detected type can execute scripts. `download.php?file=` ignores the `?type=` parameter for inline responses, sends `Content-Disposition` on the iOS range download path, and both delivery paths send `X-Content-Type-Options: nosniff`. Closes GHSA-rmf4-vf3j-hq8g.

## [1.12.6] - 2026-11-13

### Security
- **PHP Injection via Translation Tokens:** `i18n_substitute_text_token()` escaped apostrophes but not a preceding backslash, so an article editor could close the generated PHP string in `template/template_lang/` and execute code when the file was included. Entries are now written with `var_export()`, tokens containing control characters or more than 1024 characters are rejected, and generated language files stop growing above 1 MiB. Both limits are configurable through `i18n_token_max_length` and `i18n_lang_file_max_size`. See GHSA-xw8p-7592-hg99.

### Added
- **Native WebP Support:** WebP files can be uploaded, processed and used like JPEG or PNG; the image extension integrity checks cover the new format.

### Changed
- **Setup Config Writer:** `write_conf_file()` emits string values with `var_export()` instead of wrapping hand-escaped text in quotes; the local `escape_quote()` helper is gone.
- **IPTC Charset Handling:** The first IPTC conversion only tested validity and discarded its result; the data is now checked with `phpwcms_seems_utf8()` and converted once.

### Fixed
- **Legacy IPTC Charset:** IPTC data without a 1:90 tag is decoded as Windows-1252 through `makeCharsetConversion()` instead of the deprecated `utf8_encode()`.
- **PHP 8.5 Deprecations:** `imagedestroy()`, `finfo_close()` and `curl_close()` calls are replaced with `unset()`; `FEUSER_LOGIN_STATUS` is guarded against redeclaration; non-array article image data is normalized; the unused dynamic `FeedItem::$updateDate` write is removed.
- **Forms and Replacers:** A custom form anchor is no longer ignored when no jump target is set, `parse_markdown()` passes UTF-8 to CommonMark, and captured `{IMAGE*}` / `{RANDOM_*}` values are escaped.

### Dependency Updates
- **Dependency Refresh:** `phpmailer/phpmailer` 7.1.1 -> 7.2.0, `phpoffice/phpspreadsheet` 5.10.0 -> 5.11.0, `netcarver/textile` 4.1.6 -> 4.1.9, `tinymce/tinymce` 8.10.1 -> 8.10.2, `guzzlehttp/psr7` 2.13.2 -> 2.13.3, `symfony/deprecation-contracts` 3.7.1 -> 3.8.1, plus the current `simplepie/simplepie` and `mklkj/tinymce-i18n` snapshots. Constraints state the installed versions as caret ranges.

## [1.12.5] - 2026-11-01

### Fixed
- **Skipped Revisions on Upgrade:** `phpwcms_revision_check()` only executed the newest available revision file and relied on every revision calling its predecessor, so an upgrade could silently skip pending revisions — an upgrade from the legacy 1.9.50 release skipped the r554 date conversion and left all articles hidden behind the `0000-00-00` end date. It now iterates every revision up to the target revision, and the checked markers are persisted in `phpwcms_sysvalue`, so a cleaned `content/tmp/` folder no longer loses upgrade state. Fixes #389.
- **Obsolete `sysvalue_tstamp` Column and Bad Behavior Table:** `r554` no longer aborts when an optional module table such as `phpwcms_ads_campaign` does not exist; missing tables and columns are skipped and per-table failures are reported. The revision engine also drops the leftover `sysvalue_tstamp` column (`NOT NULL DEFAULT '0000-00-00 00:00:00'`, which made marker INSERTs fail under strict `NO_ZERO_DATE`) and the `phpwcms_bad_behavior` table left from the Bad Behavior library removed in 1.5. Fixes #390.
- **PHPStan Report Clean:** `phpwcms_revision_r554()` no longer checks `$status` in its final return — the value is guaranteed `true` at that point because the function returns early otherwise. Five stale suppression entries (variables `$file_durchlauf`, `$_h`, `$_w`, `$_search_max_pages` and `$_tmpl` in `mod_shop/frontend.render.php`) were removed from `phpstan-baseline.neon`; the analysis now reports no errors against the updated dependency set.

### Dependency Updates
- **Dependency Refresh:** `league/commonmark` 2.10.4 → 2.10.7, `tinymce/tinymce` 8.10.0 → 8.10.1, current `simplepie/simplepie` and `roave/security-advisories` snapshots. Constraints state the installed versions as caret ranges.

## [1.12.4] - 2026-10-03

### Added
- **Prism.js Highlighting Support:** Added modern code highlighting templates (`JavaScript-Prism.tmpl` and `PHP-Prism.tmpl`) under `template/inc_cntpart/code/example/` using Prism.js.
- **CodeQL Configuration:** Added `.github/codeql/codeql-config.yml` to exclude third-party vendor directories (e.g. `tinymce`, `mootools`, `jquery`, etc.) from security scans.

### Changed
- **CDN Loading for Highlighters:** Modified SyntaxHighlighter and Prism.js templates to load libraries via CDN by default.
  - Added comments inside templates explaining how to host libraries locally in `template/lib/` if desired.
- **CDN Fallback for IE Polyfills:** Updated legacy IE polyfills (`html5shiv` and `respond`) to load from CDN. 
  - The loader now checks for the existence of local files at `template/lib/html5shiv/html5shiv.min.js` and `template/lib/respond/respond.min.js`. If they are missing, it automatically falls back to secure public CDN hosting.
- **CDN Fallback for SWFObject:** Updated `swfobject` loading in `js.inc.php` to fall back to CDN if local files at `template/lib/swfobject/swfobject.js` are missing.

### Removed
- **Unused Local Polyfills and Libraries:** Deleted local library directories to reduce repository bloat:
  - Removed local SyntaxHighlighter files (`template/lib/syntaxhighlighter/*`)
  - Removed local html5shiv files (`template/lib/html5shiv/*`)
  - Removed local respond files (`template/lib/respond/*`)
  - Removed local swfobject files (`template/lib/swfobject/*`)
  - Removed local ie7-js files (`template/lib/ie7-js/*`)
  - Removed local NonverBlaster Flash player (`template/lib/nonverblaster/*`)

### Security Fixes
- **Unauthenticated `.phtml` Upload Leading to Remote Code Execution (Critical, CWE-434, CVE-2026-110025):** The public Form content part (`cnt23.article.inc.php`) validated uploads against a configurable extension denylist that did not cover `.phtml`, `.pht`, `.phar` or `.phps`, while the shipped `content/form/.htaccess` denied only `*.php`. An unauthenticated visitor could therefore upload a `.phtml` file into the web-accessible `content/form/` folder and execute it on any server that maps that extension to the PHP handler. The default denylist now covers the script and executable extensions, it is enforced unconditionally regardless of a form's `accept`/`exclude` settings, every upload is additionally verified by MIME type (`fileinfo`) and PHP opening-tag detection, and `content/form/.htaccess` denies all script and executable extensions, disables the PHP engines and sets `X-Content-Type-Options: nosniff`. Reported by capivara-research. See [GHSA-2c7r-324f-fxm4](https://github.com/slackero/phpwcms/security/advisories/GHSA-2c7r-324f-fxm4) and [VulDB 417752](https://vuldb.com/vuln/417752).
- **PHP Code Injection in Index Page Config Writer (Critical, CWE-94):** `act_structure.php` wrote the fields `acat_permit`, `acat_cntpart` and `acat_timeout` unescaped into `include/config/conf.indexpage.inc.php`, a PHP file required on every frontend request. A crafted value produced persistent remote code execution triggered by anonymous visitors. All three values are now escaped with the existing `sanitize_quote_backslash()` helper, and `acat_cp[]` is validated as integer content part IDs.
- **Path Traversal / Local File Inclusion in Content Template Fields (High, CWE-22/CWE-73/CWE-98):** Template and file name fields of content parts accepted `../` sequences and absolute paths, and `include_ext_php()` skipped its `realpath()` containment check whenever the caller passed a truthy flag — which `cnt21.article.inc.php` did. Containment for local files is now unconditional, new helpers `sanitize_template_name()` and `path_is_within()` were added, and they are applied to all template/file name fields of the content part forms as well as the `cnt51` GET sinks.
- **Stored XSS in Backend Guestbook via Spoofable Client-IP Header (High, CWE-79/CWE-113):** `getRemoteIP()` trusted `HTTP_CLIENT_IP` and `HTTP_X_FORWARDED_FOR` without validation, so an unauthenticated guestbook submission could store arbitrary markup that executed in the backend moderation view. IP values are now validated with `filter_var(FILTER_VALIDATE_IP)` (a public `REMOTE_ADDR` is authoritative, forwarded headers only count behind a private or reserved peer), and the guestbook IP output is escaped and URL-encoded.
- **SQL Injection in Structure Category INSERT (Medium, CWE-89):** `acat_permit` and `acat_cache` were interpolated into the `phpwcms_articlecat` INSERT without escaping while neighbouring values used `_dbEscape()`. Both values are escaped now, and `acat_access[]` is validated as integer user group IDs.
- **Missing CSRF Token Regeneration on Multi-Form Pages (High, regression in 1.12.0):** All forms of a backend page shared the session key `csrf_form_token`, and each form regenerated it, so only the last form of a page could be submitted — creating or editing backend users was impossible. The token is now generated once and reused for all forms of a page. Refs #381.
- **Session Fixation (Medium, CWE-384):** `login.php` did not regenerate the session ID on successful authentication and `session.use_strict_mode` was left at PHP's default. The session ID is regenerated at the auth boundary and strict mode is enabled.
- **Unauthenticated Password Reminder for Inactive Accounts (Medium, CWE-620):** The public password reminder form matched accounts without checking their active state. Both the user detail and backend user lookups now require the account to be active.
- **Object Injection Candidates (Low, CWE-502):** Three `unserialize()` calls omitted `['allowed_classes' => false]`, unlike the rest of the codebase. Fixed in `cnt14`, `cnt50` and the shop frontend search.
- **Email Regex ReDoS (High):** Optimized the email validation pattern in `include/inc_js/phpwcms.js` to prevent potential Regular Expression Denial of Service (ReDoS) backtracking attacks. Added support for plus-addressing (e.g., `user+tag@domain.com`).
- **DOM XSS in Ads Module (High):** Cast input dimension fields (`width` and `height`) to integers using `parseInt()` in `include/inc_module/mod_ads/template/ads.js` before writing them to the document context via `document.write()`, preventing potential DOM XSS.

### Dependency Updates
- **league/commonmark 2.8.3 → 2.10.3:** Fixes CVE-2026-71488 (quadratic-time DoS when parsing crafted Markdown) and CVE-2026-71478 (AttributesExtension unsafe-link filter bypass).
- **enshrined/svg-sanitize 0.22.0 → 1.0.0:** Major upgrade of the SVG upload sanitizer; the API used by `class.svg-reader.php` is unchanged.
- **js-cookie 2.2.1 → 3.0.8:** Frontend library update, same file name and `Cookies` global.
- **symfony/polyfill-* → v1.43.0** (PHP 7.3 and 8.1 polyfills stay at their final releases), **phpspreadsheet 5.10.0**, **phpstan 2.2.16**, **tinymce 8.9.2**, **htmlpurifier 4.19.1** and other minor updates within existing constraints.

---

## [1.12.3] - 2026-07-19

### Fixed
- **WYSIWYG Editor Config Override:** Fixed a bug in `login.php` where initializing the session incorrectly overrode the configured default editor (e.g. TinyMCE 8 / value 2) to CKEditor (value 1), causing wrong options to be loaded and stored in the user profile.

## [1.12.2] - 2026-07-19

### Fixed
- **WYSIWYG Editor Selection Persistence:** Resolved a bug where selecting CKEditor as the default editor in the user profile was not correctly persisted across login sessions, always reverting to TinyMCE.

## [1.12.1] - 2026-07-19

### Added
- **Prism.js Highlighting Support:** Added modern code highlighting templates (`JavaScript-Prism.tmpl` and `PHP-Prism.tmpl`) under `template/inc_cntpart/code/example/` using Prism.js.
- **CodeQL Configuration:** Added `.github/codeql/codeql-config.yml` to exclude third-party vendor directories (e.g. `tinymce`, `mootools`, `jquery`, etc.) from security scans.

### Changed
- **CDN Loading for Highlighters:** Modified SyntaxHighlighter and Prism.js templates to load libraries via CDN by default.
  - Added comments inside templates explaining how to host libraries locally in `template/lib/` if desired.
- **CDN Fallback for IE Polyfills:** Updated legacy IE polyfills (`html5shiv` and `respond`) to load from CDN. 
  - The loader now checks for the existence of local files at `template/lib/html5shiv/html5shiv.min.js` and `template/lib/respond/respond.min.js`. If they are missing, it automatically falls back to secure public CDN hosting.
- **CDN Fallback for SWFObject:** Updated `swfobject` loading in `js.inc.php` to fall back to CDN if local files at `template/lib/swfobject/swfobject.js` are missing.
- **Dependencies Upgrade:** Ran Composer updates on production vendor packages including TinyMCE 8.8.0, PhpSpreadsheet 5.9.0, CommonMark 2.8.3, and Symfony polyfill updates.

### Removed
- **Unused Local Polyfills and Libraries:** Deleted local library directories to reduce repository bloat:
  - Removed local SyntaxHighlighter files (`template/lib/syntaxhighlighter/*`)
  - Removed local html5shiv files (`template/lib/html5shiv/*`)
  - Removed local respond files (`template/lib/respond/*`)
  - Removed local swfobject files (`template/lib/swfobject/*`)
  - Removed local ie7-js files (`template/lib/ie7-js/*`)
  - Removed local NonverBlaster Flash player (`template/lib/nonverblaster/*`)

### Security Fixes
- **PHP Code Injection in Index Page Config Writer (Critical, CWE-94):** `act_structure.php` wrote the fields `acat_permit`, `acat_cntpart` and `acat_timeout` unescaped into `include/config/conf.indexpage.inc.php`, a PHP file required on every frontend request. A crafted value produced persistent remote code execution triggered by anonymous visitors. All three values are now escaped with the existing `sanitize_quote_backslash()` helper, and `acat_cp[]` is validated as integer content part IDs.
- **Path Traversal / Local File Inclusion in Content Template Fields (High, CWE-22/CWE-73/CWE-98):** Template and file name fields of content parts accepted `../` sequences and absolute paths, and `include_ext_php()` skipped its `realpath()` containment check whenever the caller passed a truthy flag — which `cnt21.article.inc.php` did. Containment for local files is now unconditional, new helpers `sanitize_template_name()` and `path_is_within()` were added, and they are applied to all template/file name fields of the content part forms as well as the `cnt51` GET sinks.
- **Stored XSS in Backend Guestbook via Spoofable Client-IP Header (High, CWE-79/CWE-113):** `getRemoteIP()` trusted `HTTP_CLIENT_IP` and `HTTP_X_FORWARDED_FOR` without validation, so an unauthenticated guestbook submission could store arbitrary markup that executed in the backend moderation view. IP values are now validated with `filter_var(FILTER_VALIDATE_IP)` (a public `REMOTE_ADDR` is authoritative, forwarded headers only count behind a private or reserved peer), and the guestbook IP output is escaped and URL-encoded.
- **SQL Injection in Structure Category INSERT (Medium, CWE-89):** `acat_permit` and `acat_cache` were interpolated into the `phpwcms_articlecat` INSERT without escaping while neighbouring values used `_dbEscape()`. Both values are escaped now, and `acat_access[]` is validated as integer user group IDs.
- **Missing CSRF Token Regeneration on Multi-Form Pages (High, regression in 1.12.0):** All forms of a backend page shared the session key `csrf_form_token`, and each form regenerated it, so only the last form of a page could be submitted — creating or editing backend users was impossible. The token is now generated once and reused for all forms of a page. Refs #381.
- **Session Fixation (Medium, CWE-384):** `login.php` did not regenerate the session ID on successful authentication and `session.use_strict_mode` was left at PHP's default. The session ID is regenerated at the auth boundary and strict mode is enabled.
- **Unauthenticated Password Reminder for Inactive Accounts (Medium, CWE-620):** The public password reminder form matched accounts without checking their active state. Both the user detail and backend user lookups now require the account to be active.
- **Object Injection Candidates (Low, CWE-502):** Three `unserialize()` calls omitted `['allowed_classes' => false]`, unlike the rest of the codebase. Fixed in `cnt14`, `cnt50` and the shop frontend search.
- **Email Regex ReDoS (High):** Optimized the email validation pattern in `include/inc_js/phpwcms.js` to prevent potential Regular Expression Denial of Service (ReDoS) backtracking attacks. Added support for plus-addressing (e.g., `user+tag@domain.com`).
- **DOM XSS in Ads Module (High):** Cast input dimension fields (`width` and `height`) to integers using `parseInt()` in `include/inc_module/mod_ads/template/ads.js` before writing them to the document context via `document.write()`, preventing potential DOM XSS.
- **Password Hashing Hardening:** Upgraded backend password updates and setup installations to use secure PHP `password_hash()` instead of legacy MD5, and disabled client-side MD5 pre-hashing on login.
- **Email Replacements XSS in verify.php:** Escaped subscriber email address templates with the `html()` helper to prevent stored XSS (migrated from cmsgo).
- **Scheme Validation Bypass in image_zoom.php:** Resolved scheme validation bypass by checking `scheme` instead of `schema` via `parse_url` results.
- **Version Check Hardening:** Refactored `phpwcmsversionCheck()` to enforce HTTPS connections, set proper request timeouts, and strictly validate HTTP response status codes.
- **WebP PHP Notice Warning:** Added validation to verify the `webp` key exists in the `USER_AGENT` global array before defining the `PHPWCMS_WEBP` constant.

### Dependency Updates
- **league/commonmark 2.8.3 → 2.10.3:** Fixes CVE-2026-71488 (quadratic-time DoS when parsing crafted Markdown) and CVE-2026-71478 (AttributesExtension unsafe-link filter bypass).
- **enshrined/svg-sanitize 0.22.0 → 1.0.0:** Major upgrade of the SVG upload sanitizer; the API used by `class.svg-reader.php` is unchanged.
- **js-cookie 2.2.1 → 3.0.8:** Frontend library update, same file name and `Cookies` global.
- **symfony/polyfill-* → v1.43.0** (PHP 7.3 and 8.1 polyfills stay at their final releases), **phpspreadsheet 5.10.0**, **phpstan 2.2.16**, **tinymce 8.9.2**, **htmlpurifier 4.19.1** and other minor updates within existing constraints.


---

---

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