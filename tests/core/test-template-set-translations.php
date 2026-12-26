<?php
// tests/core/test-template-set-translations.php — run: php8 tests/core/test-template-set-translations.php
// Every backend language defines the template set selector label.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$languages = glob($root . '/include/inc_lang/backend/*/lang.inc.php') ?: [];
$directories = glob($root . '/include/inc_lang/backend/*', GLOB_ONLYDIR) ?: [];
check(count($directories) > 40, 'backend language directories found');
check(count($languages) === count($directories), 'every backend language directory has lang.inc.php');

foreach ($languages as $file) {
    $lang = basename(dirname($file));
    $source = file_get_contents($file);
    $count = preg_match_all("/^\\\$BL\\['be_admin_tmpl_set'\\]\\s*=\\s*'([^']+)'/m", $source, $matches);
    check($count === 1, "$lang defines be_admin_tmpl_set once");
    check(isset($matches[1][0]) && trim($matches[1][0]) !== '', "$lang has a non-empty template set label");
    check(!str_contains($source, 'be_admin_tmpl_set_legacy') && !str_contains($source, 'be_admin_tmpl_set_bootstrap5'), "$lang keeps set labels out of core lang");
    check(!str_contains($source, '(/inc_default)'), "$lang has no obsolete inc_default path in labels");
    if ($lang === 'en') {
        check(($matches[1][0] ?? '') === 'Template set', 'English label is Template set');
    }
}

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
