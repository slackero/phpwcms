<?php
// tests/update/test-r569.php — standalone, run: php8 tests/update/test-r569.php
define('PHPWCMS_INCLUDE_CHECK', true);
define('DB_PREPEND', '');

$contentRows = [];
$articleRows = [];
$updates = [];
$failSelect = '';
$failUpdate = '';

function _dbEscape($value = '', $quoted = true, $prefix = '', $suffix = '', $wildcards = false)
{
    $value = addslashes((string)$value);
    if ($wildcards) {
        $value = str_replace(['%', '_'], ['\\%', '\\_'], $value);
    }
    return $quoted ? "'" . $prefix . $value . $suffix . "'" : $prefix . $value . $suffix;
}

function _dbQuery($query, $type = '')
{
    global $contentRows, $articleRows, $failSelect;

    if (str_starts_with($query, 'SELECT acontent_id, acontent_type, acontent_template, acontent_form FROM ')) {
        if ($failSelect === 'content') {
            return false;
        }
        return $contentRows;
    }
    if (str_starts_with($query, 'SELECT article_id, article_image FROM ')) {
        if ($failSelect === 'article') {
            return false;
        }
        return $articleRows;
    }
    return [];
}

function _dbUpdate($table = '', $data = [], $where = '', $special = '', $prefix = null)
{
    global $updates, $failUpdate;

    if ($failUpdate === $table || $failUpdate === 'all') {
        return false;
    }
    preg_match('/(?:acontent_id|article_id)=(\d+)/', $where, $match);
    $updates[] = [
        'table' => $table,
        'data'  => $data,
        'id'    => (int)($match[1] ?? 0),
    ];
    return true;
}

require_once __DIR__ . '/../../include/inc_lib/revision/r569.php';

$fail = static function (string $message) {
    fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
    exit(1);
};

$reset = static function () use (&$contentRows, &$articleRows, &$updates, &$failSelect, &$failUpdate) {
    $contentRows = [];
    $articleRows = [];
    $updates = [];
    $failSelect = '';
    $failUpdate = '';
    $GLOBALS['phpwcms']['revision_return'] = '';
};

// 1. obsolete names match exactly; user/custom lookalikes stay untouched
foreach (['BS5.tmpl', 'BS5-Accordion.tmpl', 'BS5-Cards.tmpl', 'BS5-Carousel.tmpl', 'BS5-Grid.tmpl', 'BS5-Inline.tmpl', 'BS5-ListGroup.tmpl', 'BS5-Tabs.tmpl'] as $name) {
    r569_is_obsolete_template($name) === true || $fail('must recognize obsolete template ' . $name);
}
foreach (['', 'default.tmpl', 'BS5-MyCustom.tmpl', 'bs5-grid.tmpl', 'BS5.tmpl.bak', 'bootstrap-5:BS5.tmpl', 'custom/BS5-Grid.tmpl'] as $name) {
    r569_is_obsolete_template($name) === false || $fail('must keep non-obsolete template ' . $name);
}

// 2. content part template column is cleared
$reset();
$contentRows = [[
    'acontent_id' => '10',
    'acontent_type' => '29',
    'acontent_template' => 'BS5-Grid.tmpl',
    'acontent_form' => serialize(['image_list' => ['width' => 100]]),
]];
phpwcms_revision_r569() === true || $fail('obsolete content template must be cleared');
count($updates) === 1 || $fail('obsolete content template must update one row');
$updates[0]['table'] === 'articlecontent' || $fail('must update articlecontent');
$updates[0]['id'] === 10 || $fail('must update content row 10');
$updates[0]['data'] === ['acontent_template' => ''] || $fail('must only clear acontent_template');
str_contains($GLOBALS['phpwcms']['revision_return'], '1 content part') || $fail('must report updated content row');

// 3. serialized template fields for all known content types are cleared
$types = [
    [8, ['alink_template' => 'BS5-Cards.tmpl', 'alink_max' => 3], 'alink_template'],
    [18, ['template' => 'BS5.tmpl', 'aliasID' => ''], 'template'],
    [22, ['template' => 'BS5.tmpl'], 'template'],
    [26, ['template' => 'BS5.tmpl', 'category' => 'x'], 'template'],
    [27, ['faq_template' => 'BS5-Accordion.tmpl'], 'faq_template'],
    [50, ['tmpl' => 'BS5.tmpl'], 'tmpl'],
    [51, ['template' => 'BS5.tmpl', 'text' => 'keep'], 'template'],
];
foreach ($types as $index => [$type, $form, $key]) {
    $reset();
    $contentRows = [[
        'acontent_id' => (string)(20 + $index),
        'acontent_type' => (string)$type,
        'acontent_template' => '',
        'acontent_form' => serialize($form),
    ]];
    phpwcms_revision_r569() === true || $fail('serialized template type ' . $type . ' must pass');
    count($updates) === 1 || $fail('serialized template type ' . $type . ' must update');
    !array_key_exists('acontent_template', $updates[0]['data']) || $fail('unchanged column must not be written for type ' . $type);
    $updatedForm = unserialize($updates[0]['data']['acontent_form'], ['allowed_classes' => false]);
    ($updatedForm[$key] ?? null) === '' || $fail('serialized key ' . $key . ' must be cleared for type ' . $type);
    $expected = $form;
    $expected[$key] = '';
    $updatedForm === $expected || $fail('serialized form must preserve other keys for type ' . $type);
}

// 4. custom content part template and custom lookalike names are handled correctly
$reset();
$contentRows = [
    [
        'acontent_id' => '30',
        'acontent_type' => '60',
        'acontent_template' => 'BS5-Cards.tmpl',
        'acontent_form' => '{"custom_elements":[]}',
    ],
    [
        'acontent_id' => '31',
        'acontent_type' => '60',
        'acontent_template' => 'BS5-MyCustom.tmpl',
        'acontent_form' => '{"custom_elements":[]}',
    ],
];
phpwcms_revision_r569() === true || $fail('custom content part cleanup must pass');
count($updates) === 1 || $fail('only obsolete custom template must be updated');
$updates[0]['id'] === 30 && $updates[0]['data'] === ['acontent_template' => ''] || $fail('custom BS5 template must be cleared');

// 5. unrelated serialized BS5 content stays untouched
$reset();
$contentRows = [[
    'acontent_id' => '40',
    'acontent_type' => '23',
    'acontent_template' => '',
    'acontent_form' => serialize(['template' => 'BS5.tmpl', 'text' => 'BS5 example']),
]];
phpwcms_revision_r569() === true || $fail('unknown form template key must be untouched');
$updates === [] || $fail('unknown content type form must not be rewritten');

// 6. article summary list/full selections reset to default
$reset();
$articleRows = [[
    'article_id' => '50',
    'article_image' => serialize([
        'tmpllist' => 'BS5.tmpl',
        'tmplfull' => 'BS5.tmpl',
        'caption' => 'keep',
    ]),
]];
phpwcms_revision_r569() === true || $fail('obsolete article templates must be reset');
count($updates) === 1 || $fail('one article row must be updated');
$updates[0]['table'] === 'article' || $fail('must update article table');
$updatedImage = unserialize($updates[0]['data']['article_image'], ['allowed_classes' => false]);
$updatedImage === ['tmpllist' => 'default', 'tmplfull' => 'default', 'caption' => 'keep'] || $fail('article template selections must reset to default and keep other fields');
str_contains($GLOBALS['phpwcms']['revision_return'], '1 article') || $fail('must report updated article');

// 7. non-obsolete article template selection is preserved
$reset();
$articleRows = [[
    'article_id' => '51',
    'article_image' => serialize(['tmpllist' => 'BS5-MyCustom.tmpl', 'tmplfull' => 'custom.tmpl']),
]];
phpwcms_revision_r569() === true || $fail('non-obsolete article templates must pass');
$updates === [] || $fail('non-obsolete article templates must not be rewritten');

// 8. invalid serialized article image is left untouched
$reset();
$articleRows = [['article_id' => '52', 'article_image' => 'not-serialized-BS5']];
phpwcms_revision_r569() === true || $fail('invalid article image must pass');
$updates === [] || $fail('invalid article image must not be rewritten');

// 9. both report counts are combined
$reset();
$contentRows = [
    ['acontent_id' => '60', 'acontent_type' => '4', 'acontent_template' => 'BS5.tmpl', 'acontent_form' => ''],
    ['acontent_id' => '61', 'acontent_type' => '4', 'acontent_template' => 'BS5-ListGroup.tmpl', 'acontent_form' => ''],
];
$articleRows = [['article_id' => '62', 'article_image' => serialize(['tmpllist' => 'BS5.tmpl'])]];
phpwcms_revision_r569() === true || $fail('combined cleanup must pass');
count($updates) === 3 || $fail('combined cleanup must update two content rows and one article');
str_contains($GLOBALS['phpwcms']['revision_return'], '2 content part') || $fail('report must include content part count');
str_contains($GLOBALS['phpwcms']['revision_return'], '1 article') || $fail('report must include article count');

// 10. query failures fail the revision so it retries
$reset();
$failSelect = 'content';
phpwcms_revision_r569() === false || $fail('content lookup failure must fail revision');
$updates === [] || $fail('content lookup failure must not update');

$reset();
$failSelect = 'article';
phpwcms_revision_r569() === false || $fail('article lookup failure must fail revision');
$updates === [] || $fail('article lookup failure must not update');

// 11. update failures fail the revision
$reset();
$failUpdate = 'articlecontent';
$contentRows = [[
    'acontent_id' => '70',
    'acontent_type' => '4',
    'acontent_template' => 'BS5.tmpl',
    'acontent_form' => '',
]];
phpwcms_revision_r569() === false || $fail('content update failure must fail revision');

$reset();
$failUpdate = 'article';
$articleRows = [[
    'article_id' => '71',
    'article_image' => serialize(['tmpllist' => 'BS5.tmpl']),
]];
phpwcms_revision_r569() === false || $fail('article update failure must fail revision');

// 12. no obsolete rows is a no-op
$reset();
phpwcms_revision_r569() === true || $fail('empty migration must pass');
$updates === [] || $fail('empty migration must not update');
$GLOBALS['phpwcms']['revision_return'] === '' || $fail('empty migration must not report changes');

// 13. revision is registered at r569
$revisionSource = file_get_contents(__DIR__ . '/../../include/inc_lib/revision/revision.php');
str_contains($revisionSource, "PHPWCMS_REVISION = '569'") || $fail('revision.php must be bumped to 569');

echo 'OK' . PHP_EOL;
