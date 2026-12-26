<a href="https://www.phpwcms.org" title="phpwcms">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="img/phpwcms-logo-white.svg">
    <source media="(prefers-color-scheme: light)" srcset="img/phpwcms-logo.svg">
    <img alt="phpwcms" src="img/phpwcms-logo.svg" height="70">
  </picture>
</a>

[![Release](https://img.shields.io/badge/release-2.0.0--beta.13-orange.svg?style=flat-edge)](https://github.com/slackero/phpwcms/releases)
[![Revision](https://img.shields.io/badge/revision-r569-informational.svg?style=flat-edge)](CHANGELOG.md)
[![PHP Version](https://img.shields.io/badge/PHP-%3E%3D%208.5-8892BF.svg?style=flat-edge)](https://php.net)
[![Database](https://img.shields.io/badge/MySQL-%3E%3D%205.5%20(MariaDB%20rec)-blue.svg?style=flat-edge)](https://mysql.com)
[![Maintainer](https://img.shields.io/badge/Maintained%20by-Oliver%20Georgi-informational.svg?style=flat-edge)](https://www.phpwcms.org)
[![License: GPL-2.0](https://img.shields.io/badge/License-GPL--2.0-green.svg?style=flat-edge)](https://opensource.org/licenses/GPL-2.0)

**phpwcms** is an exceptionally flexible, fast, robust, and developer-friendly web-based Content Management System (CMS) and CMS Framework. Crafted for speed, customizable architectures, and ease of use, phpwcms empowers developers to build and manage highly-tailored digital experiences under PHP and MySQL/MariaDB.

Current development state: **2.0.0-beta.13** (database revision `r569`), PHP 8.5+.

Created and lovingly maintained by [Oliver Georgi](https://www.phpwcms.org).

---

## Key Features 🌟

* **Highly Flexible Framework**: Adaptive template system supporting standard web standards, semantic layouts, and designated block replacement tags (`{CONTENT}`, `{HEADER}`, `{NAV_LIST_UL}`).
* **Template Sets & Page Layout Presets**: Self-contained framework template sets (`bootstrap-5`, `bootstrap-6`, `tailwind`, `uikit`, `bulma`, `pico`, `plain`) under `template/sets/`, each shipping fallback content-part templates, assets and setup-only page layout presets (full width, left sidebar, right sidebar) selectable during installation.
* **Optional PDF Export**: Frontend `?print=2` / `[PRINT_PDF]` renders pages as PDF through the optional mPDF addon (`phpwcms-mpdf-addon.zip`, Composer, or setup wizard checkbox) with `enable_pdf = 1`; not bundled by default.
* **Built-in System Updater**: One-click in-app self-update engine (**Admin -> System Update**) and standalone CLI/web updater (`setup/upgrade.php`) with automated database dumps, file backups, rollback capabilities, and optional Ed25519 verification of signed `.update-manifest` releases.
* **Modern Administration UI**: Clean Bootstrap 5 backend with theme switching (Auto / Light / Dark modes), FontAwesome 7 icon set, accessible toggle switches, and centralized modal confirmations.
* **Master Email Templates**: Visual system email template manager (**Admin -> Email Templates**) with modular layouts (`mail_layout`, `mail_header`, `mail_footer`) and responsive HTML formatting.
* **Rich Component Ecosystem**: Ready-to-use core modules:
  * 🛍️ **Shop Module** (`mod_shop`): Integrated lightweight e-commerce module.
  * 📅 **Calendar Module** (`mod_calendar`): Event scheduling and management.
  * 📖 **Glossary & Ads Managers**: Built-in terminology indexation and banner advertising platforms.
  * 👥 **Address Manager**: Store and query contacts/locations efficiently.
  * 📊 **Statistics & SEO Loggers**: Trace page traffic and organic search patterns natively.
* **Comprehensive Localization**: 100% translation parity across 47 backend language packs with language-specific typographic formatting.
* **Enterprise-Ready Emailing**: Standardized on **PHPMailer 7.5+** supporting modern secure transports including OAuth2 (Google & Microsoft Entra ID).
* **AI & LLM Integration**: Built-in standard `ai.txt` (AI bot crawling rules and EU TDM Article 4(3) reservation) and `llms.txt` (structured project context for AI models).
* **Complete Reference Documentation**: 93-page documentation set in `docs/` covering concepts, installation, administration, backend, frontend, templates, all 37 content part types and every shipped module — plus agent-ready `docs/llms.txt` (curated index) and `docs/llms-full.txt` (full content in one file).
* **Docker Ready**: Complete local development environment with PHP 8.5 (Apache and nginx/PHP-FPM), MariaDB 10.11, phpMyAdmin, Mailpit email capture, and image processing tools with read-only PDF/EPS/PS/XPS support.

---

## Server & System Requirements 🖥️

This version is fine-tuned and fully compatible with **PHP 8.5+** (tested on PHP 8.5 and 8.6).

### Required Environment
| Requirement | Minimum Version | Recommended Version | Note |
|:---|:---|:---|:---|
| **PHP** | `8.5` | `8.5+` or `8.6` | Native type safety, JIT support, and memory optimizations |
| **MySQL / MariaDB** | `5.5` | `10.4+` (MariaDB) / `8.0+` (MySQL) | InnoDB transactional storage engines and utf8mb4 |
| **Web Server** | Apache (with `mod_rewrite`), Nginx, or IIS | Apache / Nginx | Configuration templates provided (`.htaccess`, `nginx.conf`, `web.config`) |

### PHP Extensions Required
To support all features, the following PHP extensions must be enabled in your environment:
* `intl` (Internationalization & collation)
* `gd` (Image scaling, cropping, and thumbnail generation)
* `iconv` & `mbstring` (Multi-byte character handling & encoding conversion)
* `mysqli` (MySQL database driver)
* `fileinfo` (Safe MIME-type upload validation)
* `xmlreader`, `libxml`, `dom`, `simplexml` (XML/HTML parsing feeds & sitemaps)
* `openssl` (Secure SMTP, cryptographic operations, & external API handshakes)
* `zip` (Archive extraction, backup generation, & asset updates)
* `zlib` (Gzip-compressed HTTP responses & spreadsheet handling)
* `ctype` (String classification)
* `curl` & `bcmath` (External API requests & payment computations)

Optional: `sodium` (verification of whitelabel license keys and signed release manifests; without it phpwcms runs with standard branding and cannot enforce `.update-manifest.sig` signatures).

---

## Directory Structure Overview 📂

* `/include` — Core CMS logic, extensions (`inc_ext`), language packs (`inc_lang`), modular libraries, update engine, and Composer dependencies (`include/vendor`).
* `/template` — Visual templates, site assets, layouts, frontend render scripts (`inc_script/frontend_render`), and client libraries.
* `/docs` — Full reference documentation as markdown, including `llms.txt` and `llms-full.txt` for AI agents and the authoring tooling in `docs/_authoring/`.
* `/setup` — Automatic browser installation wizard and standalone CLI/web upgrader (`setup/upgrade.php`).
* `/content` — Public assets only: generated images (`content/images`), feeds (`content/rss`), pages (`content/pages`) and marketing assets (`content/marketing`).
* `../phpwcms-storage` — Private storage outside the document root (`storage_path`): `tmp/`, `cache/`, `log/`, `backup/` and `form/`. Never reachable over HTTP.
* `/filearchive` — Secure centralized storage for all uploaded media assets and files.
* `/tests` — Core, update engine (incl. manifest signature), API client, backup, web path-protection and end-to-end test scripts (run directly via `php tests/core/*.php tests/update/*.php`).
* `/bin` — CLI utilities, e.g. `bin/get-oauth-token.php` for Google/Microsoft XOAUTH2 refresh tokens.
* `phpwcms.php` & `index.php` — Primary bootstrap entry points routing the administration backend and public frontend.

---

## Private Storage 🔒

Temporary files, caches, logs, updater backups and form uploads live outside the document root:

```
<docroot>/../phpwcms-storage/    PHPWCMS_STORAGE_ROOT, mode 0700
  tmp/  cache/  log/  backup/
  form/                          private form uploads
```

- `$phpwcms['storage_path']` in `include/config/conf.inc.php` sets the location. Relative values resolve against the document root, absolute values are used as is. The default is `../phpwcms-storage`.
- Directories are created with mode `0700` and private files with `0600` (`0770`/`0660` when the PHP user differs from the file owner).
- **Fail closed:** if the storage root cannot be created or written, private writers report an error and never fall back to `content/`. On shared hosting where the parent of the document root is not writable, set an absolute `storage_path` (the installer and `setup/upgrade.php` both accept it).
- **Form uploads** are stored in `<storage_path>/form/` and are no longer public. Mailed links use the signed controller `formfile.php?t=<token>`; the token is encrypted with `$phpwcms['form_token_key']` (falls back to `db_user` + `db_pass`), so changing the database user or password invalidates links in already-sent mail. Links sent by older versions pointed at `content/form/` and stop working.
- **`folder=`** in a form field is an optional subdirectory below `<storage_path>/form/`. Absolute paths, `..`, backslashes and drive letters are rejected and fall back to the form root.
- **Backups** are written to `<storage_path>/backup/` and are never exposed over HTTP. The old `upgrade.php?download=` links are gone; retrieve backups over FTP/SSH.
- Server configuration denies `content/{tmp,cache,log,backup,form}`, internal `include/` directories, `upload/` and `tests/` by default. nginx and IIS (`web.config`) also deny `filearchive/` out of the box; on Apache it is protected by its own `.htaccess`, which is inert when the server runs with `AllowOverride None`.

---

## Installation ⚙️

### Option A: Standard Web Installation

1. **Download & Extract**: Extract the phpwcms release archive into your web server's document root.
2. **Install Dependencies**: If installing directly from Git, install Composer dependencies:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. **Set File Permissions**: Ensure the web server has write permissions to:
   * `content/images/` and the other public asset folders
   * `<storage_path>` (default `../phpwcms-storage`) and its subfolders, created by the installer with mode `0700`. If the parent of the document root is not writable, set an absolute `storage_path` in the installer.
   * `filearchive/`
   * `include/config/` (the wizard writes `conf.inc.php` and seeds the installation config files from their `dist.*` templates)
   * `template/`
4. **Run the Installer**: Navigate to `https://your-domain.com/setup/` in your browser.
   * The installer will verify PHP requirements and directory permissions, and create the private storage tree.
   * Enter your database credentials (the installer can automatically create the database if it does not yet exist).
   * Configure administrator credentials, default language, timezone, and initial site structure.
5. **Finalize**: Secure your server by removing or blocking access to the `/setup` directory after installation. Configure your web server rewrite rules using the provided `_.htaccess` (rename to `.htaccess`) or `nginx.conf`.

### Option B: Docker Quickstart

A pre-configured development stack is included:

```bash
# Start Apache PHP 8.5, PHP-FPM + nginx, MariaDB 10.11, phpMyAdmin, and Mailpit
docker compose up -d
```

* **phpwcms Web (Apache)**: `http://localhost:8080` (setup wizard at `http://localhost:8080/setup/`; on a fresh database run the wizard first)
* **phpwcms Web (nginx + PHP-FPM)**: `http://localhost:8082`
* **phpMyAdmin**: `http://localhost:8081` (User: `phpwcms`, Password: `phpwcmspassword`)
* **Mailpit (Email Capture)**: `http://localhost:8026`

---

## Upgrading Existing Installations 🔄

> [!IMPORTANT]
> **Before upgrading**: Always create a full backup of your database and files. Ensure your host environment runs **PHP 8.5 or higher**.

phpwcms provides three seamless upgrade methods depending on your preferences:

### Method 1: In-App System Update (Recommended for Backend Admins)

If you are already running phpwcms with the self-update engine:
1. Log in to the backend as an administrator.
2. Navigate to **Admin -> System Update** (`phpwcms.php?do=admin&p=18`).
3. Click **Check for Updates** to query the latest release from GitHub.
4. Review the change summary and release notes.
5. Click **Install Update**. The system will:
   * Create an automated pre-update database dump and file backup in `<storage_path>/backup/`.
   * Enable maintenance mode to prevent traffic inconsistencies.
   * Atomically stage and apply updated files while preserving configuration (`conf.inc.php` and the installation-owned `include/config/*` files), `.htaccess`, `robots.txt`, `filearchive/`, and custom templates.
   * When `$phpwcms['update_manifest_public_key']` is configured, require a valid detached Ed25519 signature (`.update-manifest.sig`) and reject unsigned or tampered packages.
   * Automatically execute any pending database migrations.
   * Automatically revert via rollback if an error occurs.

### Method 2: Standalone Upgrade Script (`setup/upgrade.php`)

If your `setup/` directory was removed after initial installation (standard security practice) or you are upgrading an older phpwcms installation, you can download `setup/upgrade.php` directly into your existing site.

#### Download the Upgrade Script

Starting from your phpwcms document root (`cd /path/to/phpwcms`), run the following quick command:

```bash
mkdir -p setup && curl -fsSL -o setup/upgrade.php https://raw.githubusercontent.com/slackero/phpwcms/v2-dev/setup/upgrade.php
```

Or run the full bash script with document root verification and fallback support:

```bash
#!/usr/bin/env bash
# Download setup/upgrade.php into a local phpwcms installation
# Usage: ./download-upgrade.sh [branch-or-tag]  (default: v2-dev)
set -euo pipefail

# Verify execution inside phpwcms document root
if [ ! -f "phpwcms.php" ] || [ ! -d "include" ]; then
    echo "Error: Current directory is not a phpwcms document root." >&2
    echo "Please change to your installation directory first: cd /path/to/phpwcms" >&2
    exit 1
fi

mkdir -p setup

BRANCH="${1:-v2-dev}"
UPGRADE_URL="https://raw.githubusercontent.com/slackero/phpwcms/${BRANCH}/setup/upgrade.php"

echo "Downloading setup/upgrade.php from branch '${BRANCH}'..."
if command -v curl >/dev/null 2>&1; then
    curl -fsSL "$UPGRADE_URL" -o setup/upgrade.php
elif command -v wget >/dev/null 2>&1; then
    wget -qO setup/upgrade.php "$UPGRADE_URL"
else
    echo "Error: Neither curl nor wget is available." >&2
    exit 1
fi

chmod 644 setup/upgrade.php
echo "Successfully downloaded setup/upgrade.php."
echo "Run 'php setup/upgrade.php' or open /setup/upgrade.php in your browser."
```

#### Run the Upgrade

The standalone upgrade script can update existing installations from the command line or a browser:

* **Via CLI**:
  ```bash
  php setup/upgrade.php
  ```
  *(Prompts for admin authentication, creates backups, applies file updates, and executes database revisions r401–r569).*

  Supported CLI options:
  * `--reinstall` (or `--force`): Reinstall and overwrite the currently installed version.
  * `--allow-unverified`: Allow unverified legacy package upgrade (phpwcms < 2.0.0 without manifest).

Note: signed packages are verified when `update_manifest_public_key` is configured (see [config file](docs/installation/config-file.md)).

* **Via Browser**:
  Navigate to `https://your-domain.com/setup/upgrade.php`, log in with your admin credentials, and follow the interactive upgrade steps.

### Method 3: Manual Upgrade (Archive Extraction)

1. **Backup**: Back up your database (via mysqldump or phpMyAdmin) and existing file directory.
2. **Extract Files**: Extract the new phpwcms release files, overwriting core files in your web root.
   * **DO NOT overwrite** `include/config/conf.inc.php` or the installation-owned config files `include/config/{conf.indexpage.inc.php,conf.template_default.inc.php,feeds.ini.php,sitemap.custom.ini,sitemap.custom.php,iptc.inc.php}` — only their `dist.*` templates belong to the release.
   * **DO NOT delete** existing files in `filearchive/`, `content/images/`, or `template/`.
3. **Run Migrations**: Run the database migration script via CLI (`php setup/upgrade.php`) or log in to the backend (`phpwcms.php`). The system will detect outdated revisions and run pending database updates automatically.
4. **Clear Cache**: Empty `<storage_path>/tmp/` and `<storage_path>/cache/` to ensure new templates and assets take immediate effect.

Each release also attaches `phpwcms-<tag>-changes-from-<previous-tag>.zip` with only the files that changed since the previous release, plus `DELETE-THESE.txt` listing removed files. Extract it over the document root for an incremental manual update; the same "do not overwrite" rules apply. The archive is not a substitute release for the updater, which needs a full package with a complete `.update-manifest`.

### Method 4: Local-First Upgrade on a New Table Prefix (Safest for Production)

Upgrade on a local copy while production stays untouched, using a second table prefix so the old and migrated data sets can coexist in one database:

1. **Back up** the production database and protected files.
2. **Import** the production dump into a local database and run the upgrade there.
3. **Rename** the copied tables to a new prefix (e.g. `cms2026_phpwcms_*`) — the `information_schema` generator in the documentation produces the `RENAME TABLE` list for every table including module tables.
4. **Point** the local `conf.inc.php` at the new prefix and run the local 2.x installation; the revision chain migrates the data-carrying copy. Test locally.
5. **Go live** by importing the migrated database next to the old tables and swapping the application folder — or test on a subdomain first. The old `phpwcms_*` tables stay untouched, so rollback is a folder swap back.

Full step-by-step walkthrough with the rename generator, subdomain variant and rollback semantics: [`docs/installation/updating.md`](docs/installation/updating.md).

---

## Documentation 📖

The complete reference lives in [`docs/`](docs/index.md):

| Section | Entry point |
|:---|:---|
| Core concepts (structure levels, articles, content parts, templates) | [`docs/general/concepts.md`](docs/general/concepts.md) |
| Requirements and third-party libraries | [`docs/requirements/index.md`](docs/requirements/index.md), [`docs/requirements/02-third-party-libraries.md`](docs/requirements/02-third-party-libraries.md) |
| Installation & updates (incl. 1.x → 2.x migration) | [`docs/installation/fresh-install.md`](docs/installation/fresh-install.md), [`docs/installation/updating.md`](docs/installation/updating.md) |
| Administration (users, usergroups, config keys, cache, images) | [`docs/administration/admin-panel.md`](docs/administration/admin-panel.md) |
| Backend (structure, articles, file center, messaging, profile) | [`docs/backend/01-overview.md`](docs/backend/01-overview.md) |
| Frontend (rendering pipeline, replacement tags, render scripts) | [`docs/frontend/page-rendering.md`](docs/frontend/page-rendering.md) |
| Templates (layout tags, template editor, default templates, assets) | [`docs/templates/template-system.md`](docs/templates/template-system.md) |
| Content parts (all 37 types) | [`docs/content-parts/index.md`](docs/content-parts/index.md) |
| Modules (shop, calendar, glossary, newsletter, ads, feed import, addresses, SEO log, statistics) | [`docs/modules/index.md`](docs/modules/index.md) |

For AI agents and tooling: [`docs/llms.txt`](docs/llms.txt) is a curated index of every page with descriptions, [`docs/llms-full.txt`](docs/llms-full.txt) contains all pages concatenated. Both are regenerated after content changes via `php docs/_authoring/gen-llms.php`; `php docs/_authoring/linkcheck.php` verifies every internal link.

External resources: [phpwcms.org](https://www.phpwcms.org), [wiki](https://wiki.phpwcms.org/), [support forum](https://forum.phpwcms.org/), [GitHub releases](https://github.com/slackero/phpwcms/releases).

---

## Developer Workflow 🛠️

A native `Makefile` is included to streamline development, code quality, and testing tasks:

```bash
make help             # Display all available make targets
make phpstan-analyse  # Run PHPStan Level 6 static analysis against PHP 8.5 (100% passing)
make phpstan-update   # Regenerate the PHP 8.5 PHPStan level 6 baseline file
make phpstan-analyse-86 # Run PHPStan analysis against PHP 8.6
make phpstan-update-86  # Regenerate the PHP 8.6 PHPStan baseline file
make minify           # Compile and minify CSS and JS frontend/backend bundles
make sync             # Synchronize local repository changes to test server
make docker-up        # Start containerized development environment
make docker-down      # Stop containerized development environment
make stacklit-update  # Update codebase architecture maps and documentation
make changed-archive FROM=v2.0.0-beta.5  # Archive files changed between a tag/commit and HEAD
```

`make changed-archive` packs the state at `HEAD` of every file changed since `FROM` (deleted files are skipped). Add `ARCHIVE_FORMAT=zip` for a ZIP instead of the default `.tar.gz`. The same task is available without `make`, for example on macOS without Xcode Command Line Tools or on Windows:

```bash
./scripts/changed-archive.sh v2.0.0-beta.5          # Linux, macOS, Git Bash
./scripts/changed-archive.sh v2.0.0-beta.5 zip
```

```powershell
.\scripts\changed-archive.ps1 -From v2.0.0-beta.5
.\scripts\changed-archive.ps1 -From v2.0.0-beta.5 -Format zip
```

---

## FAQ ❓

### How to set up SMTP with Microsoft Entra ID (Azure) and XOAUTH2?
Register an application in Microsoft Entra ID with the delegated `https://outlook.office.com/SMTP.Send` permission and a client secret. The [PHPMailer Wiki Guide](https://github.com/PHPMailer/PHPMailer/wiki/Microsoft-Azure-and-XOAUTH2-setup-guide) covers the portal steps. To easily generate the required refresh token, run `php bin/get-oauth-token.php --provider=azure`. Both `'Azure'` and `'Microsoft'` are accepted as `SMTP_XOAUTH_PROVIDER`; see the [configuration reference](docs/installation/config-file.md#xoauth2-with-microsoft-entra-id).

### How to set up SMTP with Google and XOAUTH2?
You can find the setup guide for Google accounts and XOAUTH2 authentication in the [Using Gmail with XOAUTH2 PHPMailer Wiki](https://github.com/PHPMailer/PHPMailer/wiki/Using-Gmail-with-XOAUTH2). To easily generate the required refresh token, run `php bin/get-oauth-token.php --provider=google`.

### Where can I find AI crawler and LLM context files?
phpwcms includes standard `/ai.txt` and `/llms.txt` files in the repository root (project overview and crawling policy). Distribution templates are also provided as `example.ai.txt` and `example.llms.txt`.

For the full documentation set, `docs/llms.txt` is a curated index of all 93 documentation pages with descriptions, and `docs/llms-full.txt` contains every page concatenated in reading order. Regenerate both after documentation changes with `php docs/_authoring/gen-llms.php`.

---

## Sponsors & Supporters 💖

<a href="https://www.jetbrains.com/?from=phpwcms" target="_blank" rel="noopener noreferrer">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/JetBrains/logos/refs/heads/master/web/jetbrains/jetbrains-white.svg">
    <source media="(prefers-color-scheme: light)" srcset="https://raw.githubusercontent.com/JetBrains/logos/refs/heads/master/web/jetbrains/jetbrains.svg">
    <img alt="JetBrains" src="https://raw.githubusercontent.com/JetBrains/logos/refs/heads/master/web/jetbrains/jetbrains.svg" height="42">
  </picture>
</a>

Many thanks to **[JetBrains](https://www.jetbrains.com/)** for supporting **phpwcms** with complimentary [PhpStorm](https://www.jetbrains.com/phpstorm/) licenses through their [Open Source Support Program](https://www.jetbrains.com/community/opensource/).

---

## Third-Party Libraries & Acknowledgements 📚

**phpwcms** incorporates and builds upon outstanding open-source libraries and components:

### Backend & PHP Packages (Composer)
* **[AntiXSS](https://github.com/voku/anti-xss)**: XSS filtering used for user supplied HTML (MIT).
* **[CommonMark](https://commonmark.thephpleague.com/)**: Markdown parser based on the CommonMark specification (BSD-3-Clause).
* **[HTML Purifier](https://htmlpurifier.org/)**: Standards-compliant HTML filter and purification library (LGPL-2.1+).
* **[Html2Text](https://github.com/mtibben/html2text)**: Converts HTML into clean, formatted plain text (GPL-2.0+).
* **[IDNA Convert](https://github.com/algo26-matthias/idna-convert)**: Internationalized domain name (IDN) encoder/decoder (LGPL-2.1+).
* **[MediaWiki Components](https://www.mediawiki.org)**: IPTC and SVG Reader classes (GPL-2.0).
* **[mPDF](https://mpdf.github.io/)**: Optional PDF export backend for `?print=2` (`enable_pdf = 1`), installed via Composer or the `phpwcms-mpdf-addon.zip` addon (GPL-2.0-only).
* **[OAuth2 Client](https://github.com/thephpleague/oauth2-client)**: OAuth 2.0 client framework with Google provider (MIT). The Microsoft Entra ID provider from [ipwsystems/oauth2-entraid-provider](https://bitbucket.org/ipwsystems/oauth2-entraid-provider) is bundled in `include/inc_lib/classes/oauth2-entraid/` (MIT).
* **[PHPMailer](https://github.com/PHPMailer/PHPMailer)**: Full-featured email creation and transport library with XOAUTH2 support (LGPL-2.1).
* **[PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet)**: Reading and writing spreadsheet files (MIT).
* **[Portable UTF-8](https://github.com/voku/portable-utf8)**: Charset conversion, UTF-8 validation and slug generation (MIT / Apache-2.0).
* **[Google2FA](https://github.com/antonioribeiro/google2fa)** & **[BaconQrCode](https://github.com/Bacon/BaconQrCode)**: Two-Factor Authentication (TOTP) and QR code generation (MIT / BSD-2-Clause).
* **[Guzzle](https://github.com/guzzle/guzzle)**: Extensible PHP HTTP client and PSR-7 implementation (MIT).
* **[SimplePie](http://simplepie.org/)**: RSS and Atom feed parser (BSD-3-Clause).
* **[SVG Sanitize](https://github.com/darylldoyle/svg-sanitizer)**: SVG cleaning and sanitization utility (GPL-2.0+).
* **[Symfony Polyfills](https://github.com/symfony/polyfill)** & **[strftime Polyfill](https://github.com/php81-bc/strftime)**: Backward compatibility for PHP 8.0-era functions and `strftime()` (MIT).
* **[Textile Parser](https://github.com/textile/php-textile)**: Textile markup parser (BSD-3-Clause).
* **[UniversalFeedCreator](https://github.com/flack/UniversalFeedCreator)**: Feed generation for RSS, Atom, and OPML formats (LGPL-2.1+).
* **[ZipStream-PHP](https://github.com/maennchen/ZipStream-PHP)**: Streaming zip archive generator used with PhpSpreadsheet (MIT).

### Frontend Libraries & Client Assets (npm)
* **[Ace Editor](https://ace.c9.io/)**: High-performance in-browser code and template editor (BSD-3-Clause).
* **[Bootstrap 5](https://getbootstrap.com/)**: Responsive HTML/CSS backend and template component framework (MIT).
* **[Bootstrap Icons](https://icons.getbootstrap.com/)**: SVG icon set used by the backend and default templates (MIT).
* **[Bootstrap 6](https://getbootstrap.com/)**: Bootstrap 6.0 alpha.2 CSS/JS bundled for the preview `bootstrap-6` template set (MIT).
* **[Bulma](https://bulma.io/)**: CSS framework bundled for the `bulma` template set (MIT).
* **[CKEditor](https://ckeditor.com/)**: Legacy WYSIWYG rich text editor (GPL / LGPL / MPL; shipped 4.22.1 carries the independent in-house CVE-2024-24815 CDATA parser backport).
* **[CookieConsent](https://cookieconsent.orestbida.com/)**: Modern cookie consent banner engine (MIT).
* **[Day.js](https://day.js.org/)**: Fast 2kB alternative to Moment.js with internationalized date handling (MIT).
* **[Dropzone](https://www.dropzone.dev/)**: Drag-and-drop file upload interface (MIT).
* **[exif-js](https://github.com/exif-js/exif-js)**: Client-side EXIF metadata reader for uploaded images (MIT).
* **[Flag Icons](https://flagicons.lipis.dev/)**: SVG flag icons for language selection (MIT).
* **[Flatpickr](https://flatpickr.js.org/)**: Lightweight datetime picker (MIT).
* **[Font Awesome Free](https://fontawesome.com)**: Comprehensive vector icon library (CC BY 4.0 / SIL OFL 1.1 / MIT).
* **[GLightbox](https://biati-digital.github.io/glightbox/)**: Pure JavaScript responsive image and media lightbox (MIT).
* **[jQuery](https://jquery.com/)**: Core JavaScript library (MIT).
* **[Pico CSS](https://picocss.com/)**: Minimal semantic CSS framework bundled for the `pico` template set (MIT).
* **[SimpleGMaps](https://github.com/SubZane/simplegmaps)**: Google Maps integration (MIT).
* **[SortableJS](https://sortablejs.github.io/Sortable/)**: Reorderable drag-and-drop lists (MIT).
* **[Splide](https://splidejs.com/)**: Accessible, lightweight slider and carousel (MIT).
* **[SWFObject](https://github.com/swfobject/swfobject)**: Flash embedding helper kept for legacy content parts (MIT).
* **[Tailwind CSS](https://tailwindcss.com/)**: Utility-first CSS framework with compiled stylesheet bundled for the `tailwind` template set (MIT).
* **[TinyMCE](https://www.tiny.cloud/)**: Default rich-text WYSIWYG editor (MIT).
* **[Tom Select](https://tom-select.js.org/)**: Versatile select UI control with autocomplete (Apache-2.0).
* **[UIkit](https://getuikit.com/)**: Lightweight front-end framework (CSS, JS, icons) bundled for the `uikit` template set (MIT).
* **[Video.js](https://videojs.com/)**: HTML5 web video player framework (Apache-2.0).

Extensions and third-party libraries are copyright of their respective owners. Complete licensing details can also be inspected directly in the backend under **About** (`phpwcms.php?do=about`).

---

## License & Copyright 📄

phpwcms is open-source software released under the **[GNU General Public License v2 (GPL-2.0)](https://opensource.org/licenses/GPL-2.0)**.  
Copyright &copy; 2002&ndash;2026 [Oliver Georgi](https://www.phpwcms.org). All rights reserved.
