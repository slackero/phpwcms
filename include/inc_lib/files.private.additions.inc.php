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

if(isset($_GET['all'])) { // Hide/Show
    $_SESSION['klapp'] = [];

    if($_GET['all'] === 'open') { // All
        $sql = 'SELECT f_id FROM ' .DB_PREPEND. 'file WHERE f_kid=0 AND f_trash=0';
        if(empty($_SESSION['wcs_user_admin'])) {
            $sql .= ' AND f_uid=' .$_SESSION['wcs_user_id'];
        }

        $result = _dbQuery($sql);

        if(isset($result[0]['f_id'])) {
            foreach($result as $row) {
                $_SESSION['klapp'][(int)$row['f_id']] = 1;
            }
        }
    }

    _dbQuery('UPDATE ' .DB_PREPEND. 'user SET usr_var_privatefile=' ._dbEscape(serialize($_SESSION['klapp'])). ' WHERE usr_id=' . (int)$_SESSION['wcs_user_id'], 'UPDATE');
} elseif(!isset($_SESSION['klapp'])) {
    $_SESSION['klapp'] = [];
}

if(isset($_GET['klapp'])) {
    list($klapp_id, $klapp_value) = explode('|', $_GET['klapp']);
    $klapp_id = (int)$klapp_id;

    if((int)$klapp_value) {
        $_SESSION['klapp'][$klapp_id] = 1;
    } else {
        unset($_SESSION['klapp'][$klapp_id]);
    }

    foreach($_SESSION['klapp'] as $klapp_id => $klapp_value) {
        if(!$klapp_value) {
            unset($_SESSION['klapp'][$klapp_id]);
        }
    }

    _dbQuery('UPDATE ' .DB_PREPEND. 'user SET usr_var_privatefile=' ._dbEscape(serialize($_SESSION['klapp'])). ' WHERE usr_id=' . (int)$_SESSION['wcs_user_id'], 'UPDATE');
}

// Set counter for listing
$_SESSION['list_zaehler'] = 0;

// Are there any files or folders
$sql = 'SELECT COUNT(f_id) FROM ' .DB_PREPEND. 'file WHERE f_trash=0';
if(empty($_SESSION['wcs_user_admin'])) {
    $sql .= ' AND f_uid=' .$_SESSION['wcs_user_id'];
}
$sql .= ' LIMIT 1';
$count_user_files = _dbCount($sql);

// Does the user have files to list
if($count_user_files) {
    echo '<table class="table table-sm table-valign-middle" id="filecenter-list">';
    // Heading for the root file storage (its files are listed below the folders),
    // with the legend for the usage status colors behind it
    echo '<tr class="filecenter-root-row">';
    echo '<td colspan="2" class="text-muted"><i class="fa-solid fa-desktop fa-fw me-1" aria-hidden="true"></i>';
    echo html($BL['ROOT_DIR']) . ' ';
    echo '<span class="small ms-2">' . phpwcms_render_file_usage_legend() . '</span>';
    echo '</td></tr>';
    $cutID = isset($_GET['cut']) ? (int)$_GET['cut'] : 0;
    list_private(0, 0, 'phpwcms.php?do=files&amp;f=0', $_SESSION['wcs_user_id'], $cutID, $phpwcms);
    include_once PHPWCMS_ROOT. '/include/inc_lib/files.private-filelist.inc.php';
    echo '</table>';
} else {
    // Nothing to list
    echo $BL['be_fprivadd_nofolders']. '&nbsp;&nbsp;';
    echo "[<a href=\"phpwcms.php?do=files&amp;f=0&amp;mkdir=0\">".$BL['be_fpriv_button']. '</a>]';
}
