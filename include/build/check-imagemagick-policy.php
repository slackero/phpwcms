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

$objects = [
    1 => '<< /Type /Catalog /Pages 2 0 R >>',
    2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
    3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 10 10] >>',
];

$pdf = "%PDF-1.4\n";
$offsets = [];
foreach ($objects as $num => $body) {
    $offsets[$num] = strlen($pdf);
    $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
}
$xref_offset = strlen($pdf);
$pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
$pdf .= "0000000000 65535 f \n";
foreach ($offsets as $offset) {
    $pdf .= sprintf("%010d 00000 n \n", $offset);
}
$pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
$pdf .= "startxref\n" . $xref_offset . "\n%%EOF\n";

$test_file = sys_get_temp_dir() . '/im-policy-check.pdf';
if (file_put_contents($test_file, $pdf) === false) {
    fwrite(STDERR, "Could not write temporary PDF test file: " . $test_file . "\n");
    exit(1);
}

$error = '';
try {
    $im = new Imagick();
    $im->readImage($test_file);
    $im->clear();
} catch (Throwable $e) {
    $error = $e->getMessage();
} finally {
    @unlink($test_file);
}

if ($error !== '') {
    fwrite(STDERR, $error . PHP_EOL);
    exit(1);
}
