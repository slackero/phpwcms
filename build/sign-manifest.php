<?php
/**
 * Generate an Ed25519 signing keypair or sign a phpwcms .update-manifest file.
 *
 * Usage:
 *   php build/sign-manifest.php --generate-keypair
 *   PHPWCMS_SIGNING_KEY=<base64-secret-key> php build/sign-manifest.php <path-to-.update-manifest>
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

if (!function_exists('sodium_crypto_sign_keypair')) {
    fwrite(STDERR, "ext-sodium is required\n");
    exit(1);
}

$arg = $argv[1] ?? '';
if ($arg === '--generate-keypair') {
    $kp = sodium_crypto_sign_keypair();
    echo 'public_key=' . base64_encode(sodium_crypto_sign_publickey($kp)) . PHP_EOL;
    echo 'secret_key=' . base64_encode(sodium_crypto_sign_secretkey($kp)) . PHP_EOL;
    exit(0);
}

if ($arg === '' || !is_file($arg)) {
    fwrite(STDERR, "Usage: PHPWCMS_SIGNING_KEY=<base64-secret-key> php build/sign-manifest.php <manifest-path>\n");
    exit(1);
}

$secretB64 = trim((string)getenv('PHPWCMS_SIGNING_KEY'));
$secret = base64_decode($secretB64, true);
if ($secret === false || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
    fwrite(STDERR, "PHPWCMS_SIGNING_KEY must be a valid base64 Ed25519 secret key\n");
    exit(1);
}

$manifest = file_get_contents($arg);
if ($manifest === false) {
    fwrite(STDERR, "Could not read manifest: {$arg}\n");
    exit(1);
}

$sig = sodium_crypto_sign_detached($manifest, $secret);
$sigPath = $arg . '.sig';
if (file_put_contents($sigPath, base64_encode($sig) . PHP_EOL) === false) {
    fwrite(STDERR, "Could not write signature: {$sigPath}\n");
    exit(1);
}

echo "Signed {$arg} -> {$sigPath}\n";
