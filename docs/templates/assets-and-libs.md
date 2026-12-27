---
title: Assets and libs
description: The template/lib inventory, include/inc_js, the JS:CSS head comment convention and build managed assets.
sidebar_position: 5
---
# Assets and libs

> Source: `template/lib/`, `include/inc_js/`, `include/inc_front/js.inc.php`, `include/inc_front/lib/js.jquery.default.php`, `include/build/build-css.js`, `include/build/build-js.js`

## Template set assets

A template set under `template/sets/<slug>/` is self-contained: its `set.php` manifest lists the set-relative CSS and JS files emitted into the page head before template CSS, and templates reference set-local files with `{SET}` (`TEMPLATE_PATH . 'sets/<slug>/'`). Bundled framework files and their licenses live in the set's `vendor/` directory; `css/`, `js/` and `img/` hold set-specific assets. Sets never reference `template/lib/` or external URLs. `tmpl/` and the PHP manifest/config files (including the setup-only `presets.php` page layout presets) are blocked from web access by the shipped server rules. The `tailwind` set's `vendor/tailwind/tailwind.css` is compiled from `template/sets/tailwind/css/source.css`; its `@source` directives scan `tmpl/`, `custom/cntpart/`, `template_default.php` and `css/set.css`. Rebuild it after adding utility classes there. Tailwind CSS is precompiled and is not generated at runtime, so classes emitted only from database content or PHP strings are not available unless they are present in the scanned sources or added to the build. See [template sets](template-system.md#template-sets).

### Bundled framework libraries and licenses

| Set | Bundled library | License |
| --- | --- | --- |
| `bootstrap-5` | [Bootstrap 5](https://getbootstrap.com/) 5.3, [Bootstrap Icons](https://icons.getbootstrap.com/) | MIT — [bootstrap](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-5/vendor/bootstrap/LICENSE), [icons](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-5/vendor/bootstrap-icons/LICENSE) |
| `bootstrap-6` | [Bootstrap 6](https://getbootstrap.com/) 6.0 alpha.2, [Bootstrap Icons](https://icons.getbootstrap.com/) | MIT — [bootstrap](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-6/vendor/bootstrap/LICENSE), [icons](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bootstrap-6/vendor/bootstrap-icons/LICENSE) |
| `tailwind` | [Tailwind CSS](https://tailwindcss.com/) 4 | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/tailwind/vendor/tailwind/LICENSE) |
| `uikit` | [UIkit](https://getuikit.com/) 3 (CSS, JS, icons) | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/uikit/vendor/uikit/LICENSE.md) |
| `bulma` | [Bulma](https://bulma.io/) 1.0 | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/bulma/vendor/bulma/LICENSE) |
| `pico` | [Pico CSS](https://picocss.com/) 2 | MIT — [license](https://github.com/slackero/phpwcms/blob/v2-dev/template/sets/pico/vendor/pico/LICENSE.md) |
| `plain`, `legacy` | none | — |

Image galleries and lightboxes use core [GLightbox](https://biati-digital.github.io/glightbox/) (MIT) in `template/lib/glightbox/`, initialized by `initGlightbox()`/`initSlimbox()`; the `uikit` set does not use `uk-lightbox`. The complete library list is in [Third-party libraries](../requirements/02-third-party-libraries.md), the [README third-party section](https://github.com/slackero/phpwcms/blob/v2-dev/README.md#third-party-libraries--acknowledgements-) and the backend **About** page.

## template/lib/

Libraries a template's markup or settings pull in. Everything under `template/lib/` belongs to the template distribution, not the core; sets do not depend on it.

| Directory | Purpose | Loaded by |
| --------- | ------- | --------- |
| `bootstrap5/` | Bootstrap CSS and bundle JS | `<!-- JS: … -->`/`<!-- CSS: … -->` comments or htmlhead markup |
| `bootstrap-icons/` | Icon font CSS plus fonts | template markup |
| `cookieconsent2/` | Silktide consent scripts and themes | Template setting *Cookie consent v2* — the theme field names a CSS file in this directory, loaded with CDN fallback to cdnjs 1.0.10 |
| `cookieconsent3/` | orestbida `CookieConsent.run()` assets, components CSS and `lang/<lang>.json` translations | Template setting *Cookie consent v3*; CDN variant pulls jsdelivr 3.3.0 |
| `glightbox/` | Lightbox | `initGlightbox()` (article summary and image lightboxes), options via `$phpwcms['glightbox_options']` |
| `jquery/` | One minified jQuery per supported line: 3.7.1, 3.8.0, 4.0.0, 4.1.0 plus migrate builds and `plugin/`. Legacy 1.12.4 and 2.2.4 are offered only when `enable_deprecated` is on | Selected by the template's JS library setting |
| `jquery/plugin/` | Standalone jQuery plugins: cycle, dimensions, easing, fancybox, mousewheel, switchClass, zebra_accordion | `<!-- JS: <name> -->` for any `jquery.<name>.js` file |
| `simplegmaps/` | Google Maps wrapper | Content part templates load it via a `<!-- JS:{TEMPLATE}lib/simplegmaps/simplegmaps.min.js -->` comment, e.g. `template/inc_cntpart/tabs/simplegmaps.tmpl` |
| `splide/` | Slider | Content part templates reference it through `<!-- CSS: template/lib/splide/splide.min.css -->` and `<!-- JS: template/lib/splide/splide.min.js -->`, e.g. `template/inc_cntpart/images/Splide-Slider-Single-Image.tmpl` |
| `swfobject/` | SWFObject 2.2 for legacy Flash content parts | `initSwfObject()` loads the local copy; the Google CDN fallback is pinned with SRI |
| `video-js/` | video.js player | `initVideoJs()` for multimedia content parts; falls back to the CDN `vjs.zencdn.net/8.24.2/` unless `template/lib/video-js/video.min.js` exists or `$phpwcms['video-js']` sets a path |

## include/inc_js/

Core frontend scripts served from the include tree:

| File | Purpose |
| ---- | ------- |
| `phpwcms.js` / `phpwcms.min.js` | phpwcms own frontend helper code (minified via build) |
| `bootstrap.bundle.min.js` | Backend-side copy of the Bootstrap bundle |
| `dropzone.min.js`, `exif.min.js`, `flatpickr.min.js` | Upload and date picker assets for backend forms |
| `dayjs.min.js` + `dayjs-locale/` | Date handling in the backend |
| `jquery/jquery-3.8.0.min.js` | Backend jQuery (frontend keeps `template/lib/jquery/jquery-3.7.1.min.js` and gains 3.8.0/4.1.0) |
| `ace/` | Ace code editor used by the template and code editors in the backend |
| `jquery/tom-select.complete.min.js` | Tom Select autocomplete/select widget used by backend multi-selects |

Backend CSS copies live in `include/inc_css/`: `backend.min.css`, `dropzone.min.css`, `flatpickr.min.css`, `flatpickr-material.min.css`, `tom-select.bootstrap5.css`, `fontawesome.solid.min.css`.

`template/inc_js/` is the template-side counterpart: `frontend.js` (loaded by `initFrontendJS()`, the template *frontend.js* switch or the legacy `frontend.js` detection) and `imagezoom.js` for the click-zoom image popup.

## The <!-- JS: --> and <!-- CSS: --> convention

`renderHeadJS()` and `renderHeadCSS()` handle both comment markers, wherever they appear in template, block or content markup:

| Argument | Result |
| -------- | ------ |
| `<name>` without extension | `initJSLib()` plus `initJSPlugin('<name>')` → loads `template/lib/jquery/plugin/jquery.<name>.js` |
| `initJSLib` | Loads only the selected base library |
| `file.js` | External `<script>` from the template path; `{TEMPLATE}` inside the path is resolved first |
| `https://…`, `//…` | External `<script>` from the remote URL |
| `https://…|sha384-…` | External `<script>` with `integrity` and `crossorigin="anonymous"`, so the browser rejects unverified bytes |
| `ready|<code>`, `domready|<code>`, `onload|<code>` | Inline script executed on DOM ready; jQuery wrapped when the code uses `$()` or `jQuery()` |
| `<code>` | Inline script emitted once per unique code into `<head>` |
| CSS argument ending `.css` | External stylesheet link, relative to the template path |
| CSS argument ending `.css|sha384-…` | External stylesheet link with `integrity` and `crossorigin="anonymous"` |
| CSS argument with a `.` but no `.css` or plain rule text | Inline `<style>` block, emitted once per unique code |

All entries land in the shared array `$block['custom_htmlhead']` keyed by MD5, so repeated tags emit one tag only.

## JS library wrappers

The template's JS library setting selects one wrapper file, loaded as `include/inc_front/lib/js.` + name + `.inc.php`. `$phpwcms['js_lib_default']` merged in `default.inc.php` defines jQuery 3.7.1, 3.8.x and 4.x, each with `-migrate` and `-slim` variants. `$phpwcms['js_lib_deprecated']` holds the latest legacy lines, 1.12.4 and 2.2.4 with Migrate 1.4.1, offered in the template editor only when `$phpwcms['enable_deprecated']` is on; an already stored `jquery-1.12`/`jquery-2.2` keeps loading without the flag. Both predate the jQuery 3.5 XSS fixes, so use them only for templates that cannot move. `js.jquery.default.php` holds the shared plugin/loader functions, e.g. `initJSPlugin()` and the `initSlimbox()` alias for `initGlightbox()`.

An invalid library name falls back to the `jquery-3.8-migrate` wrapper. `PHPWCMS_USE_CDN` (template checkbox plus `$block['jslib']` wrapper) switches local copies to jquery.com URLs. CDN jQuery files are pinned with SRI hashes in `phpwcms_jquery_cdn_link()`, so an altered CDN copy is rejected by the browser.

## Build managed files

`npm run build` (scripts `build:css`, `build:js` in `package.json`) regenerates shipped third party assets from `node_modules`:

- `include/build/build-js.js` — terser-minifies `include/inc_js/phpwcms.js`, copies Bootstrap bundle, Dropzone, Flatpickr, dayjs, Tom Select (to `include/inc_js/jquery/`), jQuery 3.7.1, 3.8.0 and 4.1.0 (backend 3.8.0), video.js, GLightbox and vanilla-cookieconsent into their destinations, syncs the Ace editor subset into `include/inc_js/ace/` and applies patched minification to the legacy cookieconsent2 script.
- `include/build/build-css.js` — copies Bootstrap, Bootstrap Icons, Dropzone, Flatpickr, Tom Select, Font Awesome solid, video.js, GLightbox and cookieconsent3 CSS.

Destinations include both `include/inc_js/` (backend) and `template/lib/` (frontend). Do not hand-edit these copies — edit the npm dependency set and rebuild. `cookieconsent2/cookieconsent.min.js` is pinned by the build script rather than synced from a current node_modules package.

## Editor libraries

The backend WYSIWYG editors load per `$phpwcms['wysiwyg_editor']` from `include/inc_lib/wysiwyg.editor.inc.php`:

| Value | Editor | Asset location |
| ----- | ------ | -------------- |
| 0 | none | textarea only |
| 1 | CKEditor (legacy) | `include/inc_ext/ckeditor/` (CKEditor 4.22.1 LTS line with independent CVE-2024-24815 CDATA hardening), configs in `template/config/ckeditor/` |
| 2 | TinyMCE 8 | `include/vendor/tinymce/tinymce/`, translations from `include/vendor/mklkj/tinymce-i18n/langs/` |

They are backend-only; frontend pages never include them. The shipped server rules keep `include/inc_ext/` and `include/vendor/` private and except exactly these two asset paths, so both editors load straight from their package directories. Remove or narrow an exception and the editor silently falls back to a plain textarea. The legacy swfobject loader (`initSwfObject()`) serves the remaining Flash content parts from the vendored `template/lib/swfobject/swfobject.js`; the Google CDN fallback is pinned with SRI.

## Related

- [Template system](template-system.md)
- [Layout tags](layout-tags.md) — the `<!-- JS: … -->`/`<!-- CSS: … -->` syntax