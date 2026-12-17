<?php
// tests/core/test-custom-field-wysiwyg.php — run: php85 tests/core/test-custom-field-wysiwyg.php
// render=wysiwyg custom fields must get a real editor, not just a CSS class.
// The editor loader writes its assets into $BE and echoes the textarea.

$root = dirname(__DIR__, 2);

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

define('PHPWCMS_ROOT', $root);
define('LF', "\n");

function html($string, $double_encode = false) {
    return htmlspecialchars((string) $string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $double_encode);
}

function getJavaScriptSourceLink($file = '') {
    return '<script src="' . $file . '"></script>';
}

extract_fn(file_get_contents($root . '/include/inc_lib/general.inc.php'), 'wysiwyg_editor_field_id');
extract_fn(file_get_contents($root . '/include/inc_lib/custom_fields.inc.php'), 'custom_field_render_input');

$GLOBALS['phpwcms'] = array('FCK_FileBrowser' => 0);
$GLOBALS['BE'] = array();
$_SESSION = array('WYSIWYG_EDITOR' => 2, 'wcs_user_lang' => 'en');

$out = custom_field_render_input('body', array('type' => 'textarea', 'render' => 'wysiwyg'), "line 1\nline 2");
check(str_contains($out, 'tinymce.init'), 'wysiwyg field initializes the editor');
check(str_contains($out, 'name="customfield[body]"'), 'editor textarea keeps the POST name');
check(str_contains($out, 'for="customfield_body"'), 'label points at the editor textarea id');
check(str_contains($out, "line 1\nline 2"), 'editor textarea keeps line breaks');
check(isset($GLOBALS['BE']['HEADER']['tinymce.js']), 'editor language script is registered in the header');

$out = custom_field_render_input('body', array('type' => 'textarea', 'render' => 'wysiwyg'), 'x', 'customfield', 0);
check(str_contains($out, 'tinymce.init'), 'repeated wysiwyg field gets an editor');
check(str_contains($out, 'name="customfield[0][body]"'), 'repeated field keeps its POST name');
check(str_contains($out, 'for="customfield_0__body"'), 'repeated field label matches the editor id');

$out = custom_field_render_input('body', array('type' => 'textarea', 'render' => 'wysiwyg'), 'a "quoted" it\'s <b>value</b>');
check(str_contains($out, 'a &quot;quoted&quot;'), 'editor textarea escapes double quotes in the value');
check(str_contains($out, 'it&#039;s'), 'editor textarea escapes single quotes in the value');

$_SESSION['WYSIWYG_EDITOR'] = 0;
$out = custom_field_render_input('body', array('type' => 'textarea', 'render' => 'wysiwyg'), 'x');
check(!str_contains($out, 'tinymce.init'), 'editor off renders no script');
check(str_contains($out, 'class="form-control form-control-sm wysiwyg-editor '), 'editor off keeps the plain textarea');

$_SESSION['WYSIWYG_EDITOR'] = 2;
$out = custom_field_render_input('code', array('type' => 'textarea', 'render' => 'html'), '<p>x</p>');
check(str_contains($out, 'code-editor'), 'html render still uses the code editor');
check(!str_contains($out, 'tinymce.init'), 'html render does not start the wysiwyg editor');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
