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
extract_fn($source, 'get_form_field_class_tokens');
extract_fn($source, 'get_form_field_aria_attrs');

unset($GLOBALS['template_default']);

check(get_form_element_class_attr('input') === '', 'input has no default class');
check(get_form_element_class_attr('textarea') === '', 'textarea has no default class');
check(get_form_element_class_attr('select') === '', 'select has no framework default class');
check(get_form_element_class_attr('list') === '', 'list has no framework default class');
check(get_form_element_class_attr('submit') === '', 'submit has no default class');
check(get_form_element_class_attr('field_label') === ' class="form-label"', 'field_label keeps semantic default');
check(get_form_element_class_attr('field_wrapper') === ' class="form-field"', 'field_wrapper keeps semantic default');
check(get_form_element_class_attr('field_error') === ' class="form-error"', 'field_error keeps semantic default');
check(get_form_element_class_attr('field_success') === ' class="form-success"', 'field_success keeps semantic default');
check(get_form_element_class_attr('input', 'my-field') === ' class="my-field"', 'field class wins over the default');
check(get_form_element_class_attr('input', 'x" onmouseover="y') === ' class="x&quot; onmouseover=&quot;y"', 'class attribute is escaped, no breakout');
check(get_form_element_attributes('input') === '', 'no attributes by default');

$GLOBALS['template_default']['settings']['form_field_markup']['input'] = array(
    'class' => 'form-control',
    'attributes' => 'autocomplete="off"',
);
check(get_form_element_class_attr('input') === ' class="form-control"', 'configured default class is used');
check(get_form_element_class_attr('input', 'custom') === ' class="custom"', 'field class still wins');
check(get_form_element_class_attr('input', '', 'error') === ' class="form-control error"', 'error class keeps configured default class');
check(get_form_element_class_attr('input', 'custom', 'error') === ' class="custom error"', 'error class appends to custom field class');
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
check(get_form_element_class_attr('select') === '', 'broken config falls back to empty select default');
check(get_form_element_class_attr('field_label') === ' class="form-label"', 'broken config falls back to semantic field_label default');

check(get_form_field_class_tokens('col-md-6 my"class') === 'ftc-col-md-6 ftc-my&quot;class', 'every field class token is prefixed and escaped');
check(get_form_field_aria_attrs(true, true, 'email-error', 'email-hint') === ' required="required" aria-required="true" aria-invalid="true" aria-describedby="email-hint email-error"', 'aria helper emits required, invalid, and describedby');
check(get_form_field_aria_attrs(false, false) === '', 'aria helper emits nothing when optional and valid');

$articleSource = (string)file_get_contents($root . '/include/inc_front/content/cnt23.article.inc.php');
check(
    (bool)preg_match('/\$form_error = "<tr>";.*?field_error_class_cfg.*?\$form_error \.= implode\("<br \/>", \$summary_errors\)/s', $articleSource),
    'table error summary combines configured field_error class'
);


if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
