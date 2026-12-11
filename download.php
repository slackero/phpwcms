<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

$phpwcms = array();

require_once __DIR__ . '/include/config/conf.inc.php';

if( !empty($phpwcms['SESSION_FEinit']) ) {
    $phpwcms['SESSION_START'] = true;
}

require_once __DIR__ . '/include/inc_lib/default.inc.php';
$phpwcms = phpwcms_config($phpwcms);
if (!defined('FEUSER_LOGIN_STATUS')) {
    define('FEUSER_LOGIN_STATUS', 0);
}
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
if(empty($phpwcms['sanitize_dlname'])) {
    $phpwcms['sanitize_dlname'] = false;
} else {
    $phpwcms['sanitize_dlname'] = true;
    require_once PHPWCMS_ROOT.'/include/inc_lib/charset_helper.inc.php';
}

// try to get hash for file download
$success    = false;
$hash       = false;
$countonly  = !empty($_GET['countonly']);
$hash       = empty($_GET['f']) ? '' : clean_slweg($_GET['f']);

if(isset($_GET['target'])) {
    $phpwcms["inline_download"] = empty($_GET['target']) ? 0 : 1;
} elseif(!isset($phpwcms["inline_download"])) {
    $phpwcms["inline_download"] = 0;
}

if(!empty($hash) && strlen($hash) === 32) {

    require_once PHPWCMS_ROOT.'/include/inc_lib/functions.file.inc.php';
    require_once PHPWCMS_ROOT.'/include/inc_front/front.func.inc.php';

    _checkFrontendUserAutoLogin();

    // get file info - limit 1 entry
    $download = _getFileInfo($hash, 1);

    if(is_array($download) && count($download)) {
        // all we need is the first array value

        $download = current($download);

        // ok fine - we have download information
        // then count up download try for this file
        $sql  = "UPDATE ".DB_PREPEND."file SET f_dlstart=f_dlstart+1 ";
        $sql .= "WHERE f_hash="._dbEscape($download["f_hash"])." LIMIT 1";
        _dbQuery($sql, 'UPDATE');

        $fileinfo = array();

        $fileinfo['filename'] = $download["f_hash"];
        if($download["f_ext"]) {
            $fileinfo['filename'] .= '.'.$download["f_ext"];
        }

        // just count up a download
        if($countonly) {

            $success = true;

        // just use built-in download
        } else {

            $fileinfo['path']       = PHPWCMS_ROOT.$phpwcms["file_path"];
            $fileinfo['filesize']   = $download['f_size'];
            $fileinfo['method']     = empty($phpwcms["inline_download"]) ? 'attachment' : dl_file_disposition($download["f_ext"]);
            $fileinfo['mimetype']   = $download["f_type"];
            $fileinfo['file']       = $fileinfo['path'].$fileinfo['filename'];
            $fileinfo['extension']  = $download["f_ext"];
            $fileinfo['realfname']  = $phpwcms['sanitize_dlname'] ? phpwcms_remove_accents($download["f_name"]) : $download["f_name"];

            // start download
            $success = dl_file_resume($fileinfo['file'], $fileinfo, true);

        }
    }

// we hack in the stream.php here
} elseif( ($file = isset($_GET['file']) ? clean_slweg($_GET['file'], 40) : '') ) {

    // only hash-based storage names (32 hex chars + optional extension) may be
    // accessed, and every request must pass archive visibility checks
    $filename   = basename($file);
    $file       = PHPWCMS_ROOT.'/'.PHPWCMS_FILES . $filename;

    if(is_file($file) && preg_match('/^([a-f0-9]{32})(?:\.([a-z0-9]{1,10}))?$/', $filename, $matches)) {

        require_once PHPWCMS_ROOT.'/include/inc_lib/functions.file.inc.php';
        require_once PHPWCMS_ROOT.'/include/inc_front/front.func.inc.php';

        _checkFrontendUserAutoLogin();

        $fileHash = $matches[1];
        $fileExt  = isset($matches[2]) ? strtolower($matches[2]) : '';
        $download = _getFileInfo($fileHash, 1);

        if(is_array($download) && count($download)) {

            $download = current($download);
            $dbExt    = strtolower((string)($download['f_ext'] ?? ''));

            if($fileExt === '' || $fileExt === $dbExt) {

                $extension   = $dbExt !== '' ? $dbExt : which_ext($file);
                $disposition = dl_file_disposition($extension);
                $mime        = get_mimetype_by_extension($extension);

                if($disposition === 'inline' && extension_loaded('fileinfo') && ($finfo = finfo_open(FILEINFO_MIME))) {
                    $detected = finfo_file($finfo, $file);
                    unset($finfo);
                    if(empty($detected) || !is_inline_mimetype($detected)) {
                        $disposition = 'attachment';
                    } else {
                        $mime = $detected;
                    }
                } elseif($disposition === 'inline' && !is_inline_mimetype($mime)) {
                    $disposition = 'attachment';
                }

                header('Content-Type: ' . $mime);
                header('X-Content-Type-Options: nosniff');

                if(!isset($_GET['ios']) || $disposition !== 'inline') {
                    $dl_name = !empty($download['f_name']) ? $download['f_name'] : $filename;
                    if(!empty($phpwcms['sanitize_dlname'])) {
                        $dl_name = phpwcms_remove_accents($dl_name);
                    }
                    header('Content-Disposition: ' . $disposition . '; ' . phpwcms_content_disposition_filename($dl_name));
                }

                if(BROWSER_OS == 'iOS') {

                    rangeDownload($file);

                } else {

                    header('Content-Transfer-Encoding: binary');
                    header('Content-Length: ' . filesize($file));

                    readfile($file);

                }

                $success = true;

            }

        }

    }

}

if($success) {

    if(isset($download["f_hash"]) && $download["f_hash"] !== '') {
        $sql  = "UPDATE ".DB_PREPEND."file SET f_dlfinal=f_dlfinal+1 ";
        $sql .= "WHERE f_hash="._dbEscape($download["f_hash"])." LIMIT 1";
        _dbQuery($sql, 'UPDATE');
    }

    if($countonly) {

        headerRedirect(PHPWCMS_URL . PHPWCMS_FILES . $fileinfo['filename']);

    }

} else {

    headerRedirect('', 404);
    echo '<h1>404 File Not Found</h1>';

}

exit();
