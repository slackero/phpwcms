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

/**
 * Parameters excluded from switch detection even when their values look
 * boolean-like (0/1 or true/false): numeric settings and enums edited in
 * the Values form instead of as toggles.
 */
const PHPWCMS_CONFIG_NON_SWITCH = array(
    'SMTP_DEBUG',
    'be_lang_parse',
    'cache_timeout',
    'cp_default',
    'db_version',
    'recipient_count',
    'sharpen_level',
    'wysiwyg_editor',
);

/**
 * Backend-translated string with English fallback (for CLI/tests).
 *
 * @param string $key
 * @param string $default
 * @return string
 */
function phpwcms_config_text(string $key, string $default): string
{
    $bl = $GLOBALS['BL'] ?? null;
    if (is_array($bl) && isset($bl[$key]) && is_string($bl[$key]) && $bl[$key] !== '') {
        return $bl[$key];
    }

    return $default;
}

/**
 * Translated parameter hint for a known config key, falling back to the
 * original conf.inc.php comment.
 *
 * @param string $key
 * @param string $info
 * @return string
 */
function phpwcms_config_hint(string $key, string $info): string
{
    $lang_key = 'be_config_hint_' . strtolower((string)preg_replace('/[^A-Za-z0-9]+/', '_', $key));
    $text = phpwcms_config_text($lang_key, '');

    if ($text !== '') {
        return $text;
    }

    // raw conf.inc.php comment: entity-encode non-ASCII so legacy charsets stay intact
    $encoded = preg_replace_callback('/[^\x00-\x7F]/u', static function (array $match): string {
        return '&#' . mb_ord($match[0], 'UTF-8') . ';';
    }, $info);

    return is_string($encoded) ? $encoded : $info;
}

/**
 * Trailing `//` comment of a parsed assignment.
 *
 * @param string $code
 * @param array{end: int, line_end: int} $param
 * @return string
 */
function phpwcms_config_comment(string $code, array $param): string
{
    $trail = ltrim(substr($code, $param['end'], max(0, $param['line_end'] - $param['end'])));

    return strncmp($trail, '//', 2) === 0 ? trim(substr($trail, 2)) : '';
}

/**
 * Resolve the displayed hint: a customized conf comment wins; otherwise use
 * the translated catalog hint (falling back to the conf/dist comment). When a
 * dist comment is reworded later, administrators should sync their conf
 * comment to keep catalog hints active.
 *
 * @param string $key
 * @param string $conf_info
 * @param string $dist_info
 * @return string
 */
function phpwcms_config_resolve_hint(string $key, string $conf_info, string $dist_info): string
{
    if ($conf_info !== '' && $dist_info !== '' && trim($conf_info) !== trim($dist_info)) {
        return $conf_info;
    }

    return phpwcms_config_hint($key, $conf_info !== '' ? $conf_info : $dist_info);
}

/**
 * Map a dist parameter to a display group: the dist section for its own
 * sections, finer topic groups for the large "other stuff" section.
 *
 * @param string $key
 * @param string $section
 * @return string
 */
function phpwcms_config_group_key(string $key, string $section): string
{
    if ($section === 'database values') {
        return 'database';
    }
    if ($section === 'site values') {
        return 'site';
    }
    if ($section === 'paths') {
        return 'paths';
    }
    if ($section === 'content values') {
        return 'content';
    }
    if ($section === 'Email specific settings (based on phpMailer)') {
        return 'email';
    }
    if ($section === 'Backend Dashboard Support/Contact settings') {
        return 'dashboard';
    }
    if (stripos($section, 'White Label Branding') === 0) {
        return 'whitelabel';
    }

    $groups = array(
        'urls' => array('rewrite_url', 'rewrite_ext', 'alias_allow_slash', 'alias_allow_utf8', 'alias_auto_path', 'alias_maxlength', 'allow_empty_alias', 'force301_id2alias', 'force301_2struct', 'canonical_off', 'base_href', 'GET_pageinfo', 'disable_next_prev', 'cmsimage_redirect', 'remove_empty_get_vars'),
        'language' => array('lang_parse', 'use_content_lang', 'be_lang_parse', 'default_lang', 'DOCTYPE_LANG', 'frontend_lang_key', 'charset', 'php_charset', 'i18n_parse', 'i18n_complex', 'i18n_lang_file_max_size', 'i18n_token_max_length'),
        'images' => array('responsive', 'image_library', 'library_path', 'jpg_quality', 'webp_quality', 'sharpen_level', 'webp_enable', 'resize_animated_gif', 'gd_memcheck_off', 'imgext_disabled', 'multimedia_ext', 'im_fix_colorspace', 'opengraph_imagesize', 'video-js', 'lazy_loading', 'enable_pdf', 'wkhtmltopdf_path'),
        'editor' => array('wysiwyg_editor', 'wysiwyg_strip_trailing', 'FCK_FileBrowser', 'allow_cntPHP_rt', 'enable_inline_php', 'enable_url_rptag'),
        'cache' => array('cache_enabled', 'cache_timeout', 'version_check'),
        'security' => array('SESSION_FEinit', 'Login_IPcheck', 'login_autocomplete', 'session_name', 'session.cookie_httponly.off', 'session.cookie_samesite', 'trusted_proxy_priority_header', 'form_salt', 'enable_GDPR', 'usergroup_support', 'allow_remote_URL', 'allow_ext_init', 'allow_ext_render', 'login.php'),
        'backend' => array('enable_backend_newsletter', 'enable_backend_module', 'enable_messages', 'enable_seolog', 'cp_default', 'recipient_count', 'feuser_regkey'),
        'rendering' => array('header_XML', 'mode_XHTML', 'IE7-js', 'render_device', 'detect_pixelratio', 'render_clean_html', 'js_in_body', 'viewport', 'X-UA-Compatible', 'header_comment', 'disable_generator', 'disable_processed_in', 'parse_html_mode'),
        'defaults' => array('set_article_active', 'article_ownership', 'set_category_active', 'set_file_active', 'set_news_active', 'log_404error', 'trash_delete_files', 'cnt_sort', 'inline_download', 'sanitize_dlname', 'form_tracking', 'frontend_edit', 'allowed_upload_ext'),
    );
    foreach ($groups as $group => $keys) {
        if (in_array($key, $keys, true)) {
            return $group;
        }
    }

    return 'other';
}

/**
 * Tokenize PHP source with byte offsets.
 *
 * @param string $code
 * @return array<int, array{0: int|string, 1: string, 2: int}>
 */
function phpwcms_config_tokens(string $code): array
{
    $tokens = array();
    $pos = 0;
    foreach (token_get_all($code) as $token) {
        $text = is_array($token) ? $token[1] : $token;
        $tokens[] = array(is_array($token) ? $token[0] : $token, $text, $pos);
        $pos += strlen($text);
    }

    return $tokens;
}

/**
 * Classify a literal expression used in a configuration assignment.
 *
 * @param string $expr
 * @return array{type: string, value: bool|int|float|string|null, quote: string}
 */
function phpwcms_config_literal(string $expr): array
{
    $expr = trim($expr);
    if (preg_match('/^(true|false)$/i', $expr, $match)) {
        return array('type' => 'bool', 'value' => strtolower($match[1]) === 'true', 'quote' => '');
    }
    if (preg_match('/^([\'"])(true|false)\1$/i', $expr, $match)) {
        return array('type' => 'quoted_bool', 'value' => strtolower($match[2]) === 'true', 'quote' => $match[1]);
    }
    if (preg_match('/^([\'"])([01])\1$/', $expr, $match)) {
        return array('type' => 'quoted_int', 'value' => $match[2] === '1', 'quote' => $match[1]);
    }
    if (preg_match('/^-?\d+$/', $expr)) {
        return array('type' => 'int', 'value' => $expr === '0' || $expr === '1' ? $expr === '1' : (int)$expr, 'quote' => '');
    }
    if (preg_match('/^-?(?:(?:\d+\.\d*|\.\d+)(?:[eE][+-]?\d+)?|\d+[eE][+-]?\d+)$/', $expr)) {
        return array('type' => 'float', 'value' => (float)$expr, 'quote' => '');
    }
    if (preg_match('/^\'(?:[^\'\\\\]|\\\\.)*\'$/s', $expr)) {
        $inner = substr($expr, 1, -1);
        $value = (string)preg_replace_callback("/\\\\([\\\\'])/", static function (array $match): string {
            return $match[1];
        }, $inner);
        return array('type' => 'string', 'value' => $value, 'quote' => "'");
    }
    if (preg_match('/^"(?:[^"\\\\]|\\\\.)*"$/s', $expr)) {
        $inner = substr($expr, 1, -1);
        if (!preg_match('/(?<!\\\\)\$/', $inner)) {
            return array('type' => 'string', 'value' => stripcslashes($inner), 'quote' => '"');
        }
    }
    if (strtolower($expr) === 'null') {
        return array('type' => 'null', 'value' => null, 'quote' => '');
    }

    return array('type' => 'other', 'value' => null, 'quote' => '');
}

/**
 * Parse `$phpwcms[...] = ...;` assignments without executing the code.
 *
 * Keys are dotted paths (`db_host`, `foo.bar`). When a key is assigned more
 * than once the last assignment wins, matching PHP runtime behaviour.
 *
 * @param string $code
 * @return array<string, array{key: string, start: int, end: int, line_start: int, line_end: int, comment_start: int, value_start: int, value_end: int, value: string, literal: array{type: string, value: bool|int|float|string|null, quote: string}, comments: array<int, string>}>
 */
function phpwcms_config_parse(string $code): array
{
    $tokens = phpwcms_config_tokens($code);
    $count = count($tokens);
    $skip = array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT);
    $next = static function (int $index) use ($tokens, $count, $skip): int {
        do {
            $index++;
        } while ($index < $count && in_array($tokens[$index][0], $skip, true));

        return $index;
    };

    $result = array();
    for ($i = 0; $i < $count; $i++) {
        if ($tokens[$i][0] !== T_VARIABLE || $tokens[$i][1] !== '$phpwcms') {
            continue;
        }

        $key = '';
        $valid = true;
        $j = $next($i);
        while ($j < $count && $tokens[$j][0] === '[') {
            $k = $next($j);
            if ($k >= $count) {
                $valid = false;
                break;
            }
            $type = $tokens[$k][0];
            if ($type === T_CONSTANT_ENCAPSED_STRING) {
                $part = substr($tokens[$k][1], 1, -1);
            } elseif ($type === T_LNUMBER) {
                $part = $tokens[$k][1];
            } else {
                $valid = false;
                break;
            }
            $close = $next($k);
            if ($close >= $count || $tokens[$close][0] !== ']') {
                $valid = false;
                break;
            }
            $key = $key === '' ? $part : $key . '.' . $part;
            $j = $next($close);
        }
        if (!$valid || $key === '' || $j >= $count || $tokens[$j][0] !== '=') {
            continue;
        }

        $depth = 0;
        $semi = -1;
        for ($m = $j + 1; $m < $count; $m++) {
            $char = $tokens[$m][0];
            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ')' || $char === ']' || $char === '}') {
                if ($depth > 0) {
                    $depth--;
                }
            } elseif ($char === ';' && $depth === 0) {
                $semi = $m;
                break;
            }
        }
        if ($semi < 0) {
            continue;
        }

        $start = $tokens[$i][2];
        $end = $tokens[$semi][2] + 1;
        $expr_start = $tokens[$j][2] + strlen($tokens[$j][1]);
        $raw = substr($code, $expr_start, $tokens[$semi][2] - $expr_start);
        $value = trim($raw);
        $value_start = $expr_start + (strlen($raw) - strlen(ltrim($raw)));
        $value_end = $value_start + strlen($value);

        $line_start = strrpos(substr($code, 0, $start), "\n");
        $line_start = $line_start === false ? 0 : $line_start + 1;
        $line_end = strpos($code, "\n", $tokens[$semi][2]);
        $line_end = $line_end === false ? strlen($code) : $line_end + 1;

        // contiguous // comment block directly above the assignment
        $comment_start = $line_start;
        $cursor = $line_start;
        while ($cursor > 0) {
            $prev_nl = strrpos(substr($code, 0, $cursor - 1), "\n");
            $prev_start = $prev_nl === false ? 0 : $prev_nl + 1;
            $prev_line = substr($code, $prev_start, $cursor - 1 - $prev_start);
            if (strncmp(ltrim(rtrim($prev_line, "\r")), '//', 2) !== 0) {
                break;
            }
            $comment_start = $prev_start;
            $cursor = $prev_start;
        }
        $comments = array();
        if ($comment_start < $line_start) {
            foreach (explode("\n", rtrim(substr($code, $comment_start, $line_start - $comment_start - 1), "\r")) as $line) {
                $comments[] = rtrim($line, "\r");
            }
        }

        $result[$key] = array(
            'key' => $key,
            'start' => $start,
            'end' => $end,
            'line_start' => $line_start,
            'line_end' => $line_end,
            'comment_start' => $comment_start,
            'value_start' => $value_start,
            'value_end' => $value_end,
            'value' => $value,
            'literal' => phpwcms_config_literal($value),
            'comments' => $comments,
        );
        $i = $semi;
    }

    return $result;
}

/**
 * Keys whose value must not be shown in clear text on the page.
 *
 * @param string $key
 * @return bool
 */
function phpwcms_config_is_sensitive(string $key): bool
{
    $parts = explode('.', $key);
    $leaf = (string)end($parts);

    return in_array($leaf, array('db_pass', 'admin_pass', 'SMTP_PASS', 'SMTP_CLIENT_SECRET', 'SMTP_REFRESH_TOKEN', 'form_token_key', 'whitelabel_key'), true)
        || preg_match('/(?:^|_)(?:pass|passwd|password|secret)(?:_|$)/i', $leaf) === 1
        || preg_match('/(?:^|_)token(?:_key|_secret)?$/i', $leaf) === 1;
}

/**
 * Whether a parameter name is protected by name alone.
 *
 * @param string $key
 * @return bool
 */
function phpwcms_config_is_protected_key(string $key): bool
{
    return in_array($key, array('admin_user', 'admin_pass'), true) || strncmp($key, 'db_', 3) === 0;
}

/**
 * Whether a parameter name belongs to White Label Branding by name alone.
 *
 * @param string $key
 * @return bool
 */
function phpwcms_config_is_white_label_key(string $key): bool
{
    return $key === 'whitelabel_key' || strncmp($key, 'brand_', 6) === 0;
}

/**
 * Parameter keys that belong to the White Label Branding section.
 *
 * @param string $dist
 * @return array<int, string>
 */
function phpwcms_config_white_label_keys(string $dist): array
{
    $sections = phpwcms_config_sections($dist);
    $keys = array();
    foreach (array_keys(phpwcms_config_parse($dist)) as $key) {
        $in_section = isset($sections[$key]) && stripos($sections[$key], 'White Label Branding') === 0;
        if ($in_section || phpwcms_config_is_white_label_key($key)) {
            $keys[] = $key;
        }
    }

    return $keys;
}

/**
 * Parameter keys that are never offered for editing or toggling: database
 * connection values and backend access credentials.
 *
 * @param string $dist
 * @return array<int, string>
 */
function phpwcms_config_protected_keys(string $dist): array
{
    $keys = array_keys(phpwcms_config_parse($dist));
    $sections = phpwcms_config_sections($dist);
    $protected = array('admin_user', 'admin_pass');
    foreach ($keys as $key) {
        $in_section = isset($sections[$key]) && stripos($sections[$key], 'database values') === 0;
        if ($in_section || phpwcms_config_is_protected_key($key)) {
            $protected[] = $key;
        }
    }

    return array_values(array_unique($protected));
}

/**
 * Keys excluded from write actions and value editing: protected keys always,
 * White Label keys except whitelabel_key while no valid license is active.
 *
 * @param string $conf
 * @param string $dist
 * @param bool $license_active
 * @return array<int, string>
 */
function phpwcms_config_excluded_keys(string $conf, string $dist, bool $license_active): array
{
    $excluded = phpwcms_config_protected_keys($dist);
    foreach (array_keys(phpwcms_config_parse($conf)) as $key) {
        if (phpwcms_config_is_protected_key($key)) {
            $excluded[] = $key;
        } elseif (!$license_active && phpwcms_config_is_white_label_key($key) && $key !== 'whitelabel_key') {
            $excluded[] = $key;
        }
    }
    if (!$license_active) {
        $excluded = array_merge($excluded, array_diff(phpwcms_config_white_label_keys($dist), array('whitelabel_key')));
    }

    return array_values(array_unique($excluded));
}

/**
 * Map each dist parameter key to the section comment directly above it.
 *
 * @param string $code
 * @return array<string, string>
 */
function phpwcms_config_sections(string $code): array
{
    $sections = array();
    $current = '';
    foreach (phpwcms_config_parse($code) as $key => $param) {
        if ($param['comments'] !== array()) {
            $current = trim(substr(trim($param['comments'][0]), 2));
        }
        if ($current !== '') {
            $sections[$key] = $current;
        }
    }

    return $sections;
}

/**
 * Compare parsed conf and dist assignments.
 *
 * @param array<string, mixed> $conf
 * @param array<string, mixed> $dist
 * @return array{missing: array<int, string>, extra: array<int, string>}
 */
function phpwcms_config_diff(array $conf, array $dist): array
{
    return array(
        'missing' => array_values(array_diff(array_keys($dist), array_keys($conf))),
        'extra' => array_values(array_diff(array_keys($conf), array_keys($dist))),
    );
}

/**
 * Insert parameters missing from conf.inc.php at the position of the nearest
 * preceding parameter from the dist file. Copies the dist comment block and
 * keeps the line ending style of the conf file.
 *
 * @param string $conf
 * @param string $dist
 * @param array<int, string> $exclude Keys that must never be added automatically
 * @return string
 */
function phpwcms_config_add(string $conf, string $dist, array $exclude = array()): string
{
    $conf_params = phpwcms_config_parse($conf);
    $dist_params = phpwcms_config_parse($dist);
    $missing = array_values(array_diff(phpwcms_config_diff($conf_params, $dist_params)['missing'], $exclude));
    if ($missing === array()) {
        return $conf;
    }

    $eol = substr_count($conf, "\r\n") > substr_count($conf, "\n") / 2 ? "\r\n" : "\n";
    $missing_lookup = array_flip($missing);
    $first = reset($conf_params);
    $anchor = $first === false ? strlen($conf) : $first['comment_start'];
    $inserts = array();
    $seen_comments = array();

    foreach ($dist_params as $key => $param) {
        if (!isset($missing_lookup[$key])) {
            if (isset($conf_params[$key])) {
                $anchor = $conf_params[$key]['line_end'];
            }
            continue;
        }

        $lines = array();
        foreach ($param['comments'] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || isset($seen_comments[$trimmed]) || strpos($conf, $trimmed) !== false) {
                continue;
            }
            $seen_comments[$trimmed] = true;
            $lines[] = rtrim($line, "\r");
        }
        $statement = rtrim(substr($dist, $param['line_start'], $param['line_end'] - $param['line_start']), "\r\n");
        foreach (explode("\n", $statement) as $line) {
            $lines[] = rtrim($line, "\r");
        }
        $block = str_replace(array("\r\n", "\n"), array("\n", $eol), implode("\n", $lines) . "\n");
        if (!isset($inserts[$anchor])) {
            $inserts[$anchor] = '';
        }
        $inserts[$anchor] .= $block;
    }

    krsort($inserts);
    $result = $conf;
    foreach ($inserts as $pos => $block) {
        if ($pos > 0 && substr($result, $pos - 1, 1) !== "\n") {
            $block = $eol . $block;
        }
        $result = substr($result, 0, $pos) . $block . substr($result, $pos);
    }

    return $result;
}

/**
 * Brace depth at a byte offset (`{` opens, `}` closes).
 *
 * @param string $code
 * @param int $offset
 * @return int
 */
function phpwcms_config_brace_depth(string $code, int $offset): int
{
    $depth = 0;
    foreach (token_get_all(substr($code, 0, $offset)) as $token) {
        $id = is_array($token) ? $token[0] : $token;
        if ($id === '{' || $id === T_CURLY_OPEN || $id === T_DOLLAR_OPEN_CURLY_BRACES) {
            $depth++;
        } elseif ($id === '}' && $depth > 0) {
            $depth--;
        }
    }

    return $depth;
}

/**
 * Remove all assignments of a parameter. Returns null when removal is not
 * line-safe (shared line, braced block, control structure or too many duplicates).
 *
 * @param string $code
 * @param string $key
 * @return string|null
 */
function phpwcms_config_remove(string $code, string $key): ?string
{
    for ($i = 0; $i < 50; $i++) {
        $params = phpwcms_config_parse($code);
        if (!isset($params[$key])) {
            return $code;
        }
        $param = $params[$key];
        $before = substr($code, $param['line_start'], $param['start'] - $param['line_start']);
        if (trim($before) !== '' || phpwcms_config_brace_depth($code, $param['start']) > 0) {
            return null;
        }
        $rest = substr($code, $param['end'], max(0, $param['line_end'] - $param['end']));
        if (!preg_match('~^[ \t]*((//|#)[^\r\n]*)?\r?\n?$~', $rest)) {
            return null;
        }
        $remove_start = $param['line_start'];
        if ($param['comments'] !== array() && !preg_match('/^\s*\$phpwcms\s*\[/', substr($code, $param['line_end']))) {
            // no following parameter uses this comment as a section header
            $remove_start = $param['comment_start'];
        }
        $code = substr($code, 0, $remove_start) . substr($code, $param['line_end']);
    }

    return null;
}

/**
 * List boolean switch candidates with their current state and trailing comment.
 *
 * @param string $code
 * @param string $dist
 * @return array<string, array{enabled: bool, info: string, style: string, quote: string}>
 */
function phpwcms_config_switches(string $code, string $dist): array
{
    $conf_params = phpwcms_config_parse($code);
    $dist_params = phpwcms_config_parse($dist);
    $bool_types = array('bool', 'quoted_bool');
    $int_types = array('int', 'quoted_int');
    $all_types = array_merge($bool_types, $int_types);
    $list = array();

    foreach ($dist_params as $key => $dist_param) {
        if (!isset($conf_params[$key])) {
            continue;
        }
        $dist_type = $dist_param['literal']['type'];
        $conf_param = $conf_params[$key];
        $conf_type = $conf_param['literal']['type'];
        $is_switch = (in_array($dist_type, $bool_types, true) || in_array($dist_type, $int_types, true))
            && is_bool($dist_param['literal']['value'])
            && is_bool($conf_param['literal']['value'])
            && !in_array($key, PHPWCMS_CONFIG_NON_SWITCH, true);
        if (!$is_switch || !in_array($conf_type, $all_types, true)) {
            continue;
        }
        $info = phpwcms_config_resolve_hint($key, phpwcms_config_comment($code, $conf_param), phpwcms_config_comment($dist, $dist_param));
        $list[$key] = array(
            'enabled' => (bool)$conf_param['literal']['value'],
            'info' => $info,
            'style' => $conf_type,
            'quote' => $conf_param['literal']['quote'],
        );
    }

    return $list;
}

/**
 * Write the enabled switches while preserving the original literal style
 * (`true`/`false`, `'true'`/`'false'`, `1`/`0`, `'1'`/`'0'`). Only switches
 * that exist in the dist file are touched.
 *
 * @param string $code
 * @param array<int, string> $enabled
 * @param string $dist
 * @param array<int, string> $exclude Keys that must never be changed
 * @return string
 */
function phpwcms_config_set_switches(string $code, array $enabled, string $dist, array $exclude = array()): string
{
    $switches = phpwcms_config_switches($code, $dist);
    $exclude_lookup = array_flip($exclude);
    $params = phpwcms_config_parse($code);
    $enabled_lookup = array_flip(array_map('strval', $enabled));
    $replacements = array();

    foreach ($switches as $key => $switch) {
        if (isset($exclude_lookup[$key])) {
            continue;
        }
        $want = isset($enabled_lookup[$key]);
        if ($want === $switch['enabled'] || !isset($params[$key])) {
            continue;
        }
        switch ($switch['style']) {
            case 'bool':
                $value = $want ? 'true' : 'false';
                break;
            case 'quoted_bool':
                $value = $switch['quote'] . ($want ? 'true' : 'false') . $switch['quote'];
                break;
            case 'int':
                $value = $want ? '1' : '0';
                break;
            case 'quoted_int':
                $value = $switch['quote'] . ($want ? '1' : '0') . $switch['quote'];
                break;
            default:
                continue 2;
        }
        $replacements[] = array($params[$key]['value_start'], $params[$key]['value_end'], $value);
    }

    usort($replacements, static function (array $a, array $b): int {
        return $b[0] <=> $a[0];
    });
    foreach ($replacements as $replacement) {
        $code = substr_replace($code, $replacement[2], $replacement[0], $replacement[1] - $replacement[0]);
    }

    return $code;
}

/**
 * Known value choices for configuration parameters with a fixed set of
 * allowed options. Keys are parameter names, values map stored value to label.
 *
 * @return array<string, array<string|int, string|array<string|int, string>>>
 */
function phpwcms_config_options(): array
{
    $options = array(
        'image_library' => array(
            'GD2' => 'GD2',
            'Imagick' => 'Imagick',
            'ImageMagick' => 'ImageMagick',
            'GraphicsMagick' => 'GraphicsMagick',
            'GM' => 'GM',
            'NetPBM' => 'NetPBM',
        ),
        'wysiwyg_editor' => array(
            '0' => '0 &#8212; ' . phpwcms_config_text('be_config_opt_wysiwyg_none', 'no WYSIWYG editor'),
            '1' => '1 &#8212; ' . phpwcms_config_text('be_config_opt_wysiwyg_legacy', 'CKEditor (legacy)'),
            '2' => '2 &#8212; TinyMCE 8',
        ),
        'wysiwyg_strip_trailing' => array(
            'basic' => 'basic',
            'all' => 'all',
        ),
        'mode_XHTML' => array(
            '1' => '1 &#8212; XHTML 1.0 Transitional',
            '0' => '0 &#8212; HTML 4.01 Transitional',
            '2' => '2 &#8212; XHTML 1.0 Strict',
            '3' => '3 &#8212; HTML5',
        ),
        'header_XML' => array(
            '0' => '0 &#8212; text/html',
            '1' => '1 &#8212; application/xhtml+xml',
        ),
        'SMTP_MAILER' => array(
            'mail' => 'mail',
            'smtp' => 'smtp',
            'sendmail' => 'sendmail',
            'qmail' => 'qmail',
        ),
        'SMTP_SECURE' => array(
            '' => phpwcms_config_text('be_config_opt_none', '&#8212; (none)'),
            'ssl' => 'ssl',
            'tls' => 'tls',
        ),
        'SMTP_AUTH_TYPE' => array(
            '' => phpwcms_config_text('be_config_opt_none', '&#8212; (none)'),
            'CRAM-MD5' => 'CRAM-MD5',
            'LOGIN' => 'LOGIN',
            'PLAIN' => 'PLAIN',
            'XOAUTH2' => 'XOAUTH2',
        ),
        'SMTP_XOAUTH_PROVIDER' => array(
            '' => phpwcms_config_text('be_config_opt_none', '&#8212; (none)'),
            'Google' => 'Google',
            'Microsoft' => 'Microsoft',
            'Azure' => 'Azure',
        ),
        'SMTP_DEBUG' => array(
            '0' => '0 &#8212; ' . phpwcms_config_text('be_config_opt_debug_off', 'off'),
            '1' => '1 &#8212; ' . phpwcms_config_text('be_config_opt_debug_client', 'client messages'),
            '2' => '2 &#8212; ' . phpwcms_config_text('be_config_opt_debug_both', 'client and server messages'),
            '3' => '3 &#8212; ' . phpwcms_config_text('be_config_opt_debug_status', 'plus connection status'),
            '4' => '4 &#8212; ' . phpwcms_config_text('be_config_opt_debug_low', 'low-level data'),
        ),
        'sharpen_level' => array(
            '0' => '0 &#8212; ' . phpwcms_config_text('be_config_opt_sharpen_none', 'no'),
            '1' => '1',
            '2' => '2',
            '3' => '3',
            '4' => '4',
            '5' => '5 &#8212; ' . phpwcms_config_text('be_config_opt_sharpen_extra', 'extra sharp'),
        ),
        'cnt_sort' => array(
            '' => phpwcms_config_text('be_config_opt_default', '&#8212; (default)'),
            'a-z' => 'a-z',
            'z-a' => 'z-a',
        ),
        'session.cookie_samesite' => array(
            'Lax' => 'Lax',
            'Strict' => 'Strict',
            'None' => 'None (' . phpwcms_config_text('be_config_opt_deprecated', 'deprecated') . ')',
        ),
        'lazy_loading' => array(
            'lazy' => 'lazy',
            'eager' => 'eager',
            'auto' => 'auto',
        ),
        'be_lang_parse' => array(
            'false' => 'false',
            'BBCode' => 'BBCode',
            'BraceCode' => 'BraceCode',
        ),
        'parse_html_mode' => array(
            'null' => 'null',
            '' => 'null',
            'before' => 'before',
            'after' => 'after',
            'before+after' => 'before+after',
        ),
    );

    $timezones = array('' => phpwcms_config_text('be_config_opt_default', '&#8212; (default)'));
    if (function_exists('timezone_identifiers_list')) {
        $groups = array();
        foreach (timezone_identifiers_list(DateTimeZone::ALL_WITH_BC) as $zone) {
            $slash = strpos($zone, '/');
            $group = $slash === false ? 'Other' : substr($zone, 0, $slash);
            $groups[$group][$zone] = $zone;
        }
        $timezones += $groups;
    }
    $options['php_timezone'] = $timezones;

    return $options;
}

/**
 * Flatten an options map (including optgroup sub-arrays) to value => label.
 *
 * @param array<string|int, string|array<string|int, string>> $options
 * @return array<string, string>
 */
function phpwcms_config_option_values(array $options): array
{
    $flat = array();
    foreach ($options as $key => $value) {
        if (is_array($value)) {
            foreach ($value as $sub_key => $sub_value) {
                $flat[(string)$sub_key] = (string)$sub_value;
            }
        } else {
            $flat[(string)$key] = (string)$value;
        }
    }

    return $flat;
}

/**
 * List editable scalar values (string, int, float) that exist in both files
 * and are not switches.
 *
 * @param string $code
 * @param string $dist
 * @return array<string, array{value: string, type: string, quote: string, info: string, options: array<string|int, string>, sensitive: bool}>
 */
function phpwcms_config_inputs(string $code, string $dist): array
{
    $conf_params = phpwcms_config_parse($code);
    $dist_params = phpwcms_config_parse($dist);
    $switches = phpwcms_config_switches($code, $dist);
    $options = phpwcms_config_options();
    $protected = array_flip(phpwcms_config_protected_keys($dist));
    $list = array();

    foreach (array_keys($dist_params) as $key) {
        if (!isset($conf_params[$key]) || isset($switches[$key]) || isset($protected[$key])) {
            continue;
        }
        $param = $conf_params[$key];
        $literal = $param['literal'];
        $key_options = $options[$key] ?? array();
        $allowed_types = array('string', 'int', 'float');
        if ($key_options !== array()) {
            $allowed_types[] = 'bool';
            $allowed_types[] = 'null';
        }
        if (!in_array($literal['type'], $allowed_types, true)) {
            continue;
        }
        if ($literal['type'] === 'string') {
            $value = (string)$literal['value'];
            if (strpos($value, "\n") !== false || strpos($value, "\r") !== false) {
                continue;
            }
        } elseif ($literal['type'] === 'bool') {
            $value = $literal['value'] ? 'true' : 'false';
        } elseif ($literal['type'] === 'null') {
            $value = 'null';
        } else {
            $value = $param['value'];
        }
        $info = phpwcms_config_resolve_hint($key, phpwcms_config_comment($code, $param), phpwcms_config_comment($dist, $dist_params[$key]));
        $list[$key] = array(
            'value' => $value,
            'type' => $literal['type'],
            'quote' => $literal['quote'],
            'info' => $info,
            'options' => $key_options,
            'sensitive' => phpwcms_config_is_sensitive($key),
        );
    }

    return $list;
}

/**
 * Replace edited scalar values while preserving string quote style. Throws
 * InvalidArgumentException with the parameter key when a value is invalid.
 *
 * @param string $code
 * @param array<string, mixed> $values
 * @param string $dist
 * @param array<int, string> $force_empty Sensitive keys explicitly cleared by the user
 * @return string
 */
function phpwcms_config_set_inputs(string $code, array $values, string $dist, array $force_empty = array()): string
{
    $inputs = phpwcms_config_inputs($code, $dist);
    $params = phpwcms_config_parse($code);
    $replacements = array();

    foreach ($inputs as $key => $input) {
        if (!array_key_exists($key, $values) || !isset($params[$key])) {
            continue;
        }
        $value = trim((string)$values[$key]);
        if ($input['options'] !== array()) {
            if ($input['type'] === 'string') {
                $value = (string)$values[$key];
            }
            if ($value === $input['value']) {
                continue;
            }
            if (!array_key_exists($value, phpwcms_config_option_values($input['options']))) {
                throw new InvalidArgumentException($key);
            }
            if (in_array($value, array('true', 'false', 'null'), true)) {
                $literal = $value;
            } elseif (in_array($input['type'], array('int', 'bool'), true) && preg_match('/^-?\d+$/', $value)) {
                $literal = $value;
            } elseif ($input['quote'] === '"') {
                $literal = '"' . str_replace(array('\\', '"', '$'), array('\\\\', '\\"', '\\$'), $value) . '"';
            } else {
                $literal = "'" . str_replace(array('\\', "'"), array('\\\\', "\\'"), $value) . "'";
            }
        } elseif ($input['type'] === 'string') {
            $value = (string)$values[$key];
            if ($value === '' && $input['sensitive'] && !in_array($key, $force_empty, true)) {
                continue;
            }
            if (strpos($value, "\n") !== false || strpos($value, "\r") !== false) {
                throw new InvalidArgumentException($key);
            }
            if ($value === $input['value']) {
                continue;
            }
            if ($input['quote'] === '"') {
                $literal = '"' . str_replace(array('\\', '"', '$'), array('\\\\', '\\"', '\\$'), $value) . '"';
            } else {
                $literal = "'" . str_replace(array('\\', "'"), array('\\\\', "\\'"), $value) . "'";
            }
        } elseif ($input['type'] === 'int') {
            if (!preg_match('/^-?\d+$/', $value)) {
                throw new InvalidArgumentException($key);
            }
            if ($value === $input['value']) {
                continue;
            }
            $literal = $value;
        } elseif ($input['type'] === 'float') {
            if (!preg_match('/^-?(?:(?:\d+\.\d*|\.\d+)(?:[eE][+-]?\d+)?|\d+[eE][+-]?\d+)$/', $value)) {
                throw new InvalidArgumentException($key);
            }
            if ($value === $input['value']) {
                continue;
            }
            $literal = $value;
        } else {
            continue;
        }
        $replacements[] = array($params[$key]['value_start'], $params[$key]['value_end'], $literal);
    }

    usort($replacements, static function (array $a, array $b): int {
        return $b[0] <=> $a[0];
    });
    foreach ($replacements as $replacement) {
        $code = substr_replace($code, $replacement[2], $replacement[0], $replacement[1] - $replacement[0]);
    }

    return $code;
}

/**
 * Hint which code files still reference the parameter names.
 *
 * Scans include/, template/, setup/ and root *.php; skips the config
 * directory, vendor, third-party extensions, libraries, node_modules and .git.
 * Files larger than 2 MB are skipped. Matches quoted leaf names only, so
 * results are a hint, not proof. Returns null when no scan root exists.
 *
 * @param string $root
 * @param array<int, string> $keys
 * @return array<string, array{files: array<int, string>, total: int}>|null
 */
function phpwcms_config_usage(string $root, array $keys): ?array
{
    if ($keys === array()) {
        return array();
    }
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $cache_key = $root . '|' . implode("\0", array_map('strval', $keys));
    static $cache = array();
    if (array_key_exists($cache_key, $cache)) {
        return $cache[$cache_key];
    }
    if (!is_dir($root)) {
        return $cache[$cache_key] = null;
    }
    $result = array();
    $patterns = array();
    $leaves = array();
    foreach ($keys as $key) {
        $key = (string)$key;
        $parts = explode('.', $key);
        $leaf = (string)end($parts);
        $leaves[$key] = $leaf;
        $alternatives = array(preg_quote($leaf, '/'));
        if ($leaf !== $key) {
            $alternatives[] = preg_quote($key, '/');
        }
        $patterns[$key] = '/[\'\"](?:' . implode('|', $alternatives) . ')[\'\"]/';
        $result[$key] = array('files' => array(), 'total' => 0);
    }

    $exclude = array('/include/config/', '/include/vendor/', '/include/inc_ext/', '/template/lib/');
    $skip_names = array('vendor', 'node_modules', '.git');
    $filter = static function (SplFileInfo $file) use ($exclude, $skip_names, $root): bool {
        $path = str_replace('\\', '/', $file->getPathname());
        if ($file->isDir()) {
            if (in_array($file->getFilename(), $skip_names, true)) {
                return false;
            }
            $rel = substr($path, strlen($root));
            foreach ($exclude as $prefix) {
                if ($rel === rtrim($prefix, '/') || strpos($rel . '/', $prefix) === 0) {
                    return false;
                }
            }
            return true;
        }

        return $file->getExtension() === 'php';
    };

    $files = array();
    $has_root = false;
    foreach (array('/include', '/template', '/setup') as $sub) {
        $dir = $root . $sub;
        if (!is_dir($dir)) {
            continue;
        }
        $has_root = true;
        $iterator = new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS);
        $filtered = new RecursiveCallbackFilterIterator($iterator, $filter);
        $it = new RecursiveIteratorIterator($filtered, RecursiveIteratorIterator::LEAVES_ONLY, RecursiveIteratorIterator::CATCH_GET_CHILD);
        foreach ($it as $file) {
            $files[] = str_replace('\\', '/', $file->getPathname());
        }
    }
    foreach (glob($root . '/*.php') ?: array() as $file) {
        $has_root = true;
        $files[] = str_replace('\\', '/', $file);
    }
    if (!$has_root) {
        return $cache[$cache_key] = null;
    }

    foreach ($files as $path) {
        $size = @filesize($path);
        if ($size !== false && $size > 2 * 1024 * 1024) {
            continue;
        }
        $code = @file_get_contents($path);
        if ($code === false || $code === '') {
            continue;
        }
        $rel = substr($path, strlen($root) + 1);
        foreach ($keys as $key) {
            $key = (string)$key;
            if ((strpos($code, $leaves[$key]) === false && strpos($code, $key) === false) || !preg_match($patterns[$key], $code)) {
                continue;
            }
            $result[$key]['total']++;
            if (count($result[$key]['files']) < 3) {
                $result[$key]['files'][] = $rel;
            }
        }
    }

    return $cache[$cache_key] = $result;
}

/**
 * Validate the new configuration, back up the old file into PHPWCMS_BACKUP
 * and replace the file atomically. Throws RuntimeException on any failure.
 *
 * @param string $file
 * @param string $old
 * @param string $new
 * @return string Path to the backup file
 */
function phpwcms_config_save(string $file, string $old, string $new): string
{
    try {
        if (count(token_get_all($new, TOKEN_PARSE)) === 0) {
            throw new RuntimeException(phpwcms_config_text('be_config_err_empty', 'Configuration is empty.'));
        }
    } catch (ParseError $e) {
        throw new RuntimeException(sprintf(phpwcms_config_text('be_config_err_syntax', 'Syntax error in configuration: %s'), $e->getMessage()), 0, $e);
    }

    $backup_dir = defined('PHPWCMS_BACKUP') ? (string)PHPWCMS_BACKUP : '';
    if ($backup_dir === '' && defined('PHPWCMS_STORAGE_ROOT')) {
        $backup_dir = rtrim((string)PHPWCMS_STORAGE_ROOT, '/\\') . '/backup/';
    }
    $backup_dir = rtrim(str_replace('\\', '/', $backup_dir), '/');
    if ($backup_dir === '' || !is_dir($backup_dir) || !is_writable($backup_dir)) {
        throw new RuntimeException(sprintf(phpwcms_config_text('be_config_err_backup_dir', 'Backup directory is not writable: %s'), $backup_dir));
    }

    $perms = @fileperms($file);
    $perms = $perms === false ? 0644 : ($perms & 0777);

    $backup = $backup_dir . '/' . basename($file, '.php') . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.bak';
    if (file_put_contents($backup, $old, LOCK_EX) !== strlen($old)) {
        throw new RuntimeException(sprintf(phpwcms_config_text('be_config_err_backup_write', 'Could not write backup: %s'), $backup));
    }
    @chmod($backup, $perms);

    // keep the 20 newest backups for this file
    $backups = glob($backup_dir . '/' . basename($file, '.php') . '-*.bak') ?: array();
    if (count($backups) > 20) {
        sort($backups);
        foreach (array_slice($backups, 0, count($backups) - 20) as $old_backup) {
            if ($old_backup !== $backup) {
                @unlink($old_backup);
            }
        }
    }

    $dir = dirname($file);
    $tmp = @tempnam($dir, '.' . basename($file) . '.');
    if ($tmp === false || realpath(dirname($tmp)) !== realpath($dir)) {
        if (is_string($tmp)) {
            @unlink($tmp);
        }
        throw new RuntimeException(sprintf(phpwcms_config_text('be_config_err_temp', 'Could not write temporary file: %s'), $dir));
    }
    $old_umask = umask(0077);
    $written = file_put_contents($tmp, $new, LOCK_EX);
    umask($old_umask);
    if ($written !== strlen($new)) {
        @unlink($tmp);
        throw new RuntimeException(sprintf(phpwcms_config_text('be_config_err_temp', 'Could not write temporary file: %s'), $tmp));
    }
    @chmod($tmp, $perms);
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException(sprintf(phpwcms_config_text('be_config_err_replace', 'Could not replace configuration file. Backup: %s'), $backup));
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
    }

    return $backup;
}
