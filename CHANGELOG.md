# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Fixed
- **Web server hardening browser paths:** Apache, nginx and IIS denied `include/inc_act/`, so backend actions posted to `include/inc_act/act_structure.php` and other action endpoints answered 404. `include/inc_act/` stays reachable again, while the private engine directories remain blocked. The `cnt51` file-list popup, its map renderer `cnt51.map.php`, module template assets and the shop `api.shop.php` are reachable; the shop API exemption is limited to one module directory, so a nested `api.shop.php` stays blocked. The shipped `_.htaccess` also denies PHP and alternate PHP extensions in `content/`, `upload/`, `filearchive/`, `picture/` and `template/`, matching `.htaccess`.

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
