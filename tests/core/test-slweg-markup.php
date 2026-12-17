<?php
// tests/core/test-slweg-markup.php — run: php85 tests/core/test-slweg-markup.php
// slweg() never touches markup. clean_wysiwyg_html() strips the trailing empty
// markup an editor appends, for editor-backed fields only.

$root = dirname(__DIR__, 2);
$general = file_get_contents($root . '/include/inc_lib/general.inc.php');

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';
require_once $root . '/include/vendor/autoload.php';

extract_fn($general, 'slweg');
extract_fn($general, 'clean_wysiwyg_html');
extract_fn($general, 'wysiwyg_editor_field_id');

$html = "<div>\n    <p>Hello</p>\n    <p>World</p>\n</div>";
check(slweg($html) === $html, 'slweg keeps line breaks inside HTML');

$code = "<table>\n<?php foreach (\$rows as \$row): ?>\n<tr><td>x</td></tr>\n<?php endforeach; ?>\n</table>";
check(slweg($code) === $code, 'slweg keeps line breaks inside template code');

$inner = "<div><span></span>text</div>";
check(slweg($inner) === $inner, 'slweg keeps inner empty tags');

check(slweg("<p>text</p><br>") === "<p>text</p><br>", 'slweg keeps a trailing <br>');
check(slweg("<p>text</p><p></p>") === "<p>text</p><p></p>", 'slweg keeps a trailing empty paragraph');

check(slweg("  <p>text</p>  ") === "<p>text</p>", 'slweg trims surrounding whitespace');
check(slweg("plain text", 5) === "plain", 'slweg applies max length');
check(slweg("line one\nline two") === "line one\nline two", 'slweg keeps plain text line breaks');

check(clean_wysiwyg_html($html) === $html, 'clean_wysiwyg_html keeps line breaks inside HTML');
check(clean_wysiwyg_html($inner) === $inner, 'clean_wysiwyg_html keeps inner empty tags');

check(clean_wysiwyg_html("<p>text</p><br>") === "<p>text</p>", 'trailing <br> is stripped');
check(clean_wysiwyg_html("<p>text</p><br />") === "<p>text</p>", 'trailing <br /> is stripped');
check(clean_wysiwyg_html("<p>text</p><br/>") === "<p>text</p>", 'trailing <br/> is stripped');
check(clean_wysiwyg_html("<p>text</p><BR>") === "<p>text</p>", 'trailing uppercase <BR> is stripped');
check(clean_wysiwyg_html("<p>text</p><p></p>") === "<p>text</p>", 'trailing empty paragraph is stripped');
check(clean_wysiwyg_html("<p>text</p><p>&nbsp;</p>") === "<p>text</p>", 'trailing non-breaking paragraph is stripped');

check(clean_wysiwyg_html("  <p>text</p>  ") === "<p>text</p>", 'surrounding whitespace is trimmed');
check(clean_wysiwyg_html("plain text", 5) === "plain", 'max length is applied');

// scope of the trailing sanitizing: basic (default) or all trailing empty tags
check(clean_wysiwyg_html($inner, 0, true, 'basic') === $inner, "basic keeps <span></span>");
check(clean_wysiwyg_html($inner, 0, true, 'all') === $inner, "all keeps an inner <span></span>");
check(clean_wysiwyg_html("<div><p></p>a</div>", 0, true, 'all') === "<div><p></p>a</div>", 'all keeps an inner empty paragraph');

$trailing_span = "<p>text</p><span></span>";
$nested_empty = "<p>text</p><div><span></span></div>";
check(clean_wysiwyg_html($trailing_span, 0, true, 'all') === "<p>text</p>", 'all strips a trailing empty <span>');
check(clean_wysiwyg_html($nested_empty, 0, true, 'all') === "<p>text</p>", 'all strips nested trailing empty tags');
check(clean_wysiwyg_html("<p>text</p><textarea></textarea>", 0, true, 'all') === "<p>text</p><textarea></textarea>", 'all keeps an empty textarea');
check(clean_wysiwyg_html('<p>text</p><div class="clear"></div>', 0, true, 'all') === '<p>text</p><div class="clear"></div>', 'all keeps a class carrying empty tag');
check(clean_wysiwyg_html('<p>text</p><p style="margin:0"></p>', 0, true, 'all') === '<p>text</p><p style="margin:0"></p>', 'all keeps a style carrying empty tag');
check(clean_wysiwyg_html('<p>text</p><p data-x="1"></p>', 0, true, 'all') === '<p>text</p>', 'all strips an empty tag with other attributes');
check(clean_wysiwyg_html('<p>text</p><div data-class="x"></div>', 0, true, 'all') === '<p>text</p>', 'all strips an empty tag with a data-class attribute');
check(clean_wysiwyg_html('<p>text</p><my-widget></my-widget>', 0, true, 'all') === '<p>text</p>', 'all strips an empty custom element');
check(clean_wysiwyg_html('<p>text</p><p ></p>', 0, true, 'all') === '<p>text</p>', 'all strips an empty tag with a stray space');
check(clean_wysiwyg_html('<p>text</p><i class="fa fa-alert"></i>', 0, true, 'all') === '<p>text</p><i class="fa fa-alert"></i>', 'all keeps an empty icon');
check(clean_wysiwyg_html('<div><i class="fa fa-alert"></i></div>', 0, true, 'all') === '<div><i class="fa fa-alert"></i></div>', 'all keeps an icon inside a wrapper');
check(clean_wysiwyg_html('<td><textarea><p></p></textarea></td>', 0, true, 'all') === '<td><textarea><p></p></textarea></td>', 'all does not enter a textarea');
check(clean_wysiwyg_html('<pre><p></p></pre>', 0, true, 'all') === '<pre><p></p></pre>', 'all does not enter a pre block');
check(clean_wysiwyg_html("<div>\n<p>a</p>\n</div><p></p>", 0, true, 'all') === "<div>\n<p>a</p>\n</div>", 'all keeps line breaks');
check(clean_wysiwyg_html("<p>text</p><br>", 0, true, 'all') === "<p>text</p>", 'all strips a trailing <br>');
check(clean_wysiwyg_html("<p>text</p><br><br>", 0, true, 'basic') === "<p>text</p>", 'basic strips repeated trailing <br>');
check(clean_wysiwyg_html("<p>text</p><br>\n") === "<p>text</p>", 'a trailing newline does not block stripping');
check(slweg("  text  ", 0, false) === "  text  ", 'slweg keeps surrounding whitespace when trim is off');
check(wysiwyg_editor_field_id('customfield[0][body]') === 'customfield_0__body', 'editor field id matches the loader formula');

$GLOBALS['phpwcms'] = array('wysiwyg_strip_trailing' => 'all');
check(clean_wysiwyg_html($trailing_span) === "<p>text</p>", 'config selects all mode');
$GLOBALS['phpwcms'] = array('wysiwyg_strip_trailing' => 'basic');
check(clean_wysiwyg_html($trailing_span) === $trailing_span, 'config selects basic mode');
$GLOBALS['phpwcms'] = 'broken';
check(clean_wysiwyg_html($inner) === $inner, 'broken config falls back to basic');
unset($GLOBALS['phpwcms']);

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nAll checks passed\n";
