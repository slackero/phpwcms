<?php
$root = dirname(__DIR__, 2);
$failures = 0;
function check(bool $ok, string $message): void { global $failures; echo ($ok ? 'OK   ' : 'FAIL ') . "$message\n"; if (!$ok) $failures++; }

$setupFunc = (string)file_get_contents($root . '/setup/inc/setup.func.inc.php');
$setupCheck = (string)file_get_contents($root . '/setup/inc/setup.check.inc.php');
$step5 = (string)file_get_contents($root . '/setup/inc/step5.inc.php');
$step6 = (string)file_get_contents($root . '/setup/inc/step6.inc.php');
$updateApi = (string)file_get_contents($root . '/include/inc_lib/update/update.api.php');

check(str_contains($step5, 'name="install_mpdf"'), 'content step renders the mPDF addon checkbox');
check(str_contains($setupCheck, 'setup_install_mpdf_addon('), 'content step downloads the mPDF addon when checked');
check(str_contains($setupFunc, 'function setup_install_mpdf_addon('), 'setup exposes the mPDF addon installer');
check(str_contains($setupFunc, 'phpwcms_update_download_asset('), 'mPDF addon downloads via the allowlisted updater helper');
check(str_contains($setupFunc, 'include/vendor-mpdf/'), 'mPDF addon extracts only include/vendor-mpdf/');
check(str_contains($setupFunc, "preg_match('#(^|/)\\.\\.(/|$)#'"), 'mPDF addon rejects path traversal entries');
check(str_contains($setupFunc, "(!empty(\$val['enable_pdf']) ? 1 : 0)"), 'conf writer persists enable_pdf');
check(str_contains($step6, "setup_mpdf_result"), 'final step reports the mPDF addon result');
check(str_contains($updateApi, "defined('PHPWCMS_SETUP')"), 'updater API allows the setup context');
check(str_contains($updateApi, 'release-assets.githubusercontent.com'), 'updater API allows GitHub release asset redirects');

// Extraction behavior with synthetic archives
require_once $root . '/setup/inc/setup.func.inc.php';

$base = $root . '/tests/.tmp-mpdf-addon-' . bin2hex(random_bytes(4));
$zipDir = $base . '/zips';
@mkdir($zipDir, 0775, true);

$make_zip = static function (string $path, array $entries): void {
    $z = new ZipArchive();
    $z->open($path, ZipArchive::CREATE);
    foreach ($entries as $name => $content) {
        $z->addFromString($name, $content);
    }
    $z->close();
};

$rootA = $base . '/root-a';
@mkdir($rootA . '/include', 0775, true);
$zipA = $zipDir . '/valid.zip';
$make_zip($zipA, [
    'INSTALL-MPDF.txt' => 'note',
    'include/vendor-mpdf/autoload.php' => '<?php return true;',
    'include/vendor-mpdf/src/Mpdf.php' => '<?php class Mpdf {}',
    'unrelated.txt' => 'ignored',
]);
check(setup_extract_mpdf_zip($zipA, $rootA) === true, 'valid addon zip extracts');
check(is_file($rootA . '/include/vendor-mpdf/autoload.php'), 'extracted autoload.php present');
check(is_file($rootA . '/include/vendor-mpdf/src/Mpdf.php'), 'extracted nested file present');
check(!is_file($rootA . '/unrelated.txt'), 'unrelated zip entries are ignored');

$rootB = $base . '/root-b';
@mkdir($rootB . '/include', 0775, true);
$zipB = $zipDir . '/traversal.zip';
$make_zip($zipB, [
    'include/vendor-mpdf/autoload.php' => '<?php return true;',
    'include/vendor-mpdf/../../escaped.php' => '<?php echo 1;',
]);
check(setup_extract_mpdf_zip($zipB, $rootB) === false, 'path traversal zip is rejected');
check(!is_file($rootB . '/include/vendor-mpdf/autoload.php'), 'rejected zip installs nothing');
check(!is_file($rootB . '/escaped.php'), 'rejected zip writes nothing outside');

$rootC = $base . '/root-c';
@mkdir($rootC . '/include', 0775, true);
$zipC = $zipDir . '/no-autoload.zip';
$make_zip($zipC, ['include/vendor-mpdf/other.php' => '<?php']);
check(setup_extract_mpdf_zip($zipC, $rootC) === false, 'zip without autoload.php is rejected');

setup_remove_dir($base);

exit($failures === 0 ? 0 : 1);
