<?php
// tests/core/test-template-set-setup.php — run: php8 tests/core/test-template-set-setup.php
// Fresh installs offer template set page layout presets instead of hardcoded template rows.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$sql = file_get_contents($root . '/setup/default_sql/phpwcms_inserts.sql');
check(stripos($sql, 'INSERT INTO `phpwcms_template`') === false, 'fresh install SQL no longer seeds hardcoded template rows');
check(preg_match('/INSERT INTO `phpwcms_pagelayout` VALUES \(\d+, \'[^\']+\', 1, 0x[0-9a-f]+, \d+\);/i', $sql) === 1, 'fresh install SQL keeps the default pagelayout row');
check(preg_match("/INSERT INTO `phpwcms_articlecat` .*VALUES \(0, 'Home', '', '', '', 'index', 1, 0,/", $sql) === 1, 'fresh install Home category uses the default layout template instead of hardcoded template ID 2');
check(str_contains((string)file_get_contents($root . '/include/config/dist.conf.indexpage.inc.php'), "\$indexpage['acat_template'] = 0;"), 'index page config default uses the default layout template instead of hardcoded template ID 2');

define('PHPWCMS_SETUP', true);
require_once $root . '/setup/inc/setup.template_presets.inc.php';

$sets = setup_template_preset_sets($root);
$expected_sets = ['bootstrap-5', 'bootstrap-6', 'bulma', 'pico', 'plain', 'tailwind', 'uikit'];
check(array_keys($sets) === $expected_sets, 'all modern template sets ship presets with bootstrap-5 first and legacy excluded');
check(($sets['bootstrap-5']['default'] ?? false) === true, 'bootstrap-5 preset set is marked default');

foreach ($expected_sets as $slug) {
    $set = $sets[$slug] ?? [];
    check(array_keys($set['layouts'] ?? []) === ['full', 'left', 'right'], "$slug ships full, left and right layout presets");
    check(($set['label'] ?? '') !== '', "$slug preset set has a label");
    foreach (['full', 'left', 'right'] as $layout_key) {
        $layout = $set['layouts'][$layout_key] ?? [];
        check(($layout['name'] ?? '') !== '', "$slug:$layout_key has a display name");
        check(str_contains($layout['maintext'] ?? '', '{CONTENT}'), "$slug:$layout_key maintext contains {CONTENT}");
        check(str_contains($layout['maintext'] ?? '', '{SITE}'), "$slug:$layout_key maintext contains {SITE}");
        check(trim($layout['errortext'] ?? '') !== '', "$slug:$layout_key has error text");
    }
    check(str_contains($set['layouts']['left']['maintext'] ?? '', '{LEFT}'), "$slug left sidebar layout contains {LEFT}");
    check(!str_contains($set['layouts']['left']['maintext'] ?? '', '{RIGHT}'), "$slug left sidebar layout omits {RIGHT}");
    check(str_contains($set['layouts']['right']['maintext'] ?? '', '{RIGHT}'), "$slug right sidebar layout contains {RIGHT}");
    check(!str_contains($set['layouts']['right']['maintext'] ?? '', '{LEFT}'), "$slug right sidebar layout omits {LEFT}");
    check(!str_contains($set['layouts']['full']['maintext'] ?? '', '{LEFT}'), "$slug full width layout omits {LEFT}");
    check(!str_contains($set['layouts']['full']['maintext'] ?? '', '{RIGHT}'), "$slug full width layout omits {RIGHT}");
}

check(setup_template_preset_default_selection($sets) === ['bootstrap-5:full', 'bootstrap-5:left', 'bootstrap-5:right'], 'default checkbox selection installs all bootstrap-5 layouts');
check(setup_template_preset_selection($sets, []) === ['bootstrap-5:full'], 'empty selection falls back to bootstrap-5 full width');
check(setup_template_preset_selection($sets, ['unknown:full', '']) === ['bootstrap-5:full'], 'invalid selection falls back to bootstrap-5 full width');
check(
    setup_template_preset_selection($sets, ['uikit:right', 'bootstrap-5:left']) === ['bootstrap-5:left', 'uikit:right'],
    'submitted selection is validated and kept in set/layout order'
);

$bs5 = $sets['bootstrap-5'];
$left = $bs5['layouts']['left'];
$template_var = setup_template_preset_template_var($bs5, $left, 7);
check(($template_var['set'] ?? '') === 'bootstrap-5', 'preset template_var stores the set slug');
check(($template_var['layout'] ?? 0) === 7, 'preset template_var stores the pagelayout id');
check(($template_var['name'] ?? '') === 'Bootstrap 5 – Left sidebar', 'preset template name combines set label and layout name');
check(($template_var['maintext'] ?? '') === $left['maintext'], 'preset template_var keeps the layout maintext');
check(($template_var['errortext'] ?? '') === $left['errortext'], 'preset template_var keeps the layout error text');
check(($template_var['jslib'] ?? '') === 'jquery-3.7', 'preset template_var uses the default JS library');
check(isset($template_var['css'], $template_var['cookie_consent'], $template_var['cc_v3'], $template_var['require_consent']), 'preset template_var carries the default template settings');
check(!isset($template_var['id']), 'preset template_var leaves the database id unset');
check(!str_contains($template_var['maintext'], 'template/lib/bootstrap5/'), 'bootstrap-5 preset maintext has no manual Bootstrap CSS');
check(!str_contains($template_var['maintext'], 'bootstrap.bundle.min.js'), 'bootstrap-5 preset maintext has no manual Bootstrap JS');

foreach (['plain', 'pico', 'tailwind'] as $slug) {
    $css = (string)@file_get_contents($root . '/template/sets/' . $slug . '/css/set.css');
    check(str_contains($css, '.site-layout-left') && str_contains($css, '.site-layout-right'), "$slug set CSS provides sidebar layout columns");
    check(str_contains((string)($sets[$slug]['layouts']['left']['maintext'] ?? ''), 'site-layout-left'), "$slug left preset uses the set sidebar layout class");
    check(str_contains((string)($sets[$slug]['layouts']['right']['maintext'] ?? ''), 'site-layout-right'), "$slug right preset uses the set sidebar layout class");
}

$picoCss = (string)@file_get_contents($root . '/template/sets/pico/css/set.css');
check(str_contains($picoCss, 'border-bottom: 1px solid var(--pico-muted-border-color'), 'pico header border uses a complete shorthand');
$uikitFull = (string)($sets['uikit']['layouts']['full']['maintext'] ?? '');
check(!str_contains($uikitFull, '<nav class="uk-navbar-container'), 'uikit navbar container is not a nested nav landmark');
$bs6Error = (string)($sets['bootstrap-6']['layouts']['full']['errortext'] ?? '');
check(!str_contains($bs6Error, 'display-1') && !str_contains($bs6Error, 'class="lead') && !str_contains($bs6Error, 'alert-info'), 'bootstrap-6 error text avoids missing BS5 utility classes');
check(str_contains($bs6Error, 'alert theme-info'), 'bootstrap-6 empty-state alert uses BS6 theme class');

$plan = setup_template_preset_plan($sets, [], 5);
check(count($plan) === 1 && $plan[0]['name'] === 'Bootstrap 5 – Full width' && $plan[0]['default'] === 1, 'plan falls back to bootstrap-5 full width as default');
check(($plan[0]['template_var']['layout'] ?? 0) === 5, 'plan applies the given pagelayout id');

$plan = setup_template_preset_plan($sets, ['uikit:right', 'bootstrap-5:left'], 5);
check(count($plan) === 2, 'plan installs two selected layouts');
check($plan[0]['name'] === 'Bootstrap 5 – Left sidebar' && $plan[1]['name'] === 'UIkit – Right sidebar', 'plan keeps set/layout order');
check($plan[0]['default'] === 1 && $plan[1]['default'] === 0, 'plan marks only the first inserted layout as default');
check($plan[0]['template_var']['default'] === 1 && $plan[1]['template_var']['default'] === 0, 'plan keeps template_var default flag in sync with the row default');

$existing_left = setup_template_preset_dedupe_key(
    'Bootstrap 5 – Left sidebar',
    setup_template_preset_template_var($bs5, $bs5['layouts']['left'], 5)
);
$plan = setup_template_preset_plan($sets, ['bootstrap-5:left', 'uikit:right'], 5, [$existing_left => ['default' => false]]);
check(count($plan) === 1 && $plan[0]['name'] === 'UIkit – Right sidebar', 'plan skips an existing layout with the same name and set');
check($plan[0]['default'] === 1, 'plan gives the default flag to the next layout when the existing row is not default');
check(
    setup_template_preset_dedupe_key('Same Name', ['set' => 'a']) !== setup_template_preset_dedupe_key('Same Name', ['set' => 'b']),
    'dedupe key includes the template set'
);
check(
    setup_template_preset_dedupe_key('Same Name', serialize(['set' => 'a'])) === setup_template_preset_dedupe_key('Same Name', ['set' => 'a']),
    'dedupe key accepts serialized template_var values'
);

check(setup_template_preset_sets($root, 'template/') === $sets, 'preset discovery accepts the configured template directory name');
check(setup_template_preset_sets($root, '../outside') === [], 'preset discovery rejects traversal in the template directory name');

$unconnected_db = mysqli_init();
$install_result = setup_template_preset_install($unconnected_db, 'phpwcms', $root, ['bootstrap-5:full']);
check($install_result['ok'] === false, 'install returns a failure result instead of throwing when the database query fails');
check(str_starts_with($install_result['message'], 'Template layouts were not installed:'), 'install failure message is a step 5 warning');
check($install_result['installed'] === 0, 'failed install reports zero installed layouts');


// Optional success-path integration test against a real MySQL database.
// Set PHPWCMS_TEST_DB_HOST (or PHPWCMS_TEST_DB_SOCKET), PHPWCMS_TEST_DB_USER,
// PHPWCMS_TEST_DB_PASS, PHPWCMS_TEST_DB_NAME and optionally PHPWCMS_TEST_DB_PORT.
$preset_db_host = (string)getenv('PHPWCMS_TEST_DB_HOST');
$preset_db_socket = (string)getenv('PHPWCMS_TEST_DB_SOCKET');
$preset_db_user = (string)getenv('PHPWCMS_TEST_DB_USER');
$preset_db_name = (string)getenv('PHPWCMS_TEST_DB_NAME');
if (($preset_db_host === '' && $preset_db_socket === '') || $preset_db_user === '' || $preset_db_name === '') {
    echo "SKIP install success path (set PHPWCMS_TEST_DB_HOST or PHPWCMS_TEST_DB_SOCKET, PHPWCMS_TEST_DB_USER, PHPWCMS_TEST_DB_PASS, PHPWCMS_TEST_DB_NAME)\n";
} else {
    $preset_db = null;
    $preset_prefix = 'p' . bin2hex(random_bytes(4));
    $preset_template_table = '`' . $preset_prefix . '_template`';
    $preset_pagelayout_table = '`' . $preset_prefix . '_pagelayout`';
    try {
        $preset_db = mysqli_connect(
            $preset_db_host !== '' ? $preset_db_host : null,
            $preset_db_user,
            (string)getenv('PHPWCMS_TEST_DB_PASS'),
            $preset_db_name,
            (int)(getenv('PHPWCMS_TEST_DB_PORT') ?: 3306),
            $preset_db_socket !== '' ? $preset_db_socket : null
        );
        check($preset_db instanceof mysqli, 'install integration database connection succeeds');
        if ($preset_db instanceof mysqli) {
            mysqli_set_charset($preset_db, 'utf8mb4');
            mysqli_query($preset_db, 'CREATE TABLE ' . $preset_pagelayout_table . ' ('
                . "`pagelayout_id` int(11) NOT NULL AUTO_INCREMENT, `pagelayout_name` varchar(255) NOT NULL DEFAULT '', "
                . "`pagelayout_default` int(1) NOT NULL DEFAULT '0', `pagelayout_var` mediumblob NOT NULL, "
                . "`pagelayout_trash` int(1) NOT NULL DEFAULT '0', PRIMARY KEY (`pagelayout_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            mysqli_query($preset_db, 'CREATE TABLE ' . $preset_template_table . ' ('
                . "`template_id` int(11) NOT NULL AUTO_INCREMENT, `template_type` int(11) NOT NULL DEFAULT '1', "
                . "`template_name` varchar(255) NOT NULL DEFAULT '', `template_default` int(1) NOT NULL DEFAULT '0', "
                . "`template_var` mediumblob NOT NULL, `template_trash` int(1) NOT NULL DEFAULT '0', "
                . 'PRIMARY KEY (`template_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

            $empty_var = mysqli_real_escape_string($preset_db, serialize([]));
            mysqli_query($preset_db, 'INSERT INTO ' . $preset_pagelayout_table . " VALUES (1, 'Default Pagelayout', 1, '" . $empty_var . "', 0)");
            $trashed_name = mysqli_real_escape_string($preset_db, setup_template_preset_name($bs5, $bs5['layouts']['left']));
            $trashed_var = mysqli_real_escape_string($preset_db, serialize(['set' => 'bootstrap-5']));
            mysqli_query($preset_db, 'INSERT INTO ' . $preset_template_table . " (template_type, template_name, template_default, template_var, template_trash) VALUES (1, '" . $trashed_name . "', 0, '" . $trashed_var . "', 1)");

            $install = setup_template_preset_install($preset_db, $preset_prefix, $root, ['bootstrap-5:left', 'bootstrap-5:right']);
            check($install['ok'] === true && $install['installed'] === 2, 'install inserts the selected active layouts');

            $rows = [];
            $result = mysqli_query($preset_db, 'SELECT template_name, template_default, template_var FROM ' . $preset_template_table . ' WHERE template_trash=0 ORDER BY template_id ASC');
            while ($result && ($row = mysqli_fetch_assoc($result))) {
                $rows[] = $row;
            }
            check(count($rows) === 2, 'trashed matching row does not block a fresh install');
            $first_var = isset($rows[0]['template_var']) ? @unserialize((string)$rows[0]['template_var'], ['allowed_classes' => false]) : [];
            check(($rows[0]['template_name'] ?? '') === setup_template_preset_name($bs5, $bs5['layouts']['left']) && (int)($rows[0]['template_default'] ?? 0) === 1, 'first inserted layout is the default template');
            check(is_array($first_var) && ($first_var['set'] ?? '') === 'bootstrap-5' && ($first_var['default'] ?? 0) === 1 && ($first_var['layout'] ?? 0) === 1, 'inserted template_var carries set, layout and default flag');
            check(($rows[1]['template_name'] ?? '') === setup_template_preset_name($bs5, $bs5['layouts']['right']) && (int)($rows[1]['template_default'] ?? 0) === 0, 'later inserted layout is not default');

            $trash_result = mysqli_query($preset_db, 'SELECT COUNT(*) FROM ' . $preset_template_table . ' WHERE template_trash=1');
            $trash_row = $trash_result ? mysqli_fetch_row($trash_result) : null;
            check((int)($trash_row[0] ?? 0) === 1, 'trashed template row is left untouched');

            $again = setup_template_preset_install($preset_db, $preset_prefix, $root, ['bootstrap-5:left', 'bootstrap-5:right']);
            check($again['ok'] === true && $again['installed'] === 0, 'repeat install skips existing active layouts');
        }
    } catch (Throwable $e) {
        check(false, 'install integration failed: ' . $e->getMessage());
    } finally {
        if ($preset_db instanceof mysqli) {
            @mysqli_query($preset_db, 'DROP TABLE IF EXISTS ' . $preset_template_table);
            @mysqli_query($preset_db, 'DROP TABLE IF EXISTS ' . $preset_pagelayout_table);
            mysqli_close($preset_db);
        }
    }
}

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
