<?php

$phpwcms = array();
require_once '../include/config/conf.inc.php';
require_once '../include/inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_ext/SPAF_FormValidator.class.php';

$spaf_obj = new SPAF_FormValidator();

// custom settings for phpwcms
$spaf_obj->setLibDir(PHPWCMS_TEMPLATE.'inc_captcha/');
// private storage; the tag file must survive the r565 migration
if (function_exists('phpwcms_storage_ensure')) {
    phpwcms_storage_ensure(PHPWCMS_TEMP, 0700);
}
$spaf_obj->work_dir	= PHPWCMS_TEMP;
$spaf_obj->tag_ttl	= 5;
$spaf_char_num		= !isset($_GET['length']) || !is_scalar($_GET['length']) || $_GET['length'] === '' ? false : (int)$_GET['length'];

if($spaf_char_num !== false) {
	$spaf_obj->char_num	= max(1, min(15, $spaf_char_num));
}

$spaf_obj->streamImage();
