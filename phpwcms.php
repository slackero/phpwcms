<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// set page processing start time
$phpwcms_rendering_start = hrtime(true);

//define used var names
$body_onload = '';
$forward_to_message_center = false;
$wcsnav = [];
$indexpage = [];
$phpwcms = ['SESSION_START' => true];
$BL = [];
$BE = [
    'HTML' => '',
    'BODY_OPEN' => [],
    'BODY_CLOSE' => [],
    'HEADER' => [],
    'LANG' => 'en',
    'CSP' => [
        'default-src' => ['*'],
        'img-src' => ["'self'", 'data:', '*.google.com', '*.googleapis.com', '*.gstatic.com'],
        'style-src' => ["'self'", 'data:', "'unsafe-inline'"],
        'script-src' => ["'self'", "'unsafe-inline'", "'unsafe-eval'", '*.google.com', '*.googleapis.com', '*.gstatic.com'],
        'script-src-elem' => ["'self'", "'unsafe-inline'", '*.google.com', '*.googleapis.com', '*.gstatic.com'],
        'connect-src' => ["'self'", "'unsafe-inline'", '*.google.com', '*.googleapis.com', '*.gstatic.com'],
        'worker-src' => ["'self'", 'blob:'],
        'child-src' => ["'self'", 'blob:']
    ]
];

require_once __DIR__.'/include/config/conf.inc.php';
require_once __DIR__.'/include/inc_lib/default.inc.php';
$phpwcms = phpwcms_config($phpwcms);
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';

// check against user's language
$BE['LANG'] = get_backend_user_lang();

checkLogin();
validate_csrf_tokens();
define('CSRF_GET_TOKEN', get_token_get_string());

require_once PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/default.backend.inc.php';
load_backend_lang(true);
include_once PHPWCMS_ROOT. '/include/inc_lang/code.lang.inc.php';

$BL['modules'] = [];

$BL = apply_brand_replacements($BL);

require_once PHPWCMS_ROOT.'/include/inc_lib/navi_text.inc.php';

$wcsnav = apply_brand_replacements($wcsnav);
require_once PHPWCMS_ROOT.'/include/inc_lib/checkmessage.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/user.config.inc.php';
require_once phpwcms_user_config_path('conf.template_default.inc.php');
require_once phpwcms_user_config_path('conf.indexpage.inc.php');
$indexpage = get_indexpage_data();
require_once PHPWCMS_ROOT.'/include/inc_lib/imagick.convert.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/classes/class.iptc.php';

// check modules
require_once PHPWCMS_ROOT.'/include/inc_lib/modules.check.inc.php';

// load array with actual content types
include PHPWCMS_ROOT.'/include/inc_lib/article.contenttype.inc.php';

$BL['be_admin_struct_index'] = html_specialchars($indexpage['acat_name']);

$subnav = ''; //Sub Navigation
$p = isset($_GET['p']) ? (int)$_GET['p'] : 0; //which page should be opened
$do = $_GET['do'] ?? 'default'; //which backend section and which $do action
$module = isset($_GET['module']) ? clean_slweg($_GET['module']) : ''; //which module
$phpwcms['be_parse_lang_process'] = false; // limit parsing for BBCode/BraceCode languages only to some sections
$modulearray = [];

$grouparray = [
    'artcent'     => [],
    'artnew'      => [],
    'artnews'     => [],
    'file'        => [],
    'filecent'    => [],
    'fileaction'  => [],
    'fileupload'  => [],
    'filedelete'  => [],
    'module'      => [],
    'nl'          => [],
    'nllist'      => [],
    'nlrecip'     => [],
    'nlabo'       => [],
    'adm'         => [],
    'admlayout'   => [],
    'admtempl'    => [],
    'admuser'     => [],
    'admugroup'   => [],
    'admfc'       => [],
    'admalias'    => [],
    'admialias'   => [],
    'admctptemp'  => [],
    'admlink'     => [],
    'profile'     => [],
    'admfilecat'  => []
];

// Ensure all admin users have permissions in SYSGROUPs
$adminusers = _dbQuery('SELECT `usr_id` FROM `' . DB_PREPEND . 'user` WHERE `usr_admin` = 1 AND `usr_aktiv` != 9');
$adminids = [];
if (!empty($adminusers)) {
    foreach ($adminusers as $admins) {
        $adminids[] = (int)$admins['usr_id'];
    }
}
$admin_member_str = implode(',', $adminids);

$sys_groups = [
    'artcent'     => 'SYSGROUP',
    'artnew'      => 'SYSGROUP',
    'artnews'     => 'SYSGROUP',
    'file'        => 'SYSGROUP',
    'filecent'    => 'SYSGROUP',
    'fileaction'  => 'SYSGROUP',
    'fileupload'  => 'SYSGROUP',
    'filedelete'  => 'File management - delete file',
    'module'      => 'SYSGROUP',
    'nl'          => 'SYSGROUP',
    'nllist'      => 'SYSGROUP',
    'nlrecip'     => 'SYSGROUP',
    'nlabo'       => 'SYSGROUP',
    'adm'         => 'SYSGROUP',
    'admlayout'   => 'SYSGROUP',
    'admtempl'    => 'SYSGROUP',
    'admuser'     => 'SYSGROUP',
    'admugroup'   => 'SYSGROUP',
    'admfc'       => 'Einstellungen - Dateikategorien',
    'admalias'    => 'ADMIN - Alias',
    'admialias'   => 'SYSGROUP',
    'admctptemp'  => 'SYSGROUP',
    'admlink'     => 'SYSGROUP',
    'admmailtpl'  => 'SYSGROUP',
    'profile'     => 'SYSGROUP',
    'admfilecat'  => 'SYSGROUP'
];

// fetch all usergroups once instead of one query per syskey
$all_groups = _dbQuery('SELECT * FROM `' . DB_PREPEND . 'usergroup` ORDER BY `group_id`');
if (empty($all_groups) || !is_array($all_groups)) {
    $all_groups = [];
}
$groups_by_syskey = [];
foreach ($all_groups as $group_row) {
    if (!isset($groups_by_syskey[$group_row['group_syskey']])) {
        $groups_by_syskey[$group_row['group_syskey']] = $group_row;
    }
}

// Provision missing system permission groups (one-time). Superadmins
// bypass group checks in has_admin_permission(), so existing groups are
// never re-seeded with admin ids here.
foreach ($sys_groups as $syskey => $groupname) {
    if (isset($groups_by_syskey[$syskey])) {
        continue;
    }
    if ($admin_member_str === '') {
        // no admin users yet - create the group once admins exist
        continue;
    }
    $data = [
        'group_name'   => $groupname,
        'group_member' => $admin_member_str,
        'group_value'  => '',
        'group_active' => 1,
        'group_trash'  => 0,
        'group_syskey' => $syskey,
        'group_modkey' => ''
    ];
    _dbInsert('usergroup', $data);
    // keep the in-memory group list in sync for this request
    $all_groups[] = $data;
    $groups_by_syskey[$syskey] = $data;
}

foreach ($all_groups as $grouplist) {
    // match the permission gate (is_user_in_group): active and not trashed
    if ($grouplist['group_active'] != 1 || $grouplist['group_trash'] != 0) {
        continue;
    }
    $grouparray[$grouplist['group_syskey']] = convertStringToArray($grouplist['group_member']);
    if ($grouplist['group_modkey'] !== '') {
        if ($grouplist['group_trash'] == '0' && $grouplist['group_active'] == '1') {
            $modulearray[$grouplist['group_modkey']] = convertStringToArray($grouplist['group_member']);
        } else {
            $modulearray[$grouplist['group_modkey']] = [];
        }
    }
}

switch ($do) {

    case 'articles': //articles
        include PHPWCMS_ROOT.'/include/inc_lib/admin.functions.inc.php';
        include PHPWCMS_ROOT.'/include/inc_lib/article.functions.inc.php'; //load article funtions
        break;

    case 'files': //files
        break;

    case 'modules': //modules
        break;

    case 'profile': //profile
        if (!empty($_POST['form_aktion']) && in_array($_POST['form_aktion'], ['update_account', 'enable_2fa', 'disable_2fa'], true)) {
            //Aktualisieren der wcs account & profile Daten
            include PHPWCMS_ROOT . '/include/inc_lib/profile.updateaccount.inc.php';
        }
        break;

    case 'logout': //Logout
        logout_user();
        break;

    case 'admin': //Admin
        if(has_admin_permission('adm')) {
            include PHPWCMS_ROOT.'/include/inc_lib/admin.functions.inc.php';
        }
        break;

}

//script chaching to allow header redirect
ob_start(); //without Compression

// set correct content type for backend
header('Content-Type: text/html; charset=' . PHPWCMS_CHARSET);

?><!DOCTYPE HTML>
<html <?php echo get_backend_html_tag_attributes($BE['LANG']); ?>>
<head><?php printf(PHPWCMS_HEADER_COMMENT, ''); ?>
    <title><?php echo $BL['be_page_title'] . ' - ' . PHPWCMS_HOST ?></title>
    <meta charset="<?php echo PHPWCMS_CHARSET ?>">
    <meta name="robots" content="noindex, nofollow">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- phpwcms CSP -->
    <?php echo get_theme_boot_script(); ?>
    <link href="include/inc_css/backend.min.css" rel="stylesheet" type="text/css">
    <?php echo get_brand_custom_css(); ?>
    <script>
        const CSRF_GET_TOKEN = <?php echo json_encode(CSRF_GET_TOKEN); ?>;
        window.PHPWCMS_CSRF_GET = CSRF_GET_TOKEN;
        window.PHPWCMS_CSRF_POST_NAME = 'csrf_form_token';
        window.PHPWCMS_CSRF_POST_VALUE = <?php echo json_encode(get_session_var('csrf_form_token') ?: generate_session_token('csrf_form_token')); ?>;
        try {
            if (localStorage.getItem('phpwcms_sidebar_collapsed') === 'true') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
<?php

$BE['HEADER']['jquery.js'] = getJavaScriptSourceLink('include/inc_js/jquery/jquery-3.8.0.min.js');
$BE['HEADER']['jquery-sortable.js'] = getJavaScriptSourceLink('include/inc_js/jquery/Sortable.min.js');
$BE['HEADER']['alias_slash_var'] = ' <script>
   const aliasAllowSlashes=' . (PHPWCMS_ALIAS_WSLASH ? 'true' : 'false') . ';
   const aliasUtf8=' . (PHPWCMS_ALIAS_UTF8 ? 'true' : 'false') . ';
   const aliasMaxLength=' . PHPWCMS_ALIAS_MAXLEN . ';
  </script>';
$BE['HEADER']['phpwcms-lang.js'] = getJavaScriptTranslations();
$BE['HEADER']['phpwcms.js'] = getJavaScriptSourceLink('include/inc_js/phpwcms.min.js');
?>
<!-- phpwcms HEADER -->
</head>
<body<?php echo $body_onload, ' ', PHPWCMS_PASS_IGNORE; ?>><!-- phpwcms BODY_OPEN -->
<div id="container">
  <a class="visually-hidden-focusable position-fixed top-0 start-0 m-2 btn btn-primary btn-sm" style="z-index: 2050;" href="#content"><?php echo html($BL['be_skip_to_content']); ?></a>
  <header id="header" class="navbar navbar-expand navbar-static-top">
    <div class="container-fluid px-0 px-sm-3">
      <div id="header-logo" class="navbar-header d-none d-md-flex align-items-center ms-1">
          <?php echo get_brand_logo('navbar-brand', 'phpwcms.php?' . get_token_get_string()); ?>
      </div>
      <a href="#" id="button-menu" class="d-md-none d-lg-none d-xl-none" aria-label="<?php echo html($BL['be_nav_menu']); ?>"><span class="fa-solid fa-bars" aria-hidden="true"></span></a>
      <ul class="nav navbar-nav ms-auto">
        <li class="nav-item">
            <a class="nav-link" href="<?php echo PHPWCMS_URL ?>" target="_blank" rel="noopener noreferrer">
                <i class="fa-solid fa-eye fa-fw"></i>
                <span class="d-none d-sm-inline-block"><?php echo $BL['be_func_struct_preview'] ?></span>
            </a>
        </li>
        <li class="nav-item dropdown">
            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-search fa-fw"></i>
                <span class="d-none d-sm-inline-block"><?php echo $BL['be_fsearch_startsearch'] ?></span>
            </a>
            <form class="dropdown-menu dropdown-menu-end" style="min-width: 22rem;" action="phpwcms.php?<?php echo get_token_get_string(); ?>" method="POST">
                <div class="input-group">
                    <input type="search" name="backend_search_input" placeholder="<?php echo $BL['be_ctype_search'] ?>" value="<?php
                    if (isset($_POST['backend_search_input'])) {
                        $_SESSION['phpwcms_backend_search'] = clean_slweg($_POST['backend_search_input']);
                    }
                    if (!empty($_SESSION['phpwcms_backend_search'])) {
                        echo html($_SESSION['phpwcms_backend_search']);
                    }
                    ?>" class="form-control" />
                        <button class="btn btn-blue" type="submit" aria-label="<?php echo html($BL['be_fsearch_startsearch']); ?>">
                            <i class="fa-solid fa-search fa-fw" aria-hidden="true"></i>
                        </button>
                </div>
            </form>
        </li>
        <?php // every logged-in user can manage their own account
          $active = ($do === 'profile') ? ' active' : '';
          if (!empty($_SESSION['wcs_user_admin'])) {
              $user_menu_icon = 'fa-solid fa-user-shield';
          } elseif (!empty($_SESSION['wcs_user_fe']) && (int)$_SESSION['wcs_user_fe'] === 2) {
              $user_menu_icon = 'fa-solid fa-user-check';
          } elseif (isset($_SESSION['wcs_user_fe']) && (int)$_SESSION['wcs_user_fe'] === 0) {
              $user_menu_icon = 'fa-solid fa-user';
          } else {
              $user_menu_icon = 'fa-solid fa-user-cog';
          }
          echo '<li class="nav-item' . $active . '"><a class="nav-link" href="phpwcms.php?do=profile"><i class="' . $user_menu_icon . ' fa-fw"></i> <span class="d-none d-sm-inline-block">  '.$BL['be_nav_profile'].'</span></a></li>';
      ?>
        <li class="nav-item"><a class="nav-link" href="phpwcms.php?do=logout" target="_top"><i class="fa-solid fa-sign-out-alt fa-fw"></i> <span class="d-none d-sm-inline-block"><?php echo $BL['be_nav_logout'] ?></span></a></li>
        <li class="nav-item dropdown theme-switcher">
            <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" id="themeDropdown" aria-expanded="false" title="<?php echo html($BL['be_theme']); ?>">
                <i class="theme-icon-active fa-solid fa-adjust fa-fw"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-end" aria-labelledby="themeDropdown">
                <a class="dropdown-item d-flex align-items-center" href="#" data-set-theme="auto"><i class="fa-solid fa-adjust fa-fw me-2"></i> <?php echo html($BL['be_theme_auto']); ?> <i class="fa-solid fa-check ms-auto theme-check d-none"></i></a>
                <a class="dropdown-item d-flex align-items-center" href="#" data-set-theme="light"><i class="fa-solid fa-sun fa-fw me-2"></i> <?php echo html($BL['be_theme_light']); ?> <i class="fa-solid fa-check ms-auto theme-check d-none"></i></a>
                <a class="dropdown-item d-flex align-items-center" href="#" data-set-theme="dark"><i class="fa-solid fa-moon fa-fw me-2"></i> <?php echo html($BL['be_theme_dark']); ?> <i class="fa-solid fa-check ms-auto theme-check d-none"></i></a>
            </div>
        </li>
      </ul>
    </div>
  </header>

  <nav id="column-left">
    <div class="sidebar">
      <div class="bootstrap-vertical-nav">
        <div id="collapseMenu">
          <ul id="side-menu" class="nav flex-column">
            <?php
            // create backend main navigation

            echo '<li class="nav-item';
            if ($do === 'default') {
                echo ' active';
            }
            echo '"><a href="phpwcms.php?' . get_token_get_string() . '" title="Dashboard"><i class="fa-solid fa-tachometer-alt fa-fw"></i> <span class="nav-label">Dashboard</span></a></li>';

            $active = ($do === 'articles' || ($do === 'admin' && $p == 6)) ? ' active' : '';
            //only access if admin or permission set
            if (!empty($_SESSION['wcs_user_admin']) || in_array($_SESSION['wcs_user_id'], $grouparray['artcent']) || in_array($_SESSION['wcs_user_id'], $grouparray['artnews'])) {
                echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_articles']) . '"><i class="fa-solid fa-copy fa-fw"></i> <span class="nav-label">' . $BL['be_nav_articles'] . '</span> <span class="arrow fa-solid fa-angle-down"></span></a> ';
                $subnav = '';
                if (in_array($_SESSION['wcs_user_id'], $grouparray['artcent'])) {
                    $subnav .= subnavtext($BL['be_subnav_article_center'], 'phpwcms.php?do=articles', ($p == 0 || $p == 2) ? 0 : $p, 0, 0);
                    $subnav .= subnavtext($BL['be_subnav_article_new'], 'phpwcms.php?do=articles&amp;p=1&amp;struct=0', $p, 1, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['artnews'])) {
                    $subnav .= subnavtext($BL['be_news'], 'phpwcms.php?do=articles&amp;p=3', $p, 3, 0);
                }
                echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_articles']) . '</li>' . $subnav . '</ul></li>';
            }

            $active = $do === 'files' ? ' active' : '';
            //only access if admin or permission set
            if (!empty($_SESSION['wcs_user_admin']) || in_array($_SESSION['wcs_user_id'], $grouparray['filecent'])) {
                echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_files']) . '"><i class="fa-solid fa-folder-open fa-fw"></i> <span class="nav-label">' . $BL['be_nav_files'] . '</span> <span class="arrow fa-solid fa-angle-down"></span></a> ';
                $subnav = '';
                if (in_array($_SESSION['wcs_user_id'], $grouparray['filecent'])) {
                    $subnav .= subnavtext($BL['be_subnav_file_center'], 'phpwcms.php?do=files', $p, 0, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['fileaction'])) {
                    $subnav .= subnavtext($BL['be_subnav_file_actions'], 'phpwcms.php?do=files&amp;p=4', $p, 4, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['fileupload'])) {
                    $subnav .= subnavtext($BL['be_file_multiple_upload'], 'phpwcms.php?do=files&amp;p=8', $p, 8, 0);
                }
                echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_files']) . '</li>' . $subnav . '</ul></li>';
            }

            if (!empty($phpwcms['enable_backend_module'] ?? false) && in_array($_SESSION['wcs_user_id'], $grouparray['module'])) {
                $active = ($do === 'modules') ? ' active' : '';
                echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_modules']) . '"><i class="fa-solid fa-puzzle-piece fa-fw"></i> <span class="nav-label">' . $BL['be_nav_modules'] . '</span>  <span class="arrow fa-solid fa-angle-down"></span></a>';
                $subnav = '';
                foreach ($phpwcms['modules'] ?? [] as $value) {
                    if (isset($modulearray[$value['name']]) && in_array($_SESSION['wcs_user_id'], $modulearray[$value['name']])) {
                        $subnav .= subnavtext($BL['modules'][ $value['name'] ]['backend_menu'], 'phpwcms.php?do=modules&amp;module='.$value['name'], $module, $value['name'], 0);
                    }
                }
                echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_modules']) . '</li>' . LF . $subnav . "\n</ul></li>";
            }

            //newsletter
            if (!empty($phpwcms['enable_backend_newsletter']) && !empty($_SESSION['wcs_user_admin']) && in_array($_SESSION['wcs_user_id'], $grouparray['nl'])) {
                $active = $do === 'messages' ? ' active' : '';
                echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_messages']) . '"><i class="fa-solid fa-envelope fa-fw"></i> <span class="nav-label">' . $BL['be_nav_messages'] . '</span> <span class="arrow fa-solid fa-angle-down"></span></a> ';
                $subnav = '';
                if (in_array($_SESSION['wcs_user_id'], $grouparray['nllist'])) {
                    $subnav .= subnavtext($BL['be_subnav_msg_newslettersend'], 'phpwcms.php?do=messages&amp;p=3', $p, 3, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['nlrecip'])) {
                    $subnav .= subnavtext($BL['be_subnav_msg_subscribers'], 'phpwcms.php?do=messages&amp;p=4', $p, 4, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['nlabo'])) {
                    $subnav .= subnavtext($BL['be_subnav_msg_newsletter'], 'phpwcms.php?do=messages&amp;p=2', $p, 2, 0);
                }
                echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_messages']) . '</li>' . LF . $subnav . "\n</ul></li>";
            }

            // theme and design
            $design_pages = array(8, 11, 16, 17);
            $system_pages = array(15, 18, 20, 21);
            $can_design = !empty($_SESSION['wcs_user_admin'])
                || in_array($_SESSION['wcs_user_id'], $grouparray['admlayout'])
                || in_array($_SESSION['wcs_user_id'], $grouparray['admtempl'])
                || has_admin_permission('admcustomcpt');
            if ($can_design) {
                $design_subnav = '';
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admlayout'])) {
                    $design_subnav .= subnavtext($BL['be_subnav_admin_pagelayout'], 'phpwcms.php?do=admin&amp;p=8', $p, 8, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admtempl'])) {
                    $design_subnav .= subnavtext($BL['be_subnav_admin_templates'], 'phpwcms.php?do=admin&amp;p=11', $p, 11, 0);
                    $design_subnav .= subnavtext($BL['be_admin_template_lang'] ?? 'Template Translations', 'phpwcms.php?do=admin&amp;p=17', $p, 17, 0);
                }
                if (has_admin_permission('admcustomcpt')) {
                    $design_subnav .= subnavtext($BL['be_admin_custom_cpt'] ?? 'Custom Content Parts', 'phpwcms.php?do=admin&amp;p=16', $p, 16, 0);
                }
                if ($design_subnav !== '') {
                    $active = ($do === 'admin' && in_array($p, $design_pages)) ? ' active' : '';
                    echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_design']) . '"><i class="fa-solid fa-palette fa-fw"></i> <span class="nav-label">' . $BL['be_nav_design'] . '</span> <span class="arrow fa-solid fa-angle-down"></span></a>';
                    echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_design']) . '</li>' . $design_subnav . "\n</ul></li>";
                }
            }

            if (in_array($_SESSION['wcs_user_id'], $grouparray['adm'])) {

                $active = ($do === 'admin' && $p != 6 && !in_array($p, $design_pages) && !in_array($p, $system_pages)) ? ' active' : '';
                echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_admin']) . '"><i class="fa-solid fa-cog fa-fw"></i> <span class="nav-label">' . $BL['be_nav_admin'] . '</span> <span class="arrow fa-solid fa-angle-down"></span></a>';
                $subnav = '';
                if (has_admin_permission('admmailtpl') || !empty($_SESSION['wcs_user_admin'])) {
                    $subnav .= subnavtext($BL['be_admin_mail_templates'] ?? 'Email Templates', 'phpwcms.php?do=admin&amp;p=19', $p, 19, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admuser'])) {
                    $subnav .= subnavtext($BL['be_subnav_admin_users'], 'phpwcms.php?do=admin', $p, 0, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admugroup'])) {
                    $subnav .= subnavtext($BL['be_subnav_admin_groups'], 'phpwcms.php?do=admin&amp;p=1', $p, 1, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admialias'])) {
                    $subnav .= subnavtext($BL['be_imagealias'], 'phpwcms.php?do=admin&amp;p=12', $p, 12, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admfilecat'])) {
                    $subnav .= subnavtext($BL['be_subnav_admin_filecat'], 'phpwcms.php?do=admin&amp;p=7', $p, 7, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admalias'])) {
                    $subnav .= subnavtext($BL['be_alias'], 'phpwcms.php?do=admin&amp;p=13', $p, 13, 0);
                }
                if (in_array($_SESSION['wcs_user_id'], $grouparray['admlink'])) {
                    $subnav .= subnavtext($BL['be_link'] . ' &amp; ' . $BL['be_redirect'], 'phpwcms.php?do=admin&amp;p=14', $p, 14, 0);
                }

                echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_admin']) . '</li>' . LF . $subnav . "\n</ul></li>";
            }

            // superadmin-only maintenance
            if (!empty($_SESSION['wcs_user_admin'])) {
                $system_subnav = '';
                // @phpstan-ignore-next-line
                $system_subnav .= subnavtext($BL['be_flush_image_cache'], '#', 1, 0, 0, 'data-confirm-type="warning" data-confirm-action="' . html($BL['modal_flush']) . '" onclick="return flush_image_cache(this,\'include/inc_act/ajax_connector.php?' . get_token_get_string() . '&action=flush_image_cache&value=1\', \'' . js_singlequote($BL['be_flush_image_cache_confirm']) . '\', \'' . js_singlequote($BL['be_flush_image_cache_success']) . '\');" ');
                // @phpstan-ignore-next-line
                $system_subnav .= subnavtext($BL['be_cnt_move_deleted'], 'include/inc_act/act_file.php?' . get_token_get_string() . '&movedeletedfiles='. $_SESSION['wcs_user_id'], 1, 0, 0, 'class="confirm-link" data-confirm-type="primary" data-confirm-action="' . html($BL['modal_move']) . '" data-confirm="' . confirm_text($BL['be_cnt_move_deleted_msg']) . '" ');
                $system_subnav .= subnavtext($BL['be_subnav_admin_update'] ?? 'System Update', 'phpwcms.php?do=admin&amp;p=18', $p, 18, 0);
                $system_subnav .= subnavtext($BL['be_security_check'] ?? 'Security Check', 'phpwcms.php?do=admin&amp;p=20', $p, 20, 0);
                $system_subnav .= subnavtext($BL['be_config_compare'] ?? 'Configuration Compare', 'phpwcms.php?do=admin&amp;p=21', $p, 21, 0);
                $system_subnav .= subnavtext('phpinfo()', 'phpwcms.php?do=admin&amp;p=15', $p, 15, 0);

                $active = ($do === 'admin' && in_array($p, $system_pages)) ? ' active' : '';
                echo '<li class="nav-item' . $active . '"><a href="#" title="' . html($BL['be_nav_system']) . '"><i class="fa-solid fa-server fa-fw"></i> <span class="nav-label">' . $BL['be_nav_system'] . '</span> <span class="arrow fa-solid fa-angle-down"></span></a>';
                echo '<ul class="submenu"><li class="submenu-title">' . html($BL['be_nav_system']) . '</li>' . LF . $system_subnav . "\n</ul></li>";
            }
          ?>
          </ul>

          <div class="sidebar-toggle-wrap d-none d-md-block">
            <button type="button" id="sidebar-toggle" class="btn-sidebar-toggle" title="<?php echo html($BL['be_nav_collapse_menu']); ?>" aria-label="<?php echo html($BL['be_nav_collapse_menu']); ?>">
              <i class="fa-solid fa-angle-double-left sidebar-toggle-icon"></i> <span class="sidebar-toggle-text"><?php echo html($BL['be_nav_collapse_menu']); ?></span>
            </button>
          </div>

          <div class="searchbar">
            <div id="jslib" class="text-center text-white small"></div>
          </div>

        </div>
      </div>
    </div>
  </nav>


  <main id="content">
  {STATUS_MESSAGE}<!--BE_MAIN_CONTENT_START//-->
<?php

    switch ($do) {

        case 'profile':    //Profile
              // The stored choice distinguishes "use configured default" (0)
              // from an explicit editor selection (-1, 1, 2); the session only
              // holds the resolved editor.
              $profile_wysiwyg_choice = 0;
              $profile_wysiwyg_result = _dbQuery('SELECT usr_wysiwyg FROM ' . DB_PREPEND . 'user WHERE usr_id=' . (int)$_SESSION['wcs_user_id'] . ' LIMIT 1');
              if (isset($profile_wysiwyg_result[0]['usr_wysiwyg'])) {
                  $profile_wysiwyg_choice = (int)$profile_wysiwyg_result[0]['usr_wysiwyg'];
              }
              include PHPWCMS_ROOT.'/include/inc_tmpl/profile.account.tmpl.php';
              break;

        case 'files':    // File manager
              // same group gates as the backend menu, checked per feature
              $files_allowed = !empty($_SESSION['wcs_user_admin'])
                  || ($p === 8 && in_array($_SESSION['wcs_user_id'], $grouparray['fileupload']))
                  || ($p === 4 && in_array($_SESSION['wcs_user_id'], $grouparray['fileaction']))
                  || ($p !== 8 && $p !== 4 && in_array($_SESSION['wcs_user_id'], $grouparray['filecent']));
              if (!$files_allowed) {
                  // no permission for this file feature: show the backend start
                  // page instead of an empty content area
                  headerRedirect(PHPWCMS_URL . 'phpwcms.php?' . get_token_get_string());
              }
              if ($p === 8) { //FTP File upload

                include PHPWCMS_ROOT.'/include/inc_tmpl/files.ftptakeover.tmpl.php';

              } elseif ($p === 4) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.actions.tmpl.php';
              } else {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.reiter.tmpl.php'; //Files Navigation/Reiter
                  switch ($files_folder) {
                      case 0:    // List private files
                              if (isset($_GET['mkdir']) || (isset($_POST['dir_aktion']) && (int)$_POST['dir_aktion'] == 1)) {
                                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.private.newdir.tmpl.php';
                              }
                              if (isset($_GET['editdir']) || (isset($_POST['dir_aktion']) && (int)$_POST['dir_aktion'] == 2)) {
                                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.private.editdir.tmpl.php';
                              }
                              if (isset($_GET['upload']) || (isset($_POST['file_aktion']) && (int)$_POST['file_aktion'] == 1) || ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0 && !isset($_GET['editfile']))) {
                                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.private.upload.tmpl.php';
                              }
                              if (isset($_GET['editfile']) || (isset($_POST['file_aktion']) && (int)$_POST['file_aktion'] == 2) || ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0 && isset($_GET['editfile']))) {
                                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.private.editfile.tmpl.php';
                              }
                              if (!isset($_GET['upload']) && !isset($_GET['editfile']) && !isset($_GET['editdir']) && !isset($_GET['mkdir']) && !($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0)) {
                                  include PHPWCMS_ROOT.'/include/inc_lib/files.private-functions.inc.php'; // Add listing function
                                  include PHPWCMS_ROOT.'/include/inc_lib/files.private.additions.inc.php'; // Additional private functions
                              }
                              break;

                      case 1: // Functions for listing public files
                              include PHPWCMS_ROOT.'/include/inc_lib/files.public-functions.inc.php'; // Public listing functions
                              include PHPWCMS_ROOT.'/include/inc_tmpl/files.public.list.tmpl.php'; // Public listing template
                              break;

                      case 2:    // Files in trash
                              include PHPWCMS_ROOT.'/include/inc_tmpl/files.private.trash.tmpl.php';
                              break;

                      case 3:    // Search files
                              include PHPWCMS_ROOT.'/include/inc_tmpl/files.search.tmpl.php';
                              break;
                  }
                  include PHPWCMS_ROOT.'/include/inc_tmpl/files.abschluss.tmpl.php'; // Closing wrapper
              }
              break;

      case 'messages':    //Messages
            if (empty($phpwcms['enable_backend_newsletter'])) {
                $do = 'default';
                $p = 0;
                include PHPWCMS_ROOT.'/include/inc_tmpl/be_start.tmpl.php';
                include PHPWCMS_TEMPLATE.'inc_default/startup.php';
                $phpwcms['be_parse_lang_process'] = true;
            } else {
                switch ($p) {
                    //case 0: include PHPWCMS_ROOT.'/include/inc_tmpl/message.center.tmpl.php'; break; //Messages Overview
                    //case 1: include PHPWCMS_ROOT.'/include/inc_tmpl/message.send.tmpl.php';   break;    //New Message
                    case 2: //Newsletter subscription
                        if (($_SESSION['wcs_user_admin'] ?? 0) == 1) {
                            include PHPWCMS_ROOT . '/include/inc_tmpl/message.subscription.tmpl.php';
                        }
                        break;
                    case 3: //Newsletter
                        if (($_SESSION['wcs_user_admin'] ?? 0) == 1) {
                            include PHPWCMS_ROOT . '/include/inc_tmpl/newsletter.list.tmpl.php';
                        }
                        break;
                    case 4: //Newsletter subscribers
                        if (($_SESSION['wcs_user_admin'] ?? 0) == 1) {
                            include PHPWCMS_ROOT . '/include/inc_tmpl/message.subscribers.tmpl.php';
                        }
                        break;
                }
            }
            break;

      case 'modules':    //Modules
            // serve a module only to admins, and to users in the module group
            // and that module's own group — the same gates the backend menu uses
            if (!empty($phpwcms['enable_backend_module'] ?? false) && isset($phpwcms['modules'][$module])) {
                $module_allowed = !empty($_SESSION['wcs_user_admin'])
                    || (in_array($_SESSION['wcs_user_id'], $grouparray['module'])
                        && isset($modulearray[$module])
                        && in_array($_SESSION['wcs_user_id'], $modulearray[$module]));
            } else {
                $module_allowed = false;
            }
            $module_backend_path = $phpwcms['modules'][$module]['path'] ?? '';
            if ($module_allowed && $module_backend_path !== '') {
                include $module_backend_path.'backend.default.php';
            } else {
                // disabled, unknown or denied module: show the backend start page
                headerRedirect(PHPWCMS_URL . 'phpwcms.php?' . get_token_get_string());
            }
            break;

      case 'admin':    //Administration
        if (has_admin_permission('adm')) {
            switch ($p) {
            case 0: //User Administration
              if (has_admin_permission('admuser')) {
                  switch (!empty($_GET['s']) ? (int)$_GET['s'] : 0) {
                      case 1: include PHPWCMS_ROOT.'/include/inc_tmpl/admin.newuser.tmpl.php';  break; //New User
                      case 2: include PHPWCMS_ROOT.'/include/inc_tmpl/admin.edituser.tmpl.php'; break; //Edit User
                      default: include PHPWCMS_ROOT.'/include/inc_tmpl/admin.listuser.tmpl.php';
                  }
              }
              break;

            case 1: //Users and Groups
              if (has_admin_permission('admugroup')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.groups.tmpl.php';
              }
              break;

            case 7: //File Categories
              if (has_admin_permission('admfilecat')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.filecat.tmpl.php';
              }
              break;

            case 8: //Page Layout
              if (has_admin_permission('admlayout')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.pagelayout.tmpl.php';
              }
              break;

            case 11: //Templates
              if (has_admin_permission('admtempl')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.templates.tmpl.php';
              }
              break;

            case 12: //Manage image alias
              if (has_admin_permission('admialias')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.imagealiaslist.tmpl.php';
              }
              break;

            case 13: //Manage alias structure und pages
              if (has_admin_permission('admalias')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.aliaslist.tmpl.php';
              }
              break;

            case 14: //Manage redirect entries
              if (has_admin_permission('admlink')) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.redirect.tmpl.php';
              }
              break;

            case 15: //Display phpinfo inline
              if (!empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.phpinfo.tmpl.php';
              }
              break;

            case 16: //Manage custom content parts
              if (has_admin_permission('admcustomcpt') || !empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.custom_cpt.tmpl.php';
              }
              break;

            case 17: //Template language translations
              if (has_admin_permission('admtempl') || !empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.templatelang.tmpl.php';
              }
              break;

            case 18: //Self-update
              if (!empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.update.tmpl.php';
              }
              break;

            case 19: //Email templates
              if (has_admin_permission('admmailtpl') || !empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.mailtemplates.tmpl.php';
              }
              break;

            case 20: //Security check
              if (!empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.security.tmpl.php';
              }
              break;

            case 21: //Configuration compare
              if (!empty($_SESSION['wcs_user_admin'])) {
                  include PHPWCMS_ROOT.'/include/inc_tmpl/admin.configcompare.tmpl.php';
              }
              break;

          }
        }
        break;

        // articles
      case 'articles':
        $_SESSION['image_browser_article'] = 0; //set how image file browser should work
        switch ($p) {

            case 0: // List articles
                if (has_admin_permission('artcent')) {
                    include PHPWCMS_ROOT.'/include/inc_tmpl/article.structlist.tmpl.php';
                    $phpwcms['be_parse_lang_process'] = true;
                }
                break;

            // Edit/create article
            case 1:
                if (has_admin_permission('artnew') || has_admin_permission('artcent')) {
                    include PHPWCMS_ROOT.'/include/inc_lib/contentpart.functions.php';
                    include PHPWCMS_ROOT.'/include/inc_lib/article.editcontent.inc.php';
                }
                break;

            case 2:
                if (has_admin_permission('artcent') || has_admin_permission('artnew')) {
                    include PHPWCMS_ROOT.'/include/inc_lib/contentpart.functions.php';
                    include PHPWCMS_ROOT.'/include/inc_lib/article.editcontent.inc.php';
                }
                break;

            case 3: // News
                if (has_admin_permission('artnews')) {
                    include PHPWCMS_ROOT.'/include/inc_lib/news.inc.php';
                    include PHPWCMS_ROOT.'/include/inc_tmpl/news.tmpl.php';
                }
                break;

            case 6: // Article structure
              if (has_admin_permission('artstruc')) {
                  include PHPWCMS_ROOT.'/include/inc_lib/admin.structure.inc.php';
                  if (isset($_GET['struct'])) {
                      include PHPWCMS_ROOT.'/include/inc_tmpl/admin.structform.tmpl.php';
                  } else {
                      include PHPWCMS_ROOT.'/include/inc_tmpl/article.structlist.tmpl.php';
                      $phpwcms['be_parse_lang_process'] = true;
                  }
              }
              break;
        }
        break;

      // about phpwcms
      case 'about':
          include PHPWCMS_ROOT.'/include/inc_tmpl/about.tmpl.php';
          break;

      // start
      default:
          include PHPWCMS_ROOT.'/include/inc_tmpl/be_start.tmpl.php';
          include PHPWCMS_TEMPLATE.'inc_default/startup.php';
          $phpwcms['be_parse_lang_process'] = true;

    }
?>

    <!--BE_MAIN_CONTENT_END//-->
  </main>

  <footer id="footer" class="text-end text-muted px-3 pb-3">
    <?php echo get_backend_footer(); ?>
  </footer>
</div>

<?php

//If new message was sent -> automatic forwarding to message center
forward_to($forward_to_message_center, PHPWCMS_URL. 'phpwcms.php?do=messages', 2500);

?>
<!-- phpwcms BODY_CLOSE -->
<div id="browserModal" class="modal fade" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="browserModalTitle">
  <div class="modal-dialog">
    <!-- Modal content-->
    <div class="modal-content">
      <div class="modal-header py-2">
        <h2 class="modal-title h6 mb-0" id="browserModalTitle" data-default-title="<?php echo html($BL['be_nav_files']); ?>"><?php echo html($BL['be_nav_files']); ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo html($BL['be_func_struct_close']); ?>"></button>
      </div>
      <div class="modal-body d-flex align-items-stretch modal-body-iframe">
        <iframe src="about:blank" id="infobrowser" class="iframe flex-grow-1 border-0" name="infobrowser" title="<?php echo html($BL['be_nav_files']); ?>"></iframe>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-blue" data-bs-dismiss="modal"><?php echo $BL['be_func_struct_close'] ?></button>
      </div>
    </div>
  </div>
</div>

</body>
</html>
<?php

$BE['BODY_CLOSE']['bootstrap.min.js'] = getJavaScriptSourceLink('include/inc_js/bootstrap.bundle.min.js');

// retrieve complete processing time
if (empty($phpwcms['disable_processed_in']) && !is_whitelabel()) {
    header('X-phpwcms-Page-Processed-In: ' . number_format((hrtime(true) - $phpwcms_rendering_start) / 1e9, 4) . ' s');
}

$BE['HTML'] = ob_get_clean();

//    replace special backend sections -> good for additional code like custom JavaScript, CSS and so on
//    <!-- phpwcms BODY_CLOSE -->
//    <!-- phpwcms BODY_OPEN -->
//    <!-- phpwcms HEADER -->

// special body onload JavaScript
$BE['HTML'] = phpwcms_inject_body_onload($BE['HTML'], $body_onload);

//$BE['HEADER'][] = '';

// generate CSP meta tag from late-modified array
$csp_parts = [];
foreach ($BE['CSP'] as $directive => $sources) {
    $csp_parts[] = $directive . ' ' . implode(' ', array_unique($sources));
}
$csp_content = implode('; ', $csp_parts);
$csp_meta = '<meta http-equiv="content-security-policy" content="' . html_specialchars($csp_content, ENT_COMPAT) . '">';
$BE['HTML'] = str_replace('<!-- phpwcms CSP -->', $csp_meta, $BE['HTML']);

// html head section
$BE['HTML'] = str_replace('<!-- phpwcms HEADER -->', implode(LF, $BE['HEADER']), $BE['HTML']);

// body open area
$BE['HTML'] = str_replace('<!-- phpwcms BODY_OPEN -->', implode(LF, $BE['BODY_OPEN']), $BE['HTML']);

// body close area
$BE['HTML'] = str_replace('<!-- phpwcms BODY_CLOSE -->', implode(LF, $BE['BODY_CLOSE']), $BE['HTML']);

// Show global system status message
$BE['HTML'] = str_replace('{STATUS_MESSAGE}', show_status_message(true), $BE['HTML']);

// return all
echo tokenize_urls( tokenize_forms($BE['HTML']) );
