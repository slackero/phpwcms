---
title: Default templates
description: Every shipped legacy template in template/sets/legacy/tmpl/ and the content part or feature that loads it.
sidebar_position: 4
---
# Default templates

> Source: `template/sets/legacy/tmpl/`, `template/startup.php`, renderers in `include/inc_front/content/`, `include/inc_front/content.article.inc.php`, `verify.php`

Directory `template/sets/legacy/tmpl/` is the legacy fallback set: it ships one working template per feature plus the print and newsletter templates. Renderers follow the [template fallback chain](template-system.md#which-content-part-template-is-used): selected content part template wins, then active set `custom/tmpl/` and `tmpl/`, then legacy `custom/tmpl/` and `tmpl/`, then the hard-coded fallback in the renderer. `template/startup.php` hosts the backend dashboard template; `template/inc_default/` is removed and leftover old copies are ignored by the resolver.

Modern fallback templates ship in `template/sets/bootstrap-5/tmpl/` with Bootstrap 5 and Bootstrap Icons bundled under `template/sets/bootstrap-5/vendor/`. Each modern set also ships setup-only page layout presets in `template/sets/<slug>/presets.php` (`full`, `left`, `right`), consumed by the setup wizard step 5 (see [template sets](template-system.md#template-sets)). The bootstrap-5 set additionally supplies `faq.tmpl`, `felogin.tmpl`, `map.tmpl` and `recipe.tmpl` fallbacks; the legacy set has no default for those four types. The `plain`, `bootstrap-6` (Bootstrap 6.0 alpha.2 preview), `tailwind` (Tailwind CSS 4), `uikit` (UIkit 3), `bulma` (Bulma 1.0) and `pico` (Pico CSS 2) sets ship complete fallback template trees as well; `bootstrap-5` remains the default. A layout template selects the set in the template editor; see [template sets](template-system.md#template-sets). The table below lists the legacy set files and the renderer for each fallback name.

All files are plain text templates read with `file_get_contents()` and processed with section markers and content part tags — they run as data, not as code (the single `startup.php` below is the exception, included by the backend).

## Content part defaults

| File | Used by | Notes |
| ---- | ------- | ----- |
| `plaintext.tmpl` | CP 0 — Plain text | Loaded from `cnt0.article.inc.php` |
| `imagetext.tmpl` | CP 1 — Text with image | |
| `imagetable.tmpl` | CP 2 — Image table | |
| `bulletlist.tmpl` | CP 4 — Bullet list | |
| `linklist.tmpl` | CP 5 — Link list | |
| `html.tmpl` | CP 6 — HTML | |
| `multimedia.tmpl` | CP 9 — Multimedia | |
| `code.tmpl` | CP 11 — Code | |
| `search.tmpl` | CP 13 — Search | |
| `wysiwyg.tmpl` | CP 14 — WYSIWYG | |
| `guestbook.tmpl` | CP 18 — Guestbook | |
| `flashplayer.tmpl` | CP 25 — Flash player | |
| `rssfeed.tmpl` | CP 22 — RSS feed | Consumer of external feeds, template section `FEEDINFO`/`FEED` loop |
| `tabs.tmpl` | CP 32 — Tabs | |
| `teaser.tmpl` | CP 8 — Article menu (teaser) | Detail mode template |
| `list.teaser.tmpl` | CP 8 — Article menu (teaser) | List mode variant, loaded when `acontent_template_listmode` is set |
| `news.tmpl` | CP 33 — News | October 2025 reworked default |
| `reference.tmpl` | CP 50 — Reference | |

CP 29 (image div) and CP 31 (image special) share two defaults:

| File | Used by |
| ---- | ------- |
| `images.tmpl` | CP 29 and CP 31, detail mode |
| `list.images.tmpl` | CP 29 and CP 31, list mode |
| `imagespecial.tmpl` | CP 31 — Image special |
| `list.imagespecial.tmpl` | CP 31 — Image special, list mode |

## Article summary defaults

| File | Used by | Notes |
| ---- | ------- | ----- |
| `article_summary.tmpl` | Full article header on article pages | Loaded by `content.article.inc.php` when the article has no custom full template |
| `article_summary_paginate.tmpl` | Article pages with content part pagination | Used when the article is paginated and the selected template also has a paginate variant |
| `article_summary_list.tmpl` | Article list entries | Loaded by `list_articles_summary()` in `front.func.inc.php` when neither the level nor the caller provides a list template |

The summary templates carry the shared article tags `[TITLE]`/`{TITLE}`, `[SUB]`/`{SUB}`, `[EDITOR]`, `[SUMMARY]`, `[MORE]`, `[CLASS]`, `[SYSTEM]`, the `[IMAGE]` section with `{IMAGE_*}` placeholders, `[CAPTION]`, `[COPYRIGHT]`, `[ZOOMIMAGE]`, `[IMAGE_URL]`, `[IMAGE_TARGET]` and the date tags `{DATE:…}`, `{LIVEDATE:…}`, `{KILLDATE:…}`.

## Print and output defaults

| File | Used by | Notes |
| ---- | ------- | ----- |
| `print.tmpl` | `?print=1` | Wraps `{CONTENT}` plus `{CURRENT_URL}`, may hold `[NO_PRINT]` sections |
| `pdf.tmpl` | `?print=2` | Same plus `[PDF_SETTINGS]` INI section (`PDF_file_prefix`, `PDF_font_size`, `PDF_page_format`, `PDF_orientation`) passed to mPDF, or to legacy `wkhtmltopdf_path` when set and executable |

## Newsletter defaults

| File | Used by | Notes |
| ---- | ------- | ----- |
| `subscribe.tmpl` | `verify.php?s=<hash>` | Double opt-in confirmation page, `{EMAIL}` and global RTs are replaced |
| `unsubscribe.tmpl` | `verify.php?u=<hash>` | Unsubscribe confirmation page, same replacements |

The subscription content part (CP 12) renders its form inline and does not load a file from this directory.

## Backend default

| File | Used by | Notes |
| ---- | ------- | ----- |
| `template/startup.php` | Backend dashboard (`phpwcms.php` start and news screens) | PHP template; renders the support/Impressum card configured under `$phpwcms['support']` |

## Related

- [Template system](template-system.md)
- [Core concepts: content part](../content-parts/index.md)