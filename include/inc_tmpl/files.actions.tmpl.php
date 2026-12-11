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

require_once PHPWCMS_ROOT.'/include/inc_lib/files.private-usage.inc.php';

// "Search unused files" tool below: finds every file that once was used in
// article content (per f_used) but no longer is (black traffic-light
// status), so they can be reviewed and bulk-trashed in one place instead of
// having to spot the black dot while browsing folder by folder.
$unused_files_search = isset($_GET['unused']);
$unused_files = $unused_files_search ? phpwcms_get_unused_files() : array();

$file_action = array(
    'file_dir' => empty($_POST['file_dir']) ? 0 : intval($_POST['file_dir']),
    'mark' => empty($_POST['ftp_mark']) || !is_array($_POST['ftp_mark']) ? array() : $_POST['ftp_mark'],
    'newdir' => empty($_POST['file_newdir']) ? 0 : intval($_POST['file_newdir'])
);

//Get post variables
if(isset($_POST['file_action'])) {
    $file_action['action']  = intval($_POST['file_action']);
    $file_action_msg        = $BL['file_actions_msg_error'];
} else {
    $file_action['action']  = 0;
    $file_action_msg        = '';
}

$file_owner_sql = empty($_SESSION['wcs_user_admin']) ? ' AND f_uid='.intval($_SESSION['wcs_user_id']) : '';

if($file_action['action'] === 1 && $file_action["mark"]) {
    if(is_array($file_action["mark"]) && count($file_action["mark"])) {
        foreach($file_action["mark"] as $key => $value) {
            $key = intval($key);
            if($key) {
                $sql = 'UPDATE '.DB_PREPEND.'file SET f_trash=1 WHERE f_id='.$key.' AND f_kid=1'.$file_owner_sql;
                @_dbQuery($sql, 'UPDATE');
            } else {
                unset($key);
            }
        }
        $file_action_msg = $BL['file_actions_msg_delete'];
    }
} elseif($file_action['action'] === 2 && $file_action["mark"]) {
    $newdir = intval($file_action["newdir"]);
    if(phpwcms_is_valid_file_dir($newdir) && is_array($file_action["mark"]) && count($file_action["mark"])) {
        foreach($file_action["mark"] as $key => $value) {
            $key = intval($key);
            if($key) {
                $sql  = 'UPDATE '.DB_PREPEND.'file SET f_pid='.$newdir.' WHERE f_id='.$key.' AND f_kid=1'.$file_owner_sql;
                @_dbQuery($sql, 'UPDATE');
            } else {
                unset($key);
            }
        }
        $file_action_msg = $BL['file_actions_msg_move'];
    }
} elseif($file_action['action'] === 3 && $file_action["mark"]) {
    $file_action["aktiv"]   = empty($_POST["file_aktiv"]) ? 0 : 1;
    $file_action["public"]  = empty($_POST["file_public"]) ? 0 : 1;
    if(is_array($file_action["mark"]) && count($file_action["mark"])) {
        foreach($file_action["mark"] as $key => $value) {
            $key = intval($key);
            if($key) {
                $sql  = 'UPDATE '.DB_PREPEND.'file SET ';
                $sql .= "f_aktiv= " . $file_action["aktiv"] . ", ";
                $sql .= "f_public= " . $file_action["public"] . " ";
                $sql .= "WHERE f_id='".$key."' AND f_kid=1".$file_owner_sql;
                @_dbQuery($sql, 'UPDATE');
            } else {
                unset($key);
            }
        }
        $file_action_msg = $BL['file_actions_msg_status'];
    }
} elseif($file_action['action'] === 4 && $file_action["mark"]) {
    $file_action["file_user"]   = intval($_POST["file_user"]);
    $file_user_valid = $file_action["file_user"] > 0
        && _dbQuery('SELECT usr_id FROM '.DB_PREPEND.'user WHERE usr_id='.$file_action["file_user"].' AND usr_aktiv=1', 'COUNT') > 0;
    if(is_array($file_action["mark"]) && count($file_action["mark"]) && $file_user_valid) {
        foreach($file_action["mark"] as $key => $value) {
            $key = intval($key);
            if($key) {
                $sql  = 'UPDATE '.DB_PREPEND.'file SET ';
                $sql .= "f_pid=0, ";
                $sql .= "f_uid= " . $file_action["file_user"] . " ";
                $sql .= "WHERE f_id='".$key."' AND f_kid=1".$file_owner_sql;
                @_dbQuery($sql, 'UPDATE');
            } else {
                unset($key);
            }
        }
        $file_action_msg = $BL['file_actions_msg_user'];
    }
}


?>
<script type="text/javascript">
function showAction() {
    const action = document.filetakeover.file_action.value;
    const button = document.getElementById("div_button");
    const status = document.getElementById("div_status");
    const folder = document.getElementById("div_folder");
    const user = document.getElementById("div_user");

    if (button) button.style.display = action === '0' ? 'none' : 'block';
    if (folder) folder.style.display = action === '2' ? 'block' : 'none';
    if (status) status.style.display = action === '3' ? 'block' : 'none';
    if (user) user.style.display = action === '4' ? 'block' : 'none';
}
</script>

<h1 class="text-center text-sm-start"><?php echo $BL['be_nav_files'] ?></h1>

<div class="card">
  <div class="card-header"><h2><?php echo $BL['be_subnav_file_actions'] ?></h2></div>
  <div class="card-body">
    <?php if($file_action_msg) { echo '<div class="alert alert-success">'.$file_action_msg.'</div>'; } ?>

    <div class="card">
      <div class="card-body">
        <form action="phpwcms.php?do=files&amp;p=4" method="post" name="folderform" id="folderform">
            <legend><?php echo $BL['file_actions_step1'] ?></legend>
            <select name="file_dir" id="file_dir" class="form-select form-select-sm col-sm-4" onchange="submit();">
                <option value="0"><?php echo $BL['be_ftptakeover_rootdir'] ?></option>
                <?php //get folders for user
                    dir_menu(0, $file_action["file_dir"], "+", $_SESSION["wcs_user_id"], "+");
                ?>
            </select>
        </form>
      </div>
    </div>

    <form action="phpwcms.php?do=files&amp;p=4" method="post" name="filetakeover" id="filetakeover" class="mt-3">
    <input name="file_dir" type="hidden" value="<?php echo $file_action["file_dir"] ?>" />
    <div class="card">
      <div class="card-body">
        <legend><?php echo $BL['file_actions_step2'] ?></legend>
        <div class="table-responsive">
        <table class="table table-sm table-valign-middle">
          <tr bgcolor="#e3e3e3">
              <th width="35"><?php echo $BL['be_ftptakeover_mark'] ?></th>
              <th><?php echo $BL['be_ftptakeover_available'] ?></th>
              <th class="text-end"><?php echo $BL['be_ftptakeover_status'] ?>&nbsp;&nbsp;</th>
          </tr>
        <?php
        //Browse files in selected folder
        $fx = 0;
        $file_sql = "SELECT * FROM ".DB_PREPEND."file WHERE f_pid=" . $file_action["file_dir"] .
                    " AND f_trash=0 AND f_kid = 1 AND f_uid = " . $_SESSION["wcs_user_id"] . " ORDER BY f_name";
        $file_result = _dbQuery($file_sql);
        if(isset($file_result[0]['f_id'])) {

            foreach($file_result as $file_row) {
                $fxb = ($fx % 2) ? " bgColor=\"#F9FAFB\"" : "";
                $filename = PHPWCMS_CHARSET !== 'utf-8' && phpwcms_seems_utf8($file_row["f_name"]) ? makeCharsetConversion($file_row["f_name"], 'utf-8', PHPWCMS_CHARSET) : $file_row["f_name"];
                $filename = html($filename);
        ?>
          <tr<?php echo $fxb ?>>
            <td align="center"><input name="ftp_mark[<?php echo $file_row["f_id"] ?>]" type="checkbox" id="ftp_mark_<?php echo $file_row["f_id"] ?>" value="1" class="ftp_mark" /></td>
            <td><i class="fa-solid fa-file-image me-2"></i> <?php echo $filename ?></td>
            <td class="text-end text-nowrap">
                <?php
                //Icons Public/Non-Public
                echo '<div class="btn fa btn-sm visible '.($file_row["f_aktiv"]==0 ? "btn-danger" : "btn-success").' me-1 disabled"><i class="fa-solid '.($file_row["f_aktiv"]==0 ? "fa-eye-slash" : "fa-eye").' fa-fw" aria-hidden="true"></i></div>';
                echo '<div class="btn fa btn-sm public '.($file_row["f_public"]==0 ? "btn-danger" : "btn-success").' disabled"><i class="fa-solid '.($file_row["f_public"]==0 ? "fa-lock" : "fa-lock-open").' fa-fw" aria-hidden="true"></i></div>';
                 ?>&nbsp;
                <input name="ftp_fileid[<?php echo $fx ?>]" type="hidden" value="<?php echo $file_row["f_id"] ?>" />
            </td>
          </tr>
        <?php
                $fx++;
            }
        }
        if(!$fx) {
        ?>
          <tr>
            <td colspan="3">&nbsp;<?php echo $BL['file_actions_no'] ?></td>
          </tr>
        <?php } else { ?>
          <tr bgcolor="#e3e3e3">
            <td class="subnavactive text-center"><input name="toggle" type="checkbox" id="toggle" value="1" title="<?php echo $BL['be_ftptakeover_all'] ?>" /></td>
            <td colspan="2"><?php echo $BL['be_ftptakeover_all'] ?></td>
          </tr>
        <?php } ?>
        </table>
        </div>
      </div>
    </div>

    <?php
    //if files available
    if($fx) {
    ?>

    <div class="card mt-3">
      <div class="card-body">
        <legend><?php echo $BL['file_actions_step3'] ?></legend>

        <div id="div_folder" style="display: none;">
          <div class="form-group row g-2 align-items-center">
          	<div class="col-12 mb-3"><?php echo $BL['file_actions_bemfolder']; ?></div>
						<label for="file_newdir" class="col-form-label text-end"><?php echo $BL['be_ftptakeover_directory'] ?></label>
						<div class="col-sm-auto">
							<select name="file_newdir" id="file_newdir" class="form-select form-select-sm">
								<option value="0"><?php echo $BL['be_ftptakeover_rootdir'] ?></option>
								<?php dir_menu(0, 0, "+", $_SESSION["wcs_user_id"], "+"); ?>
							</select>
						</div>
					</div>
        </div>

        <div id="div_status" style="display: none;">
          <div class="form-group row g-2 align-items-center">
						<label class="col-form-label text-end"><?php echo $BL['be_ftptakeover_status'] ?></label>
						<div class="col-sm-auto">
							<div class="form-check form-switch form-check-inline">
								<input class="form-check-input" name="file_aktiv" type="checkbox" role="switch" id="file_aktiv" value="1" />
								<label class="form-check-label" for="file_aktiv"><?php echo $BL['be_ftptakeover_active'] ?></label>
							</div>
							<div class="form-check form-switch form-check-inline">
								<input class="form-check-input" name="file_public" type="checkbox" role="switch" id="file_public" value="1" />
								<label class="form-check-label" for="file_public"><?php echo $BL['be_ftptakeover_public'] ?></label>
							</div>
						</div>
					</div>
        </div>

        <div id="div_user" style="display: none;">
        	<div class="form-group row g-2 align-items-center">
          	<div class="col-12 mb-3"><?php echo $BL['file_actions_bemuser']; ?></div>
						<label for="file_user" class="col-form-label text-end"><?php echo $BL["login_username"] ?></label>
						<div class="col">
							<select name="file_user" id="file_user" class="form-select form-select-sm col-sm-4">
              <?php
                $sql = "SELECT usr_id, usr_name FROM ".DB_PREPEND."user WHERE usr_aktiv=1 AND usr_id !=".intval($_SESSION["wcs_user_id"])." ORDER BY usr_name";
                $result = _dbQuery($sql);
                if(isset($result[0]['usr_id'])) {
                  foreach($result as $row) {
                    echo "<option value='".$row['usr_id']."'>".html($row['usr_name'])."</option>\n";
                  }
                }
              ?>
              </select>
						</div>
					</div>
        </div>

				<div class="form-group align-items-center row g-2 mt-3">
					<div class="col-sm-4">
						<select name="file_action" id="file_action" class="form-select form-select-sm" onChange="showAction()">
							<option value="0">- <?php echo $BL['file_actions_pdl_empty'] ?> -</option>
							<option value="1"><?php echo $BL['file_actions_pdl_delete'] ?></option>
							<option value="2"><?php echo $BL['file_actions_pdl_move'] ?></option>
							<option value="3"><?php echo $BL['file_actions_pdl_status'] ?></option>
							<option value="4"><?php echo $BL['file_actions_pdl_user'] ?></option>
						</select>
					</div>
					<div class="col-sm-auto">
						<div id="div_button" style="display: none;"><button name="Submit" type="submit" class="btn btn-blue btn-sm ms-2" value="1"><i class="fa-solid fa-cogs me-1"></i> <?php echo $BL['file_actions_button'] ?></button></div>
          </div>
        </div>

      </div>
    </div>
    <?php } ?>
    </form>
  </div>
</div>
<?php if($fx) { ?>
<script type="text/javascript">

$('#toggle').change(function () {
  $(this).closest('form').find('input:checkbox').prop('checked', this.checked);
});
</script>
<?php } ?>


<div class="card mb-3">
  <div class="card-header"><h2><?php echo $BL['file_actions_unused_title'] ?></h2></div>
  <div class="card-body">
    <?php if (!$unused_files_search) { ?>

      <p><?php echo $BL['file_actions_unused_intro'] ?></p>
      <a href="phpwcms.php?do=files&amp;p=4&amp;unused=1" class="btn btn-sm btn-blue">
        <i class="fa-solid fa-magnifying-glass me-1" aria-hidden="true"></i> <?php echo html($BL['file_actions_unused_search']) ?>
      </a>

    <?php } else { ?>

      <?php if (empty($unused_files)) { ?>

        <div class="alert alert-info mb-0"><?php echo $BL['file_actions_unused_none'] ?></div>

      <?php } else { ?>

        <div class="table-responsive">
        <table class="table table-sm table-valign-middle" id="unused-files-list">
          <thead>
          <tr>
              <th><?php echo $BL['be_ftptakeover_available'] ?></th>
              <th><?php echo $BL['file_actions_unused_col_dir'] ?></th>
              <th class="text-end"><?php echo $BL['be_func_struct_more_action'] ?></th>
          </tr>
          </thead>
        <?php foreach ($unused_files as $file_row) {
            $file_id  = intval($file_row["f_id"]);
            $filename = PHPWCMS_CHARSET !== 'utf-8' && phpwcms_seems_utf8($file_row["f_name"]) ? makeCharsetConversion($file_row["f_name"], 'utf-8', PHPWCMS_CHARSET) : $file_row["f_name"];
            $filename = html($filename);
        ?>
          <tr data-file-id="<?php echo $file_id ?>">
            <td><?php echo phpwcms_render_file_usage_indicator($file_row['f_traffic_light']); ?><?php echo $filename ?></td>
            <td class="text-muted"><?php echo $file_row["f_dirname"] !== null && $file_row["f_dirname"] !== '' ? html($file_row["f_dirname"]) : html($BL['ROOT_DIR']) ?></td>
            <td class="text-end text-nowrap px-0">
              <div class="btn-group btn-group-sm">
                <a class="btn btn-sm btn-blue dropdown-toggle" role="button" href="#" id="dropdownUnused<?php echo $file_id ?>" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><?php echo $BL['be_func_struct_more_action'] ?></a>
                <div class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownUnused<?php echo $file_id ?>">
                  <h6 class="dropdown-header mb-1 pb-0"><?php echo $filename ?></h6>
                  <div class="dropdown-item-text text-muted mt-0 pt-0"><i class="fa-solid fa-circle fa-fw ms-1 me-1 text-body" aria-hidden="true"></i><small><?php echo html($file_row['f_traffic_light']['label']) ?></small></div>
                  <div class="dropdown-divider"></div>
                  <?php if (!empty($file_row['f_traffic_light']['inuse'])) { ?>
                  <div class="dropdown-item disabled text-muted"><i class="ms-1 fa-regular fa-trash-alt fa-fw" aria-hidden="true" data-bs-toggle="tooltip" title="<?php echo html($BL['be_fusage_nodelete']) ?>"></i> <?php echo $BL['be_fprivfunc_movetrash'] ?></div>
                  <?php } else {
                      $confirm_msg = $BL['be_fprivfunc_jsmovetrash1'] . "\n[" . $filename . "]\n" . $BL['be_fprivfunc_jsmovetrash2'];
                  ?>
                  <a class="dropdown-item" href="include/inc_act/act_file.php?trash=<?php echo $file_id ?>%7C1" data-bs-toggle="tooltip" title="<?php echo html($BL['be_fprivfunc_movetrash']) ?>: <?php echo $filename ?>" data-confirm-danger="<?php echo html_specialchars($confirm_msg) ?>"><i class="ms-1 fa-regular fa-trash-alt fa-fw" aria-hidden="true"></i> <?php echo $BL['be_fprivfunc_movetrash'] ?></a>
                  <?php } ?>
                </div>
              </div>
            </td>
          </tr>
        <?php } ?>
        </table>
        </div>

      <?php } ?>

      <a href="phpwcms.php?do=files&amp;p=4" class="btn btn-sm btn-outline-secondary mt-2"><?php echo html($BL['file_actions_unused_back']) ?></a>

    <?php } ?>
  </div>
</div>


