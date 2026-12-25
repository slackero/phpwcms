<?php
// tests/core/test-config-compare.php — run: php85 tests/core/test-config-compare.php
// Issue #428: compare conf.inc.php with dist.conf.inc.php, add missing
// parameters, remove stale ones and toggle boolean settings safely.

$root = dirname(__DIR__, 2);
$failures = 0;

function check(bool $ok, string $message): void
{
    global $failures;
    echo ($ok ? 'OK   ' : 'FAIL ') . $message . "\n";
    if (!$ok) {
        $failures++;
    }
}

define('PHPWCMS_ROOT', $root);
require_once $root . '/include/inc_lib/config-compare.inc.php';

// --- parse: simple assignments, comments, literals
$conf = <<<'PHPCODE'
<?php
$phpwcms['db_host'] = '127.0.0.1';
$phpwcms['db_pers'] = 1; // keep connection
// site section
$phpwcms['site'] = '';
$phpwcms['enable_seolog'] = true; // seo log
$phpwcms['custom'] = 'keep';
PHPCODE;

$params = phpwcms_config_parse($conf);
check(isset($params['db_host'], $params['db_pers'], $params['site'], $params['enable_seolog'], $params['custom']), 'parse finds simple assignments');
check($params['db_pers']['literal']['type'] === 'int' && $params['db_pers']['literal']['value'] === true, 'parse detects int switch literal');
check($params['enable_seolog']['literal']['type'] === 'bool' && $params['enable_seolog']['literal']['value'] === true, 'parse detects bool literal');
check(in_array('// site section', array_map('trim', $params['site']['comments']), true), 'parse captures preceding comment block');

// --- parse: nested and multi-line assignment
$multi = "<?php\n\$phpwcms['opts'] = array(\n    'a' => 1,\n    'b' => 2\n);\n";
$multiParams = phpwcms_config_parse($multi);
check(isset($multiParams['opts']) && str_contains($multiParams['opts']['value'], "'b' => 2"), 'parse handles multi-line array assignment');

// --- sections: dist comment headers map parameters to topics
$sectionCode = <<<'PHPCODE'
<?php
// database values
$phpwcms['db_host'] = 'localhost';
$phpwcms['db_port'] = 3306;

// Email specific settings
$phpwcms['SMTP_HOST'] = 'localhost';

// White Label Branding (Requires valid signed license key)
$phpwcms['brand_name'] = '';
PHPCODE;
$sections = phpwcms_config_sections($sectionCode);
check($sections['db_host'] === 'database values' && $sections['db_port'] === 'database values', 'sections map repeated parameters to the same section');
check($sections['SMTP_HOST'] === 'Email specific settings', 'sections switch on the next header');
check(str_starts_with($sections['brand_name'], 'White Label Branding'), 'sections detect the white label section');

// --- diff
$dist = <<<'PHPCODE'
<?php
$phpwcms['db_host'] = 'localhost';
$phpwcms['db_pers'] = 0;
$phpwcms['site'] = '';
$phpwcms['enable_seolog'] = false;
// new section
$phpwcms['new_param'] = 42;
$phpwcms['new_opts'] = array(
    'x' => 1,
);
PHPCODE;
$diff = phpwcms_config_diff($params, phpwcms_config_parse($dist));
check($diff['missing'] === array('new_param', 'new_opts'), 'diff lists missing parameters in dist order');
check($diff['extra'] === array('custom'), 'diff lists extra parameters in conf order');

// --- add: anchor, comment copy, multi-line statement
$added = phpwcms_config_add($conf, $dist);
$addedParams = phpwcms_config_parse($added);
check(isset($addedParams['new_param'], $addedParams['new_opts']), 'add inserts missing parameters');
check(str_contains($added, "// new section\n\$phpwcms['new_param'] = 42;"), 'add copies the dist comment block');
check(str_contains($added, "    'x' => 1,\n);"), 'add copies multi-line assignment intact');
check(substr_count($added, '// new section') === 1, 'add does not duplicate existing comments');
check(strpos($added, "new_param") > strpos($added, "enable_seolog"), 'add anchors after the preceding parameter');
$excludedAdded = phpwcms_config_add($conf, $dist, array('new_param'));
$excludedParams = phpwcms_config_parse($excludedAdded);
check(!isset($excludedParams['new_param']) && isset($excludedParams['new_opts']), 'add skips excluded parameters');

// --- add: CRLF config keeps CRLF
$crlf = str_replace("\n", "\r\n", $conf);
$addedCrlf = phpwcms_config_add($crlf, $dist);
check(substr_count($addedCrlf, "\r\n") === substr_count($addedCrlf, "\n"), 'add keeps CRLF line endings');

// --- remove: safe and unsafe cases
$removed = phpwcms_config_remove($conf, 'custom');
check($removed !== null && !isset(phpwcms_config_parse($removed)['custom']), 'remove deletes a standalone assignment');
$shared = "<?php\n\$phpwcms['a'] = 1; \$phpwcms['b'] = 2;\n";
check(phpwcms_config_remove($shared, 'a') === null, 'remove refuses assignment sharing a line');
$conditional = "<?php\nif (true) \$phpwcms['a'] = 1;\n";
check(phpwcms_config_remove($conditional, 'a') === null, 'remove refuses controlled assignment');
$braced = "<?php\nif (true) {\n    \$phpwcms['a'] = 1;\n}\n";
check(phpwcms_config_remove($braced, 'a') === null, 'remove refuses assignment inside a braced block');
$commented = "<?php\n\$phpwcms['a'] = 1; // note\n";
$removedCommented = phpwcms_config_remove($commented, 'a');
check($removedCommented !== null && !isset(phpwcms_config_parse($removedCommented)['a']), 'remove allows trailing comment on the same line');
$ownComment = "<?php\n// own comment\n\$phpwcms['a'] = 1;\n";
$removedOwn = phpwcms_config_remove($ownComment, 'a');
check($removedOwn !== null && !str_contains($removedOwn, 'own comment'), 'remove deletes an orphaned comment block');
$sectionComment = "<?php\n// section\n\$phpwcms['a'] = 1;\n\$phpwcms['b'] = 2;\n";
$removedSection = phpwcms_config_remove($sectionComment, 'a');
check($removedSection !== null && str_contains($removedSection, '// section') && isset(phpwcms_config_parse($removedSection)['b']), 'remove keeps a comment that heads the following parameter');

// --- switches: detection, non-switch exclusion, style preservation
$swConf = <<<'PHPCODE'
<?php
$phpwcms['db_pers'] = 1;
$phpwcms['enable_seolog'] = true; // seo log
$phpwcms['quoted_flag'] = '0';
$phpwcms['cp_default'] = 0;
$phpwcms['label'] = 'abc';
$phpwcms['extra_flag'] = true;
PHPCODE;
$swDist = <<<'PHPCODE'
<?php
$phpwcms['db_pers'] = 0;
$phpwcms['enable_seolog'] = false;
$phpwcms['quoted_flag'] = '0';
$phpwcms['cp_default'] = 0;
$phpwcms['label'] = 'x';
PHPCODE;
$nonBoolSw = phpwcms_config_switches("<?php\n\$phpwcms['flag'] = 2;\n", "<?php\n\$phpwcms['flag'] = false;\n");
check(!isset($nonBoolSw['flag']), 'switches ignores non-boolean conf value for bool default');
check(phpwcms_config_group_key('rewrite_url', 'other stuff') === 'urls', 'group key splits URLs from other stuff');
check(phpwcms_config_group_key('image_library', 'other stuff') === 'images', 'group key maps image settings');
check(phpwcms_config_group_key('SMTP_AUTH', 'Email specific settings (based on phpMailer)') === 'email', 'group key keeps email section');
check(phpwcms_config_group_key('some_unknown_key', 'other stuff') === 'other', 'group key falls back to other');
$switches = phpwcms_config_switches($swConf, $swDist);
check(isset($switches['db_pers'], $switches['enable_seolog'], $switches['quoted_flag']), 'switches detects boolean and 0/1 settings');
check(!isset($switches['cp_default'], $switches['label'], $switches['extra_flag']), 'switches excludes non-switch parameters');
check($switches['enable_seolog']['enabled'] === true && $switches['enable_seolog']['info'] === 'seo log', 'switches reports state and trailing comment');
$GLOBALS['BL'] = array('be_config_hint_foo_bar' => 'Deutscher Hinweis');
check(phpwcms_config_hint('foo.bar', 'English hint') === 'Deutscher Hinweis', 'hint lookup uses translated backend key');
check(phpwcms_config_hint('unknown_key', 'English hint') === 'English hint', 'hint lookup falls back to conf comment');
check(phpwcms_config_hint('legacy_key', "Legacy \xFF hint") === "Legacy \xFF hint", 'hint fallback keeps invalid UTF-8 comments intact');
unset($GLOBALS['BL']);
$GLOBALS['BL'] = array('be_config_hint_smtp_host' => 'Uebersetzter Hinweis');
$customHintConf = "<?php\n\$phpwcms['SMTP_HOST'] = 'localhost'; // my custom note\n";
$customHintDist = "<?php\n\$phpwcms['SMTP_HOST'] = 'localhost'; // SMTP server (host/IP)\n";
$customInputs = phpwcms_config_inputs($customHintConf, $customHintDist);
check($customInputs['SMTP_HOST']['info'] === 'my custom note', 'custom conf comment wins over hint catalog');
$defaultInputs = phpwcms_config_inputs($customHintDist, $customHintDist);
check($defaultInputs['SMTP_HOST']['info'] === 'Uebersetzter Hinweis', 'catalog hint replaces shipped comment');
unset($GLOBALS['BL']);
$toggled = phpwcms_config_set_switches($swConf, array('enable_seolog', 'quoted_flag'), $swDist);
$toggledParams = phpwcms_config_parse($toggled);
check($toggledParams['db_pers']['value'] === '0', 'set_switches keeps numeric style');
check($toggledParams['enable_seolog']['value'] === 'true', 'set_switches keeps bool style');
check($toggledParams['quoted_flag']['value'] === "'1'", 'set_switches keeps quoted style');
check($toggledParams['extra_flag']['value'] === 'true', 'set_switches leaves parameters outside the dist file untouched');
$excludedToggle = phpwcms_config_set_switches($swConf, array('enable_seolog'), $swDist, array('db_pers'));
check(phpwcms_config_parse($excludedToggle)['db_pers']['value'] === '1', 'set_switches leaves excluded switch untouched');

// --- inputs: editable scalar values, string escapes, validation
$inConf = <<<'PHPCODE'
<?php
$phpwcms['site'] = 'https://example.com';
$phpwcms['quote'] = 'it\'s ok';
$phpwcms['path'] = "a\\b";
$phpwcms['width'] = 978;
$phpwcms['ratio'] = 1.5;
$phpwcms['cache_timeout'] = 0;
$phpwcms['db_pers'] = 1;
$phpwcms['opts'] = array(
    'a' => 1,
);
PHPCODE;
$inDist = <<<'PHPCODE'
<?php
$phpwcms['site'] = '';
$phpwcms['quote'] = '';
$phpwcms['path'] = '';
$phpwcms['width'] = 978;
$phpwcms['ratio'] = 1.0;
$phpwcms['cache_timeout'] = 0;
$phpwcms['db_pers'] = 0;
$phpwcms['opts'] = array();
PHPCODE;
$inputs = phpwcms_config_inputs($inConf, $inDist);
check(isset($inputs['site'], $inputs['quote'], $inputs['path'], $inputs['width'], $inputs['ratio'], $inputs['cache_timeout']), 'inputs lists scalar values');
check(!isset($inputs['db_pers'], $inputs['opts']), 'inputs excludes switches and arrays');
check($inputs['quote']['value'] === "it's ok", 'inputs decodes single-quoted escapes');
check($inputs['path']['value'] === 'a\\b', 'inputs decodes double-quoted escapes');
check($inputs['ratio']['type'] === 'float' && $inputs['cache_timeout']['type'] === 'int', 'inputs reports scalar types');
$optionConf = "<?php\n\$phpwcms['SMTP_MAILER'] = 'mail';\n\$phpwcms['wysiwyg_editor'] = 2;\n\$phpwcms['image_library'] = 'GD2';\n";
$optionDist = "<?php\n\$phpwcms['SMTP_MAILER'] = 'mail';\n\$phpwcms['wysiwyg_editor'] = 2;\n\$phpwcms['image_library'] = 'GD2';\n";
$optionInputs = phpwcms_config_inputs($optionConf, $optionDist);
check(isset($optionInputs['SMTP_MAILER']['options']['smtp']), 'inputs exposes select options for enumerated strings');
check(isset($optionInputs['wysiwyg_editor']['options'][1]), 'inputs exposes select options for enumerated ints');
check($optionInputs['image_library']['options'] !== array() && !isset($optionInputs['SMTP_MAILER']['options']['invalid']), 'inputs keeps option lists exact');
$tzConf = "<?php\n\$phpwcms['php_timezone'] = 'Europe/Berlin';\n";
$tzDist = "<?php\n\$phpwcms['php_timezone'] = '';\n";
$tzInputs = phpwcms_config_inputs($tzConf, $tzDist);
check(isset($tzInputs['php_timezone']['options']['Europe']['Europe/Berlin']) && isset($tzInputs['php_timezone']['options']['']), 'php_timezone renders as grouped timezone select');
check(isset(phpwcms_config_option_values($tzInputs['php_timezone']['options'])['Europe/Berlin']), 'option flatten helper reads optgroups');
$selectConf = "<?php\n\$phpwcms['lazy_loading'] = 'lazy';\n\$phpwcms['parse_html_mode'] = 'before';\n";
$selectDist = "<?php\n\$phpwcms['lazy_loading'] = 'lazy';\n\$phpwcms['parse_html_mode'] = 'before';\n";
$selectInputs = phpwcms_config_inputs($selectConf, $selectDist);
check(isset($selectInputs['lazy_loading']['options']['eager']) && isset($selectInputs['parse_html_mode']['options']['before+after']), 'lazy_loading and parse_html_mode render as selects');
$mixedConf = "<?php\n\$phpwcms['be_lang_parse'] = false;\n\$phpwcms['parse_html_mode'] = null;\n";
$mixedInputs = phpwcms_config_inputs($mixedConf, $mixedConf);
check(isset($mixedInputs['be_lang_parse'], $mixedInputs['parse_html_mode']), 'mixed bool/null option settings are editable');
check($mixedInputs['be_lang_parse']['value'] === 'false' && $mixedInputs['parse_html_mode']['value'] === 'null', 'mixed literals display as option values');
$mixedEdited = phpwcms_config_set_inputs($mixedConf, array('be_lang_parse' => 'BBCode', 'parse_html_mode' => 'before+after'), $mixedConf);
$mixedParams = phpwcms_config_parse($mixedEdited);
check($mixedParams['be_lang_parse']['value'] === "'BBCode'" && $mixedParams['parse_html_mode']['value'] === "'before+after'", 'set_inputs quotes mixed string options');
$mixedBack = phpwcms_config_set_inputs($mixedEdited, array('be_lang_parse' => 'false', 'parse_html_mode' => 'null'), $mixedConf);
$mixedBackParams = phpwcms_config_parse($mixedBack);
check($mixedBackParams['be_lang_parse']['value'] === 'false' && $mixedBackParams['parse_html_mode']['value'] === 'null', 'set_inputs writes bare bool/null literals');
$tzEdited = phpwcms_config_set_inputs($tzConf, array('php_timezone' => 'UTC'), $tzDist);
check(phpwcms_config_parse($tzEdited)['php_timezone']['value'] === "'UTC'", 'set_inputs writes selected timezone');
$threw = false;
try {
    phpwcms_config_set_inputs($tzConf, array('php_timezone' => 'Invalid/Zone'), $tzDist);
} catch (InvalidArgumentException $e) {
    $threw = $e->getMessage() === 'php_timezone';
}
check($threw, 'set_inputs rejects unknown timezone');
$optionEdited = phpwcms_config_set_inputs($optionConf, array('SMTP_MAILER' => 'smtp', 'wysiwyg_editor' => '1'), $optionDist);
$optionParams = phpwcms_config_parse($optionEdited);
check($optionParams['SMTP_MAILER']['value'] === "'smtp'" && $optionParams['wysiwyg_editor']['value'] === '1', 'set_inputs writes selected options');
$threw = false;
try {
    phpwcms_config_set_inputs($optionConf, array('SMTP_MAILER' => 'invalid'), $optionDist);
} catch (InvalidArgumentException $e) {
    $threw = $e->getMessage() === 'SMTP_MAILER';
}
check($threw, 'set_inputs rejects value outside the option list');
$edited = phpwcms_config_set_inputs($inConf, array(
    'site' => 'https://new.example',
    'quote' => "it's fine",
    'path' => 'c\\d',
    'width' => '1024',
    'ratio' => '2.5',
    'cache_timeout' => '60',
), $inDist);
$editedParams = phpwcms_config_parse($edited);
check($editedParams['site']['value'] === "'https://new.example'", 'set_inputs keeps single-quoted string');
check($editedParams['quote']['value'] === "'it\\'s fine'", 'set_inputs escapes single quote');
check($editedParams['path']['value'] === '"c\\\\d"', 'set_inputs escapes double-quoted backslash');
check($editedParams['width']['value'] === '1024' && $editedParams['ratio']['value'] === '2.5', 'set_inputs writes numbers');
check($editedParams['cache_timeout']['value'] === '60', 'set_inputs edits non-switch numeric field');
$unchanged = phpwcms_config_set_inputs($inConf, array('site' => 'https://example.com'), $inDist);
check($unchanged === $inConf, 'set_inputs keeps unchanged values untouched');
$threw = false;
try {
    phpwcms_config_set_inputs($inConf, array('width' => 'abc'), $inDist);
} catch (InvalidArgumentException $e) {
    $threw = $e->getMessage() === 'width';
}
check($threw, 'set_inputs rejects invalid numeric value');
$threw = false;
try {
    phpwcms_config_set_inputs($inConf, array('site' => "bad\nline"), $inDist);
} catch (InvalidArgumentException $e) {
    $threw = $e->getMessage() === 'site';
}
check($threw, 'set_inputs rejects newline in string');

// --- protected db/admin keys, sensitive secrets, white label keys
$protoConf = <<<'PHPCODE'
<?php
// database values
$phpwcms['db_host'] = 'localhost';
$phpwcms['db_pass'] = 'secret';
// site values
$phpwcms['site'] = '';
$phpwcms['admin_pass'] = 'hash';
$phpwcms['SMTP_PASS'] = 'mailpass';
// White Label Branding (Requires signed license)
$phpwcms['brand_name'] = '';
PHPCODE;
$protoDist = <<<'PHPCODE'
<?php
// database values
$phpwcms['db_host'] = 'localhost';
$phpwcms['db_pass'] = '';
// site values
$phpwcms['site'] = '';
$phpwcms['admin_pass'] = '';
$phpwcms['SMTP_PASS'] = '';
// White Label Branding (Requires signed license)
$phpwcms['brand_name'] = '';
PHPCODE;
$protected = phpwcms_config_protected_keys($protoDist);
check(in_array('db_host', $protected, true) && in_array('db_pass', $protected, true), 'protected keys include database parameters');
check(in_array('admin_pass', $protected, true) && in_array('admin_user', $protected, true), 'protected keys include admin credentials');
check(phpwcms_config_white_label_keys($protoDist) === array('brand_name'), 'white label keys follow the section header');
$noHeaderDist = "<?php\n\$phpwcms['db_host'] = '';\n\$phpwcms['brand_name'] = '';\n\$phpwcms['whitelabel_key'] = '';\n";
check(in_array('db_host', phpwcms_config_protected_keys($noHeaderDist), true), 'protected keys fall back to db_ prefix without section header');
$noHeaderWhite = phpwcms_config_white_label_keys($noHeaderDist);
check(in_array('brand_name', $noHeaderWhite, true) && in_array('whitelabel_key', $noHeaderWhite, true), 'white label keys fall back to brand_/whitelabel_key names');
check(phpwcms_config_is_protected_key('db_legacy') && phpwcms_config_is_white_label_key('brand_extra'), 'name helpers protect conf-side extra keys');
$wlConfExtra = "<?php\n\$phpwcms['db_host'] = 'localhost';\n\$phpwcms['brand_name'] = '';\n\$phpwcms['whitelabel_key'] = '';\n\$phpwcms['brand_extra'] = '';\n\$phpwcms['db_legacy'] = '';\n";
$excludedInactive = phpwcms_config_excluded_keys($wlConfExtra, $protoDist, false);
check(in_array('brand_name', $excludedInactive, true) && in_array('brand_extra', $excludedInactive, true), 'excluded keys hide white label keys while license inactive');
check(!in_array('whitelabel_key', $excludedInactive, true), 'excluded keys keep the license key editable');
check(in_array('db_legacy', $excludedInactive, true) && in_array('admin_pass', $excludedInactive, true), 'excluded keys always protect db and admin keys');
$excludedActive = phpwcms_config_excluded_keys($wlConfExtra, $protoDist, true);
check(!in_array('brand_name', $excludedActive, true) && !in_array('brand_extra', $excludedActive, true), 'excluded keys allow white label keys with active license');
$protoInputs = phpwcms_config_inputs($protoConf, $protoDist);
check(!isset($protoInputs['db_host'], $protoInputs['db_pass'], $protoInputs['admin_pass']), 'protected keys are excluded from inputs');
check(!empty($protoInputs['SMTP_PASS']['sensitive']), 'inputs flags sensitive secrets');
check(!phpwcms_config_is_sensitive('token_limit') && !phpwcms_config_is_sensitive('max_tokens'), 'sensitivity check ignores non-secret names');
check(phpwcms_config_is_sensitive('SMTP_REFRESH_TOKEN') && phpwcms_config_is_sensitive('form_token_key'), 'sensitivity check covers token secrets');
check(phpwcms_config_is_sensitive('whitelabel_key'), 'sensitivity check covers the white label license key');
$protoEdited = phpwcms_config_set_inputs($protoConf, array('SMTP_PASS' => ''), $protoDist);
check($protoEdited === $protoConf, 'set_inputs keeps sensitive value when submitted blank');
$protoEdited = phpwcms_config_set_inputs($protoConf, array('SMTP_PASS' => 'newpass'), $protoDist);
check(phpwcms_config_parse($protoEdited)['SMTP_PASS']['value'] === "'newpass'", 'set_inputs replaces sensitive value when submitted');
$wlConf = "<?php\n\$phpwcms['whitelabel_key'] = 'abc';\n";
$wlDist = "<?php\n\$phpwcms['whitelabel_key'] = '';\n";
$wlKept = phpwcms_config_set_inputs($wlConf, array('whitelabel_key' => ''), $wlDist);
check($wlKept === $wlConf, 'set_inputs keeps sensitive license key on blank submit');
$wlCleared = phpwcms_config_set_inputs($wlConf, array('whitelabel_key' => ''), $wlDist, array('whitelabel_key'));
check(phpwcms_config_parse($wlCleared)['whitelabel_key']['value'] === "''", 'set_inputs clears the white label license key when forced');

// --- usage scan: only code dirs, skips config and vendor
$usageRoot = rtrim(sys_get_temp_dir(), '/') . '/phpwcms-config-usage-' . getmypid();
$dirs = array(
    $usageRoot . '/include/config',
    $usageRoot . '/include/inc_lib',
    $usageRoot . '/include/vendor',
    $usageRoot . '/template',
);
foreach ($dirs as $dir) {
    mkdir($dir, 0775, true);
}
file_put_contents($usageRoot . '/include/config/conf.inc.php', "<?php \$phpwcms['my_param'] = 1;\n");
file_put_contents($usageRoot . '/include/inc_lib/use.php', "<?php \$x = \$phpwcms['my_param'];\n");
file_put_contents($usageRoot . '/include/vendor/v.php', "<?php \$x = \$phpwcms['my_param'];\n");
file_put_contents($usageRoot . '/template/t.php', "<?php echo \$phpwcms['my_param'];\n");
file_put_contents($usageRoot . '/template/dotted.php', "<?php echo \$phpwcms['session.cookie_samesite'];\n");
$usage = phpwcms_config_usage($usageRoot, array('my_param', 'unused_param'));
check($usage['my_param']['total'] === 2, 'usage scan counts only code files');
check($usage['my_param']['files'] === array('include/inc_lib/use.php', 'template/t.php'), 'usage scan reports code files');
check($usage['unused_param']['total'] === 0, 'usage scan reports unused parameter');
$dottedUsage = phpwcms_config_usage($usageRoot, array('session.cookie_samesite'));
check($dottedUsage['session.cookie_samesite']['total'] === 1, 'usage scan finds literal dotted parameter keys');
check(phpwcms_config_usage($usageRoot . '/missing', array('my_param')) === null, 'usage scan returns null without scan root');
array_map('unlink', glob($usageRoot . '/*/*/*.php') ?: array());
array_map('unlink', glob($usageRoot . '/*/*.php') ?: array());
@rmdir($usageRoot . '/include/config');
@rmdir($usageRoot . '/include/inc_lib');
@rmdir($usageRoot . '/include/vendor');
@rmdir($usageRoot . '/template');
@rmdir($usageRoot . '/include');
@rmdir($usageRoot);

// --- save: syntax check, backup requirement, atomic replace
$saveRoot = rtrim(sys_get_temp_dir(), '/') . '/phpwcms-config-save-' . getmypid();
mkdir($saveRoot . '/backup', 0775, true);
define('PHPWCMS_BACKUP', $saveRoot . '/backup/');
$confFile = $saveRoot . '/conf.inc.php';
file_put_contents($confFile, $conf);

$threw = false;
try {
    phpwcms_config_save($confFile, $conf, "<?php\n\$phpwcms['broken'] = ;\n");
} catch (RuntimeException $e) {
    $threw = true;
}
check($threw, 'save rejects syntax error');
check(file_get_contents($confFile) === $conf, 'save leaves file unchanged on syntax error');

$threw = false;
rmdir($saveRoot . '/backup');
try {
    phpwcms_config_save($confFile, $conf, $added);
} catch (RuntimeException $e) {
    $threw = true;
}
check($threw, 'save fails when backup directory is missing');
check(file_get_contents($confFile) === $conf, 'save leaves file unchanged without backup directory');
mkdir($saveRoot . '/backup', 0775, true);

$backup = phpwcms_config_save($confFile, $conf, $added);
check(is_file($backup) && file_get_contents($backup) === $conf, 'save writes backup with previous content');
check(file_get_contents($confFile) === $added, 'save writes new configuration');
for ($i = 0; $i < 25; $i++) {
    file_put_contents($saveRoot . '/backup/conf.inc-20000101-000000-' . sprintf('%04d', $i) . '.bak', 'old');
}
$backup2 = phpwcms_config_save($confFile, $added, $conf);
check(is_file($backup2) && count(glob($saveRoot . '/backup/conf.inc-*.bak') ?: array()) <= 20, 'save prunes old backups to 20');
array_map('unlink', glob($saveRoot . '/backup/*') ?: array());
@rmdir($saveRoot . '/backup');
@unlink($confFile);
@rmdir($saveRoot);

// --- switch guard: only a complete values form may toggle switches
$tmpl = (string)file_get_contents($root . '/include/inc_tmpl/admin.configcompare.tmpl.php');
check(str_contains($tmpl, 'name="cc_switches_submitted" value="1"'), 'values form sends the switch-submitted marker');
check(preg_match('/if \(\(\$_POST\[\'cc_switches_submitted\'\] \?\? \'\'\) === \'1\'\)\s*\{/', $tmpl) === 1, 'switch update requires the switch-submitted marker');
check(str_contains($tmpl, 'phpwcms_config_set_switches('), 'values form applies the switch list');

if ($failures > 0) {
    fwrite(STDERR, $failures . ' check(s) failed.' . PHP_EOL);
    exit(1);
}
echo 'OK' . PHP_EOL;
