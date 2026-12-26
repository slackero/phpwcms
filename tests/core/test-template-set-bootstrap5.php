<?php
// tests/core/test-template-set-bootstrap5.php — run: php8 tests/core/test-template-set-bootstrap5.php
// Shipped Bootstrap 5 set manifest, assets and config overrides.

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
check(isset($sets['bootstrap-5'], $sets['legacy']), 'bootstrap-5 and legacy sets are discovered');
$bootstrap = $sets['bootstrap-5'] ?? [];
check(($bootstrap['label'] ?? '') === 'Bootstrap 5', 'bootstrap-5 manifest label');
check(($bootstrap['descriptions']['de'] ?? '') === 'Bootstrap 5.3 Fallback-Vorlagen', 'bootstrap-5 manifest carries localized descriptions');
check(phpwcms_template_set_description($bootstrap, 'de') === 'Bootstrap 5.3 Fallback-Vorlagen', 'bootstrap-5 German description comes from set manifest');
check(($bootstrap['default'] ?? false) === true, 'bootstrap-5 is marked default');

$setDir = $root . '/template/sets/bootstrap-5';
check(($bootstrap['css'] ?? []) === [
    'vendor/bootstrap/bootstrap.min.css',
    'vendor/bootstrap-icons/bootstrap-icons.min.css',
    'css/set.css',
], 'bootstrap-5 CSS asset list');
check(($bootstrap['js'] ?? []) === ['vendor/bootstrap/bootstrap.bundle.min.js'], 'bootstrap-5 JS asset list');

foreach (array_merge($bootstrap['css'] ?? [], $bootstrap['js'] ?? []) as $asset) {
    check(is_file($setDir . '/' . $asset), "asset exists: $asset");
}
check(is_file($setDir . '/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2'), 'Bootstrap Icons woff2 font exists');
check(is_file($setDir . '/vendor/bootstrap-icons/fonts/bootstrap-icons.woff'), 'Bootstrap Icons woff font exists');
check(is_file($setDir . '/vendor/bootstrap/LICENSE'), 'Bootstrap license exists');
check(is_file($setDir . '/vendor/bootstrap-icons/LICENSE'), 'Bootstrap Icons license exists');

// Load expected values from the shipped default config.
$expected = [];
$template_default = [];
include $root . '/include/config/dist.conf.template_default.inc.php';
$expected = $template_default;

$template_default = [
    'classes' => ['custom' => 'keep'],
    'attributes' => [],
    'search_highlight' => [],
    'settings' => ['custom_setting' => true, 'form_field_markup' => []],
];
include $setDir . '/template_default.php';

function array_contains_subset(array $expected, array $actual): bool
{
    foreach ($expected as $key => $value) {
        if (!array_key_exists($key, $actual)) {
            return false;
        }
        if (is_array($value) && is_array($actual[$key])) {
            if (!array_contains_subset($value, $actual[$key])) {
                return false;
            }
        } elseif ($actual[$key] !== $value) {
            return false;
        }
    }

    return true;
}

foreach (['classes', 'attributes', 'search_highlight'] as $key) {
    check(
        array_contains_subset($expected[$key] ?? [], $template_default[$key] ?? []),
        "bootstrap-5 config overrides $key"
    );
}
check(($template_default['classes']['custom'] ?? '') === 'keep', 'bootstrap-5 config preserves base class keys');
$formMarkup = $template_default['settings']['form_field_markup'] ?? [];
$expectedFormClasses = [
    'input' => 'form-control',
    'textarea' => 'form-control',
    'select' => 'form-control form-select',
    'list' => 'form-select',
    'upload' => 'form-control',
    'submit' => 'btn btn-primary',
    'reset' => 'btn btn-secondary',
];
foreach ($expectedFormClasses as $type => $class) {
    check(
        ($formMarkup[$type]['class'] ?? null) === $class,
        "bootstrap-5 form markup defines $type class"
    );
}
foreach (['checkbox', 'radio', 'checkbox_bs', 'radio_bs'] as $choiceType) {
    check(
        ($formMarkup[$choiceType]['wrapper'] ?? null) === 'form-check'
        && ($formMarkup[$choiceType]['wrapper_inline'] ?? null) === 'form-check-inline'
        && ($formMarkup[$choiceType]['input'] ?? null) === 'form-check-input'
        && ($formMarkup[$choiceType]['label'] ?? null) === 'form-check-label'
        && ($formMarkup[$choiceType]['label_inline'] ?? null) === '',
        "bootstrap-5 form markup defines $choiceType classes"
    );
}
check(
    ($template_default['settings']['custom_setting'] ?? false) === true,
    'bootstrap-5 config preserves other settings keys'
);

require_once $root . '/include/inc_front/content/cnt_functions/cnt23.func.inc.php';
check(get_form_element_class_attr('input') === ' class="form-control"', 'bootstrap-5 input helper class resolves');
check(get_form_element_class_attr('input', 'custom') === ' class="custom"', 'bootstrap-5 field class still wins');
check(get_form_element_class_attr('select') === ' class="form-control form-select"', 'bootstrap-5 select helper class resolves');
check(get_form_element_class_attr('submit') === ' class="btn btn-primary"', 'bootstrap-5 submit helper class resolves');
check(get_form_choice_markup('checkbox', 0)['wrapper'] === 'form-check', 'bootstrap-5 plain checkbox markup resolves');
check(get_form_choice_markup('radio', 5)['input'] === 'form-check-input', 'bootstrap-5 B5 radio markup resolves');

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
];
$bs5SelectableFiles = array_merge(
    glob($root . '/template/inc_cntpart/*/BS5*') ?: [],
    glob($root . '/template/inc_cntpart/*/*/BS5*') ?: [],
    glob($root . '/template/inc_cntpart/*/*/*/BS5*') ?: []
);
check($bs5SelectableFiles === [], 'no BS5 selectable templates remain in inc_cntpart');
$forbidden = ['data-slide=', 'class="indicators"', 'class="controls"', '<table', 'style="', 'data-toggle=', 'img-responsive', 'class="caret"'];
foreach ($requiredTemplates as $templateName) {
    $templateFile = $setDir . '/tmpl/' . $templateName;
    check(is_file($templateFile), "bootstrap-5 fallback template exists: $templateName");
    if (!is_file($templateFile)) {
        continue;
    }
    $templateSource = file_get_contents($templateFile);
    foreach ($forbidden as $needle) {
        check(!str_contains($templateSource, $needle), "$templateName avoids legacy markup: $needle");
    }
    foreach (explode("\n", $templateSource) as $lineNumber => $line) {
        if (str_contains($line, '<img') && !str_contains($line, '{LAZY_LOADING}')) {
            check(false, "$templateName line " . ($lineNumber + 1) . ' image uses {LAZY_LOADING}');
        }
    }
}
$imagesTemplate = (string)@file_get_contents($setDir . '/tmpl/images.tmpl');
check(str_contains($imagesTemplate, '{IMAGE}') && str_contains($imagesTemplate, '<!--IMAGES_ENTRY_START//-->'), 'images template keeps renderer contract');
check(!str_contains($imagesTemplate, 'ENTRY_DATA'), 'images template drops dead carousel entry data');
$imagespecialTemplate = (string)@file_get_contents($setDir . '/tmpl/imagespecial.tmpl');
check(str_contains($imagespecialTemplate, '{INFOTEXT}') && str_contains($imagespecialTemplate, '[EFFECT_1]'), 'imagespecial template keeps renderer contract');
check(!str_contains($imagespecialTemplate, 'ENTRY_DATA'), 'imagespecial template drops dead carousel entry data');
$setCss = (string)@file_get_contents($setDir . '/css/set.css');
foreach (['.gbInputField', '.tabs', '.news-pagination', '.search-results', '.imgtxt-left', '.imgtxt-column-left'] as $selector) {
    check(str_contains($setCss, $selector), "set CSS styles legacy fallback class $selector");
}
$articleSummaryListTemplate = (string)@file_get_contents($setDir . '/tmpl/article_summary_list.tmpl');
check(!str_contains($articleSummaryListTemplate, '<div class="col">'), 'article summary list has no bare Bootstrap col wrapper');
$referenceTemplate = (string)@file_get_contents($setDir . '/tmpl/reference.tmpl');
foreach (['[REF]', '[CAPTION]', '[LIST]', '[TITLE]', '[SUB]', '[TEXT]'] as $tag) {
    check(str_contains($referenceTemplate, $tag), "reference template keeps $tag");
}
$articleSummaryTemplate = (string)@file_get_contents($setDir . '/tmpl/article_summary.tmpl');
check(str_contains($articleSummaryTemplate, 'page-item') && str_contains($articleSummaryTemplate, '[CP_PAGINATE_PREV]'), 'article summary keeps pagination with BS5 classes');
$listImagesTemplate = (string)@file_get_contents($setDir . '/tmpl/list.images.tmpl');
check(str_contains($listImagesTemplate, '[HIDDEN] hidden[/HIDDEN]'), 'list images uses hidden attribute for limited images');
$faqTemplate = (string)@file_get_contents($setDir . '/tmpl/faq.tmpl');
check(str_contains($faqTemplate, '[FAQ_QUESTION]') && str_contains($faqTemplate, 'accordion'), 'faq template keeps accordion contract');
$feloginTemplate = (string)@file_get_contents($setDir . '/tmpl/felogin.tmpl');
check(str_contains($feloginTemplate, 'LOGIN_FORM_START') && str_contains($feloginTemplate, 'REMINDER_EMAIL_START'), 'felogin template keeps section contract');
$mapTemplate = (string)@file_get_contents($setDir . '/tmpl/map.tmpl');
check(str_contains($mapTemplate, 'VAR_START') && str_contains($mapTemplate, 'LOCATION_START'), 'map template keeps section contract');
$recipeTemplate = (string)@file_get_contents($setDir . '/tmpl/recipe.tmpl');
check(str_contains($recipeTemplate, '[INGREDIENTS]') && str_contains($recipeTemplate, '[PREPARATION]'), 'recipe template keeps field tags');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
