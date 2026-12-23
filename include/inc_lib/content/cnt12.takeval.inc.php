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

// Content Type Newsletter Subscription
$content["newsletter"] = unserialize($row["acontent_newsletter"], ['allowed_classes' => false]);

if(empty($content["newsletter"]["recaptcha_config"])) {

    $content["newsletter"]["recaptcha_config"] = '';

} elseif(is_array($content["newsletter"]["recaptcha_config"])) {

    $recaptcha_config = '';

    foreach($content["newsletter"]["recaptcha_config"] as $key => $value) {
        $recaptcha_config .= trim($key . ' = ' . $value) . LF;
    }

    $content["newsletter"]["recaptcha_config"] = trim($recaptcha_config);

} else {

    $content["newsletter"]["recaptcha_config"] = trim((string) $content["newsletter"]["recaptcha_config"]);

}
