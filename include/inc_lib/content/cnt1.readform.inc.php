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


// Content Type Text with Image

$content["image_info"] = '';
$content["text"] = clean_wysiwyg_html($_POST["ctext"]);

$content["image_id"] = intval($_POST["cimage_id"]);
$content["image_pos"] = intval($_POST["cimage_pos"]);
// collect image caption
$content["image_caption"] = (isset($_POST["cimage_caption_title"]) ? str_replace(array('  ', '|'), ' ', clean_slweg($_POST["cimage_caption_title"])) : '') . '|';
$content["image_caption"] .= (isset($_POST["cimage_caption_alt"]) ? str_replace(array('  ', '|'), ' ', clean_slweg($_POST["cimage_caption_alt"])) : '') . '|';
$content["image_caption"] .= (isset($_POST["cimage_caption_url"]) ? str_replace(array('  ', '|'), ' ', clean_slweg($_POST["cimage_caption_url"])) : '');
$content["image_caption"] .= (isset($_POST["cimage_caption_target"]) ? (' ' . clean_slweg($_POST["cimage_caption_target"])) : '');
// end
// $content["image_caption"] = clean_slweg($_POST["cimage_caption"]);
$content["image_zoom"] = empty($_POST["cimage_zoom"]) ? 0 : 1;

$content['cimage'] = array();
$content['cimage']['cimage_lightbox'] = empty($_POST["cimage_lightbox"]) ? 0 : 1;
$content['cimage']['cimage_nocaption']  = empty($_POST["cimage_nocaption"]) ? 0 : 1;
$content['cimage']['cimage_crop']   = empty($_POST["cimage_crop"]) ? 0 : 1;

$content["image_width"] = (intval($_POST["cimage_width"])) ? intval($_POST["cimage_width"]) : "";
$content["image_height"] = (intval($_POST["cimage_height"])) ? intval($_POST["cimage_height"]): "";
$temp_img_maxwidth = ($content["image_pos"] == 6 || $content["image_pos"] == 7) ? intval($phpwcms["content_width"] / 1.75) : $phpwcms["content_width"];
if((!RESPONSIVE_MODE && $content["image_width"] > $temp_img_maxwidth) || ($content["image_width"] == "")) {
  $content["image_width"] = $temp_img_maxwidth;
}

// check for image information and get alle infos from file
$file_binding = phpwcms_file_binding_sql(
    (int)($_SESSION['wcs_user_id'] ?? 0),
    phpwcms_file_binding_can_access_all()
);
$img_sql = 'SELECT * FROM ' . DB_PREPEND . 'file WHERE f_id=' . $content['image_id'] . ' AND ' . $file_binding . ' LIMIT 1';
$img_result = _dbQuery($img_sql);
if(isset($img_result[0]['f_id'])) {

  // new structure of image information
  // dbid:filename:hash:extension:width:height:caption:position:zoom
  $content["image_info"]  = $img_result[0]['f_id'];
  $content["image_info"] .= ':';
  $content["image_info"] .= $img_result[0]['f_name'];
  $content["image_info"] .= ':';
  $content["image_info"] .= $img_result[0]['f_hash'];
  $content["image_info"] .= ':';
  $content["image_info"] .= $img_result[0]['f_ext'];
  $content["image_info"] .= ':';
  $content["image_info"] .= $content["image_width"];
  $content["image_info"] .= ':';
  $content["image_info"] .= $content["image_height"];
  $content["image_info"] .= ':';
  $content["image_info"] .= base64_encode($content["image_caption"]);
  $content["image_info"] .= ':';
  $content["image_info"] .= $content["image_pos"];
  $content["image_info"] .= ':';
  $content["image_info"] .= $content["image_zoom"];

}

$content["template"] = sanitize_template_name(clean_slweg($_POST['template']));
