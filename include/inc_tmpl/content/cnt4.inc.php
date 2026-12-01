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

// Bullet list template
?>

<div class="form-group align-items-center row g-2">
  <label for="template" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_admin_struct_template']; ?></label>
  <div class="col-sm-4">
    <select name="template" id="template" class="form-select form-select-sm">
<?php

    echo '<option value="">'.$BL['be_admin_tmpl_default'].'</option>'.LF;

// templates for frontend login
$tmpllist = get_tmpl_files(PHPWCMS_TEMPLATE.'inc_cntpart/bulletlist');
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
<?php render_cnt_template_editor_links('bulletlist'); ?>

</div>

<?php render_cnt_template_editor_panel('bulletlist', $content["template"] ?? ''); ?>

<div class="form-group row g-2">
  <label for="ctext" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_bullet']; ?></label>
  <div class="col">
    <textarea name="ctext" rows="20" class="form-control form-control-sm field-sizing-content field-sizing-content-20" id="ctext"><?php echo  isset($content["text"]) ? $content["text"] : '' ?></textarea>
  </div>
</div>
