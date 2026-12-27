<?php
declare(strict_types=1);

function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 2) . ' MB';
}

function detectStorageSource(): string
{
    $custom = getenv('TSJIO_STORAGE');
    if (is_string($custom) && $custom !== '') {
        return 'Custom (TSJIO_STORAGE)';
    }
    return STORAGE === ROOT . '/storage' ? 'Default (storage/)' : 'Temp fallback (read-only docroot)';
}

function detectLockMode(): string
{
    if (!ensureDir(STORAGE)) {
        return 'Unavailable';
    }
    $path = STORAGE . '/.health.lock';
    $handle = @fopen($path, 'c');
    if (!$handle) {
        return 'Unavailable';
    }
    $ok = @flock($handle, LOCK_EX);
    if ($ok) {
        @flock($handle, LOCK_UN);
    }
    fclose($handle);
    @unlink($path);
    return $ok ? 'flock()' : 'Exclusive lock-file fallback';
}

function healthSnapshot(): array
{
    $catalogPath = STORAGE . '/' . CATALOG_CACHE . '.php';
    $catalogSize = is_file($catalogPath) ? (int)@filesize($catalogPath) : 0;
    $catalogAge = is_file($catalogPath) ? max(0, time() - (int)@filemtime($catalogPath)) : null;
    $catalogData = is_file($catalogPath) ? json_decode(readStored(CATALOG_CACHE), true) : null;
    $catalogCount = is_array($catalogData) ? count($catalogData) : 0;

    $epgFiles = 0;
    $epgSize = 0;
    $epgDir = epgCacheDir();
    if (is_dir($epgDir)) {
        foreach (glob($epgDir . '/*.php') ?: [] as $file) {
            if (is_file($file)) {
                $epgFiles++;
                $epgSize += (int)@filesize($file);
            }
        }
    }

    $sessionPath = session_save_path();
    $sessionDir = $sessionPath !== '' ? $sessionPath : sys_get_temp_dir();
    if (str_contains($sessionDir, ';')) {
        $parts = explode(';', $sessionDir);
        $sessionDir = end($parts);
    }

    return [
        'phpVersion' => PHP_VERSION,
        'phpSapi' => PHP_SAPI,
        'phpOk' => PHP_VERSION_ID >= 80000,
        'extensions' => [
            'curl' => function_exists('curl_init'),
            'openssl' => function_exists('openssl_encrypt'),
            'dom' => class_exists('DOMDocument'),
            'json' => extension_loaded('json'),
            'session' => extension_loaded('session'),
            'ctype' => extension_loaded('ctype'),
        ],
        'storageSource' => detectStorageSource(),
        'storageWritable' => is_dir(STORAGE) && is_writable(STORAGE),
        'lockMode' => detectLockMode(),
        'sessionWritable' => is_dir($sessionDir) && is_writable($sessionDir),
        'configTarget' => is_writable(ROOT) ? 'config.local.ini' : 'storage/config.local.ini',
        'catalog' => [
            'exists' => is_file($catalogPath),
            'size' => $catalogSize,
            'channels' => $catalogCount,
            'age' => $catalogAge,
        ],
        'epg' => [
            'files' => $epgFiles,
            'size' => $epgSize,
        ],
    ];
}

function probeEndpoint(string $name, string $url, array $headers = []): array
{
    $start = microtime(true);
    [$status] = requestUpstream($url, $headers, null, 5);
    $ms = (int)round((microtime(true) - $start) * 1000);
    $ok = $status >= 200 && $status < 400;
    $note = $status === 0
        ? 'Network or TLS/CA error (check PHP error log)'
        : 'HTTP ' . $status;
    return compact('name', 'status', 'ms', 'ok', 'note');
}

function testUpstreamConnectivity(): array
{
    return [
        probeEndpoint('Channel catalog feed', M3U_FEED),
        probeEndpoint('JioTV guide API', guideUrl('144', 0), ['User-Agent: okhttp/4.12.13']),
    ];
}
