<?php
// tests/core/test-form-value-hint.php — run: php8 tests/core/test-form-value-hint.php
// Checkbox, checkboxcopy, radio, select, selectemail and list field values are
// stored as one `label-|-value` pair per line. The content part 23 backend must
// show that hint for those field types only, both for saved fields and for
// cards added through the template.

$root = dirname(__DIR__, 2);

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$template = file_get_contents($root . '/include/inc_tmpl/content/cnt23.inc.php');

$hint_types_defined = preg_match("/\\\$form_value_hint_types\\s*=\\s*array\\((.*?)\\);/s", $template, $hint_types);
check($hint_types_defined === 1, 'hint field types are defined once for PHP and JavaScript');
foreach (array('checkbox', 'checkboxcopy', 'radio', 'select', 'selectemail', 'list') as $hint_type) {
    check(
        strpos($hint_types[1] ?? '', "'$hint_type'") !== false,
        "$hint_type is in the shared hint type list"
    );
}
check(
    strpos($template, 'hint.attr("data-hint-types")') !== false,
    'the type switch reads the shared type list from the hint element'
);
check(
    strpos($template, '$show_value_hint = in_array($field_type, $form_value_hint_types, true);') !== false,
    'saved fields use the shared hint type list'
);
check(
    strpos($template, 'id="cform_field_value_hint___KEY__"') !== false
        && strpos($template, 'data-hint-types="<?php echo implode(\' \', $form_value_hint_types) ?>"') !== false,
    'new field cards carry the shared type list and a hint id'
);
check(
    strpos($template, 'class="form-text text-muted cform-field-value-hint d-none"') !== false,
    'new field cards keep the hint hidden until their type changes'
);
check(
    strpos($template, "\$show_value_hint ? ' aria-describedby=\"'.\$value_hint_id.'\"' : '';") !== false,
    'saved fields link the hint only when it applies'
);
check(
    strpos($template, 'valueField.attr("aria-describedby", hint.attr("id"));') !== false
        && strpos($template, 'valueField.removeAttr("aria-describedby");') !== false,
    'the type switch keeps aria-describedby in sync with the hint'
);

$languages = glob($root . '/include/inc_lang/backend/*/lang.inc.php');
check(count($languages) > 40, 'backend language files found');

foreach ($languages as $file) {
    $lang = basename(dirname($file));
    preg_match("/^\\\$BL\\['be_cnt_field_value_hint'\\]\\s*=\\s*'([^']+)'/m", file_get_contents($file), $match);
    check(
        isset($match[1])
            && strpos($match[1], 'label-|-value') !== false
            && (strpos($match[1], '(') !== false || strpos($match[1], '（') !== false),
        "$lang defines the format token and the optional value note"
    );
}

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
