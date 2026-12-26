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
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}
// ----------------------------------------------------------------

require_once PHPWCMS_ROOT.'/include/inc_lib/template_sets.inc.php';

//predefine values
$content['cat']                 = '';
$content['metakey']             = '';
$content['struct']              = get_struct_data(); //reads the complete structure as array
$content['article_date']        = time();
$content['redirect']            = ['code' => ''];
$content['all_keywords']        = '';
$content['globalRT']            = [];
$content['aId_CpPage']          = 0; // set default content part pagination page (0 and 1) are the same
$content['CpTrigger']           = []; // array to hold content part trigger functions
$content['404error']            = ['status' => false, 'id' => '', 'aid' => '', 'alias' => ''];
$content['set_canonical']       = false;
$content['canonical_structure'] = false;
$content['overwrite_canonical'] = '';
$content['cptab']               = []; // array to hold content part based tabs
$content['images']              = [];
$content['opengraph']           = ['support' => true, 'type' => 'website', 'render' => !empty($phpwcms['set_sociallink']['render'])]; // will hold all relevant open graph information
$pagelayout                     = [];
$no_content_for_this_page       = false;
$alias                          = '';
$PERMIT_ACCESS                  = true; // by default set all content without permissions
$CUSTOM                         = []; // var that holds result of content part "php var"
$phpwcms['preview_mode']          = false;

// reset force redirect in case it is a POST
if(!empty($_POST)) {
    $phpwcms['force301_id2alias']   = false;
    $phpwcms['force301_2struct']    = false;

    // handle preview mode
} elseif(isset($_GET['phpwcms-preview'])) {
    $phpwcms['force301_id2alias']   = false;
    $phpwcms['force301_2struct']    = false;
    unset($_GET['phpwcms-preview'], $_getVar['phpwcms-preview']);
    checkLoginCount();
    if(empty($_SESSION['wcs_user'])) {
        headerRedirect(abs_url());
    }
    $phpwcms['preview_mode']        = true;
}

define('PREVIEW_MODE', $phpwcms['preview_mode']);

//method to get the right action values
//if there is only the ?alias try to find the right category
if(isset($_GET['id'])) {

    $aktion = explode(',', $_GET['id'], 6);
    $aktion[0] = (int)$aktion[0];
    $aktion[1] = isset($aktion[1]) ? (int)$aktion[1] : 0;
    $aktion[2] = isset($aktion[2]) ? (int)$aktion[2] : 0;
    $aktion[3] = isset($aktion[3]) ? (int)$aktion[3] : 1;
    $aktion[4] = isset($aktion[4]) ? (int)$aktion[4] : 0;
    $aktion[5] = isset($aktion[5]) ? (int)$aktion[5] : 0;

    // check if article category is given and available
    if(!isset($content['struct'][ $aktion[0] ])) {

        $content['404error']['id']      = $aktion[0];
        $content['404error']['aid']     = $aktion[1];
        $content['404error']['status']  = true;

        $aktion[0] = 0;

        // OK in case not we should check if given article ID is correct
        if($aktion[1]) {
            $sql  = 'SELECT article_id, article_cid FROM '.DB_PREPEND.'article WHERE ';
            $sql .= 'article_deleted=0 AND article_aktiv=1 AND article_id='.$aktion[1].' LIMIT 1';
            $aktion[1] = 0; //reset
            $result = _dbQuery($sql);

            if(isset($result[0]['article_id'])) {
                $aktion[0] = $result[0]['article_cid'];
                $aktion[1] = $result[0]['article_id'];
                $content['404error']['status'] = false;
            }
        }

        if($content['404error']['status'] === false) {
            $GLOBALS['_getVar']['id'] = implode(',', $aktion);
            headerRedirect(abs_url( [], [], '', 'urlencode'), 404);
        }
    }

    // Force 301 Redirect when alias is available
    if($content['404error']['status'] === false && !empty($phpwcms['force301_id2alias']) && !empty($content['struct'][ $aktion[0] ]['acat_alias'])) {
        headerRedirect(abs_url([], [], $content['struct'][ $aktion[0] ]['acat_alias'], 'urlencode'), 301);
    }

} elseif(isset($_GET['aid'])) {
    // try to find correct structure
    $aktion = [0,0,0,0,1,0];

    $_GET['aid']            = explode('-', $_GET['aid'], 2); // now check for cp pagination
    $content['aId_CpPage']  = isset($_GET['aid'][1]) ? (int)$_GET['aid'][1] : 0; // set cp paginate page
    $_GET['aid']            = (int)$_GET['aid'][0];
    if($_GET['aid']) {

        $sql  = 'SELECT article_cid, article_alias FROM '.DB_PREPEND.'article WHERE ';
        $sql .= 'article_deleted=0 AND article_id='.$_GET['aid'].' ';
        if(VISIBLE_MODE === 0) {
            $sql .= 'AND article_aktiv=1 ';
        } elseif(VISIBLE_MODE === 1) {
            $sql .= 'AND (article_aktiv=1 OR article_uid='. (int)($_SESSION['wcs_user_id'] ?? 0) .') ';
        }
        $sql .= 'LIMIT 1';

        $result = _dbQuery($sql);

        if(isset($result[0]['article_cid'])) {
            $aktion[0] = $result[0]['article_cid'];
            $aktion[1] = $_GET['aid'];

            // Force 301 Redirect when alias is available
            if(!empty($phpwcms['force301_id2alias']) && !$content['aId_CpPage'] && !empty($result[0]['article_alias'])) {
                headerRedirect(abs_url([], [], $result[0]['article_alias'], 'urlencode'), 301);
            }

        } else {

            $content['404error']['status'] = true;

        }

        $content['404error']['id']  = $aktion[0];
        $content['404error']['aid'] = $aktion[1];
    }

    if(!$aktion[1]) {
        $content['aId_CpPage'] = 0; // no article = no pagination
    }

} else {
    // check the alias
    $aktion = [0,0,0,1,0,0];

    if(count($GLOBALS['_getVar'])) {
        reset($GLOBALS['_getVar']);
        $alias = key($GLOBALS['_getVar']);

        if($alias && $GLOBALS['_getVar'][$alias] === '') { // alias must be empty ""

            $sql  = '(SELECT acat_id, (0) AS article_id, 1 AS aktion3, 0 AS aktion4 FROM ' . DB_PREPEND . 'articlecat ';
            $sql .= 'WHERE acat_trash=0 AND acat_aktiv=1 AND acat_alias=' . _dbEscape($alias) . ')';
            $sql .= ' UNION ';
            $sql .= '(SELECT article_cid AS acat_id, article_id, 0 AS aktion3, 1 AS aktion4 FROM ' . DB_PREPEND . 'article ';
            $sql .= 'WHERE article_deleted=0 AND article_aktiv=1 AND article_alias=' . _dbEscape($alias) . ') ';
            $sql .= 'LIMIT 1';

            $row = _dbQuery($sql);

            if(isset($row[0]['acat_id'])) {

                $aktion[0] = $row[0]['acat_id'];
                $aktion[1] = $row[0]['article_id'];
                $aktion[3] = $row[0]['aktion3'];
                $aktion[4] = $row[0]['aktion4'];

                define('PHPWCMS_ALIAS', $alias);

            } elseif($alias == $indexpage['acat_alias']) {

                define('PHPWCMS_ALIAS', $alias);

            } else {

                $content['404error']['status'] = true;

            }

            $content['404error']['id']      = $aktion[0];
            $content['404error']['aid']     = $aktion[1];
            $content['404error']['alias']   = $alias;

        }
    }

}
if(isset($_GET['print'])) {

    $aktion[2] = 1;
    $_is_pdf_req = (int)$_GET['print'] === 2;
    $_use_wkhtmltopdf = $_is_pdf_req && !empty($phpwcms['wkhtmltopdf_path']) && is_executable((string)$phpwcms['wkhtmltopdf_path']);
    $_want_mpdf = !$_use_wkhtmltopdf && !empty($phpwcms['enable_pdf']) && $_is_pdf_req;
    define(
        'PRINT_PDF',
        $_use_wkhtmltopdf
        || ($_want_mpdf && load_optional_mpdf())
    );
    unset($_is_pdf_req, $_use_wkhtmltopdf, $_want_mpdf, $_getVar['print'], $_GET['print']);

}

// in case of detected 404 error
if($content['404error']['status'] === true) {

    // Check if it is a 404 error redirect
    $content['404error']['redirect_url'] = '';

    if($content['404error']['alias'] === 'r404' || (isset($_SERVER['REDIRECT_STATUS']) && $_SERVER['REDIRECT_STATUS'] == 404)) {

        // test against $_SERVER[REDIRECT_URL] and check original
        // try to detect and remove $phpwcms[root]
        if(!empty($_SERVER['REDIRECT_URL'])) {

            $content['404error']['redirect_url'] = trim($_SERVER['REDIRECT_URL'], '/');

            if($phpwcms['root'] && $content['404error']['redirect_url']) {
                $content['404error']['redirect_url'] = substr_replace($content['404error']['redirect_url'], '', 0, strlen($phpwcms['root']));
            }
        }
    }

    if($content['404error']['redirect_url']) {

        if($phpwcms['rewrite_url'] && $phpwcms['rewrite_ext']) {

            $content['404error']['rewrite_ext_length'] = strlen($phpwcms['rewrite_ext']);

            if(substr($content['404error']['redirect_url'], $content['404error']['rewrite_ext_length'] * -1) === $phpwcms['rewrite_ext']) {

                $alias = substr($content['404error']['redirect_url'], 0, strlen($content['404error']['redirect_url']) - $content['404error']['rewrite_ext_length']);

                $sql  = '(SELECT acat_id, (0) AS article_id, 1 AS aktion3, 0 AS aktion4 FROM ' . DB_PREPEND . 'articlecat ';
                $sql .= 'WHERE acat_trash=0 AND acat_aktiv=1 AND acat_alias=' . _dbEscape($alias) . ')';
                $sql .= ' UNION ';
                $sql .= '(SELECT article_cid AS acat_id, article_id, 0 AS aktion3, 1 AS aktion4 FROM ' . DB_PREPEND . 'article ';
                $sql .= 'WHERE article_deleted=0 AND article_aktiv=1 AND article_alias=' . _dbEscape($alias) . ') ';
                $sql .= 'LIMIT 1';

                $row = _dbQuery($sql);

                if(isset($row[0]['acat_id'])) {

                    $aktion[0] = $row[0]['acat_id'];
                    $aktion[1] = $row[0]['article_id'];
                    $aktion[3] = $row[0]['aktion3'];
                    $aktion[4] = $row[0]['aktion4'];

                    if(!defined('PHPWCMS_ALIAS')) {
                        define('PHPWCMS_ALIAS', $alias);
                    }
                    $content['404error']['status'] = false;

                } elseif($alias == $indexpage['acat_alias']) {

                    if(!defined('PHPWCMS_ALIAS')) {
                        define('PHPWCMS_ALIAS', $alias);
                    }
                    $content['404error']['status'] = false;

                }
            }
        }

        if($content['404error']['status']) {
            // ToDo: maybe Check against structure/article alias and redirect
            $content['404error']['where'] = sprintf('alias LIKE %s', _dbEscape($content['404error']['alias']));
            $content['404error']['alias'] = $content['404error']['redirect_url'];
        }

    } else {

        $content['404error']['where'] = sprintf('id=%d AND aid=%d AND alias LIKE %s', $content['404error']['id'], $content['404error']['aid'], _dbEscape($content['404error']['alias']));

    }

    if($content['404error']['status']) {

        // does the combination still exists in the database
        $content['404error']['result'] = _dbGet('redirect', '*', $content['404error']['where']);

        if(isset($content['404error']['result'][0])) {

            $content['404error']['result'] = $content['404error']['result'][0];

            _dbUpdate('redirect', ['views' => (int)$content['404error']['result']['views'] + 1], 'rid='.$content['404error']['result']['rid']);

            // Test for redirect
            if($content['404error']['result']['active'] == 1) {

                // HTTP Status
                // 301, 302 (default), 307, 401, 404, 503
                $content['404error']['result']['code'] = empty($content['404error']['result']['code']) ? 302 : (int)$content['404error']['result']['code'];

                // Redirect to Home
                // home (empty), alias, id, aid, link
                if(empty($content['404error']['result']['type'])) {

                    $content['404error']['result']['target'] = getStructureChildEntryHref($content['struct'][0]);
                    $content['404error']['result']['target'] = PHPWCMS_URL . $content['404error']['result']['target']['link'];
                    headerRedirect($content['404error']['result']['target'], $content['404error']['result']['code']);

                } elseif($content['404error']['result']['target']) {

                    switch($content['404error']['result']['type']) {

                    case 'alias':
                        $content['404error']['result']['target'] = abs_url([], [], $content['404error']['result']['target'], 'rawurlencode');
                        headerRedirect($content['404error']['result']['target'], $content['404error']['result']['code']);
                        break;

                    case 'id':
                        $content['404error']['result']['target'] = abs_url([], [], 'id='.$content['404error']['result']['target'], 'rawurlencode');
                        headerRedirect($content['404error']['result']['target'], $content['404error']['result']['code']);
                        break;

                    case 'aid':
                        $content['404error']['result']['target'] = abs_url([], [], 'aid='.$content['404error']['result']['target'], 'rawurlencode');
                        headerRedirect($content['404error']['result']['target'], $content['404error']['result']['code']);
                        break;

                    case 'link':
                        headerRedirect($content['404error']['result']['target'], $content['404error']['result']['code']);
                        break;

                    }

                }
            }

            $content['404error']['result'] = NULL;

        } elseif(!empty($phpwcms['log_404error'])) {

            // Store failed page access
            _dbInsert('redirect', [
                'id'    => $content['404error']['id'],
                'aid'   => $content['404error']['aid'],
                'alias' => $content['404error']['alias'],
                'views' => 1
            ]);
        }

    } else {

        // Send 200 OK
        headerRedirect('', 200, false);

    }
}

// define special OUTPUT format/action
$phpwcms['output_action'] = false;
if(!empty($_GET['phpwcms_output_action']) || !empty($_POST['phpwcms_output_action'])) {

    // split by function - value: F-function1|function2|function3--S-SECT1|SECT2|SECT3
    $phpwcms['output_action'] = explode('--', clean_slweg( empty($_GET['phpwcms_output_action']) ? $_POST['phpwcms_output_action'] : $_GET['phpwcms_output_action'] ));
    unset(
        $_GET['phpwcms_output_action'],
        $_POST['phpwcms_output_action'],
        $_getVar['phpwcms_output_action']
    );

    if(is_array($phpwcms['output_action'])) {
        $phpwcms['output_function'] = [];
        $phpwcms['output_section']  = [];

        foreach($phpwcms['output_action'] as $value) {
            $value = trim($value);
            $value_type = strtoupper(substr($value, 0, 1));
            if($value_type === 'F') {
                $value = explode('|', substr($value, 2));
                $output_key = 'output_function';
            } elseif($value_type === 'S') {
                $value = explode('|', substr($value, 2));
                $output_key = 'output_section';
            } else {
                continue;
            }

            if(is_array($value)) {
                foreach($value as $_value) {
                    $_value = trim($_value);
                    if($_value != '') {
                        $phpwcms[$output_key][$_value] = $_value;
                    }
                }
            }
        }

        $phpwcms['output_action'] = count($phpwcms['output_function']) || count($phpwcms['output_section']);
    } else {
        $phpwcms['output_action'] = false;
    }
}

//define the current article category ID
$content['cat_id']  = $aktion[0];
// set default to empty string, to get back the old behavior use
// frontend_render and set
// $content['body_id'] = $content["cat_id"];
$content['body_id'] = '';

// check if current level is a redirect level
if(!empty($content['struct'][ $content['cat_id'] ]['acat_redirect'])) {
    $redirect = get_redirect_link( $content['struct'][ $content['cat_id'] ]['acat_redirect'] );
    headerRedirect($redirect['link'], 301);
}
// Check if curret level is forced for SSL
if(!PHPWCMS_SSL && (!empty($phpwcms['site_ssl_mode']) || !empty($content['struct'][ $content['cat_id'] ]['acat_ssl']))) {
    if(!empty($GLOBALS['_getVar']) && count($GLOBALS['_getVar'])) {
        $query_string = returnGlobalGET_QueryString('rawurlencode');
        if($query_string === '?') {
            $query_string = '';
        }
    } else {
        $query_string = '';
    }
    if($query_string && !PHPWCMS_REWRITE) {
        $query_string = 'index.php' . $query_string;
    }
    headerRedirect($phpwcms['site_ssl_url'] . $query_string, 301);
}

//try to find current tree depth
$LEVEL_ID       = [];
$LEVEL_KEY      = [];
$LEVEL_STRUCT   = [];
$level_ID_array = get_breadcrumb($content['cat_id'], $content['struct']);
$level_count    = 0;
foreach($level_ID_array as $key => $value) {
    $LEVEL_ID[$level_count]     = $key;
    $LEVEL_KEY[$key]            = $level_count;
    $LEVEL_STRUCT[$level_count] = $content['struct'][$key]['acat_name'];
    if($PERMIT_ACCESS && $content['struct'][$key]['acat_regonly']) {
        $PERMIT_ACCESS          = false; // only users have been logged in get access
    }
    $level_count++;
}

define('PERMIT_ACCESS', $PERMIT_ACCESS);
// frontend login check
_checkFrontendUserAutoLogin();

// read the template information for the current page based on structure
if(!empty($content['struct'][ $content['cat_id'] ]['acat_template'])) {
    //if there is a template defined for this structure level
    //then choose the template information based on this ID
    $sql  = 'SELECT template_var FROM ' .DB_PREPEND. 'template WHERE template_trash=0 AND ';
    $sql .= 'template_id=' .$content['struct'][ $content['cat_id'] ]['acat_template']. ' LIMIT 1';
    $result = _dbQuery($sql);
    if(isset($result[0]['template_var'])) {
        $block = @unserialize($result[0]['template_var'], ['allowed_classes' => false]);
    }
}
if(!isset($block)) {
    // if template ID is not defined or there is a problem with level's template ID then
    // choose the default template or if no default template defined choose the next one
    $sql  = 'SELECT template_var FROM ' .DB_PREPEND. 'template ';
    $sql .= 'WHERE template_trash=0 ORDER BY template_default DESC LIMIT 1';
    $result = _dbQuery($sql);
    if(isset($result[0]['template_var'])) {
        $block = @unserialize($result[0]['template_var'], ['allowed_classes' => false]);
    }
}

$block['bodyjs'] = [];

// strip [comment] blocks from layout block templates before any rendering
foreach (['htmlhead', 'headertext', 'maintext', 'footertext', 'lefttext', 'righttext', 'errortext'] as $block_text_key) {
    if (isset($block[$block_text_key]) && is_string($block[$block_text_key])) {
        $block[$block_text_key] = strip_template_comment_blocks($block[$block_text_key]);
    }
}
foreach (array_keys($block) as $block_text_key) {
    if (str_starts_with((string)$block_text_key, 'customblock_') && is_string($block[$block_text_key])) {
        $block[$block_text_key] = strip_template_comment_blocks($block[$block_text_key]);
    }
}

// compatibility for older releases where only
// 1 css file could be stored per template
if(is_string($block['css'])) {
    $block['css'] = [$block['css']];
}

// template defaults
$template_default['classes'] = isset($template_default['classes']) ? array_merge($phpwcms['default_template_classes'], $template_default['classes']) : $phpwcms['default_template_classes'];
$template_default['attributes'] = isset($template_default['attributes']) ? array_merge($phpwcms['default_template_attributes'], $template_default['attributes']) : $phpwcms['default_template_attributes'];
if(empty($template_default['attributes']['data-gallery'])) {
    $template_default['attributes']['data-gallery'] = 'gallery';
}

$GLOBALS['phpwcms']['template_set'] = phpwcms_template_set_active();
foreach (phpwcms_template_set_config_files($GLOBALS['phpwcms']['template_set']) as $set_config_file) {
    include $set_config_file;
}
$block['set_head'] = phpwcms_template_set_head($GLOBALS['phpwcms']['template_set']);

// is this a onepage template, also egalize the related variable
$block['onepage'] = !empty($block['onepage']);
// set the one page constant
define('IS_ONEPAGE_TEMPLATE', $block['onepage']);

// check if template_defaults should be overwritten
if(!empty($block['overwrite'])) {
    $block['overwrite'] = str_replace('/', '', $block['overwrite']);
    $overwrite_file = phpwcms_template_file_path(PHPWCMS_TEMPLATE.'inc_settings/template_default', $block['overwrite']);
    if($overwrite_file === '') {
        $overwrite_file = phpwcms_template_set_settings_file($block['overwrite']);
    }
    if($overwrite_file !== '') {
        include $overwrite_file;
    }
}
if(!empty($content['struct'][ $content['cat_id'] ]['acat_overwrite'])) {
    $block['overwrite'] = str_replace('/', '', $content['struct'][ $content['cat_id'] ]['acat_overwrite']);
    $overwrite_file = phpwcms_template_file_path(PHPWCMS_TEMPLATE.'inc_settings/template_default', $block['overwrite']);
    if($overwrite_file === '') {
        $overwrite_file = phpwcms_template_set_settings_file($block['overwrite']);
    }
    if($overwrite_file !== '') {
        include $overwrite_file;
    }
}

// search highlight prefix/suffix
if(isset($template_default['search_highlight']['prefix'])) {
    $phpwcms['search_highlight'] = array_merge($phpwcms['search_highlight'], $template_default['search_highlight']);
}

// load frontend JavaScript lib file
require PHPWCMS_ROOT.'/include/inc_front/js.inc.php';

// retrieve pagelayout info
// check how the content should be rendered based on pagelayout render value
$block['layout'] = (int)$block['layout'];
$sql  = 'SELECT pagelayout_var FROM ' .DB_PREPEND. 'pagelayout WHERE pagelayout_trash=0 ';
$sql .= $block['layout'] ? 'AND pagelayout_id=' .$block['layout'] : 'ORDER BY pagelayout_default DESC';
$sql .= ' LIMIT 1';
$result = _dbQuery($sql);
if(isset($result[0]['pagelayout_var'])) {
    $pagelayout = @unserialize($result[0]['pagelayout_var'], ['allowed_classes' => false]);
    // if print action
    if($aktion[2] === 1) {
        $pagelayout = [
            'layout_title' => $pagelayout['layout_title'],
            'layout_customblocks' => $pagelayout['layout_customblocks'],
            'layout_noborder' => $pagelayout['layout_noborder']
        ];
    }
}
if(empty($pagelayout)) {
    // if no pagelayout could be found
    die('There is no pagelayout available. Please <a href="'.
        PHPWCMS_URL.get_login_file().'">login</a> to the admin section and <a href="'.
        PHPWCMS_URL.'phpwcms.php?do=admin&amp;p=8">create one here</a>!');
}
// Pagetitle
if(empty($pagelayout['layout_title'])) {
    $content['pagetitle'] = '';
} else {
    $content['pagetitle'] = $pagelayout['layout_title'];
    $content['opengraph']['title'] = $pagelayout['layout_title'];
}

//generate the colspan attribute
$colspan = get_colspan($pagelayout);

// now initialize content blocks like CONTENT, HEADER, LEFT, RIGHT, FOOTER
$content['main']            = ''; // {CONTENT}
$content['CB']['LEFT']      = ''; // {LEFT}
$content['CB']['RIGHT']     = ''; // {RIGHT}
$content['CB']['HEADER']    = ''; // {HEADER}
$content['CB']['FOOTER']    = ''; // {FOOTER}
// and try to add and initialize custom blocks
if(!empty($pagelayout['layout_customblocks'])) {
    $custom_blocks = explode(', ', $pagelayout['layout_customblocks']);
    foreach($custom_blocks as $value) {
        if($value !== '') {
            $content['CB'][$value] = '';
        }
    }
    unset($custom_blocks);
}

$phpwcms['donottrack'] = !empty($block['donottrack']) && isset($_SERVER['HTTP_DNT']) && $_SERVER['HTTP_DNT'] === '1';
$phpwcms['cookie_consent'] = false;
$phpwcms['cookie_consent_dismiss'] = false;
$phpwcms['cookie_consent_v3'] = [
    'necessary' => true,
    'functionality' => false,
    'analytics' => false,
    'marketing' => false,
    'social' => false,
];
if (empty($block['require_consent']['cookie_name'])) {
    if (empty($phpwcms['cookie_consent_name'])) {
        $phpwcms['cookie_consent_name'] = !empty($block['cc_v3']['enable']) ? 'cc_cookie' : 'cookieconsent_dismissed';
    }
} else {
    $phpwcms['cookie_consent_name'] = $block['require_consent']['cookie_name'];
}
if (empty($block['require_consent']['cookie_value'])) {
    if (empty($phpwcms['cookie_consent_value'])) {
        $phpwcms['cookie_consent_value'] = 'yes';
    }
} else {
    $phpwcms['cookie_consent_value'] = $block['require_consent']['cookie_value'];
}
if (!empty($block['cc_v3']['enable'])) {
    if (empty($phpwcms['cookie_consent_name']) || $phpwcms['cookie_consent_name'] === 'cookieconsent_dismissed') {
        $phpwcms['cookie_consent_name'] = 'cc_cookie';
    }
    $phpwcms['cookie_consent_value'] = '';
    if (isset($_COOKIE[$phpwcms['cookie_consent_name']])) {
        $cookie_consent_v3 = json_decode($_COOKIE[$phpwcms['cookie_consent_name']], true);
        if (!empty($cookie_consent_v3['categories']) && is_array($cookie_consent_v3['categories'])) {
            if (in_array('necessary', $cookie_consent_v3['categories'])) {
                $phpwcms['cookie_consent'] = false; // necessary cookies are always allowed
            }
            if (in_array('functionality', $cookie_consent_v3['categories'])) {
                $phpwcms['cookie_consent_v3']['functionality'] =  true;
            }
            if (in_array('analytics', $cookie_consent_v3['categories'])) {
                $phpwcms['cookie_consent_v3']['analytics'] =  true;
            } else {
                $block['tracking_ga']['enable'] = false;
                $block['tracking_piwik']['enable'] = false;
                $block['tracking_gtm']['enable'] = false;
            }
            if (in_array('marketing', $cookie_consent_v3['categories'])) {
                $phpwcms['cookie_consent_v3']['marketing'] =  true;
            }
            if (in_array('social', $cookie_consent_v3['categories'])) {
                $phpwcms['cookie_consent_v3']['social'] =  true;
            }
        } elseif (!empty($block['require_consent']['enable'])) {
            $phpwcms['donottrack'] = true;
        }
    } elseif (!empty($block['require_consent']['enable'])) {
        $phpwcms['donottrack'] = true;
    }
} elseif (!empty($block['require_consent']['enable'])) {
    if (isset($_COOKIE[$phpwcms['cookie_consent_name']])) {
        $phpwcms['cookie_consent'] = true;
        if (str_contains($_COOKIE[$phpwcms['cookie_consent_name']], $phpwcms['cookie_consent_value'])) {
            $phpwcms['cookie_consent_dismiss'] = true;
        } else {
            $phpwcms['donottrack'] = true;
        }
    } else {
        $phpwcms['donottrack'] = true;
    }
}

// try to include custom functions or what ever you want to do at this point of the script
// default dir: "phpwcms_template/inc_script/frontend_init"; only *.php files are allowed there
if($phpwcms['allow_ext_init']) {
    if(count($custom_includes = get_tmpl_files(PHPWCMS_TEMPLATE.'inc_script/frontend_init', 'php'))) {
        foreach($custom_includes as $value) {
            include_once PHPWCMS_TEMPLATE.'inc_script/frontend_init/'.$value;
        }
    }
}
// include custom frontend init scripts based on module definitions
if(count($phpwcms['modules_fe_init'])) {
    foreach($phpwcms['modules_fe_init'] as $value) {
        include_once $value;
    }
}

// redirect to login form if user is not logged in and has no permission to access level
if(!PERMIT_ACCESS && !_getFeUserLoginStatus()) {

    if(!empty($block['feloginurl'])) {
        $template_default['login_form_url'] = str_replace('{SITE}', PHPWCMS_URL, $block['feloginurl']);
    } elseif(empty($template_default['login_form_url'])) {
        $template_default['login_form_url'] = PHPWCMS_URL;
    }

    // store current URL
    $_SESSION['LOGIN_REDIRECT'] = decode_entities(FE_CURRENT_URL);

    // redirect to login form
    headerRedirect($template_default['login_form_url'], 401);
}

//reads all articles for active cat into array
$content['articles']            = get_actcat_articles_data($content['cat_id']);
$content['article_list_count']  = count($content['articles']);

// generating a list of articles inside the current article category
if(!$aktion[4]) {

    if($content['404error']['status'] === false && ($content['article_list_count'] || $content['struct'][ $content['cat_id'] ]['acat_topcount'] == -1)) {

        $content['opengraph']['type'] = 'article';

        if($content['struct'][ $content['cat_id'] ]['acat_topcount'] == -1 || ($content['article_list_count'] === 1 && empty($template_default['settings']['force_article_list_mode']))) {
            // if($temp_counter == 1) {
            // if only 1 article for this category available
            // then show this article directly
            // sets article ID to this only 1 article
            foreach($content['articles'] as $key => $value) {
                $aktion[1] = (int)$key;
                break;
            }
            $aktion[4] = 1; // this needs to be set to 1 for showing the article

            // the article is shown implicitly, the structure URL stays canonical
            $content['canonical_structure'] = true;

            // enable canonical <link> tag
            $content['set_canonical'] = true;

        } else {

            // there is more than 1 article inside this category

            //enym enable structure fe link for listing mode
            if(FE_EDIT_LINK && $_SESSION['wcs_user_admin']) {
                $content['main'] .= getFrontendEditLink('structure', $content['cat_id']);
            }

            // -> list all - the 1st will be shown with summary and such stuff
            $content['main'] .= list_articles_summary();

        }

    } else {

        $no_content_for_this_page = true;

    }

} elseif($content['article_list_count'] === 1) {

    // enable canonical <link> tag
    $content['set_canonical'] = true;

}

// Force 301 Redirect to structure alias
if($content['set_canonical'] && !empty($phpwcms['force301_2struct']) && !$content['aId_CpPage'] && empty($content['struct'][ $aktion[0] ]['acat_disable301']) && !empty($content['struct'][ $aktion[0] ]['acat_alias']) && (!defined('PHPWCMS_ALIAS') || PHPWCMS_ALIAS != $content['struct'][ $aktion[0] ]['acat_alias'])) {
    headerRedirect(abs_url([], [], $content['struct'][ $aktion[0] ]['acat_alias'], 'urlencode'), 301);
}

// Include depricated functionality if needed
if(empty($phpwcms['enable_deprecated'])) {
    $phpwcms['enable_deprecated'] = false;
} else {
    include_once PHPWCMS_ROOT. '/include/inc_front/deprecated.inc.php';
}

// check if current category should be cached
if($content['struct'][$content['cat_id']]['acat_timeout'] != '') {
    $phpwcms['cache_timeout'] = $content['struct'][$content['cat_id']]['acat_timeout'];
}
// check if social sharing is allowed for current category
if(!$content['struct'][$content['cat_id']]['acat_opengraph']) {
    $content['opengraph']['support'] = false;
}
// overwrite doctype language if enabled
if(!empty($phpwcms['use_content_lang']) && !empty($content['struct'][$content['cat_id']]['acat_lang']) && $content['struct'][$content['cat_id']]['acat_lang'] !== $phpwcms['DOCTYPE_LANG']) {
    $phpwcms['DOCTYPE_LANG'] = $content['struct'][$content['cat_id']]['acat_lang'];
    $phpwcms['default_lang'] = $content['struct'][$content['cat_id']]['acat_lang'];
}
// set search status for current category
$cache_searchable = $content['struct'][$content['cat_id']]['acat_nosearch'];

$content['list_mode'] = true;

if($aktion[1]) {

    // render page based on article
    include_once PHPWCMS_ROOT. '/include/inc_front/content.article.inc.php';
    $content['list_mode'] = false;

} elseif(!empty($content['struct'][$content['cat_id']]['acat_pagetitle'])) {

    // a custom pagetitle for structure level exists
    $content['pagetitle'] = $content['struct'][$content['cat_id']]['acat_pagetitle'];
    $content['opengraph']['title'] = $content['pagetitle'];

} else {

    $content['pagetitle'] = setPageTitle($content['pagetitle'], $content['struct'][$content['cat_id']]['acat_name'], '');
    $content['opengraph']['title'] = $content['struct'][$content['cat_id']]['acat_name'];

}

// Structure level canonical override (acat_canonical); the final URL is resolved
// once after content rendering, see canonical resolution below
if(!empty($content['struct'][ $content['cat_id'] ]['acat_canonical'])) {
    $content['overwrite_canonical'] = $content['struct'][ $content['cat_id'] ]['acat_canonical'];
}

if($content['overwrite_canonical']) {

    $_test_canonical_schema = substr($content['overwrite_canonical'], 0, 4);

    if($_test_canonical_schema !== 'http') {
        $content['overwrite_canonical'] = ltrim($content['overwrite_canonical'], '/');
        if($_test_canonical_schema === '{SIT') {
            $content['overwrite_canonical'] = str_replace('{SITE}', PHPWCMS_URL, $content['overwrite_canonical']);
        } else {
            $content['overwrite_canonical'] = PHPWCMS_URL . $content['overwrite_canonical'];
        }
    }

}

define('PHPWCMS_TEMPLATE_SECTIONS', PHPWCMS_TEMPLATE . 'inc_cntpart/template-sections/');

// Test against file based template sections
$content['template_sections'] = [
    'htmlhead' => 'head',
    'headertext' => 'header',
    'maintext' => 'main',
    'footertext' => 'footer',
    'lefttext' => 'left',
    'righttext' => 'right',
    'errortext' => 'error'
];

foreach($content['template_sections'] as $block_name => $tmpl_section_dir) {
    $block_name_file = $block_name . '_file';
    if(!empty($block[$block_name_file])) {
        $section_file = phpwcms_template_set_cntpart_file('template-sections/' . $tmpl_section_dir, $block[$block_name_file]);
        if($section_file !== '' && ($section_content = file_get_contents($section_file))) {
            $block[$block_name] = strip_template_comment_blocks($section_content);
        }
    }
}

//check for no content error
$content['main'] = trim($content['main']);
if($content['404error']['status'] === true) {
    // Show 404 error page
    headerRedirect('', 404, false);
    // [404] … {404} … [/404]
    $content['main'] .= render_cnt_template($block['errortext'], '404', '<!-- 404 Not Found -->');
} elseif($no_content_for_this_page || $content['main'] === '') {
    // [404_ELSE] … {404_ELSE} … [/404_ELSE]
    $content['main'] .= render_cnt_template($block['errortext'], '404', '', '<!-- Just empty: Why ever, there is no content! -->');
}

// Or force main content
if(empty($block['maintext'])) {
    $block['maintext'] = $content['main'];
}

//normal page operation
if($aktion[2] == 0) {

    switch($pagelayout['layout_render']) {

        case 0: //create the page layout table (header, left, content, right, footer)
                $content['all']  = '<table border="0" cellspacing="0" cellpadding="0"'; //start main table
                $content['all'] .= td_attributes($pagelayout, 'all', 0);
                $content['all'] .= align_base_layout($pagelayout['layout_align']).' summary="">'.LF; // align table

                //header
                $content['all'] .= colspan_table_row($pagelayout, 'header', $colspan, $block['headertext']); //header row
                if($pagelayout['layout_topspace_height']) { //header space
                    $content['all'] .= colspan_table_row($pagelayout, 'topspace', $colspan, spacer(1, $pagelayout['layout_topspace_height']));
                }

                //returns the main blocks: left column, content column, right column
                $content['all'] .= get_table_block($pagelayout, $block['maintext'], $block['lefttext'], $block['righttext']);

                //footer
                if($pagelayout['layout_bottomspace_height']) { //bottom space
                    $content['all'] .= colspan_table_row($pagelayout, 'bottomspace', $colspan, spacer(1, $pagelayout['layout_bottomspace_height']));
                }
                $content['all'] .= colspan_table_row($pagelayout, 'footer', $colspan, $block['footertext']); //footer row
                $content['all'] .= '</table>'.LF; //end main table

                break;

        case 1: //create the page layout based on DIV (layer)

                //contentContainer DIV start
                $content['all'] = '';
                $pagelayout['additional_wrap_div'] = false;
                switch($pagelayout['layout_align']) {
                    case 1:     $content['all'] .= '<div align="center" style="margin:0;padding:0;">';
                                $pagelayout['additional_wrap_div'] = true;
                                break;
                    case 2:     $content['all'] .= '<div align="right" style="margin:0;padding:0;">';
                                $pagelayout['additional_wrap_div'] = true;
                                break;
                }
                $content['all'] .= '<div id="container">'.LF;

                //header DIV
                if($block['headertext'] || $pagelayout['layout_header_height']) {
                    $content['all'] .= '    <div id="headerBlock">'.$block['headertext']."</div>\n";
                }
                //left DIV if 3column or 2column (with left block)
                if($pagelayout['layout_type'] == 0 || $pagelayout['layout_type'] == 1) {
                    $content['all'] .= '    <div id="leftBlock">'.$block['lefttext']."</div>\n";
                }
                //right DIV if 3column or 2column (with right block)
                if($pagelayout['layout_type'] == 0 || $pagelayout['layout_type'] == 2) {
                    $content['all'] .= '    <div id="rightBlock">'.$block['righttext']."</div>\n";
                }
                //main block
                $content['all'] .= '<div id="mainBlock">'.$block['maintext']."</div>\n";
                //footer DIV
                if($block['footertext'] || $pagelayout['layout_footer_height']) {
                    $content['all'] .= '    <div id="footerBlock">'.$block['footertext']."</div>\n";
                }
                //contentContainer DIV end
                if($pagelayout['additional_wrap_div']) {
                    $content['all'] .= '</div>';
                }
                $content['all'] .= "</div>\n";

                break;

        case 2: //create the page layout based only on the content of main block
                $content['all'] = $block['maintext'];

                break;
    }

} elseif ($aktion[2] == 1) {

    //if print layout should be shown
    $_print_tmpl = PRINT_PDF ? 'pdf' : 'print';
    $print_template_file = phpwcms_template_set_file($_print_tmpl . '.tmpl');
    $content['all'] = $print_template_file !== '' ? strip_template_comment_blocks((string)@file_get_contents($print_template_file)) : '{CONTENT}<hr />{CURRENT_URL}';
    if(PRINT_PDF) {
        $_print_settings    = get_tmpl_section('PDF_SETTINGS', $content['all']);
        $content['all']     = replace_tmpl_section('PDF_SETTINGS', $content['all']);
        $_print_settings    = parse_ini_str($_print_settings, false);
    }

    if($content['all']) {
        $content['all'] = str_replace('{CURRENT_URL}', abs_url(), $content['all']);
        $content['all'] = str_replace('{CONTENT}', $block['maintext'], $content['all']);
    } else {
        $content['all'] = $block['maintext'];
    }

}

// Render possible PHP Values in category or article keyword field
$content['struct'][$aktion[0]]['acat_info'] = isset($content['struct'][$aktion[0]]['acat_info']) ? render_PHPcode($content['struct'][$aktion[0]]['acat_info']) : '';
$content['articles'][$aktion[1]]['article_keyword'] = isset($content['articles'][$aktion[1]]['article_keyword']) ? render_PHPcode($content['articles'][$aktion[1]]['article_keyword']) : '';

// put in the complete rendered content
$content['all'] = str_replace('{CONTENT}', $content['main'], $content['all']);
// remove [comment] blocks before global replacement tags run
$content['all'] = strip_template_comment_blocks($content['all']);
// put in custom rendered content
foreach($content['CB'] as $key => $value) {
    //first check content of custom block in current template
    if($value !== '') {
        if(isset($block['customblock_'.$key])) {
            $block_name_file = 'customblock_' . $key . '_file';
            $tmpl_section_dir = strtolower($key);
            if (!empty($block[$block_name_file])) {
                $section_file = phpwcms_template_set_cntpart_file('template-sections/' . $tmpl_section_dir, $block[$block_name_file]);
                if ($section_file !== '' && ($section_content = file_get_contents($section_file))) {
                    $block['customblock_' . $key] = strip_template_comment_blocks($section_content);
                }
            }
            if ($block['customblock_' . $key] !== '') {
                $value = str_replace('{' . $key . '}', $value, $block['customblock_' . $key]);
            }
        } else {
            $keytext = strtolower($key) . 'text';
            if(isset($block[$keytext]) && $block[$keytext] !== '') {
                $value = str_replace('{' . $key . '}', $value, $block[$keytext]);
            }
        }
    }
    // Blocks should render now as [BLOCK] and [BLOCK_ELSE] if no content
    $content['all'] = render_cnt_template($content['all'], $key, $value);
}

// remove [comment] blocks inserted through custom blocks
$content['all'] = strip_template_comment_blocks($content['all']);

// render Tab replacement code
if(count($content['cptab'])) {
    foreach($content['cptab'] as $CNT_TAB => $trow) {
        $content['all'] = str_replace('<!-- ' . $CNT_TAB . ' -->', $trow, $content['all']);
    }
}

// check layout for list mode sections or detail view
if(strpos($content['all'], '_LIST_MODE')) {
    $content['all'] = replace_tmpl_section( ($content['list_mode'] ? 'ELSE_LIST_MODE' : 'IF_LIST_MODE') , $content['all']);
    $content['all'] = str_replace(['<!--ELSE_LIST_MODE_START//-->', '<!--ELSE_LIST_MODE_END//-->', '<!--IF_LIST_MODE_START//-->', '<!--IF_LIST_MODE_END//-->'], '', $content['all']);
}

// Initial Render Device
$content['all'] = render_device($content['all']);

// search for specific article ID and or category ID and replace it
$content['all'] = str_replace('{CURRENT_ARTICLEID}', $aktion[1], $content['all']);
$content['all'] = str_replace('{CURRENT_CATEGORYID}', $aktion[0], $content['all']);

// search for level related replacement tags and replace it, sample: [LEVEL2_ID]{LEVEL2_ID}[/LEVEL2_ID]
if(preg_match_all('/LEVEL(\d+)_ID/', $content['all'], $match)) {
    // get unique IDs
    $match = array_unique($match[1]);
    foreach($match as $id) {
        $id = (int)$id;
        $content['all'] = render_cnt_template($content['all'], 'LEVEL'.$id.'_ID', $LEVEL_ID[$id] ?? '');
    }
}
// keep inner content if category ID [IF_CAT:id,id,id] is matched,
// the matching ID can be used inside with replacer {IF_CAT_ID}
if(str_contains($content['all'], '[IF_CAT:')) {
    $content['all'] = preg_replace_callback('/\[IF_CAT:([0-9, ]+?)\](.+?)\[\/IF_CAT\]/s', 'render_if_category', $content['all']);
}
// keep inner content if category ID [IF_NOTCAT:id,id,id] is NOT matched,
// the not matching ID can be used inside with replacer {IF_NOTCAT_ID}
if(str_contains($content['all'], '[IF_NOTCAT:')) {
    $content['all'] = preg_replace_callback('/\[IF_NOTCAT:([0-9, ]+?)\](.+?)\[\/IF_NOTCAT\]/s', 'render_if_not_category', $content['all']);
}

// {SHOW_CONTENT:MODE,id[,id[,...]]}
if(str_contains($content['all'], '{SHOW_CONTENT:')) {
    $content['all'] = preg_replace_callback('/\{SHOW_CONTENT:(.*?)\}/', 'showSelectedContent', $content['all']);
}

// include external PHP script (also normal HTML snippets) or return PHP var value
$content['all'] = str_replace('{SITE}', PHPWCMS_URL, $content['all']);
$content['all'] = str_replace('{TEMPLATE}', TEMPLATE_PATH, $content['all']);
$set_slug = $GLOBALS['phpwcms']['template_set'] ?? 'legacy';
if ($set_slug !== 'legacy') {
    $content['all'] = str_replace('{SET}', TEMPLATE_PATH . 'sets/' . $set_slug . '/', $content['all']);
} else {
    $content['all'] = str_replace('{SET}', '', $content['all']);
}
$content['all'] = render_PHPcode($content['all']);

//breadcrumb replacement
if(str_contains($content['all'], '{BREADCRUMB')) {
    $content['all'] = preg_replace_callback('/\{BREADCRUMB:?(\-?\d+){0,1}(,[01]){0,1}\}/', 'breadcrumb_wrapper', $content['all']);
}

// ul/li based navigation, the default one
if(str_contains($content['all'], '{NAV_LIST_UL')) {

    // build complete menu structure starting at a specific ID
    // {NAV_LIST_UL:Parameter} Parameter: "menu_type, start_id, class_path, class_active, ul_id_name"
    $content['all'] = preg_replace_callback('/\{NAV_LIST_UL:(.*?)\}/', 'buildCascadingMenu', $content['all']);

}

// some more navigations, do not use - not recommend any longer, need deprecated config enabled
if($phpwcms['enable_deprecated']) {

    if(str_contains($content['all'], '{NAV_')) {

        // Simple row based navigation
        $content['all'] = str_replace('{NAV_ROW}', nav_level_row(0), $content['all']);
        $content['all'] = preg_replace_callback('/\{NAV_ROW:(\w+|\d+):([01])\}/', 'nav_level_row', $content['all']);

        //reads all active category IDs beginning with the current cat ID - without HOME
        $content['cat_path'] = get_active_categories($content['struct'], $content['cat_id']);

        // some general list replacements first
        $content['all'] = str_replace('{NAV_LIST}', '{NAV_LIST:0}', $content['all']);
        $content['all'] = str_replace('{NAV_LIST_TOP}', css_level_list($content['struct'], $content['cat_path'], 0, '', 1), $content['all']);
        $content['all'] = str_replace('{NAV_LIST_CURRENT}', css_level_list($content['struct'], $content['cat_path'], $content['cat_id']), $content['all']);

        // list based navigation starting at given level
        $content['all'] = preg_replace_callback('/\{NAV_LIST:(\d+)(?::(.*?))?\}/', 'nav_list_struct_callback', $content['all']);

        // List based navigation with Top Level - default settings
        // creates a list styled top nav menu, + optional Home | {NAV_LIST_TOP:home_name:class_name} | default class name = list_top
        $content['all'] = preg_replace_callback('/\{NAV_LIST_TOP:(.*?):(.*?)\}/', 'css_level_list_top_callback', $content['all']);

        // List based navigation with Top Level - default settings
        // creates a list styled nav menu of current level {NAV_LIST_CURRENT:1:back_name:class_name} | default class name = list_top
        $content['all'] = preg_replace_callback('/\{NAV_LIST_CURRENT:(\d+):(.*?):(.*?)\}/', 'css_level_list_current_callback', $content['all']);

        // Table based navigation, outdated
        if(str_contains($content['all'], '{NAV_TABLE')) {
            $content['all'] = str_replace('{NAV_TABLE_SIMPLE}', nav_table_simple_struct($content['struct'], $content['cat_id']), $content['all']);
            $content['all'] = str_replace('{NAV_TABLE_COLUMN}', '{NAV_TABLE_COLUMN:0}', $content['all']);
            $content['all'] = preg_replace_callback('/\{NAV_TABLE_COLUMN:(\d+)\}/', 'nav_table_struct_callback', $content['all']);
        }
    }

    $content['all'] = html_parser_deprecated($content['all']);
}

// date replacement
if(str_contains($content['all'], '{DATE_')) {
    $content['all'] = str_replace('{DATE_LONG}',    international_date_format($template_default['date']['language'], $template_default['date']['long']),   $content['all']);
    $content['all'] = str_replace('{DATE_MEDIUM}',  international_date_format($template_default['date']['language'], $template_default['date']['medium']), $content['all']);
    $content['all'] = str_replace('{DATE_SHORT}',   international_date_format($template_default['date']['language'], $template_default['date']['short']),  $content['all']);
    $content['all'] = str_replace('{DATE_ARTICLE}', international_date_format($template_default['date']['language'], $template_default['date']['article'], $content['article_date']),  $content['all']);
}

// time replacement
if(str_contains($content['all'], '{TIME_')) {
    $content['all'] = str_replace('{TIME_LONG}',    date($template_default['time']['long']) ,                            $content['all'] );
    $content['all'] = str_replace('{TIME_SHORT}',   date($template_default['time']['short']),                            $content['all'] );
    $content['all'] = str_replace('{TIME_ARTICLE}', date($template_default['time']['short'] , $content['article_date']), $content['all'] );
}

// replace custom search form input field and action with right target
if(str_contains($content['all'], '###search_input_')) {
    $content['all'] = str_replace('###search_input_field###', 'search_input_field', $content['all']);
    $content['all'] = str_replace('###search_input_value###', (empty($content['search_word']) ? '' : $content['search_word']), $content['all']);
    // create serahc form action
    if(str_contains($content['all'], '###search_input_action:')) {
        $content['all'] = preg_replace_callback('/###search_input_action:(\d+)###/', 'get_search_action', $content['all']);
    }
}

// related articles based on keywords, inspired by Magnar Stav Johanssen
if(str_contains($content['all'], '{RELATED:')) {
    $related_keywords = ($no_content_for_this_page === false && !empty($content['articles'][$aktion[1]]['article_keyword'])) ? $content['articles'][$aktion[1]]['article_keyword'] : '';
    $content['all'] = preg_replace_callback('/\{RELATED:(\d+)\}/', 'get_related_articles_callback', $content['all']);
    $content['all'] = preg_replace_callback('/\{RELATED:(\d+):(.*?)\}/', 'get_related_articles_callback', $content['all']);
}

// all new article list sorted by date
if(str_contains($content['all'], '{NEW:')) {
    $content['all'] = preg_replace_callback('/\{NEW:(\d+):{0,1}(\d+){0,1}\}/', 'get_new_articles_callback', $content['all']);
}

// some more general parsing
$content['all'] = str_replace('{RSSIMG}', $template_default['rss']['image'], $content['all']);

// create link to articles for found keywords
$content['all'] = preg_replace_callback('/\{KEYWORD:(.*?)\}/', 'get_keyword_link', $content['all']);

// include external HTML page but only part between <body></body>
if (!empty($phpwcms['enable_url_rptag'])) {
    $content['all'] = preg_replace_callback('/\{URL:(.*?)\}/i', 'include_url', $content['all']);
}

// special browse the content links: UP, NEXT, PREVIOUS
// echo get_index_link_up('UP')." | ".get_index_link_prev('PREV',1).' | '.get_index_link_next('NEXT',1);
if(str_contains($content['all'], '{BROWSE:')) {
    $content['all'] = preg_replace_callback('/\{BROWSE:UP:(.*?)\}/', 'get_index_link_up', $content['all']);
    $content['all'] = preg_replace_callback('/\{BROWSE:NEXT:(.*?):([01])\}/', 'get_index_link_next',$content['all']);
    $content['all'] = preg_replace_callback('/\{BROWSE:PREV:(.*?):([01])\}/', 'get_index_link_prev',$content['all']);
}

// parse replacements to HTML before frontend render
if(empty($phpwcms['parse_html_mode']) || str_starts_with($phpwcms['parse_html_mode'], 'before')) {
    $content['all'] = html_parser($content['all']);

    // replace all "hardcoded" global replacement tags
    if(count($content['globalRT'])) {
        foreach($content['globalRT'] as $key => $value) {
            if($key != '') {
                $content['all'] = str_replace($key, $value, $content['all']);
            }
        }
    }
}

// add possible redirection code (article summary) to $block["htmlhead"];
$block['htmlhead'] = $content['redirect']['code'] . render_PHPcode($block['htmlhead']) . LF;

if(!defined('PHPWCMS_ALIAS')) {
    if(empty($content['struct'][ $content['cat_id'] ]['acat_alias'])) {
        define('PHPWCMS_ALIAS', empty($aktion[1]) ? 'id='.$content['cat_id'] : 'aid='.$aktion[1]);
    } else {
        define('PHPWCMS_ALIAS',  $content['struct'][ $content['cat_id'] ]['acat_alias']);
    }
}

// try to include custom functions and replacement tags or what you want to do at this point of the script
// default dir: "phpwcms_template/inc_script/frontend_render"; only *.php files are allowed there
if($phpwcms['allow_ext_render']) {
    if(count($custom_includes = get_tmpl_files(PHPWCMS_TEMPLATE.'inc_script/frontend_render', 'php'))) {
        foreach($custom_includes as $value) {
            include_once PHPWCMS_TEMPLATE.'inc_script/frontend_render/'.$value;
        }
    }
}
if(count($phpwcms['modules_fe_render'])) {
    foreach($phpwcms['modules_fe_render'] as $value) {
        include_once $value;
    }
}

// parse replacements to HTML before frontend render
if(!empty($phpwcms['parse_html_mode']) && str_ends_with($phpwcms['parse_html_mode'], 'after')) {
    $content['all'] = html_parser($content['all']);

    // replace all "hardcoded" global replacement tags
    if(count($content['globalRT'])) {
        foreach($content['globalRT'] as $key => $value) {
            if($key != '') {
                $content['all'] = str_replace($key, $value, $content['all']);
            }
        }
    }
}

// Final Render Device
$content['all'] = render_device($content['all']);

// Replace Lazy Loading attribute
$content['all'] = str_replace('{LAZY_LOADING}', PHPWCMS_LAZY_LOADING, $content['all']);

// render frontend edit related content and JavaScript
if(FE_EDIT_LINK) {
    init_frontend_edit_js();
    set_css_link('include/inc_css/fontawesome.solid.min.css', false);
    set_css_link('inc_css/specific/frontend_edit.css');
    $content['all'] .= LF . '<div id="fe-link" class="disabled"></div>' . LF;
}

// insert description meta tag if not definied
if(empty($block['custom_htmlhead']['meta.description']) && !empty($content['struct'][$aktion[0]]['acat_info']) && stripos($block['htmlhead'], '"description"') === false) {
    $content['opengraph']['description'] = $content['struct'][$aktion[0]]['acat_info'];
    set_meta('description', $content['struct'][$aktion[0]]['acat_info']);
}
// add structure level keywords
if(!empty($content['struct'][ $content['cat_id'] ]['acat_keywords'])) {
    $content['all_keywords'] .= ', ' . $content['struct'][ $content['cat_id'] ]['acat_keywords'];
}
// insert keywords meta tag if not yet definied
if(empty($block['custom_htmlhead']['meta.keywords']) && !empty($content['all_keywords']) && stripos($block['htmlhead'], '"keywords"') === false) {
    if(str_contains($content['all_keywords'], '*CSS-')) {
        $content['all_keywords'] = preg_replace('/\*CSS\-.+?\*/', '', $content['all_keywords']);
    }
    $content['all_keywords'] = convertStringToArray($content['all_keywords']);
    if(count($content['all_keywords'])) {
        set_meta('keywords', implode(', ', $content['all_keywords']));
    }
}

// Resolve the canonical URL once, after content parts, modules and frontend
// render scripts have run. <link rel="canonical"> and og:url both use this
// value, so the two signals cannot diverge.
$content['canonical_url'] = '';

// an empty structure alias marks the site root; abs_url() would keep the first
// GET var in that case, so the root URL is built directly
$_canonical_url = static function (string $alias): string {
    if ($alias !== '') {
        return abs_url([], true, $alias, 'rawurlencode');
    }
    // drop every GET var, so a legacy root request keeps the bare site root
    return abs_url([], array_keys($GLOBALS['_getVar'] ?? []));
};

if(empty($phpwcms['canonical_off']) && empty($content['404error']['status'])) {

    if(!empty($content['overwrite_canonical'])) {

        // structure (acat_canonical) or article (article_canonical) override
        $content['canonical_url'] = $content['overwrite_canonical'];

    } elseif(!empty($content['opengraph']['url'])) {

        // module supplied URL, e.g. shop detail page
        $content['canonical_url'] = $content['opengraph']['url'];

    } elseif(!empty($content['aId_CpPage'])) {

        // content part pagination: every page is a document of its own
        $content['canonical_url'] = abs_url([], [], 'aid='.(int)$content['article_id'].'-'.(int)$content['aId_CpPage'], 'rawurlencode');

    } elseif(!$content['list_mode'] && !empty($content['article_id']) && empty($content['canonical_structure'])) {

        // direct article view: the article alias is canonical, unless the
        // article is the only one of its structure — then the structure URL is
        $_canonical_alias = get_structurelevel_single_article_alias($content['cat_id']);
        if($_canonical_alias === '' && ($content['struct'][ $content['cat_id'] ]['acat_articlecount'] ?? 0) === 1) {
            // single article structure without alias is the site root
            $content['canonical_url'] = $_canonical_url('');
        } else {
            if($_canonical_alias === '') {
                $_canonical_alias = defined('PHPWCMS_ALIAS') && PHPWCMS_ALIAS !== '' ? PHPWCMS_ALIAS : 'aid='.(int)$content['article_id'];
            }
            $content['canonical_url'] = $_canonical_url($_canonical_alias);
        }

    } else {

        // structure view (listing or implicitly shown article) and every other
        // renderable page: the structure alias is canonical, never the request
        // URL, so id=, /index/… and index.php forms collapse onto one URL
        if($alias === '' && empty($GLOBALS['_getVar'])) {

            // the site root is its own canonical URL
            $content['canonical_url'] = $_canonical_url('');

        } else {

            $_canonical_alias = $content['struct'][ $content['cat_id'] ]['acat_alias'] ?? '';
            if($_canonical_alias === '') {
                // structure without alias keeps the legacy id= form, not the root
                $_canonical_alias = 'id='.(int)$content['cat_id'];
            }
            $content['canonical_url'] = $_canonical_url($_canonical_alias);

        }

    }

    $block['custom_htmlhead']['canonical'] = '  <link rel="canonical" href="'.html($content['canonical_url']).'"'.HTML_TAG_CLOSE;

} elseif(!empty($content['404error']['status'])) {

    // 404 responses must not be indexed
    set_meta('robots', 'noindex,follow');
    header('X-Robots-Tag: noindex, follow');

}

// Built-in Open Graph and Social Sharing (Twitter/X Cards) rendering
if($content['opengraph']['render'] && !empty($content['opengraph']['support'])) {

    if(empty($phpwcms['opengraph_imagesize'])) {
        $phpwcms['opengraph_imagesize'] = '1200x630x1';
    }

    $og_type  = !empty($content['opengraph']['type']) ? $content['opengraph']['type'] : 'website';
    $og_title = sanitize_replacement_tags($content['opengraph']['title']);
    $og_url   = !empty($content['canonical_url'])
        ? $content['canonical_url']
        : (empty($content['opengraph']['url'])
            ? abs_url([], ['phpwcms_output_action', 'print', 'phpwcms-preview', 'unsubscribe', 'subscribe'])
            : $content['opengraph']['url']);

    set_meta('og:type', $og_type, 'property');
    set_meta('og:title', $og_title, 'property');
    set_meta('og:url', $og_url, 'property');

    if(!empty($pagelayout['layout_title'])) {
        set_meta('og:site_name', sanitize_replacement_tags($pagelayout['layout_title']), 'property');
    }

    // Set og:locale (e.g., en_US, de_DE)
    $og_locale = !empty($content['opengraph']['locale']) ? $content['opengraph']['locale'] : '';
    if(empty($og_locale)) {
        $og_locale = get_locale_canonical(!empty($phpwcms['DOCTYPE_LANG']) ? $phpwcms['DOCTYPE_LANG'] : (!empty($phpwcms['default_lang']) ? $phpwcms['default_lang'] : 'en'));
    }
    if(!empty($og_locale)) {
        set_meta('og:locale', $og_locale, 'property');
    }

    if(!empty($content['opengraph']['description'])) {
        set_meta('og:description', sanitize_replacement_tags($content['opengraph']['description']), 'property');
    }

    // Process Open Graph images
    $content['opengraph']['has_image'] = false;
    $first_social_image = '';

    if(isset($content['images']['shop']) && count($content['images']['shop'])) {
        foreach($content['images']['shop'] as $og_img) {
            $content['opengraph']['has_image'] = true;
            $img_url = PHPWCMS_URL . PHPWCMS_RESIZE_IMAGE . '/'.$phpwcms['opengraph_imagesize'].'/'.$og_img['hash'].'/'.rawurlencode($og_img['name']);
            if(empty($first_social_image)) {
                $first_social_image = $img_url;
            }
            set_meta('og:image', $img_url, 'property', false, true);
        }
    }
    if(isset($content['images']['news']) && count($content['images']['news'])) {
        foreach($content['images']['news'] as $og_img) {
            $content['opengraph']['has_image'] = true;
            $img_url = PHPWCMS_URL . PHPWCMS_RESIZE_IMAGE . '/'.$phpwcms['opengraph_imagesize'].'/'.$og_img['id'].'/'.rawurlencode($og_img['name']);
            if(empty($first_social_image)) {
                $first_social_image = $img_url;
            }
            set_meta('og:image', $img_url, 'property', false, true);
        }
    }
    if(isset($content['images']['article']['image'])) {
        $content['opengraph']['has_image'] = true;
        $img_url = PHPWCMS_URL . PHPWCMS_RESIZE_IMAGE . '/'.$phpwcms['opengraph_imagesize'].'/'.$content['images']['article']['hash'].'/'.rawurlencode($content['images']['article']['name']);
        if(empty($first_social_image)) {
            $first_social_image = $img_url;
        }
        set_meta('og:image', $img_url, 'property');
    }
    if(!$content['opengraph']['has_image'] && is_file(PHPWCMS_TEMPLATE.'img/opengraph-default.png')) {
        $first_social_image = PHPWCMS_URL.TEMPLATE_PATH.'img/opengraph-default.png';
        set_meta('og:image', $first_social_image, 'property');
    }

    // Twitter / X Cards support
    $twitter_card = '';

    if(preg_match('/<!--TWITTER:(.*?)-->/', $content['all'], $match_twitter_cards)) {
        $allowed_twitter_cards = [
            'summary'             => true,
            'summary_large_image' => true,
            'player'              => true,
            'app'                 => true,
        ];
        $custom_card = trim(strtolower($match_twitter_cards[1]));
        if(isset($allowed_twitter_cards[$custom_card])) {
            $twitter_card = $custom_card;
        }
    }

    if(empty($twitter_card)) {
        $twitter_card = !empty($content['opengraph']['twitter:card'])
            ? $content['opengraph']['twitter:card']
            : ($content['opengraph']['has_image'] ? 'summary_large_image' : 'summary');
    }

    set_meta('twitter:card', $twitter_card);

    if(!empty($phpwcms['twitter_site'])) {
        set_meta('twitter:site', $phpwcms['twitter_site']);
    }

    if(!empty($content['article_username']) && str_starts_with($content['article_username'], '@')) {
        set_meta('twitter:creator', $content['article_username']);
    }
}

if (empty($phpwcms['disable_generator']) && !is_whitelabel()) {
    set_meta('generator', 'phpwcms ' . PHPWCMS_VERSION);
}

// replace Print URL
if(str_contains($content['all'], '[PRINT]')) {
    $content['all'] = str_replace('[PRINT]', '<a href="'.rel_url(['print'=>1], [], PHPWCMS_ALIAS).'" class="'.$template_default['classes']['link-print'].'" target="_blank" rel="nofollow">', $content['all']);
    $content['all'] = str_replace('[/PRINT]', '</a>', $content['all']);
}
if(str_contains($content['all'], '[PRINT_PDF]')) {
    $content['all'] = str_replace('[PRINT_PDF]', '<a href="'.rel_url(['print'=>2], [], PHPWCMS_ALIAS).'" class="'.$template_default['classes']['link-print-pdf'].'" target="_blank" rel="nofollow">', $content['all']);
    $content['all'] = str_replace('[/PRINT_PDF]', '</a>', $content['all']);
}

// some article related "global" replacement tags
if(isset($content['article_livedate'])) {

    $content['all'] = render_cnt_template($content['all'], 'AUTHOR', html_specialchars($content['article_username']));
    $content['all'] = render_cnt_date($content['all'], $content['article_date'], $content['article_livedate'], $content['article_killdate']);
    $content['all'] = render_cnt_template($content['all'], 'CATEGORY', $content['cat']);

} else {

    $content['all'] = render_cnt_template($content['all'], 'AUTHOR', '');
    $content['all'] = render_cnt_date($content['all'], now(), now(), now());
    $content['all'] = render_cnt_template($content['all'], 'CATEGORY', html_specialchars($content['struct'][ $content['cat_id'] ]['acat_name']));

}

// Social share links replacement tag
if(str_contains($content['all'], '{SOCIAL_SHARE')) {
    $content['all'] = preg_replace_callback('/\{SOCIAL_SHARE(?::([^\}]+))?\}/i', 'render_social_share', $content['all']);
}

// render JavaScript Plugins and/or JavaScript scripts that should be loaded in <head>
$content['all'] = preg_replace_callback('/<!--\s+JS:(.*?)\s+-->/s', 'renderHeadJS', $content['all']);
$content['all'] = preg_replace_callback('/<!--\s+CSS:(.*?)\s+-->/s', 'renderHeadCSS', $content['all']);

// test for frontend.js
if(!isset($GLOBALS['block']['custom_htmlhead']['frontend.js']) && preg_match('/swapImage|MM_swapImage|BookMark_Page|clickZoom/', $content['all'])) {
    initFrontendJS();
}

//check for additional template based onLoad JavaScript Code
if($block['jsonload']) {
    if(empty($pagelayout['layout_jsonload'])) {
        $pagelayout['layout_jsonload']  = '';
    } else {
        $pagelayout['layout_jsonload'] .= ';';
    }
    $pagelayout['layout_jsonload']  = convertStringToArray($pagelayout['layout_jsonload'] . $block['jsonload'], ';');
    $block['js_ondomready'][]       = '     ' . implode(';'.LF.'    ', $pagelayout['layout_jsonload']) . ';';
    $pagelayout['layout_jsonload']  = '';
}

// set OnLoad (DomReady) JavaScript
if(count($block['js_ondomready'])) {
    jsOnDomReady(implode(LF, $block['js_ondomready']));
}
// set OnUnLoad JavaScript
if(count($block['js_onunload'])) {
    jsOnUnLoad(implode(LF, $block['js_onunload']));
}
// set Inline JS
if(count($block['js_inline'])) {
    $block['custom_htmlhead']['inline']  = '  <script'.SCRIPT_ATTRIBUTE_TYPE.'>'.LF.SCRIPT_CDATA_START.LF;
    $block['custom_htmlhead']['inline'] .= implode(LF, $block['js_inline']);
    $block['custom_htmlhead']['inline'] .= LF.SCRIPT_CDATA_END.LF.'  </script>';
}

if(!empty($_GET['highlight'])) {
    $highlight_words = explode(' ', clean_slweg(rawurldecode($_GET['highlight'])));
    $content['all'] = preg_replace_callback('/<!--SEARCH_HIGHLIGHT_START\/\/-->(.*?)<!--SEARCH_HIGHLIGHT_END\/\/-->/si', 'pregReplaceHighlightWrapper', $content['all']);
}
$content['all'] = str_replace(['<!--SEARCH_HIGHLIGHT_START//-->', '<!--SEARCH_HIGHLIGHT_END//-->'], '', $content['all']);

// render content part pagination
if(!empty($_CpPaginate)) {

    $content['all'] = str_replace(
        ['<!--CP_PAGINATE_START//-->', '<!--CP_PAGINATE_END//-->', '{CP_PAGINATE_CLASS}'],
        ['', '', $template_default['classes']['cp-paginate-link']],
        $content['all']
    );

    unset($_getVar['aid'], $_getVar['id']);

    // first build [1][2][3] paginate pages
    if(strpos($content['all'], '{CP_PAGINATE}')) {
        $content['CpPaginateNavi'] = [];

        foreach($content['CpPages'] as $key => $value) {

            $content['CpPaginateNavi'][ $key ]  = $template_default['attributes']['cp-paginate']['link-prefix'];
            $content['CpPaginateNavi'][ $key ] .= '<a href="' . rel_url([], [], $key ? 'aid='.$aktion[1].'-'.$key : PHPWCMS_ALIAS) . '" class="';
            $content['CpPaginateNavi'][ $key ] .= $key === $content['aId_CpPage'] ? $template_default['classes']['cp-paginate-link-active'] : $template_default['classes']['cp-paginate-link'];
            $content['CpPaginateNavi'][ $key ] .= '">' . $template_default['attributes']['cp-paginate']['value-prefix'] . $value . $template_default['attributes']['cp-paginate']['value-suffix'] . '</a>';
            $content['CpPaginateNavi'][ $key ] .= $template_default['attributes']['cp-paginate']['link-suffix'];

        }
        $content['all'] = render_cnt_template($content['all'], 'CP_PAGINATE', implode(LF, $content['CpPaginateNavi']));
    }

    // is there PREV
    if(in_array($content['CpPages'][ $content['aId_CpPage'] ] - 1, $content['CpPages'])) {

        $key = array_search($content['CpPages'][ $content['aId_CpPage'] ] - 1, $content['CpPages']);
        $value = abs_url([], [], $key ? 'aid='.$aktion[1].'-'.$key : PHPWCMS_ALIAS);
        $content['all'] = render_cnt_template($content['all'], 'CP_PAGINATE_PREV', $value);

        if(empty($phpwcms['disable_next_prev'])) {
            $block['custom_htmlhead']['link_prev'] = '  <link rel="prev" href="' . $value . '"'.HTML_TAG_CLOSE;
        }

    } else {
        $content['all'] = render_cnt_template($content['all'], 'CP_PAGINATE_PREV');
    }

    // is there NEXT
    if(in_array($content['CpPages'][ $content['aId_CpPage'] ] + 1, $content['CpPages'])) {

        $key = array_search($content['CpPages'][ $content['aId_CpPage'] ] + 1, $content['CpPages']);
        $value = abs_url([], [], $key ? 'aid='.$aktion[1].'-'.$key : PHPWCMS_ALIAS);
        $content['all'] = render_cnt_template($content['all'], 'CP_PAGINATE_NEXT', $value);

        if(empty($phpwcms['disable_next_prev'])) {
            $block['custom_htmlhead']['link_next'] = '  <link rel="next" href="' . $value . '"'.HTML_TAG_CLOSE;
        }

    } else {
        $content['all'] = render_cnt_template($content['all'], 'CP_PAGINATE_NEXT');
    }

    // search for content part pagination title menu
    if(str_contains($content['all'], '[CP_PAGINATE_MENU')) {

        /**
         * search for custom cp menu parameters
         *
         * [0] => item_prefix
         * [1] => item_suffix
         * [2] => active_class
         * [3] => hide_active
         * [4] => menu_prefix
         * [5] => menu_suffix
         */
        if( preg_match('/\[CP_PAGINATE_MENU:(.*?)\]/', $content['all'], $match) ) {

            $content['all'] = str_replace($match[0], '[CP_PAGINATE_MENU]', $content['all']);
            $content['CpTitleParams'] = explode('|', $match[1]);
            if(!isset($content['CpTitleParams'][1])) {
                $content['CpTitleParams'][1] = '';
            }
            $content['CpTitleParams'][2] = empty($content['CpTitleParams'][2]) ? '' : trim($content['CpTitleParams'][2]);
            $content['CpTitleParams'][3] = empty($content['CpTitleParams'][3]) ? 0 : 1;
            $content['CpTitleParams'][4] = '';
            $content['CpTitleParams'][5] = '';

        } else {

            $content['CpTitleParams'][0] = $template_default['attributes']['cp-paginate']['link-prefix'];
            $content['CpTitleParams'][1] = $template_default['attributes']['cp-paginate']['link-suffix'];
            $content['CpTitleParams'][2] = $template_default['classes']['cp-paginate-link-active'];
            $content['CpTitleParams'][3] = 0;
            $content['CpTitleParams'][4] = $template_default['attributes']['cp-paginate']['wrap-prefix'];
            $content['CpTitleParams'][5] = $template_default['attributes']['cp-paginate']['wrap-suffix'];

        }

        $content['CpTitleMenu'] = [];

        // cp menu items
        foreach($content['CpPageTitles'] as $key => $value) {

            $content['CpItem'] = '<a href="' . rel_url([], [], $key ? 'aid='.$aktion[1].'-'.$key : PHPWCMS_ALIAS) . '"';

            if($key === $content['aId_CpPage']) {

                if($content['CpTitleParams'][3] === 1) {
                    continue;
                }

                if(!empty($content['CpTitleParams'][2])) {
                    $content['CpItem'] .= ' class="' . $content['CpTitleParams'][2] . '"';
                } elseif(!empty($template_default['classes']['cp-paginate-link-active'])) {
                    $content['CpItem'] .= ' class="' . $template_default['classes']['cp-paginate-link-active'] . '"';
                }

            } elseif(!empty($template_default['classes']['cp-paginate-link'])) {

                $content['CpItem'] .= ' class="' . $template_default['classes']['cp-paginate-link'] . '"';

            }

            $content['CpItem'] .= '>' . html_specialchars($value) . '</a>';
            $content['CpTitleMenu'][] = $content['CpTitleParams'][0] . $content['CpItem'] . $content['CpTitleParams'][1];
        }

        // cp menu prefix/suffix
        if(count($content['CpTitleMenu'])) {
            $content['CpTitleMenu'][] = $content['CpTitleParams'][5];
            array_unshift($content['CpTitleMenu'], $content['CpTitleParams'][4]);
        }

        $content['all'] = render_cnt_template($content['all'], 'CP_PAGINATE_MENU', implode(LF, $content['CpTitleMenu']));
    }

} elseif(strpos($content['all'], 'CP_PAGINATE')) {

    // remove CP_paginate block
    $content['all'] = replace_tmpl_section('CP_PAGINATE', $content['all']);

}

// check if print mode - then try to replace "no-print" sections from source
if(strpos($content['all'], '--NO_PRINT')) {
    if($aktion[2] == 1) {

        $content['all'] = replace_tmpl_section('NO_PRINT', $content['all']);
        $block['css'] = ['print_layout.css'];

    } else {

        $content['all'] = str_replace(['<!--NO_PRINT_START//-->', '<!--NO_PRINT_END//-->'], '', $content['all']);

    }
}

// now clean up special sections in case user is logged in OR not
if(strpos($content['all'], '--LOGGED_')) {

    if( _getFeUserLoginStatus() ) {
        // if user IS logged in
        $content['all'] = str_replace(['<!--LOGGED_IN_START//-->', '<!--LOGGED_IN_END//-->'], '', $content['all']);
        $content['all'] = replace_tmpl_section('LOGGED_OUT', $content['all']);
    } else {
        // user is NOT logged
        $content['all'] = str_replace(['<!--LOGGED_OUT_START//-->', '<!--LOGGED_OUT_END//-->'], '', $content['all']);
        $content['all'] = replace_tmpl_section('LOGGED_IN', $content['all']);
    }

}

$content['all'] = preg_replace_callback('/\[HTML\](.*?)\[\/HTML\]/s', 'convert2html', $content['all'] );
$content['all'] = preg_replace_callback('/\[HTML_SPECIAL\](.*?)\[\/HTML_SPECIAL\]/s', 'convert2htmlspecialchars' , $content['all'] );

parse_CKEDitor_resized_images();

// cleanup document to enhance XHTML Strict compatibility
if($phpwcms['mode_XHTML'] === 2) {

    $content['all'] = preg_replace(['/ border="[0-9]+?"/', '/ target=".+?"/'], '', $content['all'] );

}

// Cookie Consent
if (!$phpwcms['cookie_consent']) {
    // Cookie Consent v3, has preference over v2 – based on https://github.com/orestbida/cookieconsent
    // https://github.com/orestbida/cookieconsent/discussions/523
    // https://www.adbutler.com/blog/article/Google-Ad-Manager-vs-Google-Ads-Google-AdSense-Ecosystem-FAQ
    if (!empty($block['cc_v3']['enable'])) {
        $block['cc_v3']['options'] = [
            'theme' => empty($block['cc_v3']['theme']) ? 'light' : $block['cc_v3']['theme']
        ];

        if (PHPWCMS_USE_CDN) {
            $block['custom_htmlhead']['cookieconsent_v3'] = '  <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/gh/orestbida/cookieconsent@3.3.0/dist/cookieconsent.css" />';
            $block['custom_htmlhead']['cookieconsent.js'] = '  <script src="https://cdn.jsdelivr.net/gh/orestbida/cookieconsent@3.3.0/dist/cookieconsent.umd.js"></script>';
        } else {
            $block['custom_htmlhead']['cookieconsent_v3'] = '  <link rel="stylesheet" type="text/css" href="' . PHPWCMS_URL . TEMPLATE_PATH . 'lib/cookieconsent3/cookieconsent.css" />';
            $block['custom_htmlhead']['cookieconsent.js'] = '  <script src="' . PHPWCMS_URL . TEMPLATE_PATH . 'lib/cookieconsent3/cookieconsent.umd.js"></script>';
        }

        $cc_v3_lang = $phpwcms['default_lang'];
        $cc_v3_config = [
            'categories' => [],
            'guiOptions' => [
                'consentModal' => [
                    'layout' => empty($block['cc_v3']['gui']['consent']['layout']) ? 'box' : $block['cc_v3']['gui']['consent']['layout'],
                    'position' => empty($block['cc_v3']['gui']['consent']['position']) ? 'bottom right' : $block['cc_v3']['gui']['consent']['position'],
                    'equalWeightButtons' => !empty($block['cc_v3']['gui']['consent']['btn_equal']),
                    'flipButtons' => !empty($block['cc_v3']['gui']['consent']['btn_flip']),
                ],
                'preferencesModal' => [
                    'layout' => empty($block['cc_v3']['gui']['preferences']['layout']) ? 'bar wide' : $block['cc_v3']['gui']['preferences']['layout'],
                    'position' => empty($block['cc_v3']['gui']['preferences']['position']) ? 'right' : $block['cc_v3']['gui']['preferences']['position'],
                    'equalWeightButtons' => !empty($block['cc_v3']['gui']['preferences']['btn_equal']),
                    'flipButtons' => !empty($block['cc_v3']['gui']['preferences']['btn_flip']),
                ]
            ],
            'language' => [
                'default' => $cc_v3_lang,
                'autoDetect' => 'document',
                'translations' => [],
            ],
        ];

        if (!empty($phpwcms['cookie_consent_name']) && $phpwcms['cookie_consent_name'] !== 'cc_cookie') {
            $cc_v3_config['cookie'] = [
                'name' => $phpwcms['cookie_consent_name']
            ];
        }

        // Default translations
        $cc_v3_load_lang = $cc_v3_lang;
        if (!is_file(PHPWCMS_TEMPLATE . 'lib/cookieconsent3/lang/' . $cc_v3_load_lang . '.json')) {
            $cc_v3_load_lang = 'en'; // fallback to English
        }
        if (is_file(PHPWCMS_TEMPLATE . 'lib/cookieconsent3/lang/' . $cc_v3_load_lang . '.json')) {
            $cc_v3_config_lang = json_decode(
                file_get_contents(PHPWCMS_TEMPLATE . 'lib/cookieconsent3/lang/' . $cc_v3_load_lang . '.json'),
                true
            );
            if ($cc_v3_config_lang) {
                $cc_v3_config['language']['translations'][$cc_v3_lang] = $cc_v3_config_lang;
            }
        }

        $cc_v3_translation =& $cc_v3_config['language']['translations'][$cc_v3_lang];

        if (!empty($block['cc_v3']['sections'])) {
            // Handle categories
            // =================
            $cc_v3_categories = [
                'general' => ['readOnly' => null],
                'necessary' => ['enabled' => true, 'readOnly' => true],
                'functionality' => ['readOnly' => false],
                'analytics' => [
                    'readOnly' => false,
                    'autoClear' => [
                        'cookies' => [
                            ['name' => 'CCV3_REGEX_GA'],
                            ['name' => '_gid']
                        ]
                    ]
                ],
                'marketing' => ['readOnly' => false],
                'social' => ['readOnly' => false],
                'more' => ['readOnly' => null],
            ];
            foreach($cc_v3_categories as $category => $cat_options) {
                if (empty($block['cc_v3']['sections'][$category]['active'])) {
                    unset($cc_v3_translation['preferencesModal']['sections'][$category]);
                    unset($cc_v3_translation['categories']['sections'][$category]);
                } else {
                    if (is_bool($cat_options['readOnly'])) {
                        $cc_v3_config['categories'][$category] = $cat_options;
                        $cc_v3_config['categories'][$category]['readOnly'] = $cat_options['readOnly'];
                        $cc_v3_translation['preferencesModal']['sections'][$category]['linkedCategory'] = $category;
                    } else {
                        unset($cc_v3_translation['preferencesModal']['sections'][$category]['linkedCategory']);
                    }
                    if (!empty($block['cc_v3']['sections'][$category]['title'])) {
                        $cc_v3_translation['preferencesModal']['sections'][$category]['title'] = $block['cc_v3']['sections'][$category]['title'];
                    }
                    if (!empty($block['cc_v3']['sections'][$category]['description'])) {
                        $cc_v3_translation['preferencesModal']['sections'][$category]['description'] = $block['cc_v3']['sections'][$category]['description'];
                    }
                }
            }
            // Remove named index keys | ToDo: maybe not needed
            $cc_v3_translation['preferencesModal']['sections']= array_values($cc_v3_translation['preferencesModal']['sections']);
        }

        if (!empty($block['cc_v3']['title'])) {
            $cc_v3_translation['consentModal']['title'] = $block['cc_v3']['title'];
        }
        if (!empty($block['cc_v3']['description'])) {
            $cc_v3_translation['consentModal']['description'] = $block['cc_v3']['description'];
        }
        if (!empty($block['cc_v3']['accept_all'])) {
            $cc_v3_translation['consentModal']['acceptAllBtn'] = $block['cc_v3']['accept_all'];
            $cc_v3_translation['preferencesModal']['acceptAllBtn'] = $block['cc_v3']['accept_all'];
        }
        if (!empty($block['cc_v3']['reject_all'])) {
            $cc_v3_translation['consentModal']['acceptNecessaryBtn'] = $block['cc_v3']['reject_all'];
        }
        if (!empty($block['cc_v3']['accept_necessary'])) {
            if (empty($block['cc_v3']['reject_all'])) {
                $cc_v3_translation['consentModal']['acceptNecessaryBtn'] = $block['cc_v3']['accept_necessary'];
            }
            $cc_v3_translation['preferencesModal']['acceptNecessaryBtn'] = $block['cc_v3']['accept_necessary'];
        }
        if (!empty($block['cc_v3']['customize'])) {
            $cc_v3_translation['consentModal']['showPreferencesBtn'] = $block['cc_v3']['customize'];
            $cc_v3_translation['preferencesModal']['showPreferencesBtn'] = $block['cc_v3']['customize'];
        }
        if (!empty($block['cc_v3']['accept_selected'])) {
            $cc_v3_translation['preferencesModal']['savePreferencesBtn'] = $block['cc_v3']['accept_selected'];
        }
        if (!empty($block['cc_v3']['link'])) {
            $block['cc_v3']['link'] = explode(' ', $block['cc_v3']['link'], 2);
            $block['cc_v3']['link'][0] = trim($block['cc_v3']['link'][0]);
            $_cc_v3_link = str_contains($block['cc_v3']['link'][0], ':/') ? $block['cc_v3']['link'][0] : abs_url([], [], $block['cc_v3']['link'][0]);
            $_cc_v3_target = isset($block['cc_v3']['link'][1]) && trim($block['cc_v3']['link'][1]) !== '' ? ' target="' . trim($block['cc_v3']['link'][1]) . '"' : '';

            $cc_v3_translation['consentModal']['footer'] = '<a href="' . $_cc_v3_link . '"' . $_cc_v3_target . '>';
            $cc_v3_translation['consentModal']['footer'] .= empty($block['cc_v3']['more']) ? '@@More information@@' : $block['cc_v3']['more'];
            $cc_v3_translation['consentModal']['footer'] .= '</a>';
        }

        if (empty($phpwcms['cookie_consent_v3']['functionality']) && !empty($block['cc_v3']['reload_on_change'])) {
            $cc_v3_config['onChange'] = 'CCV3_RELOAD';
            $cc_v3_config['onFirstConsent'] = 'CCV3_RELOAD';
            //$cc_v3_config['onConsent'] = 'CCV3_RELOAD';
        }

        $cc_v3_config = i18n_substitute_text(json_encode($cc_v3_config, JSON_PRETTY_PRINT));
        $cc_v3_config = str_replace('"CCV3_REGEX_GA"', '/^(_ga)/ //regex', $cc_v3_config);
        $cc_v3_config = str_replace('"CCV3_RELOAD"', '() => {window.location.reload();}', $cc_v3_config);

        $block['custom_htmlhead']['cookieconsent.js'] .= '<script' . SCRIPT_ATTRIBUTE_TYPE . '>' . LF . SCRIPT_CDATA_START . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= '// language: ' . $cc_v3_lang . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= 'document.addEventListener("DOMContentLoaded", () => {' . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= '  if (window.CookieConsent) {' . LF ;
        $block['custom_htmlhead']['cookieconsent.js'] .= '    CookieConsent.run(' . $cc_v3_config . ');' . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= '  }' . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= '});' . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= LF . SCRIPT_CDATA_END . LF . '  </script>' . LF;
    }
    // Cookie Consent v2, based on https://silktide.com/tools/cookie-consent/
    elseif (!empty($block['cookie_consent']['enable'])) {
        $block['cookie_consent']['options'] = [];
        if (!empty($block['cookie_consent']['message'])) {
            $block['cookie_consent']['options']['message'] = makeCharsetConversion($block['cookie_consent']['message'], PHPWCMS_CHARSET, 'utf-8');
            $block['cookie_consent']['options']['message'] = i18n_substitute_text($block['cookie_consent']['options']['message']);
        }
        if (!empty($block['cookie_consent']['dismiss'])) {
            $block['cookie_consent']['options']['dismiss'] = makeCharsetConversion($block['cookie_consent']['dismiss'], PHPWCMS_CHARSET, 'utf-8');
            $block['cookie_consent']['options']['dismiss'] = i18n_substitute_text($block['cookie_consent']['options']['dismiss']);
        }
        if (!empty($block['cookie_consent']['link'])) {
            $block['cookie_consent']['link'] = explode(' ', $block['cookie_consent']['link'], 2);
            $block['cookie_consent']['link'][0] = i18n_substitute_text(trim($block['cookie_consent']['link'][0]));
            $block['cookie_consent']['options']['link'] = str_contains($block['cookie_consent']['link'][0], ':/') ? $block['cookie_consent']['link'][0] : abs_url([], [], $block['cookie_consent']['link'][0]);
            if (isset($block['cookie_consent']['link'][1]) && ($block['cookie_consent']['target'] = trim($block['cookie_consent']['link'][1])) !== '') {
                $block['cookie_consent']['options']['target'] = $block['cookie_consent']['target'];
            }

            if (!empty($block['cookie_consent']['more'])) {
                $block['cookie_consent']['options']['learnMore'] = makeCharsetConversion($block['cookie_consent']['more'], PHPWCMS_CHARSET, 'utf-8');
                $block['cookie_consent']['options']['learnMore'] = i18n_substitute_text($block['cookie_consent']['options']['learnMore']);
            }
        }

        if (!empty($phpwcms['session_cookie_params']['domain'])) {
            $block['cookie_consent']['options']['domain'] = $phpwcms['session_cookie_params']['domain'];
        }
        $block['cookie_consent']['options']['path'] = !empty($phpwcms['session_cookie_params']['path']) ? $phpwcms['session_cookie_params']['path'] : (PHPWCMS_ROOT_PATH ?: '/');
        if (!empty($phpwcms['cookie_consent_name']) && $phpwcms['cookie_consent_name'] !== 'cookieconsent_dismissed') {
            $block['cookie_consent']['options']['cookie_name'] = $phpwcms['cookie_consent_name'];
        }

        if (!empty($block['cookie_consent']['theme']) && $block['cookie_consent']['theme'] !== 'false') {
            $cc_v2_theme_file = $block['cookie_consent']['theme'];
            if (!str_contains($cc_v2_theme_file, '.css')) {
                $cc_v2_theme_file .= '.css';
            }
            if (PHPWCMS_USE_CDN) {
                $block['custom_htmlhead']['cookieconsent_v2.css'] = '  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cookieconsent2/1.0.10/' . $cc_v2_theme_file . '">';
            } else {
                $block['custom_htmlhead']['cookieconsent_v2.css'] = '  <link rel="stylesheet" href="' . PHPWCMS_URL . TEMPLATE_PATH . 'lib/cookieconsent2/' . $cc_v2_theme_file . '">';
            }
        }
        $block['cookie_consent']['options']['theme'] = false;

        $block['custom_htmlhead']['cookieconsent.js'] = '<script' . SCRIPT_ATTRIBUTE_TYPE . '>' . LF . SCRIPT_CDATA_START . LF;
        $block['custom_htmlhead']['cookieconsent.js'] .= 'window.cookieconsent_options=' . json_encode($block['cookie_consent']['options']) . ';';
        $block['custom_htmlhead']['cookieconsent.js'] .= LF . SCRIPT_CDATA_END . LF . '  </script>' . LF;

        if (PHPWCMS_USE_CDN) {
            $block['custom_htmlhead']['cookieconsent.js'] .= '  <script src="https://cdnjs.cloudflare.com/ajax/libs/cookieconsent2/1.0.10/cookieconsent.min.js"></script>';
        } else {
            $block['custom_htmlhead']['cookieconsent.js'] .= '  <script src="' . PHPWCMS_URL . TEMPLATE_PATH . 'lib/cookieconsent2/cookieconsent.min.js"></script>';
        }
    }
}

if(!$phpwcms['donottrack']) {
    // Google Analytics Tracking Code
    if (!empty($block['tracking_ga']['enable'])) {
        $template_default['settings']['tracking']['ga_default'] = [
            'position' => 'head',
            'code' => '  <script' . SCRIPT_ATTRIBUTE_TYPE . " src=\"https://www.googletagmanager.com/gtag/js?id=%1\$s\" async></script>
  <script" . SCRIPT_ATTRIBUTE_TYPE . ">
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);} //gtagv3_init
    gtag('js', new Date());
    gtag('config', '%1\$s'%2\$s); //gtagv3_events
  </script>",
            'optout' => '  <script' . SCRIPT_ATTRIBUTE_TYPE . ">
    var gaOptOutCookie = 'ga-disable-%1\$s';
    if (document.cookie.indexOf(gaOptOutCookie + '=true') > -1) {
        window[gaOptOutCookie] = true;
    }
    function gaOptout() {
        document.cookie = gaOptOutCookie + '=true; Expires=Thu, 31 Dec 2099 23:59:59 UTC; Path=/%2\$s';
        window[gaOptOutCookie] = true;
    }
  </script>"
        ];
        if (isset($template_default['settings']['tracking']['ga'])) {
            $template_default['settings']['tracking']['ga'] = array_merge($template_default['settings']['tracking']['ga_default'], $template_default['settings']['tracking']['ga']);
        } else {
            $template_default['settings']['tracking']['ga'] = $template_default['settings']['tracking']['ga_default'];
        }

        // Render Cookie Consent v3 for Google Analytics
        if (!empty($template_default['settings']['tracking']['ga']['code'])) {
            if (!empty($block['cc_v3']['enable'])) {
                $_cc_v3_analytics = $phpwcms['cookie_consent_v3']['analytics'] ? 'granted' : 'denied';
                $_cc_v3_functionality = $phpwcms['cookie_consent_v3']['functionality'] ? 'granted' : 'denied';
                $_cc_v3_marketing = $phpwcms['cookie_consent_v3']['marketing'] ? 'granted' : 'denied';
                $_cc_v3_social = $phpwcms['cookie_consent_v3']['social'] ? 'granted' : 'denied';

                $_cc_v3_init  = LF;
                $_cc_v3_init .= 'var cookieConsentUpdate = {' . LF;
                $_cc_v3_init .= '  "ad_storage": "' . $_cc_v3_marketing . '",' . LF;
                $_cc_v3_init .= '  "ad_user_data": "' . $_cc_v3_marketing . '",' . LF;
                $_cc_v3_init .= '  "ad_personalization": "' . $_cc_v3_marketing . '",' . LF;
                $_cc_v3_init .= '  "analytics_storage": "' . $_cc_v3_analytics . '",' . LF;
                $_cc_v3_init .= '  "analytics_googleanalytics": "' . $_cc_v3_analytics . '",' . LF;
                $_cc_v3_init .= '  "functionality_storage": "' . $_cc_v3_functionality . '",' . LF;
                $_cc_v3_init .= '  "personalization_storage": "' . $_cc_v3_marketing . '",' . LF;
                $_cc_v3_init .= '  "advertisement_facebookpixel": "' . $_cc_v3_social . '",' . LF;
                $_cc_v3_init .= '  "security_storage": "granted"' . LF;
                $_cc_v3_init .= '};' . LF;
                $_cc_v3_init .= 'gtag("consent", "default", cookieConsentUpdate);' . LF;

                $_cc_v3_events  = LF;
                $_cc_v3_events .= 'const updateGtagConsent = () => {' . LF;
                $_cc_v3_events .= '  const ccAnalytics = CookieConsent.acceptedCategory("analytics") ? "granted" : "denied";' . LF;
                $_cc_v3_events .= '  const ccFunctionality = CookieConsent.acceptedCategory("functionality") ? "granted" : "denied";' . LF;
                $_cc_v3_events .= '  const ccMarketing = CookieConsent.acceptedCategory("marketing") ? "granted" : "denied";' . LF;
                $_cc_v3_events .= '  const ccSocial = CookieConsent.acceptedCategory("social") ? "granted" : "denied";' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.ad_storage = ccMarketing;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.ad_user_data = ccMarketing;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.ad_personalization = ccMarketing;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.personalization_storage = ccMarketing;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.analytics_storage = ccAnalytics;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.analytics_googleanalytics = ccAnalytics;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.functionality_storage = ccFunctionality;' . LF;
                $_cc_v3_events .= '  cookieConsentUpdate.advertisement_facebookpixel = ccSocial;' . LF;
                $_cc_v3_events .= '  gtag("consent", "update", cookieConsentUpdate);' . LF;
                $_cc_v3_events .= '};' . LF;
                $_cc_v3_events .= 'window.addEventListener("cc:onConsent", () => { updateGtagConsent(); });' . LF;
                $_cc_v3_events .= 'window.addEventListener("cc:onChange", () => { updateGtagConsent(); });' . LF;

                $template_default['settings']['tracking']['ga']['code'] = str_replace(
                    '//gtagv3_init',
                    $_cc_v3_init,
                    $template_default['settings']['tracking']['ga']['code']
                );
                $template_default['settings']['tracking']['ga']['code'] = str_replace(
                    '//gtagv3_events',
                    $_cc_v3_events,
                    $template_default['settings']['tracking']['ga']['code']
                );
            } else {
                // Remove the special cookie consent v3 placeholders
                $template_default['settings']['tracking']['ga']['code'] = str_replace(
                    ['//gtagv3_init', '//gtagv3_events'],
                    '',
                    $template_default['settings']['tracking']['ga']['code']
                );
            }
        }

        $block['tracking_ga']['config'] = [
            "cookie_domain: '" . ($phpwcms['session_cookie_params']['domain'] ?? PHPWCMS_DOMAIN) . "'"
        ];
        if (!empty($block['tracking_ga']['anonymize'])) {
            $block['tracking_ga']['config'][] = 'anonymize_ip: true';
        }
        if (!empty($block['tracking_ga']['custom_properties'])) {
            $block['tracking_ga']['config'][] = $block['tracking_ga']['custom_properties'];
        }

        $block['tracking_ga']['ga_cookie_flags'] = [];
        if (PHPWCMS_SSL) {
            $block['tracking_ga']['ga_cookie_flags'][] = 'Secure';
        }
        if (isset($phpwcms['session_cookie_params']['httponly'])) {
            $block['tracking_ga']['ga_cookie_flags'][] = 'HttpOnly';
        }
        if (isset($phpwcms['session_cookie_params']['samesite'])) {
            $block['tracking_ga']['ga_cookie_flags'][] = 'SameSite=' . $phpwcms['session_cookie_params']['samesite'];
        }
        $block['tracking_ga']['ga_cookie_flags'] = implode('; ', $block['tracking_ga']['ga_cookie_flags']);

        if (!empty($block['tracking_ga']['cookie_flags'])) {
            $block['tracking_ga']['config'][] = "cookie_flags: '" . $block['tracking_ga']['ga_cookie_flags'] . "'";
        }
        if (!empty($template_default['settings']['tracking']['ga']['optout'])) {
            $block['custom_htmlhead']['head_ga_optout.js'] = sprintf($template_default['settings']['tracking']['ga']['optout'], $block['tracking_ga']['id'], $block['tracking_ga']['ga_cookie_flags'] ? '; ' . $block['tracking_ga']['ga_cookie_flags'] : '');
        }
        $block['tracking_ga']['config'] = ', {' . implode(', ', $block['tracking_ga']['config']) . '}';
        if ($template_default['settings']['tracking']['ga']['position'] === 'head') {
            $block['custom_htmlhead']['head_ga.js'] = sprintf($template_default['settings']['tracking']['ga']['code'], $block['tracking_ga']['id'], $block['tracking_ga']['config']);
        } else {
            $block['custom_htmlhead']['ga.js'] = sprintf($template_default['settings']['tracking']['ga']['code'], $block['tracking_ga']['id'], $block['tracking_ga']['config']);
        }
    }

    if (!empty($block['tracking_gtm']['enable'])) {
        $template_default['settings']['tracking']['gtm_default'] = [
            'position' => 'head',
            'code' => '  <script' . SCRIPT_ATTRIBUTE_TYPE . ">
    (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','%1\$s');
  </script>",
            'body' => '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=%s" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>'
        ];
        if (isset($template_default['settings']['tracking']['gtm'])) {
            $template_default['settings']['tracking']['gtm'] = array_merge($template_default['settings']['tracking']['gtm_default'], $template_default['settings']['tracking']['gtm']);
        } else {
            $template_default['settings']['tracking']['gtm'] = $template_default['settings']['tracking']['gtm_default'];
        }
        if ($template_default['settings']['tracking']['gtm']['position'] === 'head') {
            $block['custom_htmlhead']['head_gtm.js'] = sprintf($template_default['settings']['tracking']['gtm']['code'], $block['tracking_gtm']['id']);
        } else {
            $block['custom_htmlhead']['gtm.js'] = sprintf($template_default['settings']['tracking']['gtm']['code'], $block['tracking_gtm']['id']);
        }
        $content['all'] = sprintf($template_default['settings']['tracking']['gtm']['body'], $block['tracking_gtm']['id']) . $content['all'];
    }

    // Matomo/Piwik Tracking Code
    if (!empty($block['tracking_piwik']['enable'])) {
        $template_default['settings']['tracking']['piwik_default'] = [
            'position' => 'head',
            'code' => '  <script' . SCRIPT_ATTRIBUTE_TYPE . '>
    var _paq = window._paq = window._paq || [];
    _paq.push(["trackPageView"]);
    _paq.push(["enableLinkTracking"]);
    (function() {
        var u="//%1$s/";
        _paq.push(["setTrackerUrl", u+"matomo.php"]);
        _paq.push(["setSiteId", %2$d]);
        var d=document, g=d.createElement("script"), s=d.getElementsByTagName("script")[0];
        g.type="text/javascript"; g.async=true; g.src=u+"matomo.js"; s.parentNode.insertBefore(g,s);
    })();
  </script>'
        ];
        if (isset($template_default['settings']['tracking']['piwik'])) {
            $template_default['settings']['tracking']['piwik'] = array_merge($template_default['settings']['tracking']['piwik_default'], $template_default['settings']['tracking']['piwik']);
        } else {
            $template_default['settings']['tracking']['piwik'] = $template_default['settings']['tracking']['piwik_default'];
        }
        if ($template_default['settings']['tracking']['piwik']['position'] === 'head') {
            $block['custom_htmlhead']['head_piwik.js'] = sprintf($template_default['settings']['tracking']['piwik']['code'], $block['tracking_piwik']['url'], (int)$block['tracking_piwik']['id']);
        } else {
            $block['custom_htmlhead']['piwik.js'] = sprintf($template_default['settings']['tracking']['piwik']['code'], $block['tracking_piwik']['url'], (int)$block['tracking_piwik']['id']);
        }
    }
}



// PixelRatio Check based on JavaScript and Cookie
if(!empty($GLOBALS['phpwcms']['detect_pixelratio']) && $phpwcms['USER_AGENT']['pixelratio'] == 1 && empty($_COOKIE['phpwcms_pixelratio'])) {
    $block['custom_htmlhead']['pixelratio']  = '  <script'.SCRIPT_ATTRIBUTE_TYPE.'>' . LF;
    $block['custom_htmlhead']['pixelratio'] .= '    var phpwcms_pixelratio = typeof window.devicePixelRatio === "undefined" ? 1 : window.devicePixelRatio;' . LF;
    $block['custom_htmlhead']['pixelratio'] .= '    document.cookie = "phpwcms_pixelratio="+phpwcms_pixelratio+";expires='.date('r', now()+2592000).'";' . LF; // 30 days
    $block['custom_htmlhead']['pixelratio'] .= '  </script>';
}

// new $block['custom_htmlhead'] var (array) for usage in own rendering stuff.
// you will be able to use $GLOBALS['block']['custom_htmlhead']['myheadname']
// always check if you want to use same head code only once
if(count($block['custom_htmlhead'])) {
    if(!empty($block['custom_htmlhead']['jquery_ready'])) {
        $ready_code = implode(LF, $block['custom_htmlhead']['jquery_ready']);
        $block['custom_htmlhead']['jquery_ready'] = '  <script'.SCRIPT_ATTRIBUTE_TYPE.'>' . LF . '  ';
        if(preg_match('/(?:\$|jQuery)\s*[(.]|\bjQuery\b/', $ready_code)) {
            initJSLib();
            $block['custom_htmlhead']['jquery_ready'] .= 'jQuery(function($) {' . LF . $ready_code . LF . '  });' . LF . '  </script>';
        } else {
            $block['custom_htmlhead']['jquery_ready'] .= 'document.addEventListener(\'DOMContentLoaded\', function() {' . LF . $ready_code . LF . '  });' . LF . '  </script>';
        }
    } else {
        unset($block['custom_htmlhead']['jquery_ready']);
    }

    if(!empty($phpwcms['js_in_body'])) {
        $block['bodyjs_temp'] = '';

        // Ensure jQuery is put as first item
        if(isset($block['custom_htmlhead']['jquery.js'])) {
            $block['bodyjs_temp'] .= $block['custom_htmlhead']['jquery.js'] . LF;
            unset($block['custom_htmlhead']['jquery.js']);
        }

        foreach($block['custom_htmlhead'] as $key => $value) {
            $value = trim($value);
            if(!str_starts_with($key, 'head_') && str_starts_with($value, '<script')) {
                $block['bodyjs_temp'] .= '  ' . $value . LF;
            } else {
                $block['htmlhead'] .= '  ' . $value . LF;
            }
        }

        array_unshift($block['bodyjs'], $block['bodyjs_temp']);
        unset($block['bodyjs_temp']);
    } else {
        $block['htmlhead'] .= implode(LF, $block['custom_htmlhead']).LF;
    }

    unset($block['custom_htmlhead']);
}

// remove all useless replacement tags
$content['pagetitle'] = sanitize_replacement_tags($content['pagetitle']);

// now we should search all ?aid=123 and/or ?id=123 and replace'em by the real alias if available
if(strpos($content['all'], 'index.php?aid=') || strpos($content['all'], 'index.php?id=')) {

    if(strpos($content['all'], PHPWCMS_URL.'index.php?')) {
        $all_reset_url = true;
        $content['all'] = str_replace(PHPWCMS_URL.'index.php?', '###PHPWCMS_URL###index.php?', $content['all']);
    } else {
        $all_reset_url = false;
    }

    $match = [];
    preg_match_all('/[^\/]index.php\?(aid|id)=([\d\,]+)(["|&])/', $content['all'], $match);

    if( isset($match[1]) && isset($match[2]) ) {

        $all_id     = [];
        $sql_id     = '';

        $all_aid    = [];
        $sql_aid    = '';

        $all_close  = [];

        $old_style  = false;

        foreach($match[2] as $key => $value) {

            $all_close[ $match[1][$key].$match[2][$key] ] = $match[3][$key];

            if($match[1][$key] === 'id') {

                if(strpos($match[2][$key], ',')) {

                    $old_style  = true;

                    $this_id    = 0;
                    $this_aid   = 0;

                    list($this_id, $this_aid) = explode(',', $match[2][$key]);

                    if( $this_aid = (int)$this_aid) {

                        $all_aid[ $this_aid ]   = $this_aid;

                    } elseif( $this_id = (int)$this_id) {

                        $all_id[ $this_id ]     = $this_id;

                    }

                } else {

                    $all_id[ $match[2][$key] ]  = $match[2][$key];

                }

            } else {

                $all_aid[ $match[2][$key] ] = $match[2][$key];

            }

        }

        if(count($all_id)) {
            $sql_id   = "SELECT 'id' AS alias_type, acat_id AS id, 0 AS aid, acat_alias AS alias FROM ".DB_PREPEND.'articlecat ';
            $sql_id  .= 'WHERE acat_id IN (' . implode(',', $all_id) . ") AND acat_alias != ''";
        }

        if(count($all_aid)) {
            $sql_aid  = "SELECT 'aid' AS alias_type, article_cid AS id, article_id AS aid, article_alias AS alias FROM ".DB_PREPEND.'article ';
            $sql_aid .= 'WHERE article_id IN (' . implode(',', $all_aid) . ") AND article_alias != ''";
        }

        if($sql_id && $sql_aid) {

            $sql = '(' . $sql_id . ') UNION (' . $sql_aid . ')';

        } else {

            $sql = $sql_id . $sql_aid ;

        }

        $match = _dbQuery($sql);

        if(isset($match[0])) {

            foreach($match as $value) {

                $value['alias'] = html_specialchars($value['alias']);

                if($value['alias_type'] === 'id' && isset($all_close['id'.$value['id']])) {

                    $content['all'] = str_replace('index.php?id=' . $value['id'] . $all_close['id'.$value['id']], 'index.php?' . $value['alias'] . $all_close['id'.$value['id']], $content['all']);

                } elseif(isset($all_close['aid'.$value['aid']])) {

                    $content['all'] = str_replace('index.php?aid=' . $value['aid'] . $all_close['aid'.$value['aid']], 'index.php?' . $value['alias'] . $all_close['aid'.$value['aid']], $content['all']);

                }

                // search also for id=0,0,...
                if($old_style) {

                    $value['id'] = $value['id'] . ',' . $value['aid'] . ',0,1,0,0';

                    if(isset($all_close['id'.$value['id']])) {

                        $content['all'] = str_replace('index.php?id=' . $value['id'] . $all_close['id'.$value['id']], 'index.php?' . $value['alias'] . $all_close['id'.$value['id']], $content['all']);

                    }

                }
            }
        }
    }

    if($all_reset_url) {
        $content['all'] = str_replace('###PHPWCMS_URL###index.php?', PHPWCMS_URL.'index.php?', $content['all']);
    }
}

// Global parsing for i18 @@Text@@ replacements and [LANG:xx]...[/LANG] block tags
if(!empty($phpwcms['lang_parse']) && !empty($phpwcms['allowed_lang']) && is_array($phpwcms['allowed_lang'])) {
    $current_frontend_lang = i18n_get_language();
    $lang_regexp_search = [];
    $lang_regexp_replace = [];

    foreach($phpwcms['allowed_lang'] as $allowed_l) {
        $allowed_l_escaped = preg_quote($allowed_l, '/');
        // Support both [LANG:de]...[/LANG] and legacy [de]...[/de]
        $lang_regexp_search[]  = '/\[(?:LANG:)?' . $allowed_l_escaped . '\](.*?)\[\/(?:LANG:)?' . $allowed_l_escaped . '\]/is';
        $lang_regexp_replace[] = ($allowed_l === $current_frontend_lang || substr($current_frontend_lang, 0, 2) === $allowed_l) ? '$1' : '';
    }

    $content['all']       = preg_replace($lang_regexp_search, $lang_regexp_replace, $content['all']);
    $content['pagetitle'] = preg_replace($lang_regexp_search, $lang_regexp_replace, $content['pagetitle']);
}

if(!empty($phpwcms['i18n_parse'])) {
    $content['all']         = i18n_substitute_text($content['all']);
    $content['pagetitle']   = i18n_substitute_text($content['pagetitle']);
}

// Replace all deprecated GT Mod tags
if(!empty($phpwcms['gt_mod']) && str_contains($content['all'], '{GT')) {

    function deprecated_get_gt_by_style($matches) {
        return '<span class="gt-'.trim($matches[1]).'">' . $matches[2] . '</span>';
    }

    $content['all'] = preg_replace_callback('/\{GT:(.+?)\}(.*?)\{\/GT\}/is', 'deprecated_get_gt_by_style', $content['all']);
}

// Replace image_resized.php
if (str_contains($content['all'], 'image_resized.php')) {
    function deprecated_image_resized($matches) {
        $src = explode('?', $matches[2]);
        if (empty($src[1])) {
            return $matches[0];
        }
        $src = explode('&', html_despecialchars($src[1]));
        $defs = [
            'format' => PHPWCMS_WEBP ? 'webp' : 'jpg',
            'imgfile' => 'img/leer.gif',
            'w' => 0,
            'h' => 0,
            'q' => PHPWCMS_QUALITY
        ];
        foreach ($src as $attribute) {
            if (str_contains($attribute, '=')) {
                list($param, $value) = explode('=', $attribute);
                if (isset($defs[$param])) {
                    if ($param === 'format' && !PHPWCMS_WEBP) {
                        $defs[$param] = trim($value, '.');
                    } elseif ($param === 'imgfile') {
                        $value = explode('/', trim($value));
                        $defs[$param] = cut_ext($value[count($value) - 1]);
                        if (strlen($defs[$param]) !== 32) {
                            return $matches[0];
                        }
                    } elseif ($param === 'w' || $param === 'h') {
                        $defs[$param] = (int)$value;
                    }
                }
            }
        }

        $attributes = trim(trim($matches[1]) . ' ' . trim($matches[3]));

        if (!$defs['w'] || !$defs['h']) {
            if (preg_match('/width=(.+?)\s/', $attributes . ' ', $width)) {
                if ($width = (int)trim($width[1], '"\'')) {
                    $defs['w'] = $width;
                }
            }
            if (preg_match('/height=(.+?)\s/', $attributes . ' ', $height)) {
                if ($height = (int)trim($height[1], '"\'')) {
                    $defs['h'] = $height;
                }
            }
        }

        $img = '<img src="';
        $img .= PHPWCMS_REWRITE ? 'im' : 'img/cmsimage.php';
        $img .= '/' . $defs['w'] . 'x' . $defs['h'] . 'x0x' . $defs['q'] . '/' . $defs['imgfile'] . '.' . $defs['format'];
        $img .= '" ' . $attributes . '>';

        return $img;
    }

    $content['all'] = preg_replace_callback('/<img(.+)src=(?:"|\')(image_resized\.php.+?)(?:"|\')(.+?)>/', 'deprecated_image_resized', $content['all']);
}

if (PHPWCMS_REWRITE && str_contains($content['all'], 'download.php?f=')) {
    $content['all'] = preg_replace('/download.php\?f=([a-f0-9]{32,32}).*?"/', 'dl/$1/"', $content['all']);
}

// Force Image extensions to WebP
if (PHPWCMS_WEBP) {
    $content['all'] = preg_replace('/(\/[a-f0-9]{1,32}\.)(jpg|jpeg|png|gif)/', '$1webp', $content['all']);
}

// remove late [comment] blocks and resolve ordinary inline HTML comments
$content['all'] = strip_template_comment_blocks($content['all']);
$content['all'] = strip_template_html_comments($content['all']);
