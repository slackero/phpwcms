<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

use Mpdf\Container\SimpleContainer;
use Mpdf\Http\ClientInterface;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Mpdf\PsrHttpMessageShim\Response;
use Mpdf\PsrHttpMessageShim\Stream;
use Psr\Http\Message\RequestInterface;

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
	die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

unset($_GET, $_POST);

if (!isset($_print_settings) || !is_array($_print_settings)) {
    $_print_settings = [];
}

$_print_settings['PDF_file_prefix'] = empty($_print_settings['PDF_file_prefix']) ? '' : trim((string)$_print_settings['PDF_file_prefix']);
$_print_settings['PDF_font_size']   = empty($_print_settings['PDF_font_size']) ? 0 : (int)$_print_settings['PDF_font_size'];
$_print_settings['PDF_page_format'] = empty($_print_settings['PDF_page_format']) ? 'A4' : trim((string)$_print_settings['PDF_page_format']);
$_print_settings['PDF_orientation'] = !empty($_print_settings['PDF_orientation']) && strtoupper((string)$_print_settings['PDF_orientation']) === 'L' ? 'L' : 'P';

$_print_settings['PDF_filename'] = $_print_settings['PDF_file_prefix'] . mb_substr((string)($content['pagetitle'] ?? ''), 0, 150, 'UTF-8');
$_print_settings['PDF_filename'] = str_replace(['?', '%', '*', '"', "'", '<', '>', '|', '/', '\\', ':', '&'], '-', $_print_settings['PDF_filename']);
$_print_settings['PDF_filename'] = str_replace('--', '-', $_print_settings['PDF_filename']) . '.pdf';

$_PDF_context = defined('PHPWCMS_ALIAS') ? (string)PHPWCMS_ALIAS : '';

unset($content);

$_PDF_page = (string)ob_get_clean();

$include_urlparts = parse_url(PHPWCMS_URL);
$_PDF_allowed_origin = null;
$_PDF_base_valid = false;
if (
    is_array($include_urlparts)
    && isset($include_urlparts['scheme'], $include_urlparts['host'])
    && in_array(strtolower($include_urlparts['scheme']), ['http', 'https'], true)
) {
    $_PDF_scheme = strtolower($include_urlparts['scheme']);
    $_PDF_port = isset($include_urlparts['port']) ? (int)$include_urlparts['port'] : ($_PDF_scheme === 'https' ? 443 : 80);
    $_PDF_allowed_origin = $_PDF_scheme . '://' . strtolower($include_urlparts['host']) . ':' . $_PDF_port;
    unset($_PDF_scheme, $_PDF_port);
    $_PDF_base_valid = true;
}

$_PDF_page = (string)preg_replace_callback('/(href|src|action)=[\'|"]{0,1}(.*?)[\'|"]{0,1}( .*?){0,1}>/i', 'make_absoluteURL', $_PDF_page);

if ($_PDF_base_valid) {
    $include_urlparts['falsepart'] = $include_urlparts['host'] . '/' . trim($phpwcms['root'] . $phpwcms['root'], ' /') . '/';
    $include_urlparts['corrected'] = $include_urlparts['host'] . '/' . trim($phpwcms['root'], ' /') . '/';
    $_PDF_page = str_replace($include_urlparts['falsepart'], $include_urlparts['corrected'], $_PDF_page);
}

$_send_pdf_headers = static function (string $filename, int $length): void {
    $name = basename($filename);
    $ascii = str_replace(['"', '\\', "\r", "\n"], '_', (string)preg_replace('/[^\x20-\x7E]/', '_', $name));
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="' . ($ascii !== '' ? $ascii : 'print.pdf') . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . $length);
    header('Cache-Control: private, no-store');
};

// @deprecated v2: if configured and executable, wkhtmltopdf is tried first and falls back to internal mPDF on failure
if (!empty($phpwcms['wkhtmltopdf_path']) && is_executable((string)$phpwcms['wkhtmltopdf_path'])) {
    $_PDF_nonce = bin2hex(random_bytes(8));
    $_PDF_html = PHPWCMS_TEMP . $_PDF_nonce . '.html';
    $_PDF_file = PHPWCMS_TEMP . $_PDF_nonce . '.pdf';

    if (function_exists('phpwcms_storage_ensure')) {
        phpwcms_storage_ensure(PHPWCMS_TEMP, 0700);
    }

    if (write_textfile($_PDF_html, $_PDF_page)) {
        @chmod($_PDF_html, 0600);

        $cmd = escapeshellarg((string)$phpwcms['wkhtmltopdf_path'])
            . ' --disable-local-file-access --disable-javascript '
            . escapeshellarg($_PDF_html) . ' ' . escapeshellarg($_PDF_file);

        $output = [];
        $retval = 0;
        @exec($cmd, $output, $retval);

        if (is_file($_PDF_file) && filesize($_PDF_file) > 0) {
            @chmod($_PDF_file, 0600);
            @unlink($_PDF_html);

            $_send_pdf_headers($_print_settings['PDF_filename'], (int)filesize($_PDF_file));
            readfile($_PDF_file);
            @unlink($_PDF_file);
            exit();
        }
    }

    @unlink($_PDF_html);
    @unlink($_PDF_file);
}

// Fall back to internal mPDF when wkhtmltopdf is absent, non-executable, or failed.
if (!empty($phpwcms['enable_pdf'])) {
    load_optional_mpdf();
}

if (!empty($phpwcms['enable_pdf']) && class_exists(Mpdf::class)) {
    $_PDF_temp_dir = PHPWCMS_TEMP . 'mpdf';
    if (function_exists('phpwcms_storage_ensure')) {
        phpwcms_storage_ensure($_PDF_temp_dir, 0700);
    } elseif (!is_dir($_PDF_temp_dir)) {
        @mkdir($_PDF_temp_dir, 0700, true);
    }

    try {
        $_mpdf_config = [
            'tempDir' => $_PDF_temp_dir,
            'format' => $_print_settings['PDF_page_format'],
            'orientation' => $_print_settings['PDF_orientation'],
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'whitelistStreamWrappers' => ['http', 'https'],
            'showImageErrors' => false,
            'debug' => false,
        ];
        if ($_print_settings['PDF_font_size'] > 0) {
            $_mpdf_config['default_font_size'] = $_print_settings['PDF_font_size'];
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('PHP curl extension is required for mPDF PDF export');
        }

        $_http_client = new class ($_PDF_allowed_origin) implements ClientInterface {
            private ?string $allowedOrigin;

            public function __construct(?string $allowedOrigin)
            {
                $this->allowedOrigin = $allowedOrigin;
            }

            /**
             * @return string[]|null Public IP addresses, or null when resolution fails or any address is private/reserved
             */
            private function resolvePublicIps(string $host): ?array
            {
                $ips = [];
                $records = @dns_get_record($host, DNS_A | DNS_AAAA);
                if (is_array($records)) {
                    foreach ($records as $record) {
                        if (!empty($record['ip'])) {
                            $ips[] = (string)$record['ip'];
                        }
                        if (!empty($record['ipv6'])) {
                            $ips[] = (string)$record['ipv6'];
                        }
                    }
                }
                if ($ips === []) {
                    $ips = @gethostbynamel($host) ?: [];
                }
                $ips = array_values(array_unique($ips));
                if ($ips === []) {
                    return null;
                }
                foreach ($ips as $ip) {
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        return null;
                    }
                }
                return $ips;
            }

            public function sendRequest(RequestInterface $request): Response
            {
                $url = (string)$request->getUri();
                $parts = parse_url($url);
                if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
                    return (new Response())->withStatus(403);
                }

                $scheme = strtolower($parts['scheme']);
                if (!in_array($scheme, ['http', 'https'], true)) {
                    return (new Response())->withStatus(403);
                }

                $host = strtolower($parts['host']);
                $port = isset($parts['port']) ? (int)$parts['port'] : ($scheme === 'https' ? 443 : 80);
                $isIpLiteral = str_starts_with($host, '[') && str_ends_with($host, ']');
                $bareHost = $isIpLiteral ? substr($host, 1, -1) : $host;

                $resolve = [];
                $isSameOrigin = $this->allowedOrigin !== null && $scheme . '://' . $host . ':' . $port === $this->allowedOrigin;
                if (!$isSameOrigin) {
                    if ($isIpLiteral) {
                        if (filter_var($bareHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                            return (new Response())->withStatus(403);
                        }
                    } else {
                        $ips = $this->resolvePublicIps($bareHost);
                        if ($ips === null) {
                            return (new Response())->withStatus(403);
                        }
                        foreach ($ips as $ip) {
                            $resolve[] = $bareHost . ':' . $port . ':' . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip);
                        }
                    }
                }

                $ch = curl_init($url);
                if ($ch === false) {
                    return (new Response())->withStatus(500);
                }

                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HEADER, false);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
                if (defined('CURLOPT_PROTOCOLS_STR')) {
                    curl_setopt($ch, CURLOPT_PROTOCOLS_STR, 'http,https');
                } else {
                    curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
                }
                if ($resolve !== []) {
                    curl_setopt($ch, CURLOPT_RESOLVE, $resolve);
                }
                curl_setopt($ch, CURLOPT_USERAGENT, 'phpwcms PDF');
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

                $data = curl_exec($ch);
                $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

                if (!is_string($data) || $status < 200 || $status >= 300) {
                    return (new Response())->withStatus($status > 0 ? $status : 502);
                }

                return (new Response())->withStatus($status)->withBody(Stream::create($data));
            }
        };

        $_mpdf = new Mpdf($_mpdf_config, new SimpleContainer(['httpClient' => $_http_client]));
        if ($_PDF_base_valid) {
            $_mpdf->SetBasePath(PHPWCMS_URL);
        }
        // Keep stray PHP notices/warnings from mPDF out of the PDF response
        // and prevent "headers already sent" when display_errors is enabled.
        $_PDF_ob_level = ob_get_level();
        ob_start();
        try {
            $_mpdf->WriteHTML($_PDF_page);
            $_PDF_binary = $_mpdf->Output('', Destination::STRING_RETURN);
        } finally {
            $_PDF_stray = '';
            while (ob_get_level() > $_PDF_ob_level) {
                $_PDF_stray = ob_get_clean() . $_PDF_stray;
            }
            if ($_PDF_stray !== '') {
                // Ignore mPDF's known CSS-variable border warnings; log anything else.
                $_PDF_unexpected = [];
                foreach (preg_split('/<br\s*\/?>|\R/i', $_PDF_stray) ?: [] as $_PDF_line) {
                    $_PDF_line = trim(strip_tags($_PDF_line));
                    if ($_PDF_line === '' || preg_match('/^Warning:\s+Uninitialized string offset \d+ in .*Mpdf\.php on line \d+/i', $_PDF_line)) {
                        continue;
                    }
                    $_PDF_unexpected[] = $_PDF_line;
                }
                if ($_PDF_unexpected !== []) {
                    @error_log('phpwcms PDF generation output' . ($_PDF_context !== '' ? ' (' . $_PDF_context . ')' : '') . ': ' . mb_substr(implode(' ', $_PDF_unexpected), 0, 2000));
                }
                unset($_PDF_unexpected, $_PDF_line);
            }
        }

        $_send_pdf_headers($_print_settings['PDF_filename'], strlen($_PDF_binary));
        echo $_PDF_binary;
        exit();
    } catch (\Throwable $e) {
        @error_log('phpwcms PDF generation failed' . ($_PDF_context !== '' ? ' (' . $_PDF_context . ')' : '') . ': ' . $e->getMessage());
    }
}

http_response_code(500);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: private, no-store');
echo 'PDF generation failed.';
exit();
