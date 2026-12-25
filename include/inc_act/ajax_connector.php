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

require '../config/conf.inc.php';
require '../inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
require PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';

if (!checkLogin('RETURN')) {
	headerRedirect('', 401);
	die('Sorry, access forbidden');
}
validate_csrf_tokens();

if(isset($_POST['action'])) {
    $action		= $_POST['action'];
    $method		= $_POST['method'] ?? 'json';
    $value		= isset($_POST['value']) ? clean_slweg($_POST['value'], 0, false) : '';
    $jquery		= false;
} elseif($_GET['action']) {
    $action		= $_GET['action'];
    $method		= $_GET['method'] ?? 'json';
    $value		= isset($_GET['value']) ? clean_slweg($_GET['value'], 0, false) : '';
    $jquery		= true;
} else {
    $method     = 'json';
    $action     = 'empty';
    $jquery     = false;
    $value      = '';
}

if(empty($value)) {
    $action = 'empty';
}

// do charset conversions for value
$value = makeCharsetConversion($value, 'utf-8', PHPWCMS_CHARSET);

$data = array();

switch($action) {

	case 'category':
		$where  = "cat_status=1 AND cat_type NOT IN('module_shop') AND ";
		$where .= 'cat_name LIKE ' . _dbEscapeLike(preg_replace('/[^\w\-\/]/u', '', $value));
		$result = _dbGet('categories', 'cat_name', $where, 'cat_name', 'cat_name', 20);

		if(isset($result[0])) {
			foreach($result as $row) {
				$val = makeCharsetConversion($row['cat_name'], PHPWCMS_CHARSET, 'UTF-8');
				$data[] = $jquery ? array('cat_name' => $val) : $val;
			}
		}
		break;

	case 'newstags':
		$where  = "cat_status=1 AND cat_type='news' AND ";
		$where .= "SUBSTRING(cat_name, 1, 5) != '*CSS-' AND ";
		$where .= 'cat_name LIKE ' . _dbEscapeLike(preg_replace('/[^\w\-\/]/u', '', $value));
		$result = _dbGet('categories', 'cat_name', $where, 'cat_name', 'cat_name', 20);

		if(isset($result[0])) {
			foreach($result as $row) {
				$val = makeCharsetConversion($row['cat_name'], PHPWCMS_CHARSET, 'UTF-8');
				$data[] = $jquery ? array('cat_name' => $val) : $val;
			}
		}
		break;

	case 'lang':
		$data1 = is_array($phpwcms['allowed_lang']) && count($phpwcms['allowed_lang']) ? $phpwcms['allowed_lang'] : array($phpwcms['default_lang']);
		sort($data1);
		foreach($data1 as $value) {
			$data[]['allowed_lang'] = $value;
		}
		break;

	case 'flush_image_cache':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			headerRedirect('', 405);
			die();
		}
		if (!has_admin_permission('adm')) {
			headerRedirect('', 401);
			die();
		}
		$files = returnFileListAsArray(PHPWCMS_ROOT.'/'.PHPWCMS_IMAGES, array('jpg', 'png', 'gif', 'svg', 'webp'));
		$data = array('file_count' => 0, 'status' => 'ok');
		if(is_array($files)) {
			$data['file_count'] = count($files);
			foreach($files as $file) {
				@unlink(PHPWCMS_ROOT.'/'.PHPWCMS_IMAGES.$file['filename']);
			}
		} else {
			$data['status'] = '';
		}
		break;

  //deleting article ajax
  case 'atitle':
    $where  = "article_deleted=0 AND ";
    $where .= 'article_title LIKE ' . _dbEscapeLike($value);
    $result = _dbGet('article', 'article_title', $where, 'article_title', 'article_title', 20);

    if(isset($result[0])) {
      foreach($result as $key => $row) {
        $title = makeCharsetConversion($row['article_title'], PHPWCMS_CHARSET, 'UTF-8');
        $data[] = array('article_title' => $title);
      }
    }
    break;
  //end

	case 'config_test_mail':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['wcs_user_admin'])) {
			headerRedirect('', 403);
			die();
		}
		if (!isset($_POST['email']) || !is_string($_POST['email'])) {
			$data = array('status' => 'invalid');
			break;
		}
		$test_recipient = clean_slweg($_POST['email']);
		if (!is_valid_email($test_recipient)) {
			$data = array('status' => 'invalid');
			break;
		}
		load_backend_lang(true);
		$test_now = time();
		if (!empty($_SESSION['config_test_mail_last']) && $test_now - (int)$_SESSION['config_test_mail_last'] < 10) {
			$data = array('status' => 'wait', 'message' => $BL['be_config_testmail_wait'] ?? 'Please wait a moment before sending another test email.');
			break;
		}
		$_SESSION['config_test_mail_last'] = $test_now;
		$test_mail = sendEmail(array(
			'recipient' => $test_recipient,
			'subject' => '[TEST] ' . ($BL['be_admin_mail_test_title'] ?? 'Send Test Email'),
			'isHTML' => false,
			'text' => ($BL['be_config_testmail_hint'] ?? 'Uses the saved conf.inc.php mail settings.')
				. "\n\n" . date('Y-m-d H:i:s') . "\n" . PHPWCMS_URL,
			'from' => !empty($GLOBALS['phpwcms']['admin_email']) ? $GLOBALS['phpwcms']['admin_email'] : ($GLOBALS['phpwcms']['SMTP_FROM_EMAIL'] ?? ''),
			'fromName' => get_brand_name(),
		));
		if (empty($test_mail[0])) {
			$data = array('status' => 'error', 'error' => (string)$test_mail[1]);
		} else {
			$data = array('status' => 'ok');
		}
		break;

	case 'set_theme':
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			headerRedirect('', 405);
			die();
		}
		$theme = in_array($value, array('light', 'dark', 'auto'), true) ? $value : 'auto';
		$_SESSION['wcs_user_theme'] = $theme;
		set_theme_cookie($theme);
		if (!empty($_SESSION['wcs_user_id'])) {
			$user_data = _dbGet('user', 'usr_vars', 'usr_id=' . intval($_SESSION['wcs_user_id']) . ' LIMIT 1');
			if (!empty($user_data[0])) {
				$uv = @unserialize($user_data[0]['usr_vars'], array('allowed_classes' => false));
				if (!is_array($uv)) {
					$uv = array();
				}
				$uv['theme'] = $theme;
				_dbUpdate('user', array('usr_vars' => serialize($uv)), 'WHERE usr_id=' . intval($_SESSION['wcs_user_id']));
			}
		}
		$data = array('status' => 'ok', 'theme' => $theme);
		break;
}

if($method === 'json') {

    header('Content-type: application/json');
    echo json_encode($data);

}
