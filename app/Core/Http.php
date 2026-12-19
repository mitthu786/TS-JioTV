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

function requestUpstream(string $url, array $headers = [], ?string $body = null, int $timeout = 12): array
{
    if (!str_starts_with($url, 'https://') || preg_match('/[\r\n\x00]/', implode('', $headers))) {
        throw new InvalidArgumentException('Invalid upstream request');
    }
    $responseHeaders = [];
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_RETURNTRANSFER => true,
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
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }
    $result = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($result === false) {
        error_log('JioTV upstream transport error ' . curl_errno($curl));
        $status = 0;
    }
    return [$status, (string)$result, $responseHeaders];
}
