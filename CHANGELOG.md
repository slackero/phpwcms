# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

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
