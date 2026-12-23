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


// Be more modern here - we start switch to jQuery and overwrite non-used MooTools with jQuery call
initJsAutocompleter();

// Upload new file
$file_aktiv             = $phpwcms['set_file_active'];
$file_public            = $phpwcms['set_file_active'];
$file_shortinfo         = '';
$file_longinfo          = '';
$file_pid               = empty($_GET["upload"]) ? 0 : intval($_GET["upload"]);
$file_copyright         = '';
$file_tags              = '';
$file_granted           = 0;
$file_gallerydownload   = 0;
$file_replace           = 0;
$file_sort              = 0;
$file_title     = '';
$file_alt       = '';
$fileName       = '';
$fileExt        = '';
$fileHash       = '';
$fileType       = '';
$fileSize       = 0;

// Detect POST Content-Length overflow before form check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
    $max_post = ini_get('post_max_size');
    $file_error["file"] = sprintf($BL['be_fprivup_err10'], $max_post);
}

//Auswerten des Formulars
if(isset($_POST["file_aktion"]) && intval($_POST["file_aktion"]) == 1) {

    if(!ini_get('safe_mode') && function_exists('set_time_limit')) {
        set_time_limit(0);
    }

    $file_pid               = intval($_POST["file_pid"] ?? 0);
    if(!phpwcms_is_valid_file_dir($file_pid)) {
        $file_error["file"] = $BL['be_fprivup_err3'];
    }
    $file_aktiv             = empty($_POST["file_aktiv"]) ? 0 : 1;
    $file_public            = empty($_POST["file_public"]) ? 0 : 1;
    $file_shortinfo         = clean_slweg($_POST["file_shortinfo"] ?? '');
    $file_longinfo          = slweg($_POST["file_longinfo"] ?? '');
    $file_copyright         = clean_slweg($_POST["file_copyright"] ?? '');
    $file_tags              = trim(clean_slweg($_POST["file_tags"] ?? ''), ',');
    $file_granted           = empty($_POST["file_granted"]) ? 0 : 1;
    $file_gallerydownload   = empty($_POST["file_gallerydownload"]) ? 0 : 1;
    $file_replace           = empty($_POST["file_replace"]) ? 0 : 1;
    $file_keys              = '';
    $file_sort              = intval($_POST["file_sort"] ?? 0);
    $file_title             = clean_slweg($_POST["file_title"] ?? '');
    $file_alt               = clean_slweg($_POST["file_alt"] ?? '');
    $file_is_uploaded       = isset($_FILES["file"]["tmp_name"]) && is_uploaded_file($_FILES["file"]["tmp_name"]);
    $file_iptc_info         = null;
    $file_image_size        = null;
    $file_svg               = 0;

    if($file_is_uploaded) {

        // Try to read image data
        $file_image_size = getimagesize($_FILES["file"]["tmp_name"], $file_image_info);

    }

    // Check against IPTC and handle IPTC tags if applicable
    if(!empty($_POST['file_iptc_as_caption']) && isset($file_image_info['APP13'])) {
        $file_image_iptc = IPTC::parse($file_image_info['APP13']);
        $file_iptc_info = render_iptc_fileinfo($file_image_iptc);

        if($file_title === '') {
            $file_title = $file_iptc_info['title'];
        }
        if($file_longinfo === '') {
            $file_longinfo = $file_iptc_info['longinfo'];
        }
        if($file_copyright === '') {
            $file_copyright = $file_iptc_info['copyright'];
        }
        if($file_alt === '') {
            $file_alt = $file_iptc_info['alt'];
        }
    }

    if(count($phpwcms['allowed_lang']) > 1) {

        $file_vars = array();

        foreach($phpwcms['allowed_lang'] as $lang) {
            $lang = strtolower($lang);

            $file_vars[$lang] = array(
                'longinfo' => '',
                'copyright' => '',
                'title' => '',
                'alt' => ''
            );

            if($phpwcms['default_lang'] === $lang) {
                $file_vars[$lang]['longinfo'] = $file_longinfo;
                $file_vars[$lang]['copyright'] = $file_copyright;
                $file_vars[$lang]['title'] = $file_title;
                $file_vars[$lang]['alt'] = $file_alt;
            }

            if(isset($_POST['file_longinfo_'.$lang])) {
                $file_vars[$lang]['longinfo'] = slweg($_POST['file_longinfo_'.$lang]);
            }
            if(isset($_POST['file_copyright_'.$lang])) {
                $file_vars[$lang]['copyright'] = clean_slweg($_POST['file_copyright_'.$lang]);
            }
            if(isset($_POST['file_title_'.$lang])) {
                $file_vars[$lang]['title'] = clean_slweg($_POST['file_title_'.$lang]);
            }
            if(isset($_POST['file_alt_'.$lang])) {
                $file_vars[$lang]['alt'] = clean_slweg($_POST['file_alt_'.$lang]);
            }

            // Set file info based on IPTC for all languages
            if(!empty($phpwcms['iptc_as_caption_all_lang']) && $file_iptc_info !== null) {
                if($file_vars[$lang]['title'] === '') {
                    $file_vars[$lang]['title'] = $file_iptc_info['title'];
                }
                if($file_vars[$lang]['longinfo'] === '') {
                    $file_vars[$lang]['longinfo'] = $file_iptc_info['longinfo'];
                }
                if($file_vars[$lang]['copyright'] === '') {
                    $file_vars[$lang]['copyright'] = $file_iptc_info['copyright'];
                }
                if($file_vars[$lang]['alt'] === '') {
                    $file_vars[$lang]['alt'] = $file_iptc_info['alt'];
                }
            }

        }
    }

    $file_keywords = empty($_POST["file_keywords"]) ? array() : $_POST["file_keywords"];
    if(count($file_keywords)) {
        foreach($file_keywords as $key => $value) {
            unset($file_keywords[$key]);
            $key = intval($key);
            if($value != "0_1") {
                $file_keys .= (($file_keys) ? ":" : "").$key."_".intval($value);
                $file_keywords[$key] = intval($value);
            } else {
                $file_error["keywords"][$key] = 1;
            }
        }
    }

    //starts upload of file
    if(!$file_is_uploaded) {

        $file_error["file"] = $BL['be_fprivup_err1'];

    } elseif($_FILES["file"]["size"] > $phpwcms["file_maxsize"]) {

        $file_error["file"] = $BL['be_fprivup_err2']." ".number_format($phpwcms["file_maxsize"] / 1024, 2, ',', '.')." kB";

    } else {

        $fileName = $_FILES["file"]["name"];
        if(PHPWCMS_CHARSET !== 'utf-8') {
            $fileName = makeCharsetConversion($fileName, 'utf-8', PHPWCMS_CHARSET);
        }
        $fileName = sanitize_filename($fileName);
        $uploadedExt = strtolower(which_ext($fileName));
        $detected_ext = check_image_extension($_FILES["file"]["tmp_name"], $fileName, $file_image_size);
        if ($detected_ext === false) {
            $fileExt = $uploadedExt;
        } else {
            $fileExt = $detected_ext;
        }
        $fileHash = md5($fileName . microtime());
        $fileType = !empty($file_image_size['mime']) ? $file_image_size['mime'] : (is_mimetype_format($_FILES["file"]["type"]) ? $_FILES["file"]["type"] : get_mimetype_by_extension($fileExt));
        $fileSize = intval($_FILES["file"]["size"]);

        // Disallow if a WebP/AVIF file was renamed to something other than webp/avif, or a non-WebP/AVIF file was renamed to webp/avif
        if (
            ($detected_ext === 'webp' && $uploadedExt !== 'webp') || ($uploadedExt === 'webp' && $detected_ext !== 'webp') ||
            ($detected_ext === 'avif' && $uploadedExt !== 'avif') || ($uploadedExt === 'avif' && $detected_ext !== 'avif')
        ) {
            $file_error["file"] = sprintf($BL['be_fprivup_err7'], $fileName);
        }

        // Check against forbidden file names
        $forbiddenUploadName = array(
            '.htaccess', // Apache config
            'web.config', // IIS config
            'lighttpd.conf', // Lighttpd
            'nginx.conf', // Nginx
        );

        if(substr($fileName, 0, 1) === '.' || in_array(strtolower($fileName), $forbiddenUploadName)) {
            $file_error["file"] = sprintf($BL['be_fprivup_err7'], $fileName);
        }

        // Only allowed file extensions
        if(empty($file_error["file"])) {

            if(is_string($phpwcms['allowed_upload_ext'])) {
                $phpwcms['allowed_upload_ext'] = convertStringToArray(strtolower($phpwcms['allowed_upload_ext']));
            }

            $fileExt = strtolower($fileExt);

            if(in_array($fileExt, form_upload_executable_extensions(), true)) {

                $file_error["file"] = sprintf($BL['be_fprivup_err7'], $fileName);

            } elseif($fileExt === '') {

                $file_error["file"] = sprintf($BL['be_fprivup_err9'], implode(', ', $phpwcms['allowed_upload_ext']));

            } elseif(is_array($phpwcms['allowed_upload_ext']) && count($phpwcms['allowed_upload_ext']) && !in_array($fileExt, $phpwcms['allowed_upload_ext'])) {

                $file_error["file"] = sprintf($BL['be_fprivup_err8'], $fileName, implode(', ', $phpwcms['allowed_upload_ext']));

            } elseif(!$file_image_size && $fileExt === 'svg') {

                require_once PHPWCMS_ROOT.'/include/inc_lib/classes/class.svg-reader.php';

                if($file_svg = @SVGMetadataExtractor::getMetadata($_FILES["file"]["tmp_name"])) {
                    $fileType = 'image/svg+xml';
                    $file_image_size = array(
                        0 => $file_svg['width'],
                        1 => $file_svg['height']
                    );
                    $file_svg = 1;
                }
            }
        }
    }

    if(empty($file_error)) {

        if(isset($file_vars)) {
            $fileVarsField = ',f_vars';
            $fileVarsValue = ','._dbEscape(serialize($file_vars));
        } else {
            $fileVarsField = '';
            $fileVarsValue = '';
        }

        $sql =  "INSERT INTO ".DB_PREPEND."file (".
                "f_pid, f_uid, f_kid, f_aktiv, f_public, f_name, f_created, f_size, f_type, f_ext, f_svg, f_image_width, f_image_height, ".
                "f_shortinfo, f_longinfo, f_keywords, f_hash, f_copyright, f_tags, f_granted, f_gallerystatus, ".
                "f_sort".$fileVarsField.", f_title, f_alt) VALUES (".
                $file_pid.", ".intval($_SESSION["wcs_user_id"]).", 1, ".$file_aktiv.", ".$file_public.", '".
                $fileName."', '".time()."', '".$fileSize."', '".aporeplace($fileType)."', '".$fileExt."', ".
                $file_svg.', '._dbEscape(empty($file_image_size[0]) ? '' : $file_image_size[0]).", ".
                _dbEscape(empty($file_image_size[1]) ? '' : $file_image_size[1]).", '".aporeplace($file_shortinfo)."', '".
                aporeplace($file_longinfo)."', '".aporeplace($file_keys)."', '".aporeplace($fileHash)."', '".
                aporeplace($file_copyright)."', '".aporeplace($file_tags)."', ".$file_granted.", ".
                $file_gallerydownload.", ".$file_sort.$fileVarsValue.","._dbEscape($file_title).", "._dbEscape($file_alt).")";
        $result = _dbQuery($sql, 'INSERT');

        if(!empty($result['INSERT_ID'])) {
            $new_fileId = $result['INSERT_ID']; //Festlegen der aktuellen File-ID
            $wcs_newfilename = ($fileExt) ? $fileHash.'.'.$fileExt : $fileHash;

            // changed for using hashed file names
            $useruploadpath = PHPWCMS_ROOT.$phpwcms["file_path"];
            $usernewfile    = $useruploadpath.$wcs_newfilename;

            if ($dir = @opendir($useruploadpath)) {
                if(!@move_uploaded_file($_FILES["file"]["tmp_name"], $usernewfile)) {
                    $file_error["upload"] = $BL['be_fprivup_err3'].' (1)';
                }
            } else {
                $oldumask = umask(0);
                if(@mkdir($useruploadpath, 0777)) {
                    if(!@move_uploaded_file($_FILES["file"]["tmp_name"], $usernewfile)) {
                        $file_error["upload"] = $BL['be_fprivup_err3'].' (2)';
                    }
                } else {
                    $file_error["upload"] = $BL['be_fprivup_err4'];
                }
                umask($oldumask);
            }
            if(is_file($usernewfile)) {
                @chmod($usernewfile, 0666);
            }
            $replaced_file_id = $file_replace && empty($file_error["upload"]) ? phpwcms_replace_file(
                $fileName,
                $file_pid,
                $new_fileId,
                $usernewfile,
                $fileExt,
                $fileType,
                $fileSize,
                empty($file_image_size[0]) ? '' : $file_image_size[0],
                empty($file_image_size[1]) ? '' : $file_image_size[1],
                $file_svg,
                $useruploadpath
            ) : 0;
            if(empty($file_error["upload"])) {
                // store tags
                if ($replaced_file_id) {
                    if ($file_tags !== '') {
                        _dbSaveCategories($file_tags, 'file', $replaced_file_id, ',');
                    }
                } else {
                    _dbSaveCategories($file_tags, 'file', $new_fileId, ',');
                }

                //after successful upload go back to clear post (form) var
                headerRedirect(PHPWCMS_URL.'phpwcms.php?'.get_token_get_string().'&do=files&f=0&uploaded=1');
            } else {
                $file_error["upload"] = str_replace('{VAL}', $phpwcms["admin_email"], $BL['be_fprivup_err6']);
                _dbQuery("DELETE FROM ".DB_PREPEND."file WHERE f_id=".$new_fileId." AND f_uid=".$_SESSION["wcs_user_id"], 'DELETE');
            }
        }
    }

    if(!ini_get('safe_mode') && function_exists('set_time_limit')) {
        set_time_limit(30);
    }
}

// Init Exif.js library
$GLOBALS['BE']['HEADER']['exif.js'] = getJavaScriptSourceLink('include/inc_js/exif.min.js');
$GLOBALS['BE']['BODY_CLOSE']['exif.js.upload'] = '<script type="text/javascript">
const exifFileInput = document.getElementById("file");
if (exifFileInput) {
    exifFileInput.onchange = function(e) {
        var iptcdata = document.getElementById("iptc-info");
        if (iptcdata) {
            iptcdata.innerHTML = "";
        }
        if (!e.target.files || !e.target.files[0]) return;
        EXIF.getData(e.target.files[0], function() {
        //alert(EXIF.pretty(this));
        var iptctags = {
            Caption: EXIF.getIptcTag(this, "caption"),
            Copyright: EXIF.getIptcTag(this, "copyright"),
            Credit: EXIF.getIptcTag(this, "credit"),
            Title: EXIF.getIptcTag(this, "headline"),
            Category: EXIF.getIptcTag(this, "category"),
            Writer: EXIF.getIptcTag(this, "captionWriter"),
            Creator: EXIF.getIptcTag(this, "byline"),
            Profession: EXIF.getIptcTag(this, "bylineTitle")
        }, iptctable = "";
        for(var a in iptctags) {
            if(iptctags.hasOwnProperty(a)) {
                if(typeof iptctags[a] === "string") {
                    var val = iptctags[a].trim();
                    if(val !== "") {
                        iptctable += \'<tr><td class="chatlist tdtop3" width="5%">\' + a + \'&nbsp;</td><td class="tdtop3">\' + val + \'</td></tr>\';
                    }
                }
            }
    }
        if(iptctable !== "") {
            iptctable = \'<table class="table table-sm mb-0" style="width:95%;border-top:1px solid #9BBECA;margin:3px 5px 0 0;">\' + iptctable + \'</table>\';
        }
        iptcdata.innerHTML = iptctable;
    });
}
</script>';

?>
<div class="row">
  <div class="col"><h1><?php echo $BL['be_fprivup_title'] ?></h1></div>
  <div class="col text-end"><a href="phpwcms.php?do=files&amp;f=0"><span aria-hidden="true"><i class="fa-solid fa-times-square fa-2x text-danger"></i></span></a></div>
</div>

<form action="phpwcms.php?do=files&amp;f=0" method="post" enctype="multipart/form-data" name="uploadfile" id="uploadfile">

  <div class="form-group row g-2 align-items-center">
    <label for="file_pid" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_ftptakeover_directory'] ?></label>
    <div class="col-sm-4">
      <select name="file_pid" id="file_pid" class="form-select form-select-sm">
        <option value="0"><?php echo $BL['be_ftptakeover_rootdir'] ?></option>
        <?php dir_menu(0, $file_pid, "+", $_SESSION["wcs_user_id"], "+"); ?>
      </select>
    </div>
  </div>

  <div class="form-group row g-2">
    <label for="file" class="col-sm-2 col-form-label text-sm-end pt-0 pt-sm-2"><?php echo $BL['be_fprivup_upload'] ?></label>
    <div class="col-sm-4">
      <!-- JS: input:file mitnehmen -->
      <div class="input-group">
        <input name="file" type="file" class="form-control" id="file" />
      </div>
      <?php if(!empty($file_error["upload"])) { ?>
        <div class="alert alert-danger d-flex align-items-start mt-2 mb-0 py-2 px-3 small" role="alert">
          <i class="fa-solid fa-exclamation-triangle me-2 mt-1 flex-shrink-0"></i>
          <div><?php echo $file_error["upload"]; ?></div>
        </div>
      <?php } ?>
      <?php if(!empty($file_error["file"])) { ?>
        <div class="alert alert-danger d-flex align-items-start mt-2 mb-0 py-2 px-3 small" role="alert">
          <i class="fa-solid fa-exclamation-triangle me-2 mt-1 flex-shrink-0"></i>
          <div><?php echo $file_error["file"]; ?></div>
        </div>
      <?php } ?>
    </div>
  </div>
<hr />
	<div class="form-group row g-2 align-items-center">
		<label for="file_iptc_as_caption" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_iptc_data'] ?></label>
		<div class="col-sm-10">
			<div class="form-check form-check-inline">
				<input class="form-check-input" name="file_iptc_as_caption" type="checkbox" id="file_iptc_as_caption" value="1"<?php if(!empty($phpwcms['iptc_as_caption'])): ?> checked="checked"<?php endif; ?> />
				<label class="form-check-label" for="file_iptc_as_caption"><?php echo $BL['be_iptc_as_caption'] ?></label>
			</div>
		</div>
		<div id="iptc-info"></div>
	</div>

		<?php if(count($phpwcms['allowed_lang']) > 1): ?>
    <ul class="nav nav-tabs" role="tablist">
      <li class="nav-item">
        <a class="nav-link active" data-bs-toggle="tab" href="#<?php echo $phpwcms['default_lang'] ?>"  title="<?php echo get_language_name($phpwcms['default_lang']) . ' ('.$BL['be_admin_tmpl_default'].')' ?>" role="tab">
          <span class="fi fi-<?php echo $phpwcms['default_lang'] ?>"></span> <?php echo $BL['be_admin_tmpl_default'] ?>
        </a>
      </li>
        <?php foreach($phpwcms['allowed_lang'] as $lang):
            $lang = strtolower($lang);
            if($lang == $phpwcms['default_lang']) {
                continue;
            }
        ?>
      <li class="nav-item">
        <a href="#<?php echo $lang ?>" data-bs-toggle="tab" title="<?php echo get_language_name($lang) ?>" class="nav-link" role="tab">
            <span class="fi fi-<?php echo $lang ?>"></span> <?php echo strtoupper($lang) ?>
        </a>
      </li>
        <?php   endforeach; ?>
    </ul>

<div class="tab-content mt-4">

<?php   endif; ?>

    <div class="tab-pane active" id="<?php echo $phpwcms['default_lang'] ?>" role="tabpanel">
      <div class="form-group row g-2 align-items-center">
        <label for="file_title" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_attr_title'] ?></label>
        <div class="col"><input name="file_title" type="text" id="file_title" class="form-control form-control-sm" maxlength="1000" value="<?php echo html($file_title) ?>" /></div>
      </div>

      <div class="form-group row g-2">
          <label for="file_longinfo" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_description'] ?></label>
          <div class="col"><textarea name="file_longinfo" cols="40" rows="4" class="form-control form-control-sm autosize" id="file_longinfo"><?php echo html($file_longinfo) ?></textarea></div>
      </div>
      <div class="form-group row g-2 align-items-center">
        <label for="file_copyright" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_copyright'] ?></label>
        <div class="col"><input name="file_copyright" type="text" id="file_copyright" class="form-control form-control-sm" maxlength="1000" value="<?php echo html($file_copyright) ?>" /></div>
      </div>
      <div class="form-group row g-2 align-items-center">
        <label for="file_alt" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_attr_alt'] ?></label>
        <div class="col"><input name="file_alt" type="text" id="file_alt" class="form-control form-control-sm" maxlength="1000" value="<?php echo html($file_alt) ?>" /></div>
      </div>
    </div>

<?php   if(count($phpwcms['allowed_lang']) > 1):

            foreach($phpwcms['allowed_lang'] as $lang):

                $lang = strtolower($lang);

                if($lang == $phpwcms['default_lang']) {
                    continue;
                }

                $file_vars[$lang] = array(
                    'longinfo' => '',
                    'copyright' => '',
                    'title' => '',
                    'alt' => ''
                );

                if(empty($file_vars[$lang]['longinfo'])) {
                    $file_vars[$lang]['longinfo'] = '';
                }
                if(empty($file_vars[$lang]['copyright'])) {
                    $file_vars[$lang]['copyright'] = '';
                }
                if(empty($file_vars[$lang]['title'])) {
                    $file_vars[$lang]['title'] = '';
                }
                if(empty($file_vars[$lang]['alt'])) {
                    $file_vars[$lang]['alt'] = '';
                }

?>

<div class="tab-pane" id="<?php echo $lang ?>" role="tabpanel">
  <div class="form-group row g-2 align-items-center">
      <label class="col-sm-2 col-form-label text-end"><?php echo $BL['be_attr_title'] ?></label>
      <div class="col"><input name="file_title_<?php echo $lang ?>" type="text" id="file_title_<?php echo $lang ?>"  class="form-control form-control-sm" maxlength="1000" value="<?php echo html($file_vars[$lang]['title']) ?>" /></div>
  </div>
  <div class="form-group row g-2">
      <label class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_description'] ?></label>
      <div class="col"><textarea name="file_longinfo_<?php echo $lang ?>" rows="4" class="form-control form-control-sm autosize" id="file_longinfo_<?php echo $lang ?>"><?php echo html($file_vars[$lang]['longinfo']) ?></textarea></div>
  </div>
  <div class="form-group row g-2 align-items-center">
      <label class="col-sm-2 col-form-label text-end"><?php echo $BL['be_copyright'] ?></label>
      <div class="col"><input name="file_copyright_<?php echo $lang ?>" type="text" id="file_copyright_<?php echo $lang ?>" class="form-control form-control-sm" maxlength="1000" value="<?php echo html($file_vars[$lang]['copyright']) ?>" /></div>
  </div>
  <div class="form-group row g-2 align-items-center">
      <label class="col-sm-2 col-form-label text-end"><?php echo $BL['be_attr_alt'] ?></label>
      <div class="col"><input name="file_alt_<?php echo $lang ?>" type="text" id="file_alt_<?php echo $lang ?>" class="form-control form-control-sm" maxlength="1000" value="<?php echo html($file_vars[$lang]['alt']) ?>" /></div>
  </div>
</div>

<?php       endforeach;
        echo '</div>';
        endif;
?>
<?php
    // List of predefined keywords (File Categories & Keys)
    $sql = "SELECT * FROM ".DB_PREPEND."filecat WHERE fcat_deleted=0 ORDER BY fcat_sort, fcat_name";
    $result = _dbQuery($sql);
    if(isset($result[0]['fcat_id'])) {
        $k_rows = '';
        foreach($result as $row) {
            if(get_filecat_childcount($row["fcat_id"])) {
                $has_error = isset($file_error["keywords"][$row["fcat_id"]]);
                $k_rows .= '<tr class="mb-2">' . LF;
                $k_rows .= '  <td class="pe-3 text-nowrap align-middle" style="width: 1%;">';
                $k_rows .= '    <label for="file_keywords_' . $row["fcat_id"] . '" class="col-form-label py-1">';
                if ($has_error) {
                    $k_rows .= '<span class="text-danger me-1"><i class="fa-solid fa-exclamation-circle"></i></span>';
                }
                $k_rows .= html($row["fcat_name"]) . '</label>';
                $k_rows .= '  </td>' . LF;
                $k_rows .= '  <td class="align-middle py-1">' . LF;
                $k_rows .= '    <select name="file_keywords[' . $row["fcat_id"] . ']" id="file_keywords_' . $row["fcat_id"] . '" class="form-select form-select-sm' . ($has_error ? ' is-invalid' : '') . '" style="max-width: 350px;">' . LF;
                $k_rows .= '      <option value="' . ($row["fcat_needed"] ? "0_".$row["fcat_needed"] : "0") . '">' . ($row["fcat_needed"] ? $BL['be_ftptakeover_needed'] : $BL['be_ftptakeover_optional']) . '</option>' . LF;

                $ksql = "SELECT * FROM ".DB_PREPEND."filekey WHERE fkey_deleted=0 AND fkey_cid=".$row["fcat_id"]." ORDER BY fkey_name";
                $kresult = _dbQuery($ksql);

                if(isset($kresult[0]['fkey_id'])) {
                    foreach($kresult as $krow) {
                        $selected = (isset($file_keywords[$row["fcat_id"]]) && $file_keywords[$row["fcat_id"]] == $krow["fkey_id"]) ? ' selected="selected"' : '';
                        $k_rows .= '      <option value="' . $krow["fkey_id"] . '"' . $selected . '>' . html($krow["fkey_name"]) . '</option>' . LF;
                    }
                }
                $k_rows .= '    </select>' . LF;
                $k_rows .= '  </td>' . LF;
                $k_rows .= '</tr>' . LF;
            }
        }

        if ($k_rows !== '') {
?>
    <div class="form-group row g-2 align-items-start mb-2">
        <label class="col-sm-2 col-form-label text-end pt-1">
            <?php echo $BL['be_ftptakeover_keywords']; ?>
        </label>
        <div class="col">
            <table class="table table-borderless table-sm mb-0 w-auto">
                <tbody>
                    <?php echo $k_rows; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php
        }
    }
    ?>


    <div class="form-group row g-2 align-items-center">
        <label for="file_shortinfo" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_ftptakeover_additional']; ?></label>
        <div class="col">
            <input name="file_shortinfo" type="text" class="form-control form-control-sm" id="file_shortinfo" value="<?php echo html($file_shortinfo); ?>" maxlength="750">
        </div>
    </div>

    <div class="form-group row g-2 align-items-center">
        <label for="file_tags_autosuggest" class="col-sm-2 col-form-label text-end">
            <?php echo $BL['be_tags']; ?> <i class="fa-solid fa-info-circle text-blue ms-1" data-bs-toggle="tooltip" title="<?php echo $BL['be_input_text_tab']; ?>"></i>
        </label>
        <div class="col">
            <input type="text" id="file_tags_autosuggest" class="form-control form-control-sm" aria-label="<?php echo html_specialchars($BL['be_tags']); ?>" />
            <input name="file_tags" type="hidden" id="file_tags" value="" />
        </div>
    </div>

    <div class="form-group row g-2 align-items-center">
        <label for="file_sort" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_sorting']; ?></label>
        <div class="col-auto">
            <input name="file_sort" type="number" id="file_sort" class="form-control form-control-sm" maxlength="10" value="<?php echo intval($file_sort); ?>" />
        </div>
    </div>

    <div class="form-group row g-2 align-items-center">
        <span class="col-sm-2 col-form-label text-end"><?php echo $BL['be_ftptakeover_status']; ?></span>
        <div class="col d-flex flex-wrap align-items-center">
            <div class="form-check form-switch me-3">
                <input class="form-check-input" name="file_aktiv" type="checkbox" role="switch" id="file_aktiv" value="1"<?php is_checked("1", $file_aktiv); ?> />
                <label class="form-check-label fw-bold" for="file_aktiv"><?php echo $BL['be_ftptakeover_active']; ?></label>
            </div>
            <div class="form-check form-switch me-3">
                <input class="form-check-input" name="file_granted" type="checkbox" role="switch" id="file_granted" value="1"<?php is_checked("1", $file_granted); ?> />
                <label class="form-check-label fw-bold" for="file_granted"><?php echo $BL['be_granted_download']; ?></label>
            </div>
            <div class="form-check form-switch me-3">
                <input class="form-check-input" name="file_public" type="checkbox" role="switch" id="file_public" value="1"<?php is_checked("1", $file_public); ?> />
                <label class="form-check-label" for="file_public"><?php echo $BL['be_ftptakeover_public']; ?></label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" name="file_gallerydownload" type="checkbox" role="switch" id="file_gallerydownload" value="1"<?php is_checked(1, $file_gallerydownload); ?> />
                <label class="form-check-label" for="file_gallerydownload"><?php echo $BL['be_gallerydownload']; ?></label>
            </div>
            <div class="form-check form-switch ms-3">
                <input class="form-check-input" name="file_replace" type="checkbox" role="switch" id="file_replace" value="1"<?php is_checked(1, $file_replace); ?> />
                <label class="form-check-label" for="file_replace"><?php echo $BL['be_file_replace']; ?></label>
            </div>
        </div>
    </div>


		<input name="file_aktion" type="hidden" id="file_aktion" value="1" />
    <input type="hidden" name="MAX_FILE_SIZE" value="<?php
			if(ini_get('post_max_size')) {
					$post_max_size = return_bytes(ini_get('post_max_size'));
					if($post_max_size < $phpwcms['file_maxsize']) {
							$phpwcms['file_maxsize'] = $post_max_size;
					}
			} else {
					$post_max_size = $phpwcms['file_maxsize'];
			}
			if(ini_get('upload_max_filesize')) {
					$upload_max_filesize = return_bytes(ini_get('upload_max_filesize'));
					if($upload_max_filesize < $phpwcms['file_maxsize']) {
							$phpwcms['file_maxsize'] = $upload_max_filesize;
					}
			} else {
					$upload_max_filesize = $phpwcms['file_maxsize'];
			}

			echo min($post_max_size, $upload_max_filesize, $phpwcms['file_maxsize']);
    ?>" />

    <div class="form-group row g-2 align-items-center mt-4 mb-0">
    	<span class="col-sm-2 col-form-label"></span>
    	<div class="col text-center text-sm-start">
				<button name="Submit" type="submit" class="btn btn-blue btn-sm" value="1"><i class="fa-solid fa-upload"></i> <?php echo $BL['be_fprivup_button'] ?></button>
				<a class="btn btn-danger btn-sm ms-3" href="phpwcms.php?do=files&amp;f=0"><i class="fa-solid fa-times"></i> <?php echo $BL['be_func_struct_close'] ?></a>
			</div>
		</div>
</form>

<script type="text/javascript">

function checkUploadFileSize(file, showAlert) {
    if (!file) return true;
    var maxBytes = parseInt($('input[name="MAX_FILE_SIZE"]').val() || 0, 10);
    if (maxBytes > 0 && file.size > maxBytes) {
        if (showAlert) {
            var fileSizeFormatted = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            var maxFormatted = (maxBytes / (1024 * 1024)).toFixed(2) + ' MB';
            var msg = <?php echo json_encode($BL['be_fprivup_err11']); ?>;
            msg = msg.replace('%s', file.name).replace('%s', fileSizeFormatted).replace('%s', maxFormatted);
            alert(msg);
        }
        return false;
    }
    return true;
}

$('input:file').change(function(e){
    if (e.target.files && e.target.files[0]) {
        var file = e.target.files[0];
        checkUploadFileSize(file, true);
    }
});

$('#uploadfile, #file_upload_form, form[name="upload_form"]').on('submit', function(e) {
    var fileInput = $('input:file')[0];
    if (fileInput && fileInput.files && fileInput.files[0]) {
        if (!checkUploadFileSize(fileInput.files[0], true)) {
            e.preventDefault();
            return false;
        }
    }
});

$(function(){
    initTomSelectTagAutosuggest('#file_tags_autosuggest', '#file_tags', 'category');
});


<?php   if(count($phpwcms['allowed_lang']) > 1): ?>

    var tab_content = $('tr.tab-content');
    var tabs        = $('td.incell-tabs a');

    tabs.click(function(event) {
        event.preventDefault();

        var $_this = $(this);

        if($_this.hasClass('active')) {
            return false;
        }

        tab_content.hide();
        tabs.removeClass('active');

        $_this.addClass('active');
        $('tr.finfo'+$_this.attr('rel')).show();

    });

<?php   endif; ?>

</script>

