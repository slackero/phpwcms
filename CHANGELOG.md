# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Changed
- **Composer Dependencies:** `tinymce/tinymce` 8.11.1 → 8.12.0, `mklkj/tinymce-i18n` 26.12.7 → 26.12.15, `league/commonmark` 2.10.11 → 2.10.15, `netcarver/textile` 4.1.13 → 4.1.19, `phpoffice/phpspreadsheet` 5.12.0 → 5.13.0, `algo26-matthias/idna-convert` 4.2.2 → 5.0.0, `league/oauth2-client` 2.9.1 → 2.10.0, `guzzlehttp/guzzle` 7.18.0 → 8.8.1, `guzzlehttp/psr7` 2.13.7 → 3.7.0, `guzzlehttp/promises` 2.6.2 → 3.2.0. `netcarver/textile` 4.1.19 includes the fix for advisory PKSA-5ggd-r87z-3hk2. Constraints state the installed versions as caret ranges.
- **Dependencies:** replaced the abandoned `greew/oauth2-azure-provider` with the Microsoft Entra ID provider from `ipwsystems/oauth2-entraid-provider` 2.0.0 (MIT), bundled in `include/inc_lib/classes/oauth2-entraid/` with its license. The provider class stays `IpwSystems\OAuth2\Client\Provider\EntraID`; constructor options are unchanged. Bundling removes its `guzzlehttp/psr7` 2.x pin, unblocking Guzzle 8 and `league/oauth2-client` 2.10.0. `composer audit` is clean.
- **Icons:** replaced the bundled FamFamFam Silk GIF/PNG icons with the SVG recreations from [nismo-camassia/famfamfam-silk-svg](https://github.com/nismo-camassia/famfamfam-silk-svg) v1.3.6 (CC BY 4.0). Backend, module and setup icon references now use `.svg`; the legacy file names are kept and the mapping is documented in `img/famfamfam/README.md`. The language flags in `img/famfamfam/lang/` are SVG too, taken from the `flag-icons` set used by phpwcms 2.
- **Backend icons:** replaced the `img/icons` and `img/symbole` GIFs with SVG assets from the same Silk set; phpwcms-specific layout, label and toggle graphics were redrawn as SVG. Dynamic paths for file type icons, tree toggles, pagination icons, media players and file-list templates now emit `.svg`. Old `.gif` paths under these directories are gone; custom templates or CSS that still reference them must switch to `.svg`. `extimg()` now returns `.svg` file names.

### Fixed
- **File manager subfolder paste (#410):** cut file IDs are passed to the folder listing again, so the paste action is rendered for subfolders; paste targets are validated server-side (root or an existing, non-trashed folder, and non-admins may only target their own folders).
- **File manager folder targets and bulk actions:** upload, folder creation/edit and file-move targets are validated instead of silently falling back to root; folder moves reject cycles. Bulk actions only affect file rows owned by the user unless the user is a full admin, file transfers require an existing active target user, and single-action ownership checks follow the same rule.
- **WYSIWYG plain textarea defaults (#411):** the plain-textarea path no longer reads an undefined `$wysiwyg_editor['id']`, a literal value `0` is kept, and missing or invalid `$phpwcms['wysiwyg_editor']` values resolve to TinyMCE while an explicit `0` still disables the editor.

### Security
- **Guzzle proxy header advisory (GHSA-jxpx-53gf-mvvw):** `guzzlehttp/guzzle` 7.18.0 → 8.8.1 (fix first shipped in 7.19.1) and `guzzlehttp/psr7` 2.13.7 → 3.7.0 fix the CLI proxy header handling issue; `composer audit` is clean.
- **Textile quadratic backtracking advisory (GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2, medium):** `netcarver/textile` 4.1.13 → 4.1.19 fixes quadratic backtracking in note reference link tag handling (affected versions ≤4.1.16).
- **Vendor backports for CVE-2026-111234 and CVE-2026-142188:** the shipped SimplePie 1.9.0 is patched locally to reject non-http(s) feed URLs in `File`, `Psr18Client` and `SimplePie::init()` instead of reading local paths, so redirects or feed discovery cannot expose files readable by the web server. The shipped HTMLPurifier 4.19.1 `URI.HostBlacklist` is patched to match host names case-insensitively. No fixed Composer releases exist yet; both changes follow the upstream SimplePie commits and HTMLPurifier PR #504. Backports are covered by `tests/core/test-vendor-security-patches.php` and must be re-applied after `composer update` or `composer install` replaces the vendor tree.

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
