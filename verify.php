<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// redirect verify to correct newsletter action
$phpwcms = [];
require_once __DIR__ . '/include/config/conf.inc.php';
require_once __DIR__ . '/include/inc_lib/default.inc.php';
require_once __DIR__ . '/include/inc_lib/template_sets.inc.php';

$page = '';
$type = '';
$email = 'n.a.';

// counter open newsletter
if (!empty($_GET['o'])) {

    require_once PHPWCMS_ROOT . '/include/inc_lib/dbcon.inc.php';
    require_once PHPWCMS_ROOT . '/include/inc_lib/general.inc.php';
    require_once PHPWCMS_ROOT . '/include/inc_lib/backend.functions.inc.php';

    $sql = 'UPDATE ' . DB_PREPEND . 'newsletterqueue ';
    $sql .= 'SET queue_opener=1 ';
    $sql .= "WHERE queue_id=" . intval($_GET['o']);
    _dbQuery($sql, 'UPDATE');

    headerRedirect(PHPWCMS_URL . 'img/leer.gif', 301);
    exit;
}

if (!empty($_GET['s']) || !empty($_GET['u'])) {

    require_once PHPWCMS_ROOT . '/include/inc_lib/dbcon.inc.php';
    require_once PHPWCMS_ROOT . '/include/inc_lib/general.inc.php';
    require_once PHPWCMS_ROOT . '/include/inc_lib/backend.functions.inc.php';

    if (isset($_GET['s'])) {

        $hash = clean_slweg($_GET['s']);
        $type = 'subscribe';

    } else {

        $hash = clean_slweg($_GET['u']);
        $type = 'unsubscribe';

    }

    // fix old hash where containing "+" char might result in an invalid hash key
    $hash = str_replace(' ', '+', $hash);

    $data = _dbQuery('SELECT * FROM ' . DB_PREPEND . "address WHERE address_key='" . aporeplace($hash) . "' LIMIT 1");

    if (isset($data[0])) {

        $email = $data[0]['address_email'];
        switch ($type) {

            case 'subscribe':
                $sql = 'UPDATE ' . DB_PREPEND . 'address ';
                $sql .= 'SET address_verified=1, address_tstamp=NOW() ';
                $sql .= "WHERE address_key='" . aporeplace($hash) . "'";

                // Logfile Subscription verified
                log_message('3', $data[0]['address_email'] . ' ' . $data[0]['address_name'], $data[0]['address_id']);
                // end

                if (isset($data[0]['address_verified'])) {
                    $result = _dbQuery($sql, 'UPDATE');
                }
                if (!empty($data[0]['address_url1'])) {
                    headerRedirect($data[0]['address_url1']);
                }

                $subscribe_template = phpwcms_template_set_file('subscribe.tmpl');
                if ($subscribe_template === '' || !($page = file_get_contents($subscribe_template))) {
                    $page = 'The email address <strong>{EMAIL}</strong> was verified.';
                }
                break;

            case 'unsubscribe':
                $sql = 'DELETE FROM ' . DB_PREPEND . 'address ';
                $sql .= "WHERE address_key='" . aporeplace($hash) . "'";
                $result = _dbQuery($sql, 'DELETE');

                // Logfile Subscription deleted
                log_message('4', $data[0]['address_email'] . ' ' . $data[0]['address_name'], $data[0]['address_id']);
                // end

                if (!empty($data[0]['address_url2'])) {
                    headerRedirect($data[0]['address_url2']);
                }

                $unsubscribe_template = phpwcms_template_set_file('unsubscribe.tmpl');
                if ($unsubscribe_template === '' || !($page = file_get_contents($unsubscribe_template))) {
                    $page = 'All Subscriptions for <strong>{EMAIL}</strong> canceled.';
                }

                break;

        }

    } else {

        headerRedirect(PHPWCMS_URL);

    }

} else {

    headerRedirect(PHPWCMS_URL);

}

// some replacements
$page = replaceGlobalRT($page);
$page = str_replace('{EMAIL}', html($email), $page);

// send non caching page header
headerAvoidPageCaching();
echo $page;
