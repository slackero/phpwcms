<?php
// tests/core/test-template-comments.php — run: php8 tests/core/test-template-comments.php
// Global [comment] blocks and inline HTML comment resolution.

$root = dirname(__DIR__, 2);
$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$frontSource = (string)file_get_contents($root . '/include/inc_front/front.func.inc.php');
$contentSource = (string)file_get_contents($root . '/include/inc_front/content.func.inc.php');

extract_fn($frontSource, 'strip_template_comment_blocks');
extract_fn($frontSource, 'strip_template_html_comments');
extract_fn($frontSource, 'render_cnt_template');
extract_fn($frontSource, 'render_device');

check(strip_template_comment_blocks('a[comment]hidden[/comment]b') === 'ab', '[comment] block is removed');
check(strip_template_comment_blocks("a[COMMENT]multi\nline[/COMMENT]b") === 'ab', '[comment] is case-insensitive and multiline');
check(strip_template_comment_blocks('[comment]outer [comment]inner[/comment] tail[/comment]ok') === 'ok', 'nested [comment] blocks are removed');
check(strip_template_comment_blocks('keep [comment]drop[/comment] keep [comment]drop2[/comment]') === 'keep  keep ', 'multiple [comment] blocks are removed');
check(strip_template_comment_blocks('[comment]open') === '[comment]open', 'unclosed [comment] is left intact');
check(strip_template_comment_blocks('plain text') === 'plain text', 'text without comments is unchanged');
check(render_cnt_template('[comment][TITLE]{TITLE}[/TITLE][/comment]Keep', 'TITLE', 'X') === 'Keep', 'render_cnt_template strips [comment] before parsing inner tags');
check(render_device('[comment]hide [TITLE]{TITLE}[/TITLE][/comment]Keep') === 'Keep', 'render_device strips [comment] first');

check(strip_template_html_comments('<div>a<!-- note -->b</div>') === '<div>ab</div>', 'inline HTML comment is removed');
check(strip_template_html_comments("<div><!-- multi\nline --></div>") === '<div></div>', 'multiline HTML comment is removed');
check(str_contains($contentSource, 'strip_template_comment_blocks($content[\'all\'])'), 'content pipeline strips [comment] blocks');
check(str_contains($contentSource, 'strip_template_html_comments($content[\'all\'])'), 'content pipeline resolves inline HTML comments');

$preserved = [
    '<!--SECTION_START//-->',
    '<!--SECTION_END//-->',
    '<!--FORM_ERROR_START-->',
    '<!--FORM_ERROR_END-->',
    '<!-- JS: foo.js -->',
    '<!-- CSS: body { color: red; } -->',
    '<!--TWITTER:summary-->',
    '<!-- RENDER_SHOP_PAGETITLE:BEFORE -->',
    '<!--if:mobile-->',
    '<!--/if-->',
    '<!--!if:mobile-->',
    '<!--!if:default-->',
    '<!--/!if-->',
    '<!--[if !IE]>-->',
    '<!--<![endif]-->',
    '<!--[if lt IE 9]>fallback<![endif]-->',
    '<!--[endif]-->',
    '<!--#include virtual="/header.html" -->',
];
foreach ($preserved as $comment) {
    check(strip_template_html_comments($comment) === $comment, "preserves special comment $comment");
}

check(
    strip_template_html_comments('<div>ok<!-- remove --><span>x</span><!-- JS: keep --></div>') === '<div>ok<span>x</span><!-- JS: keep --></div>',
    'mixed comments: ordinary removed, special preserved'
);

$specialComment = '/^\s*(?:[A-Za-z0-9_\-]+_(?:START|END)(?:\/\/)?|(?:JS|CSS|TWITTER|RENDER_SHOP_PAGETITLE)\s*:|!?if(?:\s*:|$)|\/!?if|\[if\b|<!\[endif\]|<!\[if\b|\[endif\]|#)/i';
$setTemplateFiles = array_merge(
    glob($root . '/template/sets/*/tmpl/*.tmpl') ?: [],
    glob($root . '/template/inc_cntpart/*/*.tmpl') ?: [],
    glob($root . '/template/inc_cntpart/*/*.html') ?: [],
    glob($root . '/template/inc_cntpart/*/*/*.tmpl') ?: [],
    glob($root . '/template/inc_cntpart/*/*/*.html') ?: []
);
foreach ($setTemplateFiles as $setTemplate) {
    $setTemplateText = (string)file_get_contents($setTemplate);
    $strippedSetText = strip_template_comment_blocks($setTemplateText);
    $ordinaryComments = [];
    if (preg_match_all('/<!--(.*?)-->/s', $strippedSetText, $matches)) {
        foreach ($matches[1] as $commentInner) {
            if (!preg_match($specialComment, $commentInner)) {
                $ordinaryComments[] = trim($commentInner);
            }
        }
    }
    check($ordinaryComments === [], 'set template has no ordinary HTML comments: ' . basename($setTemplate));
    if (preg_match_all('/\[comment\](.*?)\[\/comment\]/s', $setTemplateText, $commentBlocks)) {
        foreach ($commentBlocks[1] as $blockInner) {
            check(str_starts_with($blockInner, '<!--') && str_ends_with($blockInner, '-->'), 'set [comment] block preserves HTML comment delimiters: ' . basename($setTemplate));
        }
    }
}

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}

echo "\nall checks passed\n";
