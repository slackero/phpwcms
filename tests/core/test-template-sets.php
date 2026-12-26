<?php
// tests/core/test-template-sets.php — run: php8 tests/core/test-template-sets.php
// Template set discovery, manifest validation and fallback resolution.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$fixture = temp_root('template-sets');
$setsDir = $fixture . '/sets';
$bootstrapDir = $setsDir . '/bootstrap-5';
$alphaDir = $setsDir . '/alpha';
$brokenDir = $setsDir . '/broken';
$badSlugDir = $setsDir . '/bad_slug';
$legacyDir = $setsDir . '/legacy';
$symlinkDir = $setsDir . '/symlink-set';

foreach ([$bootstrapDir, $alphaDir, $brokenDir, $badSlugDir, $legacyDir, $symlinkDir, $fixture . '/inc_default'] as $dir) {
    @mkdir($dir, 0777, true);
}
@mkdir($bootstrapDir . '/tmpl', 0777, true);
@mkdir($bootstrapDir . '/css', 0777, true);
@mkdir($bootstrapDir . '/js', 0777, true);
@mkdir($bootstrapDir . '/vendor/b', 0777, true);
@mkdir($bootstrapDir . '/module/shop', 0777, true);
@mkdir($bootstrapDir . '/module/calendar', 0777, true);
@mkdir($bootstrapDir . '/custom/tmpl', 0777, true);
@mkdir($bootstrapDir . '/custom/cntpart/images', 0777, true);
@mkdir($bootstrapDir . '/custom/settings/template_default', 0777, true);
@mkdir($bootstrapDir . '/custom/module/shop', 0777, true);
@mkdir($fixture . '/inc_cntpart/images', 0777, true);
@mkdir($fixture . '/inc_settings/template_default', 0777, true);
@mkdir($legacyDir . '/tmpl', 0777, true);
@mkdir($legacyDir . '/custom/tmpl', 0777, true);
$moduleFallbackDir = $fixture . '/module-fallback';
@mkdir($moduleFallbackDir, 0777, true);

file_put_contents($bootstrapDir . '/set.php', <<<'PHP'
<?php
return [
    'label' => 'Bootstrap 5',
    'description' => 'Test set',
    'css' => [
        'css/set.css',
        'vendor/b/style.css',
        '../outside.css',
        '/abs.css',
        'https://x/a.css',
        'a.php',
        'a\\b.css',
        'missing.css',
    ],
    'js' => ['js/set.js'],
    'labels' => [
        'de' => 'Bootstrap 5 DE',
        'de-at' => 'Bootstrap 5 AT',
        'bad locale' => 'Ignored',
    ],
    'descriptions' => [
        'de' => 'Bootstrap 5 Beschreibung',
        'de-at' => 'Bootstrap 5 AT Beschreibung',
        'bad locale' => 'Ignored',
    ],
    'default' => true,
];
PHP);
file_put_contents($bootstrapDir . '/template_default.php', <<<'PHP'
<?php
$template_default['classes']['a'] = 'set';
$template_default['classes']['b'] = 'set-only';
PHP);
file_put_contents($bootstrapDir . '/tmpl/images.tmpl', 'SET-IMAGES');
file_put_contents($bootstrapDir . '/css/set.css', '/* set */');
file_put_contents($bootstrapDir . '/js/set.js', '/* js */');
file_put_contents($bootstrapDir . '/vendor/b/style.css', '/* vendor */');
file_put_contents($bootstrapDir . '/module/shop/en.html', 'SET-SHOP');
file_put_contents($bootstrapDir . '/module/calendar/calendar.tmpl', 'SET-CALENDAR');
file_put_contents($bootstrapDir . '/custom/tmpl/custom.tmpl', 'SET-CUSTOM-TMPL');
file_put_contents($bootstrapDir . '/custom/template_default.php', "<?php \$template_default['classes']['a'] = 'custom';\n");
file_put_contents($bootstrapDir . '/custom/cntpart/images/custom-grid.tmpl', 'SET-CUSTOM-CNTPART');
file_put_contents($bootstrapDir . '/custom/cntpart/images/site-wins.tmpl', 'SET-SITE-WINS');
file_put_contents($bootstrapDir . '/custom/cntpart/images/foo.tmpl', 'SET-FOO');
file_put_contents($bootstrapDir . '/custom/cntpart/images/list.foo.tmpl', 'SET-LIST-FOO');
file_put_contents($bootstrapDir . '/custom/settings/template_default/custom.php', '<?php // set setting');
file_put_contents($bootstrapDir . '/custom/module/shop/custom.html', 'SET-CUSTOM-MODULE');
file_put_contents($fixture . '/inc_cntpart/images/site-wins.tmpl', 'SITE-CNTPART');
file_put_contents($fixture . '/inc_settings/template_default/custom.php', '<?php // site setting');
file_put_contents($moduleFallbackDir . '/default.html', 'MODULE-DEFAULT');

file_put_contents($alphaDir . '/set.php', "<?php return ['label' => 'Alpha', 'default' => true];\n");
file_put_contents($brokenDir . '/set.php', "<?php return 'not-an-array';\n");
file_put_contents($badSlugDir . '/set.php', "<?php return ['label' => 'Bad'];\n");
file_put_contents($legacyDir . '/set.php', "<?php return ['label' => 'Legacy'];\n");
file_put_contents($legacyDir . '/tmpl/legacy.tmpl', 'LEGACY-SET');
file_put_contents($legacyDir . '/tmpl/news.tmpl', 'LEGACY-SET-NEWS');
file_put_contents($legacyDir . '/custom/tmpl/legacy-custom.tmpl', 'LEGACY-CUSTOM-TMPL');
file_put_contents($fixture . '/inc_default/old.tmpl', 'OLD-INC-DEFAULT');
file_put_contents($fixture . '/inc_default/legacy-custom.tmpl', 'OLD-INC-CUSTOM');
file_put_contents($fixture . '/outside-set.php', "<?php return ['label' => 'Outside'];\n");
@symlink($fixture . '/outside-set.php', $symlinkDir . '/set.php');
file_put_contents($fixture . '/inc_default/news.tmpl', 'LEGACY-NEWS');

define('PHPWCMS_ROOT', $root);
define('PHPWCMS_TEMPLATE', $fixture . '/');
define('TEMPLATE_PATH', 'template/');

if (!function_exists('html')) {
    function html($string, $double_encode = false): string
    {
        return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $double_encode);
    }
}

$defaultSource = file_get_contents($root . '/include/inc_lib/default.inc.php');
extract_fn($defaultSource, 'path_is_within');
extract_fn($defaultSource, 'phpwcms_template_file_path');
$generalSource = file_get_contents($root . '/include/inc_lib/general.inc.php');
extract_fn($generalSource, 'get_tmpl_files');
extract_fn($generalSource, 'phpwcms_is_valid_template_set_slug');
extract_fn($generalSource, 'phpwcms_template_is_list_template');
extract_fn($generalSource, 'sanitize_template_name');

require_once $root . '/include/inc_lib/template_sets.inc.php';

$logFile = $fixture . '/php-error.log';
ini_set('error_log', $logFile);
ini_set('log_errors', '1');

check(phpwcms_template_set_slug_valid('bootstrap-5') === true, 'valid slug accepted');
check(phpwcms_template_set_slug_valid('Bootstrap') === false, 'uppercase slug rejected');
check(phpwcms_template_set_slug_valid('../x') === false, 'traversal slug rejected');

$sets = phpwcms_template_sets();
check(isset($sets['bootstrap-5'], $sets['alpha'], $sets['legacy']), 'valid sets and legacy are discovered');
check(!isset($sets['broken']), 'non-array manifest is skipped');
check(!isset($sets['bad_slug']), 'invalid slug directory is skipped');
check(!isset($sets['symlink-set']), 'symlinked manifest outside set directory is skipped');
check(phpwcms_template_set_manifest('symlink-set') === [], 'symlinked manifest returns empty array');
check($sets['legacy']['label'] === 'Legacy', 'legacy keeps its label');
check($sets['legacy']['dir'] === $legacyDir, 'legacy resolves to its physical set directory');
check(array_keys(phpwcms_template_set_options()) === ['alpha', 'bootstrap-5', 'legacy'], 'set options sort by label with legacy last');
$logContent = is_file($logFile) ? (string)file_get_contents($logFile) : '';
check(substr_count($logContent, 'phpwcms template set bootstrap-5:') >= 1, 'invalid manifest assets are logged');
$firstLogCount = substr_count($logContent, 'missing.css');
$sets = phpwcms_template_sets();
$logContentAfter = is_file($logFile) ? (string)file_get_contents($logFile) : '';
check(substr_count($logContentAfter, 'missing.css') === $firstLogCount, 'manifest asset warnings log once per request');

$bootstrap = $sets['bootstrap-5'];
check($bootstrap['label'] === 'Bootstrap 5', 'manifest label is normalized');
check($bootstrap['css'] === ['css/set.css', 'vendor/b/style.css'], 'only valid relative CSS assets survive');
check($bootstrap['js'] === ['js/set.js'], 'valid JS asset survives');
check($bootstrap['default'] === true, 'default flag is normalized');
check($bootstrap['labels'] === ['de' => 'Bootstrap 5 DE', 'de-at' => 'Bootstrap 5 AT'], 'localized labels are normalized');
check(phpwcms_template_set_label($bootstrap, 'de') === 'Bootstrap 5 DE', 'localized set label selected');
check(phpwcms_template_set_label($bootstrap, 'de-ch') === 'Bootstrap 5 DE', 'regional set label falls back to base language');
check(phpwcms_template_set_label($bootstrap, 'fr') === 'Bootstrap 5', 'unsupported set language falls back to label');
check($bootstrap['descriptions'] === ['de' => 'Bootstrap 5 Beschreibung', 'de-at' => 'Bootstrap 5 AT Beschreibung'], 'localized descriptions are normalized');
check(phpwcms_template_set_description($bootstrap, 'de') === 'Bootstrap 5 Beschreibung', 'localized set description selected');
check(phpwcms_template_set_description($bootstrap, 'de-ch') === 'Bootstrap 5 Beschreibung', 'regional set description falls back to base language');
check(phpwcms_template_set_description($bootstrap, 'fr') === 'Test set', 'unsupported set language falls back to description');
check(phpwcms_template_set_manifest('broken') === [], 'broken manifest returns empty array');
check(phpwcms_template_set_assets('bootstrap-5') === ['css' => ['css/set.css', 'vendor/b/style.css'], 'js' => ['js/set.js']], 'assets helper returns normalized lists');
check(phpwcms_template_set_assets('legacy') === ['css' => [], 'js' => []], 'legacy has no assets');

check(phpwcms_template_set_configured('bootstrap-5') === 'bootstrap-5', 'configured valid slug returns slug');
check(phpwcms_template_set_configured('missing') === 'legacy', 'unknown slug resolves to legacy');
check(phpwcms_template_set_configured('') === 'legacy', 'empty slug resolves to legacy');
check(phpwcms_template_set_editor_value('missing') === 'legacy', 'editor value normalizes unknown set to legacy');
check(phpwcms_template_set_editor_value(null) === 'legacy', 'editor value normalizes missing set to legacy');
check(phpwcms_template_set_editor_value(['bad']) === 'legacy', 'editor value normalizes non-string set to legacy');
check(phpwcms_template_set_editor_value('bootstrap-5') === 'bootstrap-5', 'editor value keeps valid set');

$GLOBALS['block']['set'] = 'bootstrap-5';
check(phpwcms_template_set_active() === 'bootstrap-5', 'active set follows block set');
$GLOBALS['block']['set'] = 'unknown';
check(phpwcms_template_set_active() === 'legacy', 'unknown active set falls back to legacy');
$GLOBALS['phpwcms']['template_set'] = 'bootstrap-5';
$GLOBALS['block']['set'] = 'unknown';
check(phpwcms_template_set_active() === 'bootstrap-5', 'stored request set wins over later block changes');
$GLOBALS['phpwcms']['template_set'] = '';
$GLOBALS['block']['set'] = 'bootstrap-5';
check(phpwcms_template_set_active() === 'bootstrap-5', 'empty global template_set does not override block set');
unset($GLOBALS['phpwcms']['template_set']);

$GLOBALS['block']['set'] = 'bootstrap-5';
check(phpwcms_template_set_dir('bootstrap-5') === $bootstrapDir, 'set dir resolves to real directory');
check(phpwcms_template_set_dir('legacy') === $legacyDir, 'legacy dir resolves to legacy set directory');

check(phpwcms_template_set_file('images.tmpl') === $bootstrapDir . '/tmpl/images.tmpl', 'set template wins');
check(phpwcms_template_set_file('custom.tmpl') === $bootstrapDir . '/custom/tmpl/custom.tmpl', 'set custom tmpl wins over set tmpl');
check(phpwcms_template_set_file('news.tmpl') === $legacyDir . '/tmpl/news.tmpl', 'legacy set template wins over leftover old inc_default copy');
check(phpwcms_template_set_file('legacy-custom.tmpl') === $legacyDir . '/custom/tmpl/legacy-custom.tmpl', 'legacy custom template resolves');
check(phpwcms_template_set_file('old.tmpl') === '', 'leftover old inc_default template is ignored');
check(phpwcms_template_set_file('missing.tmpl') === '', 'missing template returns empty path');
check(phpwcms_template_set_file('../x.tmpl') === '', 'template traversal is rejected');
$GLOBALS['block']['set'] = 'legacy';
check(phpwcms_template_set_file('legacy.tmpl') === $legacyDir . '/tmpl/legacy.tmpl', 'legacy set resolves its physical template');
check(phpwcms_template_set_file('news.tmpl') === $legacyDir . '/tmpl/news.tmpl', 'legacy set resolves its own template over leftover old inc_default copy');
check(phpwcms_template_set_file('old.tmpl') === '', 'legacy set ignores leftover old inc_default template');
$GLOBALS['block']['set'] = 'bootstrap-5';
check(phpwcms_template_set_module_file('shop', 'en.html', [$moduleFallbackDir]) === $bootstrapDir . '/module/shop/en.html', 'set module template wins over module fallback');
check(phpwcms_template_set_module_file('shop', 'custom.html', [$moduleFallbackDir]) === $bootstrapDir . '/custom/module/shop/custom.html', 'set custom module template wins over set module');
check(phpwcms_template_set_module_file('calendar', 'calendar.tmpl', []) === $bootstrapDir . '/module/calendar/calendar.tmpl', 'set calendar template resolves');
check(phpwcms_template_set_module_file('shop', 'missing.html', [$moduleFallbackDir]) === '', 'missing set module template falls back only when name exists');
check(phpwcms_template_set_module_file('../shop', 'en.html', [$moduleFallbackDir]) === '', 'invalid module slug is rejected');
check(phpwcms_template_set_module_file('shop', '../default.html', [$moduleFallbackDir]) === '', 'module template traversal is rejected');
$GLOBALS['block']['set'] = 'legacy';
check(phpwcms_template_set_module_file('shop', 'default.html', [$moduleFallbackDir]) === $moduleFallbackDir . '/default.html', 'legacy module template falls back to module directory');
$GLOBALS['block']['set'] = 'bootstrap-5';

check(phpwcms_template_set_cntpart_file('images', 'site-wins.tmpl') === $fixture . '/inc_cntpart/images/site-wins.tmpl', 'site cntpart template wins over set custom template');
check(phpwcms_template_set_cntpart_file('images', 'custom-grid.tmpl') === $bootstrapDir . '/custom/cntpart/images/custom-grid.tmpl', 'set custom cntpart template resolves');
check(phpwcms_template_set_cntpart_file('images', 'bootstrap-5:custom-grid.tmpl') === $bootstrapDir . '/custom/cntpart/images/custom-grid.tmpl', 'set-qualified cntpart template resolves');
check(phpwcms_template_set_cntpart_file('images', 'bootstrap-5:site-wins.tmpl') === $bootstrapDir . '/custom/cntpart/images/site-wins.tmpl', 'set-qualified cntpart template bypasses site shadow');
check(phpwcms_template_set_cntpart_file('images', 'bootstrap-5:foo.tmpl') === $bootstrapDir . '/custom/cntpart/images/foo.tmpl', 'qualified cntpart template resolves normal mode');
check(phpwcms_template_set_cntpart_file('images', 'list.bootstrap-5:foo.tmpl') === $bootstrapDir . '/custom/cntpart/images/list.foo.tmpl', 'qualified cntpart template resolves list mode');
check(phpwcms_template_is_list_template('list.foo.tmpl') === true, 'site list template detected');
check(phpwcms_template_is_list_template('bootstrap-5:list.foo.tmpl') === true, 'set-qualified list template detected');
check(phpwcms_template_is_list_template('bootstrap-5:foo.tmpl') === false, 'set-qualified normal template not list');
check(phpwcms_template_set_cntpart_file('images', 'missing.tmpl') === '', 'missing cntpart template returns empty');
check(phpwcms_template_set_cntpart_file('images', '../x.tmpl') === '', 'cntpart template traversal is rejected');
check(phpwcms_template_set_cntpart_file('../images', 'custom-grid.tmpl') === '', 'invalid cntpart type is rejected');
check(phpwcms_template_set_settings_file('custom.php') === $bootstrapDir . '/custom/settings/template_default/custom.php', 'set custom settings file resolves');
check(phpwcms_template_set_settings_file('bootstrap-5:custom.php') === $bootstrapDir . '/custom/settings/template_default/custom.php', 'set-qualified settings file resolves');
check(phpwcms_template_set_settings_file('missing.php') === '', 'missing settings file returns empty');
check(in_array('bootstrap-5:custom-grid.tmpl', get_tmpl_files($fixture . '/inc_cntpart/images'), true), 'backend cntpart list includes set-qualified custom templates');
check(in_array('bootstrap-5:custom.php', get_tmpl_files($fixture . '/inc_settings/template_default', 'php'), true), 'backend settings list includes set-qualified custom settings');
check(phpwcms_template_set_cntpart_file('images', 'Bootstrap-5:custom-grid.tmpl') === '', 'uppercase set prefix rejected in cntpart resolver');
check(sanitize_template_name('bootstrap-5:custom-grid.tmpl') === 'bootstrap-5:custom-grid.tmpl', 'sanitize_template_name accepts valid set-qualified name');
check(sanitize_template_name('Bootstrap-5:custom-grid.tmpl') === '', 'sanitize_template_name rejects uppercase set prefix');
check(sanitize_template_name('bad_slug:custom-grid.tmpl') === '', 'sanitize_template_name rejects invalid set slug');
check(sanitize_template_name('bootstrap-5:../secret.tmpl') === '', 'sanitize_template_name rejects traversal after set prefix');
check(sanitize_template_name('bootstrap-5:custom-grid.tmpl', false) === '', 'sanitize_template_name rejects set prefix when disallowed');
@mkdir($fixture . '/sets/bad_slug/custom/cntpart/images', 0775, true);
file_put_contents($fixture . '/sets/bad_slug/custom/cntpart/images/nope.tmpl', 'NOPE');
check(!in_array('bad_slug:nope.tmpl', get_tmpl_files($fixture . '/inc_cntpart/images'), true), 'get_tmpl_files skips invalid set slug directories');
@mkdir($fixture . '/inc_cntpart/map/map_img', 0775, true);
@mkdir($fixture . '/sets/bootstrap-5/custom/cntpart/map/map_img', 0775, true);
file_put_contents($fixture . '/sets/bootstrap-5/custom/cntpart/map/map_img/set-map.png', 'PNG');
check(!in_array('bootstrap-5:set-map.png', get_tmpl_files($fixture . '/inc_cntpart/map/map_img', 'png'), true), 'get_tmpl_files excludes map/map_img from set scanning');
@mkdir($bootstrapDir . '/tmpl', 0775, true);
file_put_contents($bootstrapDir . '/tmpl/private.css', 'body{}');
check(phpwcms_template_set_asset_path('tmpl/private.css', 'css', $bootstrapDir) === '', 'private tmpl CSS asset is rejected');
@mkdir($bootstrapDir . '/settings', 0775, true);
file_put_contents($bootstrapDir . '/settings/private.css', 'body{}');
check(phpwcms_template_set_asset_path('settings/private.css', 'css', $bootstrapDir) === '', 'private settings CSS asset is rejected');

check(phpwcms_template_set_head('bootstrap-5') !== '', 'valid set head markup is generated');
check(phpwcms_template_set_head('legacy') === '', 'legacy emits no set head markup');
$head = phpwcms_template_set_head('bootstrap-5');
$cssPos = strpos($head, 'href="template/sets/bootstrap-5/css/set.css"');
$vendorPos = strpos($head, 'href="template/sets/bootstrap-5/vendor/b/style.css"');
$jsPos = strpos($head, 'src="template/sets/bootstrap-5/js/set.js"');
check($cssPos !== false && $vendorPos !== false && $jsPos !== false, 'set head emits all asset URLs');
check($cssPos < $vendorPos && $vendorPos < $jsPos, 'set head preserves CSS then JS manifest order');
check(str_contains($head, '<link rel="stylesheet"') && str_contains($head, '<script src='), 'set head emits link and script tags');
file_put_contents($bootstrapDir . '/css/space file#1.css', 'body{}');
check(phpwcms_template_set_asset_path('css/space file#1.css', 'css', $bootstrapDir) === 'css/space file#1.css', 'CSS filename with space and hash passes validation');
file_put_contents($bootstrapDir . '/set.php', "<?php return ['label' => 'Bootstrap 5', 'css' => ['css/space file#1.css'], 'js' => []];");
$separateFixture = temp_root('template-sets-legacy-dir');
@mkdir($separateFixture . '/sets/legacy/tmpl', 0775, true);
file_put_contents($separateFixture . '/sets/legacy/tmpl/fallback.tmpl', 'OK');
$legacyDirCheck = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
    'require ' . var_export($root . '/tests/core/lib/source-fixture.php', true) . ';'
    . 'define("PHPWCMS_ROOT", ' . var_export($root, true) . ');'
    . 'define("PHPWCMS_TEMPLATE", ' . var_export($separateFixture . '/', true) . ');'
    . 'define("TEMPLATE_PATH", "template/");'
    . 'function html($s, $d = false) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8", $d); }'
    . '$ds = file_get_contents(' . var_export($root . '/include/inc_lib/default.inc.php', true) . ');'
    . 'extract_fn($ds, "path_is_within");'
    . 'extract_fn($ds, "phpwcms_template_file_path");'
    . 'require_once ' . var_export($root . '/include/inc_lib/template_sets.inc.php', true) . ';'
    . '$GLOBALS["block"]["set"] = "legacy";'
    . 'echo phpwcms_template_set_file("fallback.tmpl");'
));
check(trim((string)$legacyDirCheck) === $separateFixture . '/sets/legacy/tmpl/fallback.tmpl', 'legacy fallback preserves dir when set.php is missing');
$headEncodeCheck = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
    'require ' . var_export($root . '/tests/core/lib/source-fixture.php', true) . ';'
    . 'define("PHPWCMS_ROOT", ' . var_export($root, true) . ');'
    . 'define("PHPWCMS_TEMPLATE", ' . var_export($fixture . '/', true) . ');'
    . 'define("TEMPLATE_PATH", "template/");'
    . 'define("HTML_TAG_CLOSE", ">");'
    . 'function html($s, $d = false) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8", $d); }'
    . '$ds = file_get_contents(' . var_export($root . '/include/inc_lib/default.inc.php', true) . ');'
    . 'extract_fn($ds, "path_is_within");'
    . 'extract_fn($ds, "phpwcms_template_file_path");'
    . 'require_once ' . var_export($root . '/include/inc_lib/template_sets.inc.php', true) . ';'
    . 'echo phpwcms_template_set_head("bootstrap-5");'
));
check(
    str_contains((string)$headEncodeCheck, 'href="template/sets/bootstrap-5/css/space%20file%231.css">'),
    'set head rawurlencodes path segments and uses HTML_TAG_CLOSE'
);
file_put_contents($bootstrapDir . '/set.php', "<?php\nreturn [\n    'label' => 'Bootstrap Five',\n    'labels' => ['de' => 'Bootstrap Fünf', 'en' => 'Bootstrap Five'],\n    'description' => 'Bootstrap 5 fallback templates',\n    'descriptions' => ['de' => 'Bootstrap 5 Fallback-Vorlagen', 'en' => 'Bootstrap 5 fallback templates'],\n    'css' => ['css/set.css', 'vendor/b/style.css', '../evil.css', 'https://cdn.example/x.css', 'css/missing.css', 'css/bad.txt', 123],\n    'js' => ['js/set.js', '/abs.js', 'js/bad.css', []],\n    'default' => true,\n];\n");

check(phpwcms_template_set_default_slug() === 'alpha', 'default slug tie-breaks alphabetically');

check(
    phpwcms_template_set_config_file('bootstrap-5') === $bootstrapDir . '/template_default.php',
    'set config file path resolves inside set directory'
);
check(phpwcms_template_set_config_file('legacy') === '', 'legacy has no config file');
check(
    phpwcms_template_set_config_files('bootstrap-5') === [
        $bootstrapDir . '/template_default.php',
        $bootstrapDir . '/custom/template_default.php',
    ],
    'set config files include shipped then custom override'
);
$template_default = ['classes' => ['a' => 'base']];
foreach (phpwcms_template_set_config_files('bootstrap-5') as $config_file) {
    include $config_file;
}
check(($template_default['classes']['a'] ?? '') === 'custom', 'set custom config overrides shipped set config');
check(($template_default['classes']['b'] ?? '') === 'set-only', 'set config adds new config keys');

$contentFunc = file_get_contents($root . '/include/inc_front/content.func.inc.php');
$indexSource = file_get_contents($root . '/index.php');
check(
    str_contains($contentFunc, "require_once PHPWCMS_ROOT.'/include/inc_lib/template_sets.inc.php'"),
    'content.func loads template set helper'
);
$classesPos = strpos($contentFunc, 'default_template_classes');
$loadConfigPos = strpos($contentFunc, 'phpwcms_template_set_config_files(');
$overwritePos = strpos($contentFunc, "if(!empty(\$block['overwrite']))");
check(
    $classesPos !== false && $loadConfigPos !== false && $loadConfigPos > $classesPos
    && ($overwritePos === false || $loadConfigPos < $overwritePos),
    'set config loads after built-in defaults and before template overwrite'
);
check(
    str_contains($contentFunc, 'include $set_config_file;'),
    'set config is included in top-level scope'
);
check(
    str_contains($contentFunc, "phpwcms_template_set_settings_file(\$block['overwrite'])"),
    'template overwrite resolves through site and set settings'
);
check(
    str_contains($contentFunc, "phpwcms_template_set_cntpart_file('template-sections/' . \$tmpl_section_dir"),
    'content.func resolves template sections through set helper'
);
check(
    str_contains($contentFunc, "\$GLOBALS['phpwcms']['template_set'] = phpwcms_template_set_active();"),
    'content.func stores resolved active set slug globally'
);
check(
    str_contains($contentFunc, "\$block['set_head'] = phpwcms_template_set_head(\$GLOBALS['phpwcms']['template_set']);"),
    'content.func builds set head assets from active global slug'
);
check(
    str_contains($contentFunc, "\$content['all'] = str_replace('{SET}', TEMPLATE_PATH . 'sets/' . \$set_slug . '/', \$content['all']);"),
    'content.func replaces SET token for non-legacy set'
);
check(
    str_contains($contentFunc, "\$content['all'] = str_replace('{SET}', '', \$content['all']);"),
    'content.func clears SET token for legacy set'
);
check(
    str_contains($indexSource, "\$content['page_start'] .= \$block['set_head'] . LF;"),
    'index emits set head assets'
);
$setHeadPos = strpos($indexSource, "empty(\$block['set_head'])");
$templateCssPos = strpos($indexSource, "foreach(\$block['css'] as \$value)");
check(
    $setHeadPos !== false && $templateCssPos !== false && $setHeadPos < $templateCssPos,
    'set head assets emit before template CSS'
);
check(
    !preg_match('/PRINT_PDF[^\n]{0,120}(phpwcms_template_set|template_set|\{SET\})|(?:phpwcms_template_set|template_set|\{SET\})[^\n]{0,120}PRINT_PDF/', $contentFunc),
    'print/PDF branch has no set activation gate'
);

$renderers = glob($root . '/include/inc_front/content/cnt*.article.inc.php') ?: [];
check(count($renderers) > 0, 'content part renderers exist');
foreach ($renderers as $rendererFile) {
    $rendererSource = file_get_contents($rendererFile);
    check(
        !str_contains($rendererSource, 'inc_default/'),
        basename($rendererFile) . ' uses template set fallback resolver'
    );
}
$articleRenderer = file_get_contents($root . '/include/inc_front/content.article.inc.php');
check(str_contains($articleRenderer, "phpwcms_template_set_file('article_summary.tmpl')"), 'article summary uses set resolver');
check(str_contains($articleRenderer, "phpwcms_template_set_file('article_summary_paginate.tmpl')"), 'paginated article summary uses set resolver');
$frontFunc = file_get_contents($root . '/include/inc_front/front.func.inc.php');
check(str_contains($frontFunc, "phpwcms_template_set_file('article_summary_list.tmpl')"), 'article summary list uses set resolver');
check(str_contains($contentFunc, "phpwcms_template_set_file(\$_print_tmpl . '.tmpl')"), 'print/PDF wrapper uses template set resolver');
$guestbookSource = file_get_contents($root . '/include/inc_front/content/cnt18.article.inc.php');
$rssSource = file_get_contents($root . '/include/inc_front/content/cnt22.article.inc.php');
check(str_contains($guestbookSource, "\$set_fallback_guestbook !== '' ?"), 'guestbook guards empty fallback path');
check(str_contains($rssSource, "\$set_fallback_rssfeed !== '' ?"), 'rssfeed guards empty fallback path');

$moduleSources = [
    'shop' => file_get_contents($root . '/include/inc_module/mod_shop/frontend.render.php'),
    'calendar' => file_get_contents($root . '/include/inc_module/mod_calendar/inc/calendar.class.php'),
    'glossary' => file_get_contents($root . '/include/inc_module/mod_glossary/inc/cnt.article.php'),
];
foreach ($moduleSources as $module => $moduleSource) {
    check(str_contains($moduleSource, "phpwcms_template_set_module_file('$module'"), "$module module uses template set resolver");
}
$shopFormSource = file_get_contents($root . '/include/inc_module/mod_shop/inc/cnt.form.php');
check(str_contains($shopFormSource, "require_once PHPWCMS_ROOT.'/include/inc_lib/template_sets.inc.php'"), 'shop backend form loads template set helper');
check(str_contains($shopFormSource, "phpwcms_template_set_module_file('shop'"), 'shop backend config uses template set resolver');

$customBlockPos = strpos($contentFunc, "foreach(\$content['CB'] as \$key => \$value)");
$customBlockCode = $customBlockPos !== false ? substr($contentFunc, $customBlockPos, 1800) : '';
check($customBlockPos !== false, 'custom block rendering loop exists');
check(
    str_contains($customBlockCode, "phpwcms_template_set_cntpart_file('template-sections/' . \$tmpl_section_dir, \$block[\$block_name_file])"),
    'custom block template sections resolve through set helper'
);
check(!str_contains($customBlockCode, 'is_file(PHPWCMS_TEMPLATE_SECTIONS'), 'custom block template sections avoid direct inc_cntpart path');

$backendFunc = file_get_contents($root . '/include/inc_lib/backend.functions.inc.php');
$selectPos = strpos($backendFunc, 'function get_template_file_select');
$selectCode = $selectPos !== false ? substr($backendFunc, $selectPos, 1800) : '';
check($selectPos !== false && !str_contains($selectCode, 'if(is_dir($path))'), 'template section selector relies on get_tmpl_files for set-only dirs');

$calendarSource = $moduleSources['calendar'];
$calendarPos = strpos($calendarSource, "if (\$default['template'] !== '')");
$calendarCode = $calendarPos !== false ? substr($calendarSource, $calendarPos, 1400) : '';
$directPos = strpos($calendarCode, "phpwcms_template_file_path(\$this->module_dir . 'template/'");
$helperPos = strpos($calendarCode, "phpwcms_template_set_module_file('calendar'");
check(
    $directPos !== false && $helperPos !== false && $directPos < $helperPos,
    'calendar explicit template check precedes set override'
);

$rendererFallbacks = [
    'faq.tmpl' => 'cnt27.article.inc.php',
    'felogin.tmpl' => 'cnt28.article.inc.php',
    'map.tmpl' => 'cnt51.article.inc.php',
    'recipe.tmpl' => 'cnt26.article.inc.php',
];
foreach ($rendererFallbacks as $fallbackTemplate => $rendererFile) {
    $rendererSource = file_get_contents($root . '/include/inc_front/content/' . $rendererFile);
    check(
        str_contains($rendererSource, "phpwcms_template_set_file('$fallbackTemplate')"),
        "$rendererFile falls back through $fallbackTemplate"
    );
}

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
