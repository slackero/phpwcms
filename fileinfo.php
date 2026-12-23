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
require_once __DIR__ . '/include/config/conf.inc.php';

require_once __DIR__ . '/include/inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.inc.php';

if(empty($_SESSION["wcs_user_lang"])) {
    $_SESSION = array();
    @session_destroy();
    headerRedirect($phpwcms['site'].$phpwcms["root"]);
} else {
    $user_lang = load_backend_lang();
}

require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
checkLogin();
require_once PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/imagick.convert.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/autolink.inc.php';

$file_id    = isset($_GET["fid"]) ? intval($_GET["fid"]) : 0;
$public     = isset($_GET["public"]);
$error      = 1;
$frows      = '';

if($file_id) {

    $file_key = get_list_of_file_keywords();
    $sql = "SELECT * FROM ".DB_PREPEND."file WHERE f_id=".$file_id." AND f_kid=1 AND ";

    if($public) {
        //public file
        $sql .= "f_trash=0 AND f_aktiv=1 AND (f_public=1";
        if(!has_admin_permission('file') && !has_admin_permission('filecent')) {
            $sql .= " OR f_uid=".intval($_SESSION["wcs_user_id"]);
        }
        $sql .= ") ";
    } else {
        //private file
        $sql .= "f_trash IN (0, 1) ";
        if(!has_admin_permission('file') && !has_admin_permission('filecent')) {
            $sql .= "AND f_uid=".intval($_SESSION["wcs_user_id"]).' ';
        }
    }
    $sql .= "LIMIT 1";
    $result = _dbQuery($sql);

    if(isset($result[0]['f_id'])) {
        $row = $result[0];
        $filename = html($row["f_name"]);
        $error = 0;

        if(empty($row["f_svg"])) {
            $thumb_image = get_cached_image(array(
                "target_ext"    =>  $row["f_ext"],
                "image_name"    =>  $row["f_hash"] . '.' . $row["f_ext"],
                "thumb_name"    =>  md5($row["f_hash"].'538538'.$phpwcms["sharpen_level"].$phpwcms['colorspace']),
                "max_width"     =>  538,
                "max_height"    =>  538
            ));
        }

?><!DOCTYPE html>
<html <?php echo get_backend_html_tag_attributes($user_lang); ?>>
<head>
    <title><?php echo $BL['FILEINFO_TITLE'] ?>: <?php echo $filename ?></title>
    <meta charset="<?php echo PHPWCMS_CHARSET ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Expires" content="0" />
    <meta http-equiv="Pragma" content="no-cache" />
    <meta http-equiv="cache-control" content="no-cache" />
    <meta name="robots" content="noindex, nofollow" />
    <?php echo get_theme_boot_script(); ?>
    <link href="include/inc_css/backend.min.css" rel="stylesheet" type="text/css" />
    <script src="include/inc_js/jquery/jquery-3.8.0.min.js"></script>
    <?php echo getJavaScriptTranslations(); ?>
    <script src="include/inc_js/phpwcms.min.js"></script>
    <script>
        function resizeAndCenter() {
            const width = 590;
            const height = <?php if(!empty($thumb_image)): ?>(screen.availHeight < 490) ? 420 : 570<?php else: ?>300<?php endif; ?>;
            window.moveTo(5,5);
            window.resizeTo(width,height);
        }
        window.addEventListener('DOMContentLoaded', resizeAndCenter);
    </script>
</head>

<body class="bg-body text-body">
<table class="table table-sm table-borderless w-100 mb-0">
  <tr class="bg-body-secondary">
    <td width="10"></td>
    <td width="20"><i class="fa fa-fw fa-<?php echo extimg($row["f_ext"]) ?> text-secondary"></i></td>
    <td width="518" class="h14b"><strong><?php echo $filename ?></strong></td>
    <td width="10"></td>
  </tr>
  <tr class="bg-body-tertiary">
    <td></td>
    <td></td>
    <td><table class="w-100">
      <tr>
        <td width="422"><?php echo $BL['CREATED'] ?>: <strong><?php echo date($BL['DATE_FORMAT'], intval($row["f_created"])) ?></strong>&nbsp;&nbsp;&nbsp;&nbsp;<?php echo $BL['SIZE'] ?>: <strong><?php echo fsizelong($row["f_size"]) ?></strong></td>
        <td width="96" align="right"><?php
        if(!$row["f_trash"]) {
        ?><a href="include/inc_act/act_download.php?dl=<?php

            echo (int)$row["f_id"];
            //download public file too
            if($public) {
                echo '&amp;pl=1';
            }
            echo '&amp;' . get_token_get_string();

        ?>" target="_blank" rel="noopener noreferrer" title="<?php echo $BL['DOWNLOAD_FILE'].": ".$filename ?>"><i class="fa-solid fa-download text-primary me-2" title="<?php echo $BL['DOWNLOAD_FILE'] ?>"></i></a><?php
        } else {
            echo '<i class="fa-solid fa-trash-alt text-danger me-2" title="'.$BL['FILE_IN_TRASH'].'"></i>';
        }
        ?><i class="fa-solid fa-check-circle <?php echo $row["f_aktiv"] ? 'text-success' : 'text-muted' ?> me-1" title="Active"></i><i class="fa-solid fa-eye <?php echo $row["f_public"] ? 'text-info' : 'text-muted' ?>" title="Public"></i></td>
      </tr>
    </table></td>
    <td></td>
  </tr>

  <tr>
    <td></td>
    <td></td>
    <td><?php echo $BL['KEYWORDS'].": ".html_specialchars($row["f_shortinfo"].add_keywords_to_search ($file_key, $row["f_keywords"])) ?></td>
    <td></td>
  </tr>

<?php
    if(!empty($thumb_image) || !empty($row["f_svg"])) {
?>
  <tr class="bg-body-tertiary">
    <td></td>
    <td colspan="2" align="center"><?php
    if(empty($row["f_svg"])) {
        echo '<img src="'.PHPWCMS_IMAGES . $thumb_image[0] .'" alt="' . $filename . '" '.$thumb_image[3].'>';
    } else {
        echo'<img src="'.PHPWCMS_RESIZE_IMAGE.'/538x538/'.$row['f_hash'].'.'.$row['f_ext'].'" alt="' . $filename . '" style="max-width:538px;height:auto;">';
    }
    ?></td>
    <td></td>
  </tr>

<?php
    }
    if($row["f_longinfo"]) {
?>
  <tr>
    <td></td>
    <td></td>
    <td><?php echo nl2br(auto_link(html_specialchars($row["f_longinfo"]))) ?></td>
    <td></td>
  </tr>

  <?php }
  // listing article
  $sql =  "SELECT ar.article_title, arc.acontent_files, ar.article_id FROM " . DB_PREPEND . "articlecontent AS arc ";
  $sql .= "INNER JOIN " . DB_PREPEND . "article AS ar ON ";
  $sql .= "ar.article_id = arc.acontent_aid ";
  $sql .= "WHERE acontent_type=7 AND acontent_trash=0 AND article_deleted = 0 AND acontent_visible = 1";

  $result = _dbQuery($sql);

  if(isset($result[0]['article_id'])) {
    foreach($result as $crow) {
      $crow["acontent_files"]   = explode(':', $crow['acontent_files']);
      foreach($crow["acontent_files"] as $fkey => $value) {
        if(intval($value) == intval($file_id) ) {
          $frows .= '<a href="phpwcms.php?' . get_token_get_string() . '&amp;do=articles&amp;p=2&amp;s=1&amp;id=' . (int)$crow['article_id'] . '" target="_blank" rel="noopener noreferrer">' . html($crow['article_title']) . '</a><br />';
        }
      }
    }
  }
  ?>
  <tr class="bg-body-tertiary">
      <td></td>
      <td></td>
      <td>Published in:<br /><?php echo $frows ?></td>
      <td></td>
    </tr>

</table>
</body>
</html><?php

    }
}

if($error) {
    echo $BL['DOWNLOAD_ERR3'];
}
