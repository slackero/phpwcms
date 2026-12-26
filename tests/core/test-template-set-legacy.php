<?php
// tests/core/test-template-set-legacy.php — run: php8 tests/core/test-template-set-legacy.php
// The legacy fallback set is a physical set under template/sets/legacy/.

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

$legacyDir = $root . '/template/sets/legacy';
$sets = phpwcms_template_sets();
check(isset($sets['legacy']), 'legacy set is discovered');
check(($sets['legacy']['dir'] ?? '') === $legacyDir, 'legacy set has a physical directory');
check(($sets['legacy']['label'] ?? '') === 'Legacy', 'legacy set label is Legacy');
check(($sets['legacy']['labels']['de'] ?? '') === 'Altbestand', 'legacy manifest carries localized labels');
check(phpwcms_template_set_label($sets['legacy'], 'de') === 'Altbestand', 'legacy German label comes from set manifest');
check(phpwcms_template_set_label($sets['legacy'], 'de-at') === 'Altbestand', 'legacy regional label falls back to base language');
check(phpwcms_template_set_label($sets['legacy'], 'xx') === 'Legacy', 'unknown language falls back to language-agnostic label');
check(($sets['legacy']['descriptions']['de'] ?? '') === 'Altbestand-Fallback-Vorlagen', 'legacy manifest carries localized descriptions');
check(phpwcms_template_set_description($sets['legacy'], 'de') === 'Altbestand-Fallback-Vorlagen', 'legacy German description comes from set manifest');
check(phpwcms_template_set_description($sets['legacy'], 'fr') === 'Gabarits de secours hérités', 'legacy French description comes from set manifest');
check(phpwcms_template_set_description($sets['legacy'], 'xx') === 'Legacy fallback templates', 'unknown language falls back to language-agnostic description');
check(is_file($legacyDir . '/set.php'), 'legacy manifest exists');
check(is_file($root . '/template/startup.php'), 'backend startup template lives in template root');
check(!is_dir($root . '/template/inc_default'), 'template/inc_default is removed');
$phpwcmsSource = file_get_contents($root . '/phpwcms.php');
check(substr_count($phpwcmsSource, "PHPWCMS_TEMPLATE.'startup.php'") === 2, 'phpwcms.php includes template/startup.php on both dashboard paths');

$requiredTemplates = [
    'article_summary.tmpl', 'article_summary_list.tmpl', 'article_summary_paginate.tmpl',
    'bulletlist.tmpl', 'code.tmpl', 'filelist.tmpl', 'filelist_inline.tmpl',
    'flashplayer.tmpl', 'guestbook.tmpl', 'html.tmpl', 'images.tmpl', 'imagespecial.tmpl',
    'imagetable.tmpl', 'imagetext.tmpl', 'linklist.tmpl', 'list.images.tmpl',
    'list.imagespecial.tmpl', 'list.teaser.tmpl', 'multimedia.tmpl', 'news.tmpl',
    'pdf.tmpl', 'plaintext.tmpl', 'print.tmpl', 'reference.tmpl', 'rssfeed.tmpl',
    'search.tmpl', 'subscribe.tmpl', 'tabs.tmpl', 'teaser.tmpl', 'unsubscribe.tmpl',
    'wysiwyg.tmpl',
];
foreach ($requiredTemplates as $name) {
    check(is_file($legacyDir . '/tmpl/' . $name), "legacy template exists: $name");
}
check(!is_file($legacyDir . '/tmpl/custom.tmpl'), 'unreferenced custom.tmpl is removed');

$GLOBALS['block']['set'] = 'legacy';
check(phpwcms_template_set_file('images.tmpl') === $legacyDir . '/tmpl/images.tmpl', 'legacy fallback resolves inside legacy set');
check(phpwcms_template_set_file('print.tmpl') === $legacyDir . '/tmpl/print.tmpl', 'legacy print template resolves');
check(phpwcms_template_set_file('subscribe.tmpl') === $legacyDir . '/tmpl/subscribe.tmpl', 'legacy subscribe template resolves');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
