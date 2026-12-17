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
extract_fn($source, 'get_form_choice_input_markup');
extract_fn($source, 'get_form_choice_label_markup');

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

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
