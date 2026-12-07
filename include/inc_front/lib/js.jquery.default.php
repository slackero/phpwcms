<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

/**
 * Build a jQuery CDN script tag with a pinned SRI hash.
 *
 * Only the files listed here are served from code.jquery.com. Anything else
 * returns an empty string, so a CDN request never loads an unverified copy.
 *
 * @param string $file File name below https://code.jquery.com/
 *
 * @return string Script tag or empty string for an unknown file
 */
function phpwcms_jquery_cdn_link($file) {
    static $hashes = [
        'jquery-3.7.1.min.js' => 'sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs',
        'jquery-3.7.1.slim.min.js' => 'sha384-5AkRS45j4ukf+JbWAfHL8P4onPA9p0KwwP7pUdjSQA3ss9edbJUJc/XcYAiheSSz',
        'jquery-3.8.0.min.js' => 'sha384-y+mmtWM/UTOfSHNDviSCB4KK3sjOB+d26CdhTfXdfo+iil53SyrMmplvPuHHGfaD',
        'jquery-3.8.0.slim.min.js' => 'sha384-V78UfKsTRKnoybouv82wMPQtWgGGMk49PtKNw8mgMrjzNHRloLpRruWrj4F1e0Pd',
        'jquery-4.0.0.min.js' => 'sha384-fgGyf7Mo7DURSOMnOy7ed+dkq5Job205Gnzu6QIg0BOHKaqt4D76Dt8VlDCzcMHV',
        'jquery-4.0.0.slim.min.js' => 'sha384-tcspKDb5tWvyRCOWzevlAeQgHeEzYdUHJpcgnIhcP9w4CnfD7DLAcS+k9QzLbRJO',
        'jquery-4.1.0.min.js' => 'sha384-UGSi5euAzE1p4sK41+yKs3vtdPcidmaW6fY2NUITZkjIPyMVUUYB/BV4A5Oa8uu2',
        'jquery-4.1.0.slim.min.js' => 'sha384-93zDwyBtpgzWRkh9XZg/1NkOu32G1MAPods6KLt+XmtfciH5DSFeTj7hM8xq7CFG',
        'jquery-migrate-3.6.0.min.js' => 'sha384-a0YgTr810e8x4N+PWwtWM6LKZ3H5wQFDwb6fDduP0fzXYA0d6wAG8T4flYYwjO/W',
        'jquery-migrate-4.0.2.min.js' => 'sha384-j1JGhEtpRFQa6jnqPcEWt92tLBipLPhYYJxOL/bmH3VrUmV++ZHPOXLcrjVMkuo6',
        'jquery-1.12.4.min.js' => 'sha384-nvAa0+6Qg9clwYCGGPpDQLVpLNn0fRaROjHqs13t4Ggj3Ez50XnGQqc/r8MhnRDZ',
        'jquery-2.2.4.min.js' => 'sha384-rY/jv8mMhqDabXSo+UCggqKtdmBfd3qC2/KvyTDNQ6PcUJXaxK1tMepoQda4g5vB',
        'jquery-migrate-1.4.1.min.js' => 'sha384-uQPAXWjjvZGmVjKnobPRQOCEJ0rkCNRXW1GBUsJkjw1w0K7TxLH6Z3zMX7wtx+Lf',
    ];
    if (!isset($hashes[$file])) {
        trigger_error('Unknown jQuery CDN asset: ' . $file, E_USER_WARNING);
        return '';
    }
    return getJavaScriptSourceLink(
        'https://code.jquery.com/' . $file,
        '  ',
        [
            'integrity' => $hashes[$file],
            'crossorigin' => 'anonymous',
        ]
    );
}

/**
 * Initialize Slimbox CSS and JavaScript for jQuery
 */
function initGlightbox() {
    initJSLib();
    $GLOBALS['block']['custom_htmlhead']['glightbox.css'] = '  <link href="'.TEMPLATE_PATH.'lib/glightbox/glightbox.min.css" rel="stylesheet" type="text/css" media="screen" />';
    $GLOBALS['block']['custom_htmlhead']['glightbox.js']  = getJavaScriptSourceLink(TEMPLATE_PATH.'lib/glightbox/glightbox.min.js');
    if (empty($GLOBALS['block']['custom_htmlhead']['glightbox.init'])) {
        $options = array('selector' => 'a[rel^="lightbox"]');
        if (!empty($GLOBALS['phpwcms']['glightbox_options']) && is_array($GLOBALS['phpwcms']['glightbox_options'])) {
            $options = array_merge($options, $GLOBALS['phpwcms']['glightbox_options']);
        }
        $overlayColor   = isset($options['overlayColor']) ? trim($options['overlayColor']) : null;
        $overlayOpacity = isset($options['overlayOpacity']) ? (float)$options['overlayOpacity'] : null;
        unset($options['overlayColor'], $options['overlayOpacity']);

        if ($overlayColor !== null || $overlayOpacity !== null) {
            $overlayColor   = $overlayColor ?: '#000000';
            $overlayOpacity = $overlayOpacity ?? 0.65;
            $cssColor = $overlayColor;
            if (str_starts_with($overlayColor, '#')) {
                $hex = ltrim($overlayColor, '#');
                if (strlen($hex) === 3) {
                    $r = hexdec(str_repeat($hex[0], 2));
                    $g = hexdec(str_repeat($hex[1], 2));
                    $b = hexdec(str_repeat($hex[2], 2));
                } else {
                    $r = hexdec(substr($hex, 0, 2));
                    $g = hexdec(substr($hex, 2, 2));
                    $b = hexdec(substr($hex, 4, 2));
                }
                $cssColor = 'rgba(' . $r . ', ' . $g . ', ' . $b . ', ' . $overlayOpacity . ')';
            }
            $GLOBALS['block']['custom_htmlhead']['glightbox.overlay.css'] = '  <style>.goverlay{background: ' . $cssColor . ' !important;}</style>';
        }
        $jsonOptions = json_encode($options, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $GLOBALS['block']['custom_htmlhead']['glightbox.init'] = '  <script'.SCRIPT_ATTRIBUTE_TYPE.'>' .
            LF . SCRIPT_CDATA_START . LF .
            '  document.addEventListener("DOMContentLoaded", function(){' .
            'if (typeof GLightbox === "function"){GLightbox(' . $jsonOptions . ');}});' .
            LF . SCRIPT_CDATA_END . LF . '  </script>';
    }
}

/**
 * Backward compatibility alias for initGlightbox
 */
function initSlimbox() {
    initGlightbox();
}

/**
 * Initialize Frontend Edit DomReady JavaScript
 */
function init_frontend_edit_js() {
    $GLOBALS['block']['custom_htmlhead']['frontend_edit.js'] = '  <script' . SCRIPT_ATTRIBUTE_TYPE . '>' . LF .
        '  document.addEventListener("DOMContentLoaded", function() {' . LF .
        '    var feToggle = document.getElementById("fe-link");' . LF .
        '    var feLinks = document.querySelectorAll("a.fe-link");' . LF .
        '    feLinks.forEach(function(el) { el.style.display = "none"; });' . LF .
        '    if (feToggle) {' . LF .
        '      feToggle.addEventListener("click", function() {' . LF .
        '        var isEnabled = feToggle.classList.toggle("enabled");' . LF .
        '        feToggle.classList.toggle("disabled", !isEnabled);' . LF .
        '        feLinks.forEach(function(el) { el.style.display = isEnabled ? "inline-flex" : "none"; });' . LF .
        '      });' . LF .
        '    }' . LF .
        '  });' . LF .
        '  </script>';
}

/**
 * Create JavaScript Domready Section
 */
function jsOnDomReady($js='', $return=false, $prefix='  ') {
    if($js) {
        $_js = $prefix . '<script' . SCRIPT_ATTRIBUTE_TYPE . '>' . LF . SCRIPT_CDATA_START . LF . '    ';
        if(preg_match('/(?:\$|jQuery)\s*[(.]|\bjQuery\b/', $js)) {
            initJSLib();
            $_js .= 'jQuery(function($) {' . LF . $js . LF . '    });';
        } else {
            $_js .= 'document.addEventListener(\'DOMContentLoaded\', function() {' . LF . $js . LF . '    });';
        }
        $_js .= LF . SCRIPT_CDATA_END . LF . $prefix . '</script>';

        if($return) {
            return $_js;
        }

        $GLOBALS['block']['custom_htmlhead'][] = $_js;
    }

    return true;
}

/**
 * Create JavaScript UnLoad Section
 */
function jsOnUnLoad($js='', $return=false, $prefix='  ') {
    if($js) {
        initJSLib();
        $_js  = $prefix . '<script'.SCRIPT_ATTRIBUTE_TYPE.'>'.LF.SCRIPT_CDATA_START.LF;
        $_js .= '    jQuery(window).on("unload", function(){' . LF . $js . LF . '    });';
        $_js .= LF.SCRIPT_CDATA_END.LF.$prefix.'</script>';

        if($return) {
            return $_js;
        }

        $GLOBALS['block']['custom_htmlhead'][] = $_js;
    }

    return true;
}

/**
 * Simple jQuery Plugin Loader
 */
function initJSPlugin($plugin='') {
    $plugin = 'jquery.'.$plugin.'.js';
    if(empty($GLOBALS['block']['custom_htmlhead'][$plugin])) {
        initJSLib();
        $GLOBALS['block']['custom_htmlhead'][$plugin] = getJavaScriptSourceLink(TEMPLATE_PATH.'lib/jquery/plugin/'.$plugin);
    }
    return true;
}
