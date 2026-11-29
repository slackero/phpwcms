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

// Content Type File List
$content["file_descr"]		= $row["acontent_text"];
$content["file_list"]		= explode(":", (string)$row["acontent_files"]);
$content["file_template"]	= $row["acontent_template"];
// A payload written by another content part is not serialized here; the
// suppressed warning is expected and the value falls back to an empty array.
$content['file']			= empty($row["acontent_form"]) ? array() : @unserialize($row["acontent_form"], ['allowed_classes' => false]);
if(!is_array($content['file'])) {
	$content['file'] = array();
}
$content["html"]			= $row["acontent_html"];
