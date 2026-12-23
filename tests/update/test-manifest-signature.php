<?php
/**
 * Unit tests for Ed25519 detached .update-manifest signature verification.
 * Run: php8 tests/update/test-manifest-signature.php
 */

define('PHPWCMS_INCLUDE_CHECK', true);
define('PHPWCMS_ROOT', dirname(__DIR__, 2));
define('PHPWCMS_STORAGE_ROOT', sys_get_temp_dir() . '/phpwcms-sig-test/');
define('LF', "\n");

if (!function_exists('sodium_crypto_sign_keypair')) {
    echo "SKIP: ext-sodium not loaded\n";
    exit(0);
}

require_once PHPWCMS_ROOT . '/include/inc_lib/update/update.php';

$kp1 = sodium_crypto_sign_keypair();
$pub1 = base64_encode(sodium_crypto_sign_publickey($kp1));
$sec1 = sodium_crypto_sign_secretkey($kp1);

$kp2 = sodium_crypto_sign_keypair();
$pub2 = base64_encode(sodium_crypto_sign_publickey($kp2));

$manifest = hash('sha256', 'hello') . "  index.php\n";
$sig = base64_encode(sodium_crypto_sign_detached($manifest, $sec1));

$ok = 0;
function check_sig(bool $cond, string $label): void
{
    global $ok;
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $ok++;
    echo "OK   {$label}\n";
}

check_sig(phpwcms_update::verifyManifestSignature($manifest, $sig, $pub1), 'valid signature accepted');
check_sig(!phpwcms_update::verifyManifestSignature($manifest . "x\n", $sig, $pub1), 'tampered manifest rejected');
check_sig(!phpwcms_update::verifyManifestSignature($manifest, $sig, $pub2), 'wrong public key rejected');
check_sig(!phpwcms_update::verifyManifestSignature($manifest, '', $pub1), 'empty signature rejected');
check_sig(!phpwcms_update::verifyManifestSignature($manifest, null, $pub1), 'null signature rejected');
check_sig(!phpwcms_update::verifyManifestSignature($manifest, '!!!not-base64!!!', $pub1), 'invalid base64 signature rejected');
check_sig(!phpwcms_update::verifyManifestSignature($manifest, $sig, ''), 'empty public key rejected');

// Verify SKIP_FILES excludes .update-manifest.sig
check_sig(in_array('.update-manifest.sig', phpwcms_update::SKIP_FILES, true), 'SKIP_FILES includes .update-manifest.sig');

// Zip-level tests via phpwcms_update::verifyZip()
$tmpDir = PHPWCMS_ROOT . '/build/tmp-sig-test-' . bin2hex(random_bytes(4));
mkdir($tmpDir, 0700, true);
if (!defined('PHPWCMS_TEMP')) {
    define('PHPWCMS_TEMP', $tmpDir . '/');
}
try {
    $revPhp = "<?php\nconst PHPWCMS_VERSION = '2.0.1';\n";
    $zipManifest = hash('sha256', $revPhp) . "  include/inc_lib/revision/revision.php\n";
    $zipSig = base64_encode(sodium_crypto_sign_detached($zipManifest, $sec1));
    $release = ['version' => '2.0.1'];

    $makeZip = static function (string $path, string $manifestBody, ?string $signature) use ($revPhp): void {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create test zip');
        }
        $zip->addFromString('include/inc_lib/revision/revision.php', $revPhp);
        $zip->addFromString('.update-manifest', $manifestBody);
        if ($signature !== null) {
            $zip->addFromString('.update-manifest.sig', $signature);
        }
        $zip->close();
    };

    $engine = new phpwcms_update(1, '', $pub1);
    $verify = new ReflectionMethod($engine, 'verifyZip');

    $validZip = $tmpDir . '/valid.zip';
    $makeZip($validZip, $zipManifest, $zipSig);
    $parsed = $verify->invoke($engine, $validZip, $release);
    check_sig(isset($parsed['include/inc_lib/revision/revision.php']), 'verifyZip accepts valid signed zip');

    $tamperedZip = $tmpDir . '/tampered.zip';
    $makeZip($tamperedZip, $zipManifest . "\n", $zipSig);
    $rejected = false;
    try {
        $verify->invoke($engine, $tamperedZip, $release);
    } catch (RuntimeException $e) {
        $rejected = str_contains($e->getMessage(), 'signature');
    }
    check_sig($rejected, 'verifyZip rejects tampered manifest');

    $unsignedZip = $tmpDir . '/unsigned.zip';
    $makeZip($unsignedZip, $zipManifest, null);
    $rejected = false;
    try {
        $verify->invoke($engine, $unsignedZip, $release);
    } catch (RuntimeException $e) {
        $rejected = str_contains($e->getMessage(), 'signature');
    }
    check_sig($rejected, 'verifyZip rejects missing .update-manifest.sig when public key configured');
} finally {
    if (is_dir($tmpDir)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($tmpDir);
    }
}

echo "\n{$ok} checks passed\n";
