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
	die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------



// RSS feed
$rss_url_raw = clean_slweg($_POST["crss_url"]);
$content["rssfeed"]['rssurl'] 		= ($rss_url_raw !== '' && phpwcms_assert_safe_url($rss_url_raw, false) !== false) ? $rss_url_raw : '';
$content["rssfeed"]["template"]		= sanitize_template_name(clean_slweg($_POST["crss_template"]));
cnt_template_editor_save('rssfeed', 'crss_template');
$content["rssfeed"]["item"]			= (intval($_POST["crss_item"])) ? intval($_POST["crss_item"]) : '';
$content['rssfeed']["cut1st"]		= isset($_POST["crss_cut1st"]) ? 1 : 0;
$content['rssfeed']["cacheoff"]		= isset($_POST["crss_cacheoff"]) ? 1 : 0;
$content['rssfeed']["timeout"]		= strval(intval($_POST['crss_timeout']));

$content['rssfeed']["content_type"]	= '';

if( isset($_POST['crss_contenttype']) && in_array($_POST['crss_contenttype'], $phpwcms['charsets']) ) {
	$content['rssfeed']["content_type"]	= $_POST['crss_contenttype'];
}
