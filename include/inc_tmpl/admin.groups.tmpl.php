<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

// Optimization: Load all group modkeys at once to avoid querying inside a loop
$existing_groups = array();
$sql = "SELECT group_modkey FROM ".DB_PREPEND."usergroup WHERE group_modkey != '' AND group_trash = 0";
$result = _dbQuery($sql);
if ($result) {
    foreach ($result as $row) {
        $existing_groups[$row['group_modkey']] = true;
    }
}

foreach($phpwcms['modules'] as $value) {
  if(!isset($existing_groups[$value["name"]])) {
    $data = [
        'group_name'    => $BL['modules'][$value['name']]['backend_menu'],
        'group_member'  => $admin_member_str, // all superadmins as initial members; superadmins bypass group checks anyway
        'group_value'   => $BL['be_nav_modules'].': '.$BL['modules'][$value['name']]['backend_menu'],
        'group_trash'   => 0,
        'group_active'  => 1,
        'group_modkey'  => $value["name"]
    ];

    $insert_result = _dbInsert('usergroup', $data);
    if(isset($insert_result['INSERT_ID'])) {
      echo '<div class="alert alert-success">'.html($BL['modules'][$value['name']]['backend_menu']).' '.$BL['be_admin_group_added'].'</div>';
    }
  }
}
?>

<div class="row align-items-center">
  <div class="col col-sm-auto text-center text-sm-start">
    <h1><?php echo $BL['be_subnav_admin_groups'] ;?></h1>
  </div>
  <div class="col-12 col-sm text-center text-sm-end mb-3">
    <a class="btn btn-sm btn-blue" href="phpwcms.php?do=admin&amp;p=1&amp;create_group=1" data-bs-toggle="tooltip" title="<?php echo $BL['be_admin_group_add'] ?>"><i class="fa-solid fa-plus me-1"></i> <?php echo $BL['be_admin_group_add'] ?></a>
  </div>
</div>

<!-- CREATE GROUP -->
<?php
//enym was groupid
if(isset($_GET["create_group"]) || isset($_GET["u"])) {
?>
<div class="card">
  <div class="card-header"><h2><i class="fa-solid fa-users"></i> <?php echo isset($_GET["create_group"]) ? $BL['be_admin_group_add'] : $BL['be_subnav_admin_groups'] ." ". $BL['be_cnt_guestbook_edit']; ?></h2></div>
  <div class="card-body">

<?php
  $group["id"]        = empty($_GET['u']) ? 0 : intval($_GET['u']);
  $group["name"]      = '';
  $group["member"]    = array();
  $group["value"]     = '';
  $group["trash"]     = 0;
  $group["active"]    = 1;
  $group["syskey"]    = '';

  if($group["id"]) {

      $sql = "SELECT * FROM ".DB_PREPEND."usergroup WHERE group_id=".$group["id"]." LIMIT 1";
      $result = _dbQuery($sql);
      if(isset($result[0]['group_id'])) {
          $group["name"]      = ($result[0]['group_syskey']) ? ($groupnames[$result[0]["group_syskey"]] ?? $result[0]["group_syskey"]) : $result[0]["group_name"];
          $group["member"]    = empty($result[0]["group_member"]) ? array() : explode(',', $result[0]["group_member"]);
          $group["value"]     = $result[0]["group_value"];
          $group["trash"]     = $result[0]["group_trash"];
          $group["active"]    = $result[0]["group_active"];
          $group["syskey"]    = $result[0]["group_syskey"];
      }

      $sendbutton = $BL['be_admin_fcat_button1']; //UPDATE GROUP

  } else {

      $sendbutton = $BL['be_admin_fcat_button2'];   //create group
  }

  if(!empty($_POST["group_aktion"])) {

      $group["id"]        = intval($_POST["group_id"] ?? '');
      $group["name"]      = clean_slweg($_POST["group_name"] ?? '', 250);
      $group["member"]    = isset($_POST["acat_access"]) && is_array($_POST["acat_access"] ?? []) ? implode(',', sanitize_int_array($_POST["acat_access"] ?? [])) : '';
      $group["value"]     = clean_slweg($_POST["group_value"] ?? '');
      $group["trash"]     = empty($_POST["group_trash"]) ? 0 : intval($_POST["group_trash"] ?? '');
      $group["active"]    = empty($_POST["group_active"]) ? 0 : 1;

      $existing_group = null;
      if ($group["id"]) {
          $existing_res = _dbQuery('SELECT group_syskey, group_modkey, group_active, group_trash FROM ' . DB_PREPEND . 'usergroup WHERE group_id=' . $group["id"] . ' LIMIT 1');
          $existing_group = $existing_res[0] ?? null;
      }
      $is_system_group = $existing_group !== null && (!empty($existing_group['group_syskey']) || !empty($existing_group['group_modkey']));
      $is_superadmin = !empty($_SESSION['wcs_user_admin']);

      if ($is_system_group && !$is_superadmin) {
          http_response_code(403);
          $group["error"] = 2;
      } elseif (empty($group["name"])) {
          $group["error"] = 1;
      } else {
          if ($is_system_group) {
              $group["active"] = 1;
              $group["trash"] = 0;
          }

          $data = array(
              'group_name'    => $group["name"],
              'group_member'  => $group["member"],
              'group_value'   => $group["value"],
              'group_trash'   => $group["trash"],
              'group_active'  => $group["active"]
          );

          $result = $group["id"] ? _dbUpdate('usergroup', $data, 'group_id='.$group["id"]) : _dbInsert('usergroup', $data);

          if(isset($result['AFFECTED_ROWS']) || isset($result['INSERT_ID'])) {
              headerRedirect(PHPWCMS_URL.'phpwcms.php?'.get_token_get_string().'&do=admin&p=1');
          } else {
              echo _dbError();
          }

      }

      $group["member"] = convertStringToArray($group["member"]);
  }
?>

<form action="phpwcms.php?do=admin&amp;p=1&amp;create_group=1" method="post" name="editsitestructure" id="editsitestructure" onsubmit="selectAllOptions(this.acat_access);selectAllOptions(this.acat_cp);var x = wordcount(this.acat_name.value);if(x&lt;1) {alert('<?php echo html($BL['be_admin_group_err']) ?> \n\n('+x+' words total)');this.acat_name.focus();return false;}">

	<?php if(!empty($group["error"])) { ?>
	<div class="alert alert-danger"><?php echo ($group["error"] === 2 ? html($BL['be_admin_group_system_locked']) : $BL['be_admin_usr_err'] . ': ' . $BL['be_fpriv_name']) ?></div>
	<?php } ?>

	<fieldset>
		<div class="form-group align-items-center row g-2" >
			<label for="be_fpriv_name" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_fpriv_name'] ?></label>
			<div class="col">
					<input name="group_name" class="form-control form-control-sm" id="group_name" value="<?php echo empty($group["name"]) ? '' : html($group["name"]) ?>" size="40" maxlength="250" type="text" <?php echo ($group["syskey"] ? 'readonly' : '') ?> />
			</div>
		</div>
	</fieldset>

	<fieldset>
		<div class="form-group row g-2">
				<label for="be_cnt_description" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_cnt_description'] ?></label>
				<div class="col">
					<textarea name="group_value" rows="4" class="form-control form-control-sm" id="group_value" <?php echo ($group["syskey"] ? 'readonly' : '') ?>><?php echo html($group["value"]) ?></textarea>
				</div>
		</div>
	</fieldset>

    <!-- USER RIGHTS enym.com   -->
    <div class="form-group row g-2" >
      <label for="be_selection" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_selection'] ?></label>
        <div class="col">
            <?php
            // list all available frontend users and put into temp array
            $sql = "SELECT * FROM ".DB_PREPEND."user WHERE usr_aktiv != 9 ORDER BY usr_fe, usr_name, usr_login";
            $result = _dbQuery($sql);
            $_temp_usr = array();
            if(isset($result[0]['usr_id'])) {
                foreach($result as $row) {
                    $_temp_usr[$row['usr_id']]['name'] = html($row['usr_name']);
                    $_temp_usr[$row['usr_id']]['login'] = html($row['usr_login']);
                    $_temp_usr[$row['usr_id']]['fe'] = $row['usr_fe'];
                    $_temp_usr[$row['usr_id']]['active'] = $row['usr_aktiv'];
                    $_temp_usr[$row['usr_id']]['admin'] = $row['usr_admin'];
                }
            }
            ?>
            <select name="acat_access[]" id="acat_access" size="12" multiple="multiple" class="form-select form-select-sm" onDblClick="moveSelectedOptions(document.editsitestructure.acat_access,document.editsitestructure.acat_feusers,true);">
                <?php
                if (count($_temp_usr)) {
                    // list all fe_users
                    foreach ($_temp_usr as $key => $value) {
                        if (isset($group['member']) && empty($group['error'])) {
                            if (in_array($key, $group["member"])) {
                                echo '<option value="' . $key . '"';
                                if (!$value['active']) {
                                    echo ' class="text-muted"';
                                } elseif ($value['admin']) {
                                    echo ' class="text-blue"';
                                }
                                echo '>' . trim($_temp_usr[$key]['name'] . ' (' . $_temp_usr[$key]['login'] . ')') . "</option>\n";
                                unset($_temp_usr[$key]);
                            }
                        }
                    }
                }
                ?>
            </select>
        </div>
      <div class="col-sm-auto btn-col">
          <button type="button" class="btn btn-sm btn-blue" data-bs-toggle="tooltip" title="<?php echo $BL['be_admin_struct_adduser_all']?>" onClick="moveAllOptions(document.editsitestructure.acat_feusers,document.editsitestructure.acat_access);selectAllOptions(document.editsitestructure.acat_access);"><i class="fa-solid fa-angle-double-left fa-fw" aria-hidden="true"></i></button>
          <button type="button" class="btn btn-sm btn-blue" data-bs-toggle="tooltip" title="<?php echo $BL['be_admin_struct_adduser_this']?>" onClick="moveSelectedOptions(document.editsitestructure.acat_feusers,document.editsitestructure.acat_access,true);selectAllOptions(document.editsitestructure.acat_access);"><i class="fa-solid fa-angle-left fa-fw" aria-hidden="true"></i></button>
          <button type="button" class="btn btn-sm btn-blue" data-bs-toggle="tooltip" title="<?php echo $BL['be_admin_struct_remove_this']?>" onClick="moveSelectedOptions(document.editsitestructure.acat_access,document.editsitestructure.acat_feusers,true);"><i class="fa-solid fa-angle-right fa-fw" aria-hidden="true"></i></button>
          <button type="button" class="btn btn-sm btn-blue" data-bs-toggle="tooltip" title="<?php echo $BL['be_admin_struct_remove_all']?>" onClick="moveAllOptions(document.editsitestructure.acat_access,document.editsitestructure.acat_feusers);"><i class="fa-solid fa-angle-double-right fa-fw" aria-hidden="true"></i></button>
      </div>
      <div class="col">
        <select name="acat_feusers" size="12" multiple="multiple" id="acat_feusers" class="form-select form-select-sm" onDblClick="moveSelectedOptions(document.editsitestructure.acat_feusers,document.editsitestructure.acat_access,true);selectAllOptions(document.editsitestructure.acat_access);">
            <?php
                // list all available fe_users
            if (count($_temp_usr)) {
                foreach ($_temp_usr as $key => $value) {
                    echo '<option value="' . $key . '"';
                    if (!$value['active']) {
                        echo ' class="text-muted"';
                    } elseif ($value['admin']) {
                        echo ' class="text-blue"';
                    }
                    echo '>' . trim($_temp_usr[$key]['name'] . ' (' . $_temp_usr[$key]['login'] . ')') . "</option>\n";
                }
            }
            ?>
        </select>
      </div>
      </div>
      <!-- USER RIGHTS -->
      <div class="form-group row g-2 align-items-center">
				<label for="be_ftptakeover_status" class="col-sm-2 col-form-label text-end"><?php echo $BL['be_ftptakeover_status'] ?></label>
				<div class="col">
					<div class="form-check form-switch">
						<input class="form-check-input" name="group_active" type="checkbox" role="switch" id="group_active" value="1" <?php is_checked(1, empty($group["active"]) ? 0 : $group["active"]); ?> <?php echo ($group["syskey"] ? 'disabled="disabled"' : '') ?> />
						<label for="group_active" class="form-check-label"><?php echo $BL['be_ftptakeover_active'] ?></label>
					</div>
				</div>
      </div>

	<div class="form-group row g-2 align-items-center mt-4 mb-4">
		<div class="col-sm-2"></div>
		<div class="col">
          <input name="group_id" type="hidden" id="group_id" value="<?php echo $group["id"] ?>" />
          <input name="group_aktion" type="hidden" id="group_aktion" value="1" />
          <button name="Submit" type="submit" class="btn btn-sm btn-blue" value="1"><i class="fa-solid fa-rotate"></i> <?php echo $sendbutton ?></button>
          <a href="phpwcms.php?do=admin&amp;p=1" class="btn btn-sm btn-danger ms-3"><i class="fa-solid fa-times"></i> <?php echo $BL['be_admin_fcat_exit'] ?></a>
          <input type="hidden" value="<?php echo $group["syskey"] ?>" name="group_syskey" id="group_syskey" />
    </div>
  </div>

    </form>
<?php
}
?>

<div class="card">
<div class="card-header"><h2><i class="fa-solid fa-list"></i> <?php echo $BL['be_cnt_title_overview'] ;?></h2></div>
	<div class="card-body">
	<div class="table-responsive">
	<table class="table table-sm table-hover table-valign-middle mb-0">
	<?php

    $zaehler = 0;
    if(empty($new_group_id)) {
        $new_group_id = 0;
    }
    //Liste aller Gruppen erzeugen
    $result = _dbGet('usergroup', '*', 'group_active != 9', '', 'group_syskey, group_name');
    if(isset($result[0]['group_id'])) {

        foreach($result as $grouplist) {

            $bg_class = ($zaehler % 2) ? 'bg-row-alt-light' : 'bg-row-white';
            if($grouplist["group_id"] == $new_group_id) {
                $bg_class = "bg-row-highlight-gold";
            }
            $goto = "phpwcms.php?do=admin&amp;p=1&amp;s=2&amp;u=".$grouplist["group_id"];
            $grouplist["group_name"] = ($grouplist['group_syskey']) ? ($groupnames[$grouplist["group_syskey"]] ?? $grouplist["group_syskey"]) : $grouplist["group_name"];
?>
        <tr class="hover-highlight <?php echo $bg_class ?>">
          <td width="25" align="center"><i class="fa-solid fa-users <?php echo $grouplist["group_active"] == 1 ? 'text-blue' : 'text-muted'; ?>" aria-hidden="true"></i></td>
          <td class="<?php echo $grouplist["group_active"] ? 'dir' : 'text-muted'; ?>"><a href="<?php echo $goto ?>"><?php

            $grouparray = convertStringToArray($grouplist["group_member"]);
            $total_member = empty($grouparray[0]) ? 0 : count($grouparray);

            echo $grouplist["group_name"] ? html($grouplist["group_name"]).' <span class="text-muted">('.$total_member.' '.$BL['be_cnt_rssfeed_item'].')</span>' : 'n.a.';

          ?></a></td>
          <td class="text-end text-nowrap">
            <div class="btn-group btn-group-sm" role="group" aria-label="group-actions-<?php echo $grouplist['group_id']; ?>">
            <?php if ($grouplist["group_syskey"]) {
                echo '<button type="button" class="btn fa btn-sm visible btn-success disabled" disabled aria-disabled="true" style="pointer-events: none; opacity: 0.5; min-width: 32px;" data-bs-toggle="tooltip" title="aktivieren/deaktivieren"><i class="fa-solid fa-eye fa-fw" aria-hidden="true"></i></button>';
              } else {
                echo '<button id="abtngroup'.$grouplist["group_id"].'" class="btn fa btn-sm visible '.($grouplist["group_active"]==0 ? "btn-warning" : "btn-success").'" data-id="'.$grouplist["group_id"].'" data-type="group" data-table="usergroup" data-field="group_active" data-fieldid="group_id" data-bs-toggle="tooltip" title="aktivieren/deaktivieren"><i class="fa-solid '.($grouplist["group_active"]==0 ? "fa-eye-slash" : "fa-eye").' fa-fw" aria-hidden="true"></i></button>';
              }
            ?>
            <a class="btn btn-sm btn-blue" role="button" title="<?php
                echo $BL['be_admin_group_edit'].": ".html($grouplist["group_name"])
            ?>" data-bs-toggle="tooltip" href="<?php echo $goto ?>"><i class="fa-solid fa-pencil-alt fa-fw"></i></a>
            </div>
            <?php if ($grouplist["group_syskey"]) {
            echo '<button type="button" class="btn btn-sm btn-danger ms-1 disabled" disabled aria-disabled="true" style="pointer-events: none; opacity: 0.5;" title="'.$BL['be_admin_group_ldel'].' '.html($grouplist["group_name"]).'" data-bs-toggle="tooltip"><i class="fa-regular fa-trash-alt fa-fw"></i></button>';
            } else {
            ?>
            <a class="btn btn-sm btn-danger ms-1" role="button" title="<?php echo $BL['be_admin_group_ldel']." ".html($grouplist["group_name"]); ?>" data-bs-toggle="tooltip" href="include/inc_act/act_usergroup.php?del=<?php
                echo urlencode($grouplist["group_id"].":".$grouplist["group_name"]);
            ?>" data-confirm-danger="Delete group <?php echo html($grouplist["group_name"]) ?>"><i class="fa-regular fa-trash-alt fa-fw"></i></a>
            <?php } ?></td>
        </tr>
        <?php

        }

    } else {
            echo '<tr><td colspan="3">'.$BL['be_admin_group_nogroup'].': <a href="phpwcms.php?do=admin&amp;p=1&amp;create_group=1">'.$BL['be_admin_group_add'].'</a></td></tr>';
    }
        ?>
      </table>
      </div>
  </div>
</div>

<div class="form-group text-center text-sm-end mt-3 mb-0">
  <a class="btn btn-sm btn-blue" href="phpwcms.php?do=admin&amp;p=1&amp;create_group=1" data-bs-toggle="tooltip" title="<?php echo $BL['be_admin_group_add'] ?>"><i class="fa-solid fa-plus me-1"></i> <?php echo $BL['be_admin_group_add'] ?></a>
</div>
