---
title: Third-party libraries
description: Open-source libraries, frameworks and assets bundled with or supported by phpwcms.
sidebar_position: 2
---

# Third-party libraries

> Source: `README.md` (Third-Party Libraries & Acknowledgements), `include/inc_tmpl/about.tmpl.php`, `composer.json`, `package.json`, `template/sets/*/vendor/`

phpwcms incorporates and builds upon open-source libraries and components. This page lists the main third-party packages; the complete license texts ship with their files, the backend **About** page (`phpwcms.php?do=about`) lists the acknowledgements, and the repository [README third-party section](https://github.com/slackero/phpwcms/blob/v2-dev/README.md#third-party-libraries--acknowledgements-) mirrors this list.

## Backend and PHP packages (Composer)

| Library | Purpose | License |
| ------- | ------- | ------- |
| [AntiXSS](https://github.com/voku/anti-xss) | XSS filtering for user supplied HTML | MIT |
| [CommonMark](https://commonmark.thephpleague.com/) | Markdown parser based on the CommonMark specification | BSD-3-Clause |
| [Guzzle](https://github.com/guzzle/guzzle) | Extensible PHP HTTP client and PSR-7 implementation | MIT |
| [HTML Purifier](https://htmlpurifier.org/) | Standards-compliant HTML filter and purification library | LGPL-2.1+ |
| [Html2Text](https://github.com/mtibben/html2text) | Converts HTML into clean, formatted plain text | GPL-2.0+ |
| [IDNA Convert](https://github.com/algo26-matthias/idna-convert) | Internationalized domain name encoder/decoder | LGPL-2.1+ |
| [MediaWiki Components](https://www.mediawiki.org) | IPTC and SVG Reader classes | GPL-2.0 |
| [mPDF](https://mpdf.github.io/) | Optional PDF export backend for `?print=2` (`enable_pdf = 1`), Composer or `phpwcms-mpdf-addon.zip` | GPL-2.0-only |
| [OAuth2 Client](https://github.com/thephpleague/oauth2-client) | OAuth 2.0 client framework with Google provider | MIT |
| [Microsoft Entra ID Provider](https://bitbucket.org/ipwsystems/oauth2-entraid-provider) | Bundled Entra ID provider in `include/inc_lib/classes/oauth2-entraid/` | MIT |
| [PHPMailer](https://github.com/PHPMailer/PHPMailer) | Email creation and transport with XOAUTH2 support | LGPL-2.1 |
| [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) | Reading and writing spreadsheet files | MIT |
| [Portable UTF-8](https://github.com/voku/portable-utf8) | Charset conversion, UTF-8 validation and slug generation | MIT / Apache-2.0 |
| [Google2FA](https://github.com/antonioribeiro/google2fa) & [BaconQrCode](https://github.com/Bacon/BaconQrCode) | Two-Factor Authentication (TOTP) and QR code generation | MIT / BSD-2-Clause |
| [SimplePie](http://simplepie.org/) | RSS and Atom feed parser | BSD-3-Clause |
| [SVG Sanitize](https://github.com/darylldoyle/svg-sanitizer) | SVG cleaning and sanitization utility | GPL-2.0+ |
| [Symfony Polyfills](https://github.com/symfony/polyfill) & [strftime Polyfill](https://github.com/php81-bc/strftime) | PHP 8.0-era function and `strftime()` compatibility | MIT |
| [Textile Parser](https://github.com/textile/php-textile) | Textile markup parser | BSD-3-Clause |
| [UniversalFeedCreator](https://github.com/flack/UniversalFeedCreator) | Feed generation for RSS, Atom and OPML | LGPL-2.1+ |
| [ZipStream-PHP](https://github.com/maennchen/ZipStream-PHP) | Streaming zip archive generator used with PhpSpreadsheet | MIT |

## Frontend libraries and client assets

| Library | Purpose | License |
| ------- | ------- | ------- |
| [Ace Editor](https://ace.c9.io/) | In-browser code and template editor | BSD-3-Clause |
| [Bootstrap 5](https://getbootstrap.com/) | Backend UI and `bootstrap-5` template set framework | MIT |
| [Bootstrap Icons](https://icons.getbootstrap.com/) | SVG icon set for backend and template sets | MIT |
| [CKEditor](https://ckeditor.com/) | Legacy WYSIWYG rich text editor (4.22.1 with in-house CVE-2024-24815 backport) | GPL / LGPL / MPL |
| [CookieConsent](https://cookieconsent.orestbida.com/) | Cookie consent banner engine | MIT |
| [Day.js](https://day.js.org/) | Internationalized date handling | MIT |
| [Dropzone](https://www.dropzone.dev/) | Drag-and-drop file upload interface | MIT |
| [exif-js](https://github.com/exif-js/exif-js) | Client-side EXIF metadata reader | MIT |
| [Flag Icons](https://flagicons.lipis.dev/) | SVG flag icons for language selection | MIT |
| [Flatpickr](https://flatpickr.js.org/) | Lightweight datetime picker | MIT |
| [Font Awesome Free](https://fontawesome.com) | Vector icon library | CC BY 4.0 / SIL OFL 1.1 / MIT |
| [GLightbox](https://biati-digital.github.io/glightbox/) | Responsive image and media lightbox | MIT |
| [jQuery](https://jquery.com/) | Core JavaScript library | MIT |
| [SimpleGMaps](https://github.com/SubZane/simplegmaps) | Google Maps integration | MIT |
| [SortableJS](https://sortablejs.github.io/Sortable/) | Reorderable drag-and-drop lists | MIT |
| [Splide](https://splidejs.com/) | Accessible slider and carousel | MIT |
| [SWFObject](https://github.com/swfobject/swfobject) | Flash embedding helper for legacy content parts | MIT |
| [TinyMCE](https://www.tiny.cloud/) | Default rich-text WYSIWYG editor | MIT |
| [Tom Select](https://tom-select.js.org/) | Select UI control with autocomplete | Apache-2.0 |
| [Video.js](https://videojs.com/) | HTML5 web video player framework | Apache-2.0 |

## Template set frameworks

Modern template sets vendor their framework files and license files under `template/sets/<slug>/vendor/`:

| Set | Bundled library | License |
| --- | --- | --- |
| `bootstrap-5` | [Bootstrap 5](https://getbootstrap.com/) 5.3, [Bootstrap Icons](https://icons.getbootstrap.com/) | MIT — [bootstrap](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-5/vendor/bootstrap/LICENSE), [icons](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-5/vendor/bootstrap-icons/LICENSE) |
| `bootstrap-6` | [Bootstrap 6](https://getbootstrap.com/) 6.0 alpha.2, [Bootstrap Icons](https://icons.getbootstrap.com/) | MIT — [bootstrap](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-6/vendor/bootstrap/LICENSE), [icons](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-6/vendor/bootstrap-icons/LICENSE) |
| `tailwind` | [Tailwind CSS](https://tailwindcss.com/) 4 | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/tailwind/vendor/tailwind/LICENSE) |
| `uikit` | [UIkit](https://getuikit.com/) 3 (CSS, JS, icons) | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/uikit/vendor/uikit/LICENSE.md) |
| `bulma` | [Bulma](https://bulma.io/) 1.0 | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bulma/vendor/bulma/LICENSE) |
| `pico` | [Pico CSS](https://picocss.com/) 2 | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/pico/vendor/pico/LICENSE.md) |
| `plain`, `legacy` | none | — |

See [Assets and libs](../templates/assets-and-libs.md) for the `template/lib/` inventory and `template/sets/` resolution rules.

## Related

- [System requirements](index.md)
- [Assets and libs](../templates/assets-and-libs.md)
- [Template system](../templates/template-system.md)
