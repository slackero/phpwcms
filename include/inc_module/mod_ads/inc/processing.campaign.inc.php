<?php
/**
 * phpwcms content management system
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 * @link http://www.phpwcms.org
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

// try

if (isset($_GET['edit'])) {
    $plugin['id'] = intval($_GET['edit']);
} else {
    $plugin['id'] = 0;
}

// process post form
if (isset($_POST['adcampaign_title'])) {
    $plugin['data'] = array(
        'adcampaign_id' => intval($_POST['adcampaign_id'] ?? ''),
        'adcampaign_title' => clean_slweg($_POST['adcampaign_title'] ?? ''),
        'adcampaign_created' => date('Y-m-d H:i:s'),
        'adcampaign_changed' => date('Y-m-d H:i:s'),
        'adcampaign_comment' => clean_slweg($_POST['adcampaign_comment'] ?? ''),
        'adcampaign_data' => array(
            'width' => intval($_POST['adcampaign_width'] ?? ''),
            'height' => intval($_POST['adcampaign_height'] ?? ''),
            'unique' => empty($_POST['adcampaign_unique']) ? 0 : 1,
            'url' => clean_slweg($_POST['adcampaign_url'] ?? ''),
            'target' => clean_slweg($_POST['adcampaign_target'] ?? ''),
            'image' => isset($_POST['adcampaign_image']) ? clean_slweg($_POST['adcampaign_image'] ?? '') : '',
            'flash' => isset($_POST['adcampaign_flash']) ? clean_slweg($_POST['adcampaign_flash'] ?? '') : '',
            'html' => slweg($_POST['adcampaign_html'] ?? ''),
            'alt_text' => clean_slweg($_POST['adcampaign_alt_text'] ?? ''),
            'title_text' => clean_slweg($_POST['adcampaign_title_text'] ?? ''),
            'css' => isset($_POST['adcampaign_css']) ? clean_slweg($_POST['adcampaign_css'] ?? '') : '',
            'bgcolor' => clean_slweg($_POST['adcampaign_bgcolor'] ?? ''),
            'bordercolor' => clean_slweg($_POST['adcampaign_bordercolor'] ?? ''),
            'flashversion' => isset($_POST['adcampaign_flashversion']) ? clean_slweg($_POST['adcampaign_flashversion'] ?? '') : '',
        ),
        'adcampaign_status' => empty($_POST['adcampaign_status']) ? 0 : 1,
        'adcampaign_date_start' => clean_slweg($_POST['adcampaign_date_start'] ?? ''),
        'adcampaign_date_end' => clean_slweg($_POST['adcampaign_date_end'] ?? ''),
        'adcampaign_time_start' => clean_slweg($_POST['adcampaign_time_start'] ?? ''),
        'adcampaign_time_end' => clean_slweg($_POST['adcampaign_time_end'] ?? ''),
        'adcampaign_type' => empty($_POST['adcampaign_type']) ? 0 : intval($_POST['adcampaign_type'] ?? ''),
        'adcampaign_place' => intval($_POST['adcampaign_place'] ?? ''),
        'adcampaign_maxview' => intval($_POST['adcampaign_max_views'] ?? ''),
        'adcampaign_maxclick' => intval($_POST['adcampaign_max_click'] ?? ''),
        'adcampaign_maxviewuser' => intval($_POST['adcampaign_max_viewuser'] ?? ''),
        'adcampaign_duplicate' => empty($_POST['adcampaign_duplicate']) ? 0 : 1,
    );

    if (empty($plugin['data']['adcampaign_data']['flashversion'])) {
        $plugin['data']['adcampaign_data']['flashversion'] = '7';
    }

    if ($plugin['data']['adcampaign_type'] > 4) {
        $plugin['data']['adcampaign_type'] = 0;
    }

    // clean up date/time
    include_once $phpwcms['modules'][$module]['path'] . 'inc/processing.datetime.inc.php';

    if (empty($plugin['data']['adcampaign_title'])) {

        $plugin['error']['adcampaign_title'] = 1;
    }

    $ads_htaccess = "<FilesMatch \"(?i)\\.(php[0-9]?|phtml|pht|phar|phps|pl|py|cgi|sh|htaccess)$\">\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n</FilesMatch>\n";

    // handle media upload
    if ($plugin['data']['adcampaign_id'] && !empty($_FILES['adcampaign_upload_image']['name'])) {
        // image upload
        $plugin['data']['upload'] = saveUploadedFile('adcampaign_upload_image', PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/', '', '1,2,3,18', '1,4');
        if ($plugin['data']['upload']['status']) {
            $plugin['data']['adcampaign_data']['image'] = $plugin['data']['upload']['rename'];
            if (!is_file(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess')) {
                @file_put_contents(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess', $ads_htaccess);
            }
            unset($_POST['save']);
        } else {
            $plugin['error']['image'] = $plugin['data']['upload']['error'];
        }
    }
    if ($plugin['data']['adcampaign_id'] && !empty($_FILES['adcampaign_upload_video']['name'])) {
        // video upload (mp4, webm)
        $plugin['data']['upload'] = saveUploadedFile('adcampaign_upload_video', PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/', 'mp4,webm', '', '1,4');
        if ($plugin['data']['upload']['status']) {
            $plugin['data']['adcampaign_data']['video'] = $plugin['data']['upload']['rename'];
            if (!is_file(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess')) {
                @file_put_contents(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess', $ads_htaccess);
            }
            unset($_POST['save']);
        } else {
            $plugin['error']['video'] = $plugin['data']['upload']['error'];
        }
    }
    if ($plugin['data']['adcampaign_id'] && !empty($_FILES['adcampaign_upload_html5']['name'])) {
        // html5 zip bundle upload
        $plugin['data']['upload'] = saveUploadedFile('adcampaign_upload_html5', PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/', 'zip', '', '1,4');
        if ($plugin['data']['upload']['status']) {
            $target_dir = PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/';
            $zip_file = $target_dir . $plugin['data']['upload']['rename'];
            $html5_folder = cut_ext($plugin['data']['upload']['rename']);
            $extract_path = $target_dir . $html5_folder;
            $allowed_ext = ['html', 'htm', 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'woff2', 'json', 'svg'];
            $max_entries = 200;
            $max_total_bytes = 20 * 1024 * 1024;
            $extract_error = '';
            $index_html_name = '';

            if (class_exists('ZipArchive')) {
                $zip = new ZipArchive();
                if ($zip->open($zip_file) === true) {
                    $num_files = $zip->numFiles;
                    if ($num_files > $max_entries) {
                        $extract_error = sprintf($BLM['html5_err_max_files'], $max_entries);
                    } else {
                        $total_bytes = 0;
                        $valid_entries = [];
                        for ($i = 0; $i < $num_files; $i++) {
                            $stat = $zip->statIndex($i);
                            if ($stat === false || !isset($stat['name'])) {
                                continue;
                            }
                            $entry_name = $stat['name'];
                            if (str_contains($entry_name, "\0") || str_contains($entry_name, '\\') || str_starts_with($entry_name, '/') || preg_match('/^[a-zA-Z]:/', $entry_name)) {
                                $extract_error = $BLM['html5_err_invalid_path'];
                                break;
                            }
                            $segments = explode('/', $entry_name);
                            if (in_array('..', $segments, true)) {
                                $extract_error = $BLM['html5_err_path_traversal'];
                                break;
                            }
                            $opsys = 0;
                            $ext_attr = 0;
                            if ($zip->getExternalAttributesIndex($i, $opsys, $ext_attr) && $opsys === ZipArchive::OPSYS_UNIX && (($ext_attr >> 16) & 0170000) === 0120000) {
                                $extract_error = $BLM['html5_err_symlink'];
                                break;
                            }
                            if (str_ends_with($entry_name, '/')) {
                                continue;
                            }
                            $basename = basename($entry_name);
                            if (strtolower($basename) === '.htaccess') {
                                $extract_error = $BLM['html5_err_htaccess'];
                                break;
                            }
                            $ext = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
                            if (!in_array($ext, $allowed_ext, true)) {
                                continue;
                            }
                            $total_bytes += (int)($stat['size'] ?? 0);
                            if ($total_bytes > $max_total_bytes) {
                                $extract_error = $BLM['html5_err_max_size'];
                                break;
                            }
                            $valid_entries[] = ['index' => $i, 'name' => $entry_name, 'ext' => $ext];
                        }

                        if ($extract_error === '') {
                            @_mkdir($extract_path);
                            $real_base = realpath($extract_path);
                            $svg_sanitizer = null;
                            $rejected_svgs = [];
                            $written_bytes = 0;
                            if ($real_base !== false) {
                                foreach ($valid_entries as $entry) {
                                    $remaining_bytes = $max_total_bytes - $written_bytes;
                                    $stream = $zip->getStreamIndex($entry['index']);
                                    if ($stream === false) {
                                        continue;
                                    }
                                    $content = '';
                                    $empty_reads = 0;
                                    while (!feof($stream) && strlen($content) <= $remaining_bytes) {
                                        $chunk = fread($stream, min(8192, $remaining_bytes + 1 - strlen($content)));
                                        if ($chunk === false) {
                                            break;
                                        }
                                        if ($chunk === '') {
                                            if (feof($stream) || ++$empty_reads > 1) {
                                                break;
                                            }
                                            continue;
                                        }
                                        $empty_reads = 0;
                                        $content .= $chunk;
                                    }
                                    fclose($stream);
                                    if (strlen($content) > $remaining_bytes) {
                                        $extract_error = $BLM['html5_err_max_size'];
                                        break;
                                    }
                                    $written_bytes += strlen($content);
                                    if ($entry['ext'] === 'svg') {
                                        if ($svg_sanitizer === null && class_exists('\enshrined\svgSanitize\Sanitizer')) {
                                            $svg_sanitizer = new \enshrined\svgSanitize\Sanitizer();
                                            $svg_sanitizer->removeRemoteReferences(true);
                                        }
                                        if ($svg_sanitizer === null) {
                                            $rejected_svgs[] = basename($entry['name']);
                                            continue;
                                        }
                                        $sanitized = $svg_sanitizer->sanitize($content);
                                        if ($sanitized === false || $sanitized === '') {
                                            $rejected_svgs[] = basename($entry['name']);
                                            continue;
                                        }
                                        $content = $sanitized;
                                    }
                                    $dest_file = $real_base . '/' . ltrim($entry['name'], '/');
                                    $dest_dir = dirname($dest_file);
                                    if (!is_dir($dest_dir)) {
                                        @_mkdir($dest_dir);
                                    }
                                    $real_dest_dir = realpath($dest_dir);
                                    if ($real_dest_dir !== false && ($real_dest_dir === $real_base || str_starts_with($real_dest_dir, $real_base . DIRECTORY_SEPARATOR))) {
                                        if (@file_put_contents($real_dest_dir . '/' . basename($dest_file), $content) !== false && strtolower(ltrim($entry['name'], '/')) === 'index.html') {
                                            $index_html_name = ltrim($entry['name'], '/');
                                        }
                                    }
                                }
                            }
                            if ($extract_error === '' && $rejected_svgs) {
                                $extract_error = sprintf($BLM['html5_err_svg_rejected'], implode(', ', $rejected_svgs));
                            } elseif ($extract_error === '' && $index_html_name === '') {
                                $extract_error = $BLM['html5_err_no_index'];
                            }
                        }
                    }
                    $zip->close();
                } else {
                    $extract_error = $BLM['html5_err_open_failed'];
                }
            } else {
                $extract_error = $BLM['html5_err_no_zip'];
            }
            @unlink($zip_file);
            if ($extract_error !== '') {
                if (is_dir($extract_path)) {
                    $rm_it = new RecursiveIteratorIterator(
                        new RecursiveDirectoryIterator($extract_path, FilesystemIterator::SKIP_DOTS),
                        RecursiveIteratorIterator::CHILD_FIRST
                    );
                    foreach ($rm_it as $rm_item) {
                        if ($rm_item->isDir() && !$rm_item->isLink()) {
                            @rmdir($rm_item->getPathname());
                        } else {
                            @unlink($rm_item->getPathname());
                        }
                    }
                    @rmdir($extract_path);
                }
                $plugin['error']['html5'] = $extract_error;
            } else {
                $plugin['data']['adcampaign_data']['html5'] = $html5_folder . '/' . $index_html_name;
                if (!is_file(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess')) {
                    @file_put_contents(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess', $ads_htaccess);
                }
                unset($_POST['save']);
            }
        } else {
            $plugin['error']['html5'] = $plugin['data']['upload']['error'];
        }
    }
    if ($plugin['data']['adcampaign_id'] && !empty($_FILES['adcampaign_upload_css']['name'])) {
        // css upload
        $plugin['data']['upload'] = saveUploadedFile('adcampaign_upload_css', PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/', 'css', '', '1,4');
        if ($plugin['data']['upload']['status']) {
            $plugin['data']['adcampaign_data']['css'] = $plugin['data']['upload']['rename'];
            if (!is_file(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess')) {
                @file_put_contents(PHPWCMS_CONTENT . PHPWCMS_ADS_DIR . '/' . $plugin['data']['adcampaign_id'] . '/.htaccess', $ads_htaccess);
            }
            unset($_POST['save']);
        } else {
            $plugin['error']['css'] = $plugin['data']['upload']['error'];
        }
    }

    if (!isset($plugin['error'])) {
        if ($plugin['data']['adcampaign_duplicate']) {
            $plugin['data']['adcampaign_id'] = 0;
        }

        if ($plugin['data']['adcampaign_id']) {
            // UPDATE
            $sql = 'UPDATE ' . DB_PREPEND . 'ads_campaign SET ';
            $sql .= "adcampaign_changed='" . aporeplace($plugin['data']['adcampaign_changed']) . "', ";
            $sql .= "adcampaign_status=" . $plugin['data']['adcampaign_status'] . ", ";
            $sql .= "adcampaign_title='" . aporeplace($plugin['data']['adcampaign_title']) . "', ";
            $sql .= "adcampaign_comment='" . aporeplace($plugin['data']['adcampaign_comment']) . "', ";
            $sql .= "adcampaign_datestart=" . _dbEscape(empty($plugin['data']['adcampaign_datestart']) ? null : $plugin['data']['adcampaign_datestart']) . ", ";
            $sql .= "adcampaign_dateend=" . _dbEscape(empty($plugin['data']['adcampaign_dateend']) ? null : $plugin['data']['adcampaign_dateend']) . ", ";
            $sql .= "adcampaign_maxview=" . $plugin['data']['adcampaign_maxview'] . ", ";
            $sql .= "adcampaign_maxclick=" . $plugin['data']['adcampaign_maxclick'] . ", ";
            $sql .= "adcampaign_maxviewuser=" . $plugin['data']['adcampaign_maxviewuser'] . ", ";
            $sql .= "adcampaign_type=" . $plugin['data']['adcampaign_type'] . ", ";
            $sql .= "adcampaign_place=" . $plugin['data']['adcampaign_place'] . ", ";
            $sql .= "adcampaign_data='" . aporeplace(serialize($plugin['data']['adcampaign_data'])) . "' ";
            $sql .= "WHERE adcampaign_id=" . $plugin['data']['adcampaign_id'];

            if (@_dbQuery($sql, 'UPDATE')) {
                if (isset($_POST['save'])) {
                    headerRedirect(decode_entities(MODULE_HREF) . '&listcampaign=1');
                }
            } else {
                $plugin['error']['update'] = _dbError();
            }
        } else {
            // INSERT
            $sql = 'INSERT INTO ' . DB_PREPEND . 'ads_campaign (';
            $sql .= "   adcampaign_created, adcampaign_changed, adcampaign_status, adcampaign_title, ";
            $sql .= "   adcampaign_comment, adcampaign_datestart, adcampaign_dateend, ";
            $sql .= "   adcampaign_maxview, adcampaign_maxclick, adcampaign_maxviewuser, ";
            $sql .= "   adcampaign_type, adcampaign_place, adcampaign_data";
            $sql .= ') VALUES (';
            $sql .= "   '" . aporeplace($plugin['data']['adcampaign_created']) . "', ";
            $sql .= "   '" . aporeplace($plugin['data']['adcampaign_changed']) . "', ";
            $sql .= $plugin['data']['adcampaign_status'] . ", ";
            $sql .= "   '" . aporeplace($plugin['data']['adcampaign_title']) . "', ";
            $sql .= "   '" . aporeplace($plugin['data']['adcampaign_comment']) . "', ";
            $sql .= "   " . _dbEscape(empty($plugin['data']['adcampaign_datestart']) ? null : $plugin['data']['adcampaign_datestart']) . ", ";
            $sql .= "   " . _dbEscape(empty($plugin['data']['adcampaign_dateend']) ? null : $plugin['data']['adcampaign_dateend']) . ", ";
            $sql .= $plugin['data']['adcampaign_maxview'] . ", ";
            $sql .= $plugin['data']['adcampaign_maxclick'] . ", ";
            $sql .= $plugin['data']['adcampaign_maxviewuser'] . ", ";
            $sql .= $plugin['data']['adcampaign_type'] . ", ";
            $sql .= $plugin['data']['adcampaign_place'] . ", ";
            $sql .= "   '" . aporeplace(serialize($plugin['data']['adcampaign_data'])) . "'";
            $sql .= ')';

            if ($plugin_new_id = @_dbQuery($sql, 'INSERT')) {
                if (isset($_POST['save'])) {
                    headerRedirect(decode_entities(MODULE_HREF) . '&listcampaign=1');
                } elseif (!empty($plugin_new_id['INSERT_ID'])) {
                    headerRedirect(decode_entities(MODULE_HREF) . '&campaign=1&edit=' . $plugin_new_id['INSERT_ID']);
                }
            } else {
                $plugin['error']['update'] = _dbError();
            }
        }
    }
}

// try to read entry from database
if ($plugin['id'] && !isset($plugin['error'])) {
    $sql = 'SELECT *,';
    $sql .= "DATE_FORMAT(adcampaign_datestart, '%d" . $BLM['date_delimiter'] . "%m" . $BLM['date_delimiter'] . "%Y') AS adcampaign_date_start, ";
    $sql .= "DATE_FORMAT(adcampaign_dateend,   '%d" . $BLM['date_delimiter'] . "%m" . $BLM['date_delimiter'] . "%Y') AS adcampaign_date_end, ";
    $sql .= "DATE_FORMAT(adcampaign_datestart, '%H:%i') AS adcampaign_time_start, ";
    $sql .= "DATE_FORMAT(adcampaign_dateend,   '%H:%i') AS adcampaign_time_end ";
    $sql .= 'FROM ' . DB_PREPEND . 'ads_campaign WHERE adcampaign_id=' . $plugin['id'];
    $plugin['data'] = _dbQuery($sql);
    $plugin['data'] = $plugin['data'][0];
    $plugin['data']['adcampaign_data'] = @unserialize($plugin['data']['adcampaign_data'], ['allowed_classes' => false]);
    if (!is_array($plugin['data']['adcampaign_data'])) {
        $plugin['data']['adcampaign_data'] = array(
            'unique' => 0,
            'width' => '',
            'height' => '',
            'url' => '',
            'target' => '_blank',
            'image' => '',
            'video' => '',
            'html5' => '',
            'flash' => '',
            'html' => '',
            'alt_text' => '',
            'title_text' => '',
            'css' => '',
            'bgcolor' => '',
            'bordercolor' => '',
        );
    }
}

// default values
if (empty($plugin['data'])) {
    $plugin['data'] = array(
        'adcampaign_id' => 0,
        'adcampaign_title' => '',
        'adcampaign_created' => '',
        'adcampaign_changed' => date('Y-m-d H:i:s'),
        'adcampaign_comment' => '',
        'adcampaign_data' => array(
            'unique' => 0,
            'width' => '',
            'height' => '',
            'url' => '',
            'target' => '_blank',
            'image' => '',
            'video' => '',
            'html5' => '',
            'flash' => '',
            'html' => '',
            'alt_text' => '',
            'title_text' => '',
            'css' => '',
            'bgcolor' => '',
            'bordercolor' => '',
        ),
        'adcampaign_status' => 0,
        'adcampaign_date_start' => '',
        'adcampaign_date_end' => '',
        'adcampaign_time_start' => '00:00',
        'adcampaign_time_end' => '23:59',
        'adcampaign_place' => 0,
        'adcampaign_type' => 0,
        'adcampaign_maxview' => 0,
        'adcampaign_maxclick' => 0,
        'adcampaign_maxviewuser' => 0,
    );
}
