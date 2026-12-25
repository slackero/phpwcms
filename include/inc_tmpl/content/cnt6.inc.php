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

//HTML
if(!isset($content["html"])) $content["html"] = '';

initAceEditor();

?>

<div class="form-group align-items-center row g-2">
  <label for="template" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_admin_struct_template']; ?></label>
  <div class="col-sm-4">
    <select name="template" id="template" class="form-select form-select-sm">
<?php

    echo '<option value="">'.$BL['be_admin_tmpl_default'].'</option>'.LF;

// templates for html content part
$tmpllist = get_tmpl_files(PHPWCMS_TEMPLATE.'inc_cntpart/html');
if(is_array($tmpllist) && count($tmpllist)) {
    foreach($tmpllist as $val) {
        $selected_val = (isset($content["template"]) && $val == $content["template"]) ? ' selected="selected"' : '';
        $val = html($val);
        echo '  <option value="' . $val . '"' . $selected_val . '>' . $val . '</option>' . LF;
    }
}

?>
    </select>
  </div>
<?php render_cnt_template_editor_links('html'); ?>

</div>

<?php render_cnt_template_editor_panel('html', $content["template"] ?? ''); ?>

<div class="form-group row g-2">
  <label for="chtml" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_plainhtml']; ?></label>
  <div class="col">
    <textarea name="chtml" rows="20" class="form-control form-control-sm code-editor" data-mode="html" id="chtml"><?php echo html($content["html"], true) ?></textarea>
  </div>
</div>
