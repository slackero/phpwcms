<?php
/**
 * phpwcms content management system
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 * @link http://www.phpwcms.org
 *
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
	die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

// Content Type Form Email
$content["form"]			= explode("#:#", (string)$row["acontent_form"]);
$content["form"]			= array_pad($content["form"], 5, '');
$content["mailform"]		= base64_decode($content["form"][0]);
$content["mailsubject"]		= $content["form"][1];
$content["mailrecipient"]	= $content["form"][2];
$content["mailbutton"]		= $content["form"][3];
$content["mailhtml"]		= intval($content["form"][4]);
