<?php
// tests/core/test-template-set-setup.php — run: php8 tests/core/test-template-set-setup.php
// Fresh installs seed the default template sets and do not duplicate framework assets.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$sql = file_get_contents($root . '/setup/default_sql/phpwcms_inserts.sql');
preg_match_all("/INSERT INTO `phpwcms_template` VALUES \\((\\d+), \\d+, '[^']*', \\d, 0x([0-9a-f]+), \\d+\\);/i", $sql, $matches, PREG_SET_ORDER);
$rows = [];
foreach ($matches as $match) {
    $blob = hex2bin($match[2]);
    $data = @unserialize($blob, ['allowed_classes' => false]);
    if (is_array($data)) {
        $rows[(int)$match[1]] = $data;
    }
}

check(isset($rows[1], $rows[2]), 'fresh install template rows are readable');
check(($rows[1]['set'] ?? '') === 'bootstrap-5', 'default template row uses bootstrap-5 set');
check(($rows[2]['set'] ?? '') === 'bootstrap-5', 'Bootstrap 5 template row uses bootstrap-5 set');
check(!str_contains($rows[2]['htmlhead'] ?? '', 'template/lib/bootstrap5/'), 'Bootstrap 5 seed htmlhead has no manual Bootstrap CSS');
check(!str_contains($rows[2]['htmlhead'] ?? '', 'template/lib/bootstrap-icons/'), 'Bootstrap 5 seed htmlhead has no manual Bootstrap Icons CSS');
check(!str_contains($rows[2]['htmlhead'] ?? '', 'bootstrap.bundle.min.js'), 'Bootstrap 5 seed htmlhead has no manual Bootstrap JS');
check(str_contains($rows[2]['errortext'] ?? '', 'bi bi-'), 'Bootstrap 5 seed markup keeps Bootstrap Icons classes');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
