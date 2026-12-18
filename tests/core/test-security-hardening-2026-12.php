<?php
// tests/core/test-security-hardening-2026-12.php — run: php85 tests/core/test-security-hardening-2026-12.php
// Regression suite for the 2026-12-05 security hardening plan (Phases 1–6).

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

function extract_fn(string $source, string $name): void
{
    if (!preg_match('/^function ' . preg_quote($name, '/') . '\s*\(.*?^\}/ms', $source, $match)) {
        echo "FAIL cannot extract function $name\n";
        exit(1);
    }
    eval($match[0]);
}

$default_src = (string)file_get_contents($root . '/include/inc_lib/default.inc.php');
$session_src = (string)file_get_contents($root . '/include/inc_lib/helper.session.php');
$general_src = (string)file_get_contents($root . '/include/inc_lib/general.inc.php');

// 1. Archive file binding helpers (Phase 1A)
extract_fn($default_src, 'phpwcms_file_binding_sql');
extract_fn($default_src, 'phpwcms_file_binding_can_access_all');

check(
    phpwcms_file_binding_sql(42, false) === 'f_trash=0 AND f_aktiv=1 AND (f_public=1 OR f_uid=42)',
    'phpwcms_file_binding_sql() scopes non-admin to public or own uid'
);
check(
    phpwcms_file_binding_sql(0, false) === 'f_trash=0 AND f_aktiv=1 AND f_public=1',
    'phpwcms_file_binding_sql() never appends OR f_uid=0 when uid <= 0'
);
check(
    phpwcms_file_binding_sql(-5, false) === 'f_trash=0 AND f_aktiv=1 AND f_public=1',
    'phpwcms_file_binding_sql() never appends negative uid'
);
check(
    phpwcms_file_binding_sql(42, true) === 'f_trash=0 AND f_aktiv=1',
    'phpwcms_file_binding_sql() allows all active non-trashed files for superadmin'
);

$_SESSION = ['wcs_user_admin' => 0];
check(
    phpwcms_file_binding_can_access_all() === false,
    'phpwcms_file_binding_can_access_all() returns false for non-superadmin'
);
$_SESSION = ['wcs_user_admin' => 1];
check(
    phpwcms_file_binding_can_access_all() === true,
    'phpwcms_file_binding_can_access_all() returns true for superadmin'
);

// 2. SSRF URL & IP validation (Phase 2A)
extract_fn($default_src, 'phpwcms_is_safe_ip');
extract_fn($default_src, 'phpwcms_assert_safe_url');

foreach (['127.0.0.1', '127.0.0.2', '10.0.0.1', '172.16.0.1', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '224.0.0.1', '::1', 'fc00::1', 'fd12::1', 'fe80::1', 'ff02::1', '::ffff:127.0.0.1', '::ffff:169.254.169.254'] as $badIp) {
    check(phpwcms_is_safe_ip($badIp) === false, "phpwcms_is_safe_ip() rejects $badIp");
}
foreach (['93.184.216.34', '1.1.1.1', '2606:2800:220:1:248:1893:25c8:1946'] as $goodIp) {
    check(phpwcms_is_safe_ip($goodIp) === true, "phpwcms_is_safe_ip() accepts public IP $goodIp");
}
foreach ([
    'file:///etc/passwd',
    'gopher://127.0.0.1:6379/_INFO',
    'http://127.0.0.1/admin',
    'http://169.254.169.254/latest/meta-data/',
    'http://10.0.0.1/',
    'http://[::1]/',
    'http://[fc00::1]/',
    'http://user:pass@93.184.216.34/',
    "http://93.184.216.34/\r\nX-Injected: 1",
] as $badUrl) {
    check(phpwcms_assert_safe_url($badUrl, false) === false, "phpwcms_assert_safe_url() rejects $badUrl");
}
check(
    is_array(phpwcms_assert_safe_url('https://93.184.216.34/feed.xml', false)),
    'phpwcms_assert_safe_url() accepts public HTTPS IP URL'
);

// 3. remove_unsecure_rptags() iterative & case-insensitive stripping (Phase 2A)
extract_fn($default_src, 'remove_unsecure_rptags');

check(
    !str_contains(remove_unsecure_rptags('{U{URL:http://127.0.0.1}RL:http://127.0.0.1}'), '{URL:'),
    'remove_unsecure_rptags() strips nested {U{URL:...}RL:...} payload'
);
check(
    !str_contains(strtolower(remove_unsecure_rptags('{pHp:system("id")}')), '{php:'),
    'remove_unsecure_rptags() strips mixed-case {pHp:...}'
);
check(
    !str_contains(strtolower(remove_unsecure_rptags('[[PHP]echo 1;[/PHP]PHP]echo 2;[/PHP]')), '[php]'),
    'remove_unsecure_rptags() strips nested [PHP] payload'
);

// 4. Content-Disposition filename sanitizer (Phase 1B / 6)
extract_fn($default_src, 'phpwcms_content_disposition_filename');

$cd = phpwcms_content_disposition_filename("../../evil\"\r\nX-Inject: 1.pdf");
check(
    !str_contains($cd, "\r") && !str_contains($cd, "\n") && !str_contains($cd, '..') && str_contains($cd, "filename*=UTF-8''"),
    'phpwcms_content_disposition_filename() strips traversal and CR/LF and emits RFC 5987'
);

// 5. File-backed rate limiter (Phase 6)
extract_fn($default_src, 'phpwcms_rate_limit');
extract_fn($default_src, 'phpwcms_rate_limit_clear');

$bucket = 'test_bucket_' . bin2hex(random_bytes(8));
phpwcms_rate_limit_clear($bucket);
check(phpwcms_rate_limit($bucket, 2, 60, true) === false, 'rate limiter allows attempt 1/2');
check(phpwcms_rate_limit($bucket, 2, 60, true) === false, 'rate limiter allows attempt 2/2');
check(phpwcms_rate_limit($bucket, 2, 60, true) === true, 'rate limiter blocks attempt 3/2');
phpwcms_rate_limit_clear($bucket);
check(phpwcms_rate_limit($bucket, 2, 60, false) === false, 'rate limiter resets after clear');
phpwcms_rate_limit_clear($bucket);

// 6. cleanUpFormMailerPostValue() CRLF rejection (Phase 2B)
if (!function_exists('clean_slweg')) {
    function clean_slweg($v) { return trim((string)$v); }
}
if (!function_exists('decode_entities')) {
    function decode_entities($v) { return (string)$v; }
}
extract_fn($general_src, 'cleanUpFormMailerPostValue');

check(cleanUpFormMailerPostValue("victim@example.com\nBcc: evil@example.com") === '', 'cleanUpFormMailerPostValue() rejects LF header injection');
check(cleanUpFormMailerPostValue("victim@example.com\rBcc: evil@example.com") === '', 'cleanUpFormMailerPostValue() rejects CR header injection');
check(cleanUpFormMailerPostValue('user@example.com') === 'user@example.com', 'cleanUpFormMailerPostValue() keeps clean value');

// 7. CSRF engine fail-closed behavior (Phase 1C)
class CsrfTestError extends RuntimeException {}
function handle_csrf_error($reason) { throw new CsrfTestError((string)$reason); }
function get_session_var($k) { return $_SESSION[$k] ?? null; }
function unset_session_var($k) { unset($_SESSION[$k]); }
function unset_cached_token($k) { unset($_SESSION['cached_unique_tokens'][$k]); }
function get_token_get_value($name = 'csrftoken') { return $_SESSION[$name] ?? ''; }

extract_fn($session_src, 'validate_session_token');
extract_fn($session_src, 'validate_csrf_tokens');
extract_fn($session_src, 'validate_csrf_get_token');

$_SESSION = ['csrftoken' => 'valid_get_token_1234', 'csrf_form_token' => 'valid_post_token_5678'];
$_POST = [];
$_GET = ['csrftoken' => 'valid_get_token_1234'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$caught = '';
try {
    validate_csrf_tokens();
} catch (CsrfTestError $e) {
    $caught = $e->getMessage();
}
check($caught === 'csrf-post-invalid', 'validate_csrf_tokens() rejects empty-body POST even with valid GET token');

foreach (['PUT', 'DELETE', 'PATCH'] as $method) {
    $_SERVER['REQUEST_METHOD'] = $method;
    $caught = '';
    try {
        validate_csrf_tokens();
    } catch (CsrfTestError $e) {
        $caught = $e->getMessage();
    }
    check($caught === 'csrf-method-invalid', "validate_csrf_tokens() rejects $method");
}

$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET = [];
check(validate_csrf_get_token('csrftoken', false) === false, 'validate_csrf_get_token() validates unconditionally on POST');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['csrftoken' => 'wrong_token'];
check(validate_csrf_get_token('csrftoken', false) === false, 'validate_csrf_get_token() rejects mismatched token');

$_GET = ['csrftoken' => 'valid_get_token_1234'];
check(validate_csrf_get_token('csrftoken', false) === true, 'validate_csrf_get_token() accepts valid token');

// 8. Template traversal confinement checks across all 5 newly hardened CPs (Phase 1D)
$templatePairs = [
    ['include/inc_lib/article.editcontent.inc.php', 'sanitize_template_name('],
    ['include/inc_front/content.article.inc.php', 'phpwcms_template_file_path('],
    ['include/inc_front/front.func.inc.php', 'phpwcms_template_file_path('],
    ['include/inc_lib/content/cnt8.readform.inc.php', 'sanitize_template_name('],
    ['include/inc_front/content/cnt8.article.inc.php', 'phpwcms_template_file_path('],
    ['include/inc_lib/content/cnt18.readform.inc.php', 'sanitize_template_name('],
    ['include/inc_front/content/cnt18.article.inc.php', 'phpwcms_template_file_path('],
    ['include/inc_lib/content/cnt22.readform.inc.php', 'sanitize_template_name('],
    ['include/inc_front/content/cnt22.article.inc.php', 'phpwcms_template_file_path('],
    ['include/inc_lib/content/cnt23.readform.inc.php', 'sanitize_template_name('],
    ['include/inc_front/content/cnt23.article.inc.php', 'phpwcms_template_file_path('],
];
foreach ($templatePairs as [$relPath, $needle]) {
    $content = (string)file_get_contents($root . '/' . $relPath);
    check(str_contains($content, $needle), "$relPath uses $needle");
}

// 9. download.php & img/cmsimage.php source invariants (Phase 1B)
$download_src = (string)file_get_contents($root . '/download.php');
check(!str_contains($download_src, "\$_GET['type']"), 'download.php no longer honors client $_GET[\'type\']');
check(substr_count($download_src, '_getFileInfo(') >= 2, 'download.php enforces _getFileInfo() on both ?f= and ?file= branches');

$cmsimage_src = (string)file_get_contents($root . '/img/cmsimage.php');
check(!str_contains($cmsimage_src, '&& (!$ext || !is_file('), 'img/cmsimage.php unconditionally runs DB visibility lookup for 32-char hashes');
check(str_contains($cmsimage_src, "Content-Security-Policy: default-src 'none'; sandbox"), 'img/cmsimage.php sends sandbox CSP header on SVG responses');
check(str_contains($cmsimage_src, 'LIBXML_NONET'), 'img/cmsimage.php passes LIBXML_NONET to DOMDocument::load()');

// 10. Additional SSRF, CSRF, rate-limit, and nginx parity invariants
check(phpwcms_is_safe_ip('2002:7f00:0001::1') === false, 'phpwcms_is_safe_ip() rejects 6to4 loopback (2002:7f00:0001::1)');
check(phpwcms_is_safe_ip('198.18.0.1') === false, 'phpwcms_is_safe_ip() rejects RFC 2544 benchmarking IP (198.18.0.1)');

$ab_src = (string)file_get_contents($root . '/articlebrowser.php');
check(
    !str_contains($ab_src, 'href="articlebrowser.php?opt='),
    'articlebrowser.php has no untokenized articlebrowser.php?opt= links'
);

$feedimport_src = (string)file_get_contents($root . '/include/inc_module/mod_feedimport/frontend.init.php');
check(
    str_contains($feedimport_src, 'phpwcms_safe_http_get(') && str_contains($feedimport_src, 'set_raw_data(') && !str_contains($feedimport_src, 'set_feed_url('),
    'mod_feedimport fetches XML via phpwcms_safe_http_get() + set_raw_data() instead of SimplePie set_feed_url()'
);

$cnt22_src = (string)file_get_contents($root . '/include/inc_front/content/cnt22.article.inc.php');
check(
    str_contains($cnt22_src, 'phpwcms_safe_http_get(') && str_contains($cnt22_src, 'set_raw_data(') && !str_contains($cnt22_src, 'set_feed_url('),
    'cnt22.article.inc.php fetches RSS XML via phpwcms_safe_http_get() + set_raw_data()'
);

$upgrade_src = (string)file_get_contents($root . '/setup/upgrade.php');
check(
    str_contains($upgrade_src, 'function upgrade_rate_limit(') && str_contains($upgrade_src, 'upg_login_ip:') && str_contains($upgrade_src, 'upg_2fa_uid:'),
    'setup/upgrade.php enforces server-side file-backed rate limiting on login and 2FA'
);

$nginx_src = (string)file_get_contents($root . '/nginx.conf');
check(
    !preg_match('/^\s*location\s+~\s+\//m', $nginx_src),
    'nginx.conf uses case-insensitive location ~* on all path deny rules'
);

// 7. Phase 6 dependency hardening
$composer = json_decode((string)file_get_contents($root . '/composer.json'), true);
$isTaggedCaret = static function ($constraint): bool {
    return is_string($constraint) && preg_match('/^\^v?\d+\.\d+\.\d+$/', $constraint) === 1;
};
$floorAtLeast = static function ($constraint, string $minimum): bool {
    return is_string($constraint) && version_compare(ltrim($constraint, '^v'), $minimum, '>=');
};
check(isset($composer['require']['voku/anti-xss']), 'voku/anti-xss remains a Composer dependency');
check($isTaggedCaret($composer['require']['mklkj/tinymce-i18n'] ?? ''), 'tinymce-i18n is pinned to a tagged release range');
check($isTaggedCaret($composer['require']['simplepie/simplepie'] ?? '') && $floorAtLeast($composer['require']['simplepie/simplepie'] ?? '', '1.9.0'), 'simplepie is pinned to a tagged release range');
check($isTaggedCaret($composer['require']['phpmailer/phpmailer'] ?? '') && $floorAtLeast($composer['require']['phpmailer/phpmailer'] ?? '', '7.5.0'), 'phpmailer constraint includes the 7.4+ security fixes');
check($isTaggedCaret($composer['require']['netcarver/textile'] ?? '') && $floorAtLeast($composer['require']['netcarver/textile'] ?? '', '4.1.10'), 'textile constraint includes the 4.1.10+ security fix');

check(is_dir($root . '/template/lib/cookieconsent2'), 'legacy cookieconsent2 assets are preserved');
check(is_dir($root . '/phpwcms-extended/phpwcms-fancyBox'), 'fancyBox extension is preserved for compatibility');
check(!is_file($root . '/template/lib/jquery/jquery-3.6.4.min.js'), 'intermediate jQuery builds are removed');
check(
    is_file($root . '/template/lib/jquery/jquery-1.12.4.min.js') && is_file($root . '/template/lib/jquery/jquery-2.2.4.min.js'),
    'latest legacy jQuery lines are preserved'
);
check(
    str_contains($default_src, "\$phpwcms['js_lib_deprecated']") && str_contains($default_src, 'enable_deprecated'),
    'legacy jQuery is listed only through js_lib_deprecated'
);

$swfobject_file = $root . '/template/lib/swfobject/swfobject.js';
check(is_file($swfobject_file), 'SWFObject is vendored locally');
$js_inc_src = (string)file_get_contents($root . '/include/inc_front/js.inc.php');
if (is_file($swfobject_file)) {
    $swfobject_hash = 'sha384-' . base64_encode(hash('sha384', (string)file_get_contents($swfobject_file), true));
    check(str_contains($js_inc_src, $swfobject_hash), 'SWFObject loader pins the vendored SRI hash');
}
check(
    str_contains($js_inc_src, "\$phpwcms['js_lib_deprecated'][\$block['jslib']]"),
    'stored legacy jslib resolves without enable_deprecated'
);

$js_default_src = (string)file_get_contents($root . '/include/inc_front/lib/js.jquery.default.php');
check(
    str_contains($js_default_src, 'phpwcms_jquery_cdn_link')
        && str_contains($js_default_src, "'integrity' => \$hashes[\$file]")
        && str_contains($js_default_src, "'crossorigin' => 'anonymous'"),
    'jQuery CDN loader emits SRI and crossorigin attributes'
);
check(
    str_contains($general_src, 'AntiXSS') && !str_contains($general_src, '@deprecated Use phpwcms_purify_html()'),
    'xss_clean() uses the maintained voku/anti-xss cleaner'
);

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
