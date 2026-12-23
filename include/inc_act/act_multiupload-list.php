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
$PHPWCMS_ROOT = dirname(dirname(dirname(__FILE__)));
require_once $PHPWCMS_ROOT.'/include/config/conf.inc.php';
require_once $PHPWCMS_ROOT.'/include/inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';

if (!checkLogin('RETURN')) {
    headerRedirect('', 401);
    die('{"success":false}');
}
validate_csrf_tokens();
if (!has_admin_permission('fileupload')) {
    headerRedirect('', 403);
    die('{"success":false}');
}

// check against user's language
$BE['LANG'] = load_backend_lang(true);
?>

<div class="table-responsive">
	<table class="table table-hover table-sm align-middle mb-0">
		<thead class="table-light">
			<tr>
				<th width="40" class="text-center"><?php echo $BL['be_ftptakeover_mark'] ?></th>
				<th><?php echo $BL['be_ftptakeover_available'] ?></th>
				<th width="150" class="text-end"><?php echo $BL['be_ftptakeover_size'] ?></th>
			</tr>
		</thead>
		<tbody>
	<?php
					//Browse FTP Open Directory
					$ftp_dir = PHPWCMS_ROOT . $phpwcms['ftp_path'];
					$handle = @opendir($ftp_dir);
					$fx = 0;
					$fxsg = 0;
					if ($handle !== false) {
						while (($file = readdir($handle)) !== false) {
							$file_full = $ftp_dir . $file;
							if ($file !== '.' && $file !== '..' && !str_starts_with($file, '.') && !is_dir($file_full) && ($fxs = @filesize($file_full))) {

								$file_base64 = base64_encode($file);
								$fxsg += $fxs;
								$filename = html(makeCharsetConversion($file, 'utf-8', PHPWCMS_CHARSET));
	?>
						<tr>
							<td class="text-center align-middle"><input name="ftp_mark[<?php echo $fx ?>]" type="checkbox" id="ftp_mark_<?php echo $fx ?>" value="1" class="ftp_mark" /></td>
							<td class="align-middle"><?php echo $filename ?></td>
							<td class="text-end align-middle">
									<?php echo fsizelong($fxs) ?>
									<input name="ftp_file[<?php echo $fx ?>]" type="hidden" value="<?php echo $file_base64 ?>" />
									<input name="ftp_filename[<?php echo $fx ?>]" type="hidden" value="<?php echo $filename ?>" />
							</td>
						</tr>
	<?php
								$fx++;
							}
						}
						closedir($handle);
					}

					if(!$fx) {
	?>
						<tr>
							<td colspan="3" class="text-muted py-3 text-center"><?php echo $BL['be_ftptakeover_nofile'] ?></td>
						</tr>
	<?php
					}
	?>
		</tbody>
	<?php if($fx) { ?>
		<tfoot class="bg-light border-top">
			<tr>
				<td class="text-center align-middle"><input name="toggle" type="checkbox" id="toggle" value="1" title="<?php echo $BL['be_ftptakeover_all'] ?>" /></td>
				<td class="align-middle"><button id="delete-selected-files" type="button" class="btn btn-sm btn-danger py-1" disabled aria-disabled="true"><i class="fa-solid fa-trash-alt me-1"></i><?php echo $BL['be_delete_selected_files'] ?></button></td>
				<td class="text-end align-middle fw-bold"><?php echo fsizelong($fxsg) ?></td>
			</tr>
		</tfoot>
	<?php } ?>
	</table>
</div>

