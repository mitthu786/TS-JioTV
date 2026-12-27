<?php
declare(strict_types=1);

function proxyAddress(string $address): string
{
    if ($address === '') {
        return '';
    }
    if (!preg_match('~^(https?|socks5h?)://(localhost|127\.0\.0\.1|\[::1\]):([1-9]\d{0,4})$~iD', $address, $m)
        || (int)$m[3] > 65535) {
        throw new InvalidArgumentException('Invalid local proxy');
    }
    return $address;
}

function initCurl(string $url, array $headers, int $timeout, array &$responseHeaders)
{
    if (!str_starts_with($url, 'https://') || preg_match('/[\r\n\x00]/', implode('', $headers))) {
        throw new InvalidArgumentException('Invalid upstream request');
    }
    if (!function_exists('curl_init')) {
        fail(503, 'PHP cURL extension is required. Enable curl in php.ini.');
    }
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_PROXY => proxyAddress((string)setting('local_proxy')),
        CURLOPT_NOPROXY => '',
        CURLOPT_ENCODING => '',
        CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$responseHeaders) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $responseHeaders[strtolower(trim($name))][] = trim($value);
            }
            return strlen($line);
        }
    ]);
    return $curl;
}

function logCurlError(int $errno): void
{
    $hint = in_array($errno, [51, 58, 60, 77], true)
        ? ' (TLS/CA certificate error; check curl.cainfo/openssl.cafile in php.ini)' : '';
    error_log('JioTV upstream transport error ' . $errno . $hint);
}

function requestUpstream(string $url, array $headers = [], ?string $body = null, int $timeout = 12): array
{
    $responseHeaders = [];
    $curl = initCurl($url, $headers, $timeout, $responseHeaders);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }
    $result = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($result === false) {
        logCurlError(curl_errno($curl));
        $status = 0;
    }
    return [$status, (string)$result, $responseHeaders];
}

function streamUpstream(string $url, array $headers, string $mime, int $timeout = 20, string $stage = 'segment'): void
{
    $responseHeaders = [];
    $curl = initCurl($url, $headers, $timeout, $responseHeaders);
    $headersSent = false;
    $status = 0;
    $emitHeaders = static function () use (&$headersSent, &$status, &$responseHeaders, $mime): void {
        http_response_code($status);
        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        $length = $responseHeaders['content-length'][0] ?? '';
        if (empty($responseHeaders['content-encoding']) && ctype_digit($length)) {
            header('Content-Length: ' . $length);
        }
        $range = $responseHeaders['content-range'][0] ?? '';
        if (preg_match('/^bytes \d+-\d+\/(?:\d+|\*)$/D', $range)) {
            header('Content-Range: ' . $range);
        }
        $headersSent = true;
    };
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$headersSent, &$status, $emitHeaders) {
            if (!$headersSent) {
                $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                if (!in_array($status, [200, 206], true)) {
                    return 0;
                }
                $emitHeaders();
            }
            echo $chunk;
            return strlen($chunk);
        },
    ]);
    $result = curl_exec($curl);
    if (!$headersSent) {
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if (!in_array($status, [200, 206], true)) {
            if ($result === false && $status === 0) {
                logCurlError(curl_errno($curl));
            }
            if (!headers_sent()) {
                header('X-JioTV-Stage: ' . $stage);
            }
            error_log(sprintf('JioTV playback stage=%s status=%d', $stage, $status));
            fail(in_array($status, [401, 403, 404, 416, 429], true) ? $status : 502, 'Media request failed.');
        }
        if ($result === false) {
            logCurlError(curl_errno($curl));
            if (!headers_sent()) {
                header('X-JioTV-Stage: ' . $stage);
            }
            fail(502, 'Media request failed.');
        }
        $emitHeaders();
        return;
    }
    if ($result === false) {
        logCurlError(curl_errno($curl));
    }
}
