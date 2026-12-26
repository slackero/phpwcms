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

// Overwrite some defaults
if(!isset($phpwcms['set_article_active'])) {
    $phpwcms['set_article_active'] = 1;
}
if(!isset($phpwcms['set_category_active'])) {
    $phpwcms['set_category_active'] = 1;
}
if(!isset($phpwcms['set_file_active'])) {
    $phpwcms['set_file_active'] = 1;
}
if(!isset($phpwcms['set_news_active'])) {
    $phpwcms['set_news_active'] = 1;
}
if(isset($phpwcms['set_sociallink']) && is_array($phpwcms['set_sociallink'])) {
    $phpwcms['set_sociallink'] = array_merge(array('article' => false, 'articlecat' => false, 'news' => false, 'shop' => false, 'render' => true), $phpwcms['set_sociallink']);
} else {
    $phpwcms['set_sociallink'] = array('article' => false, 'articlecat' => false, 'news' => false, 'shop' => false, 'render' => true);
}

//new function to build file icons
function ext_icon_map() {
  // single source for file extension -> FontAwesome icon name
  static $map = null;
  if($map === null) {
    $map = array();
    $groups = array(
      'file-image'      => array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'heic', 'tif', 'tiff', 'bmp', 'pic', 'psd', 'eps', 'ai', 'svg', 'ps'),
      'file-code'       => array('html', 'htm', 'xml', 'ini', 'sql', 'db', 'css', 'js', 'php', 'json'),
      'file-pdf'        => array('pdf'),
      'file-archive'    => array('zip', 'rar', '7z', 's7z', 'dmg', 'bz2', 'gz', 'tar', 'tgz'),
      'file-audio'      => array('mp3', 'wav', 'aac', 'flac', 'm4a', 'm4b', 'wma', 'ra', 'ram', 'rpm', 'au', 'aif', 'aiff', 'caf', 'mid', 'midi', 'ogg', 'oga', 'opus', 'f4a', 'f4b'),
      'file-video'      => array('mkv', 'webm', 'avi', '3gp', 'vob', 'ogv', 'mov', 'qt', 'wmv', 'mpg', 'mpeg', 'mp4', 'm4v', 'm4p', 'flv', 'f4v', 'f4p'),
      'file-powerpoint' => array('ppt', 'pptx', 'odp', 'sxi', 'key'),
      'file-word'       => array('doc', 'docx', 'odt', 'odm', 'sxw', 'rtf', 'pages'),
      'file-excel'      => array('xls', 'xlsx', 'ods', 'sxc', 'csv', 'numbers'),
      'file-text'       => array('odg', 'odf', 'odc', 'odb', 'txt')
    );
    foreach($groups as $faicon => $exts) {
      foreach($exts as $e) {
        $map[$e] = $faicon;
      }
    }
  }
  return $map;
}

function ext_icon($ext) {
  $map = ext_icon_map();
  return isset($map[$ext]) ? $map[$ext] : 'file';
}

/**
 * Invalidate cached frontend structure
 */
function update_cache() {
    if (function_exists('_setConfig')) {
        _setConfig('structure_array_vmode_all', '', 'frontend_render', 1);
        _setConfig('structure_array_vmode_editor', '', 'frontend_render', 1);
        _setConfig('structure_array_vmode_admin', '', 'frontend_render', 1);
    }
}

/**
 * Javascript forwarding
 *
 * @throws JsonException
 */
function forward_to($to, $link, $time=2500) {
    if($to) {
        echo '<script>';
        echo 'setTimeout(function(){document.location.href=' . json_encode((string)$link, JSON_THROW_ON_ERROR) . ';}, ' . (int)$time . ');';
        echo '</script>';
    }
}

function subnavtext($text, $link, $is, $should, $getback=1, $js='') {
    //generate ul based subnavigation based on text
    $sn = '';
    if ($is == $should) {
        $sn .= '<li class="subnavactive"><a href="' . $link . '">' . $text . '</a></li>';
    } else {
        $sn .= '<li class="subnavinactive"><a href="' . $link . '" ' . $js . '>' . $text . '</a></li>';
    }
    if (!$getback) {
        return $sn;
    }

    echo $sn;

    return null;
}

function subnavtextext($text, $link, $target='_blank', $getback=1) {
    //generate ul based subnavigation based on text and links to new page
    $sn = '<li class="subnavinactive"><a href="' . $link . '" target="' . $target . '" >' . $text . '</a></li>';

    if (!$getback) {
        return $sn;
    }
    echo $sn;
}

/**
 * check_image_extension function.
 *
 * @access public
 * @param mixed $file
 * @param string $filename (default: '')
 * @param mixed &$file_image_size
 * @return string
 */
function check_image_extension($file, $filename, &$file_image_size) {

    $result = false;
    if(empty($file_image_size[2])) {
        $file_image_size = getimagesize($file);
    }

    if(!empty($file_image_size[2])) {

        if($filename === '') {
            $filename = basename($file);
        }

        switch($file_image_size[2]) {
            case  1: $result = 'gif'; break;
            case  2: $result = 'jpg'; break;
            case  3: $result = 'png'; break;
            case  4: $result = 'swf'; break;
            case  5: $result = 'psd'; break;
            case  6: $result = 'bmp'; break;
            case  7:                         //(intel byte order),
            case  8: $result = 'tif'; break; //(motorola byte order),
            case  9: $result = 'jpc'; break;
            case 10: $result = 'jp2'; break;
            case 11: $result = 'jpx'; break;
            case 12: $result = 'jb2'; break;

            case 13: // there is a problem in some cases swf -> swc ? why ever!
                     // do an additional extension check and compare against swf
                     $result = strtolower(which_ext($filename)) === 'swf' ? 'swf' : 'swc';
                     break;

            case 14: $result = 'iff'; break;

            case 15: // there seems to be a problem with getimagesize and Quicktime VR
                     // mov -> wmbf ? why ever!
                     // do an additional extension check and compare against mov
                     $result = strtolower(which_ext($filename)) === 'mov' ? 'mov' : 'wbmp';
                     break;

            case 16: $result = 'xbm'; break;
            case 18:
            case 32: $result = 'webp'; break;
            case 19: $result = 'avif'; break;
        }
    }

    return $result;
}

function getParentStructArray($structID) {

    $result = _dbQuery("SELECT * FROM ".DB_PREPEND."articlecat WHERE acat_id=".intval($structID)." LIMIT 1");

    if(isset($result[0]['acat_id'])) {
        return $result[0];
    }

    return $GLOBALS['indexpage'];
}

/*
 * Get sort value for an article based on category
 */
function getArticleSortValue($cat_id=0) {

    $cat_id = (int) $cat_id;

    $sql = 'SELECT COUNT(article_id) AS cnt, MAX(article_sort) AS max_sort FROM ' . DB_PREPEND . 'article ' .
           'WHERE article_cid = ' . $cat_id . ' AND article_deleted = 0';
    $result = _dbQuery($sql);

    $count    = isset($result[0]['cnt']) ? (int) $result[0]['cnt'] : 0;
    $max_sort = isset($result[0]['max_sort']) ? (int) $result[0]['max_sort'] : 0;

    $count = ($count + 1) * 10;

    return max($count, $max_sort + 10);
}

/*
 * Make a re-sort for given structure ID and
 * return new sorted articles as array
 */
function getArticleReSorted($cat_id, $ordered_by) {

    // get all articles including deleted and update sorting
    // in correct sort order by adding sort + 10
    $cat_id             = (int) $cat_id;
    $sort               = 10;
    $sort_multiply_by   = 1;
    $count_article      = 0;
    $article            = array();
    $ao                 = get_order_sort($ordered_by);

    $sql  = 'SELECT article_id, article_cid, article_title, article_aktiv, article_uid, ' .
            "date_format(article_tstamp, '%Y-%m-%d %H:%i:%s') AS article_date, article_sort, article_deleted, article_tstamp " .
            'FROM ' . DB_PREPEND . 'article ' .
            'WHERE article_cid = ' . $cat_id . ' ORDER BY ' . $ao[2];

    $result = _dbQuery($sql);

    if(!empty($result) && is_array($result)) {

        // now check if it's sorted manually and DESC
        // then sort has to be lowered by -10
        if($ao[0] === 0 && $ao[1] === 1) {
            $sort = (count($result) + 1) * 10;
            $sort_multiply_by = -1;
        }

        $ids   = array();
        $cases = array();

        // take all entries and build new array with it
        foreach($result as $row) {

            $row_id  = (int) $row['article_id'];
            $ids[]   = $row_id;
            $cases[] = 'WHEN ' . $row_id . ' THEN ' . $sort;

            // add entry to the returning array only for article_deleted=0
            // drops all deleted articles or articles having another status
            if(empty($row['article_deleted'])) {
                $row['article_sort']     = $sort;
                $article[$count_article] = $row;
                $count_article++;
            }

            // count sort up by 10
            $sort += (10 * $sort_multiply_by);
        }

        if(!empty($ids)) {
            $update_sql = 'UPDATE ' . DB_PREPEND . 'article SET ' .
                          'article_sort = CASE article_id ' . implode(' ', $cases) . ' END, ' .
                          'article_tstamp = article_tstamp ' .
                          'WHERE article_id IN (' . implode(',', $ids) . ')';
            _dbQuery($update_sql, 'UPDATE');
        }
    }

    return $article;
}

/**
 * Article ownership is enforced by default. Setting
 * $phpwcms['article_ownership'] = 0 restores the previous shared editing
 * behavior, where every backend user may write every article.
 */
function article_ownership_enabled() {
    return !isset($GLOBALS['phpwcms']['article_ownership']) || !empty($GLOBALS['phpwcms']['article_ownership']);
}

/**
 * Editors in the `artall` usergroup share the main editor rights and may
 * write every article, not only the ones they own. Administrators always may.
 */
function has_article_edit_all_permission() {
    if(!article_ownership_enabled()) {
        return true;
    }
    if(!empty($_SESSION['wcs_user_admin'])) {
        return true;
    }
    return function_exists('has_admin_permission') && has_admin_permission('artall');
}

/**
 * Whether the current user may submit the article form. Used to render the
 * form read-only; the POST handlers enforce the same rule.
 */
function article_is_writable_by_current_user($article_uid) {
    if(has_article_edit_all_permission()) {
        return true;
    }
    $article_uid = (int) $article_uid;
    $session_uid = (int) ($_SESSION['wcs_user_id'] ?? 0);
    if($article_uid < 1 || $session_uid < 1) {
        return false;
    }
    return $article_uid === $session_uid;
}

/**
 * SQL restriction that limits an article write to articles owned by the user.
 * Administrators are not restricted.
 */
function article_owner_restriction($user_id, $allows_all, $column = null) {
    if($allows_all) {
        return '';
    }
    if($column === null) {
        $column = DB_PREPEND . 'article.article_uid';
    }
    return ' AND ' . $column . ' = ' . (int) $user_id;
}

/**
 * SQL restriction that limits a content part write to content parts of
 * articles owned by the user. Administrators are not restricted.
 */
function articlecontent_owner_restriction($user_id, $allows_all) {
    if($allows_all) {
        return '';
    }
    return ' AND ' . DB_PREPEND . 'articlecontent.acontent_aid IN (SELECT article_id FROM ' .
           DB_PREPEND . 'article WHERE article_uid = ' . (int) $user_id . ')';
}

/**
 * Resolve the article owner for a save. Editing never transfers ownership:
 * unless an admin submits a different owner, an existing article keeps the
 * owner stored in the database, a new article belongs to its creator.
 */
function article_owner_on_save($article_id, $posted_uid, $session_uid, $is_admin) {
    $article_id  = (int) $article_id;
    $posted_uid  = is_scalar($posted_uid) ? (int) $posted_uid : 0;
    $session_uid = (int) $session_uid;
    if($is_admin && $posted_uid > 0) {
        return $posted_uid;
    }
    if($is_admin && $article_id > 0) {
        $row = _dbGet('article', 'article_uid', 'article_id=' . $article_id, '', '', 1);
        if(!empty($row[0]['article_uid'])) {
            return (int) $row[0]['article_uid'];
        }
    }
    return $session_uid;
}

/**
 * Check whether the article exists and belongs to the user.
 */
function article_owned_by_user($article_id, $user_id) {
    $article_id = (int) $article_id;
    $user_id    = (int) $user_id;
    if($article_id < 1 || $user_id < 1) {
        return false;
    }
    $row = _dbGet(
        'article',
        'article_id',
        'article_id=' . $article_id . ' AND article_deleted=0 AND article_uid=' . $user_id,
        '',
        '',
        1
    );
    return !empty($row[0]['article_id']);
}

function phpwcmsversionCheck() {
    global $phpwcms;
    global $BL;

    if(empty($phpwcms['version_check'])) {
        $version = '<div class="versioncheck">';
        $version .= '<h1>' . $BL['Version_information'] . '</h1>';
        $version .= '<p class="alert alert-info">';
        $version .= sprintf($BL['Current_version_info'], PHPWCMS_VERSION . ' ('. PHPWCMS_RELEASE_DATE. ', r' . PHPWCMS_REVISION . ')');
        $version .= '</p>';
        $version .= '</div>';

        return $version;
    }

    if(!empty($_SESSION['phpwcms_version_check'])) {
        return $_SESSION['phpwcms_version_check'];
    }

    // Check for new version
    $errno          = 0;
    $errstr         = '';
    $version_info   = '';
    $get_info       = false;
    $has_sockets    = false;

    $identify  = '?version='.rawurlencode(PHPWCMS_VERSION.' '.str_replace('/', '', PHPWCMS_RELEASE_DATE));
    $identify .= '&hash='.md5($_SERVER['REQUEST_URI']);
    $identify .= '&url='.rawurlencode(PHPWCMS_URL);
    $identify .= '&revision='.rawurlencode(PHPWCMS_REVISION);

    if(function_exists('fsockopen')) {
        $has_sockets = true;
        if($fsock = @fsockopen('ssl://www.phpwcms.org', 443, $errno, $errstr, 10)) {
            @fputs($fsock, "GET /versioncheck/".$identify." HTTP/1.1\r\n");
            @fputs($fsock, "Host: www.phpwcms.org\r\n");
            @fputs($fsock, "Connection: close\r\n\r\n");

            $response_header = '';
            while (!@feof($fsock)) {
                if($get_info) {
                    $version_info .= @fread($fsock, 1024);
                } else {
                    $line = @fgets($fsock, 1024);
                    $response_header .= $line;
                    if ($line === "\r\n") {
                        $get_info = true;
                    }
                }
            }
            @fclose($fsock);

            if (preg_match('/^HTTP\/1\.[01]\s+(\d+)/i', $response_header, $status_match)) {
                $status_code = intval($status_match[1]);
                if ($status_code !== 200) {
                    $errstr = 'HTTP Error ' . $status_code;
                    $get_info = false;
                }
            }
        }
    }

    if(!$get_info && function_exists('file_get_contents') && ini_get('allow_url_fopen')) {
        $has_sockets = true;
        $context = stream_context_create([
            'http' => [
                'ignore_errors' => true,
                'timeout' => 10,
                'header' => 'User-Agent: phpwcms/' . PHPWCMS_VERSION . "\r\n"
            ]
        ]);
        $version_info = @file_get_contents('https://www.phpwcms.org/versioncheck/'.$identify, false, $context);
        if ($version_info !== false) {
            $get_info = true;
            $response_headers = http_get_last_response_headers() ?? [];
            if (
                isset($response_headers[0])
                && preg_match('/^HTTP\/1\.[01]\s+(\d+)/i', $response_headers[0], $status_match)
            ) {
                $status_code = (int)$status_match[1];
                if ($status_code !== 200) {
                    $errstr = 'HTTP Error ' . $status_code;
                    $get_info = false;
                }
            }
        } else {
            $errstr = 'file_get_contents failed';
        }
    }

    if($get_info && preg_match('/.*BEGIN -->(.+)<!-- END.*/s', $version_info, $match)) {
        $version_info       = explode(LF, $match[1]);
        if(count($version_info) < 3) {
            return '<p class="error">' . sprintf($BL['Connect_socket_error'], 'invalid version check response') . '</p>';
        }
        $latest_version     = trim($version_info[0]);
        $latest_revdate     = trim($version_info[1]);
        $latest_revision    = (int)trim($version_info[2]);
        $latest_time        = strtotime($latest_revdate.' 00:00:00');
        $version_time       = strtotime(PHPWCMS_RELEASE_DATE.' 00:00:00');

        if($latest_revision <= $phpwcms['revision'] || $latest_time <= $version_time)   {
            $version_info  = '<p class="valid">' . $BL['Version_up_to_date'] . '</p>';
        } else {
            $version_info  = '<p class="error">' . $BL['Version_not_up_to_date'] . '</p>';
        }

        if($latest_time > $version_time) {
            $mark_date_prefix = '<span class="error">';
            $mark_date_suffix = '</span>';
        } elseif($latest_time < $version_time) {
            $mark_date_prefix = '<span class="valid">';
            $mark_date_suffix = '</span>';
        } else {
            $mark_date_prefix = '';
            $mark_date_suffix = '';
        }

        if($latest_revision > $phpwcms['revision']) {
            $mark_rev_prefix = '<span class="error">';
            $mark_rev_suffix = '</span>';
        } elseif($latest_revision < $phpwcms['revision']) {
            $mark_rev_prefix = '<span class="valid">';
            $mark_rev_suffix = '</span>';
        } else {
            $mark_rev_prefix = '';
            $mark_rev_suffix = '';
        }

        $version_info .= '<p>' . sprintf($BL['Latest_version_info'], $latest_version.' ('.$latest_revdate.', r'.$latest_revision.')'). '<br />';
        $version_info .= sprintf($BL['Current_version_info'], $mark_rev_prefix.PHPWCMS_VERSION.$mark_rev_suffix.' ('.$mark_date_prefix.PHPWCMS_RELEASE_DATE.$mark_date_suffix.', r'.PHPWCMS_REVISION.')') . '</p>';

    } elseif ($errstr) {
        $version_info = '<p class="error">' . sprintf($BL['Connect_socket_error'], $errstr) . '</p>';
    } elseif (!$has_sockets) {
        $version_info = '<p>' . $BL['Socket_functions_disabled'] . '</p>';
    } else {
        $version_info = '<p class="error">' . sprintf($BL['Connect_socket_error'], 'Invalid response format') . '</p>';
    }

    $_SESSION['phpwcms_version_check'] = '<div class="versioncheck"><h1>'.$BL['Version_information'].'</h1> '.$version_info.'</div>';

    return $_SESSION['phpwcms_version_check'];
}

function createOptionTransferSelectList($id, $leftData, $rightData, $option = array()) {
    // used to create
    global $BL;

    $id_left                = $id.'_left';
    $id_right               = $id.'_right';
    $id_left_box            = $id_left.'list';
    $id_right_box           = $id_right.'list';
    $option_object          = generic_string(4, 4);

    $table                  = '';

    $option['rows']         = empty($option['rows']) || !intval($option['rows']) ? 5 : $option['rows'];
    $option['delimeter']    = empty($option['delimeter']) ? ',' : $option['delimeter'];
    $option['encode']       = !(isset($option['encode']) && $option['encode'] === false);
    $option['style']        = empty($option['style']) ? '' : ' style="'.$option['style'].'"';
    $option['class']        = empty($option['class']) ? ' class="#SIDE#"' : ' class="#SIDE# '.$option['class'].' form-control form-control-sm mb-1"';
    $option['formname']     = empty($option['formname']) ? 'document.forms[0]' : 'document.getElementById(\''.$option['formname'].'\')';
    $table .= '<div class="row">';
    // left select list
    $table .= '<div class="col"><select class="form-select" name="'.$id_left_box.'" id="'.$id_left_box.'" size="'.$option['rows'].'" multiple="multiple"';
    $table .= $option['style'].str_replace('#SIDE#', 'leftSide', $option['class']).' ondblclick="'.$option_object.'.transferRight()">';
    if(!empty($leftData) && is_array($leftData)) {
        foreach($leftData as $key => $value) {
            $table .= '<option value="'.html($key).'">'.html($value).'</option>';
        }
    }
    $table .= '</select>';
    $table .= '<div class="btn btn-sm btn-secondary me-1" onclick="moveOptionUp('.$option['formname'].'.'.$id_left_box.');'.$option_object.'.update();"><i class="fa-solid fa-angle-up fa-fw" aria-hidden="true"></i></div>';
    $table .= '<div class="btn btn-sm btn-secondary me-1" onclick="moveOptionDown('.$option['formname'].'.'.$id_left_box.');'.$option_object.'.update();"><i class="fa-solid fa-angle-down fa-fw" aria-hidden="true"></i></div>';
    $table .= '<div class="btn btn-sm btn-secondary me-1" data-bs-toggle="tooltip" title="'.html($BL['be_admin_struct_remove_this']).'" onclick="'.$option_object.'.transferRight();"><i class="fa-solid fa-angle-right fa-fw" aria-hidden="true"></i></div>';
    $table .= '<div class="btn btn-sm btn-secondary" data-bs-toggle="tooltip" title="'.html($BL['be_admin_struct_remove_all']).'" onclick="'.$option_object.'.transferAllRight();"><i class="fa-solid fa-angle-double-right fa-fw" aria-hidden="true"></i></div>';
    $table .= '</div>';

    // right select list
    $table .= '<div class="col"><select class="form-select" name="'.$id_right_box.'" id="'.$id_right_box.'" size="'.$option['rows'].'" multiple="multiple"';
    $table .= $option['style'].str_replace('#SIDE#', 'rightSide', $option['class']).' ondblclick="'.$option_object.'.transferLeft()">';
    if(!empty($rightData) && is_array($rightData)) {
        foreach($rightData as $key => $value) {
            $table .= '<option value="'.html($key).'">'.html($value).'</option>';
        }
    }
    $table .= '</select>';
    $table .= '<div class="btn btn-sm btn-secondary me-1" data-bs-toggle="tooltip" title="'.html($BL['be_admin_struct_adduser_all']).'" onclick="'.$option_object.'.transferAllLeft();"><i class="fa-solid fa-angle-double-left fa-fw" aria-hidden="true"></i></div>';
    $table .= '<div class="btn btn-sm btn-secondary" data-bs-toggle="tooltip" title="'.html($BL['be_admin_struct_adduser_this']).'" onclick="'.$option_object.'.transferLeft();"><i class="fa-solid fa-angle-left fa-fw" aria-hidden="true"></i></div>';
    $table .= '</div></div>';

    $table .= '<input type="hidden" name="'.$id_left.'" id="'.$id_left.'" value="" />';
    $table .= '<input type="hidden" name="'.$id_right.'" id="'.$id_right.'" value="" />';

    $table .= '<script type="text/javascript">'.LF;
    $table .= ' var '.$option_object.' = new OptionTransfer("'.$id_left_box.'","'.$id_right_box.'");'.LF;
    $table .= ' '.$option_object.'.setAutoSort(false);'.LF;
    $table .= ' '.$option_object.'.setDelimiter('.json_encode((string)$option['delimeter']).');'.LF;
    $table .= ' '.$option_object.'.saveNewLeftOptions("'.$id_left.'");'.LF;
    $table .= ' '.$option_object.'.saveNewRightOptions("'.$id_right.'");'.LF;
    $table .= ' '.$option_object.'.init('.$option['formname'].');'.LF;
    $table .= '</script>'.LF;

    return $table;
}

function countNewsletterRecipients($target) {
    // try to count all recipients for special newsletter
    // recipients without explicit subscription count as subscribed to every newsletter
    $counter = _dbQuery('SELECT COUNT(*) FROM '.DB_PREPEND.'address WHERE address_verified=1 AND (address_subscription = "" OR address_subscription IS NULL)', 'COUNT');

    $target = array_map('intval', is_array($target) ? $target : []);
    if (count($target)) {
        $recipients = _dbQuery('SELECT address_subscription FROM '.DB_PREPEND.'address WHERE address_verified=1 AND address_subscription IS NOT NULL AND address_subscription != ""');
        foreach ($recipients as $value) {
            $subscription = @unserialize($value['address_subscription'], ['allowed_classes' => false]);
            if (is_array($subscription) && count($subscription)) {
                foreach ($subscription as $subscr) {
                    if (in_array(intval($subscr), $target)) {
                        $counter++;
                        break;
                    }
                }
            } else {
                $counter++;
            }
        }
    }
    return $counter;
}

/**
 * Render content part select option tags
 *
 * @param mixed $value Content part ID, empty string, or null
 * @param string $text Option label
 * @param string|int $selected Currently selected content part ID
 * @param string $module Custom module / content part key
 * @param bool|string $action Control action: true/'reset' to reset, 'selected' to get selected index
 * @return string|int
 */
function getContentPartOptionTag($value = '', $text = '', $selected = '', $module = '', $action = false) {
    static $counter = 0;
    static $selected_index = 0;

    // Reset state before building a new select list
    if ($action === true || $action === 'reset') {
        $counter = 0;
        $selected_index = 0;
        return '';
    }

    // Retrieve the matching selected index
    if ($action === 'selected' || $action === 'get_selected') {
        return $selected_index;
    }

    $result = '';

    // necessary plugin check
    if ($value == 30) {
        foreach ($GLOBALS['phpwcms']['modules'] as $module_value) {
            if ($module_value['cntp'] && file_exists($module_value['path'] . 'inc/cnt.list.php')) {
                $result .= '<option value="' . $value . ':' . $module_value['name'] . '"';
                if ($value == $selected && $module_value['name'] == $module) {
                    $result .= ' selected="selected"';
                    $selected_index = $counter;
                }
                $result .= '>' . $text;
                $result .= ': ' . $GLOBALS['BL']['modules'][$module_value['name']]['listing_title'];
                $result .= '</option>' . LF;
                $counter++;
            }
        }
    } elseif ($value == 60 && function_exists('get_custom_contentparts')) {
        $custom_cpts = get_custom_contentparts(true);
        if (is_array($custom_cpts) && count($custom_cpts)) {
            foreach ($custom_cpts as $cpt_key => $cpt_data) {
                $result .= '<option value="' . $value . ':' . $cpt_key . '"';
                if ($value == $selected && $cpt_key == $module) {
                    $result .= ' selected="selected"';
                    $selected_index = $counter;
                }
                $cpt_title = function_exists('i18n_substitute_text') ? i18n_substitute_text($cpt_data['cpt_title']) : $cpt_data['cpt_title'];
                $result .= '>' . $text . ': ' . html($cpt_title);
                $result .= '</option>' . LF;
                $counter++;
            }
        } else {
            $result .= '<option value="' . $value . '"';
            if ($value == $selected) {
                $result .= ' selected="selected"';
                $selected_index = $counter;
            }
            $result .= '>' . $text . '</option>' . LF;
            $counter++;
        }
    } else {
        $result .= '<option value="' . $value . '"';
        if ($value == $selected) {
            $result .= ' selected="selected"';
            $selected_index = $counter;
        }
        $result .= '>' . $text . '</option>' . LF;
        $counter++;
    }

    return $result;
}

function isContentPartSet($value='') {

    $value = explode(':', $value);
    $value[0] = intval($value[0]);

    // check for set module
    if(empty($value[1])) {

        $value[1] = 1;

    } elseif(       isset($GLOBALS['phpwcms']['modules'][$value[1]])
                &&  $GLOBALS['phpwcms']['modules'][$value[1]]['cntp']
                &&  file_exists($GLOBALS['phpwcms']['modules'][$value[1]]['path'].'inc/cnt.list.php')) {

        $value[1] = 1;

    } else {

        $value[1] = 0;

    }

    // check if content part ID exists
    if(isset($GLOBALS['wcs_content_type'][ $value[0] ]) && $value[1]) {

        return true;

    } else {

        return false;

    }

}

/*
 *  Show System Status Message
 */
function show_status_message($return_status=false) {
    if(empty($_SESSION['system_status']['msg'])) {
        $status = '';
    } else {
        $status  = '<div  class="alert alert-' . $_SESSION['system_status']['type'] .'">';
        $status .= nl2br( trim( html($_SESSION['system_status']['msg']) ) ) . '</div>';
        $_SESSION['system_status']['msg'] = '';
    }
    if($return_status) {
        return $status;
    } else {
        echo $status;
        return NULL;
    }
}
/*
 *  Set System Status Message
 */
function set_status_message($msg='', $type='info', $replace=array()) {
    if(is_array($replace) && count($replace)) {
        foreach($replace as $key => $item) {
            $msg = str_replace('{'.strtoupper($key).'}', $item, $msg);
        }
    }
    $_SESSION['system_status']['msg']  = $msg;
    switch($type) {
        case 'success':
        case 'info':
        case 'danger':
        case 'error':
        case 'warning': break;
        default: $type = 'info';
    }
    $_SESSION['system_status']['type'] = $type;
    return NULL;
}

function set_language_cookie($lang='en') {
    setcookie('phpwcmsBELang', $lang, time()+(3600*24*365), '/', getCookieDomain(), PHPWCMS_SSL, true);
}

function set_theme_cookie($theme = 'auto') {
    $theme = in_array($theme, array('light', 'dark', 'auto'), true) ? $theme : 'auto';
    setcookie('phpwcmsBETheme', $theme, time()+(3600*24*365), '/', getCookieDomain(), PHPWCMS_SSL, false);
}

function get_backend_theme() {
    if (!empty($_SESSION['wcs_user_theme']) && in_array($_SESSION['wcs_user_theme'], array('light', 'dark', 'auto'), true)) {
        return $_SESSION['wcs_user_theme'];
    }
    if (!empty($_COOKIE['phpwcmsBETheme']) && in_array($_COOKIE['phpwcmsBETheme'], array('light', 'dark', 'auto'), true)) {
        return $_COOKIE['phpwcmsBETheme'];
    }
    return 'auto';
}

/**
 * Sanitize an alias value without truncating it.
 *
 * Empty fallbacks are handled by proof_alias(), so an empty result here means
 * the submitted value was empty or contained no usable characters.
 */
function phpwcms_alias_sanitize($alias, $mode = 'CATEGORY') {
    $allow_slash = $mode !== 'FILE' && PHPWCMS_ALIAS_WSLASH;
    $alias       = uri_sanitize(clean_slweg((string)$alias), $allow_slash);

    return \voku\helper\UTF8::strtolower($alias);
}

/**
 * Check a sanitized alias against PHPWCMS_ALIAS_MAXLEN.
 */
function phpwcms_alias_too_long($alias) {
    return \voku\helper\UTF8::strlen((string)$alias) > PHPWCMS_ALIAS_MAXLEN;
}

/**
 * Truncate an alias to PHPWCMS_ALIAS_MAXLEN characters while keeping the
 * given suffix intact, so uniqueness suffixes never overflow the limit.
 */
function phpwcms_alias_limit($alias, $suffix = '') {
    $suffix = (string)$suffix;
    $length = PHPWCMS_ALIAS_MAXLEN - \voku\helper\UTF8::strlen($suffix);

    return \voku\helper\UTF8::substr((string)$alias, 0, max(0, $length)) . $suffix;
}

/**
 * Helper to compute next available alias from a set of existing alias names
 */
function _get_unique_alias_candidate($alias, $existing_aliases = [], $pad_length = 0, $check_file = false) {
    if (preg_match('/^(.*?)-(\d+)$/', $alias, $match) && $match[1] !== '') {
        $base_alias = $match[1];
        $pad = $pad_length ? max($pad_length, strlen($match[2])) : 0;
        $counter = (int) $match[2] + 1;
    } else {
        $base_alias = $alias;
        $pad = $pad_length;
        $counter = 1;
    }

    do {
        $suffix = $pad ? sprintf('%0' . $pad . 'd', $counter) : (string)$counter;
        $candidate = phpwcms_alias_limit($base_alias, '-' . $suffix);
        $counter++;
    } while (
        isset($existing_aliases[$candidate]) ||
        ($check_file && defined('PHPWCMS_REWRITE_EXT') && PHPWCMS_REWRITE_EXT !== '' && is_file(PHPWCMS_ROOT . '/' . $candidate . PHPWCMS_REWRITE_EXT))
    );

    return $candidate;
}

/**
 * Alias names that must stay free for routing.
 */
function phpwcms_alias_reserved() {
    global $phpwcms;

    $reserved = [
        'print',
        'newsdetail',
        'newspage',
        'id',
        'aid',
        'subgallery',
        'listpage',
        'page',
        'subscribe',
        'unsubscribe',
        'email',
        'u',
        's',
        'q',
        'feedimport',
        'r404',
        'phpwcms-preview',
        'dl',
        'fmp',
        'index',
        'robots',
        'sitemap',
        'favicon'
    ];

    if(isset($phpwcms['reserved_alias']) && is_array($phpwcms['reserved_alias']) && count($phpwcms['reserved_alias'])) {
        $reserved = array_merge($reserved, $phpwcms['reserved_alias']);
    }

    return $reserved;
}

// checks for alias and sets unique value
function proof_alias($current_id, $alias='', $mode='CATEGORY', $fallback_name='') {
    global $phpwcms;

    // normalize the id so strict 'index' comparisons behave the same
    // regardless of the caller passing int, numeric string or 'index'
    $current_id = (string)$current_id;

    $allow_slash = !($mode === 'FILE') && PHPWCMS_ALIAS_WSLASH;
    $alias       = phpwcms_alias_sanitize($alias, $mode);

    $reserved = phpwcms_alias_reserved();

    if($alias === '') {
        if ($mode !== 'FILE' && !empty($GLOBALS['phpwcms']['allow_empty_alias'])) {
            return '';
        }

        if($mode === 'CATEGORY' && isset($_POST['acat_name'])) {
            $alias = $_POST['acat_name'];
        } elseif($mode === 'ARTICLE' && isset($_POST['article_title'])) {
            $alias = $_POST['article_title'];
        } elseif($fallback_name !== '' && ($mode === 'CATEGORY' || $mode === 'ARTICLE')) {
            $alias = $fallback_name;
        } elseif($mode === 'CONTENT' && ( isset($_POST['cnt_title']) || isset($_POST['cnt_name']) )) {
            $alias = trim($_POST['cnt_title'] ?? '') !== '' ? $_POST['cnt_title'] : ($_POST['cnt_name'] ?? '');
        } elseif($mode === 'FILE') {
            $alias = $fallback_name !== '' ? cut_ext($fallback_name) : cut_ext($_POST['file_name'] ?? '');
        }

        $alias = phpwcms_alias_sanitize($alias, $mode);

        if($alias === '') {
            if ($mode === 'FILE') {
                $alias = 'file' . ($current_id ? '-' . (int)$current_id : '');
            } else {
                return '';
            }
        }
    }

    // Test against existing folders to avoid problems with rewrite
    if($allow_slash && str_contains($alias, '/')) {
        $root_folders = returnSubdirListAsArray(PHPWCMS_ROOT);

        if($root_folders !== false) {

            // Only check first "path" section
            $alias_sections = explode('/', $alias);
            $alias_proof = \voku\helper\UTF8::strtolower($alias_sections[0]);
            $alias_proof_suffix = '';
            $alias_proof_suffix_count = 0;

            foreach($root_folders as $key => $folder) {
                $root_folders[$key] = \voku\helper\UTF8::strtolower($folder);
            }

            while(in_array($alias_proof.$alias_proof_suffix, $root_folders)) {
                $alias_proof_suffix_count++;
                $alias_proof_suffix = '-'.$alias_proof_suffix_count;
            }

            if($alias_proof_suffix_count) {
                $alias_sections[0] .= $alias_proof_suffix;
                $alias = phpwcms_alias_limit(implode('/', $alias_sections));
            }
        }
    }

    $alias = phpwcms_alias_limit($alias);

    if($allow_slash) {
        $alias = trim($alias, '/');
    }

    $alias_proof_suffix = '';
    $alias_proof_suffix_count = 0;

    // Now test against existing files to avoid problems with rewrite
    if ($mode !== 'FILE') {
        while(is_file(PHPWCMS_ROOT.'/'.$alias.$alias_proof_suffix.PHPWCMS_REWRITE_EXT)) {
            $alias_proof_suffix_count++;
            $alias_proof_suffix = '-'.$alias_proof_suffix_count;
        }

        if($alias_proof_suffix_count) {
            $alias = phpwcms_alias_limit($alias, $alias_proof_suffix);
        }
    }

    if($alias === '' || in_array($alias, $reserved) || ($alias === 'index' && $current_id !== 'index') ) {
        if ($mode === 'FILE') {
            $alias = phpwcms_alias_limit($alias, '-' . ($current_id ? (int)$current_id : 'file'));
        } elseif ($mode === 'CONTENT') {
            $alias = phpwcms_alias_limit($alias, date('_Ymd'));
        } else {
            $alias = phpwcms_alias_limit($alias, '-view');
        }
    }

    $alias = trim($alias, '-');

    $where_acat     = '';
    $where_article  = '';
    $where_content  = '';
    $where_file     = '';
    $current_sql_id = $current_id === 'index' ? 0 : (int) $current_id;

    switch($mode) {
        case 'CATEGORY':    $where_acat     = 'acat_id != '.$current_sql_id.' AND ';    break;
        case 'ARTICLE':     $where_article  = 'article_id != '.$current_sql_id.' AND '; break;
        case 'CONTENT':     $where_content  = 'cnt_id != '.$current_sql_id.' AND ';     break;
        case 'FILE':        $where_file     = 'f_id != '.$current_sql_id.' AND ';        break;
    }

    if ($mode === 'FILE') {
        $sql = 'SELECT COUNT(f_id) FROM ' . DB_PREPEND . 'file WHERE ' . $where_file . 'f_alias = ' . _dbEscape($alias);
        $file_count = _dbQuery($sql, 'COUNT');

        if ($file_count > 0) {
            $base_alias = preg_match('/^(.*?)-(\d+)$/', $alias, $match) && $match[1] !== '' ? $match[1] : $alias;
            $sql  = 'SELECT f_alias FROM ' . DB_PREPEND . 'file WHERE ';
            $sql .= $where_file;
            $sql .= '(f_alias = ' . _dbEscape($base_alias) . ' OR f_alias LIKE ' . _dbEscape($base_alias, true, '', '-%') . ')';
            $all_file_alias = _dbQuery($sql);

            $all_alias = [];
            if (is_array($all_file_alias)) {
                foreach ($all_file_alias as $item) {
                    $all_alias[$item['f_alias']] = true;
                }
            }

            $alias = _get_unique_alias_candidate($alias, $all_alias, 0, false);
        }

        return $alias;
    }

    // check alias against all structure alias
    $sql  = 'SELECT COUNT(acat_id) FROM ' . DB_PREPEND . 'articlecat WHERE ' . $where_acat . 'acat_alias = ' . _dbEscape($alias);
    $acat_count = _dbQuery($sql, 'COUNT');

    // check alias against all articles
    $sql  = 'SELECT COUNT(article_id) FROM ' . DB_PREPEND . 'article WHERE ' . $where_article . 'article_alias = ' . _dbEscape($alias);
    $article_count = _dbQuery($sql, 'COUNT');

    // check alias against all "sub" contents like news
    $sql  = 'SELECT COUNT(cnt_id) FROM ' . DB_PREPEND . 'content WHERE ' . $where_content . 'cnt_alias = ' . _dbEscape($alias);
    $content_count = _dbQuery($sql, 'COUNT');

    if ($acat_count > 0 || $article_count > 0 || $content_count > 0) {
        $base_alias = preg_match('/^(.*?)-(\d+)$/', $alias, $match) && $match[1] !== '' ? $match[1] : $alias;

        $sql  = 'SELECT acat_alias AS a FROM ' . DB_PREPEND . 'articlecat WHERE ' . $where_acat . '(acat_alias = ' . _dbEscape($base_alias) . ' OR acat_alias LIKE ' . _dbEscape($base_alias, true, '', '-%') . ') ';
        $sql .= 'UNION ALL ';
        $sql .= 'SELECT article_alias AS a FROM ' . DB_PREPEND . 'article WHERE ' . $where_article . '(article_alias = ' . _dbEscape($base_alias) . ' OR article_alias LIKE ' . _dbEscape($base_alias, true, '', '-%') . ') ';
        $sql .= 'UNION ALL ';
        $sql .= 'SELECT cnt_alias AS a FROM ' . DB_PREPEND . 'content WHERE ' . $where_content . '(cnt_alias = ' . _dbEscape($base_alias) . ' OR cnt_alias LIKE ' . _dbEscape($base_alias, true, '', '-%') . ')';

        $all_existing = _dbQuery($sql);
        $all_alias = [];
        if (is_array($all_existing)) {
            foreach ($all_existing as $item) {
                $all_alias[$item['a']] = true;
            }
        }

        $alias = _get_unique_alias_candidate($alias, $all_alias, 2, true);
    }

    return $alias;
}

function proof_file_alias($file_id, $alias = '', $fallback_name = '') {
    return proof_alias($file_id, $alias, 'FILE', $fallback_name);
}

/**
 * Whether aliases should carry the structure path (folder/folder/item).
 */
function phpwcms_alias_auto_path_enabled() {
    return defined('PHPWCMS_ALIAS_AUTO_PATH') && PHPWCMS_ALIAS_AUTO_PATH;
}

/**
 * Return the last path segment of an alias.
 */
function phpwcms_alias_leaf($alias) {
    $alias = trim((string)$alias, '/');
    if ($alias === '') {
        return '';
    }
    $pos = strrpos($alias, '/');
    return $pos === false ? $alias : substr($alias, $pos + 1);
}

/**
 * Build the alias path of a structure level from its ancestors. Stored
 * aliases are reduced to their leaf so an already pathed parent does not
 * duplicate its segments in child aliases.
 */
function phpwcms_alias_structure_path($acat_id) {
    $acat_id  = (int)$acat_id;
    $segments = [];
    $guard    = 0;

    while ($acat_id > 0 && $guard++ < 1000) {
        $row = _dbGet(
            'articlecat',
            'acat_id,acat_struct,acat_name,acat_alias',
            'acat_id=' . _dbEscape($acat_id),
            '',
            '',
            1
        );
        if (empty($row[0]['acat_id'])) {
            break;
        }
        $segment = phpwcms_alias_leaf($row[0]['acat_alias']);
        if ($segment === '') {
            $segment = phpwcms_alias_leaf(phpwcms_alias_sanitize($row[0]['acat_name'], 'CATEGORY'));
        }
        if ($segment !== '') {
            array_unshift($segments, $segment);
        }
        $acat_id = (int)$row[0]['acat_struct'];
    }

    return implode('/', $segments);
}

/**
 * Build the structure-prefixed candidate for an alias without checking
 * uniqueness. Used by the resolver and by callers that must validate the
 * final length before the value is truncated by proof_alias().
 */
function phpwcms_alias_path_candidate($alias, $mode = 'CATEGORY', $parent_acat_id = 0, $fallback_name = '') {
    if (!phpwcms_alias_auto_path_enabled() || $mode === 'FILE' || $mode === 'CONTENT') {
        return '';
    }

    $leaf = phpwcms_alias_leaf(phpwcms_alias_sanitize($alias, $mode));

    if ($leaf === '') {
        if (!empty($GLOBALS['phpwcms']['allow_empty_alias'])) {
            return '';
        }
        $fallback = $fallback_name;
        if ($fallback === '') {
            if ($mode === 'CATEGORY' && isset($_POST['acat_name'])) {
                $fallback = $_POST['acat_name'];
            } elseif ($mode === 'ARTICLE' && isset($_POST['article_title'])) {
                $fallback = $_POST['article_title'];
            }
        }
        $leaf = phpwcms_alias_leaf(phpwcms_alias_sanitize($fallback, $mode));
    }

    if ($leaf === '') {
        return '';
    }

    $path = phpwcms_alias_structure_path($parent_acat_id);

    return $path === '' ? $leaf : $path . '/' . $leaf;
}

/**
 * Resolve an alias to its final value, optionally prefixed with the
 * structure path when $phpwcms['alias_auto_path'] is enabled. In path mode
 * only the own, last segment is taken from the input, so manual overrides
 * cannot escape the structure prefix.
 */
function phpwcms_alias_resolve($current_id, $alias, $mode = 'CATEGORY', $parent_acat_id = 0, $fallback_name = '') {
    $candidate = phpwcms_alias_path_candidate($alias, $mode, $parent_acat_id, $fallback_name);

    if ($candidate !== '') {
        return proof_alias($current_id, $candidate, $mode);
    }

    return proof_alias($current_id, $alias, $mode, $fallback_name);
}

/**
 * Rebuild all category and article aliases in bulk.
 *
 * Mode 'structure' keeps the own leaf and applies the current path setting,
 * mode 'title' regenerates the leaf from the category name or article title.
 * The index page (acat_id 0) and items in trashed categories are left
 * untouched.
 *
 * @return array{mode: string, auto_path: bool, rows: array<int, array{type: string, id: int, name: string, old: string, new: string}>}
 */
function phpwcms_alias_recalc($mode = 'structure') {
    $mode = $mode === 'title' ? 'title' : 'structure';
    $auto = phpwcms_alias_auto_path_enabled();

    $categories = _dbGet('articlecat', 'acat_id,acat_struct,acat_name,acat_alias', 'acat_trash=0 AND acat_id>0', '', 'acat_struct,acat_sort,acat_id');
    $categories = is_array($categories) ? $categories : [];

    // Reserved names and aliases that are not recalculated stay blocked.
    $used = [];
    foreach (phpwcms_alias_reserved() as $reserved) {
        $used[$reserved] = true;
    }

    // Root-level rewrite files are collected once instead of stat'ing every candidate.
    $rewrite_files = [];
    if (PHPWCMS_REWRITE_EXT !== '') {
        $found = glob(PHPWCMS_ROOT . '/*' . PHPWCMS_REWRITE_EXT);
        if (is_array($found)) {
            foreach ($found as $path) {
                $rewrite_files[basename($path, PHPWCMS_REWRITE_EXT)] = true;
            }
        }
    }

    $cat_scope = [];
    $cat_rows  = [];
    foreach ($categories as $category) {
        $cat_scope[(int)$category['acat_id']] = true;
        $cat_rows[(int)$category['acat_id']]  = $category;
    }

    $blocked_categories = _dbGet('articlecat', 'acat_id,acat_alias', "acat_trash!=0 AND acat_alias!=''");
    if (is_array($blocked_categories)) {
        foreach ($blocked_categories as $row) {
            if (!isset($cat_rows[(int)$row['acat_id']])) {
                $used[$row['acat_alias']] = true;
            }
        }
    }
    $blocked_articles = _dbGet('article', 'article_id,article_alias', "article_deleted!=0 AND article_alias!=''");
    if (is_array($blocked_articles)) {
        foreach ($blocked_articles as $row) {
            $used[$row['article_alias']] = true;
        }
    }
    $content_aliases = _dbGet('content', 'cnt_alias', "cnt_alias!=''");
    if (is_array($content_aliases)) {
        foreach ($content_aliases as $row) {
            $used[$row['cnt_alias']] = true;
        }
    }

    // Walk categories parent first so child paths know the new parent alias.
    $children = [];
    foreach ($cat_rows as $id => $row) {
        $children[(int)$row['acat_struct']][] = $id;
    }
    $ordered = [];
    $seen    = [];
    $queue   = $children[0] ?? [];
    for ($i = 0; $i < count($queue); $i++) {
        $id = $queue[$i];
        if (!isset($cat_rows[$id]) || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;
        $ordered[] = $cat_rows[$id];
        foreach ($children[$id] ?? [] as $child) {
            $queue[] = $child;
        }
    }
    foreach ($cat_rows as $id => $row) {
        if (isset($seen[$id])) {
            continue;
        }
        $parent = (int)$row['acat_struct'];
        if ($parent > 0 && !isset($cat_rows[$parent])) {
            // parent is trashed or outside the tree: keep the alias unchanged
            if ((string)$row['acat_alias'] !== '') {
                $used[$row['acat_alias']] = true;
            }
            continue;
        }
        $ordered[] = $row;
    }

    $rows    = [];
    $cat_new = [];

    foreach ($ordered as $category) {
        $id   = (int)$category['acat_id'];
        $old  = (string)$category['acat_alias'];
        $leaf = $mode === 'title' ? '' : phpwcms_alias_leaf($old);
        if ($leaf === '') {
            $leaf = phpwcms_alias_leaf(phpwcms_alias_sanitize($category['acat_name'], 'CATEGORY'));
        }
        $parent = (int)$category['acat_struct'];
        if ($auto && $parent > 0 && !isset($cat_new[$parent])) {
            // parent is not part of the recalculated tree, keep the whole branch
            if ($old !== '') {
                $used[$old] = true;
            }
            continue;
        }
        $prefix  = $auto && $parent > 0 ? $cat_new[$parent] : '';
        $desired = $leaf === '' ? '' : ($prefix === '' ? $leaf : $prefix . '/' . $leaf);
        if ($desired === '') {
            // no usable leaf: keep the current alias instead of clearing it
            if ($old !== '') {
                $used[$old] = true;
            }
            $cat_new[$id] = $old;
            continue;
        }
        $new     = $desired;
        $counter = 1;
        while (
            isset($used[$new]) ||
            isset($rewrite_files[$new]) ||
            (str_contains($new, '/') && is_file(PHPWCMS_ROOT.'/'.$new.PHPWCMS_REWRITE_EXT))
        ) {
            $new = phpwcms_alias_limit($desired, '-' . $counter);
            $counter++;
        }
        $used[$new]   = true;
        $cat_new[$id] = $new;
        if ($new !== $old) {
            $rows[] = ['type' => 'category', 'id' => $id, 'name' => (string)$category['acat_name'], 'old' => $old, 'new' => $new];
        }
    }

    // Articles are processed in keyset batches to keep the database result small.
    $batch_size = 1000;
    $last_id    = 0;
    do {
        $batch = _dbGet('article', 'article_id,article_cid,article_alias', 'article_deleted=0 AND article_id>' . (int)$last_id, '', 'article_id', $batch_size);
        $batch = is_array($batch) ? $batch : [];
        foreach ($batch as $article) {
            $last_id = (int)$article['article_id'];
            $cid     = (int)$article['article_cid'];
            if ($cid > 0 && !isset($cat_new[$cid]) && (string)$article['article_alias'] !== '') {
                $used[$article['article_alias']] = true;
            }
        }
    } while (count($batch) === $batch_size);

    $last_id = 0;
    do {
        $batch = _dbGet('article', 'article_id,article_cid,article_title,article_alias', 'article_deleted=0 AND article_id>' . (int)$last_id, '', 'article_id', $batch_size);
        $batch = is_array($batch) ? $batch : [];
        foreach ($batch as $article) {
            $id      = (int)$article['article_id'];
            $last_id = $id;
            $cid     = (int)$article['article_cid'];
            if ($cid > 0 && !isset($cat_new[$cid])) {
                continue; // category is trashed or outside the recalculated tree
            }
            $old  = (string)$article['article_alias'];
            $leaf = $mode === 'title' ? '' : phpwcms_alias_leaf($old);
            if ($leaf === '') {
                $leaf = phpwcms_alias_leaf(phpwcms_alias_sanitize($article['article_title'], 'ARTICLE'));
            }
            $prefix  = $auto && $cid > 0 ? $cat_new[$cid] : '';
            $desired = $leaf === '' ? '' : ($prefix === '' ? $leaf : $prefix . '/' . $leaf);
            if ($desired === '') {
                if ($old !== '') {
                    $used[$old] = true;
                }
                continue;
            }
            $new     = $desired;
            $counter = 1;
            while (
                isset($used[$new]) ||
                isset($rewrite_files[$new]) ||
                (str_contains($new, '/') && is_file(PHPWCMS_ROOT.'/'.$new.PHPWCMS_REWRITE_EXT))
            ) {
                $new = phpwcms_alias_limit($desired, '-' . $counter);
                $counter++;
            }
            $used[$new] = true;
            if ($new !== $old) {
                $rows[] = ['type' => 'article', 'id' => $id, 'name' => (string)$article['article_title'], 'old' => $old, 'new' => $new];
            }
        }
    } while (count($batch) === $batch_size);

    return [
        'mode'      => $mode,
        'auto_path' => $auto,
        'rows'      => $rows,
    ];
}

/**
 * Build 301 redirect entries for changed aliases. Redirect lookups in the
 * frontend use LIKE, so aliases containing wildcard characters are skipped.
 *
 * @param array<int, array{type: string, id: int, name: string, old: string, new: string}> $rows
 * @return array<int, array{alias: string, type: string, target: string, code: string, active: int}>
 */
function phpwcms_alias_redirect_entries($rows) {
    $entries = [];
    if (!is_array($rows)) {
        return $entries;
    }
    $new_aliases = [];
    foreach ($rows as $row) {
        $new_aliases[(string)($row['new'] ?? '')] = true;
    }
    foreach ($rows as $row) {
        $old = (string)($row['old'] ?? '');
        $new = (string)($row['new'] ?? '');
        if ($old === '' || $new === '' || $old === $new) {
            continue;
        }
        if (\voku\helper\UTF8::strlen($old) > 255) {
            continue;
        }
        if (str_contains($old, '_') || str_contains($old, '%')) {
            continue; // LIKE wildcards would match unrelated URLs
        }
        if (isset($new_aliases[$old])) {
            continue; // alias is reused by another row, the redirect could never fire
        }
        $entries[] = ['alias' => $old, 'type' => 'alias', 'target' => $new, 'code' => '301', 'active' => 1];
    }

    return $entries;
}

/**
 * Validate a pending confirmation plan against the posted token and its TTL.
 *
 * @param mixed  $pending Pending plan: ['pending' => bool, 'token' => string, 'time' => int]
 * @param string $token   Token submitted with the confirm request
 */
function phpwcms_alias_pending_valid($pending, $token, $now = null, $ttl = 900) {
    if (!is_array($pending) || empty($pending['pending']) || !is_string($token) || $token === '') {
        return false;
    }
    $now = $now === null ? time() : (int)$now;
    if ($now - (int)($pending['time'] ?? 0) > $ttl) {
        return false;
    }

    return hash_equals((string)($pending['token'] ?? ''), $token);
}

/**
 * Stable signature of a planned alias change set.
 *
 * @param array<int, array{type: string, id: int, old: string, new: string}> $rows
 */
function phpwcms_alias_plan_signature($rows) {
    $canonical = [];
    foreach ((array)$rows as $row) {
        $canonical[] = [(string)($row['type'] ?? ''), (int)($row['id'] ?? 0), (string)($row['old'] ?? ''), (string)($row['new'] ?? '')];
    }
    sort($canonical);

    return md5(json_encode($canonical));
}

/**
 * Re-root descendant aliases after a structure level changed its path.
 * Only aliases that still start with the old path are rewritten, so manual
 * aliases inside the branch keep their value.
 */
function phpwcms_alias_repath_branch($acat_id, $old_path, $new_path, $depth = 0) {
    if (!phpwcms_alias_auto_path_enabled() || $old_path === $new_path || $depth > 1000) {
        return;
    }

    $acat_id    = (int)$acat_id;
    $old_prefix = $old_path === '' ? '' : $old_path . '/';
    $new_prefix = $new_path === '' ? '' : $new_path . '/';

    if ($acat_id < 1) {
        return;
    }

    $articles = _dbGet(
        'article',
        'article_id,article_alias',
        'article_deleted=0 AND article_cid=' . _dbEscape($acat_id)
    );
    if (!empty($articles)) {
        foreach ($articles as $article) {
            $alias = (string)$article['article_alias'];
            if ($old_prefix !== '' && !str_starts_with($alias, $old_prefix)) {
                continue;
            }
            $leaf = $old_prefix === '' ? $alias : substr($alias, strlen($old_prefix));
            if ($leaf === '') {
                continue;
            }
            $new_alias = proof_alias((int)$article['article_id'], $new_prefix . $leaf, 'ARTICLE');
            if ($new_alias !== $alias) {
                _dbQuery(
                    'UPDATE ' . DB_PREPEND . 'article SET article_alias=' . _dbEscape($new_alias) .
                    ' WHERE article_id=' . (int)$article['article_id'],
                    'UPDATE'
                );
            }
        }
    }

    $children = _dbGet(
        'articlecat',
        'acat_id,acat_alias',
        'acat_trash=0 AND acat_struct=' . _dbEscape($acat_id)
    );
    if (!empty($children)) {
        foreach ($children as $child) {
            $alias = (string)$child['acat_alias'];
            if ($old_prefix !== '' && !str_starts_with($alias, $old_prefix)) {
                continue;
            }
            $leaf = $old_prefix === '' ? $alias : substr($alias, strlen($old_prefix));
            if ($leaf === '') {
                continue;
            }
            $new_alias = proof_alias((int)$child['acat_id'], $new_prefix . $leaf, 'CATEGORY');
            if ($new_alias !== $alias) {
                _dbQuery(
                    'UPDATE ' . DB_PREPEND . 'articlecat SET acat_alias=' . _dbEscape($new_alias) .
                    ' WHERE acat_id=' . (int)$child['acat_id'],
                    'UPDATE'
                );
            }
            phpwcms_alias_repath_branch((int)$child['acat_id'], $old_prefix . $leaf, $new_prefix . $leaf, $depth + 1);
        }
    }
}

function _getTime($time='', $delimeter=':', $default_time='H:i:s') {

    $timeformat     = explode($delimeter, trim($default_time));
    $time           = explode($delimeter, trim($time));

    $hour           = 0;
    $minute         = 0;
    $second         = 0;

    for($x=0; $x<=2; $x++) {
        if(isset($timeformat[$x])) {
            switch(substr(trim($timeformat[$x]), 0, 1)) {
                case 'H':
                    if(isset($time[$x])) {
                        $hour = intval($time[$x]);
                        if($hour < 0 || $hour > 23) {
                            $hour = 0;
                        }
                    }
                    break;

                case 'i':
                    if(isset($time[$x])) {
                        $minute = intval($time[$x]);
                        if($minute < 0 || $minute > 59) {
                            $minute = 0;
                        }
                    }
                    break;

                case 's':
                    if(isset($time[$x])) {
                        $second = intval($time[$x]);
                        if($second < 0 || $second > 59) {
                            $second = 0;
                        }
                    }
                    break;
            }
        }
    }

    return str_replace(
        [
            $delimeter,
            'H',
            'i',
            's'
        ],
        [
            ':',
            substr('0' . $hour, -2),
            substr('0' . $minute, -2),
            substr('0' . $second, -2)
        ],
        $default_time
    );
}

function _getDate($date='', $delimeter='', $default_date='') {
    global $BL;

    $delimeter      = $delimeter == '' ? $BL['default_date_delimiter'] : $delimeter;
    $default_date   = $default_date == '' ? $BL['default_date'] : $default_date;

    $dateformat     = explode($delimeter, trim($default_date));
    $date           = explode($delimeter, trim($date));

    $day            = '';
    $month          = '';
    $year           = '';

    for($x=0; $x<=2; $x++) {
        if(isset($dateformat[$x])) {
            switch(strtolower(substr(trim($dateformat[$x]), 0, 1))) {
                case 'y':
                    if(isset($date[$x])) {
                        $year = intval($date[$x]);
                        if($year < 0) {
                            $year = '';
                        }
                    }
                    break;
                case 'd':
                    if(isset($date[$x])) {
                        $day = intval($date[$x]);
                        if($day < 1 || $day > 31) {
                            $day = '';
                        }
                    }
                    break;
                case 'm':
                    if(isset($date[$x])) {
                        $month = intval($date[$x]);
                        if($month < 1 || $month > 12) {
                            $month = '';
                        }
                    }
                    break;
            }
        }
    }

    if($year && $month && $day) {
        return substr('000' . $year, -4) . '-' . substr('0' . $month, -2) . '-' . substr('0' . $day, -2);
    }

    return '0000-00-00';
}

/**
 * @param string|array $categories
 * @param string|int $type
 * @param int $pid
 * @param string $seperator
 * @return void
 */
function _dbSaveCategories($categories = [], $type = '', $pid = 0, $seperator = ',') {
    $pid = (int)$pid;
    $type = trim($type);

    if (is_string($categories)) {
        $categories = convertStringToArray($categories, $seperator);
    }

    // delete all related categories first
    if ($type && $pid) {

        $sql = 'DELETE FROM ' . DB_PREPEND . 'categories WHERE cat_pid=' . $pid . " AND cat_type=" . _dbEscape($type);
        _dbQuery($sql, 'DELETE');

    }

    if (is_array($categories) && count($categories) && $type && $pid) {
        $data = [
            'cat_type' => $type,
            'cat_pid' => $pid,
            'cat_status' => 1,
            'cat_createdate' => date('Y-m-d H:i:s'),
            'cat_changedate' => date('Y-m-d H:i:s'),
            'cat_name' => '',
            'cat_info' => ''
        ];

        foreach ($categories as $value) {
            $value = trim($value);
            if ($value != '') {
                $data['cat_name'] = $value;
                _dbInsert('categories', $data);
            }
        }
    }
}

function setItemsPerPage($default=25) {
    if( isset($_GET['showipp']) ) {
        $ipp = (int)(is_numeric($_GET['showipp']) ? $_GET['showipp'] : $default);
        setcookie('phpwcmsBEItemsPerPage', (string) $ipp, time()+157680000, '/', getCookieDomain(), PHPWCMS_SSL, true);
    } elseif(isset($_SESSION['PAGE_FILTER']['IPP'])) {
        $ipp = $_SESSION['PAGE_FILTER']['IPP'];
    } elseif( isset($_COOKIE['phpwcmsBEItemsPerPage']) ) {
        $ipp = (int)$_COOKIE['phpwcmsBEItemsPerPage'];
    } else {
        $ipp = $default;
    }

    if(!isset($_SESSION['PAGE_FILTER'])) {
        $_SESSION['PAGE_FILTER'] = array();
    }

    $_SESSION['PAGE_FILTER']['IPP'] = $ipp;

    return $ipp;
}

function getItemsPerPageMenu($steps=array(5, 10, 25, 50, 100, 250, 0), $separator='', $id='news-paginate', $aria_label='') {

    $ipp = $_SESSION['PAGE_FILTER']['IPP'] ?? setItemsPerPage();

    if(!in_array($ipp, $steps)) {
        array_unshift($steps, $ipp);
    }

    $aria = $aria_label ? ' aria-label="' . html($aria_label) . '"' : ' aria-label="' . html($GLOBALS['BL']['be_ftptakeover_all'] ?? 'Items per page') . '"';

    $menu = [];
    foreach($steps as $x => $item) {
        $menu[$x]  = '<option value="'.$item.'"';
        if($ipp == $item) {
            $menu[$x] .= ' selected="selected"';
        }
        $menu[$x] .= '>';
        $menu[$x] .= $item == 0 ? $GLOBALS['BL']['be_ftptakeover_all'] : $item;
        $menu[$x] .= '</option>';
    }

    return '<select class="form-select form-select-sm" id="' . html($id) . '"' . $aria . '>' . implode($separator, $menu) . '</select>';
}

function initJsCalendar() {
    $GLOBALS['BE']['HEADER']['flatpickr-material.min.css'] = '<link href="include/inc_css/flatpickr-material.min.css" rel="stylesheet">';
    $GLOBALS['BE']['HEADER']['dayjs.js']                   = getJavaScriptSourceLink('include/inc_js/dayjs.min.js');
    $GLOBALS['BE']['HEADER']['flatpickr.js']               = getJavaScriptSourceLink('include/inc_js/flatpickr.min.js');
}

function initJsAutocompleter() {
    initJQuery();
    $GLOBALS['BE']['HEADER']['tom-select.js'] = getJavaScriptSourceLink('include/inc_js/jquery/tom-select.complete.min.js');
    $GLOBALS['BE']['HEADER']['tom-select.css'] = ' <link href="include/inc_css/tom-select.bootstrap5.css" rel="stylesheet" type="text/css" />';
}

function initAceEditor() {
    $GLOBALS['BE']['HEADER']['ace.js'] = getJavaScriptSourceLink('include/inc_js/ace/ace.js');
    if (isset($GLOBALS['BE']['CSP'])) {
        $GLOBALS['BE']['CSP']['worker-src'] = array_unique(array_merge($GLOBALS['BE']['CSP']['worker-src'] ?? ["'self'"], ['blob:']));
        $GLOBALS['BE']['CSP']['child-src'] = array_unique(array_merge($GLOBALS['BE']['CSP']['child-src'] ?? ["'self'"], ['blob:']));
    }
}

function initJQuery() {

    // add jQuery at first position and keep the key
    $GLOBALS['BE']['HEADER'] = array('jquery.js' => getJavaScriptSourceLink('include/inc_js/jquery/jquery-3.8.0.min.js')) + $GLOBALS['BE']['HEADER'];
}

/**
 * Remove a user id from every group's member list.
 * Used when a user account is deleted (usr_aktiv=9) to keep
 * group_member free of orphaned ids.
 *
 * @access public
 * @param int $user_id The user id to strip from all groups.
 * @return void
 */
function remove_user_from_groups($user_id) {
    $user_id = (int)$user_id;
    if (!$user_id) {
        return;
    }
    $groups = _dbQuery('SELECT group_id, group_member FROM ' . DB_PREPEND . 'usergroup');
    if (empty($groups) || !is_array($groups)) {
        return;
    }
    foreach ($groups as $group) {
        $members = sanitize_int_array($group['group_member']);
        if (!in_array($user_id, $members, true)) {
            continue;
        }
        $members = array_values(array_diff($members, [$user_id]));
        _dbUpdate('usergroup', ['group_member' => implode(',', $members)], 'group_id = ' . (int)$group['group_id']);
    }
}

// make phpwcms compatibility and upgrade check (auto-discovers and executes pending revisions)
function phpwcms_get_available_revisions() {
    $files = glob(PHPWCMS_ROOT . '/include/inc_lib/revision/r*.php');
    $revisions = array();
    if (is_array($files)) {
        foreach ($files as $file) {
            if (preg_match('/r(\d+)\.php$/i', $file, $matches)) {
                $revisions[] = (int)$matches[1];
            }
        }
        sort($revisions, SORT_NUMERIC);
    }
    return $revisions;
}

function phpwcms_mark_revision_checked($revision, $return_message = '') {
    $revision_str = (string)$revision;
    $GLOBALS['phpwcms']['check_r' . $revision_str] = true;
    $extra = empty($return_message) ? '' : "\n\nReturn:\n-------\n" . $return_message;
    $tmp_file = PHPWCMS_TEMP . 'r' . $revision_str . '.checked.tmp';
    $result = @write_textfile($tmp_file, date('Y-m-d H:i:s') . $extra);

    if (!empty($GLOBALS['db']) && function_exists('_setConfig')) {
        @_setConfig('revision_r' . $revision_str, 1, 'sys_revision');
    }

    return $result;
}

function phpwcms_revision_check($revision) {
    if (empty($revision)) {
        return false;
    }

    $target_revision = (int)$revision;
    $available_revisions = phpwcms_get_available_revisions();
    $GLOBALS['phpwcms']['revision_error'] = '';

    // Acquire an exclusive lock so concurrent requests cannot run the same revision twice
    $lock_handle = phpwcms_revision_lock();

    // Drop the obsolete sysvalue_tstamp column before any revision marker insert.
    // The column (NOT NULL DEFAULT '0000-00-00 00:00:00') only exists on installs
    // upgraded from 1.2.x-1.4.x and makes the sysvalue INSERTs of
    // phpwcms_mark_revision_checked() fail under strict sql_mode NO_ZERO_DATE
    // (MySQL default since 5.7). It is not read anywhere in phpwcms.
    if (function_exists('_dbColumnExists') && _dbColumnExists('sysvalue', 'sysvalue_tstamp')) {
        if (!@_dbQuery('ALTER TABLE `' . DB_PREPEND . 'sysvalue` DROP `sysvalue_tstamp`', 'ALTER')) {
            // Fail the run with a clear message: every revision marker INSERT
            // would keep failing under strict NO_ZERO_DATE until the column is gone
            $GLOBALS['phpwcms']['revision_error'] = 'Could not drop obsolete sysvalue_tstamp column';
            phpwcms_revision_unlock($lock_handle);
            return false;
        }
    }

    foreach ($available_revisions as $rev) {
        if ($rev > $target_revision) {
            break;
        }

        if (phpwcms_revision_check_temp($rev) === true) {
            continue;
        }

        $revision_file = PHPWCMS_ROOT . '/include/inc_lib/revision/r' . $rev . '.php';
        if (is_file($revision_file)) {
            include_once $revision_file;

            $revision_function = 'phpwcms_revision_r' . $rev;
            if (function_exists($revision_function) && empty($GLOBALS['phpwcms']['check_r' . $rev])) {
                $GLOBALS['phpwcms']['revision_return'] = '';
                $exec_result = false;
                try {
                    $exec_result = call_user_func($revision_function);
                } catch (Throwable $e) {
                    $exec_result = false;
                    $GLOBALS['phpwcms']['revision_return'] = $e->getMessage();
                }

                if ($exec_result !== false) {
                    $return_msg = $GLOBALS['phpwcms']['revision_return'];
                    if (phpwcms_mark_revision_checked($rev, $return_msg) === false) {
                        // Marker could not be persisted — treat as failure so the revision re-runs
                        $GLOBALS['phpwcms']['revision_error'] = 'Revision update r' . $rev . ' completed but could not be marked as checked (temp file and DB config write failed).';
                        phpwcms_revision_unlock($lock_handle);
                        return false;
                    }
                    $GLOBALS['phpwcms']['revision_success'][] = 'r' . $rev;
                } else {
                    $db_err = function_exists('_dbError') ? _dbError() : '';
                    $ret_msg = $GLOBALS['phpwcms']['revision_return'];
                    $err_msg = 'Database revision update r' . $rev . ' failed!';
                    if (!empty($ret_msg)) {
                        $err_msg .= ' Error: ' . $ret_msg;
                    }
                    if (!empty($db_err)) {
                        $err_msg .= ' MySQL Error: ' . $db_err;
                    }

                    $GLOBALS['phpwcms']['revision_error'] = $err_msg;
                    $log_msg = date('Y-m-d H:i:s') . ' [REVISION ERROR] ' . $err_msg . "\n";
                    if (defined('PHPWCMS_LOGDIR')) {
                        @file_put_contents(PHPWCMS_LOGDIR . '/phpwcms_revision_error.log', $log_msg, FILE_APPEND);
                    }
                    if (defined('PHPWCMS_TEMP')) {
                        @file_put_contents(PHPWCMS_TEMP . 'revision_error.log', $log_msg, FILE_APPEND);
                    }

                    trigger_error($err_msg, E_USER_WARNING);
                    phpwcms_revision_unlock($lock_handle);
                    return false;
                }
            }
        }
    }

    phpwcms_revision_unlock($lock_handle);

    return true;
}

/**
 * Acquire an exclusive lock guarding the revision migration loop.
 * Returns a file handle on success, false if the lock file cannot be created.
 * The lock is auto-released when the process ends, so a crashed run cannot deadlock.
 *
 * @return resource|false
 */
function phpwcms_revision_lock() {
    $lock_file = PHPWCMS_TEMP . 'revision.lock';
    $handle = @fopen($lock_file, 'c');
    if ($handle === false) {
        return false;
    }
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return false;
    }
    return $handle;
}

/**
 * Release the revision migration lock acquired by phpwcms_revision_lock().
 *
 * @param resource|false $handle
 */
function phpwcms_revision_unlock($handle) {
    if ($handle !== false) {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function phpwcms_run_pending_migrations($target_revision = null) {
    if ($target_revision === null && defined('PHPWCMS_REVISION')) {
        $target_revision = PHPWCMS_REVISION;
    }
    return phpwcms_revision_check($target_revision);
}

// check upgrade temp file or DB sysvalue for current revision
function phpwcms_revision_check_temp($revision) {
    if (empty($revision) || !preg_match('/^\d+$/', strval($revision))) {
        return null;
    }
    $revision_str = strval($revision);
    $tmp_file = PHPWCMS_TEMP . 'r' . $revision_str . '.checked.tmp';
    if (is_file($tmp_file)) {
        return true;
    }

    if (!empty($GLOBALS['db']) && function_exists('_getConfig')) {
        $db_checked = _getConfig('revision_r' . $revision_str, false);
        if (!empty($db_checked)) {
            $GLOBALS['phpwcms']['check_r' . $revision_str] = true;
            @write_textfile($tmp_file, date('Y-m-d H:i:s') . "\n\nSynced from DB sys_revision");
            return true;
        }
    }

    return false;
}

function get_language_name($lang='', $default=true) {

    if(empty($lang)) {
        if($default == false) {
            return '';
        }
        $lang = $GLOBALS['phpwcms']['default_lang'];
    }

    $lang = strtoupper($lang);

    return $GLOBALS['BL'][$lang] ?? $lang;

}

function get_pix_or_percent($val) {
    //is used to return configuration width/height values
    //whether based on pixel or percent
    //that's why the default empty return value is ""
    //returns a string
    $val = trim($val);
    $intval = (int)$val;
    if(strlen($val) > 1 && strlen($val)-1 == strrpos($val, '%') && $intval) {
        $val = ($intval > 100 ? '100' : $intval). '%';
    } else {
        $val = ($intval) ?: '';
    }
    return $val;
}

/**
 * Check whether a folder ID may be used as a file or folder target.
 *
 * Root (0) is always valid. Any other folder must exist, must not be
 * trashed and, for non-admins, must belong to the current user. When
 * $forbid_ancestor_id is passed, the folder must not be that folder or
 * one of its descendants (cycle guard).
 *
 * @param int $dir_id
 * @param int $forbid_ancestor_id
 * @return bool
 */
function phpwcms_is_valid_file_dir($dir_id, $forbid_ancestor_id = 0)
{
    $dir_id = (int)$dir_id;
    if ($dir_id === 0) {
        return true;
    }

    $sql = "SELECT f_pid FROM " . DB_PREPEND . "file WHERE f_id=" . $dir_id . " AND f_kid=0 AND f_trash=0";
    if (empty($_SESSION['wcs_user_admin'])) {
        $sql .= " AND f_uid=" . (int)$_SESSION['wcs_user_id'];
    }
    $row = _dbQuery($sql);
    if (!isset($row[0]['f_pid'])) {
        return false;
    }

    if ($forbid_ancestor_id) {
        $forbid_ancestor_id = (int)$forbid_ancestor_id;
        $parent_id = $dir_id;
        $visited = [];
        while ($parent_id && !isset($visited[$parent_id])) {
            $visited[$parent_id] = true;
            if ($parent_id === $forbid_ancestor_id) {
                return false;
            }
            $parent = _dbQuery("SELECT f_pid FROM " . DB_PREPEND . "file WHERE f_id=" . $parent_id . " AND f_kid=0 LIMIT 1");
            $parent_id = isset($parent[0]['f_pid']) ? (int)$parent[0]['f_pid'] : 0;
        }
    }

    return true;
}

/**
 * Return the current parent folder ID of a file.
 *
 * @param int $file_id
 * @return int
 */
function phpwcms_get_file_parent($file_id)
{
    $file_id = (int)$file_id;
    if (!$file_id) {
        return 0;
    }

    $sql = "SELECT f_pid FROM " . DB_PREPEND . "file WHERE f_id=" . $file_id . " AND f_kid=1";
    if (empty($_SESSION['wcs_user_admin'])) {
        $sql .= " AND f_uid=" . (int)$_SESSION['wcs_user_id'];
    }
    $row = _dbQuery($sql . " LIMIT 1");

    return isset($row[0]['f_pid']) ? (int)$row[0]['f_pid'] : 0;
}

/**
 * Render select options for directory tree
 *
 * @param int $pid Parent directory ID
 * @param int $zid Selected directory ID
 * @param string $vor Prefix indentation string
 * @param int $userID User ID
 * @param string $vorzeichen Indentation increment character
 * @param array|null $tree In-memory directory tree (grouped by f_pid)
 * @return string
 */
function dir_menu($pid, $zid, $vor, $userID, $vorzeichen = ':', &$tree = null) {
    if ($tree === null) {
        $tree = [];
        $where_uid = empty($_SESSION['wcs_user_admin']) ? 'f.f_uid = ' . (int)$userID . ' AND ' : '';
        $sql  = 'SELECT f.f_id, f.f_pid, f.f_name, f.f_uid, u.usr_login FROM ' . DB_PREPEND . 'file f ';
        $sql .= 'LEFT JOIN ' . DB_PREPEND . 'user u ON u.usr_id = f.f_uid ';
        $sql .= 'WHERE ' . $where_uid . 'f.f_kid = 0 AND f.f_trash = 0 ORDER BY f.f_name';
        $rows = _dbQuery($sql);
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $tree[(int)$row['f_pid']][] = $row;
            }
        }
    }

    $pid = (int)$pid;
    $current_uid = $_SESSION['wcs_user_id'] ?? 0;

    if (!empty($tree[$pid])) {
        foreach ($tree[$pid] as $row) {
            $dirname = html($row['f_name']);
            if ($current_uid != $row['f_uid']) {
                $dirname .= ' (' . html($row['usr_login'] ?? '') . ')';
            }
            $selected = ((int)$zid === (int)$row['f_id']) ? ' selected="selected"' : '';
            echo '<option value="' . (int)$row['f_id'] . '"' . $selected . '>' . $vor . ' ' . $dirname . "</option>\n";
            dir_menu($row['f_id'], $zid, $vor . $vorzeichen, $userID, $vorzeichen, $tree);
        }
    }

    return $vor;
}

function get_struct_alias($start_id=0, $parent_alias=false) {
    if($start_id == 0) {
        global $indexpage;

        if ($parent_alias && !empty($indexpage['acat_alias'])) {
            return $indexpage['acat_alias'];
        }

        if (!empty($indexpage['acat_pagetitle']) && strlen($indexpage['acat_name']) > strlen($indexpage['acat_pagetitle'])) {
            return \voku\helper\UTF8::strtolower(uri_sanitize($indexpage['acat_pagetitle']));
        }

        if(!empty($indexpage['acat_name'])) {
            return \voku\helper\UTF8::strtolower(uri_sanitize($indexpage['acat_name']));
        }

        return '';
    }
    $start_id = intval($start_id);

    $sql  = 'SELECT acat_id, acat_struct, acat_name, acat_pagetitle, acat_alias ';
    $sql .= 'FROM '.DB_PREPEND.'articlecat WHERE acat_trash=0 ';
    if($parent_alias) {
        $sql .= 'AND acat_id='.$start_id;
    } else {
        $sql .= 'ORDER BY acat_struct, acat_sort';
    }

    $result = _dbQuery($sql);
    $struct_array = array();

    if(isset($result[0]['acat_id'])) {
        if($parent_alias && !empty($result[0]['acat_alias'])) {
            return $result[0]['acat_alias'];
        }

        foreach($result as $value) {
            $value['acat_id'] = intval($value['acat_id']);
            $value['acat_struct'] = intval($value['acat_struct']);
            $struct_array[$value['acat_id']] = $value;
        }
    } else {
        return '';
    }

    $data = array();
    $visited = array();
    while($start_id && isset($struct_array[$start_id]) && !isset($visited[$start_id])) {
        $visited[$start_id] = true;
        if(!empty($struct_array[$start_id]['acat_pagetitle']) && strlen($struct_array[$start_id]['acat_name']) > strlen($struct_array[$start_id]['acat_pagetitle'])) {
            $data[$start_id] = \voku\helper\UTF8::strtolower(uri_sanitize($struct_array[$start_id]['acat_pagetitle']));
        } else {
            $data[$start_id] = \voku\helper\UTF8::strtolower(uri_sanitize($struct_array[$start_id]['acat_name']));
        }
        $start_id = $struct_array[$start_id]["acat_struct"];
    }
    if(!empty($struct_array[$start_id]['acat_pagetitle']) && strlen($struct_array[$start_id]['acat_name']) > strlen($struct_array[$start_id]['acat_pagetitle'])) {
        $data[$start_id] = \voku\helper\UTF8::strtolower(uri_sanitize($struct_array[$start_id]['acat_pagetitle']));
    } elseif(!empty($struct_array[$start_id]['acat_name'])) {
        $data[$start_id] = \voku\helper\UTF8::strtolower(uri_sanitize($struct_array[$start_id]['acat_name']));
    }

    return implode($GLOBALS['phpwcms']['alias_allow_slash'] ? '/' : '-', array_reverse($data));
}


/**
 * Correct the text in case phpwcms charset is different from UTF-8
 *
 * @access public
 * @param string $text
 * @param bool $js (default: false)
 * @return string
 */
function correct_charset($text='', $js=false) {

    $text = decode_entities($text);
    if(PHPWCMS_CHARSET !== 'utf-8' && phpwcms_seems_utf8($text)) {
        $text = makeCharsetConversion($text, 'utf-8', PHPWCMS_CHARSET);
    }
    if($js) {
        $text = js_string($text);
    }
    return $text;
}

/**
 * Normalise a language text for a confirm dialog: literal `\n` sequences
 * become real line breaks, HTML entities are decoded and the result is
 * converted to the site charset.
 *
 * Callers may concatenate user data. A literal backslash followed by `n` in
 * that data is therefore expanded too; dialog messages have no legitimate
 * use for that sequence.
 *
 * @access public
 * @param string $text
 * @return string
 */
function confirm_plain($text) {

    $text = str_replace(array('\r\n', '\n', '\r'), array("\r\n", "\n", "\r"), (string)$text);

    return correct_charset($text);
}

/**
 * Confirm dialog message as JavaScript string literal.
 *
 * @access public
 * @param string $text
 * @return string
 */
function js_confirm_message($text) {

    return js_string(confirm_plain($text));
}

/**
 * Confirm dialog message as HTML-encoded plain text, for attributes such as
 * data-confirm.
 *
 * @access public
 * @param string $text
 * @return string
 */
function confirm_text($text) {

    return html(confirm_plain($text));
}

/**
 * Confirm dialog message for a JavaScript event attribute such as onclick:
 * JavaScript-escaped first, then HTML-encoded so a quote cannot leave the
 * string or the attribute.
 *
 * @access public
 * @param string $text
 * @return string
 */
function html_js_confirm($text) {

    return html(js_confirm_message($text), true);
}

/**
 * Render IPTC fields (for use in image info fields)
 *
 * @access public
 * @param mixed $iptc_data
 * @return array
 */
function render_iptc_fileinfo($iptc_data) {
    $iptc_rules = $GLOBALS['phpwcms']['iptc_rules'];
    $iptc_keys = $GLOBALS['phpwcms']['iptc_keys'];
    $fileinfo = array(
        'title' => '',
        'longinfo' => '',
        'copyright' => '',
        'alt' => ''
    );

    if(is_array($iptc_data) && count($iptc_data)) {
        $fileinfo['title'] = $iptc_rules['title'];
        $fileinfo['longinfo'] = $iptc_rules['longinfo'];
        $fileinfo['copyright'] = $iptc_rules['copyright'];
        $fileinfo['alt'] = $iptc_rules['alt'];

        foreach($iptc_data as $iptc_key => $iptc_value) {
            if(empty($iptc_value)) {
                $iptc_value = '';
            } elseif(is_array($iptc_value)) {
                if(empty($GLOBALS['phpwcms']['iptc_rules_multiple'])) {
                    $iptc_value = $iptc_value[0];
                } else {
                    $iptc_value = implode($GLOBALS['phpwcms']['iptc_separator'], $iptc_value);
                }
            }

            $fileinfo['title'] = render_custom_tag($fileinfo['title'], $iptc_key, $iptc_value);
            $fileinfo['longinfo'] = render_custom_tag($fileinfo['longinfo'], $iptc_key, $iptc_value);
            $fileinfo['copyright'] = render_custom_tag($fileinfo['copyright'], $iptc_key, $iptc_value);
            $fileinfo['alt'] = render_custom_tag($fileinfo['alt'], $iptc_key, $iptc_value);

            unset($iptc_keys[$iptc_key]);
        }
    }

    if(count($iptc_keys)) {
        foreach($fileinfo as $field => $value) {
            if((strpos($value, '{') !== false && strpos($value, '}') !== false) || strpos($value, '[/') !== false) {
                foreach($iptc_keys as $iptc_key => $iptc_value) {
                    if($fileinfo[$field] === '') {
                        break;
                    }
                    $fileinfo[$field] = trim( render_custom_tag($fileinfo[$field], $iptc_key, $iptc_value) );
                }
            }
        }
    }

    return $fileinfo;
}

function render_custom_tag($text='', $tag='', $value='', $value_else='', $case_sensitive=true) {
    $value = strval($value);
    $case_sensitive = $case_sensitive ? '' : 'i';
    if($value !== '') {
        $text = preg_replace('/\['.$tag.'\](.*?)\[\/'.$tag.'\]/'.$case_sensitive.'s', '$1', $text);
        $text = preg_replace('/\['.$tag.'_ELSE\].*?\[\/'.$tag.'_ELSE\]/'.$case_sensitive.'s', '', $text);
    } else {
        $text = preg_replace('/\['.$tag.'_ELSE\](.*?)\[\/'.$tag.'_ELSE\]/'.$case_sensitive.'s', '$1', $text);
        $text = preg_replace('/\['.$tag.'\].*?\[\/'.$tag.'\]/'.$case_sensitive.'s', '', $text);
        $text = str_replace('{'.$tag.'_ELSE}', $value_else, $text);
    }
    $text = str_replace('{'.$tag.'}', $value, $text);
    return $text;
}

function get_template_file_select($block='', $name='', $selected='', $path='') {
    if($block) {
        if($name === '') {
            $name = 'template_' . $block . '_file';
        }
        if($path === '') {
            $path = PHPWCMS_TEMPLATE . 'inc_cntpart/template-sections/' . $block;
        }
        $files = get_tmpl_files($path, 'tmpl,html,tpl');
        if(count($files)) {
            $select = '<select name="' . $name .'" class="form-select form-select-sm mb-1">';
            $select .= '<option value=""';
            if($selected === '') {
                $select .= ' selected="selected"';
            }
            $select .= '>' . $GLOBALS['BL']['be_admin_template_choose_file'] . '</option>';
            foreach($files as $file) {
                $select .= '<option value="' . html($file) . '"';
                if($selected === $file) {
                    $select .= ' selected="selected"';
                }
                $colon = strpos($file, ':');
                $label = $colon !== false
                    ? substr($file, 0, $colon + 1) . 'inc_cntpart/template-sections/' . $block . '/' . substr($file, $colon + 1)
                    : 'inc_cntpart/template-sections/' . $block . '/' . $file;
                $select .= '>' . html($label) . '</option>';
            }
            $select .= '</select><br />';
            return $select;
        }
        return '<input type="hidden" name="' . $name . '" value="" />';
    }
    return '';
}

/**
 * Add the backend body onload attribute to the rendered page template.
 *
 * @param string $html   Rendered backend page
 * @param mixed  $onload Onload attribute set by an included backend module
 * @return string
 */
function phpwcms_inject_body_onload($html, $onload) {
    if (!is_string($html) || !is_string($onload) || trim($onload) === '') {
        return (string)$html;
    }

    return (string)preg_replace('/<body(\s+[^>]*)?>/i', '<body$1 ' . $onload . '>', $html, 1);
}
