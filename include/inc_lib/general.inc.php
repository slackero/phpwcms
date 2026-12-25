<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_INCLUDE_CHECK')) {
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}
// ----------------------------------------------------------------
if (PHPWCMS_CHARSET === 'utf-8') {
    require_once PHPWCMS_ROOT . '/include/inc_lib/lib.php_special_entities.utf-8.php';
} else {
    require_once PHPWCMS_ROOT . '/include/inc_lib/lib.php_special_entities.php';
}
require_once PHPWCMS_ROOT . '/include/inc_lib/charset_helper.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/helper.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/classes/PhpwcmsMailer.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/classes/PhpwcmsTwoFactor.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/custom_fields.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/helper.mail.php';

function str_empty($string) {
    return $string === null || $string === '';
}

function slweg($text = '', $maxlen = 0, $trim = true) {
    $text = \voku\helper\UTF8::cleanup((string) $text);
    if ($trim) {
        $text = trim($text);
    }
    if ($maxlen && mb_strlen($text) > $maxlen) {
        $text = mb_substr($text, 0, $maxlen);
    }

    return $text;
}

/**
 * Wie slweg(), aber ohne dessen WYSIWYG-Aufräumschritt (html_stripe_empty_tags()
 * + remove_html_breaks() bei Text, der mit '>' endet). Dieser Schritt ist für
 * CKEditor-Ausgaben gedacht (dort stehen Zeilenumbrüche als <br>-Tags, nicht
 * als echte \n) und entfernt bei rohem Code (z. B. HTML-Kopf-Snippets mit
 * <link>/<script>-Tags, die praktisch immer mit '>' enden) fälschlich jeden
 * echten Zeilenumbruch - der komplette Inhalt landet dann in einer Zeile,
 * unabhängig davon, wie viele Zeilenumbrüche vorher im Editor standen.
 * Für Felder mit rohem Code/Markup (kein WYSIWYG-Text) stattdessen diese
 * Funktion verwenden: nur UTF8-Cleanup + Trim, echte Zeilenumbrüche bleiben
 * erhalten.
 *
 * @param string $text
 * @param int    $maxlen
 * @param bool   $trim
 *
 * @return string
 */
function clean_raw_code($text = '', $maxlen = 0, $trim = true) {
    $text = \voku\helper\UTF8::cleanup((string) $text);
    if ($trim) {
        $text = trim($text);
    }
    if ($maxlen && mb_strlen($text) > $maxlen) {
        $text = mb_substr($text, 0, $maxlen);
    }

    return $text;
}

/**
 * Cleanup for values saved through a WYSIWYG editor.
 *
 * Editors append trailing empty markup. Line breaks are always preserved.
 * The scope is set by $phpwcms['wysiwyg_strip_trailing'] or the $trailing
 * argument:
 * - 'basic' strips trailing <br>, <p></p> and <p>&nbsp;</p> only;
 * - 'all' strips any trailing empty tag, nested ones included. Empty tags
 *   carrying class, id or style attributes are kept: they are usually icons
 *   or spacers (`<i class="fa fa-alert"></i>`, `<div class="clear">`).
 *   Content tags (script, style, textarea, iframe, object, svg, canvas,
 *   video, audio, pre, code) are never entered.
 * Use this at fields edited in an editor, plain slweg() everywhere else so
 * stored code (custom HTML, templates) stays untouched. Trailing whitespace
 * is always removed before the check; $trim only applies inside slweg().
 */
function clean_wysiwyg_html($text = '', $maxlen = 0, $trim = true, $trailing = null) {
    $text = rtrim((string) $text);
    if ($text !== '' && str_ends_with($text, '>')) {
        if ($trailing === null) {
            $config = isset($GLOBALS['phpwcms']) && is_array($GLOBALS['phpwcms']) ? $GLOBALS['phpwcms'] : array();
            $trailing = $config['wysiwyg_strip_trailing'] ?? 'basic';
        }
        $trailing = strtolower((string) $trailing);
        // trailing empty pair, allowing only plain closing tags after it;
        // class/id/style keep an empty tag (icons, spacers) and the content
        // of protected tags stays untouched
        $protected = 'script|style|textarea|iframe|object|svg|canvas|video|audio|pre|code';
        $empty_tag = '/<(?!(?:' . $protected . ')\b)([a-z][a-z0-9-]*)\b'
            . '(?!\s(?:[^<>"\']|"[^"]*"|\'[^\']*\')*(?<=\s)(?:class|id|style)\s*=)'
            . '(?:\s(?:[^<>"\']|"[^"]*"|\'[^\']*\')*)?'
            . '>(?:\s|&nbsp;)*<\/\1>'
            . '(?=(?:\s*<\/(?!(?:' . $protected . ')\b)[a-z][a-z0-9-]*>)*\s*$)/i';
        do {
            $before = $text;
            if ($trailing === 'all') {
                $result = preg_replace($empty_tag, '', $text);
                if ($result !== null) {
                    $text = $result;
                }
            }
            $result = preg_replace(['/<br\s*\/?>$/i', '/<p><\/p>$/i', '/<p>&nbsp;<\/p>$/i'], '', $text);
            if ($result !== null) {
                $text = $result;
            }
        } while ($text !== $before);
    }

    return slweg($text, $maxlen, $trim);
}

/**
 * Textarea id the WYSIWYG editor loader derives from a POST field name.
 * Shared so labels can point at the textarea the loader emits.
 */
function wysiwyg_editor_field_id($field = '') {
    return trim(preg_replace('/[^a-z0-9\-\_]/', '_', (string) $field), '_');
}

/**
 * Sanitize a redirect target coming from a POSTed frontend form value:
 * strip CR/LF/NUL (header injection) and allow absolute or scheme-relative
 * URLs only when they point to the same origin (open redirect).
 */
function sanitize_form_redirect($target = '') {
    $target = trim((string)$target);
    $target = str_replace(["\r", "\n", "\0"], '', $target);
    if ($target !== '' && stripos($target, PHPWCMS_URL) !== 0 && (str_contains($target, '://') || str_starts_with($target, '//'))) {
        $target = '';
    }
    return $target;
}

function clean_slweg($text = '', $maxlen = 0, $trim = true) {
    $text = (string) $text;
    $text = phpwcms_strip_tags($text);
    $text = \voku\helper\UTF8::cleanup($text);
    if ($trim) {
        $text = trim($text);
    }
    if ($maxlen && mb_strlen($text) > $maxlen) {
        $text = mb_substr($text, 0, $maxlen);
    }

    return $text;
}

/**
 * UTF-8 and multibyte safe strip_tags() replacement using voku/portable-utf8
 *
 * @param string $string
 * @param string|array<string>|null $allowable_tags
 * @return string
 */
function phpwcms_strip_tags($string = '', $allowable_tags = null) {
    if (!is_string($string) || $string === '') {
        return (string)$string;
    }

    if (is_array($allowable_tags)) {
        $allowable_tags = empty($allowable_tags) ? null : '<' . implode('><', array_map(static function($tag) {
            return trim($tag, '<> ');
        }, $allowable_tags)) . '>';
    }

    return \voku\helper\UTF8::strip_tags($string, $allowable_tags, true);
}

function getpostvar($formvar, $string_laenge = 0) {
    //combines trim, stripslashes und apostrophe replace
    return _dbEscape(slweg($formvar, $string_laenge), false);
}

function html_despecialchars($h = '') {
    //call off html_specialchars
    return str_replace(
        ['&amp;', '&lt;', '&gt;', '&quot;', '&#039;', '&#92;'],
        ['&', '<', '>', '"', "'", "\\"],
        $h
    );
}

/**
 * Returns country as <option> list
 *
 * @param string $default
 * @param string $lang
 * @param array $prepend
 *
 * @return string
 */
function list_country($default = '', $lang = '', $prepend = []) {
    //Create the country list menu for forms with the given value selected
    if (empty($default)) {
        $default = strtoupper($GLOBALS['phpwcms']['default_lang']);
    }
    $country_list = '';
    $country = getCountry($lang);
    $prepend_sorted = [];
    if ($prepend) {
        foreach ($prepend as $value) {
            $prepend_sorted[$value] = '';
        }
    }
    foreach ($country as $key => $value) {
        $country_option = '<option value="'.html($key).'"';
        if ($key === $default) {
            $country_option .= ' selected="selected"';
        }
        $country_option .= '>'.html($value).'</option>';
        if (isset($prepend_sorted[$key])) {
            $prepend_sorted[$key] = $country_option;
        } else {
            $country_list .= $country_option;
        }
    }
    $prepend_sorted = implode('', $prepend_sorted);
    if ($prepend_sorted) {
        $prepend_sorted .= '<option disabled="disabled">──────────</option>';
    }
    return $prepend_sorted . $country_list;
}

function getCountry($lang = '', $get = 'COUNTRY_ARRAY') {
    global $phpwcms;
    if (empty($lang)) {
        $lang = isset($_SESSION['wcs_user_lang']) ? strtolower($_SESSION['wcs_user_lang']) : $GLOBALS['phpwcms']['default_lang'];
    }
    if (strtolower($lang) === 'native') {
        $lang = 'native';
    } else {
        $lang = strtolower(substr($lang, 0, 2));
    }
    $country_lang_var = $get . '_' . $lang;
    if (!empty($phpwcms['country'][$country_lang_var])) {
        return $phpwcms['country'][$country_lang_var];
    }
    $country_name = 'country_name_' . _dbEscape($lang, false);
    $sql = 'SHOW COLUMNS FROM ' . DB_PREPEND . "country WHERE Field='" . $country_name . "'";
    $result = _dbQuery($sql);
    if (!isset($result[0])) {
        $country_name = 'country_name';
    }
    if ($get === 'COUNTRY_NAME') {
        $phpwcms['country'][$country_lang_var] = strtoupper($lang);
        $sql = 'SELECT ' . $country_name . ' AS country FROM ' . DB_PREPEND . 'country WHERE ';
        $sql .= 'country_iso=' . _dbEscape($phpwcms['country'][$country_lang_var]) . ' LIMIT 1';
        $result = _dbQuery($sql);
        if (isset($result[0]['country'])) {
            $phpwcms['country'][$country_lang_var] = $result[0]['country'];
        }
    } else {
        $country_lang_var = 'COUNTRY_ARRAY_' . $lang;
        $phpwcms['country'][$country_lang_var] = [];
        $sql = 'SELECT country_iso, ' . $country_name . ' AS country FROM ' . DB_PREPEND . 'country ORDER BY ' . $country_name;
        $result = _dbQuery($sql);
        if (isset($result[0])) {
            foreach ($result as $row) {
                $phpwcms['country'][$country_lang_var][$row['country_iso']] = $row['country'];
            }
        }
    }

    return $phpwcms['country'][$country_lang_var];
}

function list_profession($c) {
    //Create the profession list menu for forms with the given value selected
    if (empty($c)) {
        $c = $GLOBALS['BL']['be_n/a'];
    }
    $sql = 'SELECT prof_name FROM ' . DB_PREPEND . 'profession ORDER BY prof_name';
    if ($result = _dbQuery($sql)) {
        foreach ($result as $a) {
            echo '<option value="' . html($a['prof_name']) . '"';
            is_selected($c, $a['prof_name']);
            echo '>' . html($a['prof_name']) . '</option>';
        }
    }
}

function is_selected($c, $chkvalue, $xhtml = 1, $echoit = 1) {
    $e = (string)$c == (string)$chkvalue ? ' selected="selected"' : '';
    if ($echoit) {
        echo $e;
    }

    return $e;
}

function is_checked($c, $chkvalue, $xhtml = 1, $echoit = 1) {
    $e = (string)$c == (string)$chkvalue ? ' checked="checked"' : '';
    if ($echoit) {
        echo $e;
    }

    return $e;
}

function check_checkbox($c) {
    // Check if valid boolean value (0 or 1) was passed via checkbox
    $c = (int)$c;
    if ($c !== 0 && $c !== 1) {
        $c = 0;
    }

    return $c;
}

function which_ext($filename) {
    // return file extension
    return strtolower(str_replace('.', '', strrchr(trim($filename), '.')));
}

function cut_ext($dateiname) {
    //cuts extension of file
    $cutoff = strrpos($dateiname, '.');

    return ($cutoff !== false) ? mb_substr($dateiname, 0, $cutoff) : $dateiname;
}

function fsize($zahl, $spacer = '&nbsp;', $short = 1) {
    //Creates Filesize-Info
    //number_format($_FILES["wcsfile"]["size"] / 1024, 0, ',', '.')." kB)
    //$short 0 = ultrashort = B, K, M, G, T
    //$short 1 = short = B, KB, MB, GB, TB
    //$short 2 = long = Byte, KiloByte, MegaByte, GigaByte, TeraByte
    $_unit = [
        0 => [
            'B' => 'B',
            'K' => 'K',
            'M' => 'M',
            'G' => 'G',
            'T' => 'T',
        ],
        1 => [
            'B' => 'Byte',
            'K' => 'KB',
            'M' => 'MB',
            'G' => 'GB',
            'T' => 'TB',
        ],
        2 => [
            'B' => 'Byte',
            'K' => 'KiloByte',
            'M' => 'MegaByte',
            'G' => 'GigaByte',
            'T' => 'TeraByte',
        ],
    ];
    $zahl = (int)$zahl;
    if ($zahl < 1024) {
        $zahl = number_format($zahl, 0, '.', '.');
        $unit = 'B';
    } elseif ($zahl < 1048576) {
        $zahl = number_format($zahl / 1024, 2, '.', '.');
        $unit = 'K';
    } elseif ($zahl < 1073741824) {
        $zahl = number_format($zahl / 1048576, 2, '.', '.');
        $unit = 'M';
    } elseif ($zahl < 1099511627776) {
        $zahl = number_format($zahl / 1073741824, 2, '.', '.');
        $unit = 'G';
    } else {
        $zahl = number_format($zahl / 1125899906842624, 2, ' ', '.');
        $unit = 'T';
    }

    return $zahl . $spacer . $_unit[$short][$unit];
}

function fsizelong($zahl, $spacer = '&nbsp;') {
    return fsize($zahl, $spacer, 1);
}

function extimg($ext) {
    //get extension icon - delegate to the single extension icon map
    $map = ext_icon_map();
    return $map[$ext] ?? 'file';
}

function generic_string($length, $i = 0) {
    $gen_string = '';
    $p[0] = 'abcdefghijklmnopqrstuvwxyz';
    $p[1] = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $p[2] = '1234567890';
    $chars = match ($i) {
        1 => $p[0] . $p[2],
        2 => $p[1] . $p[2],
        3 => $p[0] . $p[1],
        4 => $p[0],
        5 => $p[1],
        6 => $p[2],
        default => $p[0] . $p[2] . $p[1],
    };
    $count = strlen($chars) - 1;
    for ($x = 0; $x < $length; $x++) {
        $gen_string .= $chars[random_int(0, $count)];
    }

    return $gen_string;
}

/**
 * Storage group for the active password reset token of one account.
 *
 * Tokens live in phpwcms_sysvalue, so recovery needs no schema change. The
 * group is derived from the account, which keeps one active token per account
 * and allows the previous token to be dropped when a new one is issued.
 *
 * @param string $scope 'userdetail' or 'user'
 * @param int    $id    Account id in that scope
 *
 * @return string Group name, or '' for an invalid scope or id
 */
function phpwcms_password_reset_group($scope, $id) {
    $scope = preg_replace('/[^a-z_]/', '', strtolower((string)$scope));
    $id = (int)$id;
    if ($scope === '' || $id < 1) {
        return '';
    }

    return 'felogin_reset_' . $scope . '_' . $id;
}

/**
 * Issue a single-use password reset token for an account.
 *
 * The token itself is never stored, only its SHA-256 hash. Issuing a new
 * token drops the previous one, so a reminder request invalidates older
 * links. Tokens expire after one hour by default.
 *
 * @param string $scope 'userdetail' or 'user'
 * @param int    $id    Account id in that scope
 * @param int    $ttl   Lifetime in seconds
 *
 * @return string|false Token, or false when it could not be stored
 */
function phpwcms_password_reset_token_create($scope, $id, $ttl = 3600) {
    $group = phpwcms_password_reset_group($scope, $id);
    if ($group === '') {
        return false;
    }

    $now = time();

    // Drop the account's previous token, plus tokens and rate buckets that
    // expired long ago, so the sysvalue table does not grow forever.
    _dbQuery('DELETE FROM ' . DB_PREPEND . 'sysvalue WHERE sysvalue_group=' . _dbEscape($group), 'DELETE');
    _dbQuery(
        'DELETE FROM ' . DB_PREPEND . "sysvalue WHERE sysvalue_group LIKE 'felogin\\_reset\\_%' AND sysvalue_lastchange<" . ($now - 86400),
        'DELETE'
    );
    _dbQuery(
        'DELETE FROM ' . DB_PREPEND . "sysvalue WHERE sysvalue_group='felogin_rate' AND sysvalue_lastchange<" . ($now - 86400),
        'DELETE'
    );

    try {
        $token = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        return false;
    }

    $stored = _dbInsertOrUpdate('sysvalue', [
        'sysvalue_key' => 'felogin_reset_' . hash('sha256', $token),
        'sysvalue_group' => $group,
        'sysvalue_lastchange' => time(),
        'sysvalue_status' => 1,
        'sysvalue_vartype' => 'string',
        'sysvalue_value' => json_encode([
            'scope' => preg_replace('/[^a-z_]/', '', strtolower((string)$scope)),
            'id' => (int)$id,
            'expires' => time() + max(60, (int)$ttl),
        ]),
    ]);

    return $stored ? $token : false;
}

/**
 * Read a password reset token without consuming it.
 *
 * @param mixed $token Token from the reset link
 *
 * @return array|false Scope, account id and expiry, or false when invalid
 */
function phpwcms_password_reset_token_lookup($token) {
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return false;
    }

    $rows = _dbGet(
        'sysvalue',
        'sysvalue_value',
        'sysvalue_key=' . _dbEscape('felogin_reset_' . hash('sha256', $token)) . ' AND sysvalue_status=1'
    );
    if (empty($rows[0]['sysvalue_value'])) {
        return false;
    }

    $data = json_decode($rows[0]['sysvalue_value'], true);
    if (!is_array($data) || empty($data['scope']) || empty($data['id']) || empty($data['expires'])) {
        return false;
    }
    if ((int)$data['expires'] < time()) {
        phpwcms_password_reset_token_forget($token);

        return false;
    }

    return $data;
}

/**
 * Consume a password reset token.
 *
 * The row is deleted before the caller changes the password, so a replayed
 * request cannot reset the account twice.
 *
 * @param mixed $token Token from the submitted form
 *
 * @return array|false Scope and account id, or false when invalid
 */
function phpwcms_password_reset_token_consume($token) {
    $data = phpwcms_password_reset_token_lookup($token);
    if ($data === false) {
        return false;
    }

    // The row delete is the single-use gate: only the request whose DELETE
    // removed the row may change the password. Two parallel submissions see
    // AFFECTED_ROWS=1 once and 0 for the loser.
    $result = _dbQuery(
        'DELETE FROM ' . DB_PREPEND . 'sysvalue WHERE sysvalue_key=' . _dbEscape('felogin_reset_' . hash('sha256', $token)),
        'DELETE'
    );
    if (empty($result['AFFECTED_ROWS'])) {
        return false;
    }

    return $data;
}

/**
 * Put a consumed token back when the password could not be saved.
 *
 * Without this a database error would leave the account without a working
 * reset link until a new reminder is requested.
 *
 * @param string $token Token that was consumed
 * @param array  $data  Scope, account id and expiry from the consumed row
 *
 * @return bool
 */
function phpwcms_password_reset_token_restore($token, $data) {
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token) || !is_array($data)) {
        return false;
    }
    if (empty($data['scope']) || empty($data['id']) || empty($data['expires']) || (int)$data['expires'] < time()) {
        return false;
    }

    $group = phpwcms_password_reset_group($data['scope'], $data['id']);
    if ($group === '') {
        return false;
    }

    return (bool)_dbInsertOrUpdate('sysvalue', [
        'sysvalue_key' => 'felogin_reset_' . hash('sha256', $token),
        'sysvalue_group' => $group,
        'sysvalue_lastchange' => time(),
        'sysvalue_status' => 1,
        'sysvalue_vartype' => 'string',
        'sysvalue_value' => json_encode([
            'scope' => preg_replace('/[^a-z_]/', '', strtolower((string)$data['scope'])),
            'id' => (int)$data['id'],
            'expires' => (int)$data['expires'],
        ]),
    ]);
}

/**
 * Build the reset link used in the reminder mail.
 *
 * The link is sent as plain text, so the query string must use the raw `&`
 * separator. rel_url()'s default htmlspecialchars format would turn it into
 * `&amp;` and the mail client would pass `amp;token` as the parameter name.
 *
 * @param string $token    Token from phpwcms_password_reset_token_create()
 * @param string $site_url Mail site URL prefix, already validated
 *
 * @return string
 */
function phpwcms_password_reset_url($token, $site_url = '') {
    $token = (string)$token;
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return '';
    }

    return (string)$site_url . rel_url(
        ['profile_reminder' => '1', 'token' => $token],
        ['profile_manage', 'profile_register', 'feLogout'],
        '',
        ''
    );
}

/**
 * Drop a password reset token row.
 *
 * @param string $token
 *
 * @return void
 */
function phpwcms_password_reset_token_forget($token) {
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return;
    }

    _dbQuery('DELETE FROM ' . DB_PREPEND . 'sysvalue WHERE sysvalue_key=' . _dbEscape('felogin_reset_' . hash('sha256', $token)), 'DELETE');
}

/**
 * Throttle anonymous password recovery requests.
 *
 * The timestamp of the last request is stored per bucket, so a bot cannot
 * flood the reminder mail or the reset form without changing its identity.
 *
 * @param string $bucket  Request origin, for example IP and action
 * @param int    $seconds Minimum interval
 *
 * @return bool True when the caller must be throttled
 */
function phpwcms_password_reset_rate_limited($bucket, $seconds = 60) {
    $key = 'felogin_rate_' . hash('sha256', (string)$bucket);
    $now = time();
    $rows = _dbGet('sysvalue', 'sysvalue_value', 'sysvalue_key=' . _dbEscape($key));

    if (!empty($rows[0]['sysvalue_value']) && (int)$rows[0]['sysvalue_value'] > $now - max(1, (int)$seconds)) {
        return true;
    }

    _dbInsertOrUpdate('sysvalue', [
        'sysvalue_key' => $key,
        'sysvalue_group' => 'felogin_rate',
        'sysvalue_lastchange' => $now,
        'sysvalue_status' => 1,
        'sysvalue_vartype' => 'int',
        'sysvalue_value' => $now,
    ]);

    return false;
}

function genlogname() {
    $usercount = _dbQuery('SELECT COUNT(*) FROM ' . DB_PREPEND . "user WHERE usr_login LIKE 'user%'", 'COUNT');
    $usercount = $usercount ? $usercount + 1 : 1;

    return 'user' . $usercount;
}

function gib_part($value, $part, $separator) {
    // Return the part at index $part from $value
    $value_array = explode($separator, $value);

    return $value_array[$part];
}

function cut_string($string, $endchar = '&#8230;', $length = 20, $trim = 1) {
    // alias function for older function
    return getCleanSubString($string, $length, $endchar);
}


function FileExtension($filename) {
    $filename = strrchr(trim($filename), '.');
    return $filename === false ? '' : mb_substr($filename, 1);
}

function convert_into($extension) {
    $extension = strtolower($extension);
    if ($extension === 'avif') {
        return 'avif';
    }
    if (PHPWCMS_WEBP) {
        return 'webp';
    }
    //check which extension to give back
    $ext = 'jpg';
    if (function_exists('imagegif')) {
        switch ($extension) {
            case 'gif':
                $ext = 'gif';
                break;
            case 'png':
                $ext = 'png';
                break;
            case 'webp':
                $ext = 'webp';
                break;
            case 'avif':
                $ext = 'avif';
                break;
        }
    } else {
        switch ($extension) {
            case 'gif':
                $ext = imagetypes() & IMG_GIF ? 'gif' : 'png';
                break;
            case 'png':
                $ext = 'png';
                break;
            case 'webp':
                $ext = 'webp';
                break;
            case 'avif':
                $ext = 'avif';
                break;
        }
    }

    return $ext;
}

function is_ext_true($extension) {
    global $phpwcms;
    $ext = false;
    if ($phpwcms['image_library'] === 'gd2' || $phpwcms['image_library'] === 'gd') {
        // if GD is used
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                $ext = 'jpg';
                break;
            case 'gif':
                $ext = (imagetypes() & IMG_GIF) ? 'gif' : 'png';
                break;
            case 'png':
                $ext = 'png';
                break;
            case 'webp':
                static $gd_has_webp = null;
                if ($gd_has_webp === null) {
                    $gd_has_webp = function_exists('imagewebp') && function_exists('imagecreatefromwebp');
                }
                $ext = $gd_has_webp ? 'webp' : 'jpg';
                break;
            case 'avif':
                static $gd_has_avif = null;
                if ($gd_has_avif === null) {
                    $gd_has_avif = function_exists('imageavif') && function_exists('imagecreatefromavif');
                }
                $ext = $gd_has_avif ? 'avif' : 'jpg';
                break;
        }
    } else {
        // if ImageMagick for thumbnail creation
        switch ($extension) {
            case 'jpg':
            case 'jpeg':
            case 'tif':
            case 'tiff':
            case 'psd':
            case 'bmp':
            case 'pic':
            case 'ps2':
            case 'ps3':
            case 'pn':
            case 'wmf':
            case 'tga':
            case 'pict':
            case 'jp2':
            case 'jpc':
            case 'ico':
            case 'fax':
                $ext = 'jpg';
                break;
            case 'eps':
            case 'ps':
            case 'ai':
            case 'png':
            case 'pdf':
                $ext = 'png';
                break;
            case 'gif':
                $ext = 'gif';
                break;
            case 'webp':
                $ext = 'webp';
                break;
            case 'avif':
                $ext = 'avif';
                break;
        }
    }
    if ($ext && !empty($GLOBALS['phpwcms']['imgext_disabled'])) {
        if (is_string($GLOBALS['phpwcms']['imgext_disabled'])) {
            $GLOBALS['phpwcms']['imgext_disabled'] = convertStringToArray(strtolower($GLOBALS['phpwcms']['imgext_disabled']));
        }
        if (in_array($ext, $GLOBALS['phpwcms']['imgext_disabled'], true)) {
            $ext = false;
        }
    }

    return $ext;
}

function make_date($datestring, $dateformat = 'd.m.y') {
    return phpwcms_strtotime($datestring, $dateformat, '');
}

function switch_on_off($wert) {
    //switches the value off->on and on->off
    return (int)$wert ? 0 : 1;
}

function online_users($spacer = '<br />', $wrap = '<span class="useronline">|<span>') {
    $wrap = explode('|', $wrap);
    $users = [];
    if ($result = _dbQuery('SELECT logged_user FROM ' . DB_PREPEND . 'userlog WHERE logged_in=1')) {
        foreach ($result as $user) {
            $users[] = html($user['logged_user']);
        }
    }
    if ($users) {
        return $wrap[0] . implode($spacer, $users) . ($wrap[1] ?? '');
    }

    return '';
}

function get_filecat_childcount($fcatid = 0) {
    return _dbQuery('SELECT COUNT(fkey_id) FROM ' . DB_PREPEND . 'filekey WHERE fkey_deleted=0 AND fkey_cid=' . (int)$fcatid, 'COUNT');
}

/**
 * Test email based on RFC 822
 *
 * @param string $email email address
 *
 * @return bool
 */
function is_valid_email($email) {
    $email = makeCharsetConversion($email, PHPWCMS_CHARSET, 'utf-8');
    $explode = explode('@', $email);
    if (empty($explode[1])) {
        return false;
    }
    $email = $explode[0] . '@' . idn_to_ascii($explode[1]);
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function read_textfile($filename, $mode = 'rb') {
    if (is_file($filename)) {
        $fd = @fopen($filename, $mode);
        $text = fread($fd, filesize($filename));
        fclose($fd);

        return $text;
    }

    return false;
}

function write_textfile($filename, $text, $mode = 'w+b') {
    if ($fp = @fopen($filename, $mode)) {
        if (empty($text)) {
            $text = "\n";
        }
        fwrite($fp, $text);
        fclose($fp);

        return true;
    }

    return false;
}

function check_cache($file, $cache_timeout = 0) {
    if (is_file($file)) {    // file exists
        $filetime = filemtime($file);
        $fileage = time() - $filetime;
        if ($cache_timeout > $fileage) {
            return 'VALID';     // file is up-to-date
        }

        return 'EXPIRED';   // file is too old and expired
    }

    return 'MISSING';       // file not present
}

//added: 09-20-2003
function add_keywords_to_search($list_of_keywords, $keywords, $spacer = ' ', $start_spacer = 1) {
    //adds available keywords to the values used by search engine in file section
    //returns a string
    $kw_string = '';
    if ($keywords && is_array($list_of_keywords) && count($list_of_keywords)) {
        $kw = explode(':', $keywords);
        if (count($kw)) {
            foreach ($kw as $value) {
                list($kw_cat, $kw_id) = explode('_', $value);
                $kw_id = (int)$kw_id;
                if ($kw_string) {
                    $kw_string .= $spacer;
                }
                if (isset($list_of_keywords[$kw_id])) {
                    $kw_string .= $list_of_keywords[$kw_id];
                }
            }
        }
    }

    return (($start_spacer) ? $spacer : '') . $kw_string;
}

function get_list_of_file_keywords() {
    //reads possible keywords defined by admin and returns
    //array with values if exists else it returns false
    $file_key = [];
    if ($result = _dbQuery('SELECT fkey_id, fkey_name FROM ' . DB_PREPEND . 'filekey')) {
        foreach ($result as $row) {
            $file_key[(int)$row['fkey_id']] = html($row['fkey_name']);
        }
    }

    return count($file_key) ? $file_key : false;
}

/**
 * Legacy helper, kept for backward compatibility.
 *
 * It HTML-encodes the quotes, which is wrong inside inline JavaScript: the
 * HTML parser decodes character references before the handler is compiled, so
 * &#39; becomes a raw delimiter again. Do not use it in new code.
 *
 * @deprecated Use js_inline_string() inside HTML attributes and js_string()
 *             inside <script> blocks.
 */
function js_singlequote($t = '') {
    // make singe quotes js compatible
    return str_replace(["\\", '&#92;', "'", '"'], ["\\\\", "\\\\", '&#39;', '&quot;'], (string)$t);
}

/**
 * Escape a value for a JavaScript string literal inside a <script> block.
 *
 * Quotes and backslashes are escaped with a JavaScript backslash, line
 * terminators become \r, \n, U+2028 and U+2029, and `<`/`>` become `\x3C`/`\x3E`
 * so a value can never close an enclosing script element or open another tag.
 * The result is raw JavaScript source, not HTML: do not HTML-encode it.
 *
 * @param string $value
 *
 * @return string
 */
function js_string($value) {
    return str_replace(
        ['\\', "'", '"', "\t", "\r", "\n", '<', '>', "\xE2\x80\xA8", "\xE2\x80\xA9"],
        ['\\\\', "\\'", '\\"', '\\t', '\\r', '\\n', '\\x3C', '\\x3E', '\\u2028', '\\u2029'],
        (string)$value
    );
}

/**
 * Escape a value for a JavaScript string literal inside an HTML attribute,
 * such as onclick="return confirm('...')".
 *
 * @param string $value
 *
 * @return string
 */
function js_inline_string($value) {
    return html(js_string($value), true);
}

/**
 * Escape a value that is already HTML-encoded, such as a URL built by rel_url()
 * with its default htmlspecialchars format.
 *
 * @param string $value
 *
 * @return string
 */
function js_inline_string_encoded($value) {
    return js_inline_string(html_entity_decode((string)$value, ENT_QUOTES, PHPWCMS_CHARSET));
}

/**
 * Escape a plain-text value for a Tip() tooltip.
 *
 * Tip() assigns its argument to innerHTML, so the value must stay HTML-encoded
 * after the JavaScript string and the attribute have both been decoded. One
 * HTML layer is added here, js_inline_string() adds the JavaScript and
 * attribute layers. Plain text belongs here. When the tooltip text must
 * contain markup, for example the line breaks from nl2br(), build that string
 * first and pass it to js_inline_string() instead.
 *
 * @param string $value
 *
 * @return string
 */
function js_tooltip_string($value) {
    return js_inline_string(html($value));
}

function get_tmpl_files($dir = '', $ext = '', $sort = true) {
    //browse a dir and return all template files
    $c = '\.html|\.htm|\.php|\.inc|\.tmpl';
    if ($ext) {
        $ext = explode(',', $ext);
        if (count($ext)) {
            $c = [];
            foreach ($ext as $value) {
                $c[] = '\.' . $value;
            }
            $c = implode('|', $c);
        }
    }
    $regexp = '/(' . $c . ')$/i';
    $fa = []; //file array
    if (is_dir($dir)) {
        $ph = opendir($dir);
        while ($pf = readdir($ph)) {
            if (!str_starts_with($pf, '.') && is_file($dir . '/' . $pf) && preg_match($regexp, $pf)) {
                $fa[] = $pf; //add $pf to file array for current dir
            }
        }
        closedir($ph);
        if ($sort === true && count($fa)) {
            sort($fa);
        }
    }

    return $fa;
}

function get_tmpl_section($s = '', $t = '') {
    // try to return the matching section of template
    // within HTML comments like <!--SECTION_START//-->...<!--SECTION_END//-->
    return preg_match('/<!--' . $s . '_START\/\/-->(.*?)<!--' . $s . '_END\/\/-->/si', $t, $g) ? $g[1] : '';
}

function replace_tmpl_section($s = '', $t = '', $r = '') {
    // try to delete the matching section of template
    // within HTML comments like <!--SECTION_START//-->...<!--SECTION_END//-->
    return preg_replace('/<!--' . $s . '_START\/\/-->(.*?)<!--' . $s . '_END\/\/-->/si', $r, $t);
}

function importedFile_toString($filename = '') {
    $file = [];
    if (isset($_FILES[$filename]) && !$_FILES[$filename]['error']) {
        $file['name'] = $_FILES[$filename]['name'];
        $file['data'] = file_get_contents($_FILES[$filename]['tmp_name']);
    } else {
        $file = false;
    }

    return $file;
}

function get_order_sort($order = 0, $resort = 0) {
    // for getting right article structure sorting INT
    // $o[0] = $acat_order; $o[1] = $acat_ordersort;
    $o = [3];
    $order = (int)$order;
    switch ($order) {
        case  0:
            $o[0] = 0;
            $o[1] = 0;
            $o[2] = ' article_sort ASC';
            break;
        case  1:
            $o[0] = 0;
            $o[1] = 1;
            $o[2] = ' article_sort DESC';
            break;
        case  2:
            $o[0] = 2;
            $o[1] = 0;
            $o[2] = ' article_created ASC';
            break;
        case  3:
            $o[0] = 2;
            $o[1] = 1;
            $o[2] = ' article_created DESC';
            break;
        case  4:
            $o[0] = 4;
            $o[1] = 0;
            $o[2] = ' article_tstamp ASC';
            break;
        case  5:
            $o[0] = 4;
            $o[1] = 1;
            $o[2] = ' article_tstamp DESC';
            break;
        case  6:
            $o[0] = 6;
            $o[1] = 0;
            $o[2] = ' article_begin ASC';
            break;
        case  7:
            $o[0] = 6;
            $o[1] = 1;
            $o[2] = ' article_begin DESC';
            break;
        case  8:
            $o[0] = 8;
            $o[1] = 0;
            $o[2] = ' article_title ASC';
            break;
        case  9:
            $o[0] = 8;
            $o[1] = 1;
            $o[2] = ' article_title DESC';
            break;
        case 10:
            $o[0] = 10;
            $o[1] = 0;
            $o[2] = ' article_end ASC';
            break;
        case 11:
            $o[0] = 10;
            $o[1] = 1;
            $o[2] = ' article_end DESC';
            break;
    }
    $o[2] = ' article_priorize DESC,' . $o[2];

    return $o;
}

function getRefererURL() {
    $url = stripos($GLOBALS['phpwcms']['site'], 'https') !== 0 ? 'http://' : 'https://';

    // do not trust the client-controlled Host header: when it does not
    // match the configured site host, fall back to the configured site URL
    $siteHost    = parse_url($GLOBALS['phpwcms']['site'], PHP_URL_HOST);
    $requestHost = isset($_SERVER['HTTP_HOST']) ? strtolower($_SERVER['HTTP_HOST']) : '';
    if(empty($requestHost) || ( !empty($siteHost) && strtolower($siteHost) !== $requestHost )) {
        return $GLOBALS['phpwcms']['site'];
    }

    return $url . $_SERVER['HTTP_HOST'] . ( $_SERVER['REQUEST_URI'] ?? '/' );
}

function build_QueryString() {
    // used to build a query string based on given parameters
    // there is no limitation in length
    // first Parameter is the delimtere char
    // build_QueryString('&amp;', 'k=1', 'b=5')
    $numargs = func_num_args();
    $query = [];
    $delimeter = '';
    if ($numargs) {
        $delimeter = func_get_arg(0);
        for ($i = 1; $i < $numargs; $i++) {
            $query[] = func_get_arg($i);
        }
    }

    return implode($delimeter, $query);
}

function getAltTitle($string = '', $altAndTitle = 0, $echo = 0) {
    $attribute = trim($string);
    $altAndTitle = (int)$altAndTitle;
    if ($altAndTitle === 0) {
        $attribute = 'alt="' . $attribute . '" title="' . $attribute . '"';
    } elseif ($altAndTitle === 1) {
        $attribute = 'alt="' . $attribute . '"';
    } elseif ($altAndTitle === 2) {
        $attribute = 'title="' . $attribute . '"';
    }
    if ($echo) {
        echo $attribute;
    }

    return $attribute;
}

/**
 * Render the standardized system email HTML layout.
 * Table-based, inline CSS only (Gmail/Outlook strip <style> blocks),
 * 600px centered card, auto-branded with site name and URL.
 * Optional branding config keys in conf.inc.php:
 *   $phpwcms['mail_logo_url']   - header logo, https?:// URL or data:image/*;base64 URI
 *                                 (raster only; default: bundled phpwcms PNG as data URI)
 *   $phpwcms['mail_footer']     - custom footer line
 *   $phpwcms['mail_signature']   - closing signature name (fallback: site host)
 *
 * @param string $title Header line shown above the content
 * @param string $contentHtml Inner content markup (paragraphs, buttons, tables)
 * @param string $preheader Optional preview text (hidden summary line)
 * @return string Complete HTML document for sendEmail('html' => ...)
 */
function renderSystemEmailHTML($title, $contentHtml, $preheader = '', ?string $lang = null) {
    global $phpwcms;

    $siteName = empty($phpwcms['site']) ? get_brand_name() : $phpwcms['site'];
    // a system mail must not link to a host derived from the request headers;
    // without a trustworthy base URL the link becomes plain text and the brand
    // name replaces the unverified host
    $siteUrl = phpwcms_mail_site_url();
    $siteLabel = $siteUrl === '' ? get_brand_name() : PHPWCMS_HOST;
    $siteLink = $siteUrl === '' ? html($siteLabel) : '<a href="' . html($siteUrl) . '" style="color:#6c757d;text-decoration:none;">' . html($siteLabel) . '</a>';

    // header: site name, optionally preceded by a logo image
    // mail_logo_url accepts https?:// URLs and data:image/*;base64, URIs
    // (raster formats only — SVG does not render in Outlook desktop);
    $logoUrl = empty($phpwcms['mail_logo_url']) ? '' : $phpwcms['mail_logo_url'];
    if ($logoUrl === '' && is_whitelabel()) {
        $logoUrl = get_brand_email_logo();
    } elseif ($logoUrl === '' && is_file(PHPWCMS_ROOT . '/img/phpwcms-logo.png')) {
        $logoUrl = 'data:image/png;base64,' . base64_encode((string)file_get_contents(PHPWCMS_ROOT . '/img/phpwcms-logo.png'));
    }
    // logo element
    if ($logoUrl !== '' && (preg_match('#^https?://#i', $logoUrl) || preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $logoUrl))) {
        $logoHtml = '<img src="' . html($logoUrl) . '" alt="' . html($siteName) . '" height="50" style="display:block;height:50px;max-width:240px;border:0;" />';
        $headerHtml = $siteUrl === '' ? $logoHtml : '<a href="' . html($siteUrl) . '">' . $logoHtml . '</a>';
    } else {
        $logoHtml = '<span style="font-size:18px;font-weight:bold;color:#212529;">' . html($siteLabel) . '</span>';
        $headerHtml = $siteUrl === '' ? $logoHtml : '<a href="' . html($siteUrl) . '" style="font-size:18px;font-weight:bold;color:#212529;text-decoration:none;">' . html($siteLabel) . '</a>';
    }

    // Check if custom or default mail_header sub-template exists
    if (function_exists('get_system_email_template')) {
        $header_def = get_system_email_template('mail_header', $lang);
        if (!empty($header_def['active']) && !empty($header_def['content_html'])) {
            $h_replacements = [
                '{LOGO}'        => $logoHtml,
                '{SITE}'        => PHPWCMS_HOST,
                '{SITE_URL}'    => $siteUrl,
                '{ADMIN_EMAIL}' => $phpwcms['admin_email'] ?? $phpwcms['SMTP_FROM_EMAIL'] ?? ''
            ];
            $headerHtml = str_replace(array_keys($h_replacements), array_values($h_replacements), $header_def['content_html']);
        }
    }

    // footer: custom line or site link
    $footerHtml = empty($phpwcms['mail_footer']) ? $siteLink : html($phpwcms['mail_footer']);

    // Check if custom or default mail_footer sub-template exists
    if (function_exists('get_system_email_template')) {
        $footer_def = get_system_email_template('mail_footer', $lang);
        if (!empty($footer_def['active']) && !empty($footer_def['content_html'])) {
            $f_replacements = [
                '{SITE}'        => PHPWCMS_HOST,
                '{SITE_URL}'    => $siteUrl,
                '{ADMIN_EMAIL}' => $phpwcms['admin_email'] ?? $phpwcms['SMTP_FROM_EMAIL'] ?? ''
            ];
            $footerHtml = str_replace(array_keys($f_replacements), array_values($f_replacements), $footer_def['content_html']);
        }
    }

    // Check if custom or default mail_layout template exists
    $layout_tpl = '';
    if (function_exists('get_system_email_template')) {
        $layout_def = get_system_email_template('mail_layout', $lang);
        if (!empty($layout_def['active']) && !empty($layout_def['content_html'])) {
            $layout_tpl = $layout_def['content_html'];
        }
    }

    if ($layout_tpl !== '') {
        $replacements = [
            '{PREHEADER}' => html($preheader),
            '{HEADER}'    => $headerHtml,
            '{TITLE}'     => html($title),
            '{CONTENT}'   => $contentHtml,
            '{FOOTER}'    => $footerHtml,
            '{SITE}'      => PHPWCMS_HOST,
            '{SITE_URL}'  => $siteUrl,
            '{ADMIN_EMAIL}' => $phpwcms['admin_email'] ?? $phpwcms['SMTP_FROM_EMAIL'] ?? ''
        ];
        return str_replace(array_keys($replacements), array_values($replacements), $layout_tpl);
    }

    return '<!DOCTYPE html>
<html>
<body style="margin:0;padding:0;background-color:#f4f5f7;">
<div style="display:none;font-size:1px;color:#f4f5f7;max-height:0;overflow:hidden;">' . html($preheader) . '</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f5f7;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:600px;background-color:#ffffff;border-radius:8px;">
<tr><td style="padding:24px 32px 12px;font-family:system-ui,-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;">
    ' . $headerHtml . '
</td></tr>
<tr><td style="padding:0 32px;border-bottom:1px solid #e9ecef;"><div style="height:1px;line-height:1px;font-size:0;">&nbsp;</div></td></tr>
<tr><td style="padding:24px 32px;font-family:system-ui,-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;font-size:15px;line-height:1.6;color:#212529;">
    <div style="font-size:20px;font-weight:bold;color:#212529;margin-bottom:16px;">' . html($title) . '</div>
    ' . $contentHtml . '
</td></tr>
<tr><td style="padding:16px 32px 24px;font-family:system-ui,-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;font-size:12px;line-height:1.5;color:#6c757d;border-top:1px solid #e9ecef;">
    ' . $footerHtml . '
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>';
}

/**
 * Render the localized closing signature for system email HTML bodies.
 * Uses $BL['email_regards'] when available, site host as the signer name.
 *
 * @return string
 */
function renderEmailSignatureHTML() {
    global $phpwcms, $BL;
    $regards = $BL['email_regards'] ?? 'Regards,';
    $signer = empty($phpwcms['mail_signature']) ? PHPWCMS_HOST : $phpwcms['mail_signature'];
    return '<p>' . html($regards) . '<br />' . html($signer) . '</p>';
}

/**
 * Render a CTA button for system email HTML bodies.
 * Bulletproof padding-based layout so it renders in Outlook too.
 *
 * @param string $url Absolute link target
 * @param string $label Button caption
 * @return string
 */
function renderEmailButtonHTML($url, $label) {
    return '<div style="margin:24px 0;"><a href="' . html($url) . '" style="display:inline-block;background-color:#0d6efd;color:#ffffff;font-family:system-ui,-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;font-size:15px;font-weight:bold;text-decoration:none;padding:12px 28px;border-radius:6px;">' . html($label) . '</a></div>
<div style="font-family:system-ui,-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;font-size:12px;line-height:1.5;color:#6c757d;word-break:break-all;">' . html($url) . '</div>';
}

/**
 * Render a key/value field table for system email HTML bodies.
 *
 * @param array $rows Associative array label => value
 * @return string
 */
function renderEmailFieldTableHTML($rows) {
    $html = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:16px 0;width:100%;border-collapse:collapse;font-family:system-ui,-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;font-size:14px;">';
    foreach ($rows as $label => $value) {
        $html .= '<tr>'
            . '<td style="padding:8px 12px;border:1px solid #dee2e6;color:#6c757d;width:40%;">' . html($label) . '</td>'
            . '<td style="padding:8px 12px;border:1px solid #dee2e6;color:#212529;font-weight:bold;word-break:break-all;">' . html($value) . '</td>'
            . '</tr>';
    }
    $html .= '</table>';
    return $html;
}

function sendEmail($data = [
    'recipient' => '',
    'toName' => '',
    'subject' => '',
    'isHTML' => false,
    'html' => '',
    'text' => '',
    'attach' => [],
    'from' => '',
    'fromName' => '',
    'sender' => '',
    'senderName' => '',
    'stringAttach' => [],
]) {
    // used to send a standardized email message
    global $phpwcms;
    $mailInfo = [0 => false, 1 => ''];
    $sendTo = [];
    $from = empty($data['from']) || !is_valid_email($data['from']) ? $phpwcms['SMTP_FROM_EMAIL'] : $data['from'];
    $sender = empty($data['sender']) || !is_valid_email($data['sender']) ? $from : $data['sender'];
    $fromName = empty($data['fromName']) ? '' : cleanUpForEmailHeader(i18n_substitute_text($data['fromName']));
    $senderName = empty($data['senderName']) ? $fromName : cleanUpForEmailHeader(i18n_substitute_text($data['senderName']));
    $toName = empty($data['toName']) ? '' : cleanUpForEmailHeader(i18n_substitute_text($data['toName']));
    $subject = empty($data['subject']) ? 'Email sent by ' . get_brand_name() : cleanUpForEmailHeader(i18n_substitute_text($data['subject']));
    if (empty($data['html'])) {
        $data['html'] = '';
        $data['isHTML'] = false;
    } elseif (empty($data['isHTML'])) {
        $data['isHTML'] = false;
    } else {
        $data['isHTML'] = true;
    }
    if (empty($data['text'])) {
        $data['text'] = '';
    }
    if ($data['html'] !== '') {
        $data['html'] = i18n_substitute_text($data['html']);
    }
    if ($data['text'] !== '') {
        $data['text'] = i18n_substitute_text($data['text']);
    }
    if (!is_array($data['recipient'])) {
        $recipient = str_replace([' ', ',', ' '], ['', ';', ''], trim($data['recipient']));
        $recipient = explode(';', $recipient);
    } else {
        $recipient = $data['recipient'];
    }
    if (is_array($recipient) && count($recipient)) {
        foreach ($recipient as $value) {
            if (is_valid_email($value)) {
                $sendTo[] = $value;
            }
        }
    }
    if (count($sendTo)) {
        $mail = new PhpwcmsMailer($phpwcms);
        // always send as UTF-8, regardless of a legacy install charset —
        // convert body and subject so mail clients never see mixed encodings
        if (PHPWCMS_CHARSET !== 'utf-8') {
            $mail->CharSet = 'UTF-8';
            if (!phpwcms_seems_utf8($data['html'])) {
                $data['html'] = makeCharsetConversion($data['html'], PHPWCMS_CHARSET, 'UTF-8');
            }
            if (!phpwcms_seems_utf8($data['text'])) {
                $data['text'] = makeCharsetConversion($data['text'], PHPWCMS_CHARSET, 'UTF-8');
            }
            if (!phpwcms_seems_utf8($subject)) {
                $subject = makeCharsetConversion($subject, PHPWCMS_CHARSET, 'UTF-8');
            }
        }
        $mail->isHTML($data['isHTML']);
        $mail->Subject = $subject;
        if ($data['isHTML']) {
            if ($data['text'] !== '') {
                $mail->AltBody = $data['text'];
            } else {
                $altBody = new \Html2Text\Html2Text($data['html']);
                $mail->AltBody = $altBody->getText();
            }
            $mail->Body = $data['html'];
        } else {
            $mail->Body = $data['text'];
        }
        $mail->setFrom($from, $fromName);
        $mail->addReplyTo($sender, $senderName);
        $mail->addAddress($sendTo[0], $toName);
        unset($sendTo[0]);
        if (is_array($sendTo) && count($sendTo)) {
            foreach ($sendTo as $value) {
                $mail->addBCC($value);
            }
        }
        if (isset($data['attach']) && is_array($data['attach']) && count($data['attach'])) {
            foreach ($data['attach'] as $attach_file) {
                $mail->addAttachment($attach_file);
            }
        }
        if (isset($data['stringAttach']) && is_array($data['stringAttach']) && count($data['stringAttach'])) {
            $attach_counter = 1;
            foreach ($data['stringAttach'] as $attach_string) {
                if (is_array($attach_string) && !empty($attach_string['data'])) {
                    $attach_string['filename'] = empty($attach_string['filename']) ? 'attachment_' . $attach_counter : $attach_string['filename'];
                    $attach_string['mime'] = empty($attach_string['mime']) ? 'application/octet-stream' : $attach_string['mime'];
                    $attach_string['encoding'] = empty($attach_string['encoding']) ? 'base64' : $attach_string['encoding'];
                    $mail->addStringAttachment(
                        $attach_string['data'],
                        $attach_string['filename'],
                        $attach_string['encoding'],
                        $attach_string['mime']
                    );
                    $attach_counter++;
                }
            }
        }
        if (!$mail->send()) {
            $mailInfo[0] = false;
            $mailInfo[1] = $mail->ErrorInfo;
        } else {
            $mailInfo[0] = true;
        }
        unset($mail);
    } else {
        $mailInfo[0] = false;
        $mailInfo[1] = 0; //means no recipient
    }

    return $mailInfo;
}

function getFormTrackingSalt() {
    if (defined('PHPWCMS_FORM_SALT') && PHPWCMS_FORM_SALT !== '') {
        return (string)PHPWCMS_FORM_SALT;
    }
    if (!empty($GLOBALS['phpwcms']['form_salt'])) {
        return (string)$GLOBALS['phpwcms']['form_salt'];
    }
    return (string)($GLOBALS['phpwcms']['db_pass'] ?? 'phpwcms_form_token');
}

function getFormTrackingValue() {
    // creates a new form tracking entry in database
    // returns a <input type="hidden">
    $ip = getRemoteIP();
    $salt = getFormTrackingSalt();
    $hash = md5($ip . $salt . date('G'));
    $entry_id = time();
    if (!empty($GLOBALS['phpwcms']['form_tracking']) && !PHPWCMS_GDPR_MODE) {
        $sql = 'INSERT INTO ' . DB_PREPEND . 'formtracking SET formtracking_hash=' . _dbEscape($hash) . ', formtracking_ip=' . _dbEscape($ip);
        $result = _dbQuery($sql, 'INSERT');
        if (isset($result['INSERT_ID'])) {
            $entry_id = $result['INSERT_ID'];
        }
    }

    return '<input type="hidden" name="' . $hash . '" value="' . $entry_id . '">';
}

/**
 * Check that the form was submitted through a valid form tracking
 * field rendered by renderFormTrackingHiddenField() — the field name
 * is a hash of IP, salt and hour, valid for the current and previous hour.
 *
 * @return bool
 */
function checkFormTrackingValue() {
    $ip = getRemoteIP();
    $salt = getFormTrackingSalt();
    $hash1 = md5($ip . $salt . date('G'));
    $hash2 = md5($ip . $salt . date('G', time() - 3600)); // max form delay of 1 hour
    if (isset($_POST[$hash1])) {
        unset($_POST[$hash1]);
        return true;
    }
    if (isset($_POST[$hash2])) {
        unset($_POST[$hash2]);
        return true;
    }

    return false;
}

function cleanUpSpecialHtmlEntities($string = '') {
    return decode_entities($string);
}

function cleanUpFormMailerPostValue($string = '') {
    $string = (string)$string;
    if (str_contains($string, "\n") || str_contains($string, "\r")) {
        return '';
    }
    $string = clean_slweg($string);

    return decode_entities($string);
}

function cleanUpForEmailHeader($text = '') {
    list($text) = explode("\n", $text);
    list($text) = explode('%0D', $text);
    list($text) = explode('%0d', $text);
    list($text) = explode("\r", $text);
    list($text) = explode('%0A', $text);
    list($text) = explode('%0a', $text);
    $spam = ['/bcc:/i', '/cc:/i', '/to:/i', '/from:/i', '/mime-version:/i', '/reply-to:/i'];
    $text = preg_replace($spam, '', $text);

    return trim($text);
}

/**
 * Cut a string by words or characters.
 *
 * $sanitize is a legacy flag: when not null the result is passed through
 * phpwcms_purify_html(). No shipped caller sets it, but templates and
 * modules may.
 */
function getCleanSubString($cutString = '', $maxLength = 0, $moreChar = '', $cutMode = 'char', $sanitize = null) {
    // used to cut a string by words or chars
    if (empty($maxLength) || $maxLength < 0) {
        return $cutString;
    }
    if ($cutMode === 'word') {
        $words = preg_split('/\s+/', $cutString, -1, PREG_SPLIT_NO_EMPTY);
        $cutString = '';
        for ($i = 0; $i < $maxLength; $i++) {
            if (!empty($words[$i])) {
                $cutString .= $words[$i] . ' ';
            }
        }
        $cutString = trim($cutString);
        if ($moreChar && count($words) > $maxLength) {
            $cutString .= $moreChar;
        }
    } else {
        $curString = trim($cutString);
        if ($curString == '') {
            return '';
        }

        if ($sanitize === null && $maxLength >= mb_strlen($curString)) {
            return $curString;
        }
        $match_res = @preg_match_all('/&[^;]+;|./u', $curString, $match);
        if ($match_res === false || empty($match[0])) {
            preg_match_all('/&[^;]+;|./', $curString, $match);
        }
        if (is_array($match[0]) && count($match[0]) > $maxLength) {
            $match[0] = array_slice($match[0], 0, $maxLength);
            $cutString = trim(implode('', $match[0]));
            $cutString .= $moreChar;
        }
    }
    if ($sanitize !== null && $cutString) {
        $cutString = phpwcms_purify_html($cutString);
    }

    return $cutString;
}

function headerAvoidPageCaching() {
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Cache-Control: post-check=0, pre-check=0', false);
    header('Pragma: no-cache');
}

function getFileInformation($fileID) {
    if (empty($fileID)) {
        return false;
    }
    if (is_array($fileID)) {
        if (!count($fileID)) {
            return false;
        }
        $f = [];
        foreach ($fileID as $value) {
            $f[] = 'f_id=' . (int)$value;
        }
        $f = implode(' OR ', $f);
    } elseif ((int)$fileID) {
        $f = 'f_id=' . (int)$fileID;
    } else {
        return false;
    }
    $sql = 'SELECT * FROM ' . DB_PREPEND . 'file WHERE f_public=1 AND f_aktiv=1 AND f_kid=1 AND f_trash=0 AND (' . $f . ')';

    return _dbQuery($sql);
}

function getJavaScriptSourceLink($src, $prefix = '  ', array $attributes = []) {
    $attr = '';
    foreach ($attributes as $name => $value) {
        $attr .= ' ' . html($name) . '="' . html((string)$value) . '"';
    }
    return ($src) ? $prefix . '<script' . SCRIPT_ATTRIBUTE_TYPE . ' src="' . $src . '"' . $attr . '></script>' : '';
}

function getJavaScriptTranslations() {
    global $BL;
    $translations = [
        'cancel' => $BL['modal_cancel'] ?? 'Cancel',
        'ok' => $BL['modal_ok'] ?? 'OK',
        'confirm' => $BL['modal_confirm'] ?? 'Confirm',
        'titleConfirm' => $BL['modal_title_confirm'] ?? 'Confirmation',
        'titleAlert' => $BL['modal_title_alert'] ?? 'Information',
        'delete' => $BL['modal_delete'] ?? 'Delete',
        'move' => $BL['modal_move'] ?? 'Move',
        'copy' => $BL['modal_copy'] ?? 'Copy',
        'flush' => $BL['modal_flush'] ?? 'Flush',
        'editorFullscreen' => $BL['be_editor_fullscreen'] ?? 'Fullscreen',
        'editorWordWrap' => $BL['be_editor_wordwrap'] ?? 'Word wrap',
        // CSS/JS-Dateieditor (Design -> CSS/JS-Dateien)
        'cssjsNotEditable' => $BL['be_cssjs_not_editable'] ?? 'This file type cannot be edited.',
        'cssjsLoadError' => $BL['be_cssjs_load_error'] ?? 'File could not be loaded.',
        'cssjsRootNotConfigured' => $BL['be_cssjs_root_not_configured'] ?? 'No valid folder configured.',
        'cssjsNoFolders' => $BL['be_cssjs_no_folders'] ?? 'No subfolders found under template/.',
        'cssjsApply' => $BL['be_cssjs_apply'] ?? 'Apply',
        'cssjsCurrentFolder' => $BL['be_cssjs_current_folder'] ?? 'Current folder:',
        'cssjsChangeFolder' => $BL['be_cssjs_change_folder'] ?? 'Change folder',
        'cssjsChooseFolder' => $BL['be_cssjs_choose_folder'] ?? 'Choose folder',
        'cssjsEmbedMark' => $BL['be_cssjs_embed_mark'] ?? 'Embed in HTML head',
        'cssjsEmbedUnmark' => $BL['be_cssjs_embed_unmark'] ?? 'Remove from HTML head',
        'cssjsClearFolder' => $BL['be_cssjs_clear_folder'] ?? 'Deselect folder',
        'cssjsClearConfirm' => $BL['be_cssjs_clear_confirm'] ?? 'Really deselect the custom folder?',
        'cssjsRootSaveError' => $BL['be_cssjs_root_save_error'] ?? 'Folder could not be applied.',
        'cssjsSaveError' => $BL['be_cssjs_save_error'] ?? 'Save failed.',
        'cssjsSaveSuccess' => $BL['be_cssjs_save_success'] ?? 'Saved.',
        'cssjsNewFilePrompt' => $BL['be_cssjs_new_file_prompt'] ?? 'File name (incl. extension):',
        'cssjsNewFileError' => $BL['be_cssjs_new_file_error'] ?? 'File could not be created (invalid name/extension or already exists).',
        'cssjsNewFolderPrompt' => $BL['be_cssjs_new_folder_prompt'] ?? 'Folder name:',
        'cssjsNewFolderError' => $BL['be_cssjs_new_folder_error'] ?? 'Folder could not be created (invalid name or already exists).',
        'cssjsDuplicatePrompt' => $BL['be_cssjs_duplicate_prompt'] ?? 'Name of the copy (incl. extension):',
        'cssjsDuplicatePromptFolder' => $BL['be_cssjs_duplicate_prompt_folder'] ?? 'Name of the folder copy:',
        'cssjsDuplicateError' => $BL['be_cssjs_duplicate_error'] ?? 'Duplication failed.',
        'cssjsDeleteConfirm' => $BL['be_cssjs_delete_confirm'] ?? 'Really delete this file?',
        'cssjsDeleteConfirmFolder' => $BL['be_cssjs_delete_confirm_folder'] ?? 'Really delete this folder and all its contents?',
        'cssjsDeleteError' => $BL['be_cssjs_delete_error'] ?? 'Delete failed.',
        'cssjsUploadError' => $BL['be_cssjs_upload_error'] ?? 'Upload rejected (CSS/JS only, content is checked).',
        'cssjsUnsavedWarning' => $BL['be_cssjs_unsaved_warning'] ?? 'You have unsaved changes to the file "{file}" in the template file editor. They will be lost if you continue now without saving.',
        'cssjsUnsavedProceed' => $BL['be_cssjs_unsaved_proceed'] ?? 'Proceed anyway'
    ];

    return '<script' . SCRIPT_ATTRIBUTE_TYPE . '>window.PHPWCMS_LANG = ' . json_encode($translations, JSON_UNESCAPED_UNICODE) . ';</script>';
}

function convertStringToArray($string = '', $seperator = ',', $mode = 'UNIQUE', $rmvDblWSp = true) {
    // clean up a separator-separated string and return as array
    if (trim($string) === '') {
        return [];
    }
    // replace all duplicate white chars by single space
    if ($rmvDblWSp) {
        $string = preg_replace('/\s\s+/', ' ', $string);
    }
    $string = explode($seperator, $string);
    $string = array_map('trim', $string);
    $string = array_diff($string, ['', null, false]);
    if ($mode === 'UNIQUE') {
        $string = array_unique($string);
    }

    return $string;
}

function get_unique_array($array, $diff= ['', null, false]) {
    if ($diff) {
        $array = array_diff($array, $diff);
    }
    return array_unique($array);
}

function decode_entities($text, $flags = null, $encoding = 'UTF-8') {
    if (!is_string($text) || $text === '' || !str_contains($text, '&')) {
        return (string)$text;
    }

    return \voku\helper\UTF8::html_entity_decode($text, $flags, $encoding);
}

/**
 * Clean HTML tags, convert to UTF-8 from source charset, and decode entities
 *
 * @param mixed $string
 * @param string|null $in_charset Source charset, defaults to PHPWCMS_CHARSET or 'utf-8'
 * @param string|array<string>|null $allowable_tags Optional tags to preserve during strip_tags
 * @return string
 */
function clean_plain_utf8($string = '', $in_charset = null, $allowable_tags = null) {
    if (!is_string($string) || $string === '') {
        return is_scalar($string) ? (string)$string : '';
    }

    $string = phpwcms_strip_tags($string, $allowable_tags);

    $in_charset = $in_charset !== null && $in_charset !== ''
        ? strtolower($in_charset)
        : (defined('PHPWCMS_CHARSET') ? PHPWCMS_CHARSET : 'utf-8');

    if ($in_charset !== 'utf-8') {
        if (function_exists('makeCharsetConversion')) {
            $string = makeCharsetConversion($string, $in_charset, 'utf-8');
        } elseif (class_exists(\voku\helper\UTF8::class)) {
            $string = \voku\helper\UTF8::encode('utf-8', $string, false, $in_charset);
        }
    }

    $string = decode_entities($string);

    // drop tags that were entity encoded and only became markup by decoding
    return phpwcms_strip_tags($string, $allowable_tags);
}

/**
 * Clean an uploader message and keep the markup shipped in language files
 *
 * Uploader messages are rendered as HTML by Dropzone and the upload alerts.
 *
 * @param mixed $message
 * @return string
 */
function clean_uploader_message($message = '') {
    return clean_plain_utf8($message, null, ['i', 'span', 'br', 'small', 'strong', 'a', 'abbr']);
}

function convertHexNumericToChar($matches) {
    return convertDecChar(hexdec($matches[1]));
}

function convertNumericToChar($matches) {
    return convertDecChar($matches[1]);
}

function convertDecChar($decChar) {
    return \voku\helper\UTF8::chr((int)$decChar);
}

function is_html($string = '') {
    if (!is_string($string) || $string === '') {
        return false;
    }

    return \voku\helper\UTF8::is_html($string) || (str_contains($string, '&') && \voku\helper\UTF8::html_entity_decode($string) !== $string);
}

function stripped_cache_content($page = '') {
    // clean up html page
    $page = preg_replace('@<script[^>]*?>.*?</script>@si', '', (string)$page);
    $page = str_replace('><', '> <', $page);
    $page = phpwcms_strip_tags($page);

    return preg_replace('/\s+/s', ' ', decode_entities($page));
}

function optimizeForSearch() {
    // used to build a string optimized for search
    $numargs = func_num_args();
    $text = '';
    if ($numargs) {
        for ($i = 0; $i < $numargs; $i++) {
            $text .= ' ' . func_get_arg($i);
        }
        $text = stripped_cache_content($text);
        $text = decode_entities($text);
        $text = str_replace(
            [
                '!',
                '"',
                "'",
                '.',
                '#',
                ';',
                '~',
                '+',
                '*',
                '%',
                '&',
                '$',
                '§',
                ':',
                '@',
                ',',
                '|',
            ],
            ' ',
            $text
        );
        $text = preg_replace('/\[.*?\]/', '', $text);
        $text = preg_replace('/\{.*?\}/', '', $text);
        $text = strtoupper($text);
        $text = implode(' ', convertStringToArray($text, ' ', 'UNIQUE', false));
    }

    return $text;
}

function return_bytes_shorten($val, $round = 2, $return_bytes = 0) {
    $val = strtolower(trim($val));
    $last = substr($val, -1);
    if (empty($return_bytes)) {
        $space = '';
        $byte = '';
    } else {
        $space = $return_bytes === '1' ? ' ' : $return_bytes;
        $byte = 'B';
    }
    if ($last === 'k' || $last === 'm' || $last === 'g' || $last === 't') {
        if ($byte) {
            $val .= $space . 'Byte';
        }

        return $val;
    }
    $val = ceil((float) $val);
    if ($val >= (1024 * 1024 * 1024 * 1024)) {
        // T
        $val = round($val / (1024 * 1024 * 1024 * 1024), $round);
        $val .= $space . 'T' . $byte;
    } elseif ($val >= (1024 * 1024 * 1024)) {
        // G
        $val = round($val / (1024 * 1024 * 1024), $round);
        $val .= $space . 'G' . $byte;
    } elseif ($val >= (1024 * 1024)) {
        // M
        $val = round($val / (1024 * 1024), $round);
        $val .= $space . 'M' . $byte;
    } elseif ($val >= 1024) {
        // K
        $val = round($val / 1024, $round);
        $val .= $space . 'K' . $byte;
    } else {
        // $val < 1024
        // Byte but as 0.xxx KB
        $val = round($val / 1024, $round + 1);
        $val .= $space . 'K' . $byte;
    }

    return $val;
}

/**
 * Convert PHP ini shorthand size values (128M, 2G, 512K)
 * to bytes. Thin wrapper around getBytes(), kept for the
 * ini-get use case it was originally written for.
 *
 * @param mixed $val Size shorthand or numeric value
 * @return float|int|string
 */
function return_bytes($val) {
    return getBytes($val);
}

function return_upload_errormsg($value) {
    $err = '';
    switch ($value) {
        case 0:
            break;
        case 1:
            $err = 'The uploaded file exceeds the upload_max_filesize directive (' . @ini_get('upload_max_filesize') . ') in php.ini.';
            break;
        case 2:
            $err = 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.';
            break;
        case 3:
            $err = 'The uploaded file was only partially uploaded.';
            break;
        case 4:
            $err = 'No file was uploaded.';
            break;
        case 6:
            $err = 'Missing a temporary folder.';
            break;
        case 7:
            $err = 'Failed to write file to disk';
            break;
        default:
            $err = 'Unknown file upload error';
    }

    return $err;
}

function csvFileToArray($csvfile, $delimiter = ';', $heading = false, $enclosure = '"', $linelength = 1000) {
    //import CSV file and convert to array
    if (!is_file($csvfile)) {
        return false;
    }
    $first = 0;
    $datas = [];
    $phpver = version_compare('4.3.0', PHP_VERSION, '<');
    if ($phpver) {
        $oldini = ini_get('auto_detect_line_endings');
        @ini_set('auto_detect_line_endings', '1');
    }
    $handle = fopen($csvfile, 'rb');
    while (($data = fgetcsv($handle, $linelength, $delimiter, $enclosure)) !== false) {
        // continue in case there is header row
        if ($heading && !$first) {
            foreach ($data as $key => $value) {
                $value = trim($value);
                $datas[0][$key] = $value ?: 'Column' . $key;
            }
            $first++;
            continue;
        }
        if (trim(implode('', $data)) == '') {
            continue;
        }
        $datas[$first] = $data;
        $first++;
    }
    fclose($handle);
    if ($phpver) {
        @ini_set('auto_detect_line_endings', $oldini);
    }

    return $datas;
}

function shortHash($string = '', $_Hash_function = 'md5') {
    return rtrim(base64_encode(pack('H*', $_Hash_function($string))), '=');
}

function replaceGlobalRT($string = '') {
    $string = str_replace(
        ['{SITE}', '{PHPWCMS_URL}', '{PHPWCMS_TEMPLATE}', '{IP}'],
        [PHPWCMS_URL, PHPWCMS_URL, TEMPLATE_PATH, PHPWCMS_GDPR_MODE ? getAnonymizedIp() : getRemoteIP()],
        $string
    );

    return renderRTDate($string);
}

function renderRTDate($string = '') {
    return preg_replace_callback('/\{(DATE|GMDATE):(.*?)\}/', 'formatRTDate', $string);
}

function formatRTDate($matches) {
    // very cool function to render date or gmdate
    // - {DATE:DATE_FORMAT}, {GMDATE:DATE_FORMAT},
    // - {DATE:DATE_FORMAT SET:TIMESTAMP}, {GMDATE:DATE_FORMAT SET:TIMESTAMP}
    $type = strtolower($matches[1]);
    $matches = explode(' SET:', $matches[2]);
    if (empty($matches[1])) {
        return $type($matches[0]);
    }
    $matches[1] = trim($matches[1]);
    if (is_numeric($matches[1])) {
        $matches[1] = (int)$matches[1];

        return $type($matches[0], $matches[1]);
    }

    return $type($matches[0], phpwcms_strtotime($matches[1], null, now()));
}

function makeCharsetConversion($string = '', $in_charset = 'utf-8', $out_charset = 'utf-8', $entityEncode = false) {
    if (empty($string)) {
        return $string;
    }
    $in_charset = strtolower($in_charset);
    $out_charset = strtolower($out_charset);
    if (($in_charset === $out_charset && !$entityEncode) || empty($in_charset) || empty($out_charset)) {
        return $string;
    }
    if ($in_charset !== $out_charset) {
        $string = \voku\helper\UTF8::encode($out_charset, $string, false, $in_charset);
    }
    if ($entityEncode) {
        $utf8_str = ($out_charset === 'utf-8') ? (string)$string : \voku\helper\UTF8::to_utf8((string)$string);
        $string = \voku\helper\UTF8::encode('HTML', $utf8_str);
    }

    return $string;
}

function returnSubdirListAsArray($dir = '') {
    // browse a given path and return all sub directories
    if (empty($dir) || !is_dir($dir)) {
        return false;
    }
    $subdir = [];
    $ph = opendir($dir);
    while ($pf = readdir($ph)) {
        if (!str_starts_with($pf, '.') && is_dir($dir . '/' . $pf)) {
            $subdir[] = $pf;
        }
    }
    closedir($ph);

    return $subdir;
}

function returnFileListAsArray($dir = '', $extfilter = '') {
    // browse a given path and return all contained files
    if (empty($dir) || !is_dir($dir)) {
        return false;
    }
    $files = [];
    $ph = opendir($dir);
    if (empty($extfilter)) {
        $extfilter = [];
    } elseif (is_string($extfilter)) {
        $extfilter = convertStringToArray(strtolower(trim($extfilter)));
    } elseif (!is_array($extfilter)) {
        $extfilter = [];
    }
    $dofilter = count($extfilter);
    while ($pf = readdir($ph)) {
        if (!str_starts_with($pf, '.') && is_file($dir . '/' . $pf)) {
            $ext = which_ext($pf);
            if ($dofilter && !in_array($ext, $extfilter, true)) {
                continue;
            }
            $files[$pf] = [
                'filename' => $pf,
                'filesize' => filesize($dir . '/' . $pf),
                'filetime' => filemtime($dir . '/' . $pf),
                'ext' => $ext,
                'path' => $dir . '/' . $pf
            ];
        }
    }
    closedir($ph);

    return $files;
}

function parse_ini_str($Str, $ProcessSections = true, $SplitInNameValue = false) {
    /*
    for parsing a string formatted like INI file
    [Files]
    x=File1
    y=File2
    */
    $Section = null;
    $Data = [];
    $Escape = [
        'search' => ['\t', '\r', '\n', '\;', '\#', '\=', '\:', "\\\\"],
        'replace' => ["\t", "\r", "\n", ';', '#', '=', ':', "\\"],
    ];
    if ($Temp = strtok($Str, "\r\n")) {
        do {
            switch (substr($Temp, 0, 1)) {
                case ';':
                case '#':
                    break;
                case '[':
                    if (!$ProcessSections) {
                        break;
                    }
                    $Pos = strpos($Temp, '[');
                    $Section = mb_substr($Temp, $Pos + 1, strpos($Temp, ']', $Pos) - 1);
                    if ($Section) {
                        $Data[$Section] = [];
                    }
                    break;
                default:
                    $Pos = strpos($Temp, '=');
                    if ($Pos === false) {
                        break;
                    }
                    if (!$SplitInNameValue) {
                        $key = trim(mb_substr($Temp, 0, $Pos));
                        $val = str_replace($Escape['search'], $Escape['replace'], trim(mb_substr($Temp, $Pos + 1), ' "'));
                        if ($ProcessSections && $Section) {
                            $Data[$Section][$key] = $val;
                        } else {
                            $Data[$key] = $val;
                        }
                    } else {
                        $Value = [];
                        $Value['NAME'] = trim(mb_substr($Temp, 0, $Pos));
                        $Value['VALUE'] = str_replace($Escape['search'], $Escape['replace'], trim(mb_substr($Temp, $Pos + 1), ' "'));
                        if ($ProcessSections && $Section) {
                            $Data[$Section][] = $Value;
                        } else {
                            $Data[] = $Value;
                        }
                    }
                    break;
            }
        } while ($Temp = strtok("\r\n"));
    }

    return $Data;
}

function getCookieDomain() {
    if (empty($GLOBALS['phpwcms']['parse_url']['host'])) {
    $domain = parse_url(PHPWCMS_URL);
    $domain = strtolower($domain['host']);
    if (str_starts_with($domain, 'www')) {
        $domain = substr($domain, 3);
    }
        $GLOBALS['phpwcms']['parse_url']['host'] = $domain;
    }
    return $GLOBALS['phpwcms']['parse_url']['host'];
}

function _mkdir($target) {
    // taken from WordPress
    if (file_exists($target)) { // from php.net/mkdir user contributed notes
        return @is_dir($target);
    }
    umask(0);
    if (mkdir($target) || is_dir($target)) {   // Attempting to create the directory may clutter up our display.
        $stat = @stat(dirname($target));
        $dir_perms = $stat['mode'] & 0007777;  // Get the permission bits.
        @chmod($target, $dir_perms);

        return true;
    }

    if (is_dir(dirname($target))) {
        return false;
    }

    if (_mkdir(dirname($target))) { // If the above failed, attempt to create the parent node, then try again.
        return _mkdir($target);
    }

    return false;
}

/**
 * Normalize user/group member ids to a unique array of integers.
 * Accepts an array (e.g. $_POST values) or a comma-separated string
 * (e.g. a group_member column value). Non-numeric values are dropped.
 *
 * @access public
 * @param array|string $ids Raw id values or CSV string.
 * @return array Unique integer ids.
 */
function sanitize_int_array($ids)
{
    if (!is_array($ids)) {
        $ids = convertStringToArray($ids);
    }
    $ids = array_map('intval', array_filter($ids, 'is_numeric'));
    return array_values(array_unique($ids));
}

function sanitize_filename($filename) {
    if (class_exists('Normalizer')) {
        $filename = Normalizer::normalize($filename, Normalizer::FORM_C);
    } else {
        // Comprehensive fallback for NFD decomposed Latin characters if ext-intl is missing
        $nfd_map = [
            // Umlauts / Diaeresis (\xCC\x88)
            "a\xCC\x88" => 'ä', "o\xCC\x88" => 'ö', "u\xCC\x88" => 'ü',
            "A\xCC\x88" => 'Ä', "O\xCC\x88" => 'Ö', "U\xCC\x88" => 'Ü',
            "e\xCC\x88" => 'ë', "E\xCC\x88" => 'Ë', "i\xCC\x88" => 'ï', "I\xCC\x88" => 'Ï', "y\xCC\x88" => 'ÿ', "Y\xCC\x88" => 'Ÿ',
            // Acute accents (\xCC\x81)
            "a\xCC\x81" => 'á', "e\xCC\x81" => 'é', "i\xCC\x81" => 'í', "o\xCC\x81" => 'ó', "u\xCC\x81" => 'ú', "y\xCC\x81" => 'ý', "c\xCC\x81" => 'ć', "n\xCC\x81" => 'ń', "s\xCC\x81" => 'ś', "z\xCC\x81" => 'ź',
            "A\xCC\x81" => 'Á', "E\xCC\x81" => 'É', "I\xCC\x81" => 'Í', "O\xCC\x81" => 'Ó', "U\xCC\x81" => 'Ú', "Y\xCC\x81" => 'Ý', "C\xCC\x81" => 'Ć', "N\xCC\x81" => 'Ń', "S\xCC\x81" => 'Ś', "Z\xCC\x81" => 'Ź',
            // Grave accents (\xCC\x80)
            "a\xCC\x80" => 'à', "e\xCC\x80" => 'è', "i\xCC\x80" => 'ì', "o\xCC\x80" => 'ò', "u\xCC\x80" => 'ù',
            "A\xCC\x80" => 'À', "E\xCC\x80" => 'È', "I\xCC\x80" => 'Ì', "O\xCC\x80" => 'Ò', "U\xCC\x80" => 'Ù',
            // Circumflex (\xCC\x82)
            "a\xCC\x82" => 'â', "e\xCC\x82" => 'ê', "i\xCC\x82" => 'î', "o\xCC\x82" => 'ô', "u\xCC\x82" => 'û',
            "A\xCC\x82" => 'Â', "E\xCC\x82" => 'Ê', "I\xCC\x82" => 'Î', "O\xCC\x82" => 'Ô', "U\xCC\x82" => 'Û',
            // Tilde (\xCC\x83)
            "n\xCC\x83" => 'ñ', "a\xCC\x83" => 'ã', "o\xCC\x83" => 'õ',
            "N\xCC\x83" => 'Ñ', "A\xCC\x83" => 'Ã', "O\xCC\x83" => 'Õ',
            // Cedilla (\xCC\xA7)
            "c\xCC\xA7" => 'ç', "C\xCC\xA7" => 'Ç', "s\xCC\xA7" => 'ş', "S\xCC\xA7" => 'Ş',
            // Ring (\xCC\x8A)
            "a\xCC\x8A" => 'å', "A\xCC\x8A" => 'Å'
        ];
        $filename = strtr($filename, $nfd_map);
    }
    $remove = [
        '?',
        '[',
        ']',
        '/',
        "\\",
        '=',
        '<',
        '>',
        ':',
        ';',
        ',',
        "'",
        '"',
        '&',
        '$',
        '#',
        '*',
        '(',
        ')',
        '|',
        '~',
        '`',
        '!',
        '{',
        '}',
    ];
    // Strip control characters (0x00-0x1F, 0x7F)
    for ($i = 0; $i < 32; $i++) {
        $remove[] = chr($i);
    }
    $remove[] = chr(127);

    $filename = str_replace($remove, '', $filename);
    $filename = preg_replace('/[ \t\n\r\f\v]+/', ' ', $filename);

    return trim($filename, " \t\n\r\0\x0B.");
}

/**
 * Build the stored file name for a public Form upload.
 *
 * The random component keeps the name from being derived from the response
 * time, so a stored upload cannot be requested by guessing its prefix.
 *
 * @param string $filename
 *
 * @return string
 */
function form_upload_filename($filename) {
    return time().'_'.bin2hex(random_bytes(4)).'_'.sanitize_filename($filename);
}

/**
 * Load the shared upload extension lists once per request.
 *
 * @return array{executable: string[], disallowed: string[]}
 */
function form_upload_extension_lists() {
    /** @var array{executable: string[], disallowed: string[]}|null $lists */
    static $lists = null;

    if ($lists === null) {
        // Plain require on purpose: require_once returns true on the second
        // include and would hand back a bool instead of the lists. The closure
        // keeps the file's own variables out of this scope.
        $lists = (static function () {
            return require PHPWCMS_ROOT . '/include/inc_lib/upload-extensions.inc.php';
        })();
    }

    return $lists;
}

/**
 * Extensions a web server executes or reads as configuration.
 *
 * Hard-coded on purpose: these must be rejected even when an installation
 * adds them to allowed_upload_ext or to a form upload allow rule. Keep this
 * set free of formats an editor may legitimately serve (html, svg, xml, js,
 * css) — those stay governed by the allowlist.
 *
 * @return string[]
 */
function form_upload_executable_extensions() {
    return form_upload_extension_lists()['executable'];
}

/**
 * Extensions an upload must never carry.
 *
 * Shared by the frontend form upload check and by the backend upload name
 * sanitizer, so both use the same list. Always contains the hard-coded
 * server-executed set from form_upload_executable_extensions().
 *
 * @return string[]
 */
function form_upload_disallowed_extensions() {
    $lists = form_upload_extension_lists();

    return $lists['disallowed'];
}

/**
 * Absolute directory a form upload is stored in, always inside PHPWCMS_FORM.
 *
 * `folder=` is a relative subdirectory. Anything that could leave the form
 * storage (absolute paths, `..`, backslashes, drive letters) falls back to the
 * form root, so a bad attribute cannot publish or overwrite files elsewhere.
 *
 * @param string $folder
 *
 * @return string Absolute directory with trailing slash
 */
function phpwcms_form_upload_dir($folder = '') {
    $base = (string)PHPWCMS_FORM;
    $folder = str_replace('\\', '/', (string)$folder);

    // absolute paths never resolve inside the form storage
    if ($folder === '' || str_starts_with($folder, '/') || preg_match('#^[A-Za-z]:#', $folder)) {
        return $base;
    }

    $folder = trim($folder, '/');

    // Pre-split configs persisted the old public default (`folder=content/form`).
    // It means the form root now, not a subdirectory below it.
    $legacy_root = 'content/form';
    if (defined('CONTENT_PATH')) {
        $legacy_root = trim((string)CONTENT_PATH, '/') . '/form';
    }
    // the pre-split default was the literal 'content/form', independent of a
    // renamed content path
    if (strcasecmp($folder, 'content/form') === 0 || strcasecmp($folder, $legacy_root) === 0) {
        return $base;
    }

    foreach (explode('/', $folder) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..') {
            return $base;
        }
    }

    return $base . $folder . '/';
}

/**
 * Path of a stored upload relative to PHPWCMS_FORM, as used by the token.
 *
 * @param string $folder
 * @param string $name
 *
 * @return string
 */
function phpwcms_form_upload_relative($folder, $name) {
    $dir = phpwcms_form_upload_dir($folder);

    return ltrim(substr($dir, strlen((string)PHPWCMS_FORM)), '/') . (string)$name;
}

/**
 * Signed token for a stored form upload. Uses the mail-stable form key, never
 * the request-bound PHPWCMS_USER_KEY, so a link keeps working when the
 * recipient opens the mail from another IP address.
 *
 * @param string $relative Path relative to PHPWCMS_FORM
 *
 * @return string URL-safe token
 */
function phpwcms_form_upload_token($relative) {
    $encrypted = phpwcms_encrypt('form|' . (string)$relative, PHPWCMS_FORM_TOKEN_KEY);

    return rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');
}

/**
 * Public link to a stored form upload.
 *
 * @param string $relative Path relative to PHPWCMS_FORM
 *
 * @return string
 */
function phpwcms_form_upload_url($relative) {
    return rtrim((string)PHPWCMS_URL, '/') . '/formfile.php?t=' . rawurlencode(phpwcms_form_upload_token($relative));
}

/**
 * Resolve a signed token to a file inside PHPWCMS_FORM.
 *
 * Returns false for edited or forged tokens, traversal payloads, absolute
 * paths and missing files. The realpath() check keeps a symlink from pointing
 * outside the form storage.
 *
 * @param string $token
 *
 * @return string|false Absolute file path
 */
function phpwcms_form_upload_target($token) {
    if (!is_string($token) || $token === '') {
        return false;
    }

    $encoded = strtr($token, '-_', '+/');
    $encoded .= str_repeat('=', (4 - strlen($encoded) % 4) % 4);
    $encrypted = base64_decode($encoded, true);
    if ($encrypted === false) {
        return false;
    }

    $payload = phpwcms_decrypt($encrypted, PHPWCMS_FORM_TOKEN_KEY);
    if (!is_string($payload) || !str_starts_with($payload, 'form|')) {
        return false;
    }

    $relative = substr($payload, 5);
    if (
        $relative === ''
        || str_starts_with($relative, '..')
        || preg_match('#/\.\.(?:/|$)#', $relative) === 1
        || str_contains($relative, '\\')
        || str_starts_with($relative, '/')
        || preg_match('#^[A-Za-z]:#', $relative)
    ) {
        return false;
    }

    $base = realpath(PHPWCMS_FORM);
    $target = realpath(PHPWCMS_FORM . $relative);
    if ($base === false || $target === false || !is_file($target)) {
        return false;
    }

    return str_starts_with($target, $base . DIRECTORY_SEPARATOR) ? $target : false;
}

/**
 * Check every dot-separated extension of the name an upload is stored as.
 *
 * The extensions have to be checked after sanitize_filename(), because the
 * sanitizer can remove a trailing dot and expose a dangerous extension the
 * raw multipart name hid from the check. Checking every segment after the
 * first dot also blocks multi-extension names such as notes.php.5 that
 * Apache mod_mime can still map to a handler under AddHandler/AddType.
 *
 * @param string $filename
 *
 * @return bool
 */
function form_upload_extension_disallowed($filename) {
    $disallowed_ext = form_upload_disallowed_extensions();

    $segments = explode('.', strtolower($filename));
    array_shift($segments);

    foreach ($segments as $segment) {
        if (in_array($segment, $disallowed_ext, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Build the name an upload is stored as together with its extension.
 *
 * Trailing dots are dropped, because which_ext() cannot see an extension
 * behind them and some servers strip them before matching a handler.
 * A dot-separated segment that names a handler extension is joined to the
 * preceding segment with an underscore, so notes.php.5 is stored as
 * notes_php.5 and mod_mime cannot map the embedded .php. The final
 * extension itself is only checked by the caller, which keeps ordinary
 * backend formats such as page.html or data.de.json uploadable.
 *
 * @param string $filename
 *
 * @return array{0: string, 1: string, 2: string} sanitized name, extension, stored name
 */
function upload_stored_name($filename) {
    $filename = rtrim(sanitize_filename($filename), '. ');
    $extension = which_ext($filename);

    if ($extension === '') {
        return [$filename, '', $filename];
    }

    $disallowed_ext = form_upload_disallowed_extensions();
    $segments = explode('.', $filename);
    array_pop($segments);
    $stored = (string) array_shift($segments);

    foreach ($segments as $segment) {
        $stored .= (in_array(strtolower($segment), $disallowed_ext, true) ? '_' : '.') . $segment;
    }

    return [$filename, $extension, $stored . '.' . $extension];
}

/**
 * Sanitize string which will be written to set the value of a PHP variable.
 * Should avoid users from bypassing it and execute PHP code.
 *
 * @param string $text
 *
 * @return string
 */
function sanitize_quote_backslash($text) {
    return str_replace(['\\', "'"], ["\\\\", "\\'"], $text);
}

/**
 * Sanitize a file name used as path component inside a fixed directory.
 * Prevents path traversal (separators, absolute paths, null bytes) in
 * template- and file name fields stored by content part forms.
 * Unicode letters and numbers are kept, so existing installations
 * using e.g. umlauts in template file names keep working.
 *
 * @param string $name
 *
 * @return string
 */
function sanitize_template_name($name) {
    $name = (string) $name;
    if ($name === '' || $name === '.' || $name === '..' || str_contains($name, "\0")) {
        return '';
    }
    if (basename($name) !== $name) {
        return '';
    }
    return preg_match('/^[\p{L}\p{N}._ -]+$/u', $name) ? $name : '';
}

// path_is_within() now lives in include/inc_lib/default.inc.php (upstream,
// loaded before this file in every entry point) - removed here to avoid a
// duplicate declaration.

// ----------------------------------------------------------------
// Inline editor (ACE) for content-part / article-level template files.
// See Readme-Abschnitts-Vorlagen-Editor.md. Server side: include/inc_act/ajax_template.php
// ----------------------------------------------------------------

/**
 * Is $dir a Custom Content Part's own template subfolder
 * ("custom/<cpt_key>")? cpt_key is normalized to a-z0-9_- when a Custom
 * Content Part is defined, so nothing else (no traversal) ever matches.
 * The folder itself may not exist yet (cntcreate creates it on demand).
 *
 * @param string $dir
 *
 * @return bool
 */
function cnt_tmpl_custom_dir_valid($dir) {
    return (bool) preg_match('#^custom/[a-z0-9_-]+$#', (string) $dir);
}

/**
 * Value a Type 60 "Vorlage" dropdown stores for a template that lives in
 * $dir (acontent_template): "<cpt_key>/<file>" for a subfolder
 * ("custom/<cpt_key>"), plain "<file>" for the shared "custom" root.
 *
 * @param string $dir
 * @param string $file
 *
 * @return string
 */
function cnt_tmpl_custom_match_value($dir, $file) {
    $dir = (string) $dir;
    if (cnt_tmpl_custom_dir_valid($dir)) {
        return substr($dir, strlen('custom/')) . '/' . $file;
    }
    return (string) $file;
}

/**
 * Split a Type 60 dropdown value ("<cpt_key>/<file>" or "<file>") into the
 * template directory and the bare file name. Only the bare file name goes
 * through sanitize_template_name() (which rejects slashes on purpose).
 *
 * @param string $base_dir base directory, i.e. 'custom'
 * @param string $value    dropdown value
 *
 * @return array{dir: string, file: string} file is '' if invalid/empty
 */
function cnt_tmpl_split_value($base_dir, $value) {
    $base_dir = (string) $base_dir;
    $value    = (string) $value;
    $pos      = strpos($value, '/');

    if ($pos === false) {
        return array('dir' => $base_dir, 'file' => sanitize_template_name($value));
    }

    $key  = substr($value, 0, $pos);
    $file = sanitize_template_name(substr($value, $pos + 1));
    if ($base_dir !== 'custom' || !preg_match('/^[a-z0-9_-]+$/', $key)) {
        return array('dir' => $base_dir, 'file' => '');
    }

    return array('dir' => $base_dir . '/' . $key, 'file' => $file);
}

/**
 * Resolve a 'module/<module_key>' $dir to that module's own template/
 * folder (absolute path, no trailing slash) - or null if $dir isn't one
 * of the module keys vetted below, or that module isn't actually
 * installed/enabled right now.
 *
 * Only hand-picked module keys are accepted here, unlike the open
 * 'custom/<cpt_key>' pattern (cnt_tmpl_custom_dir_valid()): a module's
 * own template/ folder isn't guaranteed to hold only templates (the
 * glossary module's also has a default/ subfolder and a .js asset; the
 * shop module's has a .css asset) and its "Standard" fallback file (if
 * any) differs per module, so each addition needs the same review as
 * these two, not just adding a key to an array.
 *
 * @param string $dir
 *
 * @return string|null
 */
function cnt_tmpl_module_base($dir) {
    // Deliberately NOT read from $phpwcms['modules'][...]['path'] - that array
    // is only populated by include/inc_lib/modules.check.inc.php, which the
    // lightweight AJAX bootstrap in ajax_template.php does not load (it only
    // pulls in conf.inc.php, default.inc.php, helper.session.php,
    // dbcon.inc.php, general.inc.php, backend.functions.inc.php and a lang
    // file - no module registry). The include/inc_module/<folder>/ layout is
    // a stable install-time convention (see modules.check.inc.php, which
    // itself derives every module's 'path' from nothing but this same folder
    // name), so the folder is hardcoded per vetted module key here instead,
    // independent of whether $phpwcms['modules'] happens to be populated in
    // the current request.
    $module_dirs = array(
        'module/glossary' => 'mod_glossary',
        'module/shop'     => 'mod_shop',
    );

    $folder = $module_dirs[(string) $dir] ?? null;
    if ($folder === null) {
        return null;
    }

    $base = PHPWCMS_ROOT . '/include/inc_module/' . $folder . '/template';

    return is_dir($base) ? $base : null;
}

/**
 * The "Standard" (no file selected) fallback source for a module dir, used
 * by action "cntduplicate" in ajax_template.php when duplicating "Standard"
 * itself. Only the glossary module has one (template/default/default.tmpl,
 * the same file include/inc_module/mod_glossary/inc/cnt.article.php falls
 * back to at render time) - the shop module has no single fixed default
 * template file, so duplicating its "Standard" stays unsupported, same as
 * a few of the regular content-part types (linkemail, felogin, recipe,
 * faq) that also have no inc_default/* file of their own.
 *
 * @param string $dir
 *
 * @return string|null
 */
function cnt_tmpl_module_default_src($dir) {
    if ((string) $dir !== 'module/glossary') {
        return null;
    }
    $base = cnt_tmpl_module_base($dir);
    if ($base === null) {
        return null;
    }
    $default = $base . '/default/default.tmpl';
    return is_file($default) ? $default : null;
}

/**
 * The four editor links (edit / create / duplicate / delete) below a
 * template dropdown. Admins only. Wired up by the JS emitted from
 * render_cnt_template_editor_panel() via the data-tmpl-* attributes.
 *
 * @param string $dir             template directory below inc_cntpart/ (e.g. 'wysiwyg')
 * @param bool   $usage_reliable  false: usage can't be checked automatically before
 *                                deleting (warning modal instead of the cntusage check)
 * @param string $field_id        id of the <select> this belongs to
 * @param string $default_value   the dropdown's own "Standard" option value
 * @param string $label           name of this target (shown when targets share one panel)
 * @param string $wrapper_class   CSS class(es) of the wrapper div
 */
function render_cnt_template_editor_links(
    $dir,
    $usage_reliable = true,
    $field_id = 'template',
    $default_value = '',
    $label = '',
    $wrapper_class = 'col-sm-6 pt-1'
) {
    if (empty($_SESSION['wcs_user_admin'])) {
        return;
    }

    $BL = $GLOBALS['BL'] ?? array();

    echo '<div class="' . html($wrapper_class) . ' cnt-tmpl-links"'
        . ' data-tmpl-group'
        . ' data-tmpl-dir="' . html($dir) . '"'
        . ' data-tmpl-field-id="' . html($field_id) . '"'
        . ' data-tmpl-default-value="' . html($default_value) . '"'
        . ' data-tmpl-label="' . html($label) . '"'
        . ' data-usage-reliable="' . ($usage_reliable ? '1' : '0') . '">' . LF;

    echo '  <a href="#" class="small me-2 text-nowrap" data-tmpl-action="edit"><i class="fa-solid fa-pen-to-square"></i> '
        . html($BL['be_cnt_template_edit'] ?? 'ausgewählte Vorlage bearbeiten') . '</a>' . LF;
    echo '  <a href="#" class="small me-2 text-nowrap" data-tmpl-action="create"><i class="fa-solid fa-plus"></i> '
        . html($BL['be_cnt_template_create'] ?? 'Vorlage erstellen') . '</a>' . LF;
    echo '  <a href="#" class="small me-2 text-nowrap" data-tmpl-action="duplicate"><i class="fa-regular fa-copy"></i> '
        . html($BL['be_cnt_template_duplicate'] ?? 'Vorlage duplizieren') . '</a>' . LF;
    echo '  <a href="#" class="small text-danger text-nowrap" data-tmpl-action="delete"><i class="fa-regular fa-trash-alt"></i> '
        . html($BL['be_cnt_template_delete'] ?? 'Vorlage löschen') . '</a>' . LF;

    echo '</div>' . LF;
}

/**
 * The shared inline ACE editor row for template files plus all the
 * JavaScript wiring it to the links of render_cnt_template_editor_links().
 * There is exactly ONE editor per page, even if several targets (dropdowns)
 * share it ($extra_targets) - it just switches between them.
 *
 * Saving is implicit: the edited source travels with the normal form submit
 * (hidden/disabled-when-closed textarea) and is written by
 * cnt_template_editor_save() from the matching *.readform.inc.php.
 *
 * @param string $dir            template directory of the primary target
 * @param string $current_file   the primary dropdown's current value
 * @param string $field_id       id of the primary <select>
 * @param bool   $split          true for Type 60's "<cpt_key>/<file>" values
 * @param string $default_value  the primary dropdown's "Standard" value
 * @param string $label          banner label (used once there are several targets)
 * @param array  $extra_targets  more targets sharing this panel, each:
 *                               ['dir','field_id','current_file','default_value','label','split'(opt.)]
 */
function render_cnt_template_editor_panel(
    $dir,
    $current_file,
    $field_id = 'template',
    $split = false,
    $default_value = '',
    $label = '',
    $extra_targets = array()
) {
    static $style_done = false;

    if (empty($_SESSION['wcs_user_admin'])) {
        return;
    }

    if (function_exists('initAceEditor')) {
        initAceEditor();
    }

    $BL = $GLOBALS['BL'] ?? array();

    $targets = array(array(
        'dir'          => (string) $dir,
        'fieldId'      => (string) $field_id,
        'currentFile'  => (string) $current_file,
        'defaultValue' => (string) $default_value,
        'label'        => (string) $label,
        'split'        => (bool) $split,
    ));
    foreach ((array) $extra_targets as $extra) {
        $targets[] = array(
            'dir'          => (string) ($extra['dir'] ?? ''),
            'fieldId'      => (string) ($extra['field_id'] ?? 'template'),
            'currentFile'  => (string) ($extra['current_file'] ?? ''),
            'defaultValue' => (string) ($extra['default_value'] ?? ''),
            'label'        => (string) ($extra['label'] ?? ''),
            'split'        => !empty($extra['split']),
        );
    }

    $lang_keys = array(
        'edit_hint', 'edit_none', 'edit_error', 'edit_standard',
        'create_prompt', 'create_error',
        'duplicate_prompt', 'duplicate_error', 'duplicate_exists', 'duplicate_invalid',
        'delete_confirm', 'delete_confirm_unverified', 'delete_error',
        'delete_inuse', 'delete_inuse_section', 'delete_standard',
    );
    $lang = array();
    foreach ($lang_keys as $key) {
        // Lang strings in this codebase are written with HTML entities
        // (project convention, matches every other be_* key) for safe direct
        // echo via html(). These particular keys are also consumed by the
        // panel's own JS (bsPrompt()/bsAlert() messages), which HTML-escapes
        // plain text itself before inserting it - so entities must be
        // decoded back to plain UTF-8 here, or they'd show up double-escaded
        // (e.g. literal "f&uuml;r" instead of "für").
        $lang[$key] = html_entity_decode((string) ($BL['be_cnt_template_' . $key] ?? ''), ENT_QUOTES, 'UTF-8');
    }

    // reopen after "Aktualisieren" (see article.editcontent.inc.php)
    $auto_open       = !empty($_GET['tmpl_edit']);
    $auto_open_field = isset($_GET['tmpl_edit_field']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $_GET['tmpl_edit_field']) : '';

    $config = array(
        'ajaxUrl'       => 'include/inc_act/ajax_template.php',
        'token'         => get_token_get_string(),
        'targets'       => $targets,
        'multi'         => count($targets) > 1,
        'autoOpen'      => $auto_open,
        'autoOpenField' => $auto_open_field,
        'lang'          => $lang,
    );

    if (!$style_done) {
        $style_done = true;
        echo '<style>#cnt-template-edit-wrap .phpwcms-ace-editor{height:320px;min-height:120px;resize:vertical;overflow:auto}</style>' . LF;
    }
    ?>
<div class="form-group row g-2" id="cnt-template-edit-wrap" style="display:none">
  <div class="col-sm-2"></div>
  <div class="col">
    <div class="alert alert-warning small py-2 mb-2 d-flex justify-content-between align-items-start gap-2">
      <div><span><?php echo html($BL['be_cnt_template_edit_hint'] ?? ''); ?></span>
        <strong id="cnt-template-edit-label"></strong> <code id="cnt-template-edit-filename"></code></div>
      <a href="#" id="cnt-template-edit-close" class="text-nowrap"><i class="fa-solid fa-xmark"></i> <?php echo html($BL['be_cnt_template_edit_close'] ?? ''); ?></a>
    </div>
    <input type="hidden" name="cnt_template_editor_open" id="cnt-template-editor-open" value="0">
    <input type="hidden" name="cnt_template_active_field" id="cnt-template-active-field" value="">
    <input type="hidden" name="cnt_template_editor_file" id="cnt-template-editor-file" value="">
    <textarea name="cnt_template_editor_content" id="cnt-template-edit-textarea" class="form-control form-control-sm" rows="14" data-mode="html" spellcheck="false" disabled="disabled"></textarea>
  </div>
</div>
<?php
    $js = <<<'JSEOF'
(function () {
    var cfg = __CONFIG__;
    var wrap = document.getElementById('cnt-template-edit-wrap');
    var ta = document.getElementById('cnt-template-edit-textarea');
    var labelEl = document.getElementById('cnt-template-edit-label');
    var fileEl = document.getElementById('cnt-template-edit-filename');
    var fldOpen = document.getElementById('cnt-template-editor-open');
    var fldActive = document.getElementById('cnt-template-active-field');
    var fldFile = document.getElementById('cnt-template-editor-file');
    var closeLink = document.getElementById('cnt-template-edit-close');
    var active = null;

    if (!wrap || !ta) { return; }

    function t(key) { return (cfg.lang && cfg.lang[key]) || ''; }
    function enc(v) { return encodeURIComponent(v); }
    function esc(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }
    function notify(msg, raw) {
        if (typeof bsAlert === 'function') { bsAlert(msg, null, raw); } else { window.alert(String(msg).replace(/<[^>]+>/g, '')); }
    }
    function api(query) {
        return cfg.ajaxUrl + '?' + query + '&' + cfg.token;
    }
    function getJson(query) {
        return fetch(api(query), { credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    function byField(id) {
        for (var i = 0; i < cfg.targets.length; i++) {
            if (cfg.targets[i].fieldId === id) { return cfg.targets[i]; }
        }
        return null;
    }
    function getSelect(tg) { return document.getElementById(tg.fieldId); }

    // current dropdown value -> directory / bare file / value prefix.
    // Type 60 ("split") stores "<cpt_key>/<file>" for a per-CPT subfolder.
    function resolve(tg) {
        var sel = getSelect(tg);
        var value = sel ? sel.value : (tg.currentFile || '');
        if (value === tg.defaultValue) { value = ''; }
        var dir = tg.dir, file = value, prefix = '';
        if (tg.split && value.indexOf('/') > 0) {
            var i = value.indexOf('/');
            prefix = value.substring(0, i + 1);
            dir = tg.dir + '/' + value.substring(0, i);
            file = value.substring(i + 1);
        }
        return { dir: dir, file: file, value: value, prefix: prefix };
    }

    function ensureEditor() {
        if (ta._aceEditor) { return ta._aceEditor; }
        if (!window.ace || typeof initAceForTextarea !== 'function') { return null; }
        initAceForTextarea(ta);
        var ed = ta._aceEditor;
        if (ed) {
            // fixed, user-resizable height instead of auto-grow (only this instance)
            ed.setOptions({ minLines: null, maxLines: null });
        }
        return ed || null;
    }

    function openPanel(tg, content, filename) {
        active = tg;
        wrap.style.display = '';
        ta.disabled = false;
        fldOpen.value = '1';
        fldActive.value = tg.fieldId;
        fldFile.value = resolve(tg).value;
        var label = cfg.multi ? (tg.label || '') : '';
        if (label && label.slice(-1) !== ':') { label += ':'; }
        labelEl.textContent = label;
        fileEl.textContent = filename;
        var ed = ensureEditor();
        if (ed) {
            ed.setValue(content, -1);
            ed.resize();
        } else {
            ta.value = content;
        }
    }

    function closePanel() {
        active = null;
        wrap.style.display = 'none';
        ta.disabled = true;
        fldOpen.value = '0';
        fldActive.value = '';
        fldFile.value = '';
    }

    function loadAndOpen(tg) {
        var r = resolve(tg);
        if (r.file === '') {
            notify(t(getSelect(tg) ? 'edit_standard' : 'edit_none'));
            return;
        }
        fetch(api('action=cntform&dir=' + enc(r.dir) + '&file=' + enc(r.file)), { credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) { throw new Error('http'); }
                return res.text();
            })
            .then(function (txt) {
                if (txt === 'Sorry, access forbidden') { throw new Error('forbidden'); }
                openPanel(tg, txt, r.file);
            })
            .catch(function () { notify(t('edit_error')); });
    }

    function selectValue(tg, value, text) {
        var sel = getSelect(tg);
        if (!sel) { return; }
        var found = false;
        for (var i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value === value) { found = true; break; }
        }
        if (!found) {
            var opt = document.createElement('option');
            opt.value = value;
            opt.textContent = text;
            sel.appendChild(opt);
        }
        sel.value = value;
    }

    function removeValue(tg, value) {
        var sel = getSelect(tg);
        if (!sel) { return; }
        for (var i = sel.options.length - 1; i >= 0; i--) {
            if (sel.options[i].value === value) { sel.remove(i); }
        }
        sel.value = tg.defaultValue;
    }

    function nameError(err, fallbackKey) {
        if (err === 'exists') { return t('duplicate_exists'); }
        if (err === 'invalid_name') { return t('duplicate_invalid'); }
        return t(fallbackKey);
    }

    function doCreate(tg) {
        if (typeof bsPrompt !== 'function') { return; }
        bsPrompt('info', t('create_prompt'), '', function (name) {
            name = (name || '').trim();
            if (name === '') { return; }
            getJson('action=cntcreate&dir=' + enc(tg.dir) + '&newname=' + enc(name))
                .then(function (j) {
                    if (j && j.success) {
                        selectValue(tg, j.file, j.file);
                        loadAndOpen(tg);
                    } else {
                        notify(nameError(j && j.error, 'create_error'));
                    }
                })
                .catch(function () { notify(t('create_error')); });
        });
    }

    function doDuplicate(tg) {
        if (typeof bsPrompt !== 'function') { return; }
        var r = resolve(tg);
        var base = r.file ? r.file.replace(/\.[^.]*$/, '') : 'standard';
        bsPrompt('info', t('duplicate_prompt'), base + '-kopie', function (name) {
            name = (name || '').trim();
            if (name === '') { return; }
            getJson('action=cntduplicate&dir=' + enc(r.dir) + '&file=' + enc(r.file) + '&newname=' + enc(name))
                .then(function (j) {
                    if (j && j.success) {
                        selectValue(tg, r.prefix + j.file, j.file);
                        loadAndOpen(tg);
                    } else {
                        notify(nameError(j && j.error, 'duplicate_error'));
                    }
                })
                .catch(function () { notify(t('duplicate_error')); });
        });
    }

    // the actual deletion - shared by both confirmation paths
    function doTemplateDelete(tg, r) {
        getJson('action=cntdelete&dir=' + enc(r.dir) + '&file=' + enc(r.file))
            .then(function (j) {
                if (j && j.success) {
                    removeValue(tg, r.value);
                    if (active === tg) { closePanel(); }
                } else if (j && j.error === 'in_use') {
                    notify(t('delete_inuse'));
                } else {
                    notify(t('delete_error'));
                }
            })
            .catch(function () { notify(t('delete_error')); });
    }

    function doDelete(tg, usageReliable) {
        var r = resolve(tg);
        if (r.file === '') {
            notify(t('delete_standard'));
            return;
        }
        if (!usageReliable) {
            // usage can't be checked automatically for this type: warn instead
            if (typeof bsConfirmWarning === 'function') {
                bsConfirmWarning(t('delete_confirm_unverified'), function () { doTemplateDelete(tg, r); });
            } else if (window.confirm(t('delete_confirm_unverified'))) {
                doTemplateDelete(tg, r);
            }
            return;
        }
        getJson('action=cntusage&dir=' + enc(r.dir) + '&file=' + enc(r.file))
            .then(function (j) {
                if (!j || !j.success) { throw new Error('usage'); }
                if (j.count > 0) {
                    var html = esc(t('delete_inuse')) + '<ul class="small text-start mt-2 mb-0 ps-3">';
                    (j.items || []).forEach(function (it) {
                        html += '<li><a href="' + esc(it.url) + '" target="_blank" rel="noopener">' + esc(it.article_title) + '</a>'
                            + ' (' + esc(t('delete_inuse_section')) + ' ' + esc(it.acontent_id) + ')</li>';
                    });
                    html += '</ul>';
                    notify(html, true);
                } else if (typeof bsConfirmDanger === 'function') {
                    bsConfirmDanger(t('delete_confirm').replace('%s', r.file), function () { doTemplateDelete(tg, r); });
                } else if (window.confirm(t('delete_confirm').replace('%s', r.file))) {
                    doTemplateDelete(tg, r);
                }
            })
            .catch(function () { notify(t('delete_error')); });
    }

    // wire up every link group (there can be several per page, one panel)
    document.querySelectorAll('[data-tmpl-group]').forEach(function (group) {
        var tg = byField(group.getAttribute('data-tmpl-field-id'));
        if (!tg) { return; }
        var reliable = group.getAttribute('data-usage-reliable') !== '0';
        group.querySelectorAll('[data-tmpl-action]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                var action = a.getAttribute('data-tmpl-action');
                if (action === 'edit') { loadAndOpen(tg); }
                else if (action === 'create') { doCreate(tg); }
                else if (action === 'duplicate') { doDuplicate(tg); }
                else if (action === 'delete') { doDelete(tg, reliable); }
            });
        });
    });

    // switching the dropdown of the target that is currently open reloads the
    // editor ("Standard" closes it); the other targets' dropdowns don't touch it
    cfg.targets.forEach(function (tg) {
        var sel = getSelect(tg);
        if (!sel) { return; }
        sel.addEventListener('change', function () {
            if (active !== tg) { return; }
            if (resolve(tg).file === '') { closePanel(); } else { loadAndOpen(tg); }
        });
    });

    if (closeLink) {
        closeLink.addEventListener('click', function (e) {
            e.preventDefault();
            closePanel();
        });
    }

    if (cfg.autoOpen) {
        window.addEventListener('load', function () {
            var tg = byField(cfg.autoOpenField) || cfg.targets[0];
            if (tg && resolve(tg).file !== '') { loadAndOpen(tg); }
        });
    }
})();
JSEOF;

    echo '<script>' . LF
        . str_replace('__CONFIG__', json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), $js)
        . LF . '</script>' . LF;
}

/**
 * Write the template source edited in the inline editor back to its file.
 * Call from the matching *.readform.inc.php right after the template name
 * is read from $_POST. Re-reads $_POST[$post_field] itself (the type may
 * keep the name in a nested/serialized $content array). A no-op unless the
 * editor was open, the active target is this one, "Standard" isn't selected
 * and the dropdown still names the file that was loaded into the editor.
 *
 * @param string $dir            template directory below inc_cntpart/
 * @param string $post_field     $_POST name of the template dropdown
 * @param bool   $split          true for Type 60's "<cpt_key>/<file>" values
 * @param string $default_value  the dropdown's "Standard" value
 * @param array  $extra_targets  more targets sharing the editor, each:
 *                               ['dir','post_field','split','default_value']
 *
 * @return bool true if a file was written
 */
function cnt_template_editor_save($dir, $post_field = 'template', $split = false, $default_value = '', $extra_targets = array()) {
    if (empty($_SESSION['wcs_user_admin'])
        || empty($_POST['cnt_template_editor_open'])
        || !isset($_POST['cnt_template_editor_content'])) {
        return false;
    }

    $targets = array(array(
        'dir'           => (string) $dir,
        'post_field'    => (string) $post_field,
        'split'         => (bool) $split,
        'default_value' => (string) $default_value,
    ));
    foreach ((array) $extra_targets as $extra) {
        $targets[] = array(
            'dir'           => (string) ($extra['dir'] ?? ''),
            'post_field'    => (string) ($extra['post_field'] ?? ''),
            'split'         => !empty($extra['split']),
            'default_value' => (string) ($extra['default_value'] ?? ''),
        );
    }

    $target = null;
    if (count($targets) === 1) {
        $target = $targets[0];
    } else {
        $active = isset($_POST['cnt_template_active_field']) ? (string) $_POST['cnt_template_active_field'] : '';
        foreach ($targets as $candidate) {
            if ($candidate['post_field'] === $active) {
                $target = $candidate;
                break;
            }
        }
    }
    if ($target === null) {
        return false;
    }

    $value = isset($_POST[$target['post_field']]) ? (string) $_POST[$target['post_field']] : '';
    if ($value === '' || $value === $target['default_value']) {
        return false;
    }

    // the dropdown must still name the file that was loaded into the editor
    if (!isset($_POST['cnt_template_editor_file']) || (string) $_POST['cnt_template_editor_file'] !== $value) {
        return false;
    }

    if ($target['split']) {
        $parts    = cnt_tmpl_split_value($target['dir'], $value);
        $tmpl_dir = $parts['dir'];
        $file     = $parts['file'];
    } else {
        $tmpl_dir = $target['dir'];
        $file     = sanitize_template_name($value);
    }
    if ($file === '') {
        return false;
    }

    $base = cnt_tmpl_module_base($tmpl_dir) ?? (PHPWCMS_TEMPLATE . 'inc_cntpart/' . $tmpl_dir);
    $full = $base . '/' . $file;
    if (!path_is_within($full, $base) || !is_file($full)) {
        return false;
    }

    // browsers submit textareas with CRLF: keep the file's own line ending style
    $content = str_replace(array("\r\n", "\r"), "\n", (string) $_POST['cnt_template_editor_content']);
    $current = read_textfile($full);
    if (is_string($current) && strpos($current, "\r\n") !== false) {
        $content = str_replace("\n", "\r\n", $content);
    }
    if ($current === $content) {
        return false;
    }

    return write_textfile($full, $content);
}

function saveUploadedFile($file, $target, $exttype = '', $imgtype = '', $rename = 0, $maxsize = 0) {
    // imgtype can be all exif_imagetype supported by your PHP install
    // see http://www.php.net/exif_imagetype
    $file_status = [
        'status' => false,
        'error' => '',
        'name' => '',
        'tmp_name' => '',
        'size' => 0,
        'path' => '',
        'ext' => '',
        'rename' => '',
        'maxsize' => (int)$maxsize,
        'error_num' => 0,
        'type' => '',
    ];
    if (!isset($_FILES[$file]) || !is_uploaded_file($_FILES[$file]['tmp_name'])) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
            $max_post = ini_get('post_max_size');
            $file_status['error'] = !empty($GLOBALS['BL']['be_fprivup_err10']) ? sprintf($GLOBALS['BL']['be_fprivup_err10'], $max_post) : "The uploaded file or request exceeds the server limit (post_max_size: $max_post). Please upload a smaller file.";
            $file_status['error_num'] = 413;
        } else {
            $file_status['error'] = !empty($GLOBALS['BL']['be_fprivup_err1']) ? $GLOBALS['BL']['be_fprivup_err1'] : 'Upload not defined';
        }

        return $file_status;
    }
    [$file_status['name'], $file_status['ext'], $file_status['rename']] = upload_stored_name($_FILES[$file]['name']);
    $file_status['tmp_name'] = $_FILES[$file]['tmp_name'];
    $file_status['size'] = $_FILES[$file]['size'];
    $file_status['type'] = empty($_FILES[$file]['type']) || !is_mimetype_format($_FILES[$file]['type']) ? get_mimetype_by_extension($file_status['ext']) : $_FILES[$file]['type'];
    $file_status['path'] = $target;
    $file_status['maxsize'] = empty($file_status['maxsize']) ? $GLOBALS['phpwcms']['file_maxsize'] : $file_status['maxsize'];
    if ((int)$file_status['size'] > $file_status['maxsize']) {
        $file_status['error'] = 'File is too large';
        $file_status['error_num'] = 400;

        return $file_status;
    }
    if (empty($target)) {
        $file_status['error'] = 'Target directory not defined';
        $file_status['error_num'] = 412;

        return $file_status;
    }
    if ($_FILES[$file]['error']) {
        $file_status['error'] = $_FILES[$file]['error'];
        $file_status['error_num'] = 409;

        return $file_status;
    }
    if(is_string($GLOBALS['phpwcms']['allowed_upload_ext'])) {
        $GLOBALS['phpwcms']['allowed_upload_ext'] = convertStringToArray(strtolower($GLOBALS['phpwcms']['allowed_upload_ext']));
    }
    // The executable set is checked first and never consults configuration,
    // so adding such an extension to allowed_upload_ext does not enable it.
    if (
        in_array($file_status['ext'], form_upload_executable_extensions(), true)
        || empty($file_status['ext'])
        || !in_array($file_status['ext'], $GLOBALS['phpwcms']['allowed_upload_ext'], true)
    ) {
        $file_status['error'] = 'The file with extension *.' . $file_status['ext'] . ' is not allowed or invalid for uploading';
        $file_status['error_num'] = 415;
        @unlink($_FILES[$file]['tmp_name']);

        return $file_status;
    }
    if (!@_mkdir($target)) {
        $file_status['error'] = 'The target directory "' . $target . '" can not be found or generated';
        $file_status['error_num'] = 412;

        return $file_status;
    }
    if ($imgtype) {
        $imgtype = convertStringToArray(strtolower($imgtype));
        if (count($imgtype)) {
            $data = @getimagesize($_FILES[$file]['tmp_name']);
            $exif_imagetype = [
                1 => 'gif',
                2 => 'jpg',
                3 => 'png',
                4 => 'swf',
                5 => 'psd',
                6 => 'bmp',
                7 => 'tif',
                8 => 'tiff',
                9 => 'jpc',
                10 => 'jp2',
                11 => 'jpx',
                12 => 'jb2',
                13 => 'swc',
                14 => 'iff',
                15 => 'wbmp',
                16 => 'xbm',
                18 => 'webp',
                19 => 'avif'
            ];
            if (!$data && !$exttype) {
                $file_status['error'] = 'Format *.' . $file_status['ext'] . ' not supported (';
                $allowed = [];
                foreach ($imgtype as $value) {
                    if (($value = (int)$value) && isset($exif_imagetype[$value])) {
                        $allowed[] = '*.' . $exif_imagetype[$value];
                    }
                }
                $file_status['error'] .= implode(', ', $allowed) . ')';
                $file_status['error_num'] = 415;
                @unlink($_FILES[$file]['tmp_name']);

                return $file_status;
            }

            if ($data) {
                if (empty($exif_imagetype[$data[2]]) || !in_array($data[2], $imgtype, true)) {
                    $file_status['error'] = 'File type ';
                    $file_status['error'] .= empty($exif_imagetype[$data[2]]) ? $data[2] : $exif_imagetype[$data[2]];
                    $file_status['error'] .= ' is not supported for this upload (';
                    foreach ($imgtype as $imgt) {
                        $file_status['error'] .= empty($exif_imagetype[$imgt]) ? $imgt : $exif_imagetype[$imgt];
                        $file_status['error'] .= ', ';
                    }
                    $file_status['error'] = trim(trim($file_status['error']), ',');
                    $file_status['error'] .= ' only)';
                    $file_status['error_num'] = 415;
                    @unlink($_FILES[$file]['tmp_name']);

                    return $file_status;
                }
                $file_status['image'] = $data;
                $exttype = '';
            }
        }
    }
    if ($exttype) {
        $exttype = convertStringToArray(strtolower($exttype));
        if (!in_array($file_status['ext'], $exttype, true)) {
            $file_status['error'] = 'File type *.' . $file_status['ext'] . ' is not supported for this upload (*.' . implode(', *.', $exttype) . ' only)';
            $file_status['error_num'] = 415;
            @unlink($_FILES[$file]['tmp_name']);

            return $file_status;
        }
    }
    if (!is_writable($target)) {
        $file_status['error'] = 'Target directory <b>' . str_replace(PHPWCMS_ROOT, '', $target) . '</b> is not writable';
        $file_status['error_num'] = 412;
        @unlink($_FILES[$file]['tmp_name']);

        return $file_status;
    }
    $rename = convertStringToArray($rename);
    if (count($rename)) {
        $_temp_name = cut_ext($file_status['rename']);
        foreach ($rename as $value) {
            switch ($value) {
                case 1:
                    $_temp_name = str_replace([':', '/', "\\", ' '], ['-', '-', '-', '_'], phpwcms_remove_accents($_temp_name));
                    $_temp_name = preg_replace('/[^0-9a-z_\-\.]/i', '', $_temp_name);
                    break;
                case 2:
                    $_temp_name = time() . '_' . $_temp_name;
                    break;
                case 3:
                    $_temp_name = date('Ymd-His') . '_' . $_temp_name;
                    break;
                case 4:
                    $_temp_name = date('Ymd') . '_' . $_temp_name;
                    break;
                case 5:
                    $_temp_name = generic_string(6) . '_' . $_temp_name;
                    break;
                case 6:
                    $_temp_name = md5($_temp_name . '.' . $file_status['ext']);
                    break;
                case 7:
                    $_temp_name = shortHash($_temp_name . '.' . $file_status['ext']);
                    break;
            }
        }
        $file_status['rename'] = $_temp_name . '.' . $file_status['ext'];
    }
    @umask(0);
    if (!@move_uploaded_file($_FILES[$file]['tmp_name'], $target . $file_status['rename']) && !copy($_FILES[$file]['tmp_name'], $target . $file_status['rename'])) {
        $file_status['error'] = 'Saving uploaded file <b>' . html($file_status['name']) . '</b> to <b>' . html(str_replace(PHPWCMS_ROOT, '', $target . $file_status['rename'])) . '</b> failed';
        $file_status['error_num'] = 412;
        @unlink($_FILES[$file]['tmp_name']);

        return $file_status;
    }
    @chmod($target . $file_status['rename'], 0644);
    $file_status['status'] = true;

    return $file_status;
}

/**
 * Convert string to alphanumeric characters and dashes
 *
 * @param string $string
 * @param bool $remove_accents
 * @param string $replace_space
 * @param bool $allow_slashes
 * @return string
 */
function get_alnum_dashes($string, $remove_accents = false, $replace_space = '-', $allow_slashes = false) {
    if (!is_string($string) || $string === '') {
        return '';
    }

    $string = \voku\helper\UTF8::cleanup($string);
    $replace_chars = [' ', '?', ':', '&', '\\', ';', '#', '=', '+'];
    if (!$allow_slashes) {
        $replace_chars[] = '/';
    }
    $string = str_replace($replace_chars, $replace_space, $string);
    if ($remove_accents) {
        $string = phpwcms_remove_accents($string);
        $string = preg_replace('/[^a-z0-9\-_\.' . ($allow_slashes ? '\/' : '') . ']/i', '', (string)$string);
    } else {
        $string = preg_replace('/[^\p{L}\p{N}\-_\.' . ($allow_slashes ? '\/' : '') . ']/iu', '', (string)$string);
    }

    if ($allow_slashes) {
        $string = preg_replace('/\/+/', '/', (string)$string);
        $string = preg_replace('/[\-_]*\/+[\-_]*/', '/', (string)$string);
    }
    $string = preg_replace('/\-\-+/', $replace_space, (string)$string);
    $string = preg_replace('/__+/', '_', (string)$string);

    return trim((string)$string, '._/-' . $replace_space);
}

/**
 * Sanitize input against XSS attacks using voku/anti-xss
 *
 * @param string|array<mixed> $val
 * @return string|array<mixed>
 */
function xss_clean($val) {
    if (empty($val)) {
        return $val;
    }

    static $antiXss = null;
    if ($antiXss === null) {
        $antiXss = new \voku\helper\AntiXSS();
    }

    return $antiXss->xss_clean($val);
}

/**
 * Sanitize untrusted HTML against an allowlist using HTMLPurifier.
 *
 * Use this for markup that has to be kept as markup (imported feeds,
 * included external pages, teasers). Event handlers, script-capable
 * elements and unsafe URL schemes are removed.
 *
 * Pass $id_prefix for markup that is inserted into a full page (imported
 * feeds, included external pages): their IDs are prefixed so they cannot
 * override the layout's own IDs and CSS.
 *
 * @param mixed  $html
 * @param string $id_prefix Prefix for every ID in the sanitized markup
 * @return string
 */
function phpwcms_purify_html($html, $id_prefix = '') {
    $html = (string)$html;
    if ($html === '') {
        return '';
    }

    static $purifiers = [];
    $id_prefix = (string)$id_prefix;
    if (!isset($purifiers[$id_prefix])) {
        $config = \HTMLPurifier_Config::createDefault();
        // included pages and imported feeds rely on in-page anchors and
        // new-tab links; keep IDs free of names that scripts resolve globally
        $config->set('Attr.EnableID', true);
        // case-insensitive: IDBlacklist itself matches names exactly
        $config->set('Attr.IDBlacklistRegexp', '/^(?:alert|all|cookie|defaultstatus|document|event|forms|frames|history|location|name|origin|parent|self|status|top|window)$/i');
        $config->set('Attr.AllowedFrameTargets', ['_blank', '_self', '_parent', '_top']);
        if ($id_prefix !== '') {
            $config->set('Attr.IDPrefix', $id_prefix);
        }
        $cache_dir = PHPWCMS_ROOT . '/content/tmp/htmlpurifier';
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }
        if (is_dir($cache_dir) && is_writable($cache_dir)) {
            if (!is_file($cache_dir . '/index.html')) {
                @file_put_contents($cache_dir . '/index.html', '');
            }
            if (!is_file($cache_dir . '/.htaccess')) {
                @file_put_contents($cache_dir . '/.htaccess', "Require all denied\n");
            }
            $config->set('Cache.SerializerPath', $cache_dir);
        } else {
            $config->set('Cache.DefinitionImpl', null);
        }
        $purifiers[$id_prefix] = new \HTMLPurifier($config);
    }

    $html = $purifiers[$id_prefix]->purify($html);

    if ($id_prefix !== '') {
        // IDPrefix renames ids but not the fragment links pointing at them
        $html = preg_replace_callback(
            '/href=(["\'])#([^"\']+)\1/i',
            static function (array $match) use ($id_prefix): string {
                return 'href=' . $match[1] . '#' . $id_prefix . $match[2] . $match[1];
            },
            $html
        );
    }

    return $html;
}

function sanitize_multiple_emails($string) {
    $string = preg_replace('/[\s,]+/', ';', $string);
    $string = convertStringToArray($string, ';');

    return implode(';', $string);
}

function checkLogin($mode = 'REDIRECT') {
    $sql = 'UPDATE ' . DB_PREPEND . 'userlog SET logged_in=0, logged_change=' . _dbEscape(time()) . ' ';
    $sql .= 'WHERE logged_in=1 AND (' . time() . '-logged_change) > ' . (int)$GLOBALS['phpwcms']['max_time'];
    _dbQuery($sql, 'UPDATE');
    checkLoginCount();
    if (empty($_SESSION['wcs_user']) || empty($_SESSION['PHPWCMS_BROWSER_HASH']) || $_SESSION['PHPWCMS_BROWSER_HASH'] !== $GLOBALS['phpwcms']['USER_AGENT']['hash']) {
        $_SESSION = [];
        @session_destroy();
        if (!empty($_SERVER['QUERY_STRING'])) {
            $ref_url = '?ref=' . rawurlencode(PHPWCMS_URL . 'phpwcms.php?' . $_SERVER['QUERY_STRING']);
        } else {
            $ref_url = '';
        }
        if ($mode === 'REDIRECT') {
            // check again if user was logged in and this is a valid redirect request
            $sql = 'SELECT COUNT(*)  FROM ' . DB_PREPEND . 'userlog WHERE ';
            $sql .= 'logged_ip=' . _dbEscape(PHPWCMS_GDPR_MODE ? getAnonymizedIp() : getRemoteIP()) . ' AND ';
            $sql .= '( ' . time() . ' - logged_change ) < 3600';
            $ref_url = _dbCount($sql) > 0 ? get_login_file() . $ref_url : '';
            headerRedirect(PHPWCMS_URL . $ref_url, 401);
        } else {
            return false;
        }
    }

    return true;
}

function logout_user($reason = '', $type = '') {
    $sql = 'UPDATE ' . DB_PREPEND . 'userlog SET logged_change=' . _dbEscape(time()) . ', logged_in=0 ';
    $sql .= 'WHERE logged_user=' . _dbEscape($_SESSION['wcs_user']) . ' AND logged_in=1';
    _dbQuery($sql, 'UPDATE');
    $_SESSION = [];
    @session_destroy();
    $login_url = PHPWCMS_URL . get_login_file();
    $get_parameter = [];
    if ($reason) {
        $get_parameter[] = 'reason=' . rawurlencode($reason);
    }
    if ($type) {
        $get_parameter[] = 'type=' . rawurlencode($type);
    }
    if (count($get_parameter)) {
        $login_url .= '?' . implode('&', $get_parameter);
    }
    headerRedirect($login_url, 401);
}

/**
 * Convert 2 to x line breaks of plain text into correct <p> and <br>
 */
function plaintext_htmlencode($text = '', $encode_function = 'html_specialchars', $render_bbcode = true) {
    $text = trim($text);
    if ($text) {
        $text = '[p]' . preg_replace('/\s{0,}\n\s{0,}\n\s{0,}/s', '[/p][p]', $text) . '[/p]';
        $text = preg_replace('/\s{0,}\n\s{0,}/s', '[br]', $text);
        $text = $encode_function($text);
        $text = str_replace(['[/p][p]', '[p]', '[/p]', '[br]'], ["</p>\n<p>", '<p>', '</p>', "<br />\n"], $text);
        if ($render_bbcode) {
            return render_bbcode_basics($text);
        }
    }

    return $text;
}

/**
 * Convert line break to <br>
 */
function br_htmlencode($text = '', $encode_function = 'html_specialchars') {
    if ($text) {
        $text = $encode_function($text);
        $text = nl2br($text);
    }

    return $text;
}

/**
 * Render simple BBCode
 **/
function render_bbcode_basics($text = '', $mode = 'basic') {
    if ($text === '') {
        return $text;
    }
    $text = render_bbcode_url($text);
    if ($mode === 'basic') {
        $search = [
            '[i]',
            '[/i]',
            '[u]',
            '[/u]',
            '[s]',
            '[/s]',
            '[b]',
            '[/b]',
            '[em]',
            '[/em]',
            '[br]',
            '[p]',
            '[/p]',
            '[strong]',
            '[/strong]',
            '[nowrap]',
            '[/nowrap]',
        ];
        $replace = [
            '<i>',
            '</i>',
            '<u>',
            '</u>',
            '<s>',
            '</s>',
            '<b>',
            '</b>',
            '<em>',
            '</em>',
            '<br />',
            '<p>',
            '</p>',
            '<strong>',
            '</strong>',
            '<span class="text-nowrap">',
            '</span>',
        ];

        return str_replace($search, $replace, $text);
    }
    $search = [];
    $replace = [];
    $search[0] = '/\[i\](.*?)\[\/i\]/is';
    $replace[0] = '<i>$1</i>';
    $search[1] = '/\[u\](.*?)\[\/u\]/is';
    $replace[1] = '<u>$1</u>';
    $search[2] = '/\[s\](.*?)\[\/s\]/is';
    $replace[2] = '<del>$1</del>';
    $search[3] = '/\[b\](.*?)\[\/b\]/is';
    $replace[3] = '<b>$1</b>';
    $search[4] = '/\[br\]/i';
    $replace[4] = '<br />';
    $search[5] = '/\[em\](.*?)\[\/em\]/is';
    $replace[5] = '<em>$1</em>';
    $search[6] = '/\[code\](.*?)\[\/code\]/is';
    $replace[6] = '<code>$1</code>';
    $search[7] = '/\[cite\](.*?)\[\/cite\]/is';
    $replace[7] = '<cite>$1</cite>';
    $search[8] = '/\[li\](.*?)\[\/li\]/is';
    $replace[8] = '<li>$1</li>';
    $search[9] = '/\[dt\](.*?)\[\/dt\]/is';
    $replace[9] = '<dt>$1</dt>';
    $search[10] = '/\[dd\](.*?)\[\/dd\]/is';
    $replace[10] = '<dd>$1</dd>';
    $search[11] = '/\[ul\](.*?)\[\/ul\]/is';
    $replace[11] = '<ul>$1</ul>';
    $search[12] = '/\[ol\](.*?)\[\/ol\]/is';
    $replace[12] = '<ol>$1</ol>';
    $search[13] = '/\[dl\](.*?)\[\/dl\]/is';
    $replace[13] = '<dl>$1</dl>';
    $search[14] = '/\[h1\](.*?)\[\/h1\]/is';
    $replace[14] = '<h1>$1</h1>';
    $search[15] = '/\[h2\](.*?)\[\/h2\]/is';
    $replace[15] = '<h2>$1</h2>';
    $search[16] = '/\[h3\](.*?)\[\/h3\]/is';
    $replace[16] = '<h3>$1</h3>';
    $search[17] = '/\[h4\](.*?)\[\/h4\]/is';
    $replace[17] = '<h4>$1</h4>';
    $search[18] = '/\[h5\](.*?)\[\/h5\]/is';
    $replace[18] = '<h5>$1</h5>';
    $search[19] = '/\[h6\](.*?)\[\/h6\]/is';
    $replace[19] = '<h6>$1</h6>';
    $search[20] = '/\[p\](.*?)\[\/p\]/is';
    $replace[20] = '<p>$1</p>';
    $search[21] = '/\[strong\](.*?)\[\/strong\]/is';
    $replace[21] = '<strong>$1</strong>';
    $search[22] = '/\[nowrap\](.*?)\[\/nowrap\]/is';
    $replace[22] = '<span class="text-nowrap">$1</span>';
    $search[23] = '/\[blockquote\](.*?)\[\/blockquote\]/is';
    $replace[23] = '<blockquote>$1</blockquote>';

    return preg_replace($search, $replace, $text);
}

function render_bbcode_url($text) {
    if ($text === '') {
        return $text;
    }
    $text = preg_replace_callback(['/\[url=([^ ]+)(.*?)\](.*?)\[\/url\]/', '/\[a=([^ ]+)(.*?)\](.*?)\[\/a\]/'], 'get_bbcode_ahref', $text);
    // Fallback for URL parameter having =[http://
    if (str_contains($text, '=[')) {
        $text = str_replace(['=[[', '=['], ['=####[#[####', '=####[####'], $text);
        $text = preg_replace_callback('/\[(http|https|ftp):\/\/([^ ]+)(.*?)\]/', 'get_link_ahref', $text);
        $text = str_replace(['=####[#[####', '=####[####'], ['=[[', '=['], $text);
    } else {
        $text = preg_replace_callback('/\[(http|https|ftp):\/\/([^ ]+)(.*?)\]/', 'get_link_ahref', $text);
    }

    return $text;
}

function get_bbcode_ahref($match) {
    $href = empty($match[1]) ? '#' : html($match[1]);
    $target = trim($match[2]) == '' ? '' : ' target="' . html(trim($match[2])) . '"';
    $text = empty($match[3]) ? $href : $match[3];

    return '<a href="' . $href . '"' . $target . '>' . $text . '</a>';
}

function get_link_ahref($match) {
    $href = empty($match[2]) ? '#' : html($match[2]);
    $text = empty($match[3]) ? $href : trim($match[3]);

    return '<a href="' . $match[1] . '://' . $href . '" target="_blank">' . $text . '</a>';
}

function strip_bbcode($text) {
    $text = str_replace(['[br]', '[BR]'], ' ', $text);
    $text = preg_replace('|[[\/\!]*?[^\[\]]*?]|si', '', $text);

    return preg_replace('/\s\s+/', ' ', $text);
}

/**
 * Convert short file size (100M) to bytes
 */
function getBytes($size) {
    if (is_numeric($size)) {
        return $size;
    }

    if ($size && preg_match('/^([\d.,]+)\s*([A-Za-z]*)$/', trim($size), $match)) {
        $_unit = [
            '' => 1,
            'B' => 1,
            'K' => 1024,
            'M' => 1048576,
            'G' => 1073741824,
            'T' => 1099511627776,
            'KB' => 1024,
            'MB' => 1048576,
            'GB' => 1073741824,
            'TB' => 1099511627776,
            'BYTE' => 1,
            'KILOBYTE' => 1024,
            'MEGABYTE' => 1048576,
            'GIGABYTE' => 1073741824,
            'TERABYTE' => 1099511627776,
        ];
        $unit = strtoupper($match[2]);
        if (isset($_unit[$unit])) {
            return ceil((float) $match[1] * $_unit[$unit]);
        }
    }

    return $size == false ? 0 : (float)$size;
}

/**
 * Try to calculate the memory necessary to
 * handle the image in RAM to avoid
 * errors based on memory limit.
 */
function getRealImageSize($imginfo) {
    if (empty($imginfo) || !is_array($imginfo)) {
        return 0;
    }
    $size = 0;
    // check image width and height
    if (!empty($imginfo[0]) && !empty($imginfo[1])) {
        $size = $imginfo[0] * $imginfo[1];
    }
    // handle possible alpha channel for PNG and TIF
    $alpha = isset($imginfo[2]) && ($imginfo[2] == 3 || $imginfo[2] == 7 || $imginfo[2] == 6) ? 1 : 0;
    if ($size && !empty($imginfo['channels'])) {
        // channel - in general this is 3 (RGB) or 4 (CMYK)
        $size = $size * ($imginfo['channels'] + $alpha);
    } elseif ($size && !empty($imginfo['bits'])) {
        // bits - general value is 8Bit, but can be higher too
        $size = $size * (log($imginfo['bits'], 2) + $alpha);
    } elseif ($size) {
        // use a default of 4 like for CMYK
        // should meet general usage
        $size = $size * (4 + $alpha);
    }

    return $size;
}

function is_intval($str, $signed = true) {
    $reg_expr = $signed ? '/^[\-+]?[0-9]+$/' : '/^[0-9]+$/';

    return (bool)preg_match($reg_expr, $str);
}

function attribute_name_clean($name = '') {
    $name = trim(phpwcms_remove_accents($name));
    $name = str_replace([' ', '/', '\\', '#', '+', ':', '.'], ['_', '-', '-', '_', '-', '-', '-'], $name);
    $name = preg_replace('/[^a-zA-Z0-9\-_]/', '', $name);

    return preg_replace('/^\d+/', '', $name);
}

/**
 * Boolean conversion with handling of common boolean word values
 * (FALSE/NO/N/OFF, TRUE/YES/Y/ON) for string input.
 *
 * Bool, null and 0 are returned directly. Strict mode only accepts
 * the known true word list for strings; everything else falls back
 * to PHP truthiness.
 *
 * @param mixed $BOOL Value to convert to bool
 * @param bool $STRICT Restrict string true detection to the known true word list
 * @return bool
 */
function phpwcms_boolval($BOOL, $STRICT = false) {
    if (is_bool($BOOL)) {
        return $BOOL;
    }
    if ($BOOL === null) {
        return false;
    }
    if ($BOOL === 0) {
        return false;
    }
    if (is_string($BOOL)) {
        $BOOL = strtoupper($BOOL);
        if (in_array($BOOL, ['FALSE', 'NO', 'N', 'OFF', '0'], true)) {
            return false;
        }
        if ($STRICT && in_array($BOOL, ['TRUE', 'YES', 'Y', 'ON', '1'], true)) {
            return true;
        }
    }

    // let PHP decide
    return (bool)$BOOL;
}

/**
 * Sanitize a text for nice URL/alias or slug
 *
 * @param string $text
 * @param bool|int|null $allow_slash
 * @return string
 */
function uri_sanitize($text, $allow_slash = PHPWCMS_ALIAS_WSLASH) {
    if (!is_string($text) || $text === '') {
        return '';
    }

    $allow_slash = (bool)$allow_slash;
    if (str_contains($text, '%')) {
        $text = \voku\helper\UTF8::rawurldecode($text);
    }
    if (str_contains($text, '&')) {
        $text = \voku\helper\UTF8::html_entity_decode($text);
    }
    $text = phpwcms_strip_tags($text);
    $text = \voku\helper\UTF8::cleanup($text);
    $text = str_replace(['[br]', '__', '[b]', '[/b]', '[i]', '[/i]'], ' ', $text); // cleanup special bbcode and __
    if (!$allow_slash) {
        $text = str_replace('/', '-', $text);
    }
    $text = get_alnum_dashes($text, !PHPWCMS_ALIAS_UTF8, '-', $allow_slash);
    $text = trim($text);
    if ($text !== '') {
        if ($allow_slash) {
            $text = preg_replace('/\/+/', '/', $text);
            $text = preg_replace('/[\-_]*\/+[\-_]*/', '/', $text);
        }
        $text = preg_replace('/\-\-+/', '-', (string)$text);
        $text = preg_replace('/__+/', '_', (string)$text);
        $text = trim((string)$text, $allow_slash ? '-_./' : '-_.');
    }

    return $text;
}

function phpwcms_strtotime($date, $date_format = null, $empty_return = false) {
    $strtotime = is_null($date) ? false : strtotime($date);
    if ($strtotime < 0 || $strtotime === false) {
        return $empty_return;
    }

    return is_string($date_format) ? date($date_format, $strtotime) : $strtotime;
}

function dec_num_count($value) {
    if ((int)$value == $value) {
        return 0;
    }

    if (!is_numeric($value)) {
        return false;
    }

    return strlen($value) - strrpos($value, '.') - 1;
}

function convert_rel2abs($text, $base) {
    if (empty($base)) {
        return $text;
    }
    // Base URL needs trailing /
    if (!str_ends_with($base, '/')) {
        $base .= '/';
    }
    // Fix a href - skip absolute URLs, other protocols, placeholders, anchors and empty hrefs
    $pattern = "/<a([^>]*) href=\"(?!(?:https?|ftp|mailto|tel|fax):|###DELETE_LINK###|###SITE_URL###|\"|#)([^\"]*)\"/";
    $replace = "<a\${1} href=\"" . $base . "\${2}\"";
    $text = preg_replace($pattern, $replace, $text);
    // Fix img src
    $pattern = "/<img([^>]*) src=\"(?!(?:https?|ftp):|\")([^\"]*)\"/";
    $replace = "<img\${1} src=\"" . $base . "\${2}\"";

    return preg_replace($pattern, $replace, $text);
}

/**
 * Render the relative download URL
 *
 * @param string $hash
 * @param string $filename
 * @param bool $countonly
 * @param bool $htmlencode
 * @param bool|null $inline
 *
 * @return string
 */
function rel_download($hash = '', $filename = '', $countonly = false, $htmlencode = true, $inline = null) {
    $href = '';
    $get = [];
    if (PHPWCMS_REWRITE) {
        $href .= 'dl/' . $hash . '/' . rawurlencode($filename);
    } else {
        $href .= 'download.php';
        $get[] = 'f=' . $hash;
    }
    if ($countonly) {
        $get[] = 'countonly=1';
    }
    if ($inline || ($inline === null && !empty($GLOBALS['phpwcms']['inline_download']))) {
        $get[] = 'target=1';
    }
    if (count($get)) {
        $href .= '?' . implode($htmlencode ? '&amp;' : '&', $get);
    }

    return $href;
}

/**
 * Resolve ISO language code to standardized OpenGraph / BCP47 locale
 *
 * @param string $lang_iso ISO language tag (e.g. 'en', 'de', 'de-AT', 'zh-cn')
 * @return string Standardized locale (e.g. 'en_US', 'de_AT', 'zh_CN')
 */
function get_locale_canonical($lang_iso = '') {
    $lang_iso = strtolower(trim((string)$lang_iso));

    if($lang_iso === '') {
        $lang_iso = !empty($GLOBALS['phpwcms']['DOCTYPE_LANG'])
            ? strtolower($GLOBALS['phpwcms']['DOCTYPE_LANG'])
            : (!empty($GLOBALS['phpwcms']['default_lang']) ? strtolower($GLOBALS['phpwcms']['default_lang']) : 'en');
    }

    $locale_map = [
        'ar'    => 'ar_AR',
        'bg'    => 'bg_BG',
        'bn'    => 'bn_IN',
        'bs'    => 'bs_BA',
        'ca'    => 'ca_ES',
        'cs'    => 'cs_CZ',
        'da'    => 'da_DK',
        'de'    => 'de_DE',
        'de-de' => 'de_DE',
        'de-at' => 'de_AT',
        'de-ch' => 'de_CH',
        'el'    => 'el_GR',
        'en'    => 'en_US',
        'en-gb' => 'en_GB',
        'en-us' => 'en_US',
        'es'    => 'es_ES',
        'et'    => 'et_EE',
        'eu'    => 'eu_ES',
        'fi'    => 'fi_FI',
        'fr'    => 'fr_FR',
        'fr-fr' => 'fr_FR',
        'gl'    => 'gl_ES',
        'gr'    => 'el_GR',
        'he'    => 'he_IL',
        'hi'    => 'hi_IN',
        'hr'    => 'hr_HR',
        'hu'    => 'hu_HU',
        'id'    => 'id_ID',
        'is'    => 'is_IS',
        'it'    => 'it_IT',
        'ja'    => 'ja_JP',
        'ko'    => 'ko_KR',
        'lt'    => 'lt_LT',
        'lv'    => 'lv_LV',
        'mk'    => 'mk_MK',
        'nb'    => 'nb_NO',
        'nl'    => 'nl_NL',
        'nn'    => 'nn_NO',
        'no'    => 'nb_NO',
        'pa'    => 'pa_IN',
        'pl'    => 'pl_PL',
        'pt'    => 'pt_PT',
        'pt-br' => 'pt_BR',
        'ro'    => 'ro_RO',
        'ru'    => 'ru_RU',
        'sk'    => 'sk_SK',
        'sl'    => 'sl_SI',
        'sq'    => 'sq_AL',
        'sr'    => 'sr_RS',
        'sv'    => 'sv_SE',
        'ta'    => 'ta_IN',
        'th'    => 'th_TH',
        'tr'    => 'tr_TR',
        'ua'    => 'uk_UA',
        'uk'    => 'uk_UA',
        'ur'    => 'ur_PK',
        'vi'    => 'vi_VN',
        'zh'    => 'zh_CN',
        'zh-cn' => 'zh_CN',
        'zh-tw' => 'zh_TW',
        'zh-hk' => 'zh_HK',
    ];

    if(isset($locale_map[$lang_iso])) {
        return $locale_map[$lang_iso];
    }

    if(class_exists(\Locale::class, false) || class_exists('Locale')) {
        $canonical = \Locale::canonicalize(str_replace('_', '-', $lang_iso));
        if(!empty($canonical)) {
            return $canonical;
        }
    }

    return (strlen($lang_iso) === 2) ? $lang_iso . '_' . strtoupper($lang_iso) : str_replace('-', '_', $lang_iso);
}

/**
 * Return the site index page settings (category ID 0).
 *
 * The index page is stored as a regular row with acat_id=0 in the
 * articlecat table. include/config/conf.indexpage.inc.php is kept as
 * fallback for installs not migrated yet and as readable mirror written
 * on every backend save.
 *
 * @return array
 */
function get_indexpage_data() {

    static $indexpage_data = null;

    if ($indexpage_data !== null) {
        return $indexpage_data;
    }

    $indexpage_data = isset($GLOBALS['indexpage']) && is_array($GLOBALS['indexpage'])
        ? $GLOBALS['indexpage']
        : array();

    $row = _dbQuery('SELECT * FROM ' . DB_PREPEND . 'articlecat WHERE acat_id=0 LIMIT 1');

    if (isset($row[0]['acat_id'])) {

        $row = $row[0];

        $fields = array(
            'acat_name', 'acat_title', 'acat_info', 'acat_alias', 'acat_aktiv', 'acat_template',
            'acat_hidden', 'acat_ssl', 'acat_regonly', 'acat_topcount', 'acat_maxlist', 'acat_redirect',
            'acat_order', 'acat_nosearch', 'acat_nositemap', 'acat_permit', 'acat_cntpart',
            'acat_pagetitle', 'acat_paginate', 'acat_overwrite', 'acat_archive', 'acat_class',
            'acat_keywords', 'acat_cpdefault', 'acat_disable301', 'acat_opengraph', 'acat_canonical',
            'acat_breadcrumb', 'acat_onepage'
        );

        foreach ($fields as $field) {
            if (array_key_exists($field, $row)) {
                $indexpage_data[$field] = $row[$field];
            }
        }

        // the database column is named acat_cache
        $indexpage_data['acat_timeout'] = $row['acat_cache'];
    }

    return $indexpage_data;
}

/**
 * Check that the index page row (articlecat.acat_id=0) exists.
 *
 * @return bool
 */
function indexpage_row_exists() {

    try {
        $row = _dbQuery('SELECT acat_id FROM ' . DB_PREPEND . 'articlecat WHERE acat_id=0 LIMIT 1');
    } catch (Throwable $e) {
        return false;
    }

    return isset($row[0]['acat_id']);
}

/**
 * Store the index page row (articlecat.acat_id=0).
 *
 * MySQL rewrites an explicit 0 on an AUTO_INCREMENT column into a new
 * AUTO_INCREMENT value unless NO_AUTO_VALUE_ON_ZERO is active for that
 * statement, and it does so silently. The mode is enabled here for the
 * write and restored afterwards. The insert alone can "succeed" while
 * writing under a different ID, so the row is re-read before returning.
 *
 * Callers pass raw values; escaping happens here. Array values have to be
 * joined before (acat_permit, acat_cntpart). `acat_id` is ignored.
 *
 * @param array $values Column => raw value
 * @return bool
 */
function set_indexpage_data(array $values) {

    $escaped = array();
    $update  = array();

    foreach ($values as $column => $value) {
        if ($column === 'acat_id' || !preg_match('/^[a-z0-9_]+$/i', $column)) {
            continue;
        }
        if (!is_scalar($value) && $value !== null) {
            return false;
        }
        $escaped[$column] = _dbEscape($value);
        $update[] = '`' . $column . '`=' . $escaped[$column];
    }

    if (empty($escaped)) {
        return false;
    }

    $sql  = 'INSERT INTO ' . DB_PREPEND . 'articlecat (`acat_id`, `' . implode('`, `', array_keys($escaped)) . '`) ';
    $sql .= 'VALUES (0, ' . implode(', ', $escaped) . ') ';
    $sql .= 'ON DUPLICATE KEY UPDATE ' . implode(', ', $update);

    $sql_mode    = '';
    $mode_set    = false;
    $result      = false;

    try {
        $row      = _dbQuery('SELECT @@SESSION.sql_mode AS sql_mode');
        $sql_mode = $row[0]['sql_mode'] ?? '';

        // comma-fenced check: an empty sql_mode must not produce a leading
        // comma and an already active mode must not be appended twice
        if ($sql_mode === '') {
            $sql_mode_extended = 'NO_AUTO_VALUE_ON_ZERO';
        } elseif (str_contains(',' . $sql_mode . ',', ',NO_AUTO_VALUE_ON_ZERO,')) {
            $sql_mode_extended = $sql_mode;
        } else {
            $sql_mode_extended = $sql_mode . ',NO_AUTO_VALUE_ON_ZERO';
        }

        if (!_dbQuery('SET SESSION sql_mode=' . _dbEscape($sql_mode_extended), 'SET')) {
            return false;
        }
        $mode_set = true;

        $result = _dbQuery($sql, 'ON_DUPLICATE');
    } catch (Throwable $e) {
        $result = false;
    } finally {
        // mysqli throws on SQL errors since PHP 8.1, the mode must be restored
        // even then, otherwise it leaks into the next request on db_pers
        if ($mode_set) {
            try {
                _dbQuery('SET SESSION sql_mode=' . _dbEscape($sql_mode), 'SET');
            } catch (Throwable $e) {
                // connection is gone, nothing left to restore
            }
        }
    }

    if (!is_array($result)) {
        return false;
    }

    if (indexpage_row_exists()) {
        return true;
    }

    // MySQL rewrote the explicit 0 to a new AUTO_INCREMENT value: drop the
    // category row it created instead of leaving an orphan behind
    $insert_id = (int)($result['INSERT_ID'] ?? 0);
    if ($insert_id > 0) {
        try {
            _dbQuery('DELETE FROM ' . DB_PREPEND . 'articlecat WHERE acat_id=' . $insert_id, 'DELETE');
        } catch (Throwable $e) {
            // cleanup only, the caller still reports the failed write
        }
    }

    return false;
}


// ----------------------------------------------------------------
// CSS/JS-Dateieditor (Backend: Design -> CSS/JS-Dateien).
// Zwei Wurzeln: 'inc_css' (template/inc_css, fest) und 'custom'
// (ein vom Admin frei waehlbarer Unterordner von template/, siehe
// include/config/conf.cssjs_editor.inc.php). Ausschliesslich fuer
// Admins ($_SESSION['wcs_user_admin']) - der Aufrufer (ajax_cssjs.php)
// prueft das vor jedem Aufruf dieser Funktionen.
// ----------------------------------------------------------------

/**
 * Dateiendungen, die im Editor geoeffnet/gespeichert/neu angelegt werden
 * duerfen. Bewusst ohne alles mit PHP-Bezug (php, inc.php, phtml, phar, ...)
 * - diese Dateien duerfen im Stammordner liegen (volle Sichtbarkeit im
 * Baum), sind hier aber nie editierbar.
 *
 * @return string[]
 */
function cssjs_editor_allowed_ext($root = null) {
    // Die Wurzel 'settings' (template/inc_settings/template_default) ist fest
    // verdrahtet auf genau diesen einen Ordner begrenzt, nirgendwo frei
    // waehlbar, kein Upload - deshalb dort ausschliesslich PHP.
    if ($root === 'settings') {
        return array('php');
    }
    // 'inc_script' (template/inc_script, inkl. frontend_init/frontend_render)
    // enthaelt sowohl PHP-Hooks als auch z. B. felogin-HTML-Vorlagen -
    // deshalb zusaetzlich zur normalen Liste auch PHP erlauben.
    if ($root === 'inc_script') {
        return array('css', 'js', 'html', 'htm', 'tmpl', 'svg', 'json', 'txt', 'md', 'php');
    }
    return array('css', 'js', 'html', 'htm', 'tmpl', 'svg', 'json', 'txt', 'md');
}

/**
 * Dateiendungen, die per Upload in den Stammordner gelegt werden duerfen -
 * bewusst eine engere Liste als cssjs_editor_allowed_ext($root).
 *
 * @return string[]
 */
function cssjs_editor_upload_ext() {
    return array('css', 'js');
}

/**
 * Aktuell konfigurierter Name des eigenen Stammordners (Wurzel 'custom'),
 * relativ zu PHPWCMS_TEMPLATE. '' = noch nicht konfiguriert.
 *
 * @return string
 */
function cssjs_editor_get_root() {
    // null statt '' vorbelegen: so bleibt fuer die statische Analyse erkennbar,
    // dass der include() den Wert ueberschreiben kann (dist-Vorlage liefert '',
    // die installationseigene Datei - falls vorhanden - einen echten Ordnernamen).
    $cssjs_editor_root = null;
    include phpwcms_user_config_path('conf.cssjs_editor.inc.php');
    return is_string($cssjs_editor_root) ? trim($cssjs_editor_root) : '';
}

/**
 * Speichert den gewaehlten Stammordner (Wurzel 'custom') dauerhaft in
 * include/config/conf.cssjs_editor.inc.php. $folder muss ein einzelnes,
 * sauberes Verzeichnis-Segment sein (kein Pfad, kein '..', keine
 * Schraegstriche) und als direkter Unterordner von PHPWCMS_TEMPLATE
 * existieren.
 *
 * @param string $folder
 *
 * @return bool
 */
function cssjs_editor_set_root($folder) {
    $folder = sanitize_template_name((string) $folder);

    // Leerer Wert = Nutzer waehlt den eigenen Ordner bewusst wieder ab;
    // das ist kein Fehlerfall, sondern setzt die Konfiguration zurueck.
    if ($folder !== '') {
        $base = rtrim(PHPWCMS_TEMPLATE, '/') . '/' . $folder;
        if (!path_is_within($base, rtrim(PHPWCMS_TEMPLATE, '/')) || !is_dir($base)) {
            return false;
        }
    }

    $target  = PHPWCMS_ROOT . '/include/config/conf.cssjs_editor.inc.php';
    $content = "<?php\n"
        . "// Stammordner fuer den CSS/JS-Dateieditor - siehe dist.conf.cssjs_editor.inc.php\n"
        . '$cssjs_editor_root = ' . var_export($folder, true) . ";\n";

    return file_put_contents($target, $content) !== false;
}

/**
 * Loest eine Wurzel ('inc_css', 'custom', 'settings' oder 'inc_script') auf den tatsaechlichen,
 * absoluten Basis-Pfad auf (ohne abschliessenden Schraegstrich). null,
 * wenn die Wurzel unbekannt, nicht konfiguriert oder das Verzeichnis
 * (noch) nicht vorhanden ist.
 *
 * @param string $root 'inc_css', 'custom', 'settings' oder 'inc_script'
 *
 * @return string|null
 */
function cssjs_editor_resolve_base($root) {
    $tmpl_root = rtrim(PHPWCMS_TEMPLATE, '/');

    if ($root === 'inc_css') {
        $base = $tmpl_root . '/inc_css';
    } elseif ($root === 'custom') {
        $folder = cssjs_editor_get_root();
        if ($folder === '') {
            return null;
        }
        $base = $tmpl_root . '/' . $folder;
    } elseif ($root === 'settings') {
        // Fest verdrahtet, bewusst nicht konfigurierbar: genau der Ordner, aus
        // dem admin.templates.tmpl.php auch die "Einstellungen"-Dropdown-Liste
        // (ueberschreibt conf.template_default.inc.php) befuellt.
        $base = $tmpl_root . '/inc_settings/template_default';
    } elseif ($root === 'inc_script') {
        // Fest verdrahtet: enthaelt u.a. frontend_init/ und frontend_render/,
        // deren *.php-Dateien das Frontend automatisch einbindet/mergt
        // (siehe content.func.inc.php) - Unterordner "disabled" werden davon
        // NICHT erfasst (get_tmpl_files() scannt nicht rekursiv).
        $base = $tmpl_root . '/inc_script';
    } else {
        return null;
    }

    if (!path_is_within($base, $tmpl_root)) {
        return null;
    }

    return is_dir($base) ? $base : null;
}

/**
 * Validiert/normalisiert einen relativen Pfad innerhalb einer Wurzel.
 * Jedes Pfadsegment laeuft einzeln durch sanitize_template_name() - damit
 * sind '..', Schraegstriche im Namen selbst und Nullbytes ausgeschlossen.
 *
 * @param string $relpath
 *
 * @return string|false '' fuer die Wurzel selbst, sonst "a/b/c" - oder
 *                       false, wenn ungueltig
 */
function cssjs_editor_sanitize_relpath($relpath) {
    $relpath = trim(str_replace('\\', '/', (string) $relpath), '/');
    if ($relpath === '') {
        return '';
    }

    $clean = array();
    foreach (explode('/', $relpath) as $segment) {
        $segment = sanitize_template_name($segment);
        if ($segment === '') {
            return false;
        }
        $clean[] = $segment;
    }

    return implode('/', $clean);
}

/**
 * Absoluter Pfad zu $relpath innerhalb der Wurzel $root - oder null, wenn
 * Wurzel/Pfad ungueltig sind oder das Ergebnis die Wurzel verlassen wuerde.
 *
 * @param string $root
 * @param string $relpath
 *
 * @return string|null
 */
function cssjs_editor_full_path($root, $relpath) {
    $base = cssjs_editor_resolve_base($root);
    if ($base === null) {
        return null;
    }

    $clean = cssjs_editor_sanitize_relpath($relpath);
    if ($clean === false) {
        return null;
    }

    $full = $clean === '' ? $base : $base . '/' . $clean;

    return path_is_within($full, $base) ? $full : null;
}

/**
 * Direkter Inhalt eines Ordners (nicht rekursiv - der Baum im Backend laedt
 * Unterordner per Klick lazy nach). Symlinks werden grundsaetzlich
 * uebersprungen. Ordner stehen immer vor Dateien, beide alphabetisch.
 *
 * @param string $root
 * @param string $relpath
 *
 * @return array<int, array{name: string, type: string, editable?: bool}>|null
 */
function cssjs_editor_list_dir($root, $relpath) {
    $dir = cssjs_editor_full_path($root, $relpath);
    if ($dir === null || !is_dir($dir)) {
        return null;
    }

    $allowed = cssjs_editor_allowed_ext($root);
    $entries = array();
    $handle  = opendir($dir);
    if ($handle === false) {
        return array();
    }

    while (($name = readdir($handle)) !== false) {
        if ($name === '.' || $name === '..' || str_starts_with($name, '.')) {
            continue;
        }
        $full = $dir . '/' . $name;
        if (is_link($full)) {
            continue; // Symlinks werden nie gefolgt
        }
        if (is_dir($full)) {
            $entries[] = array('name' => $name, 'type' => 'dir');
        } elseif (is_file($full)) {
            $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
            $entries[] = array(
                'name'     => $name,
                'type'     => 'file',
                'editable' => in_array($ext, $allowed, true),
            );
        }
    }
    closedir($handle);

    usort($entries, function ($a, $b) {
        if ($a['type'] !== $b['type']) {
            return $a['type'] === 'dir' ? -1 : 1;
        }
        return strcasecmp($a['name'], $b['name']);
    });

    return $entries;
}

/**
 * Inhalt einer editierbaren Datei lesen. null bei ungueltigem Pfad, nicht
 * vorhandener Datei oder nicht erlaubter Endung.
 *
 * @param string $root
 * @param string $relpath
 *
 * @return string|null
 */
function cssjs_editor_load($root, $relpath) {
    $file = cssjs_editor_full_path($root, $relpath);
    if ($file === null || !is_file($file)) {
        return null;
    }
    $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
    if (!in_array($ext, cssjs_editor_allowed_ext($root), true)) {
        return null;
    }
    $content = file_get_contents($file);
    return $content === false ? null : $content;
}

/**
 * Bestehende, editierbare Datei speichern.
 *
 * @param string $root
 * @param string $relpath
 * @param string $content
 *
 * @return bool
 */
function cssjs_editor_save($root, $relpath, $content) {
    $file = cssjs_editor_full_path($root, $relpath);
    if ($file === null || !is_file($file)) {
        return false;
    }
    $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
    if (!in_array($ext, cssjs_editor_allowed_ext($root), true)) {
        return false;
    }
    return file_put_contents($file, (string) $content) !== false;
}

/**
 * Neue, leere Datei in $parent_relpath anlegen. $filename muss inkl.
 * Endung angegeben werden; die Endung muss auf der erlaubten Liste stehen.
 * Schlaegt fehl, wenn die Datei schon existiert.
 *
 * @param string $root
 * @param string $parent_relpath
 * @param string $filename
 *
 * @return string|null relativer Pfad der neuen Datei, oder null bei Fehler
 */
function cssjs_editor_create_file($root, $parent_relpath, $filename) {
    $parent = cssjs_editor_full_path($root, $parent_relpath);
    if ($parent === null || !is_dir($parent)) {
        return null;
    }

    $filename = sanitize_template_name((string) $filename);
    $ext      = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
    if ($filename === '' || !in_array($ext, cssjs_editor_allowed_ext($root), true)) {
        return null;
    }

    $target = $parent . '/' . $filename;
    if (file_exists($target)) {
        return null;
    }
    if (file_put_contents($target, '') === false) {
        return null;
    }

    $clean = cssjs_editor_sanitize_relpath($parent_relpath);
    return ($clean === '' ? '' : $clean . '/') . $filename;
}

/**
 * Neuen Unterordner in $parent_relpath anlegen.
 *
 * @param string $root
 * @param string $parent_relpath
 * @param string $foldername
 *
 * @return string|null relativer Pfad des neuen Ordners, oder null bei Fehler
 */
function cssjs_editor_create_folder($root, $parent_relpath, $foldername) {
    $parent = cssjs_editor_full_path($root, $parent_relpath);
    if ($parent === null || !is_dir($parent)) {
        return null;
    }

    $foldername = sanitize_template_name((string) $foldername);
    if ($foldername === '') {
        return null;
    }

    $target = $parent . '/' . $foldername;
    if (file_exists($target)) {
        return null;
    }
    if (!mkdir($target, 0755)) {
        return null;
    }

    $clean = cssjs_editor_sanitize_relpath($parent_relpath);
    return ($clean === '' ? '' : $clean . '/') . $foldername;
}

/**
 * Datei ODER Ordner duplizieren (gleicher Elternordner, neuer Name).
 * Bei einer Datei muss $new_name inkl. einer erlaubten Endung angegeben
 * werden; bei einem Ordner wird der komplette Inhalt rekursiv mitkopiert
 * (keine Endungs-Filterung - ein Duplikat soll eine exakte Kopie sein,
 * inkl. evtl. vorhandener Hidden-/Dot-Dateien wie .htaccess).
 *
 * @param string $root
 * @param string $relpath  Quelle (Datei oder Ordner)
 * @param string $new_name Zielname (bei Dateien inkl. Endung)
 *
 * @return string|null relativer Pfad der Kopie, oder null bei Fehler
 */
function cssjs_editor_duplicate($root, $relpath, $new_name) {
    // Die Wurzel selbst (relpath '') darf nie Quelle einer Dupliziert-
    // Aktion sein - dafuer gibt es in der Oberflaeche ohnehin keinen Knoten.
    $clean_relpath = cssjs_editor_sanitize_relpath($relpath);
    if ($clean_relpath === false || $clean_relpath === '') {
        return null;
    }

    $source = cssjs_editor_full_path($root, $relpath);
    if ($source === null) {
        return null;
    }

    $new_name = sanitize_template_name((string) $new_name);
    if ($new_name === '') {
        return null;
    }

    if (is_dir($source)) {
        $target = dirname($source) . '/' . $new_name;
        if (file_exists($target) || !cssjs_editor_copy_recursive($source, $target)) {
            return null;
        }
    } elseif (is_file($source)) {
        $ext = strtolower((string) pathinfo($new_name, PATHINFO_EXTENSION));
        if (!in_array($ext, cssjs_editor_allowed_ext($root), true)) {
            return null;
        }
        $target = dirname($source) . '/' . $new_name;
        if (file_exists($target) || !copy($source, $target)) {
            return null;
        }
    } else {
        return null;
    }

    $slash  = strrpos($clean_relpath, '/');
    $parent = $slash === false ? '' : substr($clean_relpath, 0, $slash);

    return ($parent === '' ? '' : $parent . '/') . $new_name;
}

/**
 * Ordner inkl. gesamtem Inhalt rekursiv nach $dst kopieren (fuer
 * cssjs_editor_duplicate() auf einem Ordner). Symlinks werden - wie
 * ueberall in dieser Erweiterung - uebersprungen statt gefolgt/kopiert.
 * Bricht beim ersten Fehler ab und raeumt den bereits angelegten
 * Zielordner wieder vollstaendig ab, damit keine Teilkopie liegen bleibt.
 *
 * @param string $src Absoluter Quellpfad (muss existierender Ordner sein)
 * @param string $dst Absoluter Zielpfad (darf noch nicht existieren)
 *
 * @return bool
 */
function cssjs_editor_copy_recursive($src, $dst) {
    if (!mkdir($dst, 0755)) {
        return false;
    }

    $handle = opendir($src);
    if ($handle === false) {
        cssjs_editor_rrmdir($dst);
        return false;
    }

    $ok = true;
    while ($ok && ($name = readdir($handle)) !== false) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        $from = $src . '/' . $name;
        $to   = $dst . '/' . $name;
        if (is_link($from)) {
            continue;
        } elseif (is_dir($from)) {
            $ok = cssjs_editor_copy_recursive($from, $to);
        } elseif (is_file($from)) {
            $ok = copy($from, $to);
        }
    }
    closedir($handle);

    if (!$ok) {
        cssjs_editor_rrmdir($dst);
    }

    return $ok;
}

/**
 * Datei ODER Ordner loeschen. Ein Ordner wird rekursiv geleert (inkl.
 * darin liegender Symlinks, die dabei selbst entfernt - nicht gefolgt -
 * werden) und anschliessend entfernt.
 *
 * @param string $root
 * @param string $relpath
 *
 * @return bool
 */
function cssjs_editor_delete($root, $relpath) {
    // Die Wurzel selbst (relpath '') darf nie geloescht werden - dafuer
    // gibt es in der Oberflaeche ohnehin keinen Knoten.
    $clean_relpath = cssjs_editor_sanitize_relpath($relpath);
    if ($clean_relpath === false || $clean_relpath === '') {
        return false;
    }

    $target = cssjs_editor_full_path($root, $relpath);
    if ($target === null) {
        return false;
    }
    if (is_dir($target)) {
        return cssjs_editor_rrmdir($target);
    }
    if (is_file($target)) {
        return unlink($target);
    }
    return false;
}

/**
 * Ordner inkl. gesamtem Inhalt rekursiv loeschen (fuer
 * cssjs_editor_delete() auf einem Ordner, und zum Aufraeumen einer
 * fehlgeschlagenen Teilkopie in cssjs_editor_copy_recursive()).
 *
 * @param string $dir Absoluter Pfad (muss existierender Ordner sein)
 *
 * @return bool
 */
function cssjs_editor_rrmdir($dir) {
    $handle = opendir($dir);
    if ($handle === false) {
        return false;
    }

    $ok = true;
    while (($name = readdir($handle)) !== false) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        $full = $dir . '/' . $name;
        if (is_link($full)) {
            // Symlink selbst entfernen (nicht folgen) - sonst bleibt er
            // liegen und rmdir() am Ende schlaegt fehl.
            $ok = unlink($full) && $ok;
        } elseif (is_dir($full)) {
            $ok = cssjs_editor_rrmdir($full) && $ok;
        } elseif (is_file($full)) {
            $ok = unlink($full) && $ok;
        }
    }
    closedir($handle);

    return rmdir($dir) && $ok;
}

/**
 * Hochgeladene CSS-/JS-Datei validieren und in $parent_relpath ablegen.
 * Prueft Endung UND Inhalt - beides muss zusammenpassen, bevor die Datei
 * im Zielordner landet:
 *  - Dateiname: genau eine erlaubte Endung (css/js), keine verdaechtigen
 *    Zweit-Endungen (z. B. "datei.css.php") irgendwo im Namen
 *  - Inhalt: keine PHP-/ASP-/JSP-Opening-Tags, MIME-Typ passend zu
 *    CSS/JS bzw. reinem Text
 * Schlaegt fehl, wenn die Zieldatei schon existiert (kein stilles
 * Ueberschreiben).
 *
 * @param string $root
 * @param string $parent_relpath
 * @param string $tmp_path       PHP-Upload-Tempdatei ($_FILES[...]['tmp_name'])
 * @param string $orig_filename  urspruenglicher Dateiname ($_FILES[...]['name'])
 *
 * @return string|null relativer Pfad der hochgeladenen Datei, oder null bei
 *                      Fehler/abgelehntem Inhalt
 */
function cssjs_editor_upload($root, $parent_relpath, $tmp_path, $orig_filename) {
    // Upload ist fuer die Wurzel 'settings' grundsaetzlich gesperrt - dort
    // werden ausschliesslich PHP-Dateien verwaltet, und die sollen nie per
    // Upload, sondern nur direkt im Editor angelegt/bearbeitet werden.
    if ($root === 'settings') {
        return null;
    }

    $parent = cssjs_editor_full_path($root, $parent_relpath);
    if ($parent === null || !is_dir($parent)) {
        return null;
    }

    if (!is_string($tmp_path) || $tmp_path === '' || !is_uploaded_file($tmp_path)) {
        return null;
    }

    $filename = sanitize_template_name((string) $orig_filename);
    if ($filename === '') {
        return null;
    }

    // genau eine erlaubte Endung - und nirgendwo im Namen ein
    // Hinweis auf eine ausfuehrbare Zweit-Endung (z. B. "style.css.php")
    $ext_pattern = implode('|', array_map('preg_quote', cssjs_editor_upload_ext()));
    if (!preg_match('/^[\p{L}\p{N}._ -]+\.(' . $ext_pattern . ')$/ui', $filename)) {
        return null;
    }
    if (preg_match('/\.(php[0-9]*|phtml|phar|pl|cgi|asp|aspx|jsp|exe|sh|bat|py)(\.|$)/i', $filename)) {
        return null;
    }

    // Groessenlimit: 2 MB sind fuer CSS/JS-Assets grosszuegig genug
    if (filesize($tmp_path) === false || filesize($tmp_path) > 2 * 1024 * 1024) {
        return null;
    }

    $content = file_get_contents($tmp_path);
    if ($content === false) {
        return null;
    }
    // keine PHP-/ASP-/JSP-Opening-Tags im Inhalt, auch nicht versteckt
    if (preg_match('/<\?php|<\?=|<\?(?!xml)|<%|<script[^>]*\sruntat=/i', $content)) {
        return null;
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $tmp_path);
            finfo_close($finfo);
            $allowed_mime = array(
                'text/css', 'text/javascript', 'application/javascript',
                'application/x-javascript', 'text/plain',
            );
            if ($mime !== false && !in_array($mime, $allowed_mime, true)) {
                return null;
            }
        }
    }

    $target = $parent . '/' . $filename;
    if (file_exists($target)) {
        return null;
    }
    if (!move_uploaded_file($tmp_path, $target)) {
        return null;
    }

    $clean = cssjs_editor_sanitize_relpath($parent_relpath);
    return ($clean === '' ? '' : $clean . '/') . $filename;
}
