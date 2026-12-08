<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

$phpwcms = ['SESSION_START' => true];
$PHPWCMS_ROOT = dirname(__FILE__, 3);
require_once $PHPWCMS_ROOT . '/include/config/conf.inc.php';
require_once $PHPWCMS_ROOT . '/include/inc_lib/default.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT . '/include/inc_lib/general.inc.php';

$user_lang = !empty($_SESSION['wcs_user_lang']) ? strtolower(substr($_SESSION['wcs_user_lang'], 0, 2)) : 'en';
require_once PHPWCMS_ROOT . '/include/inc_lang/backend/en/lang.inc.php';
$cust_lang = PHPWCMS_ROOT . '/include/inc_lang/backend/' . $user_lang . '/lang.inc.php';
if (is_file($cust_lang)) {
    include $cust_lang;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

/**
 * Send a JSON response and stop.
 *
 * @param int    $status  HTTP status code
 * @param string $message User-facing message
 *
 * @return void
 */
function formresults_response($status, $message)
{
    http_response_code($status);
    echo json_encode(['message' => decode_entities($message)], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    formresults_response(405, $BL['be_cnt_form_delete_results_method']);
}
if (!checkLogin('CHECK') || empty($_SESSION['wcs_user_id'])) {
    formresults_response(401, $BL['be_cnt_form_delete_results_failed']);
}
// Validate the posted CSRF token explicitly: an empty POST must never fall
// back to the GET token check.
$token_name  = $_POST['csrf_token_name'] ?? '';
$token_value = $_POST['csrf_token_value'] ?? '';
if (
    !is_string($token_name)
    || !is_string($token_value)
    || ($token_name !== 'csrf_form_token' && !preg_match('/^csrf_[a-f0-9]{32}$/', $token_name))
    || !validate_session_token($token_name, $token_value)
) {
    formresults_response(403, $BL['be_cnt_form_delete_results_failed']);
}
// Only administrators may delete stored form results.
if (empty($_SESSION['wcs_user_admin'])) {
    formresults_response(403, $BL['be_cnt_form_delete_results_denied']);
}

$fid = isset($_POST['fid']) && is_string($_POST['fid'])
    ? filter_var($_POST['fid'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if (!$fid || ($_POST['confirm'] ?? '') !== 'delete-form-results') {
    formresults_response(400, $BL['be_cnt_form_delete_results_failed']);
}
// Cooldown against repeated bulk deletes (double submit, scripted loops).
if (phpwcms_password_reset_rate_limited('be_formresults_delete:' . (int) $_SESSION['wcs_user_id'] . ':' . $fid, 10)) {
    formresults_response(429, $BL['be_cnt_form_delete_results_failed']);
}

// The id must belong to an existing, non-trashed form content part.
$form = _dbGet(
    'articlecontent',
    'acontent_id',
    'acontent_id=' . $fid . ' AND acontent_type=23 AND acontent_trash=0'
);
if (empty($form[0]['acontent_id'])) {
    formresults_response(403, $BL['be_cnt_form_delete_results_failed']);
}

// Repeat the form scope inside the DELETE so the statement stays atomic.
$sql = 'DELETE FROM ' . DB_PREPEND . 'formresult WHERE formresult_pid=' . $fid;
$sql .= ' AND EXISTS (SELECT 1 FROM ' . DB_PREPEND . 'articlecontent';
$sql .= ' WHERE acontent_id=' . $fid . ' AND acontent_type=23 AND acontent_trash=0)';
$result = _dbQuery($sql, 'DELETE');
if (!is_array($result) || !isset($result['AFFECTED_ROWS'])) {
    formresults_response(500, $BL['be_cnt_form_delete_results_failed']);
}

formresults_response(200, sprintf($BL['be_cnt_form_delete_results_success'], (int) $result['AFFECTED_ROWS']));
