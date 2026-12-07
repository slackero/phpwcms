<?php
// tests/core/test-file-binding-ghsa-h3r6.php — run: php8 tests/core/test-file-binding-ghsa-h3r6.php
// Regression checks for GHSA-h3r6-wcj9-5rx6 (article image file binding).

$root = dirname(__DIR__, 2);
$failures = 0;

function check(bool $ok, string $message): void
{
    global $failures;
    echo ($ok ? 'OK   ' : 'FAIL ') . $message . "\n";
    if (!$ok) {
        $failures++;
    }
}

$general = (string)file_get_contents($root . '/include/inc_lib/general.inc.php');

if (!preg_match('/^function phpwcms_file_binding_sql\b.*?^}/ms', $general, $match)) {
    echo "FAIL cannot extract phpwcms_file_binding_sql\n";
    exit(1);
}
eval($match[0]);

check(
    phpwcms_file_binding_sql(7, false) === 'f_trash=0 AND f_aktiv=1 AND (f_public=1 OR f_uid=7)',
    'phpwcms_file_binding_sql() scopes non-admin users to public or own files'
);
check(
    phpwcms_file_binding_sql(0, false) === 'f_trash=0 AND f_aktiv=1 AND f_public=1',
    'phpwcms_file_binding_sql() never appends OR f_uid=0'
);
check(
    phpwcms_file_binding_sql(7, true) === 'f_trash=0 AND f_aktiv=1',
    'phpwcms_file_binding_sql() allows all active non-trashed files for superadmins'
);

check(str_contains($general, 'function phpwcms_file_binding_can_access_all'), 'access-all helper exists');
check(str_contains($general, 'function phpwcms_archive_file_is_public'), 'archive visibility helper exists');
check(str_contains($general, 'static $cache'), 'archive visibility helper memoizes results');

$article = (string)file_get_contents($root . '/include/inc_lib/article.editcontent.inc.php');
check(substr_count($article, '$file_binding . \' LIMIT 1\';') === 2, 'article image queries apply the file binding clause');
check(
    str_contains($article, "\$article['image']['id']     = 0;") && str_contains($article, "\$article['image']['list_id']    = 0;"),
    'article image bindings are dropped when not visible'
);

$imagick = (string)file_get_contents($root . '/include/inc_lib/imagick.convert.inc.php');
check(
    str_contains($imagick, 'phpwcms_image_dir_is_archive($val[\'image_dir\']) && !phpwcms_archive_file_is_public('),
    'get_cached_image() applies the archive visibility guard'
);

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
