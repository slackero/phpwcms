<?php
// tests/core/test-content-part-empty-payloads.php — run: php8 tests/core/test-content-part-empty-payloads.php
// CP Images, File List, E-Card and Form Email rendered uninitialised data
// when their stored payload was empty or belonged to another content part.
// PHP 8 then raised undefined array key, explode(null) and count(null)
// warnings, and CP Images ended in a fatal error. This test includes the
// affected scripts with empty payloads and requires a warning-free result.

$root = dirname(__DIR__, 2);

define('PHPWCMS_ROOT', $root);

$failures = 0;
require_once __DIR__ . '/lib/source-fixture.php';

$captured = array();

set_error_handler(static function (int $errno, string $errstr, string $errfile, int $errline) use (&$captured): bool {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    $captured[] = $errstr . ' in ' . basename($errfile) . ':' . $errline;
    return true;
});

/**
 * Include a takeval script with a fixed database row and return $content.
 */
function takeval_content(string $root, string $script, array $row): array {
    $content = array();
    include $root . '/include/inc_lib/content/' . $script;
    return $content;
}

// --- Content Part File List ------------------------------------------------
$content = takeval_content($root, 'cnt7.takeval.inc.php', array(
    'acontent_text' => '',
    'acontent_files' => null,
    'acontent_template' => '',
    'acontent_form' => 'not a serialized value',
    'acontent_html' => '',
));
check($content['file'] === array(), 'CP File List: invalid payload becomes empty array');
check($content['file_list'] === array(''), 'CP File List: null file list explodes without error');

$content = takeval_content($root, 'cnt7.takeval.inc.php', array(
    'acontent_text' => '',
    'acontent_files' => '',
    'acontent_template' => '',
    'acontent_form' => '',
    'acontent_html' => '',
));
check($content['file'] === array(), 'CP File List: empty payload becomes empty array');

// --- Content Part E-Card ---------------------------------------------------
$content = takeval_content($root, 'cnt16.takeval.inc.php', array('acontent_form' => ''));
check($content['ecard'] === array(), 'CP E-Card: empty payload becomes empty array');

$content = takeval_content($root, 'cnt16.takeval.inc.php', array('acontent_form' => serialize(array('images' => array()))));
check(is_array($content['ecard']) && isset($content['ecard']['images']), 'CP E-Card: partial payload stays an array');

// --- Content Part Form Email (old) ----------------------------------------
$content = takeval_content($root, 'cnt10.takeval.inc.php', array('acontent_form' => ''));
check($content['form'] === array('', '', '', '', ''), 'CP Form Email: payload is padded to five values');
check($content['mailsubject'] === '', 'CP Form Email: missing subject is empty string');
check($content['mailhtml'] === 0, 'CP Form Email: missing html flag is zero');

$content = takeval_content($root, 'cnt10.takeval.inc.php', array('acontent_form' => null));
check($content['mailrecipient'] === '', 'CP Form Email: null payload does not warn');

// --- Front end: CP Form Email renderer ------------------------------------
if (!function_exists('must_filled')) {
    function must_filled($flag) { return ''; }
}
if (!function_exists('html_specialchars')) {
    function html_specialchars($text) { return $text; }
}
if (!function_exists('spacer')) {
    function spacer($w, $h) { return ''; }
}
if (!function_exists('generic_string')) {
    function generic_string($length) { return 'form'; }
}
if (!function_exists('getFormTrackingValue')) {
    function getFormTrackingValue() { return ''; }
}
if (!function_exists('headline')) {
    function headline($title, $subtitle, $template) { return ''; }
}
if (!function_exists('render_cnt_template')) {
    function render_cnt_template($template, $key, $value) { return $value; }
}
if (!function_exists('phpwcms_template_set_file')) {
    function phpwcms_template_set_file($name) { return ''; }
}
if (!function_exists('phpwcms_template_set_cntpart_file')) {
    function phpwcms_template_set_cntpart_file($type, $name) { return ''; }
}

$render_cp10 = static function (string $form) use ($root): string {
    $crow = array(
        'acontent_form' => $form,
        'acontent_title' => '',
        'acontent_subtitle' => '',
        'acontent_attr_class' => '',
        'acontent_attr_id' => '',
    );
    $template_default = array('article' => array('form_align' => ''));
    $CNT_TMP = '';
    include $root . '/include/inc_front/content/cnt10.article.inc.php';
    return $CNT_TMP;
};

$output = $render_cp10('');
check($output === '', 'CP Form Email frontend: empty payload renders nothing');

$field = base64_encode("IT|name|0|Name||||") . '#:#subject#:#to@example.com#:#Send';
$output = $render_cp10($field);
check(strpos($output, 'name="name"') !== false, 'CP Form Email frontend: short field row still renders');

// --- Front end: CP Images renderer ----------------------------------------

$render_cp2 = static function (string $form) use ($root): string {
    $crow = array(
        'acontent_form' => $form,
        'acontent_template' => '',
        'acontent_title' => '',
        'acontent_subtitle' => '',
        'acontent_id' => 1,
        'acontent_attr_class' => '',
        'acontent_attr_id' => '',
    );
    $template_default = array('article' => array(), 'classes' => array());
    $CNT_TMP = '';
    include $root . '/include/inc_front/content/cnt2.article.inc.php';
    return $CNT_TMP;
};

check($render_cp2('') === '', 'CP Images: empty payload renders nothing');
check($render_cp2(serialize(array())) === '', 'CP Images: empty serialized array renders nothing');
check($render_cp2(serialize(array('usetable' => 1))) === '', 'CP Images: settings-only payload renders nothing');
check($render_cp2(serialize(array('pos' => 1, 'images' => array()))) === '', 'CP Images: empty image list renders nothing');
check($render_cp2('garbage') === '', 'CP Images: invalid payload renders nothing');

// --- Front end: imagelisttable guard --------------------------------------
require_once $root . '/include/inc_front/img.func.inc.php';

$GLOBALS['template_default'] = array(
    'article' => array(),
    'classes' => array('image-list-table' => ''),
);

check(imagelisttable(array('images' => array(), 'usetable' => 0, 'class_image_thumb' => '')) === '', 'imagelisttable: empty list returns empty string');
check(imagelisttable(array('usetable' => 0, 'class_image_thumb' => '')) === '', 'imagelisttable: missing image list returns empty string');
check(imagelisttable(array('images' => null, 'usetable' => 0, 'class_image_thumb' => '')) === '', 'imagelisttable: null image list returns empty string');

restore_error_handler();

check(count($captured) === 0, 'no PHP warnings or deprecations were raised' . ($captured ? ': ' . implode(' | ', $captured) : ''));

if ($failures) {
    echo "\n$failures check(s) failed\n";
    exit(1);
}
echo "\nall checks passed\n";
