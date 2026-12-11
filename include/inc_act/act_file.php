<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

$phpwcms = array('SESSION_START' => true);

require_once '../config/conf.inc.php';
require_once '../inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
checkLogin();
validate_csrf_tokens();
require_once PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/files.private-usage.inc.php';

// Change file status
if(isset($_GET["aktiv"])) {

    list($id, $wert) = explode("|", $_GET["aktiv"]);
    $id     = intval($id);
    $wert   = intval($wert);
    if($wert != 1 && $wert != 0) $wert = 0;
    $sql  = "UPDATE ".DB_PREPEND."file SET f_aktiv=".$wert.", f_changed='".time()."' WHERE f_id=".$id;
    if(!has_admin_permission('fileaction')) {
        $sql .= " AND f_uid=".intval($_SESSION["wcs_user_id"]);
    }
    _dbQuery($sql, 'UPDATE');

} elseif(isset($_GET["public"])) {

    list($id, $wert) = explode("|", $_GET["public"]);
    $id     = intval($id);
    $wert   = intval($wert);
    if($wert != 1 && $wert != 0) $wert = 0;
    $sql = "UPDATE ".DB_PREPEND."file SET f_public=".$wert.", f_changed='".time()."' WHERE f_id=".$id;
    if(!has_admin_permission('fileaction')) {
        $sql .= " AND f_uid=".intval($_SESSION["wcs_user_id"]);
    }
    _dbQuery($sql, 'UPDATE');

} elseif(isset($_GET["delete"])) {

    list($id, $wert) = explode("|", $_GET["delete"]);
    $id     = intval($id);
    $wert   = intval($wert);
    if($wert == 9) {
        $sql = "UPDATE ".DB_PREPEND."file SET f_trash=9, f_changed='".time()."' WHERE f_id=".$id;
        if(!has_admin_permission('filedelete')) {
            $sql .= " AND f_uid=".intval($_SESSION["wcs_user_id"]);
        }
        _dbQuery($sql, 'UPDATE');
    }

} elseif(isset($_GET["trash"])) {

    list($id, $wert) = array_pad(explode("|", $_GET["trash"], 2), 2, 0);
    $id     = intval($id);
    $wert   = intval($wert);

    if($wert == 1 || $wert == 9 || $wert == 0) {

        // A file that is currently referenced in content (red usage status) must
        // not be moved to the trash. The action is disabled in the UI already;
        // this is the server-side safeguard for the value that puts files there.
        $blocked = ($wert == 1 && $id && phpwcms_file_in_use($id));

        if(!$blocked) {
            $sql  = "UPDATE ".DB_PREPEND."file SET f_pid=0, f_trash=".$wert.", f_changed='".time()."' WHERE f_kid=1 AND ";
            $sql .= $id ? "f_id=".$id : "f_trash=1";
            if(!has_admin_permission('filedelete')) {
                $sql .= " AND f_uid=".intval($_SESSION["wcs_user_id"]);
            }
            _dbQuery($sql, 'UPDATE');
        }

    }

} elseif(isset($_GET["paste"])) {

    list($file_id, $dir_id) = explode("|", $_GET["paste"]);
    $file_id    = intval($file_id);
    $dir_id     = intval($dir_id);

    // Only move into the root or an existing folder; users without fileaction
    // permission may only target their own folders.
    $target_ok = ($dir_id === 0);
    if(!$target_ok) {
        $dir_sql = "SELECT f_id FROM ".DB_PREPEND."file WHERE f_id=".$dir_id." AND f_kid=0 AND f_trash=0";
        if(!has_admin_permission('fileaction')) {
            $dir_sql .= " AND f_uid=".intval($_SESSION["wcs_user_id"]);
        }
        $target_ok = _dbQuery($dir_sql, 'COUNT') > 0;
    }

    if($target_ok) {
        $sql  = "UPDATE ".DB_PREPEND."file SET f_pid=".$dir_id.", f_changed='".time()."' WHERE f_id=".$file_id." AND f_kid=1";
        if(!has_admin_permission('fileaction')) {
            $sql .= " AND f_uid=".intval($_SESSION["wcs_user_id"]);
        }
        _dbQuery($sql, 'UPDATE');
    }

}

if(isset($_GET["thumbnail"])) {
    $_SESSION["wcs_user_thumb"] = intval($_GET["thumbnail"]);
}

if(has_admin_permission('adm') || has_admin_permission('filedelete')) { // If user has admin permissions

    $phpwcms['trash_delete_files'] = empty($phpwcms['trash_delete_files']) ? false : true;

    //move deleted files into final deletion directory
    if(isset($_GET['movedeletedfiles']) && intval($_GET['movedeletedfiles']) === intval($_SESSION["wcs_user_id"])) {

        $result = _dbQuery("SELECT * FROM ".DB_PREPEND."file WHERE f_trash=9 AND f_kid=1");

        if(isset($result[0]['f_id'])) {

            //default file storage folder
            $default_path = PHPWCMS_ROOT.$phpwcms["file_path"];
            $tempimg_path = PHPWCMS_ROOT.'/'.PHPWCMS_IMAGES;

            if(!$phpwcms['trash_delete_files']) {
                if(!is_dir($default_path.'can_be_deleted')) {
                    @mkdir($default_path.'can_be_deleted', 0777);
                }
            }

            foreach($result as $row) {

                $delstatus = false;

                // name of the file that should be moved or deleted
                $filename = ($row['f_ext']) ? $row['f_hash'].'.'.$row['f_ext'] : $row['f_hash'];

                if(is_file($default_path.$filename)) {

                    if($phpwcms['trash_delete_files']) {
                        if(@unlink($default_path.$filename)) {
                            $delstatus = true;
                        }
                    } elseif(@rename($default_path.$filename, $default_path.'can_be_deleted/'.$filename)) {
                        $delstatus = true;
                    }

                } else {

                    $delstatus = true;

                }

                if($delstatus) {

                    $sql_f  = "UPDATE ".DB_PREPEND."file SET f_trash=8 WHERE f_id=".$row['f_id']." AND f_kid=1";
                    _dbQuery($sql_f, 'UPDATE');

                }
            }
        }

        // clean pre-rendered thumbnail images
        $thumbnails = returnFileListAsArray(PHPWCMS_THUMB, 'jpg,jpeg,gif,png');
        if(is_array($thumbnails) && count($thumbnails)) {

            foreach($thumbnails as $thumbnail) {

                @unlink(PHPWCMS_THUMB.$thumbnail['filename']);

            }
        }

    }
}

$ref = empty($_SESSION['REFERER_URL']) ? PHPWCMS_URL.'phpwcms.php?'.get_token_get_string() : $_SESSION['REFERER_URL'];

headerRedirect($ref);
