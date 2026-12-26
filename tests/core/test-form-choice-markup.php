<?php
// tests/core/test-form-choice-markup.php — run: php85 tests/core/test-form-choice-markup.php
// Checkbox/radio markup defaults and per-template overrides.

$root = dirname(__DIR__, 2);
$source = file_get_contents($root . '/include/inc_front/content/cnt_functions/cnt23.func.inc.php');

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

function html($string, $double_encode = false) {
    return htmlspecialchars((string) $string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $double_encode);
}

extract_fn($source, 'get_form_choice_markup');
extract_fn($source, 'get_form_choice_wrapper_class');
extract_fn($source, 'get_form_choice_input_markup');
extract_fn($source, 'get_form_choice_label_markup');
extract_fn($source, 'render_form_choice_item');

unset($GLOBALS['template_default']);

check(get_form_choice_markup('checkbox', 0)['wrapper'] === 'form-checkbox', 'plain checkbox wrapper default');
check(get_form_choice_markup('radio', 0)['wrapper'] === 'form-radiobutton', 'plain radio wrapper default');
check(get_form_choice_markup('checkbox', 0)['label_inline'] === 'checkbox-inline', 'plain checkbox inline label default');
check(get_form_choice_markup('radio', 0)['label_inline'] === 'radio-inline', 'plain radio inline label default');
check(get_form_choice_markup('checkbox', 4)['wrapper'] === 'form-check', 'bootstrap checkbox wrapper default');
check(get_form_choice_markup('checkbox', 4)['input'] === 'form-check-input', 'bootstrap input class default');
check(get_form_choice_markup('radio', 4)['label'] === 'form-check-label', 'bootstrap radio label default');

$GLOBALS['template_default']['settings']['form_field_markup']['checkbox_bs'] = array(
    'wrapper' => 'form-check form-switch',
    'input_attributes' => 'role="switch"',
);
$markup = get_form_choice_markup('checkbox', 4);
check($markup['wrapper'] === 'form-check form-switch', 'override replaces the wrapper');
check($markup['input_attributes'] === 'role="switch"', 'override adds input attributes');
check($markup['input'] === 'form-check-input', 'unset keys keep their default');
check(get_form_choice_input_markup($markup) === ' class="form-check-input" role="switch" ', 'input markup emits class and attributes');
check(get_form_choice_markup('radio', 4)['wrapper'] === 'form-check', 'radio is not affected by the checkbox override');

$GLOBALS['template_default']['settings']['form_field_markup'] = 'broken';
check(get_form_choice_markup('checkbox', 0)['wrapper'] === 'form-checkbox', 'broken config falls back to defaults');

$GLOBALS['template_default']['settings']['form_field_markup'] = array(
    'radio' => array('wrapper' => array('x'), 'label' => 'custom'),
);
$markup = get_form_choice_markup('radio', 0);
check($markup['wrapper'] === 'form-radiobutton', 'array markup values fall back to the default');
check($markup['label'] === 'custom', 'scalar markup values still apply');

unset($GLOBALS['template_default']);
check(get_form_choice_input_markup(get_form_choice_markup('checkbox', 0)) === '', 'plain checkbox emits no input attributes');
check(get_form_choice_label_markup(array('label' => 'form-check-label')) === ' class="form-check-label"', 'label markup emits its class');
check(get_form_choice_label_markup(array('label_inline' => 'checkbox-inline'), true) === ' class="checkbox-inline"', 'inline label markup uses the inline class');
check(get_form_choice_label_markup(array('label' => 'x', 'label_attributes' => 'data-x="1"')) === ' class="x" data-x="1"', 'label markup appends attributes');
check(get_form_choice_wrapper_class(array('wrapper' => 'form-check', 'wrapper_inline' => 'form-check-inline'), 'error', true) === 'form-check form-check-inline error', 'inline wrapper appends by default');
check(get_form_choice_wrapper_class(array('wrapper' => 'flex items-center', 'wrapper_inline' => 'inline-flex items-center', 'wrapper_inline_replace' => true), 'error', true) === 'inline-flex items-center error', 'inline wrapper replaces when configured');
check(render_form_choice_item('<input id="a" />', 'Yes', array('label' => 'lbl', 'label_position' => 'after'), 'a', ' style="color:red"') === '<input id="a" /> <label for="a" style="color:red" class="lbl">Yes</label>', 'after label_position renders sibling with style');
check(render_form_choice_item('<input id="a" />', 'Yes', array('label' => 'lbl', 'label_position' => 'wrap'), 'a') === '<label for="a" class="lbl"><input id="a" /> Yes</label>', 'wrap label_position nests input inside label');
check(get_form_choice_label_markup(array('label' => 'form-check-label', 'label_inline' => ''), true) === ' class="form-check-label"', 'inline label falls back to label class when label_inline is empty');

$template_default = [];
include $root . '/template/sets/bootstrap-5/template_default.php';
$GLOBALS['template_default'] = $template_default;
check(get_form_choice_markup('checkbox', 3)['label_position'] === 'wrap', 'bootstrap-5 B3 checkbox uses wrap label position');
check(get_form_choice_markup('checkbox', 4)['label_position'] === 'after', 'bootstrap-5 B4 checkbox uses after label position');
check(get_form_choice_markup('radio', 3)['label_position'] === 'wrap', 'bootstrap-5 B3 radio uses wrap label position');
check(get_form_choice_markup('radio', 5)['label_position'] === 'after', 'bootstrap-5 B5 radio uses after label position');
unset($GLOBALS['template_default']);

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
