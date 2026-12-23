<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

use voku\helper\UTF8;

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_INCLUDE_CHECK')) {
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}
// ----------------------------------------------------------------

/**
 * Widen the installation configuration array.
 *
 * conf.inc.php and the bootstrap merge keys at runtime, so the
 * configuration is an open string-keyed array, not a fixed shape.
 * Entry scripts call this after loading the bootstrap.
 *
 * @param array<string, mixed> $config
 * @return array<string, mixed>
 */
function phpwcms_config(array $config = []) {
    return $config;
}

@ini_set('arg_separator.output', '&amp;');

if (!empty($phpwcms['php_timezone'])) {
    @date_default_timezone_set($phpwcms['php_timezone']);
}

// i18n charsets that might be accessible - in general used in MySQL
// but a few more as listed here http://www.w3.org/International/O-charset-list.html
$phpwcms['charsets'] = [
    'iso-2022-kr',
    'iso-2022-jp',
    'iso-8859-1',
    'iso-8859-2',
    'iso-8859-3',
    'iso-8859-4',
    'iso-8859-5',
    'iso-8859-6',
    'iso-8859-7',
    'iso-8859-8',
    'iso-8859-8-i',
    'iso-8859-9',
    'iso-8859-10',
    'iso-8859-11',
    'iso-8859-12',
    'iso-8859-13',
    'iso-8859-14',
    'iso-8859-15',
    'iso-10646-ucs-2',
    'windows-874',
    'windows-1250',
    'windows-1251',
    'windows-1252',
    'windows-1253',
    'windows-1254',
    'windows-1255',
    'windows-1256',
    'windows-1257',
    'windows-1258',
    'koi8-r',
    'big5',
    'gb2312',
    'us-ascii',
    'utf-16',
    'utf-8',
    'utf-7',
    'x-user-defined',
    'euc-cn',
    'euc-jp',
    'euc-kr',
    'euc-tw',
    'ks_c_5601-1987',
    'tis-620',
    'shift_jis',
];

define('PHPWCMS_CHARSET', empty($phpwcms['charset']) ? 'utf-8' : strtolower($phpwcms['charset']));

if (!empty($phpwcms['php_charset'])) {
    @ini_set('default_charset', PHPWCMS_CHARSET);
}

if (defined('CUSTOM_CONTENT_TYPE')) {
    header(CUSTOM_CONTENT_TYPE);
} else {
    header('Content-Type: text/html; charset=' . PHPWCMS_CHARSET);
    $_use_content_type = 'text/html';
}

$phpwcms['site_derived'] = $phpwcms['site'] === '';
$phpwcms['site'] = $phpwcms['site'] === '' ? get_url_origin(true) : rtrim($phpwcms['site'], '/');
$_phpwcms_site_ssl_configured = !empty($phpwcms['site_ssl_url']);
$phpwcms['site_ssl_url'] = empty($phpwcms['site_ssl_url']) ? $phpwcms['site'] : rtrim($phpwcms['site_ssl_url'], '/');
if (str_starts_with($phpwcms['site_ssl_url'], 'http:')) {
    $phpwcms['site_ssl_url'] = 'https' . substr($phpwcms['site_ssl_url'], 4);
}
$phpwcms['site_ssl_port'] = abs((int)$phpwcms['site_ssl_port']);
if ($phpwcms['site_ssl_port'] !== 443) {
    $phpwcms['site_ssl_url'] .= ':' . $phpwcms['site_ssl_port'];
}

if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
    if (str_starts_with($phpwcms['site'], 'http:')) {
        $phpwcms['site'] = $phpwcms['site_ssl_url'];
        if ($_phpwcms_site_ssl_configured) {
            // an administrator-configured SSL URL is not derived from the request
            $phpwcms['site_derived'] = false;
        }
    }
    define('PHPWCMS_SSL', true);
    define('PHPWCMS_HTTP_SCHEMA', 'https');
} else {
    define('PHPWCMS_SSL', false);
    define('PHPWCMS_HTTP_SCHEMA', 'http');
}

$phpwcms['site'] .= '/';
$phpwcms['site_ssl_url'] .= '/';

// define the real path of this phpwcms installation
// important for the script to know the real path
$phpwcms['DOC_ROOT'] = rtrim(str_replace("\\", '/', $phpwcms['DOC_ROOT']), '/');
if (empty($phpwcms['root'])) {
    $phpwcms['root'] = '';
    $phpwcms['host_root'] = '';
} else {
    $phpwcms['root'] = trim($phpwcms['root'], '/');
    $phpwcms['host_root'] = '/' . $phpwcms['root'];
    $phpwcms['DOC_ROOT'] .= '/' . $phpwcms['root'];
    $phpwcms['root'] .= '/';
}

/**
 * Session cookie name for one installation.
 *
 * The default PHP name is the same for every phpwcms installation on a host,
 * and cookies ignore the port, so two installations at different ports or
 * neighbouring paths replace each other's session on every request. The seed
 * is stable across a directory move; a configured name wins.
 *
 * @param string $configured Value from $phpwcms['session_name']
 * @param string $seed       Installation identity, normally database and prefix
 *
 * @return string Valid cookie name
 */
function phpwcms_session_name($configured = '', $seed = '') {
    $configured = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$configured);
    if ($configured !== '') {
        return $configured;
    }

    return 'PHPSESSID' . substr(md5((string)$seed), 0, 10);
}

/**
 * Apply the installation session cookie name.
 *
 * Must run before any session_start(). When a session is already active with
 * another name (session.auto_start=1 or a library started it first), the name
 * cannot be changed; report the misconfiguration once per session instead.
 *
 * @param string $configured Value from $phpwcms['session_name']
 * @param string $seed       Installation identity
 *
 * @return void
 */
function phpwcms_init_session_name($configured = '', $seed = '') {
    define('PHPWCMS_SESSION_NAME', phpwcms_session_name($configured, $seed));

    if (session_status() === PHP_SESSION_NONE) {
        session_name(PHPWCMS_SESSION_NAME);
    } elseif (session_status() === PHP_SESSION_ACTIVE && session_name() !== PHPWCMS_SESSION_NAME && empty($_SESSION['phpwcms_session_name_warned'])) {
        $_SESSION['phpwcms_session_name_warned'] = true;
        error_log('phpwcms: session was started before phpwcms initialized it (cookie name "' . session_name() . '"); other installations on this host may share the session. Set session.auto_start=0 and make sure no library starts the session earlier');
    }
}

define('PHPWCMS_ROOT', $phpwcms['DOC_ROOT']);
define('PHPWCMS_FILES', $phpwcms['file_path'] . '/');
define('PHPWCMS_BASEPATH', '/' . $phpwcms['root']);
// Per-installation session cookie name. Installations on the same host (for
// example different ports or neighbouring directories) share the default
// PHPSESSID cookie, so one backend login overwrites the other. The database
// name and prefix identify the installation independently of its directory;
// set $phpwcms['session_name'] to keep a custom name.
$phpwcms_session_seed = trim((string)($phpwcms['db_table'] ?? '') . '|' . (string)($phpwcms['db_prepend'] ?? ''));
if ($phpwcms_session_seed === '|') {
    $phpwcms_session_seed = PHPWCMS_ROOT;
    // A missing db_table/db_prepend usually means a broken configuration;
    // the path-based fallback changes when the installation is moved.
    error_log('phpwcms: db_table and db_prepend are empty; deriving the session cookie name from the installation directory');
}
phpwcms_init_session_name($phpwcms['session_name'] ?? '', $phpwcms_session_seed);
define('PHPWCMS_USER_KEY', md5(getRemoteIP() . $phpwcms['DOC_ROOT'] . $phpwcms['db_pass']));
if (empty($phpwcms['rewrite_url'])) {
    define('PHPWCMS_REWRITE', false);
    define('PHPWCMS_RESIZE_IMAGE', 'img/cmsimage.php');
} else {
    define('PHPWCMS_REWRITE', true);
    define('PHPWCMS_RESIZE_IMAGE', 'im');
}
define('PHPWCMS_REWRITE_EXT', $phpwcms['rewrite_ext'] ?? '.html');
define('PHPWCMS_ALIAS_WSLASH', !empty($phpwcms['alias_allow_slash']));
define('PHPWCMS_ALIAS_AUTO_PATH', !empty($phpwcms['alias_auto_path']) && PHPWCMS_ALIAS_WSLASH);
define('PHPWCMS_ALIAS_UTF8', !(empty($phpwcms['alias_allow_utf8']) || PHPWCMS_CHARSET !== 'utf-8'));
// maximum character length of an alias; keeps the percent-encoded URL path/GET key
// below common request line and query string limits (worst case 170 * 4 bytes * 3)
define('PHPWCMS_ALIAS_MAXLEN', max(50, min(500, (int)($phpwcms['alias_maxlength'] ?? 170))));

// Mime-Type definitions
require_once PHPWCMS_ROOT . '/include/inc_lib/mimetype.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/storage.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/revision/revision.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/whitelabel.inc.php';
require_once PHPWCMS_ROOT . '/include/vendor/autoload.php';

phpwcms_whitelabel_init($phpwcms);

phpwcms_getUserAgent();
define('BROWSER_NAME', $phpwcms['USER_AGENT']['agent']);
define('BROWSER_NUMBER', $phpwcms['USER_AGENT']['version']);
define('BROWSER_OS', $phpwcms['USER_AGENT']['platform']);
define('BROWSER_MOBILE', $phpwcms['USER_AGENT']['mobile']);
$phpwcms['file_path'] = '/' . $phpwcms['file_path'] . '/';  // "/phpwcms_filestorage/"
define('TEMPLATE_PATH', $phpwcms['templates'] . '/');
$phpwcms['templates'] = '/' . $phpwcms['templates'] . '/';  // "/phpwcms_template/"
$phpwcms['content_path'] .= '/';  // "content/"
define('CONTENT_PATH', $phpwcms['content_path']);
$phpwcms['cimage_path'] .= '/';  // "images/"
$phpwcms['ftp_path'] = '/' . $phpwcms['ftp_path'] . '/';  // "/phpwcms_ftp/"

define('PHPWCMS_TEMPLATE', PHPWCMS_ROOT . $phpwcms['templates']);
define('PHPWCMS_URL', $phpwcms['site'] . $phpwcms['root']);
$phpwcms['parse_url'] = parse_url(PHPWCMS_URL);

define('PHPWCMS_DOMAIN', $phpwcms['parse_url']['host']);
define('PHPWCMS_BASEURL', $phpwcms['parse_url']['scheme'] . '://' . $phpwcms['parse_url']['host'] . (empty($phpwcms['parse_url']['port']) || $phpwcms['parse_url']['port'] === 443 || $phpwcms['parse_url']['port'] === 80 ? '' : ':' . $phpwcms['parse_url']['port']));
define('PHPWCMS_HOST', $phpwcms['parse_url']['host'] . $phpwcms['host_root']);
if (empty($phpwcms['cdn_image_url'])) {
    define('PHPWCMS_CDN_IMAGE_URL', '');
    define('PHPWCMS_IMAGES', $phpwcms['content_path'] . $phpwcms['cimage_path']);
} else {
    $phpwcms['cdn_image_url'] = rtrim($phpwcms['cdn_image_url'], '/') . '/';
    define('PHPWCMS_CDN_IMAGE_URL', $phpwcms['cdn_image_url']);
    define('PHPWCMS_IMAGES', $phpwcms['cdn_image_url'] . $phpwcms['content_path'] . $phpwcms['cimage_path']);
}
// private storage outside the document root; writers fail closed, never into content/
$phpwcms['storage_path'] = $phpwcms['storage_path'] ?? '../phpwcms-storage';
$phpwcms_storage_root = phpwcms_storage_path((string)$phpwcms['storage_path'], PHPWCMS_ROOT);
define('PHPWCMS_STORAGE_ROOT', $phpwcms_storage_root . '/');
define('PHPWCMS_TEMP', PHPWCMS_STORAGE_ROOT . 'tmp/');
define('PHPWCMS_CACHE', PHPWCMS_STORAGE_ROOT . 'cache/');
define('PHPWCMS_BACKUP', PHPWCMS_STORAGE_ROOT . 'backup/');
define('PHPWCMS_FORM', PHPWCMS_STORAGE_ROOT . 'form/');
define('PHPWCMS_LOGDIR', PHPWCMS_STORAGE_ROOT . 'log');
$phpwcms['form_token_key'] = (string)($phpwcms['form_token_key'] ?? '');
define('PHPWCMS_FORM_TOKEN_KEY', $phpwcms['form_token_key'] !== '' ? $phpwcms['form_token_key'] : (string)$phpwcms['db_user'] . "\0" . (string)$phpwcms['db_pass']);
if (!phpwcms_storage_ensure($phpwcms_storage_root, 0700)) {
    phpwcms_storage_require($phpwcms_storage_root);
}
// the revision engine writes lock and marker files here on the first run
if (!phpwcms_storage_ensure(PHPWCMS_STORAGE_ROOT . 'tmp/', 0700)) {
    phpwcms_storage_require(PHPWCMS_STORAGE_ROOT . 'tmp/');
}
define('PHPWCMS_CONTENT', PHPWCMS_ROOT . '/' . $phpwcms['content_path']);
define('PHPWCMS_THUMB', PHPWCMS_CONTENT . $phpwcms['cimage_path']);
define('PHPWCMS_RSS', PHPWCMS_CONTENT . 'rss/');
define('PHPWCMS_STORAGE', PHPWCMS_ROOT . $phpwcms['file_path']);
define('LF', "\n");  //global new line Feed
define('FEUSER_REGKEY', empty($phpwcms['feuser_regkey']) ? 'FEUSER' : $phpwcms['feuser_regkey']);
define('RESPONSIVE_MODE', !empty($phpwcms['responsive']));
define('PHPWCMS_PRESERVE_IMAGENAME', !empty($phpwcms['preserve_image_name']));
define('PHPWCMS_IMAGE_WIDTH', $phpwcms['img_prev_width']);
define('PHPWCMS_IMAGE_HEIGHT', $phpwcms['img_prev_height']);
define('PHPWCMS_GDPR_MODE', isset($phpwcms['enable_GDPR']) && $phpwcms['enable_GDPR']);
define('PHPWCMS_WEBP', !empty($phpwcms['webp_enable']) && !empty($phpwcms['USER_AGENT']['webp']));
define('PHPWCMS_QUALITY', PHPWCMS_WEBP ? $phpwcms['webp_quality'] : $phpwcms['jpg_quality']);
define('PHPWCMS_RESIZE_ANIMATED_GIF', !isset($phpwcms['resize_animated_gif']) || $phpwcms['resize_animated_gif']);
define('PHPWCMS_PASS_IGNORE', 'data-form-type="other" data-1p-ignore data-lpignore="true" data-bwignore="true" data-protonpass-ignore="true" data-keepassxc-ignore="true"');
if (!defined('IMAGETYPE_AVIF')) {
    define('IMAGETYPE_AVIF', 19);
}

if (function_exists('mb_substr')) {
    define('MB_SAFE', true); //mbstring safe - better to do a check here
} else {
    define('MB_SAFE', false);

    function mb_substr($str = '', $start = 0, $length = null, $encoding = '') {
        if ($length !== null) {
            return phpwcms_seems_utf8($str) ? mb_convert_encoding(substr(mb_convert_encoding($str, PHPWCMS_CHARSET), $start, $length), 'UTF-8') : substr($str, $start, $length);
        }

        if (phpwcms_seems_utf8($str)) {
            return mb_convert_encoding(substr(mb_convert_encoding($str, PHPWCMS_CHARSET), $start), 'UTF-8');
        }

        return substr($str, $start);
    }

    function mb_strlen($str = '', $encoding = '') {
        return strlen(phpwcms_seems_utf8($str) ? mb_convert_encoding($str, PHPWCMS_CHARSET) : $str);
    }

    // fallback for mb_convert_encoding()
    function mb_convert_encoding($string = '', $out_charset = 'utf-8', $in_charset = 'utf-8') {
        if (strtolower($in_charset) === 'utf-16be') {
            $in_charset = 'utf-8';
        }
        if (strtolower($out_charset) === 'utf-16be') {
            $out_charset = 'utf-8';
        }

        return makeCharsetConversion($string, $in_charset, $out_charset);
    }
}

$phpwcms['modules'] = [];
$phpwcms['modules_fe_render'] = [];
$phpwcms['modules_fe_init'] = [];

$phpwcms['img_list_width']  = empty($phpwcms['img_list_width']) ? 160 : (int)$phpwcms['img_list_width'];
$phpwcms['img_list_height'] = empty($phpwcms['img_list_height']) ? 100 : (int)$phpwcms['img_list_height'];
$phpwcms['img_prev_width']  = empty($phpwcms['img_prev_width']) ? 978 : (int)$phpwcms['img_prev_width'];
$phpwcms['img_prev_height'] = empty($phpwcms['img_prev_height']) ? 734 : (int)$phpwcms['img_prev_height'];

// 2011-12-27
// Changed Image Manipulation class to CodeIgniter based class
// which supports GD, GD2, ImageMagick and NetPBM
if (isset($phpwcms['image_library'])) {

    $phpwcms['image_library'] = strtolower($phpwcms['image_library']);
    $phpwcms['library_path'] = empty($phpwcms['library_path']) ? '' : $phpwcms['library_path'];

    if (!in_array($phpwcms['image_library'], ['gd2', 'imagick', 'imagemagick', 'gm', 'graphicsmagick', 'netpbm'])) {
        $phpwcms['image_library'] = 'gd2';
    }
// Fallback to old setting
} else {

    $phpwcms['image_library'] = empty($phpwcms['imagick']) ? 'gd2' : 'imagemagick';
    $phpwcms['library_path'] = empty($phpwcms['imagick_path']) ? '' : str_replace('//', '/', str_replace("\\", '/', $phpwcms['imagick_path'] . '/'));

    unset($phpwcms['imagick_path'], $phpwcms['imagick']);
}

// Set default colorspace in General RGB or sRGB
if (empty($phpwcms['im_fix_colorspace'])) {
    $phpwcms['im_fix_colorspace'] = 'RGB';
}
$phpwcms['colorspace'] = $phpwcms['im_fix_colorspace'];

if (empty($phpwcms['SMTP_MAILER'])) {
    $phpwcms['SMTP_MAILER'] = 'mail';
}
if (empty($phpwcms['SMTP_FROM_EMAIL'])) {
    $phpwcms['SMTP_FROM_EMAIL'] = $phpwcms['admin_email'];
}

$phpwcms['default_lang'] = strtolower($phpwcms['default_lang']);
$phpwcms['DOCTYPE_LANG'] = empty($phpwcms['DOCTYPE_LANG']) ? $phpwcms['default_lang'] : strtolower(trim($phpwcms['DOCTYPE_LANG']));

$phpwcms['js_lib_default'] = [
    'jQuery' => '-',
        'jquery-4.1' => 'jQuery 4.1.0',
        'jquery-4.1-migrate' => 'jQuery 4.1.0 + Migrate 4.0.2',
        'jquery-4.1-slim' => 'jQuery Slim 4.1.0',
        'jquery-4.0' => 'jQuery 4.0.0',
        'jquery-4.0-migrate' => 'jQuery 4.0.0 + Migrate 4.0.2',
        'jquery-4.0-slim' => 'jQuery Slim 4.0.0',
        'jquery-3.8' => 'jQuery 3.8.0',
        'jquery-3.8-migrate' => 'jQuery 3.8.0 + Migrate 3.6.0',
        'jquery-3.8-slim' => 'jQuery Slim 3.8.0',
        'jquery-3.7' => 'jQuery 3.7.1',
        'jquery-3.7-migrate' => 'jQuery 3.7.1 + Migrate 3.6.0',
        'jquery-3.7-slim' => 'jQuery Slim 3.7.1',
];
$phpwcms['js_lib_deprecated'] = [
    'jQuery Legacy' => '-',
        'jquery-2.2' => 'jQuery 2.2.4',
        'jquery-2.2-migrate' => 'jQuery 2.2.4 + Migrate 1.4.1',
        'jquery-1.12' => 'jQuery 1.12.4',
        'jquery-1.12-migrate' => 'jQuery 1.12.4 + Migrate 1.4.1',
];

$phpwcms['js_lib'] = isset($phpwcms['js_lib']) ? array_merge($phpwcms['js_lib_default'], $phpwcms['js_lib']) : $phpwcms['js_lib_default'];

if (!empty($phpwcms['enable_deprecated'])) {
    $phpwcms['js_lib'] = array_merge($phpwcms['js_lib'], $phpwcms['js_lib_deprecated']);
}

if (!isset($phpwcms['glightbox_options']) || !is_array($phpwcms['glightbox_options'])) {
    $phpwcms['glightbox_options'] = [];
}

$phpwcms['default_template_classes'] = [
    'link-top' => 'link-top',
    'link-internal' => 'link-internal',
    'link-external' => 'link-external',
    'link-rss' => 'link-rss',
    'link-back' => 'link-back',
    'link-anchor' => 'link-anchor',
    'link-email' => 'link-email',
    'link-bookmark' => 'link-bookmark',
    'spaceholder' => 'spaceholder',
    'spaceholder-cp-after' => 'spaceAfterCP',
    'spaceholder-cp-before' => 'spaceBeforeCP',
    'img-list-right' => 'img-list-right',
    'search-nextprev' => 'search-nextprev',
    'search-result' => 'search-result',
    'search-result-item' => 'search-result-item',
    'article-list-paginate' => 'article-list-paginate',
    'tab-container' => 'tab-container',
    'tab-navigation' => 'tab-navigation',
    'tab-first' => 'tab-first',
    'tab-last' => 'tab-last',
    'tab-content' => 'tab-content',
    'tab-content-item' => 'tab-content-item',
    'tab-container-clear' => '', //tab-container-clear
    'tab-item' => 'tab-item',
    'navlist-sub_ul_true' => 'sub_ul_true',
    'navlist-sub_ul' => 'sub_ul',
    'navlist-sub_no' => 'sub_no',
    'navlist-sub_first' => 'sub_first',
    'navlist-sub_last' => 'sub_last',
    'navlist-sub_parent' => 'sub_parent',
    'navlist-asub_no' => 'asub_no',
    'navlist-asub_first' => 'asub_first',
    'navlist-asub_last' => 'asub_last',
    'navlist-link-class' => 'nav-link',
    'navlist-navLevel' => 'nav-level-',
    'navlist-bs-link' => 'nav-link',
    'navlist-bs-dropdown' => 'dropdown',
    'navlist-bs-dropdown-toggle' => 'dropdown-toggle',
    'breadcrumb-active' => 'active',
    'cp-anchor' => 'anchor-cp',
    'jump-anchor' => 'anchor-article',
    'image-thumb' => 'image-thumb',
    'image-center-center' => 'image-center-center',
    'image-center-horizontal' => 'image-center-horizontal',
    'image-center-vertical' => 'image-center-vertical',
    'image-article-summary' => 'image-article-summary',
    'image-article-list' => 'image-article-list',
    'image-wrapper' => 'image-wrapper',
    'image-link' => 'image-link',
    'image-zoom' => 'image-zoom',
    'image-lightbox' => 'image-lightbox',
    'imgtxt-top-left' => 'imgtxt-top-left',
    'imgtxt-top-center' => 'imgtxt-top-center',
    'imgtxt-top-right' => 'imgtxt-top-right',
    'imgtxt-bottom-left' => 'imgtxt-bottom-left',
    'imgtxt-bottom-center' => 'imgtxt-bottom-center',
    'imgtxt-bottom-right' => 'imgtxt-bottom-right',
    'imgtxt-left' => 'imgtxt-left',
    'imgtxt-right' => 'imgtxt-right',
    'imgtxt-column-left' => 'imgtxt-column-left',
    'imgtxt-column-right' => 'imgtxt-column-right',
    'imgtxt-column-left-image' => 'imgtxt-column-left-image',
    'imgtxt-column-right-image' => 'imgtxt-column-right-image',
    'imgtxt-column-left-text' => 'imgtxt-column-left-text',
    'imgtxt-column-right-text' => 'imgtxt-column-right-text',
    'copyright' => 'copyright',
    'image-list-table' => 'image-list-table-',
    'link-article-listing' => 'article-listing',
    'link-print' => 'print',
    'link-print-pdf' => 'print-pdf',
    'imgtable-top-left' => 'imgtable-top-left',
    'imgtable-top-center' => 'imgtable-top-center',
    'imgtable-top-right' => 'imgtable-top-right',
    'imgtable-bottom-left' => 'imgtable-bottom-left',
    'imgtable-bottom-center' => 'imgtable-bottom-center',
    'imgtable-bottom-right' => 'imgtable-bottom-right',
    'imgtable-left' => 'imgtable-left',
    'imgtable-right' => 'imgtable-right',
    'cpgroup-container' => 'cpgroup-container',
    'cpgroup-title' => 'cpgroup-title',
    'cpgroup-first' => 'cpgroup-first',
    'cpgroup-last' => 'cpgroup-last',
    'cpgroup' => 'cpgroup',
    'cpgroup-container-clear' => '', //cpgroup-container-clear
    'cpgroup-content' => 'cpgroup-content',
    'shop-category-menu' => 'shop-categories',
    'shop-products-menu' => 'shop-products',
    'cp-paginate-link' => 'page-link',
    'cp-paginate-link-active' => 'page-link active',
    'cp-paginate-link-disabled' => 'page-link disabled',
    'search-paginate-link' => 'page-link',
    'search-paginate-link-active' => 'page-link active',
    'search-paginate-link-disabled' => 'page-link disabled',
    'newsletter-table' => 'table table-newsletter',
    'newsletter-table-subscription' => 'table table-subscriptions',
    'newsletter-input-email' => 'form-control',
    'newsletter-input-name' => 'form-control',
    'newsletter-checkbox-item' => 'row g-2-checkbox',
    'newsletter-submit-button' => 'btn btn-primary',
];

$phpwcms['search_highlight'] = [
    'prefix' => '<mark class="highlight">',
    'suffix' => '</mark>',
];

$phpwcms['default_template_attributes'] = [
    'navlist-bs-dropdown-data' => 'data-bs-toggle="dropdown"',
    'navlist-bs-dropdown-caret' => '',
    'cpgroup' => 'data', // data = <span>, href = <a>
    'cp-paginate' => [
        'wrap-prefix' => '<ul class="pagination">',
        'wrap-suffix' => '</ul>',
        'link-prefix' => '<li class="page-item">',
        'link-suffix' => '</li>',
        'value-prefix' => '',
        'value-suffix' => '',
        'href-disabled' => '',
    ],
    'data-gallery' => 'gallery',
];

if (empty($phpwcms['allowed_upload_ext'])) {
    $phpwcms['allowed_upload_ext'] = [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'avif',
        'gif',
        'tif',
        'tiff',
        'bmp',
        'pic',
        'psd',
        'eps',
        'ai',
        'svg',
        'pdf',
        'ps',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'odt',
        'odm',
        'odg',
        'ods',
        'odp',
        'odf',
        'odc',
        'odb',
        'sxw',
        'sxc',
        'sxi',
        'csv',
        'txt',
        'rtf',
        'html',
        'xml',
        'ini',
        'sql',
        'db',
        'zip',
        'rar',
        '7z',
        's7z',
        'dmg',
        'bz2',
        'gz',
        'tar',
        'tgz',
        'mkv',
        'webm',
        'vob',
        'ogg',
        'ogv',
        'oga',
        'mov',
        'qt',
        'wmv',
        'wav',
        'aif',
        'aac',
        'mp3',
        'mpg',
        'mpeg',
        'mp4',
        'm4p',
        'm4a',
        'm4v',
        'flv',
        'f4v',
        'f4p',
        'f4a',
        'f4b',
    ];
}

if (!isset($phpwcms['preserve_getVar'])) {
    $phpwcms['preserve_getVar'] = [];
}
if (!isset($phpwcms['global_unregister_getVar'])) {
    /**
     * This var can be overwritten in conf.inc.php
     */
    $phpwcms['global_unregister_getVar'] = [
        'page',
        'listpage',
        'newsdetail',
        'newspage',
        'glossary',
        'glossaryid',
        'glossarytitle',
        'shop_detail',
        'shop_cat',
        'shop_cart',
        'gallery',
        'subgallery',
        'fmp',
    ];
}
if (is_array($phpwcms['preserve_getVar']) && count($phpwcms['preserve_getVar'])) {
    $phpwcms['global_unregister_getVar'] = array_diff($phpwcms['global_unregister_getVar'], $phpwcms['preserve_getVar']);
}

/**
 * HTML Mode and document type
 */
if (empty($phpwcms['mode_XHTML'])) {

    $phpwcms['mode_XHTML'] = 0;

    define('PHPWCMS_DOCTYPE', '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd">' . LF . '%s<html%s%s>%s' . LF . '<head>%s%s');
    define('SCRIPT_ATTRIBUTE_TYPE', ' type="text/javascript"');
    define('SCRIPT_CDATA_START', '');
    define('SCRIPT_CDATA_END', '');
    define('HTML_TAG_CLOSE', '>');
    define('XHTML_MODE', false);
    define('PHPWCMS_DOCTYPE_LANG', ' lang="{DOCTYPE_LANG}"');
    define('HTML5_MODE', false);

} elseif ($phpwcms['mode_XHTML'] == 2) {

    define('PHPWCMS_DOCTYPE', '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">' . LF . '%s<html xmlns="http://www.w3.org/1999/xhtml"%s%s>%s' . LF . '<head>%s%s');
    define('SCRIPT_ATTRIBUTE_TYPE', ' type="text/javascript"');
    define('SCRIPT_CDATA_START', '  /* <![CDATA[ */');
    define('SCRIPT_CDATA_END', '  /* ]]> */');
    define('HTML_TAG_CLOSE', ' />');
    define('XHTML_MODE', true);
    define('PHPWCMS_DOCTYPE_LANG', ' xml:lang="{DOCTYPE_LANG}" lang="{DOCTYPE_LANG}"');
    define('HTML5_MODE', false);

} elseif ($phpwcms['mode_XHTML'] == 3) {

    define('PHPWCMS_DOCTYPE', '<!DOCTYPE html>' . LF . '%s<html%s%s>%s' . LF . '<head>%s%s');
    define('SCRIPT_ATTRIBUTE_TYPE', '');
    define('SCRIPT_CDATA_START', '');
    define('SCRIPT_CDATA_END', '');
    define('HTML_TAG_CLOSE', '>');
    define('XHTML_MODE', true);
    define('PHPWCMS_DOCTYPE_LANG', ' lang="{DOCTYPE_LANG}"');
    define('HTML5_MODE', true);
} else {

    $phpwcms['mode_XHTML'] = 1;

    define('PHPWCMS_DOCTYPE', '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">' . LF . '%s<html xmlns="http://www.w3.org/1999/xhtml"%s%s>%s' . LF . '<head>%s%s');
    define('SCRIPT_ATTRIBUTE_TYPE', ' type="text/javascript"');
    define('SCRIPT_CDATA_START', '  <!-- ');
    define('SCRIPT_CDATA_END', '  -->');
    define('HTML_TAG_CLOSE', ' />');
    define('XHTML_MODE', true);
    define('PHPWCMS_DOCTYPE_LANG', ' xml:lang="{DOCTYPE_LANG}" lang="{DOCTYPE_LANG}"');
    define('HTML5_MODE', false);
}

$phpwcms['htmlhead_inject_prefix'] = '';
$phpwcms['htmlhead_inject_suffix'] = '';
$phpwcms['htmlhead_inject'] = '';

if (is_whitelabel()) {
    $whitelabel_comment = '    ' . html_specialchars($phpwcms['whitelabel']['brand_name']);
    $whitelabel_copyright = get_brand_copyright();
    if ($whitelabel_copyright) {
        $whitelabel_comment .= LF . '    ' . \voku\helper\UTF8::html_entity_decode(\voku\helper\UTF8::strip_tags($whitelabel_copyright));
    }
    $whitelabel_url = get_brand_url();
    if ($whitelabel_url) {
        $whitelabel_comment .= LF . '    ' . $whitelabel_url;
    }
    define('PHPWCMS_HEADER_COMMENT', '
  <!--%s
' . $whitelabel_comment . '
  -->
');
} else {
    define('PHPWCMS_HEADER_COMMENT', '
  <!--%s
    phpwcms | free open source content management system
    created by Oliver Georgi (oliver at phpwcms dot de) and licensed under GNU/GPL.
    phpwcms is copyright 2002-' . date('Y') . ' of Oliver Georgi. Extensions are copyright of
    their respective owners. Visit project page for details: http://www.phpwcms.org/
  -->
');
}

if (empty($phpwcms['lazy_loading']) || !in_array($phpwcms['lazy_loading'], ['lazy', 'eager', 'auto'])) {
    define('PHPWCMS_LAZY_LOADING', '');
} else {
    define('PHPWCMS_LAZY_LOADING', ' loading="' . $phpwcms['lazy_loading'] . '" decoding="async"');
}

// Todo: Later remove these
$phpwcms['release'] = PHPWCMS_VERSION;
$phpwcms['release_date'] = PHPWCMS_RELEASE_DATE;
$phpwcms['revision'] = PHPWCMS_REVISION;

// We need a global var for callback functions, mainly dates
$phpwcms['callback'] = null;

$translate = [];

// -------------------------------------------------------------

function removeSessionName($str = '') {
    // is used to remove all &hashID=...
    // not useful when when storing in cache
    // because it stores unnecessary session IDs too
    $sessName = session_name();
    if ($sessName) {
        $str = preg_replace('/[&|\?]{0,1}' . $sessName . '=[a-zA-Z0-9]{1,}/', '', $str);
    }

    return $str;
}

function dumpVar($var, $commented = false) {
    //just a simple funcction returning formatted print_r()
    if ($commented === 1) {
        echo LF . '<!--' . LF;
        print_r($var);
        echo LF . '//-->' . LF;
        return null;
    }

    if ($commented === 2) {
        return '<pre>' . html(print_r($var, true)) . '</pre>';
    }

    echo '<pre>';
    echo html(print_r($var, true));
    echo '</pre>';
    return null;
}

function buildGlobalGET($return = '') {
    // build internal array containing all GET values
    // and remove session from this array
    $GLOBALS['_getVar'] = [];

    $_queryVal = empty($_SERVER['QUERY_STRING']) ? [] : explode('&', remove_unsecure_rptags($_SERVER['QUERY_STRING']));
    $_queryCount = count($_queryVal);
    $_getCount = is_array($_GET) ? count($_GET) : 0;

    if ($_getCount && $_getCount >= $_queryCount) {

        // solve the problem that dots inside alias can get lost using GET variable
        if (!empty($_queryVal[0]) && str_contains($_queryVal[0], '.')) {
            array_shift($_GET);
            $_GET = [$_queryVal[0] => ''] + $_GET;
        }

        $GLOBALS['_getVar'] = $_GET;
    } elseif ($_queryCount) {
        foreach ($_queryVal as $value) {
            $key = explode('=', $value);
            $val = empty($key[1]) ? '' : $key[1];
            $key = $key[0];
            $GLOBALS['_getVar'][$key] = $val;
        }
    }

    reset($GLOBALS['_getVar']);
    $_getVar_first = key($GLOBALS['_getVar']);

    unset(
        $_GET[session_name()],
        $GLOBALS['_getVar'][session_name()],
        $GLOBALS['_getVar']['']
    );

    if (!empty($GLOBALS['phpwcms']['unregister_getVar']) && is_array($GLOBALS['phpwcms']['unregister_getVar'])) {
        foreach ($GLOBALS['phpwcms']['unregister_getVar'] as $key) {
            unset($GLOBALS['_getVar'][$key]);
        }
    }

    if ($_getVar_first && $GLOBALS['_getVar'][$_getVar_first] === '') {
        unset($GLOBALS['_getVar'][$_getVar_first]);
        $_getVar_first = trim($_getVar_first, " \t\n\r\0\x0B/"); // cleanup alias
        $GLOBALS['_getVar'] = [$_getVar_first => ''] + $GLOBALS['_getVar'];
    }

    if ($return === 'getQuery') {
        return returnGlobalGET_QueryString('htmlentities');
    }

    return null;
}

// build phpwcms specific relative url
function rel_url($add = [], $remove = [], $id_alias = '', $format = 'htmlspecialchars', $glue = '&', $bind = '=') {
    $query = returnGlobalGET_QueryString($format, $add, $remove, $id_alias, $glue, $bind);
    if (empty($query)) {
        return PHPWCMS_URL;
    }
    $index = PHPWCMS_REWRITE ? '' : 'index.php';

    return $index . $query;
}

// build phpwcms specific absolute url
function abs_url($add = [], $remove = [], $id_alias = '', $format = 'htmlspecialchars', $glue = '&', $bind = '=') {
    $query = returnGlobalGET_QueryString($format, $add, $remove, $id_alias, $glue, $bind);
    $index = PHPWCMS_REWRITE ? '' : 'index.php';

    return PHPWCMS_URL . $index . $query;
}

// build a URL query string based on current values
function returnGlobalGET_QueryString($format = '', $add = [], $remove = [], $id_alias = '', $glue = '&', $bind = '=', $query_string_separator = '?') {

    $queryString = [];
    if (empty($GLOBALS['_getVar']) || $remove === true) {
        $remove = []; // force URL without any get parameter
        if ($id_alias === '' && count($GLOBALS['_getVar'])) {
            reset($GLOBALS['_getVar']);
            $_getVarTemp = [key($GLOBALS['_getVar']) => current($GLOBALS['_getVar'])];
        } else {
            $_getVarTemp = [];
        }
    } else {
        $_getVarTemp = $GLOBALS['_getVar'];
    }

    // replace first value with $id_alias
    if ($id_alias !== '') {

        $id_alias = explode($bind, $id_alias, 2);
        $id_alias[0] = trim($id_alias[0]);

        if ($id_alias[0] !== '') {
            $id_alias[1] = isset($id_alias[1]) ? trim($id_alias[1]) : '';
            if (count($_getVarTemp)) {
                array_shift($_getVarTemp);
                $_getVarTemp = [$id_alias[0] => $id_alias[1]] + $_getVarTemp;
            } else {
                $_getVarTemp = [$id_alias[0] => $id_alias[1]];
            }
        }
    }

    if (is_array($remove) && count($remove)) {
        if (count($GLOBALS['phpwcms']['global_unregister_getVar'])) {
            $remove = array_merge($remove, $GLOBALS['phpwcms']['global_unregister_getVar']);
        }
    } else {
        $remove = $GLOBALS['phpwcms']['global_unregister_getVar'];
    }

    if (count($remove)) {
        foreach ($remove as $value) {
            unset($_getVarTemp[$value]);
        }
    }

    // Remove all GET vars having no value except the alias
    if (!empty($GLOBALS['phpwcms']['remove_empty_get_vars']) && count($_getVarTemp)) {
        $items = array_keys($_getVarTemp); // get all indexes first
        unset($items[0]); // delete the first = alias
        // Search all empty GET values and remove
        if (count($items)) {
            foreach ($items as $index) {
                if ($_getVarTemp[$index] === '') {
                    unset($_getVarTemp[$index]);
                }
            }
        }
    }

    $pairs = is_array($add) && count($add) ? array_merge($_getVarTemp, $add) : $_getVarTemp;

    switch ($format) {

        case 'htmlentities':
            $glue = html_entities($glue);
            $funct = 'getQueryString_htmlentities';
            break;

        case 'htmlspecialchars':
            $glue = html($glue);
            $funct = 'getQueryString_htmlspecialchars';
            break;

        case 'urlencode':
            $funct = 'getQueryString_urlencode';
            break;

        case 'rawurlencode':
            $funct = 'getQueryString_rawurlencode';
            break;

        default:
            $funct = 'getQueryString_default';
    }

    if (count($pairs)) {

        $c = 0;
        $rewrite = '';

        foreach ($pairs as $key => $value) {

            $c++;

            if ($c === 1 && PHPWCMS_REWRITE) {

                if ($key !== '') {
                    $rewrite = $funct($key, $value, $bind) . PHPWCMS_REWRITE_EXT;
                }

                continue;
            }

            $queryString[] = $funct($key, $value, $bind);
        }

        $queryString = count($queryString) ? ($query_string_separator . implode($glue, $queryString)) : '';

        return $rewrite . $queryString;
    }

    return '';
}

function getQueryString_htmlentities($key = '', $value = '', $bind = '=') {
    if ($value !== '') {
        return html_entities(urlencode($key) . $bind . str_replace('%2C', ',', urlencode($value)));
    }

    if (PHPWCMS_ALIAS_WSLASH) {
        return html_entities(str_replace('%2F', '/', urlencode($key)));
    }

    return html_entities(urlencode($key));
}

function getQueryString_htmlspecialchars($key = '', $value = '', $bind = '=') {
    if ($value !== '') {
        return html(urlencode($key) . $bind . str_replace('%2C', ',', urlencode($value)));
    }

    if (PHPWCMS_ALIAS_WSLASH) {
        return html(str_replace('%2F', '/', urlencode($key)));
    }

    return html(urlencode($key));
}

function getQueryString_urlencode($key = '', $value = '', $bind = '=') {
    if ($value !== '') {
        return urlencode($key) . $bind . urlencode($value);
    }

    if (PHPWCMS_ALIAS_WSLASH) {
        return str_replace('%2F', '/', urlencode($key));
    }

    return urlencode($key);
}

function getQueryString_rawurlencode($key = '', $value = '', $bind = '=') {
    if ($value !== '') {
        return rawurlencode($key) . $bind . rawurlencode($value);
    }

    if (PHPWCMS_ALIAS_WSLASH) {
        return str_replace('%2F', '/', rawurlencode($key));
    }

    return rawurlencode($key);
}

function getQueryString_default($key = '', $value = '', $bind = '=') {
    if ($value !== '') {
        return $key . $bind . $value;
    }

    return $key;
}

function cleanupPOSTandGET() {
    // remove possible unsecure PHP replacement tags in GET and POST vars
    if (isset($_POST) && count($_POST)) {
        foreach ($_POST as $key => $value) {
            if (!is_array($value)) {
                $_POST[$key] = remove_unsecure_rptags($value);
            }
        }
    }
    if (isset($_GET) && count($_GET)) {
        foreach ($_GET as $key => $value) {
            $_GET[$key] = remove_unsecure_rptags($value);
        }
    }
}

function remove_unsecure_rptags($check) {
    // remove special replacement tags for security reasons
    // bc input fields can be used for code injection
    if (!is_string($check)) {
        return $check;
    }

    do {
        $before = $check;
        $check = preg_replace(['/\{PHP:.*?\}/i', '/\{PHPVAR:.*?\}[\r\n]*/si', '/\[PHP\].*?\[\/PHP\][\r\n]*/si', '/\{URL:.*?\}/i'], '', $check);
        $check = str_ireplace(['[PHP]', '[/PHP]', '{PHP:', '{PHPVAR:', '{URL:'], '', (string)$check);
    } while ($check !== $before);

    return $check;
}

/**
 * Send HTTP Header
 *
 * @link http://www.iana.org/assignments/http-status-codes/http-status-codes.xhtml
 * @access public
 *
 * @param string $target (default: '')
 * @param int $type (default: 0)
 * @param bool $session_close (default: true)
 *
 * @return void
 */
function headerRedirect($target = '', $type = 0, $session_close = true) {
    if ($session_close && isset($_SESSION)) {
        session_write_close();
    }
    switch ($type) {
        case 200:
            header('HTTP/1.1 200 OK');
            break;
        case 301:
            header('HTTP/1.1 301 Moved Permanently');
            break;
        case 302:
            header('HTTP/1.1 302 Found');
            break;
        case 307:
            header('HTTP/1.1 307 Temporary Redirect');
            break;
        case 401:
            header('HTTP/1.1 401 Authorization Required');
            break;
        case 403:
            header('HTTP/1.1 403 Forbidden');
            break;
        case 404:
            header('HTTP/1.1 404 Not Found');
            break;
        case 503:
            header('HTTP/1.1 503 Service Unavailable');
            break;
    }
    if ($target !== '') {
        header('Location: ' . $target);
        exit();
    }
}

function _initSession() {
    if (session_status() === PHP_SESSION_NONE) {
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.use_only_cookies', '1');
        session_name(PHPWCMS_SESSION_NAME);
    }
    $GLOBALS['phpwcms']['session_cookie_params'] = session_get_cookie_params();
    $GLOBALS['phpwcms']['session_cookie_params']['httponly'] = empty($GLOBALS['phpwcms']['session.cookie_httponly.off']);
    $GLOBALS['phpwcms']['session_cookie_params']['domain'] = $GLOBALS['phpwcms']['parse_url']['host'];
    $GLOBALS['phpwcms']['session_cookie_params']['path'] = PHPWCMS_BASEPATH;
    $GLOBALS['phpwcms']['session_cookie_params']['secure'] = PHPWCMS_SSL;
    if(isset($GLOBALS['phpwcms']['session.cookie_samesite'])) {
        $GLOBALS['phpwcms']['session_cookie_params']['samesite'] = $GLOBALS['phpwcms']['session.cookie_samesite'];
    } elseif(empty($GLOBALS['phpwcms']['session_cookie_params']['samesite'])) {
        // default Lax — SameSite=None would require Secure and is rejected
        // by browsers otherwise, dropping the session cookie on non-SSL
        $GLOBALS['phpwcms']['session_cookie_params']['samesite'] = 'Lax';
    }
    @session_set_cookie_params($GLOBALS['phpwcms']['session_cookie_params']);

    // Drop the shared PHPSESSID cookie older versions set for this
    // installation, so the browser stops sending an unused session id.
    if (session_name() !== 'PHPSESSID' && !empty($_COOKIE['PHPSESSID']) && !headers_sent()) {
        setcookie('PHPSESSID', '', [
            'expires' => time() - 3600,
            'path' => $GLOBALS['phpwcms']['session_cookie_params']['path'],
            'domain' => $GLOBALS['phpwcms']['session_cookie_params']['domain'],
            'secure' => (bool)$GLOBALS['phpwcms']['session_cookie_params']['secure'],
            'httponly' => (bool)$GLOBALS['phpwcms']['session_cookie_params']['httponly'],
            'samesite' => $GLOBALS['phpwcms']['session_cookie_params']['samesite'],
        ]);
    }

    if (!session_id()) {
        session_start();
    }
    if (empty($_SESSION['phpwcmsSessionInit']) && function_exists('session_regenerate_id')) {
        session_regenerate_id(true);
        $_SESSION['phpwcmsSessionInit'] = true;
    }

    return session_id();
}

/**
 * Check a single IP against a CIDR range, or against a bare IP.
 * IPv4 and IPv6 are both supported; both sides must be the same family.
 * Anything unparseable returns false, so a malformed range never widens
 * the match.
 *
 * @param string $ip
 * @param string $cidr
 *
 * @return bool
 */
function ip_in_cidr($ip, $cidr) {
    $ip_bin = @inet_pton((string) $ip);
    if ($ip_bin === false) {
        return false;
    }

    $cidr = trim((string) $cidr);
    if ($cidr === '') {
        return false;
    }

    $bits = null;
    $slash = strrpos($cidr, '/');
    if ($slash !== false) {
        $bits = substr($cidr, $slash + 1);
        $cidr = substr($cidr, 0, $slash);
    }

    $net_bin = @inet_pton($cidr);
    if ($net_bin === false || strlen($net_bin) !== strlen($ip_bin)) {
        return false;
    }

    if ($bits === null) {
        return $net_bin === $ip_bin;
    }
    if (!ctype_digit($bits)) {
        return false;
    }

    $bits = (int) $bits;
    if ($bits > strlen($net_bin) * 8) {
        return false;
    }

    $bytes = intdiv($bits, 8);
    $rest  = $bits % 8;

    if ($bytes && substr($ip_bin, 0, $bytes) !== substr($net_bin, 0, $bytes)) {
        return false;
    }
    if ($rest) {
        $mask = (0xFF << (8 - $rest)) & 0xFF;
        if ((ord($ip_bin[$bytes]) & $mask) !== (ord($net_bin[$bytes]) & $mask)) {
            return false;
        }
    }

    return true;
}

/**
 * Check an IP against a list of CIDR ranges. Invalid entries are skipped,
 * so one malformed range cannot invalidate the rest of the list.
 *
 * @param string $ip
 * @param array  $cidr_list
 *
 * @return bool
 */
function ip_in_cidr_list($ip, $cidr_list) {
    if (!is_array($cidr_list)) {
        return false;
    }

    foreach ($cidr_list as $cidr) {
        if (ip_in_cidr($ip, $cidr)) {
            return true;
        }
    }

    return false;
}

function getRemoteIP() {
    if (defined('REMOTE_IP')) {
        return REMOTE_IP;
    }

    $remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
    $trusted     = $GLOBALS['phpwcms']['trusted_proxies'] ?? array();

    if (is_array($trusted) && $trusted && ip_in_cidr_list($remote_addr, $trusted)) {

        // The immediate peer is one of the configured proxies, so its
        // forwarded headers are believed. Some CDNs publish a dedicated,
        // unambiguous client header (Cloudflare's CF-Connecting-IP, Fastly's
        // Fastly-Client-IP); when configured it takes precedence over the
        // X-Forwarded-For chain.
        $priority = trim((string) ($GLOBALS['phpwcms']['trusted_proxy_priority_header'] ?? ''));
        if ($priority !== '') {
            // config takes the normal header spelling ("CF-Connecting-IP");
            // $_SERVER stores it as HTTP_CF_CONNECTING_IP
            $priority_key = strtoupper(str_replace('-', '_', $priority));
            if (!str_starts_with($priority_key, 'HTTP_') && !in_array($priority_key, array('CONTENT_TYPE', 'CONTENT_LENGTH'), true)) {
                $priority_key = 'HTTP_' . $priority_key;
            }

            $candidate = trim((string) ($_SERVER[$priority_key] ?? ''));
            if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_IP) && !ip_in_cidr_list($candidate, $trusted)) {
                define('REMOTE_IP', $candidate);

                return $candidate;
            }
        }

        // Otherwise the client is the right-most X-Forwarded-For entry that is
        // not itself a trusted proxy. Walking from the right is what makes
        // client-supplied entries further to the left irrelevant.
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $forwarded = array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']));
            foreach (array_reverse($forwarded) as $candidate) {
                if (!filter_var($candidate, FILTER_VALIDATE_IP) || ip_in_cidr_list($candidate, $trusted)) {
                    continue;
                }
                define('REMOTE_IP', $candidate);

                return $candidate;
            }
        }

    } elseif (filter_var($remote_addr, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {

        // Without a configured allowlist a direct connection from a public
        // address is authoritative, because it cannot be influenced by
        // client headers. Forwarded headers from a public peer are never
        // believed — an attacker can send them too.
        define('REMOTE_IP', $remote_addr);

        return $remote_addr;
    }

    // No allowlist configured and the peer is private or reserved: assume a
    // reverse proxy or load balancer on the local network. With an allowlist
    // in place this heuristic is deliberately disabled, so only listed peers
    // are believed.
    if (empty($trusted)) {
        // Walk X-Forwarded-For from the right (closest hop appended by the local
        // proxy) and ignore client-supplied HTTP_CLIENT_IP to avoid spoofing the
        // leftmost entry.
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $candidates = array_reverse(array_map('trim', explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])));
            foreach ($candidates as $candidate) {
                if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                    define('REMOTE_IP', $candidate);

                    return $candidate;
                }
            }
        }
    }

    if (filter_var($remote_addr, FILTER_VALIDATE_IP)) {
        define('REMOTE_IP', $remote_addr);

        return $remote_addr;
    }

    define('REMOTE_IP', '0.0.0.0');

    return '0.0.0.0';
}

// source: https://gist.github.com/svrnm/3a124d2af18a6726f66e
// anonymize_ip('76.97.51.109') => 76.97.0.0
// anonymize_ip('2601:c2:4004:57d0:257d:b9ba:4b1e:baac') => 2601:c2:4004:57d0::
function getAnonymizedIp() {
    if ($ip = @inet_pton(getRemoteIP())) {
        return inet_ntop(substr($ip, 0, strlen($ip) / 2) . str_repeat(chr(0), strlen($ip) / 2));
    }

    return '0.0.0.0';
}

// Get user agent information, based on concepts of OpenAds 2.0 (c) 2000-2007 by the OpenAds developers
function phpwcms_getUserAgent($USER_AGENT = '') {

    if (empty($USER_AGENT)) {
        $USER_AGENT = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $index = 'USER_AGENT';
    } else {
        $index = 'USER_AGENT_' . md5($USER_AGENT);
    }

    if (isset($GLOBALS['phpwcms'][$index])) {
        return $GLOBALS['phpwcms'][$index];
    }

    if (empty($GLOBALS['phpwcms']['detect_pixelratio'])) {
        $pixelratio = 1;
    } elseif (isset($_COOKIE['phpwcms_pixelratio'])) {
        $pixelratio = (float)$_COOKIE['phpwcms_pixelratio'];
        if ($pixelratio < 1 || $pixelratio > 3) {
            $pixelratio = 1;
        }
    } else {
        $pixelratio = 1;
    }

    if (!empty($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'image/webp') || ($USER_AGENT && str_contains($USER_AGENT, ' Chrome/'))) {
        $webp = true;
    } else {
        $webp = false;
    }

    if (empty($USER_AGENT)) {
        return $GLOBALS['phpwcms'][$index] = [
            'agent' => 'Other',
            'version' => 0,
            'platform' => 'Other',
            'mobile' => 0,
            'device' => 'Default',
            'bot' => 0,
            'engine' => 'Other',
            'pixelratio' => $pixelratio,
            'webp' => $webp,
        ];
    }

    $mobile = 0;
    $bot = 0;
    $device = 'Other';
    $ver = 0;
    $agent = 'Other';
    $platform = 'Other';
    $engine = 'Other';

    if (stripos($USER_AGENT, 'Trident/7.0; rv:11.') !== false) {
        $ver = 11;
        $agent = 'IE';
        $engine = 'Trident';
    } elseif (preg_match('#Edge\/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Edge';
        $engine = 'EdgeHTML';
    } elseif (preg_match('#MSIE ([0-9]+)(.*Opera ([0-9]+))?#', $USER_AGENT, $log_version)) {
        if (isset($log_version[3])) {
            $ver = $log_version[3];
            $agent = 'Opera';
            $engine = 'Opera';
        } else {
            $ver = $log_version[1];
            $agent = 'IE';
            $engine = 'IE';
        }
    } elseif (preg_match('#Mozilla.*Firefox\/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Firefox';
        $engine = 'Gecko';
    } elseif (preg_match('#OPR\/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Opera';
        $engine = 'WebKit';
    } elseif (preg_match('#Mozilla.*Chrome\/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Chrome';
        $engine = 'WebKit';
    } elseif (strstr($USER_AGENT, 'Safari') && preg_match('#Safari/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Safari';
        $engine = 'WebKit';
    } elseif (preg_match('#Mozilla/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Mozilla';
        $engine = 'Gecko';
    } elseif (preg_match('#Opera.* Version\/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Opera';
        $engine = 'Opera';
    } elseif (preg_match('#Opera[/ ]([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Opera';
        $engine = 'Opera';
    } elseif (strstr($USER_AGENT, 'Konqueror') && preg_match('#Konqueror/([0-9]+)#', $USER_AGENT, $log_version)) {
        $ver = $log_version[1];
        $agent = 'Konqueror';
        $engine = 'KHTML';
    }

    $USER_AGENT = strtolower($USER_AGENT);

    if (str_contains($USER_AGENT, 'android')) {
        if ($agent === 'Edge') {
            $platform = 'Edge';
        } else {
            $platform = 'Android';
            $engine = 'Webkit';
        }
        if (stripos($USER_AGENT, 'mobile') !== false) {
            $mobile = 1;
            $device = 'Smartphone';
        } else {
            $device = 'Tablet';
        }
    } elseif (str_contains($USER_AGENT, 'windows phone')) {
        $agent = 'IEMobile';
        $platform = 'WinPhone';
        $mobile = 1;
        $device = 'Smartphone';
    } elseif (str_contains($USER_AGENT, 'windows ce')) {
        $platform = 'WinCE';
        $mobile = 1;
        $device = 'Smartphone';
    } elseif (str_contains($USER_AGENT, 'win')) {
        $platform = 'Win';
        $device = 'Desktop';
    } elseif (str_contains($USER_AGENT, 'iphone')) {
        $platform = 'iOS';
        $mobile = 1;
        $device = 'Smartphone';
    } elseif (str_contains($USER_AGENT, 'ipad')) {
        $platform = 'iOS';
        $device = 'Tablet';
    } elseif (str_contains($USER_AGENT, 'ipod')) {
        $platform = 'iOS';
        $mobile = 1;
        $device = 'Smartphone';
    } elseif (str_contains($USER_AGENT, 'mac')) {
        $platform = 'Mac';
        $device = 'Desktop';
    } elseif (str_contains($USER_AGENT, 'googletv')) {
        $platform = 'GoogleTV';
        $device = 'TV';
        $engine = 'WebKit';
    } elseif (str_contains($USER_AGENT, 'rim tablet')) {
        $platform = 'Blackberry';
        $device = 'Tablet';
        $engine = 'Webkit';
    } elseif (str_contains($USER_AGENT, 'blackberry')) {
        $platform = 'Blackberry';
        $mobile = 1;
        $device = 'Smartphone';
        $engine = 'Webkit';
    } elseif (str_contains($USER_AGENT, 'webos')) {
        $platform = 'WebOS';
        $mobile = 1;
        $device = 'Smartphone';
        $engine = 'Webkit';
    } elseif (str_contains($USER_AGENT, 'kindle')) {
        $platform = 'Android';
        $mobile = 1;
        $device = 'Tablet';
        $engine = 'Webkit';
    } elseif (str_contains($USER_AGENT, 'silk')) {
        $platform = 'Linux';
        $device = 'Tablet';
        $engine = 'Webkit';
    } elseif (str_contains($USER_AGENT, 'linux')) {
        $platform = 'Linux';
        if (strpos($USER_AGENT, 'x11')) {
            $device = 'Desktop';
        }
    } elseif (str_contains($USER_AGENT, 'unix')) {
        $platform = 'Unix';
        if (strpos($USER_AGENT, 'x11')) {
            $device = 'Desktop';
        }
    } elseif (str_contains($USER_AGENT, 'freebsd')) {
        $platform = 'FreeBSD';
        if (strpos($USER_AGENT, 'x11')) {
            $device = 'Desktop';
        }
    } elseif (str_contains($USER_AGENT, 'symbian')) {
        $platform = 'Symbian';
        $mobile = 1;
        $device = 'Smartphone';
    } elseif ($USER_AGENT) {

        if (isset($_SERVER['HTTP_X_WAP_PROFILE']) || isset($_SERVER['HTTP_PROFILE'])) {
            $mobile = 1;
        }

        if (empty($GLOBALS['phpwcms']['BOTS']) || !is_array($GLOBALS['phpwcms']['BOTS'])) {
            $GLOBALS['phpwcms']['BOTS'] = ['googlebot', 'msnbot', 'bingbot', 'baiduspider', 'yandex', 'sosospider', 'ia_archiver', 'altavista', 'slurp', 'yahoo', 'jeeves', 'teoma', 'lycos', 'crawler'];
        }

        if (preg_match('/(' . implode('|', $GLOBALS['phpwcms']['BOTS']) . ')/i', $USER_AGENT, $match_bot)) {
            $agent = $match_bot[1];
            $bot = 1;
            $device = 'Bot';
        }
    }

    $GLOBALS['phpwcms'][$index] = [
        'agent' => $agent,
        'version' => (int)$ver,
        'platform' => $platform,
        'mobile' => $mobile,
        'device' => $device,
        'bot' => $bot,
        'engine' => $engine,
        'pixelratio' => $pixelratio,
        'lang' => $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? $GLOBALS['phpwcms']['default_lang']
    ];

    $GLOBALS['phpwcms'][$index]['hash'] = md5(implode('', $GLOBALS['phpwcms'][$index]) . getRemoteIP());

    if (!$webp) {
        switch ($agent) {
            case 'Chrome':
            case 'Opera':
            case 'Edge':
                if ((int)$ver > 50) {
                    $webp = true;
                }
                break;
            case 'Firefox':
                if ((int)$ver > 70) {
                    $webp = true;
                }
                break;
            case 'Safari':
                if ($platform === 'Mac' && (int)$ver >= 14) {
                    $webp = true;
                } elseif ($platform === 'iOS' && (int)$ver >= 14) {
                    $webp = true;
                }
                break;
        }
    }

    $GLOBALS['phpwcms'][$index]['webp'] = $webp; // do not use webp to generate the hash index, seems it likely fails on some browsers with XMLHttpRequest (Ajax)

    return $GLOBALS['phpwcms'][$index];
}

/**
 * Return current UNIX timestamp
 * Wrapper function that might be enhanced for regional time and so on
 **/
function now($format = null) {
    return is_string($format) ? date($format) : time();
}

/**
 * Log to db
 * Default log types: DEBUG|INFO|ERROR|INFO or use specific module name
 */
function log_message($type = 'UNDEFINED', $message = '', $userid = 0) {

    $log = [
        'log_created' => date('Y-m-d H:i:s', now()),
        'log_type' => 'UNDEFINED',
        'log_ip' => getRemoteIP(),
        'log_user_agent' => '',
        'log_user_id' => 0,
        'log_user_name' => '',
        'log_referrer_id' => 0,
        'log_referrer_url' => '',
        'log_data1' => '',
        'log_data2' => '',
        'log_data3' => '',
        'log_msg' => '',
    ];

    if (is_array($type)) {
        foreach ($type as $key => $value) {
            if (isset($log[$key])) {
                $log[$key] = $value;
            }
        }
    } else {
        $log['log_type'] = trim($type);
        $log['log_user_id'] = (int)$userid;
        $log['log_msg'] = trim($message);
    }

    $log['log_type'] = strtoupper($log['log_type']);

    if ($log['log_user_agent'] == '') {
        $log['log_user_agent'] = empty($_SERVER['HTTP_USER_AGENT']) ? implode(', ', phpwcms_getUserAgent()) : $_SERVER['HTTP_USER_AGENT'];
    }
    if (empty($log['log_referrer_url']) && isset($_SERVER['HTTP_REFERER'])) {
        $log['log_referrer_url'] = $_SERVER['HTTP_REFERER'];
    }

    _dbInsert('log', $log, 'LOW_PRIORITY');
}

function destroyBackendSessionData() {
    unset(
        $_SESSION['wcs_user'],
        $_SESSION['wcs_user_name'],
        $_SESSION['wcs_user_id'],
        $_SESSION['wcs_user_aktiv'],
        $_SESSION['wcs_user_rechte'],
        $_SESSION['wcs_user_email'],
        $_SESSION['wcs_user_avatar'],
        $_SESSION['structure'],
        $_SESSION['klapp'],
        $_SESSION['pklapp'],
        $_SESSION['wcs_user_admin'],
        $_SESSION['wcs_user_thumb'],
        $_SESSION['wcs_user_cp'],
        $_SESSION['wcs_allowed_cp'],
        $_SESSION['phpwcms_version_check'],
        $_SESSION['csrf_form_token'],
        $_SESSION['cached_unique_tokens']
    );
}

function checkLoginCount() {
    $check = 0;
    if (!empty($_SESSION['wcs_user'])) {
        $sql = 'SELECT COUNT(*) FROM ' . DB_PREPEND . 'userlog WHERE logged_user=' . _dbEscape($_SESSION['wcs_user']) . ' AND logged_in=1';
        if (!PHPWCMS_GDPR_MODE && !empty($GLOBALS['phpwcms']['Login_IPcheck'])) {
            $sql .= ' AND logged_ip=' . _dbEscape(getRemoteIP());
        }
        $check = _dbCount($sql);

        if ($check) {
            $sql = 'UPDATE ' . DB_PREPEND . 'userlog SET logged_change=' . time() . ' WHERE ';
            $sql .= 'logged_user=' . _dbEscape($_SESSION['wcs_user']) . ' AND logged_in=1';
            _dbQuery($sql, 'UPDATE');
        } else {
            destroyBackendSessionData();
        }
    }

    return $check;
}

// set VISIBLE_MODE
// 0 = frontend (all) mode
// 1 = article user mode
// 2 = admin user mode
function init_frontend_edit() {

    if (empty($GLOBALS['phpwcms']['frontend_edit']) || empty($_SESSION['wcs_user_id'])) {
        define('VISIBLE_MODE', 0);
        define('FE_EDIT_LINK', false);

        return true;
    }
    // Check Backend session
    checkLoginCount();
    if (empty($_SESSION['wcs_user_id'])) {
        define('VISIBLE_MODE', 0);
        define('FE_EDIT_LINK', false);
    } else {
        define('VISIBLE_MODE', $_SESSION['wcs_user_admin'] === 1 ? 2 : 1);
        if (empty($GLOBALS['phpwcms']['frontend_edit'])) {
            define('FE_EDIT_LINK', false);
        } else {
            define('FE_EDIT_LINK', get_token_get_string());
        }
    }

    return null;
}

function html($string, $double_encode = false) {
    return UTF8::htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, PHPWCMS_CHARSET, $double_encode);
}

function html_entities($string = '', $quote_mode = ENT_QUOTES, $charset = PHPWCMS_CHARSET) {
    return UTF8::htmlentities((string)$string, $quote_mode, $charset);
}

function html_specialchars($string = '', $quote_mode = ENT_QUOTES, $charset = PHPWCMS_CHARSET) {
    $string = UTF8::htmlspecialchars((string)$string, $quote_mode | ENT_SUBSTITUTE, $charset, false);
    return str_replace('\\', '&#92;', $string);
}

/**
 * Resolve a stored per-user WYSIWYG choice to the editor to use.
 *
 * `usr_wysiwyg` values: -1 = no editor, 0 = use the configured default
 * (`$phpwcms['wysiwyg_editor']`), 1 = CKEditor, 2 = TinyMCE. Unknown values
 * fall back to the configured default. A missing or invalid configured
 * default falls back to TinyMCE; an explicit 0 or null disables the editor.
 *
 * @param mixed $choice Stored user choice
 *
 * @return int Resolved editor: 0 none, 1 CKEditor, 2 TinyMCE
 */
function phpwcms_resolve_wysiwyg_editor($choice) {
    $choice = (int)$choice;
    if ($choice === -1) {
        return 0;
    }
    if ($choice === 1 || $choice === 2) {
        return $choice;
    }

    // A missing key means an unconfigured installation and an invalid value a
    // broken configuration: both fall back to the future-proof TinyMCE default.
    // An explicit 0 (or null) still keeps the editor disabled.
    $config = is_array($GLOBALS['phpwcms'] ?? null) ? $GLOBALS['phpwcms'] : array();
    $default = array_key_exists('wysiwyg_editor', $config) ? (int)$config['wysiwyg_editor'] : 2;

    if ($default === 1 || $default === 2) {
        return $default;
    }

    return $default === 0 ? 0 : 2;
}

/**
 * Check that a resolved path is the given root directory or inside it.
 * Compares on path separator boundaries, so a sibling directory sharing
 * the same prefix (e.g. /var/www/site-evil for root /var/www/site) is
 * not treated as contained.
 *
 * @param string $path
 * @param string $root
 *
 * @return bool
 */
function path_is_within($path, $root) {
    $path = rtrim(str_replace('\\', '/', (string) $path), '/');
    $root = rtrim(str_replace('\\', '/', (string) $root), '/');
    if ($path === '' || $root === '') {
        return false;
    }
    return $path === $root || str_starts_with($path, $root . '/');
}

/**
 * Resolve an image directory requested relative to PHPWCMS_ROOT.
 *
 * The raw value is not sanitized with string replacements; it is resolved
 * first and accepted only when the real path stays inside the root. This
 * rejects `..` escapes and symlinks that leave the installation, so a public
 * image endpoint cannot enumerate files outside the document root.
 *
 * @param mixed  $imgdir Relative directory, as sent in a request
 * @param string $root   Root directory to contain the result; defaults to PHPWCMS_ROOT
 *
 * @return string Absolute directory with trailing slash, or '' when rejected
 */
function phpwcms_image_dir_path($imgdir, $root = '') {
    if (!is_string($imgdir) || trim($imgdir) === '') {
        return '';
    }

    $root = $root !== '' ? $root : PHPWCMS_ROOT;
    $root = realpath($root);
    if ($root === false) {
        return '';
    }

    $path = realpath($root . '/' . ltrim(str_replace('\\', '/', trim($imgdir)), '/'));
    if ($path === false || !is_dir($path) || !path_is_within($path, $root)) {
        return '';
    }

    return rtrim(str_replace('\\', '/', $path), '/') . '/';
}

/**
 * Check whether a resolved directory is inside the private file archive.
 *
 * Files below the archive are served by phpwcms file records only; an
 * endpoint that reads the filesystem directly must apply the same visibility
 * rules for such a directory.
 *
 * @param mixed $dir Absolute directory path
 *
 * @return bool
 */
function phpwcms_image_dir_is_archive($dir) {
    if (!defined('PHPWCMS_STORAGE') || !is_string($dir) || $dir === '') {
        return false;
    }

    $archive = realpath(PHPWCMS_STORAGE);
    $dir = realpath($dir);
    if ($archive === false || $dir === false) {
        return false;
    }

    return path_is_within($dir, $archive);
}

/**
 * Keep only archive image names that have a matching file record.
 *
 * The archive stores files as `<f_hash>.<f_ext>`. This helper only matches
 * names against the rows it is given; visibility is the caller's job. Pass
 * rows limited by phpwcms_archive_visibility_sql() so a private image record
 * never reaches a public endpoint.
 *
 * @param string[] $files   File names read from the directory
 * @param array[]  $records Rows with at least `f_hash` and `f_ext`
 *
 * @return string[]
 */
function phpwcms_archive_files_matching_records(array $files, array $records) {
    $allowed = [];
    foreach ($records as $record) {
        if (empty($record['f_hash']) || !is_string($record['f_hash'])) {
            continue;
        }
        $name = $record['f_hash'];
        if (!empty($record['f_ext']) && is_string($record['f_ext'])) {
            $name .= '.' . $record['f_ext'];
        }
        $allowed[strtolower($name)] = true;
    }

    $public = [];
    foreach ($files as $file) {
        if (is_string($file) && isset($allowed[strtolower($file)])) {
            $public[] = $file;
        }
    }

    return $public;
}

/**
 * Visibility clause for archive file records.
 *
 * Mirrors _getFileInfo(): the record must be active, not trashed and public,
 * and an anonymous caller must not receive a record marked for logged-in
 * frontend users.
 *
 * @param bool $anonymous
 *
 * @return string SQL fragment, without a leading AND
 */
function phpwcms_archive_visibility_sql($anonymous = true) {
    $sql = 'f_aktiv=1 AND f_trash=0 AND f_public=1';
    if ($anonymous) {
        $sql .= ' AND f_granted=0';
    }

    return $sql;
}

/**
 * Visibility clause for a file record referenced by ID in content bindings.
 *
 * A binding must point to an active, non-trashed file that is either public
 * or owned by the current user. Users with full file-center access (see
 * phpwcms_file_binding_can_access_all()) may bind every such record.
 *
 * @param int  $uid          Current backend user ID
 * @param bool $canAccessAll Whether the user may access all file records
 *
 * @return string SQL fragment, without a leading AND
 */
function phpwcms_file_binding_sql(int $uid, bool $canAccessAll): string {
    $sql = 'f_trash=0 AND f_aktiv=1';
    if (!$canAccessAll) {
        if ($uid > 0) {
            $sql .= ' AND (f_public=1 OR f_uid=' . $uid . ')';
        } else {
            $sql .= ' AND f_public=1';
        }
    }

    return $sql;
}

/**
 * Whether the current user may bind any file record.
 *
 * Only superadmins may bind private files owned by other users.
 *
 * @return bool
 */
function phpwcms_file_binding_can_access_all(): bool {
    return !empty($_SESSION['wcs_user_admin']);
}

/**
 * Filter a list of archive file IDs to those the current user may bind,
 * preserving the original order and deduplicating.
 *
 * @param array<int|string> $ids
 * @param int               $uid
 * @param bool              $canAccessAll
 *
 * @return array<int, int>
 */
function phpwcms_filter_accessible_file_ids(array $ids, int $uid, bool $canAccessAll): array {
    $clean = array();
    foreach ($ids as $id) {
        $intId = (int)$id;
        if ($intId > 0) {
            $clean[] = $intId;
        }
    }
    if (!$clean) {
        return array();
    }

    $unique = array_values(array_unique($clean));
    $sql = 'SELECT f_id FROM ' . DB_PREPEND . 'file WHERE f_id IN (' . implode(',', $unique) . ') AND ' . phpwcms_file_binding_sql($uid, $canAccessAll);
    $rows = _dbQuery($sql);
    if (!is_array($rows) || !$rows) {
        return array();
    }

    $allowed = array();
    foreach ($rows as $row) {
        $allowed[(int)$row['f_id']] = true;
    }

    $filtered = array();
    foreach ($clean as $intId) {
        if (isset($allowed[$intId])) {
            $filtered[] = $intId;
        }
    }

    return $filtered;
}

/**
 * Check whether a single archive file ID may be bound by the given user.
 *
 * @param int  $fileId
 * @param int  $uid
 * @param bool $canAccessAll
 *
 * @return bool
 */
function phpwcms_is_file_binding_allowed(int $fileId, int $uid, bool $canAccessAll): bool {
    if ($fileId <= 0) {
        return false;
    }

    $sql = 'SELECT f_id FROM ' . DB_PREPEND . 'file WHERE f_id=' . $fileId . ' AND ' . phpwcms_file_binding_sql($uid, $canAccessAll) . ' LIMIT 1';
    return !empty(_dbQuery($sql));
}

/**
 * Check whether an archive file name has a publicly visible file record.
 *
 * The archive stores files as `<f_hash>.<f_ext>`. Before such a file is
 * copied or rendered into the public image directory, an active, public,
 * non-restricted record (`f_granted=0`) must exist so protected files are
 * never written to publicly web-accessible `content/images/`.
 *
 * In backend requests (`$allowBackendOwner = true`, never during frontend
 * rendering), an authenticated backend user may also render thumbnails for
 * their own non-trashed files (or any non-trashed file for superadmins).
 *
 * @param string $name              File name inside the private archive
 * @param bool   $allowBackendOwner Allow backend owner/superadmin preview
 *
 * @return bool
 */
function phpwcms_archive_file_is_public($name, $allowBackendOwner = false) {
    $name = (string)$name;
    if ($name === '' || $name !== basename(str_replace('\\', '/', $name)) || str_contains($name, "\0")) {
        return false;
    }

    if (!defined('PHPWCMS_DB_VERSION')) {
        require_once PHPWCMS_ROOT . '/include/inc_lib/dbcon.inc.php';
    }

    $hash = _dbEscape(cut_ext($name));
    $ext  = _dbEscape(which_ext($name));

    if ($allowBackendOwner && !defined('FEUSER_LOGIN_STATUS') && !empty($_SESSION['wcs_user_id'])) {
        $uid = (int)$_SESSION['wcs_user_id'];
        $sql = 'SELECT f_id FROM ' . DB_PREPEND . 'file WHERE f_hash=' . $hash . ' AND f_ext=' . $ext . ' AND f_trash=0';
        if (!phpwcms_file_binding_can_access_all()) {
            $sql .= ' AND ((f_public=1 AND f_aktiv=1) OR f_uid=' . $uid . ')';
        }
        $sql .= ' LIMIT 1';

        return !empty(_dbQuery($sql));
    }

    $sql  = 'SELECT f_id FROM ' . DB_PREPEND . 'file WHERE ';
    $sql .= 'f_hash=' . $hash . ' AND ';
    $sql .= 'f_ext=' . $ext . ' AND ';
    $sql .= phpwcms_archive_visibility_sql(true) . ' LIMIT 1';

    return !empty(_dbQuery($sql));
}

/**
 * Format a safe Content-Disposition filename parameter pair
 * (`filename="..."` ASCII fallback + RFC 5987 `filename*=UTF-8''...`).
 *
 * Strips path components, control characters (including CR/LF), and quotes
 * so attacker-controlled filenames cannot inject headers.
 *
 * @param string $filename Raw filename
 *
 * @return string Parameter fragment (`filename="..."; filename*=UTF-8''...`)
 */
function phpwcms_content_disposition_filename(string $filename): string {
    $clean = basename(str_replace('\\', '/', $filename));
    $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $clean);
    if ($clean === null || $clean === '') {
        $clean = 'download';
    }
    $ascii = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $clean);
    if ($ascii === null || trim($ascii) === '') {
        $ascii = 'download';
    }
    $ascii = str_replace(array('"', '\\'), '_', $ascii);

    return 'filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($clean);
}

/**
 * Check whether an IPv4 or IPv6 address is publicly routable (not loopback,
 * RFC1918 private, link-local, CGNAT, multicast, or reserved).
 *
 * @param string $ip
 *
 * @return bool
 */
function phpwcms_is_safe_ip(string $ip): bool {
    $ip = trim($ip, '[]');
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }

    // Reject IPv4-mapped IPv6 addresses unless the embedded IPv4 is safe
    if (str_contains($ip, ':')) {
        $packed = @inet_pton($ip);
        if ($packed === false || strlen($packed) !== 16) {
            return false;
        }
        // ::ffff:0:0/96
        if (substr($packed, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
            $ipv4 = @inet_ntop(substr($packed, 12, 4));
            return is_string($ipv4) && phpwcms_is_safe_ip($ipv4);
        }
        // Reject unspecified (::), loopback (::1), multicast (ff00::/8),
        // link-local (fe80::/10), unique local (fc00::/7), and 6to4 (2002::/16) with non-public IPv4
        $first = ord($packed[0]);
        $second = ord($packed[1]);
        if ($first === 0x20 && $second === 0x02) {
            $ipv4 = @inet_ntop(substr($packed, 2, 4));
            if (!is_string($ipv4) || !phpwcms_is_safe_ip($ipv4)) {
                return false;
            }
        }
        if ($first === 0xff || ($first === 0xfe && ($second & 0xc0) === 0x80) || ($first & 0xfe) === 0xfc) {
            return false;
        }
    } else {
        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }
        // Explicitly reject CGNAT 100.64.0.0/10, 0.0.0.0/8, 127.0.0.0/8,
        // 169.254.0.0/16, benchmarking 198.18.0.0/15, multicast/reserved >= 224.0.0.0
        $u = (int)sprintf('%u', $long);
        if (
            ($u & 0xff000000) === 0x00000000 ||
            ($u & 0xff000000) === 0x7f000000 ||
            ($u & 0xffc00000) === 0x64400000 ||
            ($u & 0xffff0000) === 0xa9fe0000 ||
            ($u & 0xfffe0000) === 0xc6120000 ||
            ($u & 0xe0000000) === 0xe0000000
        ) {
            return false;
        }
    }

    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * Validate an outbound HTTP(S) URL against SSRF targets.
 *
 * Enforces http/https schemes only, rejects credentials in URL, resolves DNS
 * records when requested, and verifies that every resolved IP is publicly
 * routable.
 *
 * @param string $url        URL to validate
 * @param bool   $resolveDns Whether to resolve hostnames via DNS
 *
 * @return array{url: string, scheme: string, host: string, port: int, ips: array<int, string>}|false
 */
function phpwcms_assert_safe_url(string $url, bool $resolveDns = true) {
    $url = trim($url);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return false;
    }

    $parts = @parse_url($url);
    if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }

    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return false;
    }

    if (isset($parts['user']) || isset($parts['pass'])) {
        return false;
    }

    $host = trim($parts['host'], '[]');
    if ($host === '' || str_contains($host, ' ')) {
        return false;
    }

    $port = isset($parts['port']) ? (int)$parts['port'] : ($scheme === 'https' ? 443 : 80);
    if ($port < 1 || $port > 65535) {
        return false;
    }

    $ips = array();
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        if (!phpwcms_is_safe_ip($host)) {
            return false;
        }
        $ips[] = $host;
    } elseif ($resolveDns) {
        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (!empty($record['ip'])) {
                        $ips[] = $record['ip'];
                    } elseif (!empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }
        if (!$ips) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                $ips = $fallback;
            }
        }
        if (!$ips) {
            return false;
        }
        foreach ($ips as $ip) {
            if (!phpwcms_is_safe_ip($ip)) {
                return false;
            }
        }
    }

    return array(
        'url'    => $url,
        'scheme' => $scheme,
        'host'   => $host,
        'port'   => $port,
        'ips'    => array_values(array_unique($ips)),
    );
}

/**
 * Perform an SSRF-safe outbound HTTP(S) GET request with pinned IP resolution,
 * manual redirect re-validation, strict timeouts, and a maximum response size.
 *
 * @param string               $url
 * @param array<string, mixed> $options
 *
 * @return string|false
 */
function phpwcms_safe_http_get(string $url, array $options = array()) {
    if (!function_exists('curl_init')) {
        return false;
    }

    $timeout        = max(1, (int)($options['timeout'] ?? 10));
    $connectTimeout = max(1, (int)($options['connect_timeout'] ?? 5));
    $maxBytes       = max(1024, (int)($options['max_bytes'] ?? (5 * 1024 * 1024)));
    $maxRedirects   = max(0, min(5, (int)($options['max_redirects'] ?? 3)));
    $verifySsl      = array_key_exists('verify_ssl', $options) ? (bool)$options['verify_ssl'] : true;
    $userAgent      = (string)($options['user_agent'] ?? ('phpwcms/' . (defined('PHPWCMS_VERSION') ? PHPWCMS_VERSION : '2')));
    $headOnly       = !empty($options['head_only']);

    $currentUrl = $url;

    for ($hop = 0; $hop <= $maxRedirects; $hop++) {
        $validated = phpwcms_assert_safe_url($currentUrl, true);
        if ($validated === false || empty($validated['ips'])) {
            return false;
        }

        $ip = $validated['ips'][0];
        $resolveEntry = $validated['host'] . ':' . $validated['port'] . ':' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip);

        $ch = curl_init();
        if ($ch === false) {
            return false;
        }

        $body = '';
        $overflow = false;
        $location = '';

        curl_setopt_array($ch, array(
            CURLOPT_URL            => $validated['url'],
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RESOLVE        => array($resolveEntry),
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_USERAGENT      => $userAgent,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_NOBODY         => $headOnly,
            CURLOPT_HEADERFUNCTION => function ($ch, $headerLine) use (&$location) {
                if (stripos($headerLine, 'Location:') === 0) {
                    $location = trim(substr($headerLine, 9));
                }
                return strlen($headerLine);
            },
            CURLOPT_WRITEFUNCTION  => function ($ch, $chunk) use (&$body, &$overflow, $maxBytes) {
                $len = strlen($chunk);
                if (strlen($body) + $len > $maxBytes) {
                    $overflow = true;
                    return 0;
                }
                $body .= $chunk;
                return $len;
            },
        ));

        $ok = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);

        if ($overflow || $ok === false) {
            return false;
        }

        if (in_array($status, array(301, 302, 303, 307, 308), true) && $location !== '') {
            if (preg_match('#^https?://#i', $location)) {
                $currentUrl = $location;
            } elseif (str_starts_with($location, '//')) {
                $currentUrl = $validated['scheme'] . ':' . $location;
            } elseif (str_starts_with($location, '/')) {
                $portPart = (($validated['scheme'] === 'http' && $validated['port'] === 80) || ($validated['scheme'] === 'https' && $validated['port'] === 443)) ? '' : ':' . $validated['port'];
                $hostForUrl = str_contains($validated['host'], ':') ? '[' . $validated['host'] . ']' : $validated['host'];
                $currentUrl = $validated['scheme'] . '://' . $hostForUrl . $portPart . $location;
            } else {
                return false;
            }
            continue;
        }

        if ($status >= 200 && $status < 300) {
            return $body;
        }

        return false;
    }

    return false;
}

/**
 * File-backed server-side sliding-window rate limiter stored in PHPWCMS_TEMP.
 *
 * Returns true when the bucket has reached or exceeded $maxAttempts within
 * the last $windowSeconds. When $recordHit is true and the request is not
 * yet limited, records the current timestamp atomically.
 *
 * @param string $bucket        Identifier (e.g. "login_ip:1.2.3.4")
 * @param int    $maxAttempts   Maximum allowed attempts inside the window
 * @param int    $windowSeconds Sliding window length in seconds
 * @param bool   $recordHit     Whether to record a new attempt
 *
 * @return bool True if rate-limited, false if allowed
 */
function phpwcms_rate_limit(string $bucket, int $maxAttempts, int $windowSeconds, bool $recordHit = true): bool {
    $dir = defined('PHPWCMS_TEMP') ? PHPWCMS_TEMP : sys_get_temp_dir() . '/';
    if (!is_dir($dir) || !is_writable($dir)) {
        return false;
    }

    $file = rtrim($dir, '/\\') . '/rl_' . hash('sha256', $bucket) . '.json';
    $now  = time();
    $fp   = @fopen($file, 'c+b');
    if ($fp === false) {
        return false;
    }

    $limited = false;
    if (@flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $hits = is_string($raw) && $raw !== '' ? json_decode($raw, true) : array();
        if (!is_array($hits)) {
            $hits = array();
        }
        $cutoff = $now - $windowSeconds;
        $hits = array_values(array_filter($hits, static function ($ts) use ($cutoff): bool {
            return is_int($ts) && $ts > $cutoff;
        }));

        if (count($hits) >= $maxAttempts) {
            $limited = true;
        } elseif ($recordHit) {
            $hits[] = $now;
        }

        if ($recordHit || count($hits) > 0) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string)json_encode($hits));
            fflush($fp);
        }
        flock($fp, LOCK_UN);
    }
    fclose($fp);

    return $limited;
}

/**
 * Clear a server-side rate-limit bucket (e.g. after successful login).
 *
 * @param string $bucket
 *
 * @return void
 */
function phpwcms_rate_limit_clear(string $bucket): void {
    $dir = defined('PHPWCMS_TEMP') ? PHPWCMS_TEMP : sys_get_temp_dir() . '/';
    $file = rtrim($dir, '/\\') . '/rl_' . hash('sha256', $bucket) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

/**
 * Resolve a template name below a template directory.
 *
 * The name is treated as an untrusted relative value: absolute paths, stream
 * wrappers, `..` components and symlinks that leave the directory are
 * rejected. The returned path is the canonical file path inside `$directory`.
 *
 * @param string $directory Absolute template directory
 * @param mixed  $name      Stored template name, relative to the directory
 *
 * @return string Canonical file path, or '' when the name is not contained
 */
function phpwcms_template_file_path($directory, $name) {
    $directory = realpath((string)$directory);
    if ($directory === false || !is_dir($directory)) {
        return '';
    }

    $name = str_replace('\\', '/', (string)$name);
    if ($name === '' || str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('#^[A-Za-z]:#', $name)) {
        return '';
    }

    $file = realpath($directory . '/' . $name);
    if ($file === false || !is_file($file) || !path_is_within($file, $directory)) {
        return '';
    }

    return str_replace('\\', '/', $file);
}

/**
 * Return login.php
 */
function get_login_file() {
    if (defined('PHPWCMS_LOGIN_PHP')) {
        return PHPWCMS_LOGIN_PHP;
    }
    global $phpwcms;
    $login = empty($GLOBALS['phpwcms']['login.php']) ? 'login.php' : $GLOBALS['phpwcms']['login.php'];
    if (is_file(PHPWCMS_ROOT . '/' . $login)) {
        define('PHPWCMS_LOGIN_PHP', $login);

        return PHPWCMS_LOGIN_PHP;
    }
    if (is_file(PHPWCMS_ROOT . '/login.php')) {
        define('PHPWCMS_LOGIN_PHP', 'login.php');

        return PHPWCMS_LOGIN_PHP;
    }
    die($login . ' cannot be found. We stop here!');
}

/**
 * Encrypt string using AES-256-CBC + HMAC-SHA256 (Encrypt-then-MAC over IV + ciphertext,
 * separate HKDF-derived keys).
 */
function phpwcms_encrypt($plaintext, $password = PHPWCMS_USER_KEY) {
    $master = hash('sha256', (string)$password, true);
    $enc_key = hash_hmac('sha256', 'phpwcms-enc', $master, true);
    $mac_key = hash_hmac('sha256', 'phpwcms-mac', $master, true);
    $iv = random_bytes(16);
    $ciphertext = openssl_encrypt((string)$plaintext, 'AES-256-CBC', $enc_key, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false) {
        return '';
    }
    $hash = hash_hmac('sha256', $iv . $ciphertext, $mac_key, true);

    return $iv . $hash . $ciphertext;
}

/**
 * Decrypt string encrypted by phpwcms_encrypt().
 */
function phpwcms_decrypt($crypttext, $password = PHPWCMS_USER_KEY) {
    if (!is_string($crypttext) || strlen($crypttext) < 48) {
        return null;
    }
    $iv = substr($crypttext, 0, 16);
    $hash = substr($crypttext, 16, 32);
    $ciphertext = substr($crypttext, 48);
    $master = hash('sha256', (string)$password, true);
    $enc_key = hash_hmac('sha256', 'phpwcms-enc', $master, true);
    $mac_key = hash_hmac('sha256', 'phpwcms-mac', $master, true);

    if (hash_equals(hash_hmac('sha256', $iv . $ciphertext, $mac_key, true), $hash)) {
        $plaintext = openssl_decrypt($ciphertext, 'AES-256-CBC', $enc_key, OPENSSL_RAW_DATA, $iv);
        return $plaintext === false ? null : $plaintext;
    }

    // Legacy format (pre-hardening): key = sha256(password), MAC over ciphertext only
    $legacy_key = hash('sha256', (string)$password, true);
    if (hash_equals(hash_hmac('sha256', $ciphertext, $legacy_key, true), $hash)) {
        $plaintext = openssl_decrypt($ciphertext, 'AES-256-CBC', $legacy_key, OPENSSL_RAW_DATA, $iv);
        return $plaintext === false ? null : $plaintext;
    }

    return null;
}

/**
 * Get current user visual mode
 */
function get_user_vmode() {
    if (VISIBLE_MODE === 1) {
        return 'editor';
    }

    if (VISIBLE_MODE === 2) {
        return 'admin';
    }

    return 'all';
}

/**
 * Legacy reCAPTCHA config accessor. Returns the site key (`$g = 'pu'`) or
 * secret key (`$g = 'pr'`) from phpwcms configuration. The `$pu`, `$pr` and
 * `$e` parameters are kept for signature compatibility only and are ignored;
 * the `$pu`/`$pr` fallbacks apply only when the config value is unset.
 */
function get_user_rc($g = '', $pu = '', $pr = '', $e = []) {
    if ($g === 'pu') {
        return (string)($GLOBALS['phpwcms']['recaptcha_site_key'] ?? $pu);
    }
    if ($g === 'pr') {
        return (string)($GLOBALS['phpwcms']['recaptcha_secret_key'] ?? $pr);
    }

    return '';
}

/**
 * Validate a host[:port] value taken from a request header or SERVER_NAME.
 * Only a URI reg-name (RFC 3986) such as a hostname or IPv4 address, or a
 * bracketed IPv6 address, with an optional port is accepted, so a forged
 * header cannot inject arbitrary text into generated URLs such as password
 * reminder links. Underscores stay allowed because an HTTP Host value is a
 * reg-name and not strictly an RFC 1123 hostname.
 *
 * @param string $host
 *
 * @return string the host, or an empty string when it is not valid
 */
function phpwcms_validate_url_host($host) {
    // a single trailing dot marks a fully qualified hostname and carries no
    // meaning for the generated URL; more than one dot keeps the empty labels
    $host = trim((string) $host);
    if (substr($host, -1) === '.') {
        $host = substr($host, 0, -1);
    }

    if ($host === '' || strlen($host) > 255) {
        return '';
    }

    // hostname part and port, an IPv6 literal keeps its brackets
    $pattern = '/^(\[[^\]]+\]|[a-z0-9_](?:[a-z0-9._-]*[a-z0-9_])?)(?::([0-9]{1,5}))?$/i';
    if (!preg_match($pattern, $host, $matches, PREG_UNMATCHED_AS_NULL)) {
        return '';
    }

    // a port above 65535 is not a valid TCP port
    if ($matches[2] !== null && (int) $matches[2] > 65535) {
        return '';
    }

    if (str_starts_with($matches[1], '[')) {
        // bracketed IPv6 literal, RFC 3986 IP-literal
        if (!filter_var(substr($matches[1], 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return '';
        }
    } else {
        // every hostname label needs 1 to 63 characters and may neither start
        // nor end with a hyphen
        foreach (explode('.', $matches[1]) as $label) {
            if ($label === '' || strlen($label) > 63 || $label[0] === '-' || substr($label, -1) === '-') {
                return '';
            }
        }
    }

    // host names are case-insensitive, lower case keeps generated URLs stable
    return strtolower($host);
}

function get_url_origin($use_forwarded_host = false, $set_protocol = true) {
    $ssl = !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
    $sp = strtolower($_SERVER['SERVER_PROTOCOL']);
    $protocol = $set_protocol ? (substr($sp, 0, strpos($sp, '/')) . ($ssl ? 's' : '') . '://') : '';
    $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
    $port = $port === 0 || (!$ssl && $port === 80) || ($ssl && $port === 443) ? '' : (':' . $port);

    // X-Forwarded-Host is client-controlled unless the immediate peer is a
    // configured trusted proxy, so it must never be used otherwise.
    $host = '';
    if ($use_forwarded_host && !empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        $trusted = $GLOBALS['phpwcms']['trusted_proxies'] ?? array();
        if (is_array($trusted) && $trusted && ip_in_cidr_list($_SERVER['REMOTE_ADDR'] ?? '', $trusted)) {
            // the header may carry a comma-separated chain, the left-most
            // entry is the host originally requested by the client
            $forwarded = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_HOST']);
            $host = phpwcms_validate_url_host($forwarded[0]);
        }
    }
    if ($host === '') {
        $host = phpwcms_validate_url_host($_SERVER['HTTP_HOST'] ?? '');
    }
    if ($host === '') {
        $host = phpwcms_validate_url_host(($_SERVER['SERVER_NAME'] ?? '') . $port);
    }

    // A configured list of canonical hostnames defeats Host header poisoning:
    // every request host that is not listed is replaced by the first entry, so
    // generated links such as password reminders never follow a forged host.
    $trusted_hosts = (array) ($GLOBALS['phpwcms']['trusted_hosts'] ?? array());
    if ($trusted_hosts) {
        $request_host = strtolower(preg_replace('/:[0-9]+$/', '', $host));
        $fallback_host = '';
        foreach ($trusted_hosts as $trusted_host) {
            $trusted_host = phpwcms_validate_url_host($trusted_host);
            if ($trusted_host === '') {
                continue;
            }
            if ($fallback_host === '') {
                $fallback_host = $trusted_host;
            }
            if (strtolower(preg_replace('/:[0-9]+$/', '', $trusted_host)) === $request_host) {
                $fallback_host = $trusted_host;
                // keep a nonstandard request port when the entry has none
                if (!preg_match('/:[0-9]+$/', $trusted_host) && preg_match('/:([0-9]+)$/', $host, $request_port)) {
                    $fallback_host .= ':' . $request_port[1];
                }
                break;
            }
        }
        if ($fallback_host !== '') {
            $host = $fallback_host;
        }
    }

    return $protocol . $host;
}

/**
 * Tell whether $phpwcms['site'] may be used to build links that leave the
 * server, such as password reminder emails. A site URL configured by the
 * administrator is always trusted. A URL derived from the current request is
 * trusted only when its host is one of the configured canonical hosts, so a
 * forged Host header cannot poison such a link.
 *
 * @return bool
 */
function phpwcms_site_url_is_trusted() {
    if (empty($GLOBALS['phpwcms']['site'])) {
        return false;
    }

    // fail closed: a missing flag means the site URL is not known to be
    // configured, so it must pass the trusted_hosts check below
    $site_derived = $GLOBALS['phpwcms']['site_derived'] ?? true;
    if (!$site_derived) {
        return true;
    }

    $trusted_hosts = (array) ($GLOBALS['phpwcms']['trusted_hosts'] ?? array());
    if (!$trusted_hosts) {
        return false;
    }

    $host = parse_url($GLOBALS['phpwcms']['site'], PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return false;
    }

    $host = strtolower($host);
    foreach ($trusted_hosts as $trusted_host) {
        $trusted_host = phpwcms_validate_url_host($trusted_host);
        if ($trusted_host === '') {
            continue;
        }
        if (strtolower(preg_replace('/:[0-9]+$/', '', $trusted_host)) === $host) {
            return true;
        }
    }

    return false;
}

/**
 * Base URL for links embedded in outgoing mail. Returns an empty string when
 * the site URL was derived from an unverified request host, so a caller must
 * not send such a link: a forged Host header would otherwise be mailed out.
 *
 * Every mailer that embeds an absolute link must use this function instead of
 * PHPWCMS_URL: frontend password reminder, form double opt-in, newsletter
 * verification, guestbook notification, e-card, profile notifications, the
 * feed import status mail and the backend newsletter send. Callers treat an
 * empty return as "do not send".
 *
 * @return string
 */
function phpwcms_mail_site_url() {
    return phpwcms_site_url_is_trusted() ? PHPWCMS_URL : '';
}

function get_full_url($use_forwarded_host = false, $set_protocol = true) {
    return get_url_origin($use_forwarded_host, $set_protocol) . $_SERVER['REQUEST_URI'];
}

function get_base_url($use_forwarded_host = false, $set_protocol = true) {
    $script_name = basename($_SERVER['SCRIPT_FILENAME']);
    $uri_path = explode($script_name, $_SERVER['PHP_SELF'], 2);

    return rtrim(get_url_origin($use_forwarded_host, $set_protocol) . $uri_path[0], '/');
}

function logdir_exists() {
    // always check if the log dir exists
    if (@!is_dir(PHPWCMS_LOGDIR)) {
        if (_mkdir(PHPWCMS_LOGDIR)) {
            @file_put_contents(PHPWCMS_LOGDIR . '/.htaccess', 'Deny from all');
            @file_put_contents(PHPWCMS_LOGDIR . '/index.html', '<html><head><title></title><meta content="0; url=../" http-equiv="refresh"/></head></html>');
        }
    }
}

function get_default_article_meta() {
    return [
        'class' => '',
        'noindex' => 0,
        'nofollow' => 0,
    ];
}

/**
 * Return the html dir attribute for the given (or current backend) language,
 * 'dir="rtl"' for RTL scripts or an empty string for LTR.
 */
function get_html_dir_attribute($lang = '') {
    static $rtlLanguages = ['ar', 'he', 'fa', 'ur'];
    if ($lang === '') {
        $lang = $GLOBALS['BE']['LANG'] ?? '';
    }
    return in_array($lang, $rtlLanguages, true) ? ' dir="rtl"' : '';
}

/**
 * Build the backend <html> opening tag with lang, dir and theme attributes.
 * $lang defaults to the current backend language.
 * Set $withTheme to false for pages without the theme switcher.
 */
function get_backend_html_tag_attributes($lang = '', $withTheme = true) {
    if (empty($lang)) {
        $lang = $GLOBALS['BE']['LANG'] ?? ($_SESSION['wcs_user_lang'] ?? 'en');
    }
    $attributes = 'lang="' . html($lang) . '"';
    $attributes .= get_html_dir_attribute($lang);
    if ($withTheme && function_exists('get_backend_theme')) {
        $attributes .= ' data-theme="' . html(get_backend_theme()) . '"';
    }
    return $attributes;
}

/**
 * Inline theme boot script, must run before the stylesheet renders
 * to prevent a light/dark flash (FOUC). Sets both data-theme (the
 * stored preference) and data-bs-theme (the resolved theme).
 */
function get_theme_boot_script() {
    // server value (session/DB) is authoritative — localStorage only acts as
    // fallback for a toggle whose AJAX persistence failed
    if (function_exists('get_backend_theme')) {
        $themeCondition = '"' . html(get_backend_theme()) . '" || ';
    } else {
        $themeCondition = '';
    }
    $themeCondition .= 'localStorage.getItem("phpwcms_theme") || "auto"';
    return '<script>
        (function() {
            let theme = ' . $themeCondition . ';
            if (theme !== "light" && theme !== "dark" && theme !== "auto") {
                theme = "auto";
            }
            document.documentElement.setAttribute("data-theme", theme);
            if (theme === "auto") {
                theme = (window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches) ? "dark" : "light";
            }
            document.documentElement.setAttribute("data-bs-theme", theme === "dark" ? "dark" : "light");
        })();
    </script>';
}
