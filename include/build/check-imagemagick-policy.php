<?php
/**
 * Build-time guard for the Docker images: verify that Ghostscript is available
 * and that the ImageMagick policy allows reading PDF files (read-only, no write
 * rights) instead of silently blocking PDF conversion.
 */

$gs_version = trim((string)shell_exec('gs --version 2>/dev/null'));
if ($gs_version === '') {
    fwrite(STDERR, "Ghostscript (gs) is not available\n");
    exit(1);
}

$test_file = sys_get_temp_dir() . '/im-policy-check.pdf';
file_put_contents($test_file, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

try {
    $im = new Imagick();
    $im->readImage($test_file);
    $im->clear();
} catch (Throwable $e) {
    $message = $e->getMessage();
    // A minimal malformed PDF may fail inside the Ghostscript delegate; that is
    // fine and proves the delegate was invoked. Any other failure — policy
    // denial, missing decode delegate, missing Imagick extension — is fatal.
    $delegate_error = false;
    foreach (['DelegateFailed', 'FailedToExecuteCommand', 'Postscript delegate failed'] as $needle) {
        if (stripos($message, $needle) !== false) {
            $delegate_error = true;
            break;
        }
    }
    if (!$delegate_error) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
} finally {
    @unlink($test_file);
}
