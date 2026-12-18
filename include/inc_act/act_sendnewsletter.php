<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

$phpwcms = array('SESSION_START' => true);

require_once '../config/conf.inc.php';
require_once '../inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
checkLogin();
validate_csrf_tokens();
require_once PHPWCMS_ROOT.'/include/inc_lang/backend/en/lang.inc.php';

//use custom lang if available -> was set in login.php
if(!empty($_SESSION["wcs_user_lang_custom"]) && ($temp_lang = substr($_SESSION["wcs_user_lang"],0,2)) && is_file(PHPWCMS_ROOT.'/include/inc_lang/backend/'.$temp_lang.'/lang.inc.php')) {
    include PHPWCMS_ROOT.'/include/inc_lang/backend/'.$temp_lang.'/lang.inc.php';
}

?><!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <title>phpwcms: Send Newsletter</title>
    <meta http-equiv="Content-Type" content="text/html; charset=<?php echo PHPWCMS_CHARSET ?>" />
    <style type="text/css">
    body {
        font-family: Verdana, Arial, Helvetica, sans-serif;
        font-size: 11px;
        background-color: #F1F3F5;
        margin: 0;
        padding: 8px;
        color: #000000;
    }
    a {
        text-decoration: none;
        color: #CC3300;
    }
    a:hover {
        text-decoration: underline;
        color: #CC3300;
    }
    </style>
</head>
<body>
<?php

$newsletter_id  = empty($_GET['newsletter_id']) ? 0 : intval($_GET['newsletter_id']);

if($newsletter_id) {
    // read the given subscription datas from db
    $sql  = "SELECT *FROM ".DB_PREPEND."newsletter WHERE newsletter_id=".$newsletter_id." LIMIT 1";
    $newsletter = _dbQuery($sql);
    if(isset($newsletter[0]['newsletter_vars'])) {
        $newsletter[0]['newsletter_vars'] = unserialize($newsletter[0]['newsletter_vars'], ['allowed_classes' => false]);
        $newsletter = $newsletter[0];
    } else {
        $newsletter = false;
    }
} else {
    $newsletter = false;
}

if(!$newsletter) {

    echo 'No valid newsletter ID given.';

} elseif(has_admin_permission('nl') || has_admin_permission('adm')) {

    $is_test    = false;
    $recipient  = array();
    $loop       = isset($_GET['loop']) ? intval($_GET['loop']) : 0;
    if(!$loop && @ini_get('safe_mode') == '1') {
        $loop = 25;
    }
    $pause      = isset($_GET['pause']) ? intval($_GET['pause']) : 1;

    // serialize send requests for this newsletter; the advisory lock is
    // released when the connection closes or explicitly at the end
    $newsletter_lock = 'phpwcms_nl_send_'.$newsletter_id;
    $lock_row = _dbQuery('SELECT GET_LOCK('._dbEscape($newsletter_lock).', 0) AS send_lock', 'ROW');
    if($lock_row === false) {
        echo '<p><strong>'.$BL['be_msg_err'].'</strong></p>';
        echo '</body></html>';
        exit();
    }
    if(empty($lock_row[0][0] ?? null)) {
        echo '<p><strong>'.$BL['be_newsletter_sendbusy'].'</strong></p>';
        echo '</body></html>';
        exit();
    }

    //check if a test email should be send
    if(!empty($_GET['send_testemail'])) {

        $is_test = true;

        $test_email_error = array();
        $test_email = clean_slweg($_GET['send_testemail']);
        $test_email = str_replace(array(' ', ','), ';', $test_email);
        $test_email = convertStringToArray($test_email, ';');

        foreach($test_email as $test_email_value) {
            if(is_valid_email($test_email_value)) {

                $recipient[] = array(
                    'address_name'  => 'Newsletter test recipient',
                    'address_email' => $test_email_value,
                    'address_key'   => '',
                    'queue_id'      => 0
                );

                echo '<p><strong>'.$BL['be_newsletter_testemail'].'</strong></p>';

            } else {
                $test_email_error[] = $test_email_value;
            }
        }

        if(count($test_email_error)) {
            echo str_replace(
                '###TEST###',
                '&nbsp;&#8226; '.implode('&nbsp;&#8226; ', array_map('html', $test_email_error)),
                $BL['be_newsletter_testerror']
            );
        }


    } elseif(isset($_GET['send_confirm']) && $_GET['send_confirm'] == 'confirmed') {

        // retrieve all recipients now

        // disable time limit
        if(!$loop) {
            set_time_limit(0);
        }

        // retrieve recipients for current loop
        $sql  = 'SELECT address_key, address_email, address_name, queue_id ';
        $sql .= 'FROM '.DB_PREPEND.'address ';
        $sql .= 'LEFT JOIN '.DB_PREPEND.'newsletterqueue ';
        $sql .= 'ON '.DB_PREPEND.'address.address_id = '.DB_PREPEND.'newsletterqueue.queue_rid ';
        $sql .= 'WHERE '.DB_PREPEND.'newsletterqueue.queue_status=0 AND ';
        $sql .= DB_PREPEND.'newsletterqueue.queue_pid='.$newsletter["newsletter_id"];
        if($loop) {
            $sql .= ' LIMIT '.$loop;
        }
        $recipient = _dbQuery($sql);

    }

    // links mailed to subscribers must not follow a host forged through the request headers;
    // empty means no trustworthy URL is available and nothing gets sent
    $mail_site_url = phpwcms_mail_site_url();

    // a newsletter without a trustworthy base URL would mail every subscriber
    // a verification and delete link on an unverified host
    if($mail_site_url === '' && count($recipient)) {
        log_message('NEWSLETTER', 'Newsletter '.$newsletter["newsletter_id"].' not sent: site URL is not configured or not trusted');
        echo '<p><strong>'.$BL['be_newsletter_nourl'].'</strong></p>';
        $recipient = array();
    }

    if(count($recipient)) {

        echo '<p><strong>'.$BL['be_newsletter_to'].': </strong></p>';

        // check for newsletter template; the stored name must be a plain
        // directory below inc_newsletter, never a traversal path
        $newsletter_template = (string)($newsletter['newsletter_vars']['template'] ?? '');
        $newsletter_template_file = PHPWCMS_TEMPLATE.'inc_newsletter/'.$newsletter_template.'/newsletter.tmpl';
        $newsletter_template_valid = $newsletter_template !== ''
            && $newsletter_template !== '.'
            && $newsletter_template !== '..'
            && strpos($newsletter_template, "\0") === false
            && basename($newsletter_template) === $newsletter_template;
        if($newsletter_template_valid && is_file($newsletter_template_file)) {
            $template = file_get_contents($newsletter_template_file);
            if($template === false) {
                $template = '';
            }
            $template_html = trim(get_tmpl_section('HTML', $template));
            $template_text = trim(get_tmpl_section('TEXT', $template));
            if($template_html) {
                $newsletter['newsletter_vars']['html'] = str_replace('{CONTENT}', $newsletter['newsletter_vars']['html'], $template_html);
            }
            if($template_text) {
                $newsletter['newsletter_vars']['text'] = str_replace('{CONTENT}', $newsletter['newsletter_vars']['text'], $template_text);
            }
        }

        if(!empty($newsletter['newsletter_vars']['html'])) {
            $newsletter['newsletter_vars']['html'] = convert_rel2abs($newsletter['newsletter_vars']['html'], $mail_site_url);
        }

        $mail = new PhpwcmsMailer($phpwcms);
        $mail->setFrom($newsletter['newsletter_vars']['from_email'], $newsletter['newsletter_vars']['from_name']);
        $mail->addReplyTo($newsletter['newsletter_vars']['replyto']);
        $mail->Subject = $newsletter['newsletter_subject'];
        $mail->SMTPKeepAlive = true;

        $x = 0;
        $send_aborted = false;

        foreach($recipient as $value) {

            if($x > 0 && $x % 20 === 0) {
                $mail->smtpClose(); // Manually close the SMTP connection
                $mail->SMTPKeepAlive = true;
            }

            // update newsletter queue
            $sql  = 'UPDATE '.DB_PREPEND.'newsletterqueue SET ';
            $sql .= 'queue_changed=NOW(), ';
            try {
                $mail->addAddress($value['address_email'], $value['address_name']);

                if($newsletter['newsletter_vars']['html'] && $newsletter['newsletter_vars']['text']) {
                    //send both TEXT and HTML part
                    $mail->Body =    build_email_text($newsletter['newsletter_vars']['html'], $value, true);
                    $mail->AltBody = build_email_text($newsletter['newsletter_vars']['text'], $value);
                    $mail->isHTML();
                }

                if($newsletter['newsletter_vars']['html'] && !$newsletter['newsletter_vars']['text']) {
                    //send HTML part
                    $mailBody = build_email_text($newsletter['newsletter_vars']['html'], $value, true);
                    $mail->Body = $mailBody;
                    $mail->isHTML();
                    $altBody = new \Html2Text\Html2Text($mailBody);
                    $mail->AltBody = $altBody->getText();
                }

                if(!$newsletter['newsletter_vars']['html'] && $newsletter['newsletter_vars']['text']) {
                    //send TEXT part
                    $mail->Body = build_email_text($newsletter['newsletter_vars']['text'], $value);
                    $mail->isHTML(false);
                }

                $mailresult = $mail->send();
            } catch (\Throwable $e) {
                $mailresult = false;
                $mail->ErrorInfo = $e->getMessage();
            }
            if(!$mailresult) {
                // save error information
                $sql .= 'queue_status=2, ';
                $sql .= "queue_errormsg="._dbEscape($mail->ErrorInfo)." ";
            } else {
                // save success
                $sql .= 'queue_status=1 ';
            }
            $sql .= 'WHERE queue_id='.$value['queue_id'];
            $queue_updated = _dbQuery($sql, 'UPDATE');
            if($queue_updated === false) {
                log_message(
                    'NEWSLETTER',
                    'Queue update failed for newsletter '.$newsletter["newsletter_id"].' queue '.$value['queue_id']
                );
                $send_aborted = true;
            }

            if($mailresult == false) {
                echo '<p style="color:#CC3300">'.html($value['address_email']).' ('.html($mail->ErrorInfo).')</p>';
            } elseif(!$send_aborted) {
                echo '. ';
            }
            flush();

            $mail->clearAddresses();
            $x++;

            if($send_aborted) {
                echo '<p><strong>'.$BL['be_msg_err'].'</strong></p>';
                break;
            }

            if(!$is_test && $loop && $loop == $x) {
                $mail->smtpClose();
                updateSentDate($newsletter["newsletter_id"]);
                _dbQuery('SELECT RELEASE_LOCK('._dbEscape($newsletter_lock).')', 'ROW');
                echo '<script type="text/javascript">'.LF.SCRIPT_CDATA_START.LF;
                echo 'function loopIt() { self.location.href="act_sendnewsletter.php?';
                echo 'newsletter_id='.$newsletter["newsletter_id"].'&'.get_token_get_string().'&';
                echo 'send_confirm=confirmed&loop='.$loop.'&pause='.$pause.'"; }'.LF;
                echo 'window.setTimeout("loopIt()", '. ($pause * 1000) .')'.LF;
                echo LF.SCRIPT_CDATA_END.LF.'</script></body></html>';

                flush();
                exit();
            }

        }

        $mail->smtpClose();
        if(!$send_aborted) {
            if(!$is_test) {
                updateSentDate($newsletter["newsletter_id"]);
            }
            echo '<br /><br />';
            echo $BL['be_newsletter_ready'];
        }
        _dbQuery('SELECT RELEASE_LOCK('._dbEscape($newsletter_lock).')', 'ROW');

    }

} else {
    echo 'no permission';
}

function build_email_text($text, $value, $isHtml = false) {

    //build right message part
    $refkey = rawurlencode($value['address_key']);

    // subscriber supplied values must not inject markup into the HTML body
    $recipientName  = $isHtml ? html($value['address_name']) : $value['address_name'];
    $recipientEmail = $isHtml ? html($value['address_email']) : $value['address_email'];

    // mailed links must not follow a host forged through the request headers
    $site_url = phpwcms_mail_site_url();

    $text = str_replace('###RECIPIENT_NAME###', $recipientName, $text);
    $text = str_replace('###RECIPIENT_EMAIL###', $recipientEmail, $text);
    $text = str_replace('###SITE_URL###', $site_url, $text);
    $text = str_replace('###VERIFY_LINK###', $site_url.'verify.php?s='.$refkey, $text);
    $text = str_replace('###DELETE_LINK###', $site_url.'verify.php?u='.$refkey, $text);
	//tag for opener, add absolute url
	$text = str_replace(
        '###OPENER###',
        $isHtml ? '<img src="'.$site_url.'verify.php?o='.intval($value['queue_id']).'" alt="" />' : '',
        $text
    );
	$text = str_replace('href="download.php', 'href="'.$site_url.'download.php', $text);
	$text = str_replace('src="img/cmsimage.php', 'src="'.$site_url.'img/cmsimage.php', $text);
	$text = str_replace('href="http://download.php', 'href="'.$site_url.'download.php', $text);
	$text = str_replace('src="http://img/cmsimage.php', 'src="'.$site_url.'img/cmsimage.php', $text);
	// end
    return $text;
}

function updateSentDate($id=0) {

    $sql  = "UPDATE ".DB_PREPEND."newsletter SET ";
    $sql .= "newsletter_lastsending=NOW(), ";
    $sql .= "newsletter_changed=newsletter_changed ";
    $sql .= "WHERE newsletter_id=".$id." LIMIT 1";
    _dbQuery($sql, 'UPDATE');

}

?>
</body>
</html>
