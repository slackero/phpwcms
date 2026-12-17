<?php
// tests/core/test-form-element-markup.php — run: php85 tests/core/test-form-element-markup.php
// Per-type form element class/attribute config; field class always wins.

$root = dirname(__DIR__, 2);
$source = file_get_contents($root . '/include/inc_front/content/cnt_functions/cnt23.func.inc.php');

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

function html($string, $double_encode = false) {
    return htmlspecialchars((string) $string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $double_encode);
}

extract_fn($source, 'get_form_element_markup');
extract_fn($source, 'get_form_element_class');
extract_fn($source, 'get_form_element_class_attr');
extract_fn($source, 'get_form_element_attributes');

unset($GLOBALS['template_default']);

check(get_form_element_class_attr('input') === '', 'input has no default class');
check(get_form_element_class_attr('textarea') === '', 'textarea has no default class');
check(get_form_element_class_attr('select') === ' class="form-control form-select"', 'select keeps its default class');
check(get_form_element_class_attr('list') === ' class="form-select"', 'list keeps its default class');
check(get_form_element_class_attr('submit') === '', 'submit has no default class');
check(get_form_element_class_attr('input', 'my-field') === ' class="my-field"', 'field class wins over the default');
check(get_form_element_class_attr('input', 'x" onmouseover="y') === ' class="x&quot; onmouseover=&quot;y"', 'class attribute is escaped, no breakout');
check(get_form_element_attributes('input') === '', 'no attributes by default');

$GLOBALS['template_default']['settings']['form_field_markup']['input'] = array(
    'class' => 'form-control',
    'attributes' => 'autocomplete="off"',
);
check(get_form_element_class_attr('input') === ' class="form-control"', 'configured default class is used');
check(get_form_element_class_attr('input', 'custom') === ' class="custom"', 'field class still wins');
check(get_form_element_attributes('input') === ' autocomplete="off"', 'configured attributes are emitted');

$GLOBALS['template_default']['settings']['form_field_markup']['select'] = array('class' => '');
check(get_form_element_class_attr('select') === '', 'an explicit empty class disables the built-in default');

$GLOBALS['template_default']['settings']['form_field_markup']['select'] = array('class' => array('x'), 'attributes' => array('y'));
check(get_form_element_class_attr('select') === '', 'array config values are ignored');
check(get_form_element_attributes('select') === '', 'array attributes are ignored');

$GLOBALS['template_default']['settings']['form_field_markup']['submit'] = array('class' => 'btn btn-primary');
check(get_form_element_class_attr('submit') === ' class="btn btn-primary"', 'submit button class is configurable');
check(get_form_element_class('submit') === 'btn btn-primary', 'raw class is available for forced prefixes');

$GLOBALS['template_default']['settings']['form_field_markup'] = 'broken';
check(get_form_element_class_attr('select') === ' class="form-control form-select"', 'broken config falls back to defaults');


if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
