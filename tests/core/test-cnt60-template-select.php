<?php
// tests/core/test-cnt60-template-select.php — run: php8 tests/core/test-cnt60-template-select.php
// The custom content part dialog lists site and set-provided templates and
// preserves the <set>: qualifier when prefixing a CPT key.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$fixture = temp_root('cnt60-select');

if (!function_exists('html')) {
    function html($string, $double_encode = false): string
    {
        return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $double_encode);
    }
}

if (!function_exists('js_confirm_message')) {
    function js_confirm_message($message): string
    {
        return (string)$message;
    }
}

$fixtureDirs = [
    $fixture . '/inc_cntpart/custom/hero',
    $fixture . '/inc_cntpart/custom',
    $fixture . '/sets/heroset/custom/cntpart/custom/hero',
    $fixture . '/sets/heroset/custom/cntpart/custom/onlyset',
    $fixture . '/sets/heroset/custom/cntpart/custom',
];
foreach ($fixtureDirs as $dir) {
    @mkdir($dir, 0777, true);
}
file_put_contents($fixture . '/inc_cntpart/custom/hero/site-only.tmpl', 'SITE');
file_put_contents($fixture . '/inc_cntpart/custom/hero/list.site.tmpl', 'SITE-LIST');
file_put_contents($fixture . '/sets/heroset/custom/cntpart/custom/hero/set-only.tmpl', 'SET');
file_put_contents($fixture . '/sets/heroset/custom/cntpart/custom/hero/list.set.tmpl', 'SET-LIST');
file_put_contents($fixture . '/sets/heroset/custom/cntpart/custom/hero_set_root.tmpl', 'SET-ROOT-SPECIFIC');
file_put_contents($fixture . '/sets/heroset/custom/cntpart/custom/other.tmpl', 'SET-ROOT-GENERAL');
file_put_contents($fixture . '/sets/heroset/custom/cntpart/custom/onlyset/only.tmpl', 'SET-ONLY');
file_put_contents($fixture . '/inc_cntpart/custom/hero_root.tmpl', 'SITE-ROOT-SPECIFIC');

define('PHPWCMS_ROOT', $root);
define('PHPWCMS_TEMPLATE', $fixture . '/');
define('LF', "\n");

$defaultSource = file_get_contents($root . '/include/inc_lib/default.inc.php');
extract_fn($defaultSource, 'path_is_within');
extract_fn($defaultSource, 'phpwcms_template_file_path');
$generalSource = file_get_contents($root . '/include/inc_lib/general.inc.php');
extract_fn($generalSource, 'phpwcms_is_valid_template_set_slug');
extract_fn($generalSource, 'get_tmpl_files');
extract_fn($generalSource, 'phpwcms_template_is_list_template');

$BL = [
    'be_admin_struct_template' => 'Template',
    'be_admin_tmpl_default' => 'Default',
    'be_admin_custom_cpt_delete_entry_confirm' => 'Remove entry %s?',
    'be_admin_custom_cpt_delete_entry_confirm_simple' => 'Remove entry?',
    'be_cnt_custom_entry' => 'Entries',
    'be_article_cnt_add' => 'Add',
];

function render_cnt60_select(string $cptKey, string $selected = ''): string
{
    global $BL;

    $content = [
        'module' => $cptKey,
        'custom_template' => $selected,
        'custom_form' => ['custom_elements' => []],
    ];
    $template_default = [];
    ob_start();
    include dirname(__DIR__, 2) . '/include/inc_tmpl/content/cnt60.inc.php';

    return (string)ob_get_clean();
}

$output = render_cnt60_select('hero', 'heroset:hero/set-only.tmpl');
check(str_contains($output, 'value="hero/site-only.tmpl"'), 'site dedicated template uses CPT prefix');
check(str_contains($output, 'value="heroset:hero/set-only.tmpl"'), 'set dedicated template keeps qualifier before CPT prefix');
check(str_contains($output, 'value="heroset:hero/set-only.tmpl" selected="selected"'), 'qualified set template is selected');
check(!str_contains($output, 'list.site.tmpl'), 'site list template hidden');
check(!str_contains($output, 'list.set.tmpl'), 'qualified set list template hidden');
check(!str_contains($output, 'hero/heroset:'), 'set qualifier is not placed after CPT prefix');
check(str_contains($output, 'value="heroset:hero_set_root.tmpl"'), 'set root template matching CPT prefix keeps qualifier');
check(str_contains($output, 'value="hero_root.tmpl"'), 'site root template matching CPT prefix listed');
check(str_contains($output, 'value="heroset:other.tmpl"'), 'set root general template listed');
check(strpos($output, 'value="heroset:hero_set_root.tmpl"') < strpos($output, '<optgroup'), 'set root matching CPT prefix is listed as specific');

$setOnlyOutput = render_cnt60_select('onlyset');
check(str_contains($setOnlyOutput, 'value="heroset:onlyset/only.tmpl"'), 'set-only dedicated template listed without site folder');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
