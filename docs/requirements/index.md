---
title: System requirements
description: Server, PHP, database and extension requirements for running phpwcms 2.x.
sidebar_position: 1
---

# System requirements

> Source: `README.md` (Server & System Requirements), `composer.json`, `setup/setup.php`

## Server

| Requirement | Minimum | Recommended |
| ----------- | ------- | ----------- |
| PHP | 8.5 | 8.5 / 8.6 (tested on 8.5, 8.6) |
| MySQL / MariaDB | 5.5 | MariaDB 10.4+ / MySQL 8.0+, InnoDB, utf8mb4 |
| Web server | Apache with `mod_rewrite`, Nginx or IIS | Apache / Nginx |

Server config templates ship in the repo root: `_.htaccess` (Apache), `nginx.conf`, `web.config` (IIS).

## PHP extensions

Required for all features:

- `intl` — collation, internationalization
- `gd` — image scaling, cropping, thumbnails
- `iconv`, `mbstring` — multi-byte encoding handling
- `mysqli` — database driver
- `fileinfo` — MIME validation on upload
- `xmlreader`, `libxml`, `dom`, `simplexml` — feeds, sitemaps, XML processing
- `openssl` — secure SMTP, crypto, API transport
- `curl`, `bcmath` — external HTTP APIs, payment calculations
- `zip`, `zlib` — spreadsheet/archive handling, compressed HTTP responses
- `ctype` — string classification

Optional:

- `sodium` — signing/verification of whitelabel license keys and of signed release manifests (`.update-manifest.sig`). Without it the installation runs normally with standard phpwcms branding; whitelabel license entry and validation are disabled, and release manifest signature verification is not available.

Image tooling beyond GD: ImageMagick and Ghostscript extend supported input formats (EPS/AI/PS/PDF conversion, sharpening, colorspace control) when configured; the ImageMagick `policy.xml` needs read rights for PDF/EPS/PS/XPS (never write rights); see [Image processing](../administration/image-processing.md).

## Composer dependencies

Releases ship `include/vendor/` prebuilt. Installing from Git requires `composer install` (PHP 8.5). Key libraries: PHPMailer 7.5.3+, TinyMCE 8.12+, PhpSpreadsheet 5.14+, SimplePie 1.9+, CommonMark 2.13+, Textile 4.1.20+, HTMLPurifier 4.19+, league/oauth2-client 2.10.1+ with the Google provider. Frontend PDF export additionally accepts the optional `mpdf/mpdf` 8.3+ package or `phpwcms-mpdf-addon.zip`; the setup wizard can download and extract the addon when its PDF export checkbox is selected (needs the `zip` extension and HTTPS access to github.com). The Microsoft Entra ID OAuth2 provider is bundled in `include/inc_lib/classes/oauth2-entraid/` (MIT, based on `ipwsystems/oauth2-entraid-provider` 2.0.0) and needs no separate Composer package.

The shipped vendor tree carries local security backports for GHSA-9fwh-fc64-58p8 / CVE-2026-111234 (high; SimplePie through 1.9.0 rejects non-http(s) feed URLs) and GHSA-24jr-wwcr-xcgm / CVE-2026-142188 (medium; HTMLPurifier through 4.19.1 matches the host blacklist case-insensitively) until fixed upstream releases exist. It also carries the upstream SimplePie PHP 8.5 fixes for scheme-less IRI handling (`48788f4ca7` / #949 and `51a716faca` / #979) in `include/vendor/simplepie/simplepie/src/IRI.php`, which remove the “Using null as an array offset” deprecations. Textile 4.1.20 fixes GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2 (medium; affected ≤4.1.16). CommonMark 2.13.0 fixes GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1) and GHSA-5gh6-chcf-gvwv / PKSA-xfng-ksst-nh51 (medium; Embed extension fetching, affected >=2.3.0,<2.12.0). PHPMailer 7.5.3 fixes GHSA-p23h-7qxh-jj2j / PKSA-pw3p-wnwk-mfk3 (medium; `base64EncodeWrapMB()` infinite loop, affected ≤7.5.0), nette/utils 4.1.7 (3.2.11 on the legacy line) fixes GHSA-hccp-p4jh-xqp3 / PKSA-n1cr-865k-z8y6 (low; `Strings::toAscii()`/`webalize()`, quadratic time), and Guzzle 8.9.1 with PSR-7 3.8.0 fixes GHSA-jxpx-53gf-mvvw (high; affected >=7.0.0,<7.19.1 and >=8.0.0,<8.8.1) on the 1.12 and 2.0 lines. `composer update` or a vendor-replacing `composer install` removes these backports; re-apply them from the repository or wait for a release that ships fixed package versions. `tests/core/test-vendor-security-patches.php` verifies the security backports; `tests/core/test-simplepie-iri-php85.php` verifies the SimplePie PHP 8.5 fixes.

## Client

Backend UI is Bootstrap 5 based and targets current evergreen browsers; no legacy IE support. Frontend output is what your templates build — phpwcms imposes no browser baseline beyond your own CSS.

## Docker

A complete local stack (PHP 8.5 with Apache and nginx/PHP-FPM, MariaDB 10.11, phpMyAdmin, Mailpit, image tools with a build-time Ghostscript/ImageMagick policy check) ships as `docker-compose.yml` / `Dockerfile` / `Dockerfile.fpm` — see [Docker installation](../installation/docker.md).

## Related

- [Fresh installation](../installation/fresh-install.md)
- [Setup wizard](../installation/setup-wizard.md)
- [Third-party libraries](02-third-party-libraries.md)