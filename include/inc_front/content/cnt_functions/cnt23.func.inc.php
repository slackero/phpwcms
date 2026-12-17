<?php

/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// necessary form functions

// Get Field specific class enhanced by error class
function getFieldErrorClass($field_class, $error_class) {
	return trim($field_class.' '.$error_class);
}

/**
 * Markup for checkbox/radio fields.
 *
 * Override per template in $template_default['settings']['form_field_markup']
 * using 'checkbox', 'radio' (plain markup) or 'checkbox_bs', 'radio_bs'
 * (M/R B3/B4/B5 Bootstrap markup). Keys: wrapper, wrapper_inline, input,
 * input_attributes, label, label_inline, label_attributes. Classes are
 * escaped; *_attributes are inserted verbatim and must come from template
 * configuration only. Example switch:
 * 'checkbox_bs' => array('wrapper' => 'form-check form-switch',
 * 'input_attributes' => 'role="switch"')
 */
function get_form_choice_markup($type = 'checkbox', $bootstrap = 0) {
	$type = $type === 'radio' ? 'radio' : 'checkbox';
	$defaults = $bootstrap ? array(
		'wrapper'          => 'form-check',
		'wrapper_inline'   => 'form-check-inline',
		'input'            => 'form-check-input',
		'input_attributes' => '',
		'label'            => 'form-check-label',
		'label_inline'     => '',
		'label_attributes' => '',
	) : array(
		'wrapper'          => $type === 'radio' ? 'form-radiobutton' : 'form-checkbox',
		'wrapper_inline'   => '',
		'input'            => '',
		'input_attributes' => '',
		'label'            => '',
		'label_inline'     => $type === 'radio' ? 'radio-inline' : 'checkbox-inline',
		'label_attributes' => '',
	);
	$config = $GLOBALS['template_default']['settings']['form_field_markup'] ?? array();
	$config = $config[$type . ($bootstrap ? '_bs' : '')] ?? array();
	if (!is_array($config)) {
		return $defaults;
	}

	$markup = $defaults;
	foreach (array_keys($defaults) as $key) {
		if (isset($config[$key]) && is_scalar($config[$key])) {
			$markup[$key] = trim((string) $config[$key]);
		}
	}

	return $markup;
}

// Input attributes for a checkbox/radio field; keeps the trailing space
function get_form_choice_input_markup($markup) {
	$out = '';
	if (!empty($markup['input'])) {
		$out .= ' class="' . html($markup['input']) . '" ';
	}
	if (!empty($markup['input_attributes'])) {
		$out .= $markup['input_attributes'] . ' ';
	}

	return $out;
}

/**
 * Default class and attributes for a form element by type.
 * Override in $template_default['settings']['form_field_markup'][<type>]
 * with 'class' and 'attributes', e.g.:
 * 'submit' => array('class' => 'btn btn-primary', 'attributes' => 'data-x="1"')
 *
 * 'attributes' is inserted verbatim so quoting works; it must come from
 * template configuration only, never from request or database input.
 */
function get_form_element_markup($type = 'input') {
	$defaults = array(
		'input'    => '',
		'textarea' => '',
		'select'   => 'form-control form-select',
		'list'     => 'form-select',
		'upload'   => '',
		'submit'   => '',
		'reset'    => '',
	);
	$config = $GLOBALS['template_default']['settings']['form_field_markup'][$type] ?? array();
	$config = is_array($config) ? $config : array();

	return array(
		'class'      => array_key_exists('class', $config)
			? trim(is_scalar($config['class']) ? (string) $config['class'] : '')
			: ($defaults[$type] ?? ''),
		'attributes' => isset($config['attributes']) && is_scalar($config['attributes'])
			? trim((string) $config['attributes'])
			: '',
	);
}

// class of a form element; the field class wins over the configured default
function get_form_element_class($type = 'input', $field_class = '') {
	$class = trim((string) $field_class);
	if ($class === '') {
		$markup = get_form_element_markup($type);
		$class  = $markup['class'];
	}

	return $class;
}

// class attribute of a form element; the field class wins over the configured default
function get_form_element_class_attr($type = 'input', $field_class = '') {
	$class = get_form_element_class($type, $field_class);

	return $class !== '' ? ' class="' . html($class) . '"' : '';
}

// extra attributes of a form element
function get_form_element_attributes($type = 'input') {
	$markup = get_form_element_markup($type);

	return $markup['attributes'] !== '' ? ' ' . $markup['attributes'] : '';
}

// Label attributes for a checkbox/radio field
function get_form_choice_label_markup($markup, $inline = false) {
	$class = $inline ? ($markup['label_inline'] ?? '') : ($markup['label'] ?? '');
	$out   = $class !== '' ? ' class="' . html($class) . '"' : '';
	if (!empty($markup['label_attributes'])) {
		$out .= ' ' . $markup['label_attributes'];
	}

	return $out;
}


function block_comment_spam($POST_val, $field_names=NULL) {

	global $cnt_form;

	if(is_array($field_names)) {
		$spam_identified = false;
		foreach($field_names as $field_name) {
			if(!$spam_identified && !empty($POST_val[$field_name]) && empty($GLOBALS['POST_ERR'][$field_name])) {
				// check against Spam BB Code
				if(preg_match('/\[link=|\[url=|SEO /i', $POST_val[$field_name]) || count(explode('http:/', strtolower($POST_val[$field_name]))) > 2 || linksleeve_comment_check($POST_val[$field_name]) == 'SPAM') {
					// spam trying
					$GLOBALS['POST_ERR'][$field_name] = empty($cnt_form["fields"][$field_name]['error']) ? '@@Content looks like Spam.@@' : $cnt_form["fields"][$field_name]['error'];
					// we need to block only once
					$spam_identified = true;
				}
			}
		}
	}
}

function linksleeve_comment_check($content) {

	$data	= 'content='.$content;
	$buf	= '';

	$fp		 = fsockopen("www.linksleeve.org", 80, $errno, $errstr, 30);

	if(!$fp) {
		return NULL;
	}

	$header  = "POST /pslv.php HTTP/1.0\r\n";
	$header .= "Host: www.linksleeve.org\r\n";
	$header .= "Content-type: application/x-www-form-urlencoded\r\n";
	$header .= "Content-length: " . strlen($data) . "\r\n";
	$header .= "User-agent: Mozilla/4.0 (compatible: MSIE 7.0; Windows NT 6.0)\r\n";
	$header .= "Connection: close\r\n\r\n";
	$header .= $data;

	fputs($fp, $header, strlen($header));

	while (!feof($fp)) {
		$buf .= fgets($fp, 128);
	}

	fclose($fp);

	return !stristr($buf,"-slv-1-/slv-") ? 'SPAM' : 'HAM';
}
