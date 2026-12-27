---
title: Template system
description: Layout templates, page layouts, template sets with page layout presets, content part templates and how the chosen template resolves per request.
sidebar_position: 1
---
# Template system

> Source: `include/inc_front/content.func.inc.php`, `include/inc_tmpl/admin.templates.tmpl.php`, `include/inc_tmpl/admin.pagelayout.tmpl.php`

phpwcms separates layout from content with three independent pieces. You edit them all in the backend admin panel, and every piece has a file based fallback layer under the active `template/` directory.

| Piece | Managed in | Database | File fallback |
| ----- | ---------- | -------- | ------------- |
| **Page layout** | Admin &rarr; Page layout (`p=8`) | `phpwcms_pagelayout` (serialized in `pagelayout_var`) | only through template sections, see below |
| **Layout template** | Admin &rarr; Templates (`p=11`) | `phpwcms_template` (serialized in `template_var`) | `template/inc_settings/template_default/` overrides |
| **Template set** | selected in the layout template | `set` in `template_var` | `template/sets/<slug>/`, then legacy `template/sets/legacy/` |
| **Content part template** | selected per content part | filename stored in `acontent_template` | `template/inc_cntpart/<type>/`, then the active template set |

## Layout template versus page layout

The layout template holds the editable skeleton of a page: the HTML head extensions, the block texts — header, main, left, right, footer, error — plus classes and settings for tracking, cookie consent and the JavaScript library. All of it serializes into `phpwcms_template.template_var` and arrives in the frontend as the `$block` array.

The page layout defines how the blocks are *assembled*: render mode (table, div, custom), column type, spacing and per-block width or background settings. It serializes into `phpwcms_pagelayout.pagelayout_var` and arrives as `$pagelayout`.

Both are required. If no page layout exists at all the frontend stops with a login notice, because a page cannot be assembled.

## Template fallback chain

### Which layout template is used

| Order | Source |
| ----- | ------ |
| 1 | The template ID assigned to the current structure level (`acat_template`) |
| 2 | The template flagged as default (`template_default = 1`) |
| 3 | Any non-deleted template, ordered `template_default DESC` |

The chain runs in `content.func.inc.php` right after the breadcrumb is built. A copy operation in the template list (`&c=1`) creates a new template row with the same serialized settings.

### Which page layout is used

The chosen template references a page layout by ID (`template_layout`). If the template has none, the page layout flagged `pagelayout_default = 1` is used.

### Which content part template is used

Each content part renderer follows the same chain:

1. Selected template (`acontent_template`): unqualified `template/inc_cntpart/<type>/<name>.tmpl` site file wins, then active set `custom/cntpart/<type>/<name>.tmpl`; set-qualified `<set>:<name>` resolves the named set's `custom/cntpart/`.
2. Active set fallback `custom/tmpl/<name>.tmpl`, then `template/sets/<set>/tmpl/<name>.tmpl`.
3. Legacy fallback `sets/legacy/custom/tmpl/<name>.tmpl`, then `sets/legacy/tmpl/<name>.tmpl`.
4. Hard-coded minimal markup inside the renderer, when none exists.

`template/inc_default/` is removed from the shipped tree. Leftover old `template/inc_default/*.tmpl` files are ignored by the resolver; updates migrate customized old copies to `template/sets/legacy/custom/tmpl/`. The backend dashboard template lives at `template/startup.php`.

Example from the text-with-image renderer `cnt1.article.inc.php`: selected `inc_cntpart/imagetext/<name>` or set `custom/cntpart/imagetext/<name>` &rarr; active set `tmpl/imagetext.tmpl` &rarr; legacy fallback &rarr; inline fallback. Type 29 (image div) additionally picks `list.images.tmpl` when the content part runs in list mode. Image special (31) picks `list.imagespecial.tmpl` accordingly.

Content part templates may carry `<!--SECTION_NAME_START//-->…<!--SECTION_NAME_END//-->` blocks that the renderer reads with `get_tmpl_section()`; unneeded sections are stripped with `replace_tmpl_section()`.

## File based template sections

A template can pull each block text from a file instead of the database field. In the template editor, every block offers a file select fed by `template/inc_cntpart/template-sections/`:

| Block field | Directory under `template/inc_cntpart/template-sections/` |
| ----------- | ---------------------------------------------------------- |
| htmlhead | `head/` |
| header text | `header/` |
| main text | `main/` |
| footer text | `footer/` |
| left text | `left/` |
| right text | `right/` |
| error text | `error/` |

Custom blocks use the lowercase block name as directory (`<customblock>_file`). When the file exists its content replaces the template's block text. This lets you keep template sections in version control.

> **Note:** Serialized templates that still hold a single CSS string (very old rows) are normalized to an array at load time.

## Template sets

A template set packages the fallback templates, `$template_default` overrides and framework assets for one CSS framework. Sets live in self-contained directories under `template/sets/<slug>/`:

```text
template/sets/bootstrap-5/
  set.php                 # manifest: label, CSS/JS assets, default flag
  presets.php             # optional page layout presets for fresh installs
  template_default.php    # optional $template_default overrides
  tmpl/                   # fallback templates (<type>.tmpl names)
  css/                    # set-local CSS
  js/                     # set-local JS
  img/                    # set-local images
  vendor/                 # bundled framework files and licenses
  module/                 # optional module template overrides
    shop/en.html
    calendar/calendar.tmpl
    glossary/default/default.tmpl
  custom/                 # optional set overlay (shipped examples/extras)
    template_default.php
    tmpl/<name>.tmpl
    cntpart/<type>/<file>.tmpl
    settings/template_default/<file>.php
    module/<module>/<file>
```

Set overlay resolution: `custom/` beats the set's base directory for `tmpl/`, `module/` and `settings/template_default/`; `cntpart/` lives only under `custom/cntpart/` (set-provided selectable examples). Site directories (`template/inc_cntpart/`, `template/inc_settings/template_default/`) win over set files, so user customizations stay outside sets and survive set updates.

- Content part template: site `template/inc_cntpart/<type>/<file>` → active set `custom/cntpart/<type>/<file>` → fallback chain. Backend dropdown values for set-provided templates are prefixed `<set>:<file>` so selection is unambiguous across installed sets.

Every shipped set provides selectable custom content part variants under `custom/cntpart/`:

| Type | Shipped variant | Applies to |
| --- | --- | --- |
| `images` | `gallery-cards.tmpl`, `gallery-grid.tmpl` | All sets |
| `imagespecial` | `gallery-cards.tmpl` | All sets |
| `filelist` | `cards.tmpl` (download cards), `singleline.tmpl` (compact rows) | All sets |
| `faq` | `cards.tmpl` (always visible), `accordion.tmpl` (open by default) | All sets |
| `tabs` | `pills.tmpl` | `bootstrap-5`, `bootstrap-6` |
| `tabs` | `accordion.tmpl` | `tailwind`, `uikit`, `bulma`, `pico`, `plain`, `legacy` |

These appear in the matching CP template select as `<set>:<file>`, for example `bootstrap-5:gallery-cards.tmpl` or `tailwind:accordion.tmpl`. Each variant uses the owning set's utility classes (or semantic markup for `plain` and `legacy`).
- Settings overwrite: site `template/inc_settings/template_default/<file>` → active set `custom/settings/template_default/<file>` → active set `settings/template_default/<file>` → set defaults; set-provided settings choices use `<set>:<file>` too.
- Fallback template: active set `custom/tmpl/<name>` → active set `tmpl/<name>` → legacy set `custom/tmpl/` → legacy `tmpl/`.
- Set config: set `template_default.php` → set `custom/template_default.php` → template `overwrite` → `acat_overwrite`.
- Page layout preset: `presets.php` returns `layouts` (`full`, `left`, `right`, each with `name` and `maintext`) and a shared `errortext`. The setup wizard reads these files and creates `phpwcms_template` rows; no preset files are read at frontend runtime.

`set.php` returns an array with `label` and optional `labels` (`locale => label`), `description`, `descriptions` (`locale => description`), `css`, `js`, `default`. Brand-name sets (`bootstrap-5`, `bootstrap-6`, `tailwind`, `uikit`, `bulma`, `pico`) omit `labels` and fall back to `label`; add locale entries only when a locale-specific selector label is needed, and keep localizable descriptions in `descriptions`. Localized labels and descriptions stay inside the set definition; the backend selector picks the current backend language, then its base language, then falls back to `label`/`description`. Asset entries are set-relative paths to existing `.css`/`.js` files; external URLs, absolute paths and traversal are rejected. Sets are self-contained and must not depend on `template/lib/` or a CDN. `legacy` is a physical set in `template/sets/legacy/` with the same `tmpl/` contract and no assets; its `print.tmpl`, `pdf.tmpl`, `subscribe.tmpl` and `unsubscribe.tmpl` are resolved through the set chain too.

Module templates follow the same fallback idea: an explicitly selected module template wins, then an optional set override `template/sets/<set>/custom/module/<module>/<name>`, then `template/sets/<set>/module/<module>/<name>`, then the module's own `template/` (or legacy module path). Module CP editors list `custom/module/<module>/` overlays from all sets as `<set>:<name>` choices; shipped `module/<module>/` templates stay fallback-only. Modules resolve through `phpwcms_template_set_module_file()`; shipped modules currently wired are Shop (`shop`), Calendar (`calendar`) and Glossary (`glossary`). The Shop backend reads its `CONFIG` block from the module's `template/` directory because a content part can render under different layout-template sets; set overrides under `custom/module/shop/` or `module/shop/` must keep the same `CONFIG` section as the module template they replace.

The layout template editor's **Template set** selector stores the slug in `template_var['set']` (form field `template_set`). Existing template rows without a value resolve to `legacy`. Fresh installations do not seed hardcoded template rows: setup step 5 lists checkboxes per set and layout (`<slug>:<layout>`) from each set's `presets.php`, with all `bootstrap-5` layouts selected by default. The submitted selection is inserted as `phpwcms_template` rows; the first selected layout becomes the default template, and unchecking everything falls back to `bootstrap-5:full`. The shared `Default Pagelayout` row (`layout_render=2`) is still seeded by `phpwcms_inserts.sql`. The selected set applies to the whole layout template, including explicit content part templates and print/PDF output. Set assets are emitted before template CSS; templates can reference set-local files with `{SET}`, which resolves to `TEMPLATE_PATH . 'sets/<slug>/'` (empty for `legacy`). `tmpl/`, `module/`, `custom/` and the PHP manifest/config files are blocked by the shipped web server rules; `css/`, `js/`, `img/` and `vendor/` stay public.

Shipped sets:

| Slug | Bundled assets | Notes |
| --- | --- | --- |
| `bootstrap-5` | [Bootstrap 5](https://getbootstrap.com/) 5.3 CSS/JS, [Bootstrap Icons](https://icons.getbootstrap.com/) | Default set. Preserves renderer class names; `css/set.css` styles legacy fallback classes and `template_default.php` aligns `cnt23` forms (`form-control`, `form-select`, `btn`, `form-check`, `field_*`, `label_position`) and `cnt12` alignment. Ships `faq.tmpl`, `felogin.tmpl`, `map.tmpl` and `recipe.tmpl` fallbacks. |
| `bootstrap-6` | [Bootstrap 6](https://getbootstrap.com/) 6.0 alpha.2 CSS/JS, [Bootstrap Icons](https://icons.getbootstrap.com/) | Preview while upstream remains alpha. Uses v6 templates (`btn-solid theme-primary`, `form-field` with `check`/`radio`, `md:row-cols-*`, `<details>` accordion, `fg-contrast-warning`), omits dangling sourcemap comments and exposes the ESM bundle as classic `window.bootstrap`. |
| `plain` | `css/set.css` | Framework-free semantic templates, native `<details>` FAQ/tabs, no framework classes, input selectors excluding hidden/button controls, `.newsletter-align-*` and `.form-error`/`.form-success` baseline rules. |
| `tailwind` | `vendor/tailwind/tailwind.css` | [Tailwind CSS](https://tailwindcss.com/) 4 utility templates; compiled stylesheet built from `css/source.css` scanning `tmpl/`, `custom/cntpart/`, `template_default.php` and `css/set.css`, with base resets inside `@layer base`. |
| `uikit` | [UIkit](https://getuikit.com/) 3 CSS/JS + icons | `uk-*` templates, UIkit accordion/FAQ, `uk-grid` attributes and anchor pagination state styles in `css/set.css`. |
| `bulma` | [Bulma](https://bulma.io/) 1.0 CSS | Bulma columns, cards, buttons, forms, dark-mode-safe surfaces, native `<details>` `.tab-list` wrapper, `pagination-list` / `.pagination-link.is-disabled`, and hoverable dropdown defaults. |
| `pico` | [Pico CSS](https://picocss.com/) 2 CSS | Semantic templates styled by Pico, with native `<details>` components and `.newsletter-align-*`/`.form-error`/`.form-success` rules in `css/set.css`. |
| `legacy` | none | Legacy fallback templates; existing rows without `set` resolve here. |

### JavaScript and interactive templates

- `bootstrap-5`: bundled `bootstrap.bundle.min.js` provides the data API used by the set: `data-bs-toggle="collapse"` (FAQ accordion, navbar toggler), `data-bs-toggle="tab"` (tabs template) and `data-bs-toggle="dropdown"` (navigation dropdowns via `template_default.php`).
- `bootstrap-6`: bundled `bootstrap.bundle.min.js` provides `collapse`, `tab` and `menu` (`data-bs-toggle="menu"` for navigation dropdowns); the FAQ template uses native `<details>` and needs no JS.
- `uikit`: bundled `uikit.min.js` and `uikit-icons.min.js` drive `uk-accordion`, `uk-navbar` and `uk-grid` attributes.
- `bulma`, `pico`, `plain` and `tailwind`: no JS bundle; tabs and FAQ use native `<details>` and navigation is static markup.
- Gallery/lightbox markup uses phpwcms core GLightbox (`rel="lightbox"`, `data-gallery`) loaded through `initSlimbox()`/`initGlightbox()`, not framework JS; `UIkit` does not use `uk-lightbox`. The news renderer initializes `initSlimbox()` for non-empty `[GALLERY]` output as well as for article image lightboxes.

Except `legacy`, every shipped set carries a complete fallback template tree, including `faq.tmpl`, `felogin.tmpl`, `map.tmpl`, `recipe.tmpl`, print/PDF and newsletter wrappers, keeps the canonical `bs-row-container` `cpgroup_custom` key, and aligns `cnt23`/`cnt12` form markup via `$template_default['settings']['form_field_markup']` and `newsletter-align-*`. Every modern set also ships `presets.php` with `full` (content only), `left` (left sidebar `{LEFT}` plus content) and `right` (content plus right sidebar `{RIGHT}`) layout templates; `plain`, `pico` and `tailwind` style the sidebar grid in their `css/set.css` (`.site-layout-left` / `.site-layout-right`), while `bootstrap-5`, `bootstrap-6`, `bulma` and `uikit` use their framework grid classes. `legacy` has no `presets.php` and is not offered in setup. A template that still includes Bootstrap or Bootstrap Icons manually in its `htmlhead` gets duplicate assets after selecting `bootstrap-5`; remove those manual links or stay on `legacy`. Explicit legacy content part templates relying on old `$template_default` class values can also change appearance when a modern set is selected; use template or category `overwrite` files for individual overrides. `bootstrap-5` remains the default set.

## Template default overrides

Three file based override layers can rewrite `$template_default` values (classes, date formats, attributes, tracking snippets, custom fields):

1. The active template set's `template_default.php`, then its `custom/template_default.php` (after built-in defaults, before template overrides).
2. The template's `overwrite` select — a file inside `template/inc_settings/template_default/` (`block['overwrite']`).
3. The structure level's overwrite file (`acat_overwrite`), applied after the template one.

All are filtered against `..` (no path traversal) and included as plain PHP. The template editor lists all `*.php` files in that directory (see [template editor](template-editor.md)).

## Multi-device rendering with render_device

`$phpwcms['render_device']` must be enabled in `config.inc.php` for device markup to work:

`<!--if:condition-->…<!--/if-->` renders its content only when the user agent matches, `<!--!if:condition-->…<!--/!if-->` only when it does not match.

Conditions are `key:value` pairs separated by `;` (OR within one key, AND across keys):

| Key | Values |
| --- | ------ |
| `mobile` | no value — any mobile device |
| `desktop` | no value — any non-mobile device |
| `platform` | WinPhone, WinCE, Win, iOS, Mac, GoogleTV, Android, BlackBerry, WebOS, Linux, Unix, Symbian, Other |
| `device` | Default, Other, Smartphone, Tablet, Desktop, TV |
| `browser` | Other, Firefox, Chrome, Safari, IE, IEMobile, Opera, Mozilla |
| `engine` | Gecko, Other, WebKit, Opera, KHTML |
| `version` | comparison against the browser version, e.g. `>=10`, `<68` |

`render_device()` processes the assembled page twice, once before the replacement cascade and once after the frontend render scripts, so device blocks written by scripts are caught too. The user agent classification comes from `phpwcms_getUserAgent()`.

## Onepage templates

The template editor offers a **onepage** switch (`block['onepage']`). It defines the constant `IS_ONEPAGE_TEMPLATE`, which makes the navigation link levels as `#<alias>` anchors instead of separate URLs — the entire site lives on one page. Per level, `acat_onepage` extends this behavior (see `NAV_LIST_UL` in [the navigation replacement tag](../frontend/replacement-tags/01-nav-list-ul.md)).

## CSS and JavaScript collection

The frontend collects styles and scripts from five sources, all rendered into the page head (or before `</body>` when `$phpwcms['js_in_body']` is on, see [page rendering](../frontend/page-rendering.md)):

1. **Template set assets** — CSS/JS listed in the active set's `set.php`, emitted before template CSS in manifest order. They stay in `<head>` even with `js_in_body`.
2. **Template CSS field** — multi-select of files from `template/inc_css/`; each becomes a `<link rel="stylesheet">` pointing at `TEMPLATE_PATH` + `inc_css/<file>`.
3. **htmlhead block** — free markup the administrator maintains in the template editor; rendered verbatim into `<head>`.
4. **`<!-- JS: … -->` / `<!-- CSS: … -->` comments** — anywhere in the page markup; registered via `renderHeadJS()`/`renderHeadCSS()`, detailed in [assets and libs](assets-and-libs.md).
5. **`$block['custom_htmlhead']`** — array entries appended by renderers and frontend scripts (metas, scripts, links). Scripts without the `head_` key prefix can be moved above the closing body tag by `js_in_body`.

The JavaScript library itself is chosen per template (`template_jslib`); the wrapper file `include/inc_front/lib/js.<lib>.inc.php` then registers the actual `<script>` tags. When no valid library is selected, the fallback `jquery-3.8-migrate` wrapper applies. `$block['jslibload']` loads the library on every page, `$block['googleapi']` allows CDN URLs (`PHPWCMS_USE_CDN`), and `$block['frontendjs']` always loads `template/inc_js/frontend.js`.

## Related

- [Layout tags](layout-tags.md) — every tag a layout template understands
- [Template editor](template-editor.md) — the backend forms behind `phpwcms_template` and `phpwcms_pagelayout`
- [Default templates](default-templates.md) — the legacy set in `template/sets/legacy/tmpl/` and the module templates
- [Assets and libs](assets-and-libs.md) — what ships under `template/lib/` and how it loads