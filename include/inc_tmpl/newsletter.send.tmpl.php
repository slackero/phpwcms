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


$count_sent  = _dbQuery('SELECT COUNT(*) FROM '.DB_PREPEND.'newsletterqueue WHERE queue_status=1 AND queue_pid='.$newsletter['newsletter_id'], 'COUNT');
$count_queue = _dbQuery('SELECT COUNT(*) FROM '.DB_PREPEND.'newsletterqueue WHERE queue_status=0 AND queue_pid='.$newsletter['newsletter_id'], 'COUNT');

?>
<div class="card" id="messagesendcard" style="display:block;">
  <div class="card-header"><h2><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php echo $BL['be_newsletter_sendnow'] ?></h2></div>
  <div class="card-body">

    <div id="messagesend">
      <form action="include/inc_act/act_sendnewsletter.php" method="get" target="sendframe" id="sendnewsletter" data-csrf="off" onsubmit="return this.phpwcmsNewsletterSubmit ? this.phpwcmsNewsletterSubmit() : true;">
        <input type="hidden" name="csrftoken" value="<?php echo get_token_get_value('csrftoken'); ?>" />
        <input type="hidden" name="newsletter_id" value="<?php echo intval($newsletter['newsletter_id']) ?>" />

        <div class="form-group row g-2 align-items-center">
            <label for="newsletter_subject" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_msg_subject'] ?></label>
            <div class="col-sm-10">
              <input type="text" class="form-control form-control-sm fw-bold bg-body-secondary" id="newsletter_subject" value="<?php echo html($newsletter["newsletter_subject"]) ?>" readonly />
            </div>
        </div>

        <div class="form-group row g-2 align-items-center">
            <label for="send_testemail" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_newsletter_testemail'] ?></label>
            <div class="col-sm-10">
              <input type="text" class="form-control form-control-sm" name="send_testemail" id="send_testemail" value="" maxlength="250" />
            </div>
        </div>

        <div class="form-group row g-2 align-items-center">
            <label for="loop" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_recipient'] ?></label>
            <div class="col">
              <select name="loop" id="loop" class="form-select">
              <?php
              //ini_get('max_execution_time');

              // check against safe_mode -> when safe_mode = On
              // set_time_limit while sending newsletters is not possible
              // and it's recommend to send mails in looped mode
              $max_safe_mode = intval(@ini_get('safe_mode'));
              $max_per_loop  = $max_safe_mode && @ini_get('max_execution_time') ? intval(@ini_get('max_execution_time')) : 0;
              $max_start_at  = 0;
              $max_step      = 25;

              if($max_safe_mode) {
                $max_start_at = 5;
                $max_step   = 5;
                if(!$max_per_loop) {
                  $max_per_loop = 25;
                }
              } elseif(!$max_per_loop) {
                $max_per_loop = 500;
              }

              for($i = $max_start_at; $i <= $max_per_loop; $i+=$max_step) {
                echo '<option value="'.$i.'">';
                echo $i == 0 ? $BL['be_ftptakeover_all'] : $i;
                echo '</option>'.LF;
              }
              ?>

              </select>
            </div>
            <div class="col-auto text-muted"><small>/ <?php echo $BL['be_newsletter_loop'] ?></small><label for="pause" class="col-form-label ms-3"><?php echo $BL['be_newsletter_pause'] ?></label></div>
            <div class="col">
              <select name="pause" id="pause" class="form-select">
              <?php
              for($i = 1; $i < 10; $i++) {

                echo '      <option value="'.$i.'">'.$i.' '.$BL['be_cnt_guestbook_seconds'].'</option>'.LF;

              }
              echo '      <option value="0">0 '.$BL['be_cnt_guestbook_seconds'].'</option>'.LF;
              ?>
              </select>
            </div>
          </div>


        <div class="form-group row g-2 align-items-center">
            <div class="col-sm-2 col-form-label text-end"><?php echo $BL['be_confirm_sending'] ?></div>
            <div class="col-sm-10">
              <div class="alert alert-danger py-2 px-3 mb-2">
                <div class="form-check mb-0">
                  <input class="form-check-input" type="checkbox" name="send_confirm" id="send_confirm" value="confirmed">
                  <label class="form-check-label" for="send_confirm"><?php echo $BL['be_confirm_text'] ?></label>
                </div>
              </div>
            </div>
        </div>

        <div class="form-group row g-2">
          <div class="offset-sm-2 col-sm-10">
            <div class="alert alert-warning py-2 px-3 mb-0"><?php echo $BL['be_newsletter_attention1'] ?></div>
          </div>
        </div>

        <div class="form-group row mt-3 mb-0">
          <div class="offset-sm-2 col-sm-10">
            <button name="sendit" type="submit" class="btn btn-danger btn-sm fw-bold" value="1" data-hint="<?php echo html(decode_entities($BL['be_newsletter_sendhint'])) ?>"><i class="fa-solid fa-paper-plane me-1"></i> <?php echo $BL['be_newsletter_sendnlbutton'] ?></button>
            <a class="btn btn-danger btn-sm ms-3" href="phpwcms.php?do=messages&amp;p=3"><i class="fa-solid fa-times me-1"></i> <?php echo $BL['be_newsletter_button_cancel'] ?></a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="card" id="sendjobnow" style="display:none;">
  <div class="card-header"><h2><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?php echo $BL['be_newsletter_sendprocess'] ?></h2></div>
  <div class="card-body">
    <table class="table">
      <tr class="table-success">
        <td align="right"><?php echo $BL['be_msg_subject'] ?>:&nbsp;</td>
        <td><?php echo html($newsletter['newsletter_subject']); ?></td>
      </tr>
      <tr><td colspan="2" class="alert-warning"><?php echo $BL['be_newsletter_attention2'] ?></td></tr>
      <tr>
        <td class="bg-body-tertiary" colspan="2"><iframe name="sendframe" width="100%" height="300" scrolling="auto" frameborder="0" id="sendframe" title="<?php echo html($BL['be_newsletter_sendprocess']); ?>"></iframe></td>
      </tr>
      <tr class="bg-body-secondary">
        <td align="center" colspan="2">
          <a class="btn btn-danger btn-sm" href="phpwcms.php?do=messages&amp;p=3"><i class="fa-solid fa-times me-1"></i> <?php echo $BL['be_newsletter_button_cancel'] ?></a>
        </td>
      </tr>
    </table>
  </div>
</div>

<script type="text/javascript">
(function () {
    var form = document.getElementById("sendnewsletter");
    if (!form) {
        return;
    }
    var button = form.querySelector("button[name='sendit']");
    var confirmBox = document.getElementById("send_confirm");
    var testEmail = document.getElementById("send_testemail");
    if (!button || !confirmBox || !testEmail) {
        return;
    }
    var hintText = button.getAttribute("data-hint") || "";
    var emailValidator = document.createElement("input");
    emailValidator.type = "email";

    function hasValidTestEmail() {
        var addresses = testEmail.value.split(/[\s,;]+/).filter(Boolean);
        if (!addresses.length) {
            return false;
        }
        return addresses.every(function (address) {
            emailValidator.value = address;
            return emailValidator.checkValidity();
        });
    }

    function canSend() {
        return confirmBox.checked || hasValidTestEmail();
    }

    function updateSendButton() {
        button.disabled = !canSend();
        button.title = button.disabled ? hintText : "";
    }

    form.phpwcmsNewsletterSubmit = function () {
        if (!canSend()) {
            updateSendButton();
            return false;
        }
        button.disabled = true;
        hideLayer("messagesendcard");
        showLayer("sendjobnow");
        return true;
    };

    confirmBox.addEventListener("change", updateSendButton);
    testEmail.addEventListener("input", updateSendButton);
    testEmail.addEventListener("change", updateSendButton);

    updateSendButton();
}());
</script>
