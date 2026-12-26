<?php
// tests/core/test-template-set-frameworks.php — run: php85 tests/core/test-template-set-frameworks.php
// Plain, Bootstrap 6, Tailwind CSS, UIkit, Bulma and Pico CSS template sets.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

define('PHPWCMS_ROOT', $root);
define('PHPWCMS_TEMPLATE', $root . '/template/');
define('TEMPLATE_PATH', 'template/');
define('PHPWCMS_URL', '');

if (!function_exists('html')) {
    function html($string, $double_encode = false): string
    {
        return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $double_encode);
    }
}

$defaultSource = file_get_contents($root . '/include/inc_lib/default.inc.php');
extract_fn($defaultSource, 'path_is_within');
extract_fn($defaultSource, 'phpwcms_template_file_path');
require_once $root . '/include/inc_lib/template_sets.inc.php';

$sets = phpwcms_template_sets();
foreach (['plain', 'bootstrap-6', 'tailwind', 'uikit', 'bulma', 'pico', 'bootstrap-5', 'legacy'] as $slug) {
    check(isset($sets[$slug]), "set installed: $slug");
}
check(($sets['plain']['label'] ?? '') === 'Plain', 'plain label');
check(($sets['plain']['labels']['de'] ?? '') === 'Schlicht', 'plain localized label');
foreach (['bootstrap-6' => 'Bootstrap 6', 'tailwind' => 'Tailwind CSS', 'uikit' => 'UIkit', 'bulma' => 'Bulma', 'pico' => 'Pico CSS'] as $labelSlug => $brandLabel) {
    check(($sets[$labelSlug]['labels'] ?? []) === [], "$labelSlug brand label has no locale map");
    check(($sets[$labelSlug]['label'] ?? '') === $brandLabel, "$labelSlug keeps brand label");
}
check(($sets['plain']['descriptions']['de'] ?? '') === 'Frameworkfreie semantische Vorlagen', 'plain localized description');
check(($sets['bootstrap-6']['label'] ?? '') === 'Bootstrap 6', 'bootstrap-6 label');
check(($sets['bootstrap-6']['descriptions']['de'] ?? '') === 'Bootstrap 6.0 alpha Fallback-Vorlagen', 'bootstrap-6 localized description');
check(($sets['tailwind']['label'] ?? '') === 'Tailwind CSS', 'tailwind label');
check(($sets['tailwind']['descriptions']['de'] ?? '') === 'Tailwind CSS 4 Fallback-Vorlagen', 'tailwind localized description');
check(($sets['uikit']['label'] ?? '') === 'UIkit', 'uikit label');
check(($sets['uikit']['descriptions']['de'] ?? '') === 'UIkit 3 Fallback-Vorlagen', 'uikit localized description');
check(($sets['bulma']['label'] ?? '') === 'Bulma', 'bulma label');
check(($sets['bulma']['descriptions']['de'] ?? '') === 'Bulma 1.0 Fallback-Vorlagen', 'bulma localized description');
check(($sets['pico']['label'] ?? '') === 'Pico CSS', 'pico label');
check(($sets['pico']['descriptions']['de'] ?? '') === 'Pico CSS 2 Fallback-Vorlagen', 'pico localized description');
check(($sets['bootstrap-5']['default'] ?? false) === true, 'bootstrap-5 stays default');
check(empty($sets['plain']['default']) && empty($sets['bootstrap-6']['default']) && empty($sets['tailwind']['default']) && empty($sets['uikit']['default']) && empty($sets['bulma']['default']) && empty($sets['pico']['default']), 'new sets are not default');

$requiredTemplates = [
    'article_summary.tmpl',
    'article_summary_list.tmpl',
    'article_summary_paginate.tmpl',
    'bulletlist.tmpl',
    'code.tmpl',
    'faq.tmpl',
    'felogin.tmpl',
    'filelist.tmpl',
    'filelist_inline.tmpl',
    'flashplayer.tmpl',
    'guestbook.tmpl',
    'html.tmpl',
    'images.tmpl',
    'imagespecial.tmpl',
    'imagetable.tmpl',
    'imagetext.tmpl',
    'linklist.tmpl',
    'list.images.tmpl',
    'list.imagespecial.tmpl',
    'list.teaser.tmpl',
    'map.tmpl',
    'multimedia.tmpl',
    'news.tmpl',
    'plaintext.tmpl',
    'recipe.tmpl',
    'reference.tmpl',
    'rssfeed.tmpl',
    'search.tmpl',
    'tabs.tmpl',
    'teaser.tmpl',
    'wysiwyg.tmpl',
    'print.tmpl',
    'pdf.tmpl',
    'subscribe.tmpl',
    'unsubscribe.tmpl',
];
foreach (['plain', 'bootstrap-6', 'tailwind', 'uikit', 'bulma', 'pico'] as $slug) {
    foreach ($requiredTemplates as $name) {
        check(is_file($root . '/template/sets/' . $slug . '/tmpl/' . $name), "$slug fallback template exists: $name");
    }
}

$templateTokens = static function (string $file): array {
    preg_match_all('/\{[A-Z0-9_]+\}|\[\/?[A-Z0-9_]+(?:=[^\]]*)?\]/', (string)file_get_contents($file), $matches);
    return array_values(array_unique($matches[0]));
};
foreach (['plain', 'bootstrap-6', 'tailwind', 'uikit', 'bulma', 'pico'] as $slug) {
    foreach ($requiredTemplates as $name) {
        $refFile = is_file($root . '/template/sets/bootstrap-5/tmpl/' . $name)
            ? $root . '/template/sets/bootstrap-5/tmpl/' . $name
            : $root . '/template/sets/legacy/tmpl/' . $name;
        $refLabel = str_contains($refFile, '/bootstrap-5/') ? 'bootstrap-5' : 'legacy';
        $missingTokens = array_diff(
            $templateTokens($refFile),
            $templateTokens($root . '/template/sets/' . $slug . '/tmpl/' . $name)
        );
        check($missingTokens === [], "$slug template preserves $refLabel placeholders: $name");
    }
}

$plainAssets = phpwcms_template_set_assets('plain');
check($plainAssets === ['css' => ['css/set.css'], 'js' => []], 'plain asset manifest');
check(is_file($root . '/template/sets/plain/css/set.css'), 'plain set CSS exists');

$bs6Assets = phpwcms_template_set_assets('bootstrap-6');
check($bs6Assets['css'] === [
    'vendor/bootstrap/bootstrap.min.css',
    'vendor/bootstrap-icons/bootstrap-icons.min.css',
    'css/set.css',
], 'bootstrap-6 CSS manifest');
check($bs6Assets['js'] === ['vendor/bootstrap/bootstrap.bundle.min.js'], 'bootstrap-6 JS manifest');
foreach (array_merge($bs6Assets['css'], $bs6Assets['js']) as $asset) {
    check(is_file($root . '/template/sets/bootstrap-6/' . $asset), "bootstrap-6 asset exists: $asset");
}
check(is_file($root . '/template/sets/bootstrap-6/vendor/bootstrap/LICENSE'), 'bootstrap-6 license exists');
check(str_contains((string)file_get_contents($root . '/template/sets/bootstrap-6/vendor/bootstrap/bootstrap.bundle.min.js'), 'window.bootstrap='), 'bootstrap-6 bundle exposes global');
check(str_contains((string)file_get_contents($root . '/template/sets/bootstrap-6/vendor/bootstrap/bootstrap.min.css'), '.theme-primary'), 'bootstrap-6 CSS contains theme classes');

$twAssets = phpwcms_template_set_assets('tailwind');
check($twAssets === ['css' => ['vendor/tailwind/tailwind.css', 'css/set.css'], 'js' => []], 'tailwind asset manifest');
check(is_file($root . '/template/sets/tailwind/vendor/tailwind/LICENSE'), 'tailwind license exists');
$twCss = (string)file_get_contents($root . '/template/sets/tailwind/vendor/tailwind/tailwind.css');
foreach (['.bg-blue-600', '.grid-cols-2', '.text-slate-500', '.justify-center', '.shrink-0', '.whitespace-nowrap', '.gap-2'] as $selector) {
    check(str_contains($twCss, $selector), "tailwind CSS contains $selector");
}
$twSetCss = (string)file_get_contents($root . '/template/sets/tailwind/css/set.css');
check(str_contains($twSetCss, '@layer base') && !str_contains($twSetCss, '.form-choice-inline'), 'tailwind set CSS layers base resets without inline workaround');

$uikitAssets = phpwcms_template_set_assets('uikit');
check($uikitAssets === ['css' => ['vendor/uikit/uikit.min.css', 'css/set.css'], 'js' => ['vendor/uikit/uikit.min.js', 'vendor/uikit/uikit-icons.min.js']], 'uikit asset manifest');
check(is_file($root . '/template/sets/uikit/vendor/uikit/LICENSE.md'), 'uikit license exists');
check(str_contains((string)file_get_contents($root . '/template/sets/uikit/vendor/uikit/uikit.min.css'), '.uk-button-primary'), 'uikit CSS contains components');
$uikitSetCss = (string)file_get_contents($root . '/template/sets/uikit/css/set.css');
foreach (['uk-padding-small-top', 'uk-padding-small-bottom', 'uk-padding-small-left', 'uk-padding-small-right'] as $paddingClass) {
    check(str_contains($uikitSetCss, '.' . $paddingClass), "uikit set CSS defines $paddingClass");
}
check(str_contains($uikitSetCss, '.uk-pagination a.uk-active') && str_contains($uikitSetCss, '.uk-pagination a.uk-disabled'), 'uikit set CSS styles anchor pagination states');
check(str_contains((string)file_get_contents($root . '/template/sets/uikit/vendor/uikit/uikit.min.js'), 'UIkit'), 'uikit JS contains UIkit');

$bulmaAssets = phpwcms_template_set_assets('bulma');
check($bulmaAssets === ['css' => ['vendor/bulma/bulma.min.css', 'css/set.css'], 'js' => []], 'bulma asset manifest');
check(is_file($root . '/template/sets/bulma/vendor/bulma/LICENSE'), 'bulma license exists');
check(str_contains((string)file_get_contents($root . '/template/sets/bulma/vendor/bulma/bulma.min.css'), '.is-primary'), 'bulma CSS contains helpers');

$picoAssets = phpwcms_template_set_assets('pico');
check($picoAssets === ['css' => ['vendor/pico/pico.min.css', 'css/set.css'], 'js' => []], 'pico asset manifest');
check(is_file($root . '/template/sets/pico/vendor/pico/LICENSE.md'), 'pico license exists');
check(str_contains((string)file_get_contents($root . '/template/sets/pico/vendor/pico/pico.min.css'), '--pico-'), 'pico CSS contains variables');

$plainSetConfig = $root . '/template/sets/plain/template_default.php';
$bs6Config = $root . '/template/sets/bootstrap-6/template_default.php';
$twConfig = $root . '/template/sets/tailwind/template_default.php';

$template_default = [];
include $plainSetConfig;
check(($template_default['settings']['form_field_markup']['select']['class'] ?? null) === '', 'plain set clears Bootstrap select class');
check(($template_default['settings']['form_field_markup']['checkbox']['wrapper'] ?? null) === 'form-checkbox', 'plain set keeps plain checkbox wrapper');
check(($template_default['classes']['newsletter-input-email'] ?? null) === '', 'plain set clears Bootstrap newsletter input class');
check(isset($template_default['attributes']['cpgroup_custom']['bs-row-container']), 'plain set keeps canonical cpgroup_custom key');
foreach (['newsletter-align-left', 'newsletter-align-center', 'newsletter-align-right'] as $alignKey) {
    check(($template_default['classes'][$alignKey] ?? '') !== '', "plain set defines $alignKey");
}

$template_default = [];
include $bs6Config;
check(($template_default['settings']['form_field_markup']['input']['class'] ?? null) === 'form-control', 'bootstrap-6 input class');
check(($template_default['settings']['form_field_markup']['submit']['class'] ?? null) === 'btn btn-solid theme-primary', 'bootstrap-6 submit class');
check(($template_default['settings']['form_field_markup']['checkbox']['input'] ?? null) === 'check', 'bootstrap-6 checkbox input class');
check(($template_default['settings']['form_field_markup']['radio']['input'] ?? null) === 'radio', 'bootstrap-6 radio input class');
check(($template_default['attributes']['navlist-bs-dropdown-data'] ?? null) === 'data-bs-toggle="menu"', 'bootstrap-6 menu toggle attribute');
check(isset($template_default['attributes']['cpgroup_custom']['bs-row-container']), 'bootstrap-6 keeps canonical cpgroup_custom key');

$template_default = [];
include $twConfig;
check(str_contains($template_default['settings']['form_field_markup']['input']['class'] ?? '', 'rounded-md'), 'tailwind input class');
check(str_contains($template_default['settings']['form_field_markup']['submit']['class'] ?? '', 'bg-blue-600'), 'tailwind submit class');
check(str_contains($template_default['classes']['cp-paginate-link'] ?? '', 'rounded'), 'tailwind pagination class');
check(($template_default['settings']['form_field_markup']['checkbox']['wrapper_inline'] ?? null) === 'inline-flex items-center gap-2 mr-4' && ($template_default['settings']['form_field_markup']['checkbox']['wrapper_inline_replace'] ?? false) === true, 'tailwind inline choice wrapper replaces flex without conflict');
check(isset($template_default['attributes']['cpgroup_custom']['bs-row-container']), 'tailwind keeps canonical cpgroup_custom key');

$template_default = [];
include $root . '/template/sets/bulma/template_default.php';
check(($template_default['settings']['form_field_markup']['input']['class'] ?? null) === 'input', 'bulma input class');
check(($template_default['settings']['form_field_markup']['select']['class'] ?? null) === '', 'bulma select clears input class');
check(($template_default['settings']['form_field_markup']['submit']['class'] ?? null) === 'button is-primary', 'bulma submit class');
check(($template_default['classes']['cp-paginate-link'] ?? null) === 'pagination-link', 'bulma pagination class');
check(str_contains($template_default['attributes']['cp-paginate']['wrap-prefix'] ?? '', 'pagination-list'), 'bulma pagination uses pagination-list');
check(str_contains($template_default['classes']['navlist-bs-dropdown'] ?? '', 'is-hoverable'), 'bulma dropdown is hoverable');
check(($template_default['classes']['newsletter-table'] ?? null) === '', 'bulma newsletter form clears table class');
check(isset($template_default['attributes']['cpgroup_custom']['bs-row-container']), 'bulma keeps canonical cpgroup_custom key');

$template_default = [];
include $root . '/template/sets/uikit/template_default.php';
check(($template_default['settings']['form_field_markup']['input']['class'] ?? null) === 'uk-input', 'uikit input class');
check(($template_default['settings']['form_field_markup']['submit']['class'] ?? null) === 'uk-button uk-button-primary', 'uikit submit class');
check(($template_default['settings']['form_field_markup']['checkbox']['input'] ?? null) === 'uk-checkbox', 'uikit checkbox input class');
check(str_contains($template_default['attributes']['cpgroup_custom']['bs-row-container']['prefix'] ?? '', ' uk-grid>'), 'uikit cpgroup_custom uses uk-grid attribute');

$template_default = [];
include $root . '/template/sets/pico/template_default.php';
check(($template_default['settings']['form_field_markup']['select']['class'] ?? null) === '', 'pico set clears Bootstrap select class');
check(isset($template_default['attributes']['cpgroup_custom']['bs-row-container']), 'pico keeps canonical cpgroup_custom key');
foreach (['newsletter-align-left', 'newsletter-align-center', 'newsletter-align-right'] as $alignKey) {
    check(($template_default['classes'][$alignKey] ?? '') !== '', "pico set defines $alignKey");
}

$plainFaq = (string)file_get_contents($root . '/template/sets/plain/tmpl/faq.tmpl');
$plainTabs = (string)file_get_contents($root . '/template/sets/plain/tmpl/tabs.tmpl');
check(str_contains($plainFaq, '<details') && str_contains($plainFaq, 'faq-item'), 'plain FAQ uses native details');
check(str_contains($plainTabs, '<details') && str_contains($plainTabs, 'tab-item'), 'plain tabs use native details');
check(!str_contains($plainFaq . $plainTabs, 'data-bs-toggle'), 'plain templates have no Bootstrap JS attributes');

$twTemplateFiles = glob($root . '/template/sets/tailwind/tmpl/*.tmpl') ?: [];
$twTemplateText = implode("\n", array_map(static fn($file) => (string)file_get_contents($file), $twTemplateFiles));
check(str_contains($twTemplateText, 'text-slate-500'), 'tailwind templates use Tailwind utilities');
check(str_contains($twTemplateText, 'grid grid-cols-1'), 'tailwind templates use Tailwind grid');
check(!str_contains($twTemplateText, 'bi bi-'), 'tailwind templates have no Bootstrap Icons');
check(!str_contains($twTemplateText, 'data-bs-toggle'), 'tailwind templates have no Bootstrap JS attributes');
foreach (['text-muted', 'form-control', 'btn-outline-primary', 'row-cols-md-2', 'col-md-6'] as $legacyClass) {
    check(!str_contains($twTemplateText, $legacyClass), "tailwind templates avoid Bootstrap class $legacyClass");
}

$bs6TemplateFiles = glob($root . '/template/sets/bootstrap-6/tmpl/*.tmpl') ?: [];
$bs6TemplateText = implode("\n", array_map(static fn($file) => (string)file_get_contents($file), $bs6TemplateFiles));
check(str_contains($bs6TemplateText, 'btn btn-solid theme-primary'), 'bootstrap-6 templates use v6 buttons');
check(str_contains($bs6TemplateText, 'form-field'), 'bootstrap-6 templates use v6 form fields');
check(str_contains($bs6TemplateText, 'md:row-cols-2'), 'bootstrap-6 templates use v6 responsive grid');
$bs6Faq = (string)file_get_contents($root . '/template/sets/bootstrap-6/tmpl/faq.tmpl');
check(str_contains($bs6Faq, '<details') && str_contains($bs6Faq, 'accordion-item'), 'bootstrap-6 FAQ uses v6 details accordion');
foreach (['text-muted', 'btn-outline-primary', 'form-check-input', 'form-check-label', 'card-title', 'card-text', 'row-cols-md-2'] as $legacyClass) {
    check(!str_contains($bs6TemplateText, $legacyClass), "bootstrap-6 templates avoid Bootstrap 5 class $legacyClass");
}

$bulmaTemplateFiles = glob($root . '/template/sets/bulma/tmpl/*.tmpl') ?: [];
$bulmaTemplateText = implode("\n", array_map(static fn($file) => (string)file_get_contents($file), $bulmaTemplateFiles));
check(str_contains($bulmaTemplateText, 'button is-primary'), 'bulma templates use Bulma buttons');
check(str_contains($bulmaTemplateText, 'columns is-multiline'), 'bulma templates use Bulma columns');
check(str_contains($bulmaTemplateText, 'details') && str_contains($bulmaTemplateText, 'faq-item'), 'bulma FAQ uses details');
foreach (['bi bi-', 'text-muted', 'form-control', 'btn-outline-primary', 'data-bs-toggle'] as $legacyClass) {
    check(!str_contains($bulmaTemplateText, $legacyClass), "bulma templates avoid $legacyClass");
}

$uikitTemplateFiles = glob($root . '/template/sets/uikit/tmpl/*.tmpl') ?: [];
$uikitTemplateText = implode("\n", array_map(static fn($file) => (string)file_get_contents($file), $uikitTemplateFiles));
check(str_contains($uikitTemplateText, 'uk-button'), 'uikit templates use UIkit buttons');
check(str_contains($uikitTemplateText, 'uk-grid'), 'uikit templates use UIkit grid');
check(str_contains($uikitTemplateText, 'uk-accordion'), 'uikit FAQ uses UIkit accordion');
foreach (['bi bi-', 'text-muted', 'form-control', 'btn-outline-primary', 'data-bs-toggle'] as $legacyClass) {
    check(!preg_match('/(?<![-a-z0-9])' . preg_quote($legacyClass, '/') . '(?![-a-z0-9])/', $uikitTemplateText), "uikit templates avoid $legacyClass");
}

$picoFaq = (string)file_get_contents($root . '/template/sets/pico/tmpl/faq.tmpl');
$picoTabs = (string)file_get_contents($root . '/template/sets/pico/tmpl/tabs.tmpl');
check(str_contains($picoFaq, '<details') && str_contains($picoTabs, '<details'), 'pico templates use native details');

$bulmaSetCss = (string)file_get_contents($root . '/template/sets/bulma/css/set.css');
check(str_contains($bulmaSetCss, '.pagination-link.is-disabled'), 'bulma set CSS defines disabled pagination link');
check(!str_contains($bulmaSetCss, '.is-gap-2') && !str_contains($bulmaSetCss, '.is-gap-3'), 'bulma set CSS avoids dead is-gap overrides');
$bulmaTabs = (string)file_get_contents($root . '/template/sets/bulma/tmpl/tabs.tmpl');
check(!str_contains($bulmaTabs, 'class="tabs"'), 'bulma tabs avoids horizontal Bulma .tabs container');
$bs6Tabs = (string)file_get_contents($root . '/template/sets/bootstrap-6/tmpl/tabs.tmpl');
check(!str_contains($bs6Tabs, 'bs-tabs-5'), 'bootstrap-6 tabs drops bs-tabs-5 class');
$bs6Recipe = (string)file_get_contents($root . '/template/sets/bootstrap-6/tmpl/recipe.tmpl');
check(str_contains($bs6Recipe, 'fg-contrast-warning'), 'bootstrap-6 recipe uses fg-contrast-warning');
$plainSetCss = (string)file_get_contents($root . '/template/sets/plain/css/set.css');
check(str_contains($plainSetCss, '.container'), 'plain set CSS defines container');
check(str_contains($plainSetCss, ':not([type="hidden"])') && str_contains($plainSetCss, ':not([type="submit"])') && str_contains($plainSetCss, 'input[type="reset"]'), 'plain set CSS keeps hidden and button inputs styled properly');
$picoSetCss = (string)file_get_contents($root . '/template/sets/pico/css/set.css');
foreach (['.images-listmode', '.form-checkbox', '.form-radiobutton', '.checkbox-inline', '.radio-inline', '.newsletter-align-left', '.newsletter-align-center', '.newsletter-align-right', '.form-error', '.form-success'] as $picoClass) {
    check(str_contains($picoSetCss, $picoClass), "pico set CSS defines $picoClass");
}
foreach (['.newsletter-align-left', '.newsletter-align-center', '.newsletter-align-right', '.form-error', '.form-success'] as $plainClass) {
    check(str_contains($plainSetCss, $plainClass), "plain set CSS defines $plainClass");
}
foreach (['.pointer-events-none', '.opacity-50', '.cursor-default'] as $twDisabledSelector) {
    check(str_contains($twCss, $twDisabledSelector), "tailwind CSS contains $twDisabledSelector");
}

$classAttrTokens = static function (string $text): array {
    preg_match_all('/class="([^"]*)"/', $text, $matches);
    $attrs = [];
    foreach ($matches[1] as $attr) {
        $attrs[] = preg_split('/\s+/', trim($attr)) ?: [];
    }
    return $attrs;
};
$hasClassToken = static function (string $text, string $token) use ($classAttrTokens): bool {
    foreach ($classAttrTokens($text) as $tokens) {
        if (in_array($token, $tokens, true)) {
            return true;
        }
    }
    return false;
};
$hasDuplicateClass = static function (string $text) use ($classAttrTokens): bool {
    foreach ($classAttrTokens($text) as $tokens) {
        if (count($tokens) !== count(array_unique($tokens))) {
            return true;
        }
    }
    return false;
};
$hasClassConflict = static function (string $text, array $groups) use ($classAttrTokens): bool {
    foreach ($classAttrTokens($text) as $tokens) {
        foreach ($groups as $group) {
            if (count(array_intersect($group, $tokens)) > 1) {
                return true;
            }
        }
    }
    return false;
};
check(!$hasDuplicateClass($twTemplateText), 'tailwind templates have no duplicate class tokens');
check(!$hasClassConflict($twTemplateText, [['px-3', 'px-2.5'], ['py-1.5', 'py-1'], ['w-full', 'w-auto'], ['text-amber-900', 'text-slate-900'], ['text-slate-700', 'text-slate-500'], ['font-medium', 'font-semibold'], ['font-semibold', 'font-bold'], ['border', 'border-0'], ['block', 'flex'], ['flex', 'inline-flex']]), 'tailwind templates have no conflicting utility classes');
check(!$hasClassToken($twTemplateText, 'disabled'), 'tailwind templates avoid undefined disabled class');
check(str_contains($twTemplateText, 'pointer-events-none') && str_contains($twTemplateText, 'aria-disabled="true"'), 'tailwind disabled pagination uses Tailwind utilities and aria-disabled');

check(!$hasDuplicateClass($uikitTemplateText), 'uikit templates have no duplicate class tokens');
check(!$hasClassConflict($uikitTemplateText, [['uk-button-default', 'uk-button-primary'], ['uk-button-default', 'uk-button-secondary'], ['uk-button-default', 'uk-button-link'], ['uk-button-default', 'uk-button-danger']]), 'uikit templates do not mix default and variant buttons');
check(!$hasClassToken($uikitTemplateText, 'disabled'), 'uikit templates avoid undefined disabled class');
foreach ($uikitTemplateFiles as $file) {
    foreach (file($file) ?: [] as $line) {
        check(!preg_match('/class="[^"]*\buk-grid\b[^"]*"/', $line) || (bool)preg_match('/\suk-grid(?:=|\s|>)/', $line), 'uikit grid container includes uk-grid attribute: ' . basename($file));
    }
}
$uikitNews = (string)file_get_contents($root . '/template/sets/uikit/tmpl/news.tmpl');
check(!$hasClassToken($uikitTemplateText, 'uk-disabled'), 'uikit templates avoid non-button uk-disabled state');
check((bool)preg_match('/<button type="button" class="uk-button uk-button-default" disabled aria-disabled="true">/', $uikitNews), 'uikit disabled pagination uses a disabled button');
check(!$hasClassToken($bulmaTemplateText, 'disabled'), 'bulma templates avoid undefined disabled class');
$bulmaNews = (string)file_get_contents($root . '/template/sets/bulma/tmpl/news.tmpl');
check(!$hasClassToken($bulmaTemplateText, 'is-disabled'), 'bulma templates avoid non-button is-disabled state');
check((bool)preg_match('/<button type="button" class="button is-outlined" disabled aria-disabled="true">/', $bulmaNews), 'bulma disabled pagination uses a disabled button');

$newsRenderer = (string)file_get_contents($root . '/include/inc_front/content/cnt33.article.inc.php');
$galleryRenderPos = strpos($newsRenderer, "'GALLERY', \$value['cnt_object']['cnt_files']['gallery']");
$galleryInitPos = $galleryRenderPos === false ? false : strrpos(substr($newsRenderer, 0, $galleryRenderPos), 'initSlimbox();');
check($galleryRenderPos !== false && $galleryInitPos !== false && ($galleryRenderPos - $galleryInitPos) < 200, 'news gallery branch initializes GLightbox before rendering the gallery');

$head = phpwcms_template_set_head('bootstrap-6');
check(str_contains($head, 'template/sets/bootstrap-6/vendor/bootstrap/bootstrap.bundle.min.js'), 'bootstrap-6 set head emits bundle');
$head = phpwcms_template_set_head('tailwind');
check(str_contains($head, 'template/sets/tailwind/vendor/tailwind/tailwind.css'), 'tailwind set head emits compiled CSS');
$head = phpwcms_template_set_head('uikit');
check(str_contains($head, 'template/sets/uikit/vendor/uikit/uikit.min.js'), 'uikit set head emits JS');
$head = phpwcms_template_set_head('bulma');
check(str_contains($head, 'template/sets/bulma/vendor/bulma/bulma.min.css'), 'bulma set head emits CSS');
$head = phpwcms_template_set_head('pico');
check(str_contains($head, 'template/sets/pico/vendor/pico/pico.min.css'), 'pico set head emits CSS');
$head = phpwcms_template_set_head('plain');
check(str_contains($head, 'template/sets/plain/css/set.css'), 'plain set head emits CSS');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
