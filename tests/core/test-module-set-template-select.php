<?php
// tests/core/test-module-set-template-select.php — run: php8 tests/core/test-module-set-template-select.php
// Module content part editors list set-provided module template overlays and
// resolve the <set>:<name> qualifier on save.

$root = dirname(__DIR__, 2);
$failures = 0;

function check(bool $ok, string $message): void
{
    global $failures;
    if ($ok) {
        echo "OK   $message\n";
        return;
    }
    echo "FAIL $message\n";
    $failures++;
}

function extract_fn(string $source, string $name): void
{
    if (!preg_match('/^function ' . preg_quote($name, '/') . '\b.*?^}/ms', $source, $match)) {
        echo "FAIL cannot extract $name\n";
        exit(1);
    }
    eval($match[0]);
}

$fixture = $root . '/tests/.tmp-module-set-select-' . getmypid();
$moduleFixture = $fixture . '/module-shop';
$dirs = [
    $fixture . '/sets/heroset/custom/module/shop',
    $fixture . '/sets/heroset/module/shop',
    $moduleFixture . '/template',
];
foreach ($dirs as $dir) {
    @mkdir($dir, 0777, true);
}
file_put_contents($moduleFixture . '/template/site.html', 'SITE');
file_put_contents($fixture . '/sets/heroset/set.php', "<?php return ['label' => 'Hero'];\n");
file_put_contents($fixture . '/sets/heroset/custom/module/shop/set.html', 'SET');
file_put_contents($fixture . '/sets/heroset/module/shop/shipped.html', 'SHIPPED');

register_shutdown_function(static function () use ($fixture, $moduleFixture): void {
    @unlink($moduleFixture . '/template/site.html');
    @unlink($fixture . '/sets/heroset/set.php');
    @unlink($fixture . '/sets/heroset/custom/module/shop/set.html');
    @unlink($fixture . '/sets/heroset/module/shop/shipped.html');
    @rmdir($moduleFixture . '/template');
    @rmdir($moduleFixture);
    @rmdir($fixture . '/sets/heroset/custom/module/shop');
    @rmdir($fixture . '/sets/heroset/custom/module');
    @rmdir($fixture . '/sets/heroset/custom');
    @rmdir($fixture . '/sets/heroset/module/shop');
    @rmdir($fixture . '/sets/heroset/module');
    @rmdir($fixture . '/sets/heroset');
    @rmdir($fixture . '/sets');
    @rmdir($fixture);
});

define('PHPWCMS_ROOT', $root);
define('PHPWCMS_TEMPLATE', $fixture . '/');
define('LF', "\n");

$GLOBALS['phpwcms']['modules']['shop'] = [
    'name' => 'shop',
    'path' => $moduleFixture . '/',
];

$defaultSource = file_get_contents($root . '/include/inc_lib/default.inc.php');
extract_fn($defaultSource, 'path_is_within');
extract_fn($defaultSource, 'phpwcms_template_file_path');

$generalSource = file_get_contents($root . '/include/inc_lib/general.inc.php');
extract_fn($generalSource, 'phpwcms_is_valid_template_set_slug');
extract_fn($generalSource, 'get_tmpl_files');
extract_fn($generalSource, 'phpwcms_template_is_list_template');

$setsSource = file_get_contents($root . '/include/inc_lib/template_sets.inc.php');
extract_fn($setsSource, 'phpwcms_template_set_slug_valid');
extract_fn($setsSource, 'phpwcms_template_set_active');
extract_fn($setsSource, 'phpwcms_template_set_dir');
extract_fn($setsSource, 'phpwcms_template_set_lookup');
extract_fn($setsSource, 'phpwcms_template_set_module_file');

// Minimal manifest stub: resolution only needs the set directory.
function phpwcms_template_set_manifest(string $slug): array
{
    $dir = PHPWCMS_TEMPLATE . 'sets/' . $slug;

    return is_dir($dir) ? ['label' => ucfirst($slug), 'dir' => $dir] : [];
}

function phpwcms_template_sets(): array
{
    $sets = [];
    foreach (scandir(PHPWCMS_TEMPLATE . 'sets') ?: [] as $entry) {
        if (is_dir(PHPWCMS_TEMPLATE . 'sets/' . $entry)) {
            $sets[$entry] = ['label' => ucfirst($entry), 'dir' => PHPWCMS_TEMPLATE . 'sets/' . $entry];
        }
    }

    return $sets;
}

function phpwcms_template_set_configured(string $raw): string
{
    return $raw !== '' && isset(phpwcms_template_sets()[$raw]) ? $raw : 'legacy';
}

$tmpllist = get_tmpl_files($moduleFixture . '/template', 'html');
check(in_array('site.html', $tmpllist, true), 'module template listed');
check(in_array('heroset:set.html', $tmpllist, true), 'set custom module overlay listed with qualifier');
check(!in_array('heroset:shipped.html', $tmpllist, true), 'shipped set module template stays fallback-only');

check(
    phpwcms_template_set_module_file('shop', 'heroset:set.html', [$moduleFixture . '/template/']) === $fixture . '/sets/heroset/custom/module/shop/set.html',
    'qualified custom module template resolves'
);
check(
    phpwcms_template_set_module_file('shop', 'heroset:shipped.html', [$moduleFixture . '/template/']) === $fixture . '/sets/heroset/module/shop/shipped.html',
    'qualified shipped module template resolves'
);
check(
    phpwcms_template_set_module_file('shop', 'site.html', [$moduleFixture . '/template/']) === $moduleFixture . '/template/site.html',
    'unqualified module template falls back to module directory'
);

$glossaryPost = file_get_contents($root . '/include/inc_module/mod_glossary/inc/cnt.post.php');
check(
    str_contains($glossaryPost, 'phpwcms_template_set_module_file('),
    'glossary save validation accepts set-qualified module templates'
);

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
