<?php
// tests/core/test-wysiwyg-default.php — run: php85 tests/core/test-wysiwyg-default.php
// A stored usr_wysiwyg of 0 means "use $phpwcms['wysiwyg_editor']",
// -1 explicitly disables the editor, 1/2 select an editor directly.

$root = dirname(__DIR__, 2);
$lib = file_get_contents($root . '/include/inc_lib/default.inc.php');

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

extract_fn($lib, 'phpwcms_resolve_wysiwyg_editor');

$GLOBALS['phpwcms']['wysiwyg_editor'] = 1;
check(phpwcms_resolve_wysiwyg_editor(-1) === 0, 'explicit off stays off');
check(phpwcms_resolve_wysiwyg_editor(0) === 1, 'stored 0 inherits the CKEditor default');
check(phpwcms_resolve_wysiwyg_editor(1) === 1, 'CKEditor choice is kept');
check(phpwcms_resolve_wysiwyg_editor(2) === 2, 'TinyMCE choice is kept');
check(phpwcms_resolve_wysiwyg_editor(99) === 1, 'unknown value falls back to the configured default');

$GLOBALS['phpwcms']['wysiwyg_editor'] = 2;
check(phpwcms_resolve_wysiwyg_editor(0) === 2, 'stored 0 inherits the TinyMCE default');

unset($GLOBALS['phpwcms']['wysiwyg_editor']);
check(phpwcms_resolve_wysiwyg_editor(0) === 2, 'missing config key falls back to TinyMCE');

$GLOBALS['phpwcms']['wysiwyg_editor'] = 3;
check(phpwcms_resolve_wysiwyg_editor(0) === 2, 'invalid config value falls back to TinyMCE');

$GLOBALS['phpwcms']['wysiwyg_editor'] = null;
check(phpwcms_resolve_wysiwyg_editor(0) === 0, 'null config value keeps the editor off');

$GLOBALS['phpwcms'] = 'broken';
check(phpwcms_resolve_wysiwyg_editor(0) === 2, 'scalar config falls back to TinyMCE');
$GLOBALS['phpwcms'] = array();

$GLOBALS['phpwcms']['wysiwyg_editor'] = 0;
check(phpwcms_resolve_wysiwyg_editor(0) === 0, 'stored 0 stays off when the configured default is none');
check(phpwcms_resolve_wysiwyg_editor(-1) === 0, 'explicit off stays off when the configured default is none');

$login = file_get_contents($root . '/login.php');
check(str_contains($login, 'WYSIWYG_EDITOR_CHOICE'), 'login stores the raw choice separately from the resolved editor');
check(str_contains($login, 'phpwcms_resolve_wysiwyg_editor('), 'login resolves the editor through the shared helper');
check((bool)preg_match("/\\\$phpwcms\['wysiwyg_editor'\]\s*=\s*phpwcms_resolve_wysiwyg_editor\(/", $login), 'login normalizes the config editor through the shared helper');

$profile_template = file_get_contents($root . '/include/inc_tmpl/profile.account.tmpl.php');
check(str_contains($profile_template, 'value="-1"'), 'profile offers an explicit inactive choice');
check(str_contains($profile_template, 'value="0"'), 'profile offers the configured default');

$profile_update = file_get_contents($root . '/include/inc_lib/profile.updateaccount.inc.php');
check(str_contains($profile_update, '$user_var = $existing_user_vars;'), 'profile save preserves unrelated user variables');

$setup_writer = file_get_contents($root . '/setup/inc/setup.func.inc.php');
check((bool)preg_match("/wysiwyg_editor'\]\s*=\s*2;/", $setup_writer), 'setup writes the TinyMCE default into a fresh conf.inc.php');

$dist_config = file_get_contents($root . '/include/config/dist.conf.inc.php');
check((bool)preg_match("/wysiwyg_editor'\]\s*=\s*2;/", $dist_config), 'dist config keeps the TinyMCE default');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
