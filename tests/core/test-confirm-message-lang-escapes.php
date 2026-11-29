<?php
// tests/core/test-confirm-message-lang-escapes.php — run: php8 tests/core/test-confirm-message-lang-escapes.php
// Many language files store dialog line breaks as the literal two-character
// sequence `\n` (single-quoted PHP string) and some carry HTML entities.
// Both reached the confirm dialogs as visible text. confirm_plain(),
// js_confirm_message() and confirm_text() normalise them at the output sites;
// the language data itself stays one source line per key.

$root = dirname(__DIR__, 2);

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

define('PHPWCMS_CHARSET', 'utf-8');

if (!function_exists('decode_entities')) {
    function decode_entities($text, $flags = null, $encoding = 'UTF-8') {
        if (!is_string($text) || $text === '' || !str_contains($text, '&')) {
            return (string)$text;
        }
        return html_entity_decode($text, $flags ?? ENT_QUOTES | ENT_HTML5, $encoding);
    }
}
if (!function_exists('html')) {
    function html($text, $double_encode = true) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8', $double_encode); }
}

$general = file_get_contents($root . '/include/inc_lib/general.inc.php');
$backend = file_get_contents($root . '/include/inc_lib/backend.functions.inc.php');

extract_fn($general, 'js_string');
extract_fn($backend, 'correct_charset');
extract_fn($backend, 'confirm_plain');
extract_fn($backend, 'js_confirm_message');
extract_fn($backend, 'confirm_text');
extract_fn($backend, 'html_js_confirm');

// Literal backslash-n as stored in de/en/ar/pl language files.
$literal = 'Soll der Inhaltsabschnitt wirklich ge&auml;ndert werden?\n\nBitte sind Sie &auml;u&szlig;erst vorsichtig damit!\n';

$js = js_confirm_message($literal);
check(strpos($js, 'geändert werden?\\n\\n') !== false, 'literal \\n becomes a JavaScript line break');
check(strpos($js, 'äußerst') !== false, 'entities decode to UTF-8');
check(strpos($js, '&') === false, 'no raw entity marker remains');

// Real newlines keep working.
$js = js_confirm_message("Line one\nLine two");
check(strpos($js, 'Line one\\nLine two') !== false, 'real newline survives as JavaScript line break');

// Attribute form: real newline, HTML encoded, no JS escaping.
$attr = confirm_text('حذف\r\nالآن');
check($attr === "حذف\r\nالآن", 'confirm_text expands literal \\r\\n and keeps UTF-8');
check(confirm_text('a & b') === 'a &amp; b', 'confirm_text HTML-encodes');

// Event attribute form: JS escaped first, then HTML encoded.
$attr = html_js_confirm("a'b <b>");
check(strpos($attr, '\\&#039;') !== false, 'html_js_confirm keeps the JavaScript quote escape');
check(strpos($attr, "'") === false, 'html_js_confirm leaves no raw quote for the attribute');
check(strpos($attr, '\\x3Cb\\x3E') !== false, 'html_js_confirm neutralises markup');

// Date and locale escapes in language data stay untouched.
$BL = array();
include $root . '/include/inc_lang/backend/de/lang.inc.php';
check($BL['be_fprivedit_dateformat'] === 'd.m.Y, H:i \U\h\r', 'date format escapes are untouched');

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nall checks passed\n";
