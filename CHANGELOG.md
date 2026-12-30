# Changelog

All notable changes to the phpwcms legacy line (PHP 7.4 and older installations) are documented in this file.
New features land on the v1.10-dev branch instead.

## [1.9.60] - 2026-12-30

### Changed
- **Composer Dependencies:** `league/commonmark` 2.11.1 → 2.13.0, `netcarver/textile` 4.1.19 → 4.1.20, `phpmailer/phpmailer` 7.5.0 → 7.5.3 and transitive `nette/utils` 3.2.10 → 3.2.11. Constraints state the installed versions as caret ranges. Fixes advisories PKSA-xfng-ksst-nh51 / GHSA-5gh6-chcf-gvwv (CommonMark Embed fetching, medium), PKSA-pw3p-wnwk-mfk3 / GHSA-p23h-7qxh-jj2j (PHPMailer `base64EncodeWrapMB()`, medium) and PKSA-n1cr-865k-z8y6 / GHSA-hccp-p4jh-xqp3 (nette/utils `webalize()`, low); `composer audit` is clean.
- **Composer Dependencies:** `league/commonmark` 2.10.15 → 2.11.1; constraint lifted to `^2.11.1`. CommonMark 2.11.1 fixes advisory GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1); `composer audit` is clean.

## [1.9.59] - 2026-12-18

### Changed
- **Composer Dependencies:** `league/commonmark` 2.10.11 → 2.10.15, `netcarver/textile` 4.1.13 → 4.1.19. `netcarver/textile` 4.1.19 includes the fix for advisory GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2. Constraints state the installed versions as caret ranges. `composer audit` is clean.

### Fixed
- **File manager subfolder paste (#410):** cut file IDs are passed to the folder listing again, so the paste action is rendered for subfolders; paste targets are validated server-side (root or an existing, non-trashed folder, and non-admins may only target their own folders).
- **File manager folder targets and bulk actions:** upload, folder creation/edit and file-move targets are validated instead of silently falling back to root; folder moves reject cycles. Bulk actions only affect file rows owned by the user unless the user is a full admin, file transfers require an existing active target user, and single-action ownership checks follow the same rule.
- **WYSIWYG plain textarea defaults (#411):** the plain-textarea path no longer reads an undefined `$wysiwyg_editor['id']`, and a literal value `0` is kept.

### Security
- **Textile quadratic backtracking advisory (GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2, medium):** `netcarver/textile` 4.1.13 → 4.1.19 fixes quadratic backtracking in note reference link tag handling (affected versions ≤4.1.16).
- **Vendor backports for GHSA-9fwh-fc64-58p8 (CVE-2026-111234, high) and GHSA-24jr-wwcr-xcgm (CVE-2026-142188, medium):** the shipped SimplePie 1.9.0 is patched locally to reject non-http(s) feed URLs in `File`, `Psr18Client` and `SimplePie::init()` instead of reading local paths, so redirects or feed discovery cannot expose files readable by the web server. The shipped HTMLPurifier 4.19.1 `URI.HostBlacklist` is patched to match host names case-insensitively. Affected upstream versions: SimplePie through 1.9.0 and HTMLPurifier through 4.19.1. No fixed Composer releases exist yet; both changes follow the upstream SimplePie commits and HTMLPurifier PR #504. Backports are covered by `tests/core/test-vendor-security-patches.php` and must be re-applied after `composer update` or `composer install` replaces the vendor tree.

## [1.9.58] - 2026-12-08

### Fixed
- **Web server hardening browser paths:** Apache, nginx and IIS denied `include/inc_act/`, so backend actions posted to `include/inc_act/act_structure.php` and other action endpoints answered 404. `include/inc_act/` stays reachable again, while the private engine directories remain blocked. The `cnt51` file-list popup, its map renderer `cnt51.map.php`, module template assets and the shop `api.shop.php` are reachable; the shop API exemption is limited to one module directory, so a nested `api.shop.php` stays blocked. The shipped `_.htaccess` also denies PHP and alternate PHP extensions in `content/`, `upload/`, `filearchive/`, `picture/` and `template/`, matching `.htaccess`.

## [1.9.57] - 2026-12-07

### Security
- **CSRF Validation:** `validate_csrf_tokens()` now validates every `POST` request, even with an empty body, validates the GET token for `GET`, and rejects other HTTP methods. Posted token names are limited to generated token names instead of being used as arbitrary session keys, and all token comparisons use `hash_equals()`. The AJAX connector requires a backend login and a CSRF token for cache flushes; `act_guestbook.php` requires article ownership or administrator permission for the requested guestbook.
- **Article Image File Binding:** the article editor accepted a foreign file id for the summary and list image and stored its hash, exposing private archive files through the public image cache. Bindings are now checked with `phpwcms_file_binding_sql()` and dropped when the file is not visible to the user. The same guard covers content parts 1, 2, 16, 27, 29, 31 and 50, news attachments and shop product images/files. `get_cached_image()` fails closed when an archive file has no active, public, non-restricted record. Closes GHSA-h3r6-wcj9-5rx6.
- **Download and Media Endpoints:** `download.php?file=` only accepts 32-hex storage names, resolves the record through `_getFileInfo()`, ignores the client-supplied `type`, and always sends `Content-Disposition: attachment` for non-inline types including `ios=1`. `img/cmsimage.php` always queries the file record for a 32-character hash, caps resize dimensions at 4096, parses SVG with `LIBXML_NONET`, and sends `Content-Security-Policy: default-src 'none'; sandbox` plus `nosniff` for SVG. `img/mapimage.php` and `image_resized.php` confine paths to their public directories and clamp dimensions. Completes the GHSA-9wxr-jcrj-j6vc fix.
- **SSRF in Feed Import and Remote Includes:** `include_url()`, CP 22 RSS feeds, CP 18 URL checks and `mod_feedimport` use the new `phpwcms_assert_safe_url()`/`phpwcms_safe_http_get()` guard. Only `http`/`https` URLs are fetched, DNS results must be publicly routable, redirects are revalidated, and responses are size- and time-limited. Feed thumbnails are stored only after `getimagesize()` and MIME validation.
- **Template Traversal:** article summary templates and CP 8, 18, 22 and 23 templates are confined with `phpwcms_template_file_path()`; stored names are sanitized on save.
- **Feed Import Trigger and Permalink:** the trigger URL uses a per-feed CSPRNG secret instead of `md5(cnt_id . cnt_text)`, and imported permalinks/source-link labels are escaped and restricted to `http`/`https`. Completes the GHSA-6rq2-q6p6-m79v fix.
- **Email Header Handling:** form-mailer values reject CR/LF, the charset is allowlisted, and `$_POST['recipient']` is ignored in favour of the server-configured recipient; the referer check compares parsed hosts.
- **User Administration:** only superadmins may grant the administrator flag or modify existing administrator accounts; the update statement also requires `usr_admin=0` for non-superadmins.
- **CKEditor 4.22.1:** hardened CDATA parsing for CVE-2024-24815 without copying commercial 4.23+ code, with a regression test.
- **Web Server Rules:** Apache, nginx and IIS reject setup/setup.conf.inc.php, private template subdirectories, alternate PHP extensions in content, upload, archive, picture, template and img directories, and development files case-insensitively. `.htaccess` disables directory browsing, sends baseline security headers, and uses Apache 2.4/2.2 authorization syntax in directory deny files. The setup installer only downloads `conf.inc.php` before installation and sanitizes `db_prepend` to `[A-Za-z0-9_]`.
- **SVG Sanitizing:** the sanitizer removes remote references and fails closed by deleting a file whose sanitized result is empty instead of keeping the unsanitized original.

### Fixed
- **Form export values:** multi-value form results no longer crash XLSX export with `Unable to bind unstringable array`; arrays are flattened, named sub-values keep their key, and HTML/XLSX exports neutralize formula prefixes.
- **CP Images:** a payload saved without images no longer reads undefined keys or passes `null` to `count()`; `{IMAGE_COUNT}` is computed from the listed images.
- **Empty Content Part Payloads:** file list, e-card and form email content parts tolerate empty or foreign payload data instead of raising warnings.
- **Backend Dialogs:** confirm dialogs show literal `\n` and HTML entities correctly through `confirm_plain()`, `js_confirm_message()` and `html_js_confirm()`.

### Changed
- **PHP Dependencies:** PHPMailer 7.5.0, Textile 4.1.13, SimplePie 1.9.0 and related packages updated; `composer audit` reports no advisories.

## [1.9.56] - 2026-11-26

### Security
- **Inline JavaScript escaping in the backend:** article and content-part titles reached the article structure list through `js_singlequote()`, which only HTML-encodes quotes. The HTML parser decodes `&#39;` before the inline handler is compiled, so a backend user below administrator could store `X'+((document.title='…'),'')+'` as an article title, content-part title, subtitle or comment and run script in an administrator's session when the list was opened, a row was hovered, or a delete action was confirmed. All inline handler values now use `js_inline_string()`, which escapes at JavaScript level first and then HTML-encodes, `Tip()` tooltip values use `js_tooltip_string()` so markup from a title, comment or file name is shown as text instead of being parsed by the tooltip's `innerHTML`; a structure name is escaped when it is confirmed for deletion instead of being passed through pre-encoded; and `js_string()` covers `<script>` blocks, where it also neutralises `</script>`, U+2028 and U+2029. The private file confirms, the file category, newsletter, subscriber, template, page layout, module (ads, calendar, feed import, glossary, shop) and front-end link handlers were converted in the same pass, and `js_singlequote()` is deprecated. A regression test in `tests/core/test-tooltip-escaping.php` now fails when a new output path uses it.

## [1.9.55] - 2026-11-25

### Security
- **Password Reminder Tokens:** Content Part 28 replaced the account password during an anonymous reminder request and mailed the new value. The reminder now issues a single-use token, stores only its SHA-256 hash in `sysvalue`, expires it after one hour, and drops any older token for the account. The password changes only after the token is submitted with a new password (minimum 8 characters, entered twice); a used or expired token is rejected. Reminder and reset requests are rate limited per IP. Shipped templates use the new `{RESET_URL}` placeholder and no longer contain a password. A reset does not terminate other active frontend or backend sessions; those have to be logged out separately.
- **Random Image Archive Visibility:** `img/random_image.php` served any image found in a directory below the private file archive, ignoring the file record. Files in the archive are now filtered through the same public, active, non-trashed and anonymous `f_granted=0` rule as `_getFileInfo()`, so an unregistered or private image is never returned. Directories outside the archive keep working. A request that already carries a logged-in frontend session may also receive granted images and is sent with no-cache headers.
- **Glossary Template Traversal:** the Glossary renderer concatenated the stored `glossary_template` below the module template directory and read it with `file_get_contents()`, so a stored `../../../../index.php` disclosed deployment files. The name is resolved through the new `phpwcms_template_file_path()`, which requires the canonical file to stay inside the template directory and rejects absolute paths, stream wrappers, traversal and symlink escapes. The editor stores the name only when it resolves to a file inside the template directory.
- **Form Upload Active Types:** the distributed `content/form/.htaccess` blocked server scripts but not active documents. `.html`, `.htm`, `.xhtml`, `.svg`, `.xml`, `.js` and related types are denied too.
- **Password Reminder PRNG:** `generic_string()` reseeded the PRNG from the request microsecond before drawing characters. It now uses `random_int()` only, so a replacement password cannot be reconstructed from the request time.
- **Private File Thumbnail Tooltip XSS:** the thumbnail tooltips in `include/inc_lib/files.private-functions.inc.php` still HTML-encoded the file name and copyright into a single-quoted `Tip()` call. The HTML parser decodes `&#39;` before JavaScript runs, so an apostrophe ended the string. Both values use `js_inline_string()` now, like the other file lists.
- **Random Image Path Traversal:** `img/random_image.php` joined the unauthenticated `imgdir` parameter to `PHPWCMS_ROOT` and removed `../` once, so a value such as `....//` escaped the root. The value is resolved with `realpath()` through the new `phpwcms_image_dir_path()` and accepted only inside the root, which also rejects symlinks that leave it.
- **Frontend Image Grant Check:** `img/cmsimage.php` filtered only `f_public`, so images marked for logged-in frontend users (`f_granted=1`) were served anonymously. Both the numeric-ID and hash lookups add `f_granted=0` unless a frontend user session is logged in, matching `_getFileInfo()`. A backend session alone does not lift the restriction, so backend previews of granted images also return the empty image, and responses for a logged-in frontend user now carry no-cache headers.
- **Article Visibility Ownership:** `include/inc_act/act_articlecontent.php` case 3 changed `article_aktiv` by article id without an owner check, so a non-admin could publish an article owned by another user. The update now requires `article_uid` to match the current user or an administrator session, the same rule the other cases use.
- **Form Export Authorization:** the non-API branch of `include/inc_act/act_export.php` checked login and CSRF but not the requested form, so any backend user could export the stored submissions and source IPs of any form id. The form must now belong to an article the user owns, or the user must be an administrator; a validated direct-download API key still authorizes its own form.
- **Content Part 21 Local File Read:** the manual page address accepted `file://` and other local stream wrappers, and `include_url()` fetched the value with `file_get_contents()`, so an author could publish server files. Only `http` and `https` URLs are accepted when saving and in `include_url()`; the save-time probe is gone. Existing content parts that stored a site-local path in the manual field now render empty and have to be entered as an external URL or selected from the page file list.
- **Private File Tooltip XSS:** the private file list and the file center put the file name and copyright into a single-quoted inline JavaScript `Tip()` call while only HTML-encoding them. The HTML parser decodes `&#39;` before JavaScript runs, so an apostrophe ended the string. Both values are escaped with `js_inline_string()` now.
- **Upload Executable Extensions:** the backend upload paths and the FTP takeover accepted server-executed extensions. One shared extension list checks every dot-separated segment, `saveUploadedFile()` and the private upload reject executable extensions without consulting `allowed_upload_ext`, stored names drop a trailing dot and neutralise an embedded handler segment, and the takeover checks the file before it becomes executable in the web-served storage. Revision `r564` widens the quarantine list of `r563`.
- **Web Server Default-Deny:** Apache, nginx and IIS deny HTTP access to `content/{tmp,cache,log,backup}`, `include/config`, `include/vendor`, `upload/`, `filearchive/` and `tests/`. nginx and IIS changed from a static directory pass-through to an explicit allowlist, so renaming a private directory no longer exposes it. Directory-local deny files travel with a renamed directory, existing `Deny from all` files are upgraded to Apache 2.4 syntax, and PHP execution is blocked inside private and upload directories.
- **Form Export Key Comparison:** the direct-download form export matched the 16-character key through an unescaped SQL `LIKE` pattern, so wildcard characters matched any stored key. The key is validated as alphanumeric and compared with `hash_equals()`.

### Fixed
- **Multibyte Alias Truncation:** `proof_alias` was cut with `substr()` at 230 bytes and could split a UTF-8 sequence. It uses `mb_substr()` with `PHPWCMS_CHARSET`.
- **Setup HTML Escaping:** the manual setup escaper double-encoded named and hex entities and emitted invalid UTF-8 unchanged. It uses `htmlspecialchars()` with `ENT_QUOTES` and `ENT_SUBSTITUTE`, double encoding off, and maps backslashes to `&#92;` like the core wrapper.

### Changed
- **jQuery 3.8:** the frontend library set gains jQuery 3.8 (Migrate 3.6.0) and 4.1 (Migrate 4.0.2) in plain, migrate and slim variants. Existing versions stay selectable.

