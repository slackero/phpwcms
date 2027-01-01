<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

if (!defined('PHPWCMS_SETUP')) {
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}

$_SERVER['DOCUMENT_ROOT'] = $phpwcms['DOC_ROOT'];
$phpwcms['root'] = !empty($phpwcms['root']) ? '/' . trim($phpwcms['root'], '/') : '';

?>
<h2 class="h4 text-primary fw-normal mb-3">8. Finalization &amp; Permissions Check</h2>
<p class="text-muted">Review directory permissions and finalize installation.</p>

<div class="card mb-4 border">
    <div class="card-header bg-light fw-bold">Directory Permissions</div>
    <div class="list-group list-group-flush">
        <?php
        $dir_checks = [
            'Filestorage' => $phpwcms['root'] . '/' . $phpwcms['file_path'],
            'Deleted Files' => $phpwcms['root'] . '/' . $phpwcms['file_path'] . '/can_be_deleted',
            'Templates' => $phpwcms['root'] . '/' . $phpwcms['templates'],
            'Template Languages' => $phpwcms['root'] . '/' . trim($phpwcms['templates'], '/') . '/template_lang',
            'FTP Upload' => $phpwcms['root'] . '/' . $phpwcms['ftp_path'],
            'Frontend Content' => $phpwcms['root'] . '/' . $phpwcms['content_path'],
            'Frontend Images' => $phpwcms['root'] . '/' . $phpwcms['content_path'] . '/images',
            'Frontend RSS' => $phpwcms['root'] . '/' . $phpwcms['content_path'] . '/rss',
            'Frontend Pages' => $phpwcms['root'] . '/' . $phpwcms['content_path'] . '/pages'
        ];

        // private storage sits outside the document root and keeps 0700 (or
        // 0770 when the PHP user differs from the file owner)
        if (!function_exists('phpwcms_storage_path')) {
            require_once dirname(__DIR__, 2) . '/include/inc_lib/storage.inc.php';
        }
        $storage_root_display = phpwcms_storage_path(
            (string)($phpwcms['storage_path'] ?? '../phpwcms-storage'),
            dirname(__DIR__, 2) . $phpwcms['root']
        );
        $private_mode = 0700;
        if (function_exists('posix_geteuid')) {
            $setup_owner = @fileowner(dirname(__DIR__, 2));
            if ($setup_owner !== false && $setup_owner !== posix_geteuid()) {
                $private_mode = 0770;
            }
        }
        $private_checks = [
            'Private Storage' => $storage_root_display,
            'Frontend Forms' => $storage_root_display . '/form',
            'Frontend Tmp' => $storage_root_display . '/tmp',
            'Frontend Cache' => $storage_root_display . '/cache',
            'Private Log' => $storage_root_display . '/log',
            'Private Backup' => $storage_root_display . '/backup'
        ];

        foreach ($private_checks as $label => $path) {
            $dir_checks[$label] = $path;
        }

        foreach ($dir_checks as $label => $path):
            $is_private = isset($private_checks[$label]);
            $status = check_path_status($path, $is_private);
            if ($status !== 1 && $status !== 2) {
                $status = set_chmod($path, $is_private ? $private_mode : 0775, $status, 0, $is_private);
            }
            $is_ok = ($status === 2 || $status === 1);
            ?>
            <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                <div>
                    <strong><?php echo html_specialchars($label) ?>:</strong>
                    <code><?php echo html_specialchars($path) ?></code>
                </div>
                <?php if ($is_ok): ?>
                    <span class="badge text-bg-success rounded-pill">Writable (OK)</span>
                <?php else: ?>
                    <span class="badge text-bg-danger rounded-pill">Not Writable</span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php
$this_root = dirname(__DIR__, 2);
$config_setup = read_textfile($this_root . '/setup/setup.conf.inc.php');
$result = false;

if (!is_file($this_root . '/include/config/conf.inc.php')) {
    if (
        !write_textfile($this_root . '/include/config/conf.inc.php', $config_setup)
        && !@copy($this_root . '/setup/setup.conf.inc.php', $this_root . '/include/config/conf.inc.php')
    ) {
        if (@rename($this_root . '/setup/setup.conf.inc.php', $this_root . '/include/config/conf.inc.php')) {
            $result = true;
        }
    } else {
        $result = true;
    }
}

if ($result && is_file($this_root . '/setup/setup.conf.inc.php')) {
    if (!@unlink($this_root . '/setup/setup.conf.inc.php')) {
        $existing_setup_conf = read_textfile($this_root . '/setup/setup.conf.inc.php');
        if ($existing_setup_conf && !str_contains($existing_setup_conf, '$NO_ACCESS')) {
            @write_textfile($this_root . '/setup/setup.conf.inc.php', $existing_setup_conf . "\n\$NO_ACCESS = true;\n");
        }
    }
}

// only a fresh install seeds the installation config files; re-running the
// wizard on a live install must not recreate files the admin removed
$user_config = $result
    ? write_user_config_files($this_root)
    : array('created' => array(), 'failed' => array());

@write_textfile(
    $this_root . '/setup/.htaccess',
    "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n"
);
?>

<div class="card mb-4 border">
    <div class="card-header bg-light fw-bold">Configuration Status</div>
    <div class="card-body">
        <?php if ($result): ?>
            <div class="alert alert-success"><i class="fa fa-check-circle"></i> The configuration file <code>conf.inc.php</code> was successfully written to <code>include/config/</code>.</div>
        <?php else: ?>
            <?php
            if (empty($_SESSION['setup_conf_dl_token'])) {
                $_SESSION['setup_conf_dl_token'] = bin2hex(random_bytes(32));
            }
            ?>
            <div class="alert alert-warning"><i class="fa fa-exclamation-triangle"></i> Automated configuration file writing failed. Download <a href="get_conf_file.php?token=<?php echo rawurlencode($_SESSION['setup_conf_dl_token']); ?>" class="alert-link">conf.inc.php</a> manually and place it into <code>include/config/conf.inc.php</code>.</div>
        <?php endif; ?>

        <?php if (!empty($user_config['failed'])): ?>
            <div class="alert alert-warning"><i class="fa fa-exclamation-triangle"></i> These installation config files could not be created from their templates: <?php echo implode(', ', array_map('htmlspecialchars', $user_config['failed'])); ?>. Copy <code>include/config/dist.&lt;name&gt;</code> to <code>include/config/&lt;name&gt;</code> manually and make <code>include/config/</code> writable.</div>
        <?php endif; ?>

        <?php
        if (is_file($this_root . '/.htaccess')):
            ?>
            <div class="alert alert-info">A <code>.htaccess</code> file exists in document root. Compare against <a href="../_.htaccess" target="_blank" class="alert-link">_.htaccess</a> if using rewrite URLs.</div>
        <?php
        else:
            $ht_result = false;
            if (@copy($this_root . '/_.htaccess', $this_root . '/.htaccess') || @rename($this_root . '/_.htaccess', $this_root . '/.htaccess')) {
                $ht_result = true;
            }
            if ($ht_result):
                if ($phpwcms['root'] && $htaccess = @read_textfile($this_root . '/.htaccess')) {
                    $htaccess = str_replace(['RewriteBase /', '#RewriteBase /subfolder/'], ['#RewriteBase /', 'RewriteBase /' . trim($phpwcms['root'], '/') . '/'], $htaccess);
                    write_textfile($this_root . '/.htaccess', $htaccess);
                }
                ?>
                <div class="alert alert-success mb-0"><i class="fa fa-check-circle"></i> Default <code>.htaccess</code> file successfully created in document root.</div>
            <?php else: ?>
                <div class="alert alert-warning mb-0">Failed to create <code>.htaccess</code> automatically. If using rewrite URLs, copy <code>_.htaccess</code> to <code>.htaccess</code> manually.</div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php
$mpdf_result = $_SESSION['setup_mpdf_result'] ?? null;
unset($_SESSION['setup_mpdf_result']);
if (is_array($mpdf_result)):
    $mpdf_ok = !empty($mpdf_result['ok']);
    ?>
    <div class="alert <?php echo $mpdf_ok ? 'alert-success' : 'alert-warning'; ?>">
        <i class="fa <?php echo $mpdf_ok ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
        <?php echo html_specialchars((string)($mpdf_result['message'] ?? '')); ?>
    </div>
<?php endif; ?>

<?php
$template_preset_result = $_SESSION['setup_template_preset_result'] ?? null;
unset($_SESSION['setup_template_preset_result']);
if (is_array($template_preset_result)):
    $preset_ok = !empty($template_preset_result['ok']);
    ?>
    <div class="alert <?php echo $preset_ok ? 'alert-success' : 'alert-warning'; ?>">
        <i class="fa <?php echo $preset_ok ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
        <?php echo html_specialchars((string)($template_preset_result['message'] ?? '')); ?>
    </div>
<?php endif; ?>

<div class="alert alert-danger fw-bold py-3 my-4">
    <i class="fa fa-exclamation-triangle"></i> ATTENTION: Delete or secure the <code>setup</code> directory before using phpwcms in production!
</div>

<div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
    <a href="setup.php?step=5" class="btn btn-secondary">&larr; Previous Step</a>
    <a href="../login.php" class="btn btn-success">Go to Login &rarr;</a>
</div>
