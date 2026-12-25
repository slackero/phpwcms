<?php
// tests/update/test-r568.php — standalone, run: php8 tests/update/test-r568.php
define('PHPWCMS_INCLUDE_CHECK', true);
define('DB_PREPEND', '');

$index = null;
$duplicates = [];
$articles = [];
$children = [];
$deleted = [];
$failDelete = false;
$failSelect = '';
$configClears = [];

function _dbEscape($value)
{
    return "'" . addslashes((string)$value) . "'";
}

function _setConfig($key, $value, $group = '', $timestamp = false)
{
    global $configClears;
    $configClears[] = $key;
    return true;
}

function _dbQuery($query, $type = '')
{
    global $index, $duplicates, $articles, $children, $deleted, $failDelete, $failSelect;

    if (str_starts_with($query, 'SELECT acat_id, acat_name, acat_alias FROM ')) {
        if ($failSelect === 'index') {
            return false;
        }
        return $index === null ? [] : [$index];
    }
    if (str_starts_with($query, 'SELECT acat_id FROM ') && str_contains($query, 'acat_struct=0')) {
        if ($failSelect === 'duplicates') {
            return false;
        }
        return $duplicates;
    }
    if (str_starts_with($query, 'SELECT article_id FROM ')) {
        if ($failSelect === 'article') {
            return false;
        }
        preg_match('/article_cid=(\d+)/', $query, $match);
        return !empty($articles[(int)$match[1]]) ? [['article_id' => '1']] : [];
    }
    if (str_starts_with($query, 'SELECT acat_id FROM ') && str_contains($query, 'acat_struct=')) {
        if ($failSelect === 'children') {
            return false;
        }
        preg_match('/acat_struct=(\d+)/', $query, $match);
        return !empty($children[(int)$match[1]]) ? [['acat_id' => '2']] : [];
    }
    if (str_starts_with($query, 'DELETE FROM ')) {
        if ($failDelete) {
            return false;
        }
        preg_match('/acat_id=(\d+)/', $query, $match);
        $deleted[] = (int)$match[1];
        return ['AFFECTED_ROWS' => 1];
    }
    return [];
}

require_once __DIR__ . '/../../include/inc_lib/revision/r568.php';

$fail = static function (string $message) {
    fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
    exit(1);
};

$reset = static function () use (&$index, &$duplicates, &$articles, &$children, &$deleted, &$failDelete, &$failSelect, &$configClears) {
    $index = ['acat_id' => '0', 'acat_name' => 'Home', 'acat_alias' => 'index'];
    $duplicates = [['acat_id' => '1']];
    $articles = [];
    $children = [];
    $deleted = [];
    $failDelete = false;
    $failSelect = '';
    $configClears = [];
    $GLOBALS['phpwcms']['revision_return'] = '';
};

// 1. missing index row: nothing to clean
$reset();
$index = null;
phpwcms_revision_r568() === true || $fail('missing index row must pass');
$deleted === [] || $fail('missing index row must not delete');

// 2. index lookup failure: nothing cleaned, revision retries
$reset();
$failSelect = 'index';
phpwcms_revision_r568() === false || $fail('index lookup failure must fail the revision');
$deleted === [] || $fail('index lookup failure must not delete');
$configClears === [] || $fail('index lookup failure must not clear cache');

// 3. empty duplicate Home: removed, reported and structure cache cleared
$reset();
phpwcms_revision_r568() === true || $fail('empty duplicate must be removed');
$deleted === [1] || $fail('empty duplicate must be deleted');
str_contains($GLOBALS['phpwcms']['revision_return'], '1') || $fail('removal must be reported');
$configClears === ['structure_array_vmode_all', 'structure_array_vmode_editor', 'structure_array_vmode_admin'] || $fail('structure cache must be cleared');

// 4. duplicate with articles: kept
$reset();
$articles[1] = true;
phpwcms_revision_r568() === true || $fail('duplicate with articles must pass');
$deleted === [] || $fail('duplicate with articles must not be deleted');
$configClears === [] || $fail('duplicate with articles must not clear cache');

// 5. duplicate with child category: kept
$reset();
$children[1] = true;
phpwcms_revision_r568() === true || $fail('duplicate with children must pass');
$deleted === [] || $fail('duplicate with children must not be deleted');
$configClears === [] || $fail('duplicate with children must not clear cache');

// 6. delete failure: revision retries
$reset();
$failDelete = true;
phpwcms_revision_r568() === false || $fail('failed delete must fail the revision');

// 7. article lookup failure: kept, revision retries
$reset();
$failSelect = 'article';
phpwcms_revision_r568() === false || $fail('article lookup failure must fail the revision');
$deleted === [] || $fail('article lookup failure must not delete');
$configClears === [] || $fail('article lookup failure must not clear cache');

// 8. child lookup failure: kept, revision retries
$reset();
$failSelect = 'children';
phpwcms_revision_r568() === false || $fail('child lookup failure must fail the revision');
$deleted === [] || $fail('child lookup failure must not delete');
$configClears === [] || $fail('child lookup failure must not clear cache');

// 9. duplicate lookup failure: nothing cleaned, revision retries
$reset();
$failSelect = 'duplicates';
phpwcms_revision_r568() === false || $fail('duplicate lookup failure must fail the revision');
$deleted === [] || $fail('duplicate lookup failure must not delete');
$configClears === [] || $fail('duplicate lookup failure must not clear cache');

// 10. no duplicate: no-op
$reset();
$duplicates = [];
phpwcms_revision_r568() === true || $fail('no duplicate must pass');
$deleted === [] || $fail('no duplicate must not delete');

echo 'OK' . PHP_EOL;
