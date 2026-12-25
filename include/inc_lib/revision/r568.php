<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

/**
 * Revision 568:
 * - A fresh install of 2.0.0-beta.12 created the Home category twice: the
 *   setup seed INSERT used an explicit acat_id=0 while NO_AUTO_VALUE_ON_ZERO
 *   was inactive (invalid unquoted sql_mode value), so MySQL stored the row
 *   as acat_id=1. r562 then seeded the real index page row acat_id=0.
 * - Remove the orphaned duplicate row when it is still an empty copy of the
 *   index page. Rows with articles or child categories are left untouched.
 *
 * @return bool
 */
function phpwcms_revision_r568() {

    // The index row is read even when trashed: the duplicate category can
    // still be cleaned up by name and alias.
    $index = _dbQuery(
        'SELECT acat_id, acat_name, acat_alias FROM ' . DB_PREPEND . 'articlecat '
        . 'WHERE acat_id=0 LIMIT 1'
    );

    if (!is_array($index)) {
        return false;
    }

    if (!isset($index[0]['acat_id'])) {
        return true;
    }

    // Match the current index page name and alias: a category the admin
    // renamed or gave another alias is not touched, even when it sits at
    // top level with no content.
    $duplicates = _dbQuery(
        'SELECT acat_id FROM ' . DB_PREPEND . 'articlecat '
        . 'WHERE acat_id>0 AND acat_trash=0 AND acat_struct=0'
        . ' AND acat_name=' . _dbEscape($index[0]['acat_name'])
        . ' AND acat_alias=' . _dbEscape($index[0]['acat_alias'])
    );

    if (!is_array($duplicates)) {
        return false;
    }

    $removed = array();
    $status  = true;

    foreach ($duplicates as $duplicate) {
        $acat_id = (int)$duplicate['acat_id'];

        $articles = _dbQuery(
            'SELECT article_id FROM ' . DB_PREPEND . 'article '
            . 'WHERE article_cid=' . $acat_id . ' LIMIT 1'
        );
        if (!is_array($articles)) {
            $status = false;
            continue;
        }
        if (!empty($articles)) {
            continue;
        }

        $children = _dbQuery(
            'SELECT acat_id FROM ' . DB_PREPEND . 'articlecat '
            . 'WHERE acat_struct=' . $acat_id . ' LIMIT 1'
        );
        if (!is_array($children)) {
            $status = false;
            continue;
        }
        if (!empty($children)) {
            continue;
        }

        $deleted = _dbQuery(
            'DELETE FROM ' . DB_PREPEND . 'articlecat WHERE acat_id=' . $acat_id,
            'DELETE'
        );
        if (!is_array($deleted)) {
            $status = false;
            continue;
        }

        $removed[] = $acat_id;
    }

    if (!empty($removed)) {
        _setConfig('structure_array_vmode_all', '', 'frontend_render', 1);
        _setConfig('structure_array_vmode_editor', '', 'frontend_render', 1);
        _setConfig('structure_array_vmode_admin', '', 'frontend_render', 1);

        $message = 'Removed duplicate index page category row(s) created by the '
            . 'setup seed: acat_id ' . implode(', ', $removed) . '.';
        $GLOBALS['phpwcms']['revision_return'] = $message;
    }

    return $status;
}
