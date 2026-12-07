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
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}

header('Access-Control-Allow-Origin: ' . PHPWCMS_BASEURL);
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE');

// Cookie settings
if (!empty($phpwcms['SESSION_START'])) {
    _initSession();
}

/**
 * Set session var.
 *
 * @access public
 * @param string $key
 * @param mixed $data
 * @return null|true
 */
function set_session_var($key, $data) {

	if(isset($_SESSION) && is_string($key)) {

		$_SESSION[$key] = $data;

		return true;

	}

	return null;
}

/**
 * Get value of a session var.
 * Returns $fallback if session is not set.
 *
 * @access public
 * @param string $key
 * @param mixed $fallback (default: null)
 * @return mixed
 */
function get_session_var($key, $fallback=null) {

	if(isset($_SESSION[$key])) {

		return $_SESSION[$key];

	}

	return $fallback;
}

/**
 * Unset session var.
 *
 * @access public
 * @param string $key
 * @return null
 */
function unset_session_var($key) {

	if(isset($_SESSION[$key])) {

		$_SESSION[$key] = '';
		unset($_SESSION[$key]);

	}

	return null;
}

/**
 * Generates a unique token name.
 *
 * @access public
 * @param string $prefix (default: 'csrf')
 * @return string
 */
function generate_token_name($prefix='csrf') {

	return $prefix . '_' . bin2hex(random_bytes(16));

}

/**
 * Generate a more short token with shorter value
 */
/**
 * Generates a token with md5 based unique value.
 * The token is registered as session var too.
 * Generates a shorter token as recommend with GET parameters.
 *
 * @access public
 * @param string $get_token_name (default: 'csrftoken')
 * @return string
 */
function generate_get_token($get_token_name='csrftoken') {

	$token_name = '_gettoken_'.$get_token_name;
	$token_value = bin2hex(random_bytes(32));

	set_session_var($token_name, $token_value);

	return $token_value;

}

/**
 * Get the token value.
 * Returns empty string if token is not registered in the session.
 *
 * @access public
 * @param string $get_token_name (default: 'csrftoken')
 * @return mixed
 */
function get_token_get_value($get_token_name='csrftoken') {

	$token_name = '_gettoken_'.$get_token_name;
	return get_session_var($token_name, '');

}

/**
 * Get the token and token value formatted as GET parameter 'name=value'.
 * Value part is empty string if token is not registered in the session 'name='.
 *
 * @access public
 * @param string $get_token_name (default: 'csrftoken')
 * @return string
 */
function get_token_get_string($get_token_name='csrftoken') {

	return $get_token_name.'='.get_token_get_value($get_token_name);

}

/**
 * Get the token and token value as array.
 * Value part is empty string if token is not registered in the session 'name='.
 *
 * @access public
 * @param string $get_token_name (default: 'csrftoken')
 * @return array
 */
function get_token_get_array($get_token_name='csrftoken') {

	return array(
		'name' => $get_token_name,
		'value' => get_token_get_value($get_token_name)
	);

}

/**
 * Generate a complex unique token and token value and store it in a session value.
 *
 * @access public
 * @param string $unique_name
 * @return string
 */
function generate_session_token($unique_name) {

	$token = bin2hex(random_bytes(32));

	set_session_var($unique_name, $token);
	set_cached_token($unique_name);

	return $token;

}

/**
 * Store a session key to the unique token cache.
 *
 * @access public
 * @param string $unique_name
 * @return void
 */
function set_cached_token($unique_name) {

	if(!isset($_SESSION['cached_unique_tokens'])) {
		$_SESSION['cached_unique_tokens'] = array();
	}

	$_SESSION['cached_unique_tokens'][$unique_name] = time();

}

/**
 * Unset in unique token cache.
 *
 * @access public
 * @param string $unique_name
 * @return void
 */
function unset_cached_token($unique_name) {

	unset($_SESSION['cached_unique_tokens'][$unique_name]);

}

/**
 * Validate the token.
 *
 * @access public
 * @param string $unique_name
 * @param string $token_value
 * @return bool
 */
function validate_session_token($unique_name, $token_value) {

	$token = get_session_var($unique_name);

	if(empty($token)) {
		return false;
	}

	if($unique_name !== 'csrf_form_token') {
		unset_session_var($unique_name);
		unset_cached_token($unique_name);
	}

	return is_string($token) && is_string($token_value) && hash_equals($token, $token_value);

}

/**
 * Return a unique ID from integer or reverse it.
 * rand_uniqid(9007199254740989) = 'PpQXn7COf'
 * rand_uniqid('PpQXn7COf', true) = '9007199254740989'
 *
 * @access public
 * @author Enrico Pallazzo
 * @link http://php.net/manual/de/function.uniqid.php#96898
 * @param mixed $in
 * @param bool $to_num (default: false)
 * @param bool $pad_up (default: false)
 * @param mixed $passkey (default: null)
 * @return string
 */
function rand_uniqid($in, $to_num=false, $pad_up=false, $passkey=null) {

	$index = 'abcdefghijklmnopqrstuvwxyz0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

	if($passkey !== null) {

		// Although this function's purpose is to just make the
		// ID short - and not so much secure,
		// you can optionally supply a password to make it harder
		// to calculate the corresponding numeric ID

		$i = array();
		$p = array();

		for($n = 0; $n < strlen($index); $n++) {
			$i[] = substr($index, $n, 1);
		}

		$passhash = hash('sha256', $passkey);
		$passhash = (strlen($passhash) < strlen($index)) ? hash('sha512', $passkey) : $passhash;

		for($n=0; $n < strlen($index); $n++) {
			$p[] = substr($passhash, $n, 1);
		}

		array_multisort($p, SORT_DESC, $i);
		$index = implode($i);
	}

	$base = strlen($index);

	if($to_num) {

		// Digital number <<-- alphabet letter code
		$in	 = strrev($in);
		$out = 0;
		$len = strlen($in) - 1;
		for($t = 0; $t <= $len; $t++) {
			$bcpow = bcpow($base, $len - $t);
			$out   = $out + strpos($index, substr($in, $t, 1)) * $bcpow;
		}

		if(is_numeric($pad_up)) {
			$pad_up--;
			if($pad_up > 0) {
				$out -= pow($base, $pad_up);
			}
		}
		$out = sprintf('%F', $out);
		$out = substr($out, 0, strpos($out, '.'));

	} else {

		// Digital number -->> alphabet letter code
		if(is_numeric($pad_up)) {
			$pad_up--;
			if($pad_up > 0) {
				$in += pow($base, $pad_up);
			}
		}

		$out = '';
		for ($t = floor(log($in, $base)); $t >= 0; $t--) {
			$bcp = bcpow($base, $t);
			$a	 = floor($in / $bcp) % $base;
			$out = $out . substr($index, $a, 1);
			$in	 = $in - ($a * $bcp);
		}
		$out = strrev($out); // reverse
	}

	return $out;
}

/**
 * Search forms and add (CSRF) tokens.
 *
 * @access public
 * @param string $html
 * @return string
 */
function tokenize_forms($html) {

    return preg_replace_callback('/<form(.*?)>/s', 'get_tokenized_form', $html);

}

/**
 * Callback function to add the CSRF token input fields to a form.
 * Forms with attribute 'data-csrf="off"' are ignored.
 *
 * @access public
 * @param array $match
 * @param string $token_prefix (default: 'csrf_')
 * @return string
 */
function get_tokenized_form($match, $token_prefix='csrf_') {

	$form = $match[0];

	if(!str_contains($match[1], 'data-csrf="off"')) {

		$token_name = 'csrf_form_token';
		$token_value = get_session_var($token_name);
		if(empty($token_value)) {
			$token_value = generate_session_token($token_name);
		}

		$form .= '<input type="hidden" name="'.$token_prefix.'token_name" value="'.$token_name.'" />';
		$form .= '<input type="hidden" name="'.$token_prefix.'token_value" value="'.$token_value.'" />';

	}

	return $form;
}

/**
 * Add csrftoken GET parameter to backend links.
 *
 * @access public
 * @param string $html
 * @return string
 */
function tokenize_urls($html) {

	$get_token = get_token_get_string();

	if($get_token) {

		$search = array(
			'phpwcms.php?',
			'/act_structure.php?',
			'/act_articlecontent.php?',
			'/act_file.php?',
			'/act_download.php?',
			'/act_filecat.php?',
			'/act_usergroup.php?',
			'/act_user.php?',
			'/act_frontendsetup.php?',
			'/act_message.php?',
			'/act_cache.php?',
			'phpwcms.php"',
			'filebrowser.php?opt',
			$get_token.'&amp;'.$get_token
		);

		$replace = array(
			'phpwcms.php?'.$get_token.'&amp;',
			'/act_structure.php?'.$get_token.'&amp;',
			'/act_articlecontent.php?'.$get_token.'&amp;',
			'/act_file.php?'.$get_token.'&amp;',
			'/act_download.php?'.$get_token.'&amp;',
			'/act_filecat.php?'.$get_token.'&amp;',
			'/act_usergroup.php?'.$get_token.'&amp;',
			'/act_user.php?'.$get_token.'&amp;',
			'/act_frontendsetup.php?'.$get_token.'&amp;',
			'/act_message.php?'.$get_token.'&amp;',
			'/act_cache.php?'.$get_token.'&amp;',
			'phpwcms.php?'.$get_token.'"',
			'filebrowser.php?'.$get_token.'&opt',
			$get_token
		);

		$html = str_replace($search, $replace, $html);
	}

	return $html;
}

/**
 * Validate CSRF tokens, POST and GET.
 * User will get logged out in case error reporting does not stop script.
 *
 * @access public
 * @param string $token_prefix (default: 'csrf_')
 * @return void
 */
function validate_csrf_tokens($token_prefix='csrf_') {

	$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

	if($method === 'POST') {

		if(empty($_POST[$token_prefix.'token_name']) || empty($_POST[$token_prefix.'token_value'])) {
			handle_csrf_error('csrf-post-invalid');
		}

		// only known CSRF token names may be looked up in the session —
		// never trust the posted name as an arbitrary session key
		$posted_token_name = (string)$_POST[$token_prefix.'token_name'];
		if($posted_token_name !== 'csrf_form_token' && !preg_match('/^csrf_[a-f0-9]{32}$/', $posted_token_name)) {
			handle_csrf_error('csrf-post-invalid');
		}

		if(!validate_session_token($posted_token_name, (string)$_POST[$token_prefix.'token_value'])) {
			handle_csrf_error('csrf-post-failed');
		}

	} elseif($method === 'GET') {

		validate_csrf_get_token();

	} else {

		handle_csrf_error('csrf-method-invalid');

	}

	// Purge cached tokens
	if($cached_tokens = get_session_var('cached_unique_tokens')) {

		$now = time();
		$timespan = 60 * 15; // 15 Minutes

		foreach($cached_tokens as $unique_name => $time) {

			if($time < ($now - $timespan)) {
				unset_session_var($unique_name);
				unset_cached_token($unique_name);
			}

		}

	}

}

/**
 * Validate CSRF token, GET only.
 * User will get logged out in case $logout=true and error reporting does not stop script.
 *
 * @access public
 * @param string $token_name (default: 'csrftoken')
 * @param bool $logout (default: true)
 * @return bool
 */
function validate_csrf_get_token($token_name='csrftoken', $logout=true) {

	$expected = get_token_get_value($token_name);
	$provided = isset($_GET[$token_name]) && is_string($_GET[$token_name]) ? $_GET[$token_name] : '';

	if($provided === '' || !is_string($expected) || $expected === '') {
		if($logout) {
			handle_csrf_error('csrf-get-invalid');
		}
		return false;
	}

	if(!hash_equals($expected, $provided)) {
		if($logout) {
			handle_csrf_error('csrf-get-failed');
		}
		return false;
	}

	return true;

}

/**
 * Renders security validation fail or logs out user based on PHPWCMS backend templating.
 *
 * @access public
 * @param string $reason
 */
function handle_csrf_error($reason) {
	logout_user($reason, 'danger');
}
