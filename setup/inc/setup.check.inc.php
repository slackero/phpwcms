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

if (isset($step)) {

    if ($step == 1 && $do) {

        $submitted_key = trim($_POST['whitelabel_key'] ?? '');
        $wl_payload    = false;
        $wl_error      = false;

        if ($submitted_key !== '') {
            $wl_payload = setup_validate_whitelabel_key($submitted_key);
            if ($wl_payload === false) {
                $wl_error = true;
            }
        }

        if ($wl_error) {
            // Invalid license key entered — stay on step 1 and report error
            $err = 1;
        } else {
            // Valid key or empty key (whitelabel license is optional)
            $phpwcms['whitelabel_key'] = $submitted_key;
            if ($submitted_key !== '') {
                $_SESSION['whitelabel_key'] = $submitted_key;
            } else {
                unset($_SESSION['whitelabel_key']);
            }

            write_conf_file($phpwcms);
            session_write_close();
            header('Location: setup.php?step=2');
            exit();
        }
    }

    if ($step == 2 && $do) {

        if(!empty($_POST['user_account'])) {

            // fine continue with step 3
            session_write_close();
            header('Location: setup.php?step=3');
            exit();
        }

        //superuser settings
        if(isset($_POST['admin_name'])) {

            $phpwcms['admin_name'] = empty($_POST['admin_name']) ? $phpwcms['admin_name'] : setup_slweg($_POST['admin_name']);
            $phpwcms['admin_user'] = empty($_POST['admin_user']) ? $phpwcms['admin_user'] : setup_slweg($_POST['admin_user']);

            $admin_pass        = (string) ($_POST['admin_pass'] ?? '');
            $admin_pass_repeat = (string) ($_POST['admin_passrepeat'] ?? '');

            if ($admin_pass === '' || $admin_pass !== $admin_pass_repeat) {
                $admin_err_pass = 1;
            } else {
                $phpwcms['admin_pass'] = password_hash(setup_slweg($admin_pass), PASSWORD_DEFAULT);
            }

            $phpwcms['admin_email'] = setup_clean_slweg($_POST['admin_email'] ?? '');

            if (empty($admin_err_pass) && empty($_SESSION['admin_save'])) {
                write_conf_file($phpwcms);
                $_SESSION['admin_save'] = 1;
            }

        }

        // main settings

        $phpwcms['db_host'] = setup_slweg($_POST['db_host']);
        $phpwcms['db_port'] = empty($_POST['db_port']) ? 3306 : (int)$_POST['db_port'];
        $phpwcms['db_user'] = setup_slweg($_POST['db_user']);
        $phpwcms['db_pass'] = setup_slweg($_POST['db_pass']);
        $phpwcms['db_table'] = setup_slweg($_POST['db_table']);
        $phpwcms['db_prepend'] = setup_normalize_table_prefix(setup_slweg($_POST['db_prepend'] ?? ''));
        $phpwcms['db_pers'] = empty($_POST['db_pers']) ? 0 : 1;

        $phpwcms['charset'] = 'utf-8'; // Fixed
        $phpwcms['db_charset'] = 'utf8mb4';

        if (!empty($_POST['default_lang'])) {
            $phpwcms['default_lang'] = setup_clean_slweg($_POST['default_lang']);
            $_collation_warning = false;
        } elseif (!empty($_POST['charset'])) {
            $phpwcms['default_lang'] = substr($_POST['charset'], 0, 2);
            $_collation_warning = false;
        } elseif (empty($phpwcms['default_lang'])) {
            $phpwcms['default_lang'] = 'en';
        }

        if (!empty($_POST['allowed_lang']) && is_array($_POST['allowed_lang'])) {
            $cleaned_allowed = [];
            foreach ($_POST['allowed_lang'] as $al) {
                $cal = setup_clean_slweg($al);
                if (!empty($cal)) {
                    $cleaned_allowed[] = $cal;
                }
            }
            if (!empty($cleaned_allowed)) {
                $phpwcms['allowed_lang'] = array_values(array_unique($cleaned_allowed));
            }
        }
        if (empty($phpwcms['allowed_lang']) || !is_array($phpwcms['allowed_lang'])) {
            $phpwcms['allowed_lang'] = [$phpwcms['default_lang']];
        }
        if (!in_array($phpwcms['default_lang'], $phpwcms['allowed_lang'], true)) {
            array_unshift($phpwcms['allowed_lang'], $phpwcms['default_lang']);
        }

        if (!empty($_POST['collation']) && preg_match('/^utf8mb4[a-zA-Z0-9_]*$/i', $_POST['collation'])) {
            $phpwcms['db_collation'] = setup_clean_slweg($_POST['collation']);
        } elseif (empty($phpwcms['db_collation'])) {
            $phpwcms['db_collation'] = 'utf8mb4_unicode_ci';
        }
        $db_sql = empty($_POST['db_sql']) ? 0 : 1;

        // do not persist anything while the admin password check failed
        if(empty($admin_err_pass)) {
            write_conf_file($phpwcms);
        }
        $err = 0;

        if(isset($_POST['dbsavesubmit'])) {

            // make db connect
            $db_host = $phpwcms['db_host'];
            if(!empty($phpwcms['db_pers']) && !str_starts_with($db_host, 'p:')) {
                $db_host = 'p:'.$db_host;
            }

            $db_error_message = '';
            $db_missing = false;
            $db_created_notice = false;

            try {
                $db = mysqli_connect(
                    $db_host,
                    $phpwcms['db_user'],
                    $phpwcms['db_pass'],
                    $phpwcms['db_table'],
                    $phpwcms['db_port']
                );
            } catch (Throwable $e) {
                $db = false;
                $db_error_message = $e->getMessage();
            }

            if (!$db) {
                // Test if server connection without database succeeds (credentials valid)
                try {
                    $server_db = mysqli_connect(
                        $db_host,
                        $phpwcms['db_user'],
                        $phpwcms['db_pass'],
                        null,
                        $phpwcms['db_port']
                    );
                } catch (Throwable $e) {
                    $server_db = false;
                }

                if ($server_db) {
                    $db_missing = true;

                    // Create database if requested or auto-create checkbox was submitted
                    if (!empty($_POST['create_database'])) {
                        $clean_db_name = preg_replace('/[^a-zA-Z0-9_\-]/', '', $phpwcms['db_table']);
                        $create_sql = 'CREATE DATABASE IF NOT EXISTS `' . $clean_db_name . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
                        if (mysqli_query($server_db, $create_sql) && mysqli_select_db($server_db, $phpwcms['db_table'])) {
                            $db = $server_db;
                            $db_error_message = '';
                            $db_missing = false;
                            $db_created_notice = true;
                        } else {
                            $db_error_message = 'Failed to create database: ' . mysqli_error($server_db);
                        }
                    }
                } elseif (empty($db_error_message)) {
                    $db_error_message = mysqli_connect_error();
                }
            }

            if($db) {

                if($result = mysqli_query($db, 'SELECT VERSION()')) {

                    if($row = mysqli_fetch_row($result)) {

                        $phpwcms['db_version'] = $row[0];
                        if(empty($admin_err_pass)) {
                            write_conf_file($phpwcms);
                        }

                    }

                    mysqli_free_result($result);

                    $_db_prefix = setup_normalize_table_prefix((string)($phpwcms['db_prepend'] ?? ''));

                    $db_current_target = ($phpwcms['db_host'] ?? '') . ':' . ($phpwcms['db_port'] ?? 3306) . '/' . ($phpwcms['db_table'] ?? '') . '/' . $_db_prefix;
                    if (!empty($_SESSION['db_target']) && $_SESSION['db_target'] !== $db_current_target) {
                        unset($_SESSION['db_tables_created'], $_SESSION['db_no_create'], $_SESSION['admin_set'], $_SESSION['admin_save']);
                    }
                    $_SESSION['db_target'] = $db_current_target;

                    if($result = mysqli_query($db, "SHOW TABLES LIKE '". mysqli_real_escape_string($db, $_db_prefix) . "_user'")) {

                        if (!empty($result->num_rows)) {
                            if (empty($_SESSION['db_tables_created']) && empty($_SESSION['admin_set'])) {
                                $_db_prepend_error = true;
                            } else {
                                $db_fine = true;
                            }
                        }
                        mysqli_free_result($result);

                    }

                } else {

                    $err = 1;
                    $_SESSION['admin_save'] = 0;
                    $_SESSION['admin_set']  = false;
                    unset($_SESSION['db_tables_created'], $_SESSION['db_no_create']);

                }

            } else {

                $err = 1;
                $_SESSION['admin_save'] = 0;
                $_SESSION['admin_set']  = false;
                unset($_SESSION['db_tables_created'], $_SESSION['db_no_create']);

            }

            // enable additional db settings like collation and charset
            if(empty($err)) {

                $db_additional = true;

                if(isset($_collation_warning) && $_collation_warning === false) {

                    $db_init = true;

                    if(isset($_POST['db_sql_hidden']) && empty($_SESSION['db_tables_created'])) {

                        if(empty($db_sql)) {

                            $_SESSION['admin_set']         = true;
                            $_SESSION['db_no_create']      = true;
                            $_SESSION['db_tables_created'] = true;
                            $db_no_create                  = true;
                            $db_fine                       = true;

                        } else {

                            // now read and display sql queries

                            $_db_prefix = setup_normalize_table_prefix((string)($phpwcms['db_prepend'] ?? ''));
                            $_db_prepend = mysqli_real_escape_string($db, $_db_prefix) . '_';

                            $sql_data = read_textfile($DOCROOT . '/setup/default_sql/phpwcms_init.sql');
                            $sql_data = $sql_data . read_textfile($DOCROOT . '/setup/default_sql/phpwcms_inserts.sql');
                            $sql_data = preg_replace("/(#|--).*.\n/", '', $sql_data );
                            $sql_data = preg_replace('/ `phpwcms_/', ' `' . $_db_prepend, $sql_data );
                            $sql_data = preg_replace('/CREATE\s+TABLE\s+(?!IF\s+NOT\s+EXISTS)/i', 'CREATE TABLE IF NOT EXISTS ', $sql_data);
                            $sql_data = str_replace("\r", '', $sql_data);
                            $sql_data = str_replace("\n\n", "\n", $sql_data);
                            $sql_data = trim($sql_data);

                            // if True create initial database
                            if(!empty($_POST['db_sql']) || isset($_POST['db_create'])) {

                                $db_create_err = [];

                                //mysqli_query($db, 'SET storage_engine=MYISAM');
                                try {
                                    if (!mysqli_query($db, "SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION,NO_AUTO_VALUE_ON_ZERO'")) {
                                        $db_create_err[] = 'SET SESSION sql_mode failed: ' . mysqli_error($db);
                                    }
                                } catch (Throwable $e) {
                                    $db_create_err[] = 'SET SESSION sql_mode failed: ' . $e->getMessage();
                                }

                                if (empty($db_create_err)) {

                                    try {
                                        mysqli_query($db, 'SET innodb_default_row_format=DYNAMIC');
                                        $set_dynamic = true;
                                    } catch (Throwable $e) {
                                        $set_dynamic = false;
                                    }

                                    if (!$set_dynamic) {
                                        try {
                                            mysqli_query($db, 'SET GLOBAL innodb_default_row_format=DYNAMIC');
                                        } catch (Throwable $e) {
                                            // we just go on
                                        }
                                    }

                                    $value  = "SET NAMES '". mysqli_real_escape_string($db, $phpwcms['db_charset'])."'";
                                    $value .= empty($phpwcms['db_collation']) ? '' : " COLLATE '".mysqli_real_escape_string($db, $phpwcms['db_collation'])."'";
                                    try {
                                        mysqli_query($db, $value);
                                    } catch (Throwable $e) {}

                                    $db_create_sql = explode(';', $sql_data);
                                    foreach($db_create_sql as $key => $value) {

                                        $value = trim($value);

                                        if(empty($value)) {
                                            unset($db_create_sql[$key]);
                                            continue;
                                        }

                                        if(!str_starts_with(strtoupper($value), 'INSERT')) {
                                            $value .= ' DEFAULT';
                                            $value .= ' CHARACTER SET '.$phpwcms['db_charset'];
                                            $value .= ' COLLATE '.$phpwcms['db_collation'];
                                        } else {
                                            $value = preg_replace('/^INSERT\s+INTO\s+/i', 'INSERT IGNORE INTO ', $value);
                                        }

                                        // send sql query safely with exception handling
                                        try {
                                            if(!mysqli_query($db, $value)) {
                                                $db_create_err[] = $value . ' [Error: ' . mysqli_error($db) . ']';
                                                unset($db_create_sql[$key]);
                                            }
                                        } catch (Throwable $e) {
                                            // Check if error is benign duplicate entry (code 1062)
                                            if ($e->getCode() !== 1062 && !str_contains($e->getMessage(), 'Duplicate entry')) {
                                                $db_create_err[] = $value . ' [Error: ' . $e->getMessage() . ']';
                                                unset($db_create_sql[$key]);
                                            }
                                        }
                                    }
                                }

                                if (empty($db_create_err)) {
                                    $_SESSION['admin_set']         = true;
                                    $_SESSION['db_tables_created'] = true;
                                    $db_fine                       = true;
                                }

                            }
                        }
                    } elseif (!empty($_SESSION['db_tables_created']) || !empty($_SESSION['admin_set'])) {
                        $db_fine = true;
                        if (!empty($_SESSION['db_no_create'])) {
                            $db_no_create = true;
                        }
                    }
                }
            }
        }
    }

    if($step == 3 && $do) {

        // validate the raw input; setup_clean_slweg() strips markup and would hide
        // why a value is rejected
        $submitted_site = (string)($_POST['site'] ?? '');
        if (trim($submitted_site) !== '' && !setup_site_url_is_valid($submitted_site)) {
            // stay on this step; the typed value is kept for redisplay and
            // nothing is written to conf.inc.php while $err is set
            $site_err = 1;
            $err      = 1;
        }
        $phpwcms['site'] = setup_clean_slweg($submitted_site);

        if (!empty($_POST['php_timezone']) && in_array($_POST['php_timezone'], DateTimeZone::listIdentifiers(), true)) {
            $phpwcms['php_timezone'] = setup_clean_slweg($_POST['php_timezone']);
        }

        $phpwcms['SMTP_FROM_EMAIL'] = setup_clean_slweg($_POST['smtp_from_email']);
        if(!$phpwcms['SMTP_FROM_EMAIL']) {
            $phpwcms['SMTP_FROM_EMAIL'] = $phpwcms['admin_email'];
        }
        $phpwcms['SMTP_FROM_NAME'] = setup_clean_slweg($_POST['smtp_from_name']);
        if(!$phpwcms['SMTP_FROM_NAME']) {
            $phpwcms['SMTP_FROM_NAME'] = 'webmaster';
        }
        $phpwcms['SMTP_HOST'] = setup_clean_slweg($_POST['smtp_host']);
        if(!$phpwcms['SMTP_HOST']) {
            $phpwcms['SMTP_HOST'] = 'localhost';
        }
        $phpwcms['SMTP_PORT'] = (int)$_POST['smtp_port'];
        if(!$phpwcms['SMTP_PORT']) {
            $phpwcms['SMTP_PORT'] = 25;
        }
        $phpwcms['SMTP_MAILER'] = setup_clean_slweg($_POST['smtp_mailer']);
        if(!$phpwcms['SMTP_MAILER']) {
            $phpwcms['SMTP_MAILER'] = 'mail';
        }
        $phpwcms['SMTP_AUTH'] = empty($_POST['smtp_auth']) ? 0 : 1;
        $phpwcms['SMTP_USER'] = setup_slweg($_POST['smtp_user']);
        $phpwcms['SMTP_PASS'] = setup_slweg($_POST['smtp_pass']);
        $phpwcms['SMTP_SECURE'] = setup_clean_slweg($_POST['smtp_secure']);
        if (isset($_POST['brand_name'])) {
            $phpwcms['brand_name'] = setup_clean_slweg($_POST['brand_name']);
            $_SESSION['brand_name'] = $phpwcms['brand_name'];
        }
        if (isset($_POST['brand_url'])) {
            $phpwcms['brand_url'] = setup_clean_slweg($_POST['brand_url']);
            $_SESSION['brand_url'] = $phpwcms['brand_url'];
        }
        if (isset($_POST['brand_copyright'])) {
            $phpwcms['brand_copyright'] = setup_clean_slweg($_POST['brand_copyright']);
            $_SESSION['brand_copyright'] = $phpwcms['brand_copyright'];
        }

        if(!$err) {
            write_conf_file($phpwcms);
            header('Location: setup.php?step=4');
            exit();
        }
    }

    if($step == 4 && $do) {

        // a partial POST must not rewrite conf.inc.php
        $paths_ok = isset($_POST['doc_root'], $_POST['root'], $_POST['file_path'], $_POST['templates'], $_POST['ftp_path']);

        $phpwcms['DOC_ROOT']       = rtrim(setup_clean_slweg($_POST['doc_root'] ?? ''), '/');
        $phpwcms['root']           = trim(setup_clean_slweg($_POST['root'] ?? ''), '/');
        $phpwcms['file_path']      = trim(setup_clean_slweg($_POST['file_path'] ?? ''), '/');
        $phpwcms['templates']      = trim(setup_clean_slweg($_POST['templates'] ?? ''), '/');
        $phpwcms['ftp_path']       = trim(setup_clean_slweg($_POST['ftp_path'] ?? ''), '/');
        if (isset($_POST['cdn_image_url'])) {
            $phpwcms['cdn_image_url'] = rtrim(setup_clean_slweg($_POST['cdn_image_url']), '/');
        }

        $phpwcms['file_path']      = ($phpwcms['file_path']) ?: 'filearchive';
        $phpwcms['templates']      = ($phpwcms['templates']) ?: 'template';
        $phpwcms['content_path']   = ($phpwcms['content_path']) ?: 'content';
        $phpwcms['cimage_path']    = ($phpwcms['cimage_path']) ?: 'images';
        $phpwcms['ftp_path']       = ($phpwcms['ftp_path']) ?: 'upload';
        $phpwcms['storage_path']   = trim(setup_clean_slweg($_POST['storage_path'] ?? '')) ?: '../phpwcms-storage';

        // private storage lives outside the document root; create it now and
        // block the installer when it cannot be created or is not writable
        $storage_err = '';
        if ($paths_ok) {
            if (!function_exists('phpwcms_storage_path')) {
                require_once dirname(__DIR__, 2) . '/include/inc_lib/storage.inc.php';
            }
            $setup_doc_root = rtrim(str_replace('\\', '/', $phpwcms['DOC_ROOT']), '/');
            if ($phpwcms['root'] !== '') {
                $setup_doc_root .= '/' . $phpwcms['root'];
            }
            $setup_storage_root = phpwcms_storage_path($phpwcms['storage_path'], $setup_doc_root);
            $storage_mode = 0700;
            if (function_exists('posix_geteuid') && is_dir($setup_doc_root)) {
                $setup_owner = @fileowner($setup_doc_root);
                if ($setup_owner !== false && $setup_owner !== posix_geteuid()) {
                    // PHP user differs from the file owner (mod_php): share the
                    // directories with the owning group instead of denying it
                    $storage_mode = 0770;
                }
            }
            foreach ([
                $setup_storage_root,
                $setup_storage_root . '/tmp',
                $setup_storage_root . '/cache',
                $setup_storage_root . '/log',
                $setup_storage_root . '/backup',
                $setup_storage_root . '/form',
            ] as $setup_dir) {
                if (!phpwcms_storage_ensure($setup_dir, $storage_mode)) {
                    $storage_err = $setup_dir;
                    break;
                }
                if ($storage_mode === 0770) {
                    // 0770 grants the PHP user's own group; share it with the
                    // group that owns the installation instead
                    $setup_group = @filegroup($setup_doc_root);
                    if ($setup_group === false || !@chgrp($setup_dir, $setup_group)) {
                        $storage_err = $setup_dir . ' (could not share it with the document root group)';
                        break;
                    }
                }
            }
            if ($storage_err !== '') {
                $paths_ok = false;
                $err = 1;
            }
        }

        if($paths_ok) {
            write_conf_file($phpwcms);
            header('Location: setup.php?step=5');
            exit();
        }
    }

    if($step == 5 && $do) {

        // a partial POST must not rewrite conf.inc.php
        $images_ok = isset($_POST['file_maxsize'], $_POST['content_width'], $_POST['img_list_width'],
            $_POST['img_list_height'], $_POST['img_prev_width'], $_POST['img_prev_height'], $_POST['max_time']);

        $phpwcms['file_maxsize']     = (int)($_POST['file_maxsize'] ?? 0);
        $phpwcms['content_width']    = (int)($_POST['content_width'] ?? 0);
        $phpwcms['img_list_width']   = (int)($_POST['img_list_width'] ?? 0);
        $phpwcms['img_list_height']  = (int)($_POST['img_list_height'] ?? 0);
        $phpwcms['img_prev_width']   = (int)($_POST['img_prev_width'] ?? 0);
        $phpwcms['img_prev_height']  = (int)($_POST['img_prev_height'] ?? 0);
        $phpwcms['max_time']         = (int)($_POST['max_time'] ?? 0);
        $phpwcms['file_maxsize']     = ($phpwcms['file_maxsize']) ?: 2097152;
        $phpwcms['content_width']    = ($phpwcms['content_width']) ?: 538;
        $phpwcms['img_list_width']   = ($phpwcms['img_list_width']) ?: 100;
        $phpwcms['img_list_height']  = ($phpwcms['img_list_height']) ?: 75;
        $phpwcms['img_prev_width']   = ($phpwcms['img_prev_width']) ?: 538;
        $phpwcms['img_prev_height']  = ($phpwcms['img_prev_height']) ?: 400;
        $phpwcms['max_time']         = ($phpwcms['max_time']) ?: 1800;

        if (isset($_POST['image_library'])) {
            $phpwcms['image_library'] = trim($_POST['image_library']);
        }
        if (isset($_POST['library_path'])) {
            $phpwcms['library_path'] = trim($_POST['library_path']);
        }
        if (isset($_POST['sharpen_level'])) {
            $phpwcms['sharpen_level'] = (int)$_POST['sharpen_level'];
        }
        if (isset($_POST['jpg_quality'])) {
            $phpwcms['jpg_quality'] = max(10, min(100, (int)$_POST['jpg_quality']));
        }
        if (isset($_POST['webp_quality'])) {
            $phpwcms['webp_quality'] = max(10, min(100, (int)$_POST['webp_quality']));
        }

        if($images_ok) {
            $phpwcms['enable_pdf'] = 0;
            if (!empty($_POST['install_mpdf'])) {
                @set_time_limit(300);
                if (function_exists('ignore_user_abort')) {
                    @ignore_user_abort(true);
                }
                $mpdf_addon = setup_install_mpdf_addon(dirname(__DIR__, 2));
                $_SESSION['setup_mpdf_result'] = $mpdf_addon;
                if ($mpdf_addon['ok']) {
                    $phpwcms['enable_pdf'] = 1;
                }
            } else {
                unset($_SESSION['setup_mpdf_result']);
            }

            require_once __DIR__ . '/setup.template_presets.inc.php';
            $template_preset_sets = setup_template_preset_sets($DOCROOT, (string)($phpwcms['templates'] ?? 'template'));
            $template_preset_selection = setup_template_preset_selection(
                $template_preset_sets,
                isset($_POST['install_presets']) && is_array($_POST['install_presets']) ? $_POST['install_presets'] : []
            );
            $_SESSION['setup_template_presets'] = $template_preset_selection;

            $template_preset_result = ['ok' => false, 'installed' => 0, 'message' => 'Template layouts were not installed: database connection failed.'];
            $preset_db_host = (string)$phpwcms['db_host'];
            if (!empty($phpwcms['db_pers']) && !str_starts_with($preset_db_host, 'p:')) {
                $preset_db_host = 'p:' . $preset_db_host;
            }
            try {
                $preset_db = mysqli_connect($preset_db_host, $phpwcms['db_user'], $phpwcms['db_pass'], $phpwcms['db_table'], $phpwcms['db_port']);
            } catch (Throwable) {
                $preset_db = false;
            }
            if ($preset_db) {
                $template_preset_result = setup_template_preset_install($preset_db, (string)($phpwcms['db_prepend'] ?? ''), $DOCROOT, $template_preset_selection, (string)($phpwcms['templates'] ?? 'template'));
                mysqli_close($preset_db);
            }
            $_SESSION['setup_template_preset_result'] = $template_preset_result;

            write_conf_file($phpwcms);
            header('Location: setup.php?step=6');
            exit();
        }
    }

}
