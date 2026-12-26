<?php
// tests/core/test-template-set-editor.php — run: php8 tests/core/test-template-set-editor.php
// Layout template editor stores the selected template set slug.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$source = file_get_contents($root . '/include/inc_tmpl/admin.templates.tmpl.php');

check(
    str_contains($source, "require_once PHPWCMS_ROOT.'/include/inc_lib/template_sets.inc.php'"),
    'template editor loads template set helper'
);
check(
    str_contains($source, "'set' => 'legacy',"),
    'template array defaults set to legacy for existing rows'
);
check(
    str_contains($source, "\$template['set'] = phpwcms_template_set_default_slug();"),
    'new template form preselects default set'
);
check(
    str_contains($source, "\$template['set'] = phpwcms_template_set_configured(clean_slweg(\$_POST['template_set'] ?? ''));"),
    'save handler validates posted template set'
);
check(
    preg_match('/<select[^>]*name="template_set"[^>]*id="template_set"/', $source) === 1,
    'form contains template set select'
);
check(
    str_contains($source, 'phpwcms_template_set_options()'),
    'form options come from ordered template sets'
);
check(
    str_contains($source, "\$template['set'] ?: 'legacy'"),
    'existing row without set falls back to legacy in form'
);
check(
    str_contains($source, "\$template['set'] = phpwcms_template_set_editor_value(\$template['set'] ?? null);"),
    'editor normalizes unknown stored set to legacy'
);
check(
    str_contains($source, "\$BL['be_admin_tmpl_set']"),
    'select label uses backend language key'
);
check(
    str_contains($source, 'phpwcms_template_set_label($set_manifest)'),
    'select localizes set label from manifest labels'
);
check(
    str_contains($source, 'phpwcms_template_set_description($set_manifest)'),
    'select exposes localized description from manifest'
);

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
