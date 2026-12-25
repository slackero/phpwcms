<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 **/

// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}

require_once PHPWCMS_ROOT . '/include/inc_lib/config-compare.inc.php';

$cc_conf_file = PHPWCMS_ROOT . '/include/config/conf.inc.php';
$cc_dist_file = PHPWCMS_ROOT . '/include/config/dist.conf.inc.php';
$cc_message = '';
$cc_type = 'success';
$cc_conf = null;
$cc_dist = null;

try {
    if (!is_readable($cc_conf_file) || !is_readable($cc_dist_file)) {
        throw new RuntimeException($BL['be_config_unreadable'] ?? 'conf.inc.php or dist.conf.inc.php cannot be read.');
    }
    $cc_conf = (string)file_get_contents($cc_conf_file);
    $cc_dist = (string)file_get_contents($cc_dist_file);

    $cc_action = (string)($_POST['cc_action'] ?? '');
    $cc_submitted_license = '';
    if ($cc_action !== '') {
        $cc_hash = (string)($_POST['cc_hash'] ?? '');
        if (!hash_equals(sha1($cc_conf), $cc_hash)) {
            throw new RuntimeException($BL['be_config_stale'] ?? 'The file was changed in the meantime. Please check the comparison and submit again.');
        }

        $cc_new = $cc_conf;
        $cc_excluded = phpwcms_config_excluded_keys($cc_conf, $cc_dist, !empty($phpwcms['whitelabel']['is_active']));
        if ($cc_action === 'add') {
            $cc_new = phpwcms_config_add($cc_conf, $cc_dist, $cc_excluded);
        } elseif ($cc_action === 'remove') {
            $cc_keys = isset($_POST['cc_keys']) && is_array($_POST['cc_keys']) ? array_values(array_filter($_POST['cc_keys'], 'is_string')) : array();
            $cc_diff = phpwcms_config_diff(phpwcms_config_parse($cc_conf), phpwcms_config_parse($cc_dist));
            $cc_selected = array_values(array_intersect(array_diff($cc_diff['extra'], $cc_excluded), $cc_keys));
            if ($cc_selected === array()) {
                throw new RuntimeException($BL['be_config_select'] ?? 'Please select at least one parameter.');
            }
            foreach ($cc_selected as $cc_key) {
                $cc_result = phpwcms_config_remove($cc_new, $cc_key);
                if ($cc_result === null) {
                    throw new RuntimeException(sprintf($BL['be_config_unsafe'] ?? '%s cannot be removed safely. Edit the file manually.', $cc_key));
                }
                $cc_new = $cc_result;
            }
        } elseif ($cc_action === 'values') {
            $cc_post_values = isset($_POST['cc_values']) && is_array($_POST['cc_values']) ? $_POST['cc_values'] : array();
            $cc_input_keys = array_values(array_diff(array_keys(phpwcms_config_inputs($cc_conf, $cc_dist)), $cc_excluded));
            $cc_values = array();
            foreach ($cc_input_keys as $cc_index => $cc_key) {
                if (isset($cc_post_values[$cc_index]) && is_string($cc_post_values[$cc_index])) {
                    $cc_values[$cc_key] = $cc_post_values[$cc_index];
                }
            }
            $cc_force_empty = array();
            if (!empty($_POST['cc_clear_whitelabel']) && (!isset($cc_values['whitelabel_key']) || $cc_values['whitelabel_key'] === '')) {
                $cc_values['whitelabel_key'] = '';
                $cc_force_empty[] = 'whitelabel_key';
            }
            $cc_submitted_license = isset($cc_values['whitelabel_key']) ? (string)$cc_values['whitelabel_key'] : '';
            $cc_new = phpwcms_config_set_inputs($cc_conf, $cc_values, $cc_dist, $cc_force_empty);
            if (($_POST['cc_switches_submitted'] ?? '') === '1') {
                $cc_switch_list = isset($_POST['cc_switches']) && is_array($_POST['cc_switches']) ? array_values(array_filter($_POST['cc_switches'], 'is_string')) : array();
                $cc_new = phpwcms_config_set_switches($cc_new, $cc_switch_list, $cc_dist, $cc_excluded);
            }
        } else {
            throw new RuntimeException($BL['be_config_unknown_action'] ?? 'Unknown action.');
        }

        if ($cc_new !== $cc_conf) {
            $cc_backup = phpwcms_config_save($cc_conf_file, $cc_conf, $cc_new);
            $cc_message = sprintf($BL['be_config_saved'] ?? 'Saved. Backup: %s', $cc_backup);
            $cc_conf = (string)file_get_contents($cc_conf_file);
            $cc_parsed = phpwcms_config_parse($cc_conf);
            if (isset($cc_parsed['whitelabel_key']) && is_string($cc_parsed['whitelabel_key']['literal']['value'])) {
                $phpwcms['whitelabel_key'] = $cc_parsed['whitelabel_key']['literal']['value'];
                // note: an already-defined PHPWCMS_WHITELABEL constant keeps its
                // old value until the next request; the page state below updates now
                phpwcms_whitelabel_init($phpwcms);
            }
        }
        if ($cc_action === 'values' && $cc_submitted_license !== '' && empty($phpwcms['whitelabel']['is_active'])) {
            $cc_warning = $BL['be_config_license_invalid'] ?? 'License key saved, but it is not valid for this installation.';
            $cc_message = $cc_message !== '' ? $cc_message . ' ' . $cc_warning : $cc_warning;
            $cc_type = 'warning';
        }
    }
} catch (InvalidArgumentException $e) {
    $cc_message = sprintf($BL['be_config_invalid_value'] ?? '%s has an invalid value.', $e->getMessage());
    $cc_type = 'danger';
} catch (Throwable $e) {
    $cc_message = $e->getMessage();
    $cc_type = 'danger';
}

$cc_ready = $cc_conf !== null && $cc_dist !== null;
$cc_missing = array();
$cc_extra = array();
$cc_switches = array();
$cc_inputs = array();
$cc_missing_groups = array();
$cc_setting_groups = array();
$cc_usage = null;
$cc_group_labels = array(
    'database' => $BL['be_config_section_database'] ?? 'Database',
    'site' => $BL['be_config_section_site'] ?? 'Site',
    'paths' => $BL['be_config_section_paths'] ?? 'Paths',
    'content' => $BL['be_config_section_content'] ?? 'Content',
    'other' => $BL['be_config_section_other'] ?? 'Other settings',
    'email' => $BL['be_config_section_email'] ?? 'Email',
    'dashboard' => $BL['be_config_section_dashboard'] ?? 'Backend dashboard support/contact',
    'whitelabel' => $BL['be_config_section_whitelabel'] ?? 'White Label Branding',
    'urls' => $BL['be_config_group_urls'] ?? 'URLs & aliases',
    'language' => $BL['be_config_group_language'] ?? 'Language & charset',
    'images' => $BL['be_config_group_images'] ?? 'Images & media',
    'editor' => $BL['be_config_group_editor'] ?? 'Editor',
    'cache' => $BL['be_config_group_cache'] ?? 'Cache',
    'security' => $BL['be_config_group_security'] ?? 'Security & sessions',
    'backend' => $BL['be_config_group_backend'] ?? 'Backend',
    'rendering' => $BL['be_config_group_rendering'] ?? 'Output & rendering',
    'defaults' => $BL['be_config_group_defaults'] ?? 'Content defaults',
);
$cc_group_label = static function (string $group) use ($cc_group_labels): string {
    return $cc_group_labels[$group] ?? $group;
};
if ($cc_ready) {
    $cc_diff = phpwcms_config_diff(phpwcms_config_parse($cc_conf), phpwcms_config_parse($cc_dist));
    $cc_missing = $cc_diff['missing'];
    $cc_extra = $cc_diff['extra'];
    $cc_switches = phpwcms_config_switches($cc_conf, $cc_dist);
    $cc_inputs = phpwcms_config_inputs($cc_conf, $cc_dist);
    $cc_sections = phpwcms_config_sections($cc_dist);
    $cc_excluded = array_flip(phpwcms_config_excluded_keys($cc_conf, $cc_dist, !empty($phpwcms['whitelabel']['is_active'])));
    $cc_missing = array_values(array_diff($cc_missing, array_keys($cc_excluded)));
    $cc_extra = array_values(array_diff($cc_extra, array_keys($cc_excluded)));
    $cc_switches = array_diff_key($cc_switches, $cc_excluded);
    $cc_inputs = array_diff_key($cc_inputs, $cc_excluded);

    foreach ($cc_missing as $cc_key) {
        $cc_group = phpwcms_config_group_key($cc_key, $cc_sections[$cc_key] ?? 'Other');
        $cc_missing_groups[$cc_group][] = $cc_key;
    }
    foreach (array_keys(phpwcms_config_parse($cc_dist)) as $cc_key) {
        if (isset($cc_switches[$cc_key])) {
            $cc_group = phpwcms_config_group_key($cc_key, $cc_sections[$cc_key] ?? 'Other');
            $cc_setting_groups[$cc_group][] = array('type' => 'switch', 'key' => $cc_key, 'switch' => $cc_switches[$cc_key]);
        } elseif (isset($cc_inputs[$cc_key])) {
            $cc_group = phpwcms_config_group_key($cc_key, $cc_sections[$cc_key] ?? 'Other');
            $cc_setting_groups[$cc_group][] = array('type' => 'input', 'key' => $cc_key, 'input' => $cc_inputs[$cc_key]);
        }
    }
    if ($cc_extra !== array()) {
        $cc_usage = phpwcms_config_usage(PHPWCMS_ROOT, $cc_extra);
    }
}
?>

<div class="row align-items-center mb-3">
  <div class="col">
    <h1 class="h3 mb-0 text-gray-800"><i class="fa-solid fa-code-compare"></i> <?php echo html($BL['be_config_compare'] ?? 'Configuration Compare'); ?></h1>
  </div>
</div>

<p class="text-muted"><?php echo html($BL['be_config_compare_intro'] ?? 'Compares conf.inc.php with the default dist.conf.inc.php. Changes are syntax-checked and backed up before they are written.'); ?></p>

<?php if ($cc_message !== ''): ?>
  <div class="alert alert-<?php echo html($cc_type); ?>"><i class="fa-solid <?php echo $cc_type === 'danger' || $cc_type === 'warning' ? 'fa-triangle-exclamation' : 'fa-check-circle'; ?>"></i> <?php echo html($cc_message); ?></div>
<?php endif; ?>

<?php if ($cc_ready): ?>

  <div class="card mb-4 border">
    <div class="card-header bg-body-tertiary fw-bold d-flex justify-content-between align-items-center">
      <span><?php echo html($BL['be_config_missing'] ?? 'Missing parameters'); ?></span>
      <span class="badge text-bg-primary rounded-pill"><?php echo count($cc_missing); ?></span>
    </div>
    <?php if ($cc_missing === array()): ?>
      <div class="card-body"><?php echo html($BL['be_config_none_missing'] ?? 'All parameters of the default file are present.'); ?></div>
    <?php else: ?>
      <ul class="list-group list-group-flush overflow-auto" style="max-height: 20rem">
        <?php foreach ($cc_missing_groups as $cc_group => $cc_keys): ?>
          <li class="list-group-item p-0">
            <details>
              <summary class="bg-body-tertiary fw-bold small px-3 py-2"><?php echo html($cc_group_label($cc_group)); ?> <span class="badge text-bg-secondary rounded-pill ms-1"><?php echo count($cc_keys); ?></span></summary>
              <ul class="list-group list-group-flush">
                <?php foreach ($cc_keys as $cc_key): ?>
                  <li class="list-group-item"><code><?php echo html($cc_key); ?></code></li>
                <?php endforeach; ?>
              </ul>
            </details>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="card-footer">
        <form method="post" action="phpwcms.php?do=admin&amp;p=21">
          <input type="hidden" name="csrf_token_name" value="csrf_form_token">
          <input type="hidden" name="csrf_token_value" value="<?php echo html(get_session_var('csrf_form_token') ?: generate_session_token('csrf_form_token')); ?>">
          <input type="hidden" name="cc_hash" value="<?php echo html(sha1($cc_conf)); ?>">
          <button type="submit" name="cc_action" value="add" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> <?php echo html($BL['be_config_add'] ?? 'Add to conf.inc.php'); ?>
          </button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <form method="post" action="phpwcms.php?do=admin&amp;p=21">
    <input type="hidden" name="csrf_token_name" value="csrf_form_token">
    <input type="hidden" name="csrf_token_value" value="<?php echo html(get_session_var('csrf_form_token') ?: generate_session_token('csrf_form_token')); ?>">
    <input type="hidden" name="cc_hash" value="<?php echo html(sha1($cc_conf)); ?>">
    <div class="card mb-4 border">
      <div class="card-header bg-body-tertiary fw-bold d-flex justify-content-between align-items-center">
        <span><?php echo html($BL['be_config_extra'] ?? 'No longer in the default file'); ?></span>
        <span class="badge text-bg-warning rounded-pill"><?php echo count($cc_extra); ?></span>
      </div>
      <?php if ($cc_extra === array()): ?>
        <div class="card-body"><?php echo html($BL['be_config_none_extra'] ?? 'No extra parameters.'); ?></div>
      <?php else: ?>
        <ul class="list-group list-group-flush">
          <?php foreach ($cc_extra as $cc_index => $cc_key): ?>
            <li class="list-group-item">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="cc_keys[]" value="<?php echo html($cc_key); ?>" id="cc-key-<?php echo (int)$cc_index; ?>">
                <label class="form-check-label" for="cc-key-<?php echo (int)$cc_index; ?>"><code><?php echo html($cc_key); ?></code></label>
                <?php $cc_use = is_array($cc_usage) ? ($cc_usage[$cc_key] ?? array('files' => array(), 'total' => 0)) : null; ?>
                <?php if ($cc_use === null): ?>
                  <span class="badge text-bg-secondary ms-2"><?php echo html($BL['be_config_usage_unchecked'] ?? 'not checked'); ?></span>
                <?php elseif ($cc_use['total'] > 0): ?>
                  <span class="badge text-bg-warning ms-2"><?php echo html($BL['be_config_usage_found'] ?? 'still referenced in code'); ?></span>
                  <div class="small text-body-secondary text-break">
                    <?php echo html(implode(', ', $cc_use['files'])); ?>
                    <?php if ($cc_use['total'] > count($cc_use['files'])): ?>
                      <?php echo html(sprintf($BL['be_config_usage_more'] ?? 'and %d more', $cc_use['total'] - count($cc_use['files']))); ?>
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <span class="badge text-bg-success ms-2"><?php echo html($BL['be_config_usage_notfound'] ?? 'not found in code'); ?></span>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="card-footer">
          <button type="submit" name="cc_action" value="remove" class="btn btn-danger">
            <i class="fa-solid fa-trash-can"></i> <?php echo html($BL['be_config_remove'] ?? 'Remove selected'); ?>
          </button>
        </div>
      <?php endif; ?>
    </div>
  </form>

  <?php if ($cc_setting_groups !== array()): $cc_input_indexes = array_flip(array_keys($cc_inputs)); ?>
    <form id="cc-values-form" method="post" action="phpwcms.php?do=admin&amp;p=21">
      <input type="hidden" name="csrf_token_name" value="csrf_form_token">
      <input type="hidden" name="csrf_token_value" value="<?php echo html(get_session_var('csrf_form_token') ?: generate_session_token('csrf_form_token')); ?>">
      <input type="hidden" name="cc_hash" value="<?php echo html(sha1($cc_conf)); ?>">
      <input type="hidden" name="cc_switches_submitted" value="1">
      <div class="card mb-4 border">
        <div class="card-header bg-body-tertiary fw-bold"><?php echo html($BL['be_config_values'] ?? 'Values'); ?></div>
        <ul class="list-group list-group-flush">
          <?php foreach ($cc_setting_groups as $cc_group => $cc_entries): ?>
            <li class="list-group-item p-0">
              <details>
                <summary class="bg-body-tertiary fw-bold small px-3 py-2"><?php echo html($cc_group_label($cc_group)); ?> <span class="badge text-bg-secondary rounded-pill ms-1"><?php echo count($cc_entries); ?></span></summary>
                <ul class="list-group list-group-flush">
                  <?php foreach ($cc_entries as $cc_entry): ?>
                    <?php $cc_key = $cc_entry['key']; ?>
                    <?php if ($cc_entry['type'] === 'switch'): $cc_switch = $cc_entry['switch']; ?>
                      <li class="list-group-item">
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" role="switch" name="cc_switches[]" value="<?php echo html($cc_key); ?>" id="cc-switch-<?php echo (int)md5($cc_key); ?>"<?php echo $cc_switch['enabled'] ? ' checked' : ''; ?>>
                          <label class="form-check-label" for="cc-switch-<?php echo (int)md5($cc_key); ?>"><code><?php echo html($cc_key); ?></code></label>
                          <?php if ($cc_switch['info'] !== ''): ?>
                            <div class="small text-body-secondary"><?php echo html($cc_switch['info']); ?></div>
                          <?php endif; ?>
                        </div>
                      </li>
                    <?php else: $cc_input = $cc_entry['input']; $cc_index = (int)($cc_input_indexes[$cc_key] ?? 0); ?>
                      <li class="list-group-item">
                        <label class="form-label small mb-1" for="<?php echo $cc_input['sensitive'] ? 'cc-secret-' : 'cc-value-'; ?><?php echo $cc_index; ?>"><code><?php echo html($cc_key); ?></code></label>
                        <?php if ($cc_input['options'] !== array()): ?>
                          <?php $cc_flat_options = phpwcms_config_option_values($cc_input['options']); ?>
                          <select class="form-select form-select-sm" name="cc_values[<?php echo $cc_index; ?>]" id="cc-value-<?php echo $cc_index; ?>">
                            <?php if (!array_key_exists($cc_input['value'], $cc_flat_options)): ?>
                              <option value="<?php echo html($cc_input['value']); ?>" selected><?php echo html($cc_input['value']); ?></option>
                            <?php endif; ?>
                            <?php foreach ($cc_input['options'] as $cc_opt_key => $cc_opt_item): ?>
                              <?php if (is_array($cc_opt_item)): ?>
                                <optgroup label="<?php echo html((string)$cc_opt_key); ?>">
                                  <?php foreach ($cc_opt_item as $cc_opt_value => $cc_opt_label): ?>
                                    <option value="<?php echo html((string)$cc_opt_value); ?>"<?php echo (string)$cc_opt_value === $cc_input['value'] ? ' selected' : ''; ?>><?php echo html($cc_opt_label); ?></option>
                                  <?php endforeach; ?>
                                </optgroup>
                              <?php else: ?>
                                <option value="<?php echo html((string)$cc_opt_key); ?>"<?php echo (string)$cc_opt_key === $cc_input['value'] ? ' selected' : ''; ?>><?php echo html($cc_opt_item); ?></option>
                              <?php endif; ?>
                            <?php endforeach; ?>
                          </select>
                        <?php elseif ($cc_input['sensitive']): ?>
                          <input type="password" class="form-control form-control-sm" name="cc_values[<?php echo $cc_index; ?>]" id="cc-secret-<?php echo $cc_index; ?>" value="" placeholder="&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;&#8226;" autocomplete="new-password" title="<?php echo html($BL['be_config_secret_hint'] ?? 'Leave blank to keep the current value.'); ?>">
                          <?php if ($cc_key === 'whitelabel_key'): ?>
                            <div class="form-check mt-1">
                              <input class="form-check-input" type="checkbox" name="cc_clear_whitelabel" value="1" id="cc-clear-whitelabel" data-confirm="<?php echo html($BL['be_config_clear_license_confirm'] ?? 'Remove the stored white label license key?'); ?>">
                              <label class="form-check-label small" for="cc-clear-whitelabel"><?php echo html($BL['be_config_clear_license'] ?? 'Remove license'); ?></label>
                            </div>
                          <?php endif; ?>
                        <?php else: ?>
                          <input type="text" class="form-control form-control-sm" name="cc_values[<?php echo $cc_index; ?>]" id="cc-value-<?php echo $cc_index; ?>" value="<?php echo html($cc_input['value']); ?>">
                        <?php endif; ?>
                        <?php if ($cc_input['info'] !== ''): ?>
                          <div class="small text-body-secondary"><?php echo html($cc_input['info']); ?></div>
                        <?php endif; ?>
                      </li>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </ul>
              </details>
            </li>
          <?php endforeach; ?>
        </ul>
        <div class="card-footer">
          <button type="submit" name="cc_action" value="values" class="btn btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> <?php echo html($BL['be_config_save_values'] ?? 'Save values'); ?>
          </button>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <div class="card mb-4 border">
    <div class="card-header bg-body-tertiary fw-bold"><?php echo html($BL['be_admin_mail_test_title'] ?? 'Send Test Email'); ?></div>
    <div class="card-body">
      <form id="cc-test-mail-form"
            data-msg-ok="<?php echo html(str_replace('{EMAIL}', '%s', $BL['be_admin_mail_test_sent'] ?? 'Test email sent successfully to {EMAIL}.')); ?>"
            data-msg-invalid="<?php echo html($BL['be_admin_usr_err4'] ?? 'Email is not valid'); ?>"
            data-msg-error="<?php echo html($BL['be_msg_err'] ?? 'Error while sending message'); ?>">
        <div class="input-group">
          <label class="input-group-text" for="cc-test-email"><?php echo html($BL['be_profile_label_email'] ?? 'Email'); ?></label>
          <input type="email" class="form-control" name="cc_test_email" id="cc-test-email" value="<?php echo html($_SESSION['wcs_user_email'] ?? $phpwcms['admin_email'] ?? ''); ?>" required>
          <button type="submit" class="btn btn-primary" id="cc-test-mail-send">
            <i class="fa-solid fa-paper-plane"></i> <?php echo html($BL['be_admin_mail_test_title'] ?? 'Send Test Email'); ?>
          </button>
        </div>
        <div class="form-text"><?php echo html($BL['be_config_testmail_hint'] ?? 'Uses the saved conf.inc.php mail settings.'); ?></div>
        <div class="mt-2 d-none" id="cc-test-mail-result" role="status" aria-live="polite"></div>
      </form>
    </div>
  </div>
  <script>
    (function () {
      var form = document.getElementById('cc-test-mail-form');
      if (!form) return;
      var input = document.getElementById('cc-test-email');
      var button = document.getElementById('cc-test-mail-send');
      var result = document.getElementById('cc-test-mail-result');
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        var data = new FormData();
        data.append('action', 'config_test_mail');
        data.append('value', '1');
        data.append('email', input.value);
        data.append('csrf_token_name', window.PHPWCMS_CSRF_POST_NAME || 'csrf_form_token');
        data.append('csrf_token_value', window.PHPWCMS_CSRF_POST_VALUE || '');
        button.disabled = true;
        result.className = 'mt-2 small text-body-secondary';
        result.textContent = '\u2026';
        fetch('include/inc_act/ajax_connector.php', { method: 'POST', body: data, credentials: 'same-origin' })
          .then(function (response) { return response.json(); })
          .then(function (info) {
            if (info.status === 'ok') {
              result.className = 'mt-2 small text-success';
              result.textContent = (form.dataset.msgOk || '').replace('%s', function () { return input.value; });
            } else if (info.status === 'invalid') {
              result.className = 'mt-2 small text-danger';
              result.textContent = form.dataset.msgInvalid || '';
            } else if (info.status === 'wait') {
              result.className = 'mt-2 small text-warning';
              result.textContent = info.message || '';
            } else {
              result.className = 'mt-2 small text-danger';
              result.textContent = (form.dataset.msgError || '') + (info.error ? ': ' + info.error : '');
            }
          })
          .catch(function () {
            result.className = 'mt-2 small text-danger';
            result.textContent = form.dataset.msgError || '';
          })
          .finally(function () {
            button.disabled = false;
          });
      });
    })();
    (function () {
      var valuesForm = document.getElementById('cc-values-form');
      var clearBox = document.getElementById('cc-clear-whitelabel');
      if (!valuesForm || !clearBox) return;
      var licenseInput = clearBox.closest('li') ? clearBox.closest('li').querySelector('input[type="password"]') : null;
      var syncLicenseClear = function () {
        if (!licenseInput) return;
        var hasKey = licenseInput.value !== '';
        if (hasKey) clearBox.checked = false;
        clearBox.disabled = hasKey;
      };
      if (licenseInput) licenseInput.addEventListener('input', syncLicenseClear);
      syncLicenseClear();
      valuesForm.addEventListener('submit', function (event) {
        if (clearBox.checked && (!licenseInput || licenseInput.value === '') && !window.confirm(clearBox.dataset.confirm || 'Remove the stored white label license key?')) {
          event.preventDefault();
        }
      });
    })();
  </script>

<?php endif; ?>
