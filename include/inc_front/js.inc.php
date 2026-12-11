<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

// Frontend JavaScript Wrapper

// set array for possible custom html head additions
$block['custom_htmlhead']   = array();

// set array to hold global onLoad and onDomReady events
$block['js_onunload']       = array();
$block['js_ondomready']     = array();
$block['js_inline']         = array();

// Set default JS library
if(empty($block['jslib'])) {
    $block['jslib'] = key($phpwcms['js_lib']);
}
// Sanitize the JavaScript library
$block['jslib'] = preg_replace('/[^a-z0-9-.]/', '', $block['jslib']);

// set if CDN can be used
define('PHPWCMS_USE_CDN', !empty($block['use_cdn']) || !empty($block['googleapi']));

// A stored legacy library stays loadable without enable_deprecated; the
// flag only controls whether it is offered in the template editor.
if (isset($phpwcms['js_lib_deprecated'][$block['jslib']])) {
    $phpwcms['js_lib'][$block['jslib']] = $phpwcms['js_lib_deprecated'][$block['jslib']];
}

// Check if the selected JavaScript library exists; try the current jQuery
// line in order so a partial or pruned installation still gets a library.
$jslib_file = PHPWCMS_ROOT . '/include/inc_front/lib/js.' . $block['jslib'] . '.inc.php';
if (!is_file($jslib_file)) {
    foreach (['jquery-3.8-migrate', 'jquery-3.8', 'jquery-3.7'] as $jslib_fallback) {
        $jslib_fallback_file = PHPWCMS_ROOT . '/include/inc_front/lib/js.' . $jslib_fallback . '.inc.php';
        if (is_file($jslib_fallback_file)) {
            $block['jslib'] = $jslib_fallback;
            $jslib_file = $jslib_fallback_file;
            break;
        }
    }
}
// include the related JavaScript library wrapper
if (is_file($jslib_file)) {
    include $jslib_file;
}
// Without any wrapper the shared helpers and a no-op loader are still needed.
if (!function_exists('initJSLib')) {
    require_once PHPWCMS_ROOT . '/include/inc_front/lib/js.jquery.default.php';
    function initJSLib() {
        // No wrapper installed: load the current jQuery line directly so
        // helpers that emit jQuery code still find the library.
        if (empty($GLOBALS['block']['custom_htmlhead']['jquery.js'])) {
            if (PHPWCMS_USE_CDN) {
                $GLOBALS['block']['custom_htmlhead']['jquery.js'] = phpwcms_jquery_cdn_link('jquery-3.8.0.min.js');
            } else {
                $GLOBALS['block']['custom_htmlhead']['jquery.js'] = getJavaScriptSourceLink(TEMPLATE_PATH . 'lib/jquery/jquery-3.8.0.min.js');
            }
        }
        return true;
    }
}

// check if selected JavaScript should be loaded permanently
if(!empty($block['jslibload'])) {
    initJSLib();
}

// check if frontend.js should be loaded always - it is  more for historic reasons
if(!empty($block['frontendjs'])) {
    initFrontendJS();
}


function initSwfObject() {
    if(empty($GLOBALS['block']['custom_htmlhead']['swfobject.js'])) {
        // Vendored SWFObject 2.2 (Flash content parts only); the CDN copy is a
        // fallback for installations that removed template/lib/swfobject/.
        $swfobject_path = TEMPLATE_PATH.'lib/swfobject/swfobject.js';
        $swfobject_attributes = [];
        if (is_file(PHPWCMS_ROOT . '/' . $swfobject_path)) {
            $swf_src = $swfobject_path;
        } else {
            $swf_src = 'https://ajax.googleapis.com/ajax/libs/swfobject/2.2/swfobject.js';
            $swfobject_attributes = [
                'integrity' => 'sha384-JO4qIitDJfdsiD2P0i3fG6TmhkLKkiTfL4oVLkVFhGs5frz71Reviytvya4wIdDW',
                'crossorigin' => 'anonymous',
            ];
        }
        $GLOBALS['block']['custom_htmlhead']['swfobject.js'] = getJavaScriptSourceLink($swf_src, '  ', $swfobject_attributes);
    }
    return TRUE;
}

function initFrontendJS() {
    $GLOBALS['block']['custom_htmlhead']['frontend.js'] = '  <script src="'.TEMPLATE_PATH.'inc_js/frontend.js"'.SCRIPT_ATTRIBUTE_TYPE.'></script>';
}

function inlineJS($js='', $prefix=' ') {
    if($js) {
        $GLOBALS['block']['js_inline'][] = $prefix.$js;
    }
}

/**
 * render <!-- JS: PluginName|my.js //Whatever text -->
 * remote script with SRI: <!-- JS: https://example.com/app.js|sha384-... -->
 */
function renderHeadJS($js) {

    if(is_array($js) && isset($js[1])) {
        $js = $js[1];
    }

    $js = trim($js);

    if(empty($js)) {
        return '';
    }

    // detect remote if `http://example.com`, `https://example.com` or `//example.com`
    $remote = str_starts_with($js, 'http') || str_starts_with($js, '//');

    // optional SRI hash after a pipe on remote URLs only: url|sha384-...
    $sri_attributes = [];
    if($remote && str_contains($js, '|sha')) {
        [$js_url, $js_sri] = explode('|', $js, 2);
        $js_sri = trim($js_sri);
        if(preg_match('/^sha(?:256|384|512)-[A-Za-z0-9+\/=]+$/', $js_sri)) {
            $js = trim($js_url);
            $sri_attributes = [
                'integrity' => $js_sri,
                'crossorigin' => 'anonymous',
            ];
        }
    }

    if(!$remote && (str_contains($js, ';') || str_contains($js, '//') || str_contains($js, '/*'))) {

        if(preg_match('/^(?:ready|domready|onload)(?:[\s:]\s*|$)/i', $js, $matches)) {
            $jsready = true;
            $js = trim(substr($js, strlen($matches[0])));
        } else {
            $jsready = false;
        }

        $key = md5($js);

        // add the same section only once
        if(!$jsready && empty($GLOBALS['block']['custom_htmlhead'][$key])) {
            $GLOBALS['block']['custom_htmlhead'][$key]  = '  <script'.SCRIPT_ATTRIBUTE_TYPE.'>' . LF . SCRIPT_CDATA_START . LF . '  ';
            $GLOBALS['block']['custom_htmlhead'][$key] .= $js;
            $GLOBALS['block']['custom_htmlhead'][$key] .= LF . SCRIPT_CDATA_END . LF . '  </script>';
        } elseif($jsready && empty($GLOBALS['block']['custom_htmlhead']['jquery_ready']['ready_'.$key])) {
            $GLOBALS['block']['custom_htmlhead']['jquery_ready']['ready_'.$key] = $js;
        }

    } elseif($js === 'initJSLib') {

        initJSLib();

    } elseif($remote || which_ext($js) === 'js') { // decide if plugin or script

            // replace {TEMPLATE}
            $js     = str_replace('{TEMPLATE}', TEMPLATE_PATH, $js);
            $GLOBALS['block']['custom_htmlhead'][md5($js)] = getJavaScriptSourceLink(html($js), '  ', $sri_attributes);

    } else {

        initJSLib();

        if(strtolower($js) !== 'initlib') {
            initJSPlugin($js);
        }
    }

    return '';

}

/**
 * Init Video JS
 */
function initVideoJs() {
    if(empty($GLOBALS['phpwcms']['video-js'])) {
        if (is_file(PHPWCMS_TEMPLATE . 'lib/video-js/video.min.js')) {
            $GLOBALS['phpwcms']['video-js'] = TEMPLATE_PATH . 'lib/video-js/';
        } else {
            $GLOBALS['phpwcms']['video-js'] = 'https://vjs.zencdn.net/8.24.2/';
        }
    } else {
        $GLOBALS['phpwcms']['video-js'] = rtrim($GLOBALS['phpwcms']['video-js'], '/') . '/';
    }
    $GLOBALS['block']['custom_htmlhead']['video-js.css'] = '  <link rel="stylesheet" type="text/css" href="' . $GLOBALS['phpwcms']['video-js'] . 'video-js.min.css" />';
}
