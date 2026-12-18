<?php
/**
 * phpwcms content management system
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 * @link http://www.phpwcms.org
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_INCLUDE_CHECK')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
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

function str_empty($string) {
    return $string === null || $string === '';
}

function slweg($text = '', $maxlen = 0, $trim = true) {
    $text = (string) $text;
    if ($text && str_ends_with($text, '>')) {
        $text = preg_replace(array('/<br>$/i', '/<br \/>$/i', '/<p><\/p>$/i', '/<p>&nbsp;<\/p>$/i'), '', rtrim($text));
    }
    if ($trim) {
        $text = trim($text);
    }
    if ($maxlen && strlen($text) > $maxlen) {
        $text = mb_substr($text, 0, $maxlen);
    }

    return $text;
}

function clean_slweg($text = '', $maxlen = 0, $trim = true) {
    $text = (string) $text;
    $text = strip_tags($text);
    if ($trim) {
        $text = trim($text);
    }
    if ($maxlen && strlen($text) > $maxlen) {
        $text = mb_substr($text, 0, $maxlen);
    }

    return $text;
}

function getpostvar($formvar, $string_laenge = 0) {
    //combines trim, stripslashes und apostrophe replace
    return _dbEscape(slweg($formvar, $string_laenge), false);
}

function html_despecialchars($h = '') {
    //call off html_specialchars
    $h = str_replace('&amp;', '&', $h);
    $h = str_replace('&lt;', '<', $h);
    $h = str_replace('&gt;', '>', $h);
    $h = str_replace('&quot;', '"', $h);
    $h = str_replace('&#039;', "'", $h);
    $h = str_replace('&#92;', "\\", $h);

    return $h;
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
        $lang = isset($_SESSION["wcs_user_lang"]) ? strtolower($_SESSION["wcs_user_lang"]) : $GLOBALS['phpwcms']['default_lang'];
    }
    $lang = strtolower(substr($lang, 0, 2));
    $country_lang_var = $get . '_' . $lang;
    if (!empty($phpwcms['country'][$country_lang_var])) {
        return $phpwcms['country'][$country_lang_var];
    }
    $country_name = 'country_name_' . _dbEscape($lang, false);
    $sql = 'SHOW COLUMNS FROM ' . DB_PREPEND . "phpwcms_country WHERE Field='" . $country_name . "'";
    $result = _dbQuery($sql);
    if (!isset($result[0])) {
        $country_name = 'country_name';
    }
    if ($get == 'COUNTRY_NAME') {
        $phpwcms['country'][$country_lang_var] = strtoupper($lang);
        $sql = 'SELECT ' . $country_name . ' AS country FROM ' . DB_PREPEND . "phpwcms_country WHERE ";
        $sql .= "country_iso=" . _dbEscape($phpwcms['country'][$country_lang_var]) . " LIMIT 1";
        $result = _dbQuery($sql);
        if (isset($result[0]['country'])) {
            $phpwcms['country'][$country_lang_var] = $result[0]['country'];
        }
    } else {
        $country_lang_var = 'COUNTRY_ARRAY_' . $lang;
        $phpwcms['country'][$country_lang_var] = array();
        $sql = 'SELECT country_iso, ' . $country_name . ' AS country FROM ' . DB_PREPEND . 'phpwcms_country ORDER BY ' . $country_name;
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
    $sql = "SELECT prof_name FROM " . DB_PREPEND . "phpwcms_profession ORDER BY prof_name";
    if ($result = _dbQuery($sql)) {
        foreach ($result as $a) {
            echo '<option value="' . html($a["prof_name"]) . '"';
            if ($a["prof_name"] == $c) {
                echo ' selected="selected"';
            }
            echo '>' . html($a["prof_name"]) . "</option>";
        }
    }
}

function is_selected($c, $chkvalue, $xhtml = 1, $echoit = 1) {
    $e = strval($c) == strval($chkvalue) ? ' selected="selected"' : '';
    if ($echoit) {
        echo $e;
    }

    return $e;
}

function is_checked($c, $chkvalue, $xhtml = 1, $echoit = 1) {
    $e = strval($c) == strval($chkvalue) ? ' checked="checked"' : '';
    if ($echoit) {
        echo $e;
    }

    return $e;
}

function check_checkbox($c) {
    //Prüft, ob korrekte Werte via Checkbox übergeben wurden
    $c = intval($c);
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
    $_unit = array(
        0 => array(
            "B" => "B",
            "K" => "K",
            "M" => "M",
            "G" => "G",
            "T" => "T",
        ),
        1 => array(
            "B" => "Byte",
            "K" => "KB",
            "M" => "MB",
            "G" => "GB",
            "T" => "TB",
        ),
        2 => array(
            "B" => "Byte",
            "K" => "KiloByte",
            "M" => "MegaByte",
            "G" => "GigaByte",
            "T" => "TeraByte",
        ),
    );
    $zahl = intval($zahl);
    if ($zahl < 1024) {
        $zahl = number_format($zahl, 0, '.', '.');
        $unit = "B";
    } elseif ($zahl < 1048576) {
        $zahl = number_format($zahl / 1024, 2, '.', '.');
        $unit = "K";
    } elseif ($zahl < 1073741824) {
        $zahl = number_format($zahl / 1048576, 2, '.', '.');
        $unit = "M";
    } elseif ($zahl < 1099511627776) {
        $zahl = number_format($zahl / 1073741824, 2, '.', '.');
        $unit = "G";
    } else {
        $zahl = number_format($zahl / 1125899906842624, 2, ' ', '.');
        $unit = "T";
    }

    return $zahl . $spacer . $_unit[$short][$unit];
}

function fsizelong($zahl, $spacer = '&nbsp;') {
    return fsize($zahl, $spacer, 1);
}

function extimg($ext) {
    //get extension image
    $img = array(
        "exe" => "icon_exe.svg",
        "com" => "icon_exe.svg",
        "bat" => "icon_exe.svg",
        "pdf" => "icon_pdf.svg",
        "txt" => "icon_txt.svg",
        "xls" => "icon_xls.svg",
        "cvs" => "icon_xls.svg",
        "rtf" => "icon_txt.svg",
        "htm" => "icon_htm.svg",
        "html" => "icon_htm.svg",
        "pix" => "icon_pix.svg",
        "tif" => "icon_pix.svg",
        "jpg" => "icon_pix.svg",
        "jpeg" => "icon_pix.svg",
        "gif" => "icon_pix.svg",
        "png" => "icon_pix.svg",
        "webp" => "icon_pix.svg",
        "psd" => "icon_pix.svg",
        "rar" => "icon_rar.svg",
        "zip" => "icon_zip.svg",
        "tar" => "icon_zip.svg",
        "gzip" => "icon_zip.svg",
        "sit" => "icon_sit.svg",
        "sea" => "icon_sit.svg",
        "doc" => "icon_doc.svg",
        "dot" => "icon_doc.svg",
        "ai" => "icon_ai.svg",
        "ps" => "icon_ps.svg",
        "eps" => "icon_eps.svg",
        "gz" => "icon_gz.svg",
        "tgz" => "icon_gz.svg",
        "aif" => "icon_snd.svg",
        "aiff" => "icon_snd.svg",
        "mp3" => "icon_snd.svg",
        "snd" => "icon_snd.svg",
        "wav" => "icon_snd.svg",
        "mid" => "icon_snd.svg",
        "mov" => "icon_vid.svg",
        "avi" => "icon_vid.svg",
        "qt" => "icon_vid.svg",
        "mpeg" => "icon_vid.svg",
    );

    return (isset($img[$ext])) ? $img[$ext] : "icon_generic.svg";
}

function generic_string($length, $i = 0) {
    $gen_string = '';
    $p[0] = "abcdefghijklmnopqrstuvwxyz";
    $p[1] = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    $p[2] = "1234567890";
    switch ($i) {
        case 1:
            $chars = $p[0] . $p[2];
            break;
        case 2:
            $chars = $p[1] . $p[2];
            break;
        case 3:
            $chars = $p[0] . $p[1];
            break;
        case 4:
            $chars = $p[0];
            break;
        case 5:
            $chars = $p[1];
            break;
        case 6:
            $chars = $p[2];
            break;
        default:
            $chars = $p[0] . $p[2] . $p[1];
    }
    $count = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $gen_string .= substr($chars, random_int(0, $count), 1);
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

    $stored = _dbInsertOrUpdate('sysvalue', array(
        'sysvalue_key' => 'felogin_reset_' . hash('sha256', $token),
        'sysvalue_group' => $group,
        'sysvalue_lastchange' => time(),
        'sysvalue_status' => 1,
        'sysvalue_vartype' => 'string',
        'sysvalue_value' => json_encode(array(
            'scope' => preg_replace('/[^a-z_]/', '', strtolower((string)$scope)),
            'id' => (int)$id,
            'expires' => time() + max(60, (int)$ttl),
        )),
    ));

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

    return (bool)_dbInsertOrUpdate('sysvalue', array(
        'sysvalue_key' => 'felogin_reset_' . hash('sha256', $token),
        'sysvalue_group' => $group,
        'sysvalue_lastchange' => time(),
        'sysvalue_status' => 1,
        'sysvalue_vartype' => 'string',
        'sysvalue_value' => json_encode(array(
            'scope' => preg_replace('/[^a-z_]/', '', strtolower((string)$data['scope'])),
            'id' => (int)$data['id'],
            'expires' => (int)$data['expires'],
        )),
    ));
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
        array('profile_reminder' => '1', 'token' => $token),
        array('profile_manage', 'profile_register', 'feLogout'),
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

    _dbInsertOrUpdate('sysvalue', array(
        'sysvalue_key' => $key,
        'sysvalue_group' => 'felogin_rate',
        'sysvalue_lastchange' => $now,
        'sysvalue_status' => 1,
        'sysvalue_vartype' => 'int',
        'sysvalue_value' => $now,
    ));

    return false;
}

function genlogname() {
    $usercount = _dbQuery('SELECT COUNT(*) FROM ' . DB_PREPEND . "phpwcms_user WHERE usr_login LIKE 'user%'", 'COUNT');
    $usercount = $usercount ? $usercount + 1 : 1;

    return 'user' . $usercount;
}

function gib_part($value, $part, $separator) {
    //Gibt den Wert an Stelle $part von $value zurück
    $value_array = explode($separator, $value);

    return $value_array[$part];
}

function cut_string($string, $endchar = '&#8230;', $length = 20, $trim = 1) {
    // alias function for older function
    return getCleanSubString($string, $length, $endchar);
}

function which_folder_active($ist, $soll, $ac = "#9BBECA", $nc = "#363E57", $nclass = "msgreiter") {
    if ($ist == $soll) {
        echo "bgcolor='" . $ac . "' class='" . $nclass . "'";
    } else {
        echo "bgcolor='" . $nc . "' class='" . $nclass . "' ";
        echo "onMouseOver=\"bgColor='#FF6600'\" onMouseOut=\"bgColor='" . $nc . "'\"";
    }
}

function FileExtension($filename) {
    return mb_substr(strrchr($filename, "."), 1);
}

function convert_into($extension) {
    if (PHPWCMS_WEBP) {
        return 'webp';
    }
    //check which extension to give back
    $extension = strtolower($extension);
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
                $ext = (imagetypes() && IMG_GIF) ? 'gif' : 'png';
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
        }
    } else {
        // if ImageMagick for thumbnail creation
        switch ($extension) {
            case "jpg":
            case "jpeg":
            case "tif":
            case "tiff":
            case "psd":
            case "bmp":
            case "pic":
            case "ps2":
            case "ps3":
            case "pn":
            case "wmf":
            case "tga":
            case "pict":
            case "jp2":
            case "jpc":
            case "ico":
            case "fax":
                $ext = "jpg";
                break;
            case "eps":
            case "ps":
            case "ai":
            case "png":
            case "pdf":
                $ext = "png";
                break;
            case "gif":
                $ext = "gif";
                break;
            case 'webp':
                $ext = 'webp';
                break;
        }
    }
    if ($ext && !empty($GLOBALS['phpwcms']["imgext_disabled"])) {
        if (is_string($GLOBALS['phpwcms']["imgext_disabled"])) {
            $GLOBALS['phpwcms']["imgext_disabled"] = convertStringToArray(strtolower($GLOBALS['phpwcms']["imgext_disabled"]));
        }
        if (in_array($ext, $GLOBALS['phpwcms']["imgext_disabled"])) {
            $ext = false;
        }
    }

    return $ext;
}

function make_date($datestring, $dateformat = "d.m.y") {
    return phpwcms_strtotime($datestring, $dateformat, '');
}

function switch_on_off($wert) {
    //switches the value off->on and on->off
    return intval($wert) ? 0 : 1;
}

function online_users($spacer = '<br />', $wrap = '<span class="useronline">|<span>') {
    $wrap = explode('|', $wrap);
    $users = array();
    if ($result = _dbQuery("SELECT logged_user FROM " . DB_PREPEND . "phpwcms_userlog WHERE logged_in=1")) {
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
    return _dbQuery('SELECT COUNT(fkey_id) FROM ' . DB_PREPEND . 'phpwcms_filekey WHERE fkey_deleted=0 AND fkey_cid=' . intval($fcatid), 'COUNT');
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
        } else {
            return 'EXPIRED';   // file is too old and expired
        }
    } else {
        return 'MISSING';       // file not present
    }
}

//added: 09-20-2003
function add_keywords_to_search($list_of_keywords, $keywords, $spacer = " ", $start_spacer = 1) {
    //adds available keywords to the values used by search engine in file section
    //returns a string
    $kw_string = '';
    if (is_array($list_of_keywords) && count($list_of_keywords) && $keywords) {
        $kw = explode(":", $keywords);
        if (count($kw)) {
            foreach ($kw as $value) {
                list($kw_cat, $kw_id) = explode("_", $value);
                $kw_id = intval($kw_id);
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
    $file_key = array();
    if ($result = _dbQuery("SELECT fkey_id, fkey_name FROM " . DB_PREPEND . "phpwcms_filekey")) {
        foreach ($result as $row) {
            $file_key[intval($row["fkey_id"])] = html($row["fkey_name"]);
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
    return str_replace(array("\\", "&#92;", "'", '"'), array("\\\\", "\\\\", '&#39;', '&quot;'), $t);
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
 * The HTML parser decodes character references before JavaScript runs, so an
 * entity such as &#39; cannot protect the string delimiter. Escape backslash,
 * quote and line breaks at JavaScript level, then HTML-encode the result for
 * the attribute.
 *
 * @param string $value
 *
 * @return string
 */
function js_inline_string($value) {
    // Double encode: a literal entity such as &#39; contains no raw quote, so
    // escaping alone would leave it to be decoded back into a quote by the
    // HTML parser before the handler runs.
    return html(js_string($value), true);
}

/**
 * Escape a value that is already HTML-encoded, such as a URL built by rel_url()
 * with its default htmlspecialchars format.
 *
 * The entities are decoded first, so the value is displayed and used as
 * intended, then escaped exactly like js_inline_string(). Decoding first also
 * means a literal entity inside the value cannot smuggle a delimiter through
 * the HTML parser.
 *
 * @param string $value
 *
 * @return string
 */
function js_inline_string_encoded($value) {
    return js_inline_string(html_entity_decode((string) $value, ENT_QUOTES, PHPWCMS_CHARSET));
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
            $c = array();
            foreach ($ext as $value) {
                $c[] = '\.' . $value;
            }
            $c = implode('|', $c);
        }
    }
    $regexp = '/(' . $c . ')$/i';
    $fa = array(); //file array
    if (is_dir($dir)) {
        $ph = opendir($dir);
        while ($pf = readdir($ph)) {
            if (!str_starts_with($pf, '.') && is_file($dir . '/' . $pf) && preg_match($regexp, $pf)) {
                $fa[] = $pf; //add $pf to file array for current dir
            }
        }
        closedir($ph);
        if (count($fa) && $sort === true) {
            sort($fa);
        }
    }

    return $fa;
}

function get_tmpl_section($s = '', $t = '') {
    // try to return the matching section of template
    // within HTML comments like <!--SECTION_START//-->...<!--SECTION_END//-->
    return preg_match("/<!--" . $s . "_START\/\/-->(.*?)<!--" . $s . "_END\/\/-->/si", $t, $g) ? $g[1] : '';
}

function replace_tmpl_section($s = '', $t = '', $r = '') {
    // try to delete the matching section of template
    // within HTML comments like <!--SECTION_START//-->...<!--SECTION_END//-->
    return preg_replace("/<!--" . $s . "_START\/\/-->(.*?)<!--" . $s . "_END\/\/-->/si", $r, $t);
}

function importedFile_toString($filename = '') {
    $file = array();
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
    $o = array(3);
    $order = intval($order);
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
    $url = strtolower(substr($GLOBALS['phpwcms']['site'], 0, 5)) !== 'https' ? 'http://' : 'https://';

    return $url . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
}

function build_QueryString() {
    // used to build a query string based on given parameters
    // there is no limitation in length
    // first Parameter is the delimtere char
    // build_QueryString('&amp;', 'k=1', 'b=5')
    $numargs = func_num_args();
    $query = array();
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
    $altAndTitle = intval($altAndTitle);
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

function sendEmail($data = array(
    'recipient' => '',
    'toName' => '',
    'subject' => '',
    'isHTML' => false,
    'html' => '',
    'text' => '',
    'attach' => array(),
    'from' => '',
    'fromName' => '',
    'sender' => '',
    'senderName' => '',
    'stringAttach' => array(),
)) {
    // used to send a standardized email message
    global $phpwcms;
    $mailInfo = array(0 => false, 1 => '');
    $sendTo = array();
    $from = empty($data['from']) || !is_valid_email($data['from']) ? $phpwcms['SMTP_FROM_EMAIL'] : $data['from'];
    $sender = empty($data['sender']) || !is_valid_email($data['sender']) ? $from : $data['sender'];
    $fromName = empty($data['fromName']) ? '' : cleanUpForEmailHeader($data['fromName']);
    $senderName = empty($data['senderName']) ? $fromName : cleanUpForEmailHeader($data['senderName']);
    $toName = empty($data['toName']) ? '' : cleanUpForEmailHeader($data['toName']);
    $subject = empty($data['subject']) ? 'Email sent by phpwcms' : cleanUpForEmailHeader($data['subject']);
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
        $mail->isHTML($data['isHTML']);
        $mail->Subject = $data['subject'];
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

function getFormTrackingValue() {
    //creates a new form tracking entry in database
    //returns a <input type="hidden">
    $ip = getRemoteIP();
    $hash = md5($ip . $GLOBALS['phpwcms']["db_pass"] . date('G'));
    $entry_id = time();
    if (!empty($GLOBALS['phpwcms']["form_tracking"]) && !PHPWCMS_GDPR_MODE) {
        $sql = "INSERT INTO " . DB_PREPEND . "phpwcms_formtracking SET formtracking_hash=" . _dbEscape($hash) . ", formtracking_ip=" . _dbEscape($ip);
        $result = _dbQuery($sql, 'INSERT');
        if (isset($result['INSERT_ID'])) {
            $entry_id = $result['INSERT_ID'];
        }
    }

    return '<input type="hidden" name="' . $hash . '" value="' . $entry_id . '" />';
}

function checkFormTrackingValue() {
    //compare given tracking value against db tracking entry
    $ip = getRemoteIP();
    $hash1 = md5($ip . $GLOBALS['phpwcms']["db_pass"] . date('G'));
    $hash2 = md5($ip . $GLOBALS['phpwcms']["db_pass"] . date('G', time() - 3600)); //max form delay of 1 hour
    $valid = false;
    if (isset($_POST[$hash1])) {
        // form method POST
        $entry_id = intval($_POST[$hash1]);
        $valid = true;
        unset($_POST[$hash1]);
    } elseif (isset($_POST[$hash2])) {
        // form method POST 1 hour ago
        $entry_id = intval($_POST[$hash2]);
        $valid = true;
        unset($_POST[$hash2]);
    } else {
        // hm, no hash means - ERROR
        $valid = false;
    }

    return $valid;
}

function cleanUpSpecialHtmlEntities($string = '') {
    if (isset($GLOBALS['SPECIAL_ENTITIES_TABLES'])) {
        $string = str_replace(
            $GLOBALS['SPECIAL_ENTITIES_TABLES']['latin1_encode'],
            $GLOBALS['SPECIAL_ENTITIES_TABLES']['latin1_decode'],
            $string
        );
        $string = str_replace(
            $GLOBALS['SPECIAL_ENTITIES_TABLES']['symbol_encode'],
            $GLOBALS['SPECIAL_ENTITIES_TABLES']['symbol_decode'],
            $string
        );
        $string = str_replace(
            $GLOBALS['SPECIAL_ENTITIES_TABLES']['specialchars_encode'],
            $GLOBALS['SPECIAL_ENTITIES_TABLES']['specialchars_decode'],
            $string
        );
    }

    return $string;
}

function encode_SpecialHtmlEntities($string = '', $mode = 'ALL') {
    global $SPECIAL_ENTITIES_TABLES;
    switch ($mode) {
        case 'LATIN':
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['latin1_decode'],
                $SPECIAL_ENTITIES_TABLES['latin1_encode'],
                $string
            );
            break;
        case 'SYMBOL':
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['symbol_decode'],
                $SPECIAL_ENTITIES_TABLES['symbol_encode'],
                $string
            );
            break;
        case 'LATIN SYMBOL':
        case 'SYMBOL LATIN':
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['latin1_decode'],
                $SPECIAL_ENTITIES_TABLES['latin1_encode'],
                $string
            );
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['symbol_decode'],
                $SPECIAL_ENTITIES_TABLES['symbol_encode'],
                $string
            );
            break;
        case 'SPECIALCHARS':
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['specialchars_decode'],
                $SPECIAL_ENTITIES_TABLES['specialchars_encode'],
                $string
            );
            break;
        case 'LATIN SPECIALCHARS':
        case 'SPECIALCHARS LATIN':
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['latin1_decode'],
                $SPECIAL_ENTITIES_TABLES['latin1_encode'],
                $string
            );
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['specialchars_decode'],
                $SPECIAL_ENTITIES_TABLES['specialchars_encode'],
                $string
            );
            break;
        case 'SYMBOL SPECIALCHARS':
        case 'SPECIALCHARS SYMBOL':
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['symbol_decode'],
                $SPECIAL_ENTITIES_TABLES['symbol_encode'],
                $string
            );
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['specialchars_decode'],
                $SPECIAL_ENTITIES_TABLES['specialchars_encode'],
                $string
            );
            break;
        default:
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['latin1_decode'],
                $SPECIAL_ENTITIES_TABLES['latin1_encode'],
                $string
            );
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['symbol_decode'],
                $SPECIAL_ENTITIES_TABLES['symbol_encode'],
                $string
            );
            $string = str_replace(
                $SPECIAL_ENTITIES_TABLES['specialchars_decode'],
                $SPECIAL_ENTITIES_TABLES['specialchars_encode'],
                $string
            );
    }

    return $string;
}

function cleanUpFormMailerPostValue($string = '') {
    $string = (string)$string;
    if (str_contains($string, "\n") || str_contains($string, "\r")) {
        return '';
    }
    return cleanUpSpecialHtmlEntities(clean_slweg($string));
}

function cleanUpForEmailHeader($text = '') {
    list($text) = explode("\n", $text);
    list($text) = explode("%0D", $text);
    list($text) = explode("%0d", $text);
    list($text) = explode("\r", $text);
    list($text) = explode("%0A", $text);
    list($text) = explode("%0a", $text);
    $spam = array('/bcc:/i', '/cc:/i', '/to:/i', '/from:/i', '/mime-version:/i', '/reply-to:/i');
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
    if ($cutMode == 'word') {
        $words = preg_split("/[\s]+/", $cutString, -1, PREG_SPLIT_NO_EMPTY);
        $cutString = '';
        for ($i = 0; $i < $maxLength; $i++) {
            if (!empty($words[$i])) {
                $cutString .= $words[$i] . ' ';
            }
        }
        $cutString = trim($cutString);
        if (count($words) > $maxLength && $moreChar) {
            $cutString .= $moreChar;
        }
    } else {
        $curString = trim($cutString);
        if ($curString == '') {
            return '';
        } elseif ($sanitize === null && $maxLength >= mb_strlen($curString)) {
            return $curString;
        }
        preg_match_all('/&[^;]+;|./', $curString, $match);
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
    header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
    header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
}

function getFileInformation($fileID) {
    if (empty($fileID)) {
        return false;
    }
    $f = '';
    if (is_array($fileID)) {
        if (!count($fileID)) {
            return false;
        }
        $f = array();
        foreach ($fileID as $value) {
            $f[] = 'f_id=' . intval($value);
        }
        $f = implode(' OR ', $f);
    } elseif (intval($fileID)) {
        $f = 'f_id=' . intval($fileID);
    } else {
        return false;
    }
    $sql = "SELECT * FROM " . DB_PREPEND . "phpwcms_file WHERE f_public=1 AND f_aktiv=1 AND f_kid=1 AND f_trash=0 AND (" . $f . ")";

    return _dbQuery($sql);
}

function getJavaScriptSourceLink($src, $prefix = '  ') {
    return ($src) ? $prefix . '<script' . SCRIPT_ATTRIBUTE_TYPE . ' src="' . $src . '"></script>' : '';
}

function convertStringToArray($string = '', $seperator = ',', $mode = 'UNIQUE', $rmvDblWSp = true) {
    // clean up a seperator seperated string and return as array
    if (trim($string) === '') {
        return array();
    }
    // replace all duplicate white chars by single space
    if ($rmvDblWSp) {
        $string = preg_replace('/\s\s+/', ' ', $string);
    }
    $string = explode($seperator, $string);
    $string = array_map('trim', $string);
    $string = array_diff($string, array('', null, false));
    if ($mode == 'UNIQUE') {
        $string = array_unique($string);
    }

    return $string;
}

function get_unique_array($array, $diff=array('', null, false)) {
    if ($diff) {
        $array = array_diff($array, $diff);
    }
    return array_unique($array);
}

function decode_entities($text) {
    $text = @html_entity_decode($text, ENT_QUOTES, PHPWCMS_CHARSET);
    if (!str_contains($text, '&')) {
        return $text;
    }
    $text = preg_replace_callback('/&#x([0-9a-f]+);/i', 'convertHexNumericToChar', $text);
    return preg_replace_callback('/&#([0-9]+);/', 'convertNumericToChar', $text);
}

function convertHexNumericToChar($matches) {
    return convertDecChar(hexdec($matches[1]));
}

function convertNumericToChar($matches) {
    return convertDecChar($matches[1]);
}

function convertDecChar($decChar) {
    if ($decChar < 128) {
        return chr($decChar);
    } elseif ($decChar < 2048) {
        return chr(($decChar >> 6) + 192) . chr(($decChar & 63) + 128);
    } elseif ($decChar < 65536) {
        return chr(($decChar >> 12) + 224) . chr((($decChar >> 6) & 63) + 128) . chr(($decChar & 63) + 128);
    } elseif ($decChar < 2097152) {
        return chr($decChar >> 18 + 240) . chr((($decChar >> 12) & 63) + 128) . chr(($decChar >> 6) & 63 + 128) . chr($decChar & 63 + 128);
    }

    return $decChar;
}

function is_html($string = '') {
    $length_1 = strlen($string);
    $length_2 = strlen(strip_tags($string));
    if ($length_1 != $length_2) {
        return true;
    }
    $length_2 = strlen(decode_entities($string));
    if ($length_1 != $length_2) {
        return true;
    }

    return false;
}

function stripped_cache_content($page = '') {
    // clean up html page
    $page = preg_replace('@<script[^>]*?>.*?</script>@si', '', $page);
    $page = str_replace('><', '> <', $page);
    $page = strip_tags($page);
    $page = decode_entities($page);
    return preg_replace('/\s+/s', ' ', $page);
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
        $text = cleanUpSpecialHtmlEntities($text);
        $text = decode_entities($text);
        $text = str_replace(
            array(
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
            ),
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
    $val = ceil($val);
    if ($val >= (1024 * 1024 * 1024 * 1024)) {
        //T
        $val = round($val / (1024 * 1024 * 1024 * 1024), $round);
        $val .= $space . 'T' . $byte;
    } elseif ($val >= (1024 * 1024 * 1024)) {
        //G
        $val = round($val / (1024 * 1024 * 1024), $round);
        $val .= $space . 'G' . $byte;
    } elseif ($val >= (1024 * 1024)) {
        //M
        $val = round($val / (1024 * 1024), $round);
        $val .= $space . 'M' . $byte;
    } elseif ($val >= 1024) {
        //K
        $val = round($val / 1024, $round);
        $val .= $space . 'K' . $byte;
    } elseif ($val < 1024) {
        //Byte but as 0.xxx KB
        $val = round($val / 1024, $round + 1);
        $val .= $space . 'K' . $byte;
    }

    return $val;
}

function return_bytes($val) {
    // taken from: http://de3.php.net/manual/en/function.ini-get.php
    $val = strtolower(trim($val));
    $last = substr($val, -1);
    $val = floatval($val);
    switch ($last) {
        case 't':
            $val *= 1024;
        case 'g':
            $val *= 1024;
        case 'm':
            $val *= 1024;
        case 'k':
            $val *= 1024;
    }

    return ceil($val);
}

function return_upload_errormsg($value) {
    $err = '';
    switch ($value) {
        case 0:
            break;
        case 1:
            $err = "The uploaded file exceeds the upload_max_filesize directive (" . @ini_get("upload_max_filesize") . ") in php.ini.";
            break;
        case 2:
            $err = "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form.";
            break;
        case 3:
            $err = "The uploaded file was only partially uploaded.";
            break;
        case 4:
            $err = "No file was uploaded.";
            break;
        case 6:
            $err = "Missing a temporary folder.";
            break;
        case 7:
            $err = "Failed to write file to disk";
            break;
        default:
            $err = "Unknown file upload error";
    }

    return $err;
}

function csvFileToArray($csvfile, $delimiter = ';', $heading = false, $enclosure = '"', $linelength = 1000) {
    //import CSV file and convert to array
    if (!is_file($csvfile)) {
        return false;
    }
    $first = 0;
    $datas = array();
    $phpver = version_compare('4.3.0', phpversion(), '<');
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
    $string = str_replace(array('{SITE}', '{PHPWCMS_URL}'), PHPWCMS_URL, $string);
    $string = str_replace('{PHPWCMS_TEMPLATE}', TEMPLATE_PATH, $string);
    $string = str_replace('{IP}', PHPWCMS_GDPR_MODE ? getAnonymizedIp() : getRemoteIP(), $string);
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
        $matches[1] = intval($matches[1]);

        return $type($matches[0], $matches[1]);
    }

    return $type($matches[0], phpwcms_strtotime($matches[1], null, now()));
}

function makeCharsetConversion($string = '', $in_charset = 'utf-8', $out_charset = 'utf-8', $entityEncode = false) {
    global $phpwcms;
    if (empty($string)) {
        return $string;
    }
    $in_charset = strtolower($in_charset);
    $out_charset = strtolower($out_charset);
    if ($in_charset == $out_charset || empty($in_charset) || empty($out_charset)) {
        return $string;
    }
    $phpCharsetSuppport = returnCorrectCharset($in_charset);
    if ($phpCharsetSuppport) {
        $string = doHtmlEntityPHPCleanUp($string, $phpCharsetSuppport);
    }
    if ($entityEncode) {
        $convertInOut = $in_charset . $out_charset . 'EntitiesOn';
        $entityEncode = true;
    } else {
        $convertInOut = $in_charset . $out_charset . 'EntitiesOff';
        $entityEncode = false;
    }
    if (!isset($phpwcms['convert_charsets'])) {
        $phpwcms['convert_charsets'] = array();
    }
    if (!isset($phpwcms['convert_charsets'][$convertInOut])) {
        require_once PHPWCMS_ROOT . '/include/inc_ext/ConvertCharset/ConvertCharset.class.php';
        $phpwcms['convert_charsets'][$convertInOut] = new ConvertCharset($in_charset, $out_charset, $entityEncode);
    }
    $NewEncoding =& $phpwcms['convert_charsets'][$convertInOut];

    return $NewEncoding->Convert($string);
}

function doHtmlEntityPHPCleanUp($string, $charset) {
    $string = html_entities($string);

    return decode_entities($string);
}

function returnCorrectCharset($in_charset = '') {
    $in_charset = strtolower($in_charset);
    switch ($in_charset) {
        case 'iso-8859-1':
        case 'iso8859-1':
            $in_charset = 'iso-8859-1';
            break;
        case 'iso-8859-15':
        case 'iso8859-15':
            $in_charset = 'iso-8859-15';
            break;
        case 'utf-8':
            $in_charset = 'utf-8';
            break;
        case 'cp866':
        case 'ibm866':
        case '866':
            $in_charset = version_compare(phpversion(), '4.3.2', '<') ? false : 'cp866';
            break;
        case 'cp1251':
        case 'windows-1251':
        case 'win-1251':
        case '1251':
            $in_charset = version_compare(phpversion(), '4.3.2', '<') ? false : 'windows-1251';
            break;
        case 'cp1252':
        case 'windows-1252':
        case 'win-1252':
        case '1252':
            $in_charset = 'windows-1252';
            break;
        case 'koi8-r':
        case 'koi8-ru':
        case 'koi8r':
            $in_charset = version_compare(phpversion(), '4.3.2', '<') ? false : 'koi8-r';
            break;
        case 'big5':
        case '950':
            $in_charset = 'big5';
            break;
        case 'gb2312':
        case '936':
            $in_charset = 'gb2312';
            break;
        case 'big5-hkscs':
            $in_charset = 'big5-hkscs';
            break;
        case 'shift_jis':
        case 'sjis':
        case '932':
            $in_charset = 'shift_jis';
            break;
        case 'euc-jp':
        case 'eucjp':
            $in_charset = 'euc-jp';
            break;
        default:
            $in_charset = false;
    }

    return $in_charset;
}

function returnSubdirListAsArray($dir = '') {
    // browse a given path and return all sub directories
    if (empty($dir) || !is_dir($dir)) {
        return false;
    }
    $subdir = array();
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
    $files = array();
    $ph = opendir($dir);
    if (empty($extfilter)) {
        $extfilter = array();
    } elseif (is_string($extfilter)) {
        $extfilter = convertStringToArray(strtolower(trim($extfilter)));
    } elseif (!is_array($extfilter)) {
        $extfilter = array();
    }
    $dofilter = count($extfilter);
    while ($pf = readdir($ph)) {
        if (!str_starts_with($pf, '.') && is_file($dir . '/' . $pf)) {
            $ext = which_ext($pf);
            if ($dofilter && !in_array($ext, $extfilter)) {
                continue;
            }
            $files[$pf] = array(
                'filename' => $pf,
                'filesize' => filesize($dir . '/' . $pf),
                'filetime' => filemtime($dir . '/' . $pf),
                'ext' => $ext,
                'path' => $dir . '/' . $pf
            );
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
    $Data = array();
    $Escape = array(
        'search' => array('\t', '\r', '\n', '\;', '\#', '\=', '\:', "\\\\"),
        'replace' => array("\t", "\r", "\n", ';', '#', '=', ':', "\\"),
    );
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
                        $Data[$Section] = array();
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
                        $Value = array();
                        $Value["NAME"] = trim(mb_substr($Temp, 0, $Pos));
                        $Value["VALUE"] = str_replace($Escape['search'], $Escape['replace'], trim(mb_substr($Temp, $Pos + 1), ' "'));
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
        return !!@is_dir($target);
    }
    umask(0);
    if (@mkdir($target)) {   // Attempting to create the directory may clutter up our display.
        $stat = @stat(dirname($target));
        $dir_perms = $stat['mode'] & 0007777;  // Get the permission bits.
        @chmod($target, $dir_perms);

        return true;
    } elseif (is_dir(dirname($target))) {
        return false;
    }
    if (_mkdir(dirname($target))) { // If the above failed, attempt to create the parent node, then try again.
        return _mkdir($target);
    }

    return false;
}

function sanitize_filename($filename) {
    //Filename anpassen und säubern
    $remove = array(
        "?",
        "[",
        "]",
        "/",
        "\\",
        "=",
        "<",
        ">",
        ":",
        ";",
        ",",
        "'",
        '"',
        "&",
        "$",
        "#",
        "*",
        "(",
        ")",
        "|",
        "~",
        "`",
        "!",
        "{",
        "}",
        chr(0),
    );
    $filename = str_replace($remove, '', $filename);
    $filename = preg_replace('/[\s-]+/', '-', $filename);
    $filename = trim($filename, ' .-_');

    return $filename;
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
        return array($filename, '', $filename);
    }

    $disallowed_ext = form_upload_disallowed_extensions();
    $segments = explode('.', $filename);
    array_pop($segments);
    $stored = (string) array_shift($segments);

    foreach ($segments as $segment) {
        $stored .= (in_array(strtolower($segment), $disallowed_ext, true) ? '_' : '.') . $segment;
    }

    return array($filename, $extension, $stored . '.' . $extension);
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
    return str_replace(array('\\', "'"), array("\\\\", "\\'"), $text);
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
 * The raw value is resolved first and accepted only when the real path stays
 * inside the root. This rejects `..` escapes and symlinks that leave the
 * installation, so a public image endpoint cannot enumerate files outside the
 * document root.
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
 * @param array $files   File names read from the directory
 * @param array $records Rows with at least `f_hash` and `f_ext`
 *
 * @return array
 */
function phpwcms_archive_files_matching_records($files, $records) {
    $allowed = array();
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

    $public = array();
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
 * SQL fragment limiting archive file records to those a backend user may bind.
 *
 * @param int  $uid          Current backend user ID
 * @param bool $canAccessAll Whether the user may bind every file record
 *
 * @return string SQL fragment, without a leading AND
 */
function phpwcms_file_binding_sql($uid, $canAccessAll) {
    $sql = 'f_trash=0 AND f_aktiv=1';
    if (!$canAccessAll) {
        if ($uid > 0) {
            $sql .= ' AND (f_public=1 OR f_uid=' . (int)$uid . ')';
        } else {
            $sql .= ' AND f_public=1';
        }
    }

    return $sql;
}

/**
 * Whether the current backend user may bind any file record.
 *
 * @return bool
 */
function phpwcms_file_binding_can_access_all() {
    return !empty($_SESSION['wcs_user_admin']);
}

/**
 * Keep only file IDs the given user may bind, preserving order and deduplicating.
 *
 * @param array $ids
 * @param int   $uid
 * @param bool  $canAccessAll
 *
 * @return array
 */
function phpwcms_filter_accessible_file_ids($ids, $uid, $canAccessAll) {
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
    $sql = 'SELECT f_id FROM ' . DB_PREPEND . 'phpwcms_file WHERE f_id IN (' . implode(',', $unique) . ') AND ' . phpwcms_file_binding_sql($uid, $canAccessAll);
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
function phpwcms_is_file_binding_allowed($fileId, $uid, $canAccessAll) {
    if ($fileId <= 0) {
        return false;
    }

    $sql = 'SELECT f_id FROM ' . DB_PREPEND . 'phpwcms_file WHERE f_id=' . (int)$fileId . ' AND ' . phpwcms_file_binding_sql($uid, $canAccessAll) . ' LIMIT 1';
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
function phpwcms_content_disposition_filename($filename) {
    $clean = basename(str_replace('\\', '/', (string)$filename));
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
function phpwcms_is_safe_ip($ip) {
    $ip = trim((string)$ip, '[]');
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
 * @return array|false
 */
function phpwcms_assert_safe_url($url, $resolveDns = true) {
    $url = trim((string)$url);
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
 * @param string $url
 * @param array  $options
 *
 * @return string|false
 */
function phpwcms_safe_http_get($url, $options = array()) {
    if (!function_exists('curl_init')) {
        return false;
    }

    $timeout        = max(1, (int)($options['timeout'] ?? 10));
    $connectTimeout = max(1, (int)($options['connect_timeout'] ?? 5));
    $maxBytes       = max(1024, (int)($options['max_bytes'] ?? (5 * 1024 * 1024)));
    $maxRedirects   = max(0, min(5, (int)($options['max_redirects'] ?? 3)));
    $verifySsl      = array_key_exists('verify_ssl', $options) ? (bool)$options['verify_ssl'] : true;
    $userAgent      = (string)($options['user_agent'] ?? ('phpwcms/' . (defined('PHPWCMS_VERSION') ? PHPWCMS_VERSION : '1.10')));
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
            CURLOPT_URL             => $validated['url'],
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION  => false,
            CURLOPT_RESOLVE         => array($resolveEntry),
            CURLOPT_CONNECTTIMEOUT  => $connectTimeout,
            CURLOPT_TIMEOUT         => $timeout,
            CURLOPT_USERAGENT       => $userAgent,
            CURLOPT_SSL_VERIFYPEER  => $verifySsl,
            CURLOPT_SSL_VERIFYHOST  => $verifySsl ? 2 : 0,
            CURLOPT_NOBODY          => $headOnly,
            CURLOPT_HEADERFUNCTION  => function ($ch, $headerLine) use (&$location) {
                if (stripos($headerLine, 'Location:') === 0) {
                    $location = trim(substr($headerLine, 9));
                }
                return strlen($headerLine);
            },
            CURLOPT_WRITEFUNCTION   => function ($ch, $chunk) use (&$body, &$overflow, $maxBytes) {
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
 * Check whether an archive file name has a publicly visible file record.
 *
 * In backend requests an authenticated backend user may also render files
 * they own (or any file for superadmins).
 *
 * @param string $name              File name inside the private archive
 * @param bool   $allowBackendOwner Allow backend owner/superadmin preview
 *
 * @return bool
 */
function phpwcms_archive_file_is_public($name, $allowBackendOwner = false) {
    static $cache = array();

    $name = (string)$name;
    if ($name === '' || $name !== basename(str_replace('\\', '/', $name)) || str_contains($name, "\0")) {
        return false;
    }

    $cache_key = ($allowBackendOwner ? '1' : '0') . ':' . strtolower($name);
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }

    if (!defined('PHPWCMS_DB_VERSION')) {
        require_once PHPWCMS_ROOT . '/include/inc_lib/dbcon.inc.php';
    }

    $hash = _dbEscape(cut_ext($name));
    $ext  = _dbEscape(which_ext($name));

    if ($allowBackendOwner && !defined('FEUSER_LOGIN_STATUS') && !empty($_SESSION['wcs_user_id'])) {
        $uid = (int)$_SESSION['wcs_user_id'];
        $sql = 'SELECT f_id FROM ' . DB_PREPEND . 'phpwcms_file WHERE f_hash=' . $hash . ' AND f_ext=' . $ext . ' AND f_trash=0';
        if (!phpwcms_file_binding_can_access_all()) {
            $sql .= ' AND ((f_public=1 AND f_aktiv=1) OR f_uid=' . $uid . ')';
        }
        $sql .= ' LIMIT 1';

        return $cache[$cache_key] = !empty(_dbQuery($sql));
    }

    $sql  = 'SELECT f_id FROM ' . DB_PREPEND . 'phpwcms_file WHERE ';
    $sql .= 'f_hash=' . $hash . ' AND ';
    $sql .= 'f_ext=' . $ext . ' AND ';
    $sql .= phpwcms_archive_visibility_sql(true) . ' LIMIT 1';

    return $cache[$cache_key] = !empty(_dbQuery($sql));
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

function saveUploadedFile($file, $target, $exttype = '', $imgtype = '', $rename = 0, $maxsize = 0) {
    // imgtype can be all exif_imagetype supported by your PHP install
    // see http://www.php.net/exif_imagetype
    $file_status = array(
        'status' => false,
        'error' => '',
        'name' => '',
        'tmp_name' => '',
        'size' => 0,
        'path' => '',
        'ext' => '',
        'rename' => '',
        'maxsize' => intval($maxsize),
        'error_num' => 0,
        'type' => '',
    );
    if (!isset($_FILES[$file]) || !is_uploaded_file($_FILES[$file]['tmp_name'])) {
        $file_status['error'] = 'Upload not defined';

        return $file_status;
    }
    list($file_status['name'], $file_status['ext'], $file_status['rename']) = upload_stored_name($_FILES[$file]['name']);
    $file_status['tmp_name'] = $_FILES[$file]['tmp_name'];
    $file_status['size'] = $_FILES[$file]['size'];
    $file_status['type'] = empty($_FILES[$file]['type']) || !is_mimetype_format($_FILES[$file]['type']) ? get_mimetype_by_extension($file_status['ext']) : $_FILES[$file]['type'];
    $file_status['path'] = $target;
    $file_status['maxsize'] = empty($file_status['maxsize']) ? $GLOBALS['phpwcms']['file_maxsize'] : $file_status['maxsize'];
    if (intval($file_status['size']) > $file_status['maxsize']) {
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
            $exif_imagetype = array(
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
                18 => 'webp'
            );
            if (!$data && !$exttype) {
                $file_status['error'] = 'Format' . ($file_status['ext'] ? ' *.' . $file_status['ext'] : '') . ' not supported (';
                $allowed = array();
                foreach ($imgtype as $value) {
                    if (($value = intval($value)) && isset($exif_imagetype[$value])) {
                        $allowed[] = '*.' . $exif_imagetype[$value];
                    }
                }
                $file_status['error'] .= implode(', ', $allowed) . ')';
                $file_status['error_num'] = 415;
                @unlink($_FILES[$file]['tmp_name']);

                return $file_status;
            } elseif ($data) {
                if (empty($exif_imagetype[$data[2]]) || !in_array($data[2], $imgtype)) {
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
        if (!in_array($file_status['ext'], $exttype)) {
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
                    $_temp_name = str_replace(array(':', '/', "\\", ' '), array('-', '-', '-', '_'), phpwcms_remove_accents($_temp_name));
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
                    $_temp_name = md5($_temp_name . ($file_status['ext'] ? '.' . $file_status['ext'] : ''));
                    break;
                case 7:
                    $_temp_name = shortHash($_temp_name . ($file_status['ext'] ? '.' . $file_status['ext'] : ''));
                    break;
            }
        }
        $file_status['rename'] = $_temp_name . ($file_status['ext'] ? '.' . $file_status['ext'] : '');
    }
    @umask(0);
    if (!@move_uploaded_file($_FILES[$file]['tmp_name'], $target . $file_status['rename'])) {
        if (!copy($_FILES[$file]['tmp_name'], $target . $file_status['rename'])) {
            $file_status['error'] = 'Saving uploaded file <b>' . html($file_status['name']) . '</b> to <b>' . html(str_replace(PHPWCMS_ROOT, '', $target . $file_status['rename'])) . '</b> failed';
            $file_status['error_num'] = 412;
            @unlink($_FILES[$file]['tmp_name']);

            return $file_status;
        }
    }
    @chmod($target . $file_status['rename'], 0644);
    $file_status['status'] = true;

    return $file_status;
}

function get_alnum_dashes($string, $remove_accents = false, $replace_space = '-', $allow_slashes = false) {
    $string = str_replace(array(' ', '?', ':', '&', '\\', ';', '#', '=', '+'), $replace_space, $string);
    if ($remove_accents) {
        $string = phpwcms_remove_accents($string);
        $string = preg_replace('/[^a-z0-9\-_\.' . ($allow_slashes ? '\/' : '') . ']/i', '', $string);
    } else {
        $string = preg_replace('/[^a-z0-9\x{00A0}-\x{D7FF}\x{F900}-\x{FDCF}\x{FDF0}-\x{FFEF}\-_\.' . ($allow_slashes ? '\/' : '') . ']/iu', '', $string);
    }

    return trim(preg_replace('/\-+/', $replace_space, $string), '._/' . $replace_space);
}

// Thanks to: http://quickwired.com/smallprojects/php_xss_filter_function.php
function xss_clean($val) {
    // remove all non-printable characters. CR(0a) and LF(0b) and TAB(9) are allowed
    // this prevents some character re-spacing such as <java\0script>
    // note that you have to handle splits with \n, \r, and \t later since they *are* allowed in some inputs
    $val = preg_replace('/([\x00-\x08][\x0b-\x0c][\x0e-\x20])/', '', $val);
    // straight replacements, the user should never need these since they're normal characters
    // this prevents like <IMG SRC=&#X40&#X61&#X76&#X61&#X73&#X63&#X72&#X69&#X70&#X74&#X3A&#X61&#X6C&#X65&#X72&#X74&#X28&#X27&#X58&#X53&#X53&#X27&#X29>
    $search = 'abcdefghijklmnopqrstuvwxyz';
    $search .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $search .= '1234567890!@#$%^&*()';
    $search .= '~`";:?+/={}[]-_|\'\\';
    for ($i = 0; $i < strlen($search); $i++) {
        // ;? matches the ;, which is optional
        // 0{0,7} matches any padded zeros, which are optional and go up to 8 chars
        // &#x0040 @ search for the hex values
        $val = preg_replace('/(&#[x|X]0{0,8}' . dechex(ord($search[$i])) . ';?)/i', $search[$i], $val); // with a ;
        // &#00064 @ 0{0,7} matches '0' zero to seven times
        $val = preg_replace('/(&#0{0,8}' . ord($search[$i]) . ';?)/', $search[$i], $val); // with a ;
    }
    // now the only remaining whitespace attacks are \t, \n, and \r
    $ra1 = array(
        'javascript',
        'vbscript',
        'expression',
        'applet',
        'meta',
        'xml',
        'blink',
        'link',
        'style',
        'script',
        'embed',
        'object',
        'iframe',
        'frame',
        'frameset',
        'ilayer',
        'layer',
        'bgsound',
        'title',
        'base',
    );
    $ra2 = array(
        'onabort',
        'onactivate',
        'onafterprint',
        'onafterupdate',
        'onbeforeactivate',
        'onbeforecopy',
        'onbeforecut',
        'onbeforedeactivate',
        'onbeforeeditfocus',
        'onbeforepaste',
        'onbeforeprint',
        'onbeforeunload',
        'onbeforeupdate',
        'onblur',
        'onbounce',
        'oncellchange',
        'onchange',
        'onclick',
        'oncontextmenu',
        'oncontrolselect',
        'oncopy',
        'oncut',
        'ondataavailable',
        'ondatasetchanged',
        'ondatasetcomplete',
        'ondblclick',
        'ondeactivate',
        'ondrag',
        'ondragend',
        'ondragenter',
        'ondragleave',
        'ondragover',
        'ondragstart',
        'ondrop',
        'onerror',
        'onerrorupdate',
        'onfilterchange',
        'onfinish',
        'onfocus',
        'onfocusin',
        'onfocusout',
        'onhelp',
        'onkeydown',
        'onkeypress',
        'onkeyup',
        'onlayoutcomplete',
        'onload',
        'onlosecapture',
        'onmousedown',
        'onmouseenter',
        'onmouseleave',
        'onmousemove',
        'onmouseout',
        'onmouseover',
        'onmouseup',
        'onmousewheel',
        'onmove',
        'onmoveend',
        'onmovestart',
        'onpaste',
        'onpropertychange',
        'onreadystatechange',
        'onreset',
        'onresize',
        'onresizeend',
        'onresizestart',
        'onrowenter',
        'onrowexit',
        'onrowsdelete',
        'onrowsinserted',
        'onscroll',
        'onselect',
        'onselectionchange',
        'onselectstart',
        'onstart',
        'onstop',
        'onsubmit',
        'onunload',
    );
    $ra = array_merge($ra1, $ra2);
    $found = true; // keep replacing as long as the previous round replaced something
    while ($found == true) {
        $val_before = $val;
        for ($i = 0; $i < count($ra); $i++) {
            $pattern = '/';
            for ($j = 0; $j < strlen($ra[$i]); $j++) {
                if ($j > 0) {
                    $pattern .= '(';
                    $pattern .= '(&#[x|X]0{0,8}([9][a][b]);?)?';
                    $pattern .= '|(&#0{0,8}([9][10][13]);?)?';
                    $pattern .= ')?';
                }
                $pattern .= $ra[$i][$j];
            }
            $pattern .= '/i';
            $replacement = substr($ra[$i], 0, 2) . '<x>' . substr($ra[$i], 2); // add in <> to nerf the tag
            $val = preg_replace($pattern, $replacement, $val); // filter out the hex tags
            if ($val_before == $val) {
                // no replacements were made, so exit the loop
                $found = false;
            }
        }
    }

    return $val;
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

    static $purifiers = array();
    $id_prefix = (string)$id_prefix;
    if (!isset($purifiers[$id_prefix])) {
        $config = \HTMLPurifier_Config::createDefault();
        // included pages and imported feeds rely on in-page anchors and
        // new-tab links; keep IDs free of names that scripts resolve globally
        $config->set('Attr.EnableID', true);
        // case-insensitive: IDBlacklist itself matches names exactly
        $config->set('Attr.IDBlacklistRegexp', '/^(?:alert|all|cookie|defaultstatus|document|event|forms|frames|history|location|name|origin|parent|self|status|top|window)$/i');
        $config->set('Attr.AllowedFrameTargets', array('_blank', '_self', '_parent', '_top'));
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
            static function (array $match) use ($id_prefix) {
                return 'href=' . $match[1] . '#' . $id_prefix . $match[2] . $match[1];
            },
            $html
        );
    }

    return $html;
}

function sanitize_multiple_emails($string) {
    $string = preg_replace('/\s|\,]/', ';', $string);
    $string = convertStringToArray($string, ';');
    return implode(';', $string);
}

function checkLogin($mode = 'REDIRECT') {
    $sql = "UPDATE " . DB_PREPEND . "phpwcms_userlog SET logged_in=0, logged_change=" . _dbEscape(time()) . " ";
    $sql .= "WHERE logged_in=1 AND (" . time() . "-logged_change) > " . intval($GLOBALS['phpwcms']["max_time"]);
    _dbQuery($sql, 'UPDATE');
    checkLoginCount();
    if (empty($_SESSION['wcs_user']) || empty($_SESSION['PHPWCMS_BROWSER_HASH']) || $_SESSION['PHPWCMS_BROWSER_HASH'] !== $GLOBALS['phpwcms']['USER_AGENT']['hash']) {
        $_SESSION = array();
        @session_destroy();
        if (!empty($_SERVER['QUERY_STRING'])) {
            $ref_url = '?ref=' . rawurlencode(PHPWCMS_URL . 'phpwcms.php?' . xss_clean($_SERVER['QUERY_STRING']));
        } else {
            $ref_url = '';
        }
        if ($mode === 'REDIRECT') {
            // check again if user was logged in and this is a valid redirect request
            $sql = 'SELECT COUNT(*)  FROM ' . DB_PREPEND . 'phpwcms_userlog WHERE ';
            $sql .= "logged_ip=" . _dbEscape(PHPWCMS_GDPR_MODE ? getAnonymizedIp() : getRemoteIP()) . " AND ";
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
    $sql = "UPDATE " . DB_PREPEND . "phpwcms_userlog SET logged_change=" . _dbEscape(time()) . ", logged_in=0 ";
    $sql .= "WHERE logged_user=" . _dbEscape($_SESSION["wcs_user"]) . " AND logged_in=1";
    _dbQuery($sql, 'UPDATE');
    $_SESSION = array();
    @session_destroy();
    $login_url = PHPWCMS_URL . get_login_file();
    $get_parameter = array();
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
        $text = str_replace(array('[/p][p]', '[p]', '[/p]', '[br]'), array("</p>\n<p>", '<p>', '</p>', "<br />\n"), $text);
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
    if ($mode == 'basic') {
        $search = array(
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
        );
        $replace = array(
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
            '<span class="nowrap">',
            '</span>',
        );

        return str_replace($search, $replace, $text);
    }
    $search = array();
    $replace = array();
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
    $replace[22] = '<span class="nowrap">$1</span>';
    $search[23] = '/\[blockquote\](.*?)\[\/blockquote\]/is';
    $replace[23] = '<blockquote>$1</blockquote>';

    return preg_replace($search, $replace, $text);
}

function render_bbcode_url($text) {
    if ($text === '') {
        return $text;
    }
    $text = preg_replace_callback(array('/\[url=([^ ]+)(.*?)\](.*?)\[\/url\]/', '/\[a=([^ ]+)(.*?)\](.*?)\[\/a\]/'), 'get_bbcode_ahref', $text);
    // Fallback for URL parameter having =[http://
    if (str_contains($text, '=[')) {
        $text = str_replace('=[[', '=####[#[####', $text);
        $text = str_replace('=[', '=####[####', $text);
        $text = preg_replace_callback('/\[(http|https|ftp):\/\/([^ ]+)(.*?)\]/', 'get_link_ahref', $text);
        $text = str_replace('=####[#[####', '=[[', $text);
        $text = str_replace('=####[####', '=[', $text);
    } else {
        $text = preg_replace_callback('/\[(http|https|ftp):\/\/([^ ]+)(.*?)\]/', 'get_link_ahref', $text);
    }

    return $text;
}

function get_bbcode_ahref($match) {
    $href = empty($match[1]) ? '#' : xss_clean($match[1]);
    $target = trim($match[2]) == '' ? '' : ' target="' . trim($match[2]) . '"';
    $text = empty($match[3]) ? $href : $match[3];

    return '<a href="' . $href . '"' . $target . '>' . $text . '</a>';
}

function get_link_ahref($match) {
    $href = empty($match[2]) ? '#' : xss_clean($match[2]);
    $text = empty($match[3]) ? $href : trim($match[3]);

    return '<a href="' . $match[1] . '://' . $href . '" target="_blank">' . $text . '</a>';
}

function strip_bbcode($text) {
    $text = str_replace(array('[br]', '[BR]'), ' ', $text);
    $text = preg_replace('|[[\/\!]*?[^\[\]]*?]|si', '', $text);
    $text = preg_replace('/\s\s+/', ' ', $text);

    return $text;
}

/**
 * Convert short file size (100M) to bytes
 */
function getBytes($size) {
    if (is_numeric($size)) {
        return $size;
    } elseif ($size) {
        $_unit = array(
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
        );
        $size = trim($size);
        foreach ($_unit as $key => $value) {
            if (preg_match('/.*?' . $key . '$/i', $size)) {
                $num = trim(preg_replace('/(.*?)' . $key . '$/i', '$1', $size));

                return ceil($num * $value);
            }
        }
    }

    return $size == false ? 0 : floatval($size);
}

/**
 * Try to calculate the memory necessary to
 * handle the image in RAM to avoid
 * errors based on memory limit.
 */
function getRealImageSize($imginfo) {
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
    $name = str_replace(array(' ', '/', '\\', '#', '+', ':', '.'), array('_', '-', '-', '_', '-', '-', '-'), $name);
    $name = preg_replace('/[^a-zA-Z0-9\-_]/', '', $name);
    $name = preg_replace('/^\d+/', '', $name);

    return $name;
}

/**
 * Try alternative way to test for bool value
 *
 * @param mixed
 * @param bool
 */
function phpwcms_boolval($BOOL, $STRICT = false) {
    if (function_exists('boolval')) {
        return boolval($BOOL);
    }
    if (is_string($BOOL)) {
        $BOOL = strtoupper($BOOL);
    }
    // no strict test, check only against false bool
    if (!$STRICT && in_array($BOOL, array(false, 0, null, 'FALSE', 'NO', 'N', 'OFF', '0'), true)) {
        return false;
        // strict, check against true bool
    } elseif ($STRICT && in_array($BOOL, array(true, 1, 'TRUE', 'YES', 'Y', 'ON', '1'), true)) {
        return true;
    }

    // let PHP decide
    return (bool)$BOOL;
}

// sanitize a text for nice URL/alias or whatever
function uri_sanitize($text) {
    $text = str_replace(array('[br]', '__', '[b]', '[/b]', '[i]', '[/i]'), ' ', $text); // cleanup special bbcode and __
    $text = get_alnum_dashes($text, !PHPWCMS_ALIAS_UTF8, '-', PHPWCMS_ALIAS_WSLASH);
    $text = trim($text);
    if ($text !== '') {
        $text = trim(preg_replace('/\-\-+/', '-', $text), '-');
        $text = trim(preg_replace('/__+/', '_', $text), '_');
        if (PHPWCMS_ALIAS_WSLASH) {
            $text = trim(preg_replace('/\/+/', '/', $text), '/');
            $text = preg_replace('/\-\/\-/', '/', $text);
        }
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
    } elseif (!is_numeric($value)) {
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
    // Fix a href
    $pattern = "/<a([^>]*) href=\"([^http|ftp|https|mailto|tel|fax|###DELETE_LINK###|###SITE_URL###][^\"]*)\"/";
    $replace = "<a\${1} href=\"" . $base . "\${2}\"";
    $text = preg_replace($pattern, $replace, $text);
    // Fix img src
    $pattern = "/<img([^>]*) src=\"([^http|ftp|https][^\"]*)\"/";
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
 * @param null $inline
 *
 * @return string
 */
function rel_download($hash = '', $filename = '', $countonly = false, $htmlencode = true, $inline = null) {
    $href = '';
    $get = array();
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
