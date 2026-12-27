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


// Glossary module handle content part POST values

$content['glossary'] = array();
$content['glossary']['glossary_template']	= '';
$glossary_template = clean_slweg($_POST['glossary_template'] ?? '');
$glossary_template_dir = ($GLOBALS['phpwcms']['modules'][$content['module']]['path'] ?? '') . 'template/';
if ($glossary_template !== '' && (
    phpwcms_template_file_path($glossary_template_dir, $glossary_template) !== '' ||
    phpwcms_template_set_module_file($content['module'], $glossary_template, [$glossary_template_dir]) !== ''
)) {
	$content['glossary']['glossary_template'] = $glossary_template;
}
$content['glossary']['glossary_filter']		= clean_slweg($_POST['glossary_filter']);
$content['glossary']['glossary_maxwords']	= intval($_POST['glossary_maxwords']);
if(empty($content['glossary']['glossary_maxwords'])) {
	$content['glossary']['glossary_maxwords'] = '';
}

$content['glossary']['glossary_tag']		= strtolower(clean_slweg($_POST['glossary_tag']));
$content['glossary']['glossary_noentry']	= slweg($_POST['glossary_noentry']);
