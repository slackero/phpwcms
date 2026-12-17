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
check(str_contains($out, 'class="form-control form-control-sm wysiwyg-editor"'), 'editor off keeps the plain textarea');

$_SESSION['WYSIWYG_EDITOR'] = 2;
$out = custom_field_render_input('code', array('type' => 'textarea', 'render' => 'html'), '<p>x</p>');
check(str_contains($out, 'code-editor'), 'html render still uses the code editor');
check(!str_contains($out, 'tinymce.init'), 'html render does not start the wysiwyg editor');

// a field class replaces the built-in class; attributes are emitted verbatim
$out = custom_field_render_input('note', array('type' => 'textarea', 'class' => 'my-field'), 'x');
check(str_contains($out, 'class="my-field"'), 'field class replaces the textarea default class');
check(!str_contains($out, 'form-control form-control-sm my-field'), 'built-in class is not appended to the field class');

$out = custom_field_render_input('note', array('type' => 'textarea', 'attributes' => 'data-x="1"'), 'x');
check(str_contains($out, 'data-x="1"'), 'field attributes are emitted');
check(str_contains($out, 'class="form-control form-control-sm"'), 'default class stays when no field class is set');

$out = custom_field_render_input('flag', array('type' => 'bool', 'class' => 'form-check-input my-switch', 'attributes' => 'role="switch"'), 1);
check(str_contains($out, 'class="form-check-input my-switch"'), 'bool field class is used');
check(str_contains($out, 'role="switch"'), 'bool field attributes are emitted');

$out = custom_field_render_input('mode', array('type' => 'select', 'attributes' => 'data-y="2"'), 'a');
check(str_contains($out, 'data-y="2"'), 'select field attributes are emitted');

$out = custom_field_render_input('note', array('type' => 'textarea', 'render' => 'wysiwyg', 'class' => 'my-field', 'attributes' => 'data-z="3"'), 'x');
check(str_contains($out, 'class="my-field"'), 'editor textarea uses the field class');
check(str_contains($out, 'data-z="3"'), 'editor textarea receives the field attributes');

$out = custom_field_render_input('flag', array('type' => 'bool', 'class' => 'form-check-input', 'wrapper_class' => 'form-check form-switch', 'label_class' => 'form-check-label form-switch-label', 'attributes' => 'role="switch"'), 0);
check(str_contains($out, 'class="form-check form-switch"'), 'bool wrapper class is configurable');
check(str_contains($out, 'class="form-check-label form-switch-label"'), 'bool label class is configurable');

$out = custom_field_render_input('num', array('type' => 'int', 'class' => 'num-field', 'attributes' => 'data-n="1"'), 5);
check(str_contains($out, 'class="num-field"') && str_contains($out, 'data-n="1"'), 'number field class and attributes are used');

$out = custom_field_render_input('day', array('type' => 'date', 'class' => 'day-field'), '2026-01-01');
check(str_contains($out, 'class="day-field"'), 'date field class replaces the default');

$out = custom_field_render_input('tone', array('type' => 'color', 'class' => 'tone-field'), '#ffffff');
check(str_contains($out, 'class="tone-field"'), 'color input class replaces the default');

$out = custom_field_render_input('doc', array('type' => 'file', 'class' => 'doc-field', 'attributes' => 'data-f="1"'), '');
check(str_contains($out, 'class="doc-field"') && str_contains($out, 'data-f="1"'), 'file input class and attributes are used');

$out = custom_field_render_input('pic', array('type' => 'image', 'class' => 'pic-field'), '');
check(str_contains($out, 'class="pic-field"'), 'image input class replaces the default');

$out = custom_field_render_input('name', array('type' => 'str', 'class' => 0), '');
check(str_contains($out, 'class="form-control form-control-sm"'), 'non-string class is ignored');

// loader fallback textarea (editor off) keeps class and attributes
$_SESSION['WYSIWYG_EDITOR'] = 0;
$wysiwyg_editor = array('value' => 'x', 'field' => 'note', 'class' => 'my-field', 'attributes' => 'data-q="4"');
ob_start();
include $root . '/include/inc_lib/wysiwyg.editor.inc.php';
$out = ob_get_clean();
check(str_contains($out, 'class="my-field"'), 'fallback editor textarea uses the field class');
check(str_contains($out, 'data-q="4"'), 'fallback editor textarea receives the field attributes');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
