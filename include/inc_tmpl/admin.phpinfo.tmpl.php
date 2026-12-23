<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 **/

// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}

// Capture phpinfo output
ob_start();
phpinfo();
$phpinfo_raw = ob_get_clean();

$style = '';
if (preg_match('/<style type="text\/css">(.*?)<\/style>/s', $phpinfo_raw, $matches)) {
    $style = $matches[1];
}

$body = '';
if (preg_match('/<body>(.*?)<\/body>/s', $phpinfo_raw, $matches)) {
    $body = $matches[1];
} else {
    $body = '<div class="alert alert-warning">Could not parse phpinfo() output body.</div>';
}
?>

<style>
.phpinfo-wrapper {
    font-family: sans-serif;
    color: #333;
    overflow-x: auto;
    font-size: 1.1rem;
    margin-top: -1.1rem;
}
.phpinfo-wrapper td, .phpinfo-wrapper th {
    font-size: 0.95rem !important;
}
.phpinfo-wrapper h1 {
    font-size: 2.2rem !important;
}
.phpinfo-wrapper h2 {
    font-size: 1.6rem !important;
    margin-bottom: -.5rem;
    font-weight: bold;
}
.phpinfo-wrapper {
    <?php echo $style; ?>
}
/* Override potential global leaks */
.phpinfo-wrapper body {
    background-color: transparent;
}
.phpinfo-wrapper a:link {
    color: var(--pw-link-color);
    text-decoration: none;
    background-color: transparent;
}
.phpinfo-wrapper hr {
    width: 100%;
    background-color: #cccccc;
    border: 0px;
    height: 1px;
    color: #333333;
}
.phpinfo-wrapper table {
    width: 100%;
    table-layout: fixed;
    word-wrap: break-word;
}
[data-bs-theme="dark"] .phpinfo-wrapper {
    color: var(--bs-body-color);
}
[data-bs-theme="dark"] .phpinfo-wrapper td,
[data-bs-theme="dark"] .phpinfo-wrapper th {
    border-color: var(--bs-border-color);
}
[data-bs-theme="dark"] .phpinfo-wrapper .e {
    background-color: #2c3e50;
    color: #e6edf3;
}
[data-bs-theme="dark"] .phpinfo-wrapper .v {
    background-color: var(--bs-body-bg);
    color: var(--bs-body-color);
}
[data-bs-theme="dark"] .phpinfo-wrapper .h {
    background-color: #1f3347;
    color: #e6edf3;
}
[data-bs-theme="dark"] .phpinfo-wrapper hr {
    background-color: var(--bs-border-color);
    color: var(--bs-border-color);
}
</style>

<div class="phpinfo-wrapper">
    <?php echo $body; ?>
</div>
