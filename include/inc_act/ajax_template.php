<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// general wrapper for ajax based queries
$phpwcms = array('SESSION_START' => true);
require_once '../config/conf.inc.php';
require_once '../inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lang/backend/en/lang.inc.php';
if(!empty($_SESSION["wcs_user_lang_custom"]) && preg_match('/^[a-z]{2}$/i', $_SESSION["wcs_user_lang"]) && is_file(PHPWCMS_ROOT.'/include/inc_lang/backend/'.substr($_SESSION["wcs_user_lang"],0,2).'/lang.inc.php')) { //use custom lang if available -> was set in login.php
    include(PHPWCMS_ROOT.'/include/inc_lang/backend/'.substr($_SESSION["wcs_user_lang"],0,2).'/lang.inc.php');
}

if (!checkLogin('RETURN')) {
    headerRedirect('', 401);
    die('Sorry, access forbidden');
}
validate_csrf_tokens();
if (!has_admin_permission('admctptemp')) {
    headerRedirect('', 403);
    die('Sorry, access forbidden');
}

//get variables
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$ctntemplate = isset($_REQUEST['template']) ? $_REQUEST['template'] : '';
$ctnid = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
//echo readfile ($ctntemplate);

if ($action == 'form') {
    // constrain the readable file to the frontend template directory —
    // no traversal, no absolute paths
    $safe_template = str_replace('\\', '/', $ctntemplate);
    if ($safe_template === '' || strpos($safe_template, '..') !== false || $safe_template[0] === '/' || preg_match('/^[a-zA-Z]:/', $safe_template) || strpos($safe_template, 'template/') !== 0) {
        die('Sorry, access forbidden');
    }
    $frontend_css = read_textfile($safe_template);
    $frontend_css = ($frontend_css) ? html($frontend_css) : "";
    echo $frontend_css;
} elseif ($action == 'list') {
    echo '<h2>Sites containing this template:</h2><p class="tmpl_menu">';
    $sql =  "SELECT DISTINCT ar.article_title, ar.article_id, ac.acontent_id FROM ".DB_PREPEND."articlecontent ac ";
    $sql .= "INNER JOIN " . DB_PREPEND . "article ar ON ";
    $sql .= "ar.article_id = ac.acontent_aid ";
    $sql .= "WHERE ac.acontent_type="._dbEscape($ctnid)." AND acontent_trash=0 AND article_deleted = 0 AND ";
    if ($ctnid == '8') {
        $sql .= ' acontent_form LIKE ' . _dbEscapeLike($ctntemplate);
    } else {
        $sql .= ' acontent_template = ' . _dbEscape($ctntemplate);
    }


    $data = _dbQuery($sql);
    if(isset($data[0]['article_id'])) {
        foreach($data as $crow) {
            echo '<a href="phpwcms.php?'.html(get_token_get_string()).'&amp;do=articles&amp;p=2&amp;s=1&amp;aktion=2&amp;id='.html($crow['article_id']).'&amp;acid='.html($crow['acontent_id']).'" target="_blank" rel="noopener noreferrer">'.html($crow['article_title']).' <i class="fa-solid fa-pencil-alt text-primary ms-1"></i></a><br />';
        }
    }

    echo '</p>';
}
