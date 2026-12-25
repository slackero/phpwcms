<?php
// tests/core/test-simplepie-iri-php85.php — run: php85 tests/core/test-simplepie-iri-php85.php
// Local backport of SimplePie commits 48788f4ca7 (#949) and 51a716faca (#979):
// PHP 8.5 deprecation "Using null as an array offset" in IRI.php. Remove once a
// SimplePie release includes both fixes.

$root = dirname(__DIR__, 2);
require_once $root . '/include/vendor/autoload.php';

$failures = 0;

function check(bool $ok, string $message): void
{
    global $failures;
    echo ($ok ? 'OK   ' : 'FAIL ') . $message . "\n";
    if (!$ok) {
        $failures++;
    }
}

$issues = [];
set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline) use (&$issues): bool {
    if (in_array($errno, [E_DEPRECATED, E_WARNING, E_NOTICE], true)) {
        $issues[] = $errstr . ' @' . basename($errfile) . ':' . $errline;
        return true;
    }
    return false;
});

try {
    $iri = new \SimplePie\IRI('//foo');
    check($iri->get_iri() === '//foo', 'get_iri() handles a relative IRI with null scheme');
    check($iri->iuserinfo === null, 'null-scheme property lookup returns null');

    $withUser = new \SimplePie\IRI('//foo');
    $withUser->iuserinfo = 'user';
    check($withUser->get_iri() === '//user@foo', 'scheme normalization stays inactive without a scheme');

    $absolute = new \SimplePie\IRI('http://example.com/a/b?x=1#f');
    check($absolute->get_iri() === 'http://example.com/a/b?x=1#f', 'absolute IRI is unchanged');
} finally {
    restore_error_handler();
}

check($issues === [], 'no PHP deprecations, warnings or notices' . ($issues === [] ? '' : ': ' . implode('; ', $issues)));

if ($failures > 0) {
    fwrite(STDERR, $failures . ' check(s) failed.' . PHP_EOL);
    exit(1);
}
echo 'all checks passed' . PHP_EOL;
