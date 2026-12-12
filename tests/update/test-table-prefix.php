<?php
// tests/update/test-table-prefix.php — run: php85 tests/update/test-table-prefix.php
// Table prefix lives in $phpwcms['db_prepend'] (full prefix, default phpwcms).
// $phpwcms['brand_table_prefix'] is retired and migrated by the updater.

define('UPGRADE_SCRIPT_TEST_MODE', true);
require_once __DIR__ . '/../../setup/upgrade.php';

echo 'Testing table prefix handling...' . PHP_EOL;

// 1. Runtime helper: extract from dbcon.inc.php without bootstrapping the DB.
// Extract a named function from a PHP source file without executing the file.
function extract_function_source(string $file, string $name): string
{
    $tokens = token_get_all((string)file_get_contents($file));
    $source = '';
    $depth = 0;
    $capturing = false;

    foreach ($tokens as $index => $token) {
        if (!$capturing) {
            if (!is_array($token) || $token[0] !== T_FUNCTION) {
                continue;
            }
            for ($i = $index + 1, $n = count($tokens); $i < $n; $i++) {
                if (is_array($tokens[$i]) && $tokens[$i][0] === T_WHITESPACE) {
                    continue;
                }
                if (is_array($tokens[$i]) && $tokens[$i][0] === T_STRING && $tokens[$i][1] === $name) {
                    $capturing = true;
                    $source = 'function ';
                }
                break;
            }
            continue;
        }
        $source .= is_array($token) ? $token[1] : $token;
        if ($token === '{') {
            $depth++;
        } elseif ($token === '}') {
            $depth--;
            if ($depth === 0) {
                break;
            }
        }
    }

    return $source;
}

$runtimeSource = extract_function_source(__DIR__ . '/../../include/inc_lib/dbcon.inc.php', 'phpwcms_table_prefix');
if ($runtimeSource === '') {
    fwrite(STDERR, "phpwcms_table_prefix() not found in dbcon.inc.php\n");
    exit(1);
}
eval($runtimeSource);
assert(function_exists('phpwcms_table_prefix'), 'runtime prefix helper extracted');

$prefixCases = [
    'missing'        => [null, 'phpwcms'],
    'empty string'   => ['', 'phpwcms'],
    'default'        => ['phpwcms', 'phpwcms'],
    'brand'          => ['cmsgo', 'cmsgo'],
    'trailing under' => ['cmsgo_', 'cmsgo'],
    'namespace'      => ['foo_phpwcms', 'foo_phpwcms'],
    'invalid chars'  => ['my prefix!', 'myprefix'],
    'empty after'    => ['___', 'phpwcms'],
    'underscore mid' => ['my_cms_go', 'my_cms_go'],
];
foreach ($prefixCases as $label => [$input, $expected]) {
    $GLOBALS['phpwcms'] = $input === null ? [] : ['db_prepend' => $input];
    assert(phpwcms_table_prefix() === $expected, "runtime prefix: $label");
}

// Pre-retirement configs: db_prepend namespace + brand table stem.
$legacyPrefixCases = [
    'legacy empty pair'          => [['db_prepend' => '', 'brand_table_prefix' => ''], 'phpwcms'],
    'legacy cmsgo'               => [['db_prepend' => '', 'brand_table_prefix' => 'cmsgo'], 'cmsgo'],
    'legacy namespaced default'  => [['db_prepend' => 'foo', 'brand_table_prefix' => 'phpwcms'], 'foo_phpwcms'],
    'legacy namespaced empty'    => [['db_prepend' => 'foo', 'brand_table_prefix' => ''], 'foo_phpwcms'],
    'legacy namespaced cmsgo'    => [['db_prepend' => 'foo', 'brand_table_prefix' => 'cmsgo'], 'foo_cmsgo'],
    'legacy same value'          => [['db_prepend' => 'cmsgo', 'brand_table_prefix' => 'cmsgo'], 'cmsgo_cmsgo'],
    'legacy suffix value'        => [['db_prepend' => 'foo_cmsgo', 'brand_table_prefix' => 'cmsgo'], 'foo_cmsgo_cmsgo'],
];
foreach ($legacyPrefixCases as $label => [$config, $expected]) {
    $GLOBALS['phpwcms'] = $config;
    assert(phpwcms_table_prefix() === $expected, "runtime prefix: $label");
}

// A migrated config drops the legacy line and keeps the full prefix.
$GLOBALS['phpwcms'] = ['db_prepend' => 'foo_phpwcms'];
assert(phpwcms_table_prefix() === 'foo_phpwcms', 'runtime prefix: migrated namespaced');

// 2. Updater helper normalizes the same way.
foreach ($prefixCases as $label => [$input, $expected]) {
    assert(upgrade_normalize_table_prefix((string)$input) === $expected, "updater prefix: $label");
}

// Updater resolves the pre-retirement db_prepend + brand_table_prefix pair.
assert(upgrade_legacy_table_prefix(['db_prepend' => '']) === null, 'no legacy brand key yields null');
$updaterLegacyCases = [
    'updater legacy default'   => [['db_prepend' => '', 'brand_table_prefix' => ''], 'phpwcms'],
    'updater legacy cmsgo'     => [['db_prepend' => '', 'brand_table_prefix' => 'cmsgo'], 'cmsgo'],
    'updater legacy namespace' => [['db_prepend' => 'foo', 'brand_table_prefix' => 'phpwcms'], 'foo_phpwcms'],
    'updater legacy combined'  => [['db_prepend' => 'foo', 'brand_table_prefix' => 'cmsgo'], 'foo_cmsgo'],
    'updater legacy same value' => [['db_prepend' => 'cmsgo', 'brand_table_prefix' => 'cmsgo'], 'cmsgo_cmsgo'],
];
foreach ($updaterLegacyCases as $label => [$config, $expected]) {
    assert(upgrade_legacy_table_prefix($config) === $expected, $label);
}

// Detector accepts only the exact <prefix>user table, not a shared namespace.
assert(upgrade_prepend_matches_tables('phpwcms_', ['phpwcms_user', 'phpwcms_article']) === true, 'detector matches exact user table');
assert(upgrade_prepend_matches_tables('foo_', ['foo_phpwcms_user', 'foo_phpwcms_article']) === false, 'detector rejects namespace prefix');
assert(upgrade_prepend_matches_tables('', []) === true, 'detector accepts empty expected prefix');

// 3. Updater migrates a legacy config: db_prepend + brand_table_prefix -> one prefix.
$tmpBase = sys_get_temp_dir() . '/phpwcms_prefix_' . getmypid() . '_' . bin2hex(random_bytes(4));
@mkdir($tmpBase, 0775, true);

$writeConf = static function (string $content) use ($tmpBase): string {
    $file = $tmpBase . '/conf.inc.php';
    file_put_contents($file, $content);
    return $file;
};

$legacyConf = <<<'PHP'
<?php
$phpwcms['db_host'] = 'localhost';
$phpwcms['db_table'] = 'site';
$phpwcms['db_prepend'] = '';
$phpwcms['brand_table_prefix'] = 'cmsgo';
$phpwcms['whitelabel_key'] = '';
PHP;
$confFile = $writeConf($legacyConf);
assert(persist_db_prepend($confFile, 'cmsgo') === true, 'migrate legacy brand prefix');
$conf = (string)file_get_contents($confFile);
assert(preg_match("/\\\$phpwcms\['db_prepend'\]\s*=\s*'cmsgo';/", $conf) === 1, 'db_prepend set to cmsgo');
assert(strpos($conf, 'brand_table_prefix') === false, 'legacy brand_table_prefix line removed');
assert(preg_match("/\\\$phpwcms\['whitelabel_key'\]\s*=\s*'';/", $conf) === 1, 'whitelabel_key line kept');

// 4. Namespaced legacy prefix (foo + phpwcms) persists the full prefix.
$confFile = $writeConf(str_replace("= 'cmsgo';", "= 'phpwcms';", $legacyConf));
assert(persist_db_prepend($confFile, 'foo_phpwcms') === true, 'migrate namespaced prefix');
$conf = (string)file_get_contents($confFile);
assert(strpos($conf, "\$phpwcms['db_prepend'] = 'foo_phpwcms';") !== false, 'db_prepend keeps namespace');
assert(strpos($conf, 'brand_table_prefix') === false, 'brand line removed for namespaced prefix');

// 5. Missing db_prepend line gets inserted (legacy cmsgo config).
$noPrefixConf = <<<'PHP'
<?php
$phpwcms['db_host'] = 'localhost';
$phpwcms['db_table'] = 'site';
PHP;
$confFile = $writeConf($noPrefixConf);
assert(persist_db_prepend($confFile, 'cmsgo') === true, 'insert missing db_prepend');
$conf = (string)file_get_contents($confFile);
assert(strpos($conf, "\$phpwcms['db_prepend'] = 'cmsgo';") !== false, 'db_prepend inserted');
assert(strpos($conf, "\$phpwcms['whitelabel_key'] = '';") !== false, 'whitelabel_key inserted');

// 5b. Double-quoted legacy configs are patched and cleaned too.
$doubleQuotedConf = <<<'PHP'
<?php
$phpwcms['db_host'] = "localhost";
$phpwcms['db_prepend'] = "";
$phpwcms['brand_table_prefix'] = "cmsgo";
$phpwcms['whitelabel_key'] = "";
PHP;
$confFile = $writeConf($doubleQuotedConf);
assert(persist_db_prepend($confFile, 'cmsgo') === true, 'migrate double-quoted config');
$conf = (string)file_get_contents($confFile);
assert(preg_match('/\$phpwcms\[\'db_prepend\'\]\s*=\s*"cmsgo";/', $conf) === 1, 'double-quoted db_prepend updated');
assert(strpos($conf, 'brand_table_prefix') === false, 'double-quoted brand line removed');

// 5c. Patch helper preserves quote style, escapes double-quoted values and
// ignores commented-out settings.
$patchConf = <<<'PHP'
<?php
// $phpwcms['db_prepend'] = 'commented';
$phpwcms['db_prepend'] = "";
$phpwcms['whitelabel_key'] = "";
PHP;
$patched = 0;
$patchedConf = upgrade_patch_config_setting($patchConf, 'db_prepend', 'cmsgo', $patched);
assert($patched === 1, 'patch helper counts only the real line');
assert(strpos($patchedConf, "// \$phpwcms['db_prepend'] = 'commented';") !== false, 'commented line untouched');
assert(strpos($patchedConf, '$phpwcms[\'db_prepend\'] = "cmsgo";') !== false, 'double quote preserved');

$patched = 0;
$patchedConf = upgrade_patch_config_setting($patchConf, 'whitelabel_key', 'key$value', $patched);
assert($patched === 1, 'whitelabel key patched');
assert(strpos($patchedConf, '$phpwcms[\'whitelabel_key\'] = "key\\$value";') !== false, 'double-quoted key escaped');

// Hash and block comments after the terminator are tolerated.
$hashConf = <<<'PHP'
<?php
$phpwcms['db_prepend'] = 'a'; # hash comment
PHP;
$patched = 0;
$hashPatched = upgrade_patch_config_setting($hashConf, 'db_prepend', 'cmsgo', $patched);
assert($patched === 1, 'hash comment line patched');
assert(strpos($hashPatched, "\$phpwcms['db_prepend'] = 'cmsgo'; # hash comment") !== false, 'hash comment preserved');

$blockConf = <<<'PHP'
<?php
$phpwcms['whitelabel_key'] = "k"; /* block comment */
PHP;
$patched = 0;
$blockPatched = upgrade_patch_config_setting($blockConf, 'whitelabel_key', 'key', $patched);
assert($patched === 1, 'block comment line patched');
assert(strpos($blockPatched, '$phpwcms[\'whitelabel_key\'] = "key"; /* block comment */') !== false, 'block comment preserved');

// 5d. Concatenated assignments are not partially replaced.
$concatConf = <<<'PHP'
<?php
$phpwcms['db_prepend'] = 'part' . $suffix;
PHP;
$patched = 0;
$concatConfPatched = upgrade_patch_config_setting($concatConf, 'db_prepend', 'cmsgo', $patched);
assert($patched === 0, 'concatenated assignment not matched');
assert($concatConfPatched === $concatConf, 'concatenated line unchanged');

// 5e. Multiple statements on one line are not partially replaced.
$sameLineConf = <<<'PHP'
<?php
$phpwcms['db_prepend'] = 'first'; $phpwcms['db_prepend'] = 'second';
PHP;
$patched = 0;
$sameLinePatched = upgrade_patch_config_setting($sameLineConf, 'db_prepend', 'cmsgo', $patched);
assert($patched === 0, 'multiple statements on one line not matched');
assert($sameLinePatched === $sameLineConf, 'multiple statements unchanged');

// 5f. Existence checks allow whitespace before the semicolon.
$spacedSemicolonConf = <<<'PHP'
<?php
$phpwcms['db_prepend'] = 'phpwcms' ;
PHP;
assert(insert_missing_config_setting($spacedSemicolonConf, 'db_prepend', 'cmsgo') === $spacedSemicolonConf, 'spaced semicolon treated as existing');

// 5g. Legacy line removal leaves db_prepend untouched.
$stripConf = <<<'PHP'
<?php
$phpwcms['db_prepend'] = 'phpwcms';
$phpwcms['brand_table_prefix'] = '' ;
PHP;
$stripFile = $writeConf($stripConf);
assert(remove_legacy_brand_table_prefix_from_file($stripFile) === true, 'strip legacy line');
$stripResult = (string)file_get_contents($stripFile);
assert(strpos($stripResult, 'brand_table_prefix') === false, 'legacy line removed');
assert(strpos($stripResult, "\$phpwcms['db_prepend'] = 'phpwcms';") !== false, 'db_prepend unchanged');

// Unsupported legacy line formats are reported, not silently accepted.
$oddStripConf = <<<'PHP'
<?php
$phpwcms[ 'brand_table_prefix' ] = 'cmsgo';
PHP;
$oddStripFile = $writeConf($oddStripConf);
assert(remove_legacy_brand_table_prefix_from_file($oddStripFile) === false, 'unsupported legacy format reported');

// 6. The retired key may only remain in the two migration paths:
// dbcon.inc.php (legacy config fallback) and setup/upgrade.php (config rewrite).
$root = dirname(__DIR__, 2);
$mustNotReference = [
    'include/inc_lib/whitelabel.inc.php',
    'include/config/dist.conf.inc.php',
    'setup/inc/setup.check.inc.php',
    'setup/inc/step1.inc.php',
    'setup/inc/step2.inc.php',
    'setup/inc/setup.func.inc.php',
    'setup/setup.php',
];
$files = [];
foreach ($mustNotReference as $relative) {
    $source = (string)file_get_contents($root . '/' . $relative);
    if (str_contains($source, 'brand_table_prefix')) {
        $files[] = $relative;
    }
}
assert($files === [], 'no retired brand_table_prefix references: ' . implode(', ', $files));

$dbconSource = (string)file_get_contents($root . '/include/inc_lib/dbcon.inc.php');
assert(str_contains($dbconSource, "array_key_exists('brand_table_prefix'"), 'dbcon keeps the legacy config fallback');

$upgradeSource = (string)file_get_contents($root . '/setup/upgrade.php');
assert(!str_contains($upgradeSource, 'persist_brand_table_prefix('), 'updater no longer persists brand_table_prefix');
assert(!str_contains($upgradeSource, 'derive_brand_prefix_from_detected('), 'updater no longer derives a brand prefix');
assert(!str_contains($upgradeSource, 'name="brand_table_prefix"'), 'updater UI has no brand prefix field');
assert(!str_contains($upgradeSource, "\$phpwcms['brand_table_prefix'] ="), 'updater never writes brand_table_prefix');
assert(str_contains($upgradeSource, 'remove_legacy_brand_table_prefix('), 'updater removes the legacy config line');

// Cleanup
foreach ((array)glob($tmpBase . '/*') as $file) {
    @unlink($file);
}
@rmdir($tmpBase);

echo 'All table prefix tests PASSED!' . PHP_EOL;
