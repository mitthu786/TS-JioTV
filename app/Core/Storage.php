<?php
declare(strict_types=1);

// Guard data even on PHP hosts which ignore .htaccess.
const FILE_GUARD = "<?php exit; ?>\n";

function locked(string $name, callable $work)
{
    ensureDir(STORAGE);
    $lock = @fopen(STORAGE . "/$name.lock", 'c');
    if (!$lock) {
        throw new RuntimeException('Cannot lock storage');
    }
    if (@flock($lock, LOCK_EX)) {
        try {
            return $work();
        } finally {
            @flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
    fclose($lock);
    // Fallback for filesystems where flock() is unsupported (e.g. Android FUSE/sdcardfs).
    $token = STORAGE . "/$name.xlk";
    $deadline = microtime(true) + 5.0;
    $missing = 0;
    while (($handle = @fopen($token, 'x')) === false) {
        if (is_file($token)) {
            $missing = 0;
            if (@filemtime($token) < time() - 30) {
                @unlink($token);
                continue;
            }
        } elseif (++$missing >= 3) {
            throw new RuntimeException('Cannot lock storage');
        }
        if (microtime(true) >= $deadline) {
            throw new RuntimeException('Cannot lock storage');
        }
        usleep(25000);
    }
    try {
        return $work();
    } finally {
        fclose($handle);
        @unlink($token);
    }
}

function readStored(string $name): string
{
    $path = STORAGE . "/$name.php";
    if (!is_file($path)) {
        return '';
    }
    $value = @file_get_contents($path);
    if (!is_string($value) || !str_starts_with($value, FILE_GUARD)) {
        throw new RuntimeException('Invalid storage');
    }
    return substr($value, strlen(FILE_GUARD));
}

function storeValue(string $name, string $data): void
{
    ensureDir(STORAGE);
    $tmp = STORAGE . '/' . bin2hex(random_bytes(12)) . '.php';
    $dest = STORAGE . "/$name.php";
    $value = FILE_GUARD . $data;
    // Skip LOCK_EX on unique temp files so writes succeed on filesystems without flock().
    if (@file_put_contents($tmp, $value) !== strlen($value)) {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
        throw new RuntimeException('Cannot write storage');
    }
    if (!@rename($tmp, $dest)) {
        usleep(20000);
        if (!@rename($tmp, $dest)) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
            throw new RuntimeException('Cannot write storage');
        }
    }
}

function secretKey(): string
{
    static $key;
    if ($key === null) {
        $provided = getenv('TSJIO_KEY');
        $hex = $provided ?: readStored('secret');
        if ($hex === '') {
            $hex = locked('secret', static function () {
                $existing = readStored('secret');
                if ($existing === '') {
                    $existing = bin2hex(random_bytes(32));
                    storeValue('secret', $existing);
                }
                return $existing;
            });
        }
        if (strlen($hex) !== 64 || !ctype_xdigit($hex)) {
            throw new RuntimeException('Invalid storage key');
        }
        $key = hex2bin($hex);
    }
    return $key;
}

function seal(string $value, string $purpose): string
{
    if (!function_exists('openssl_encrypt')) {
        fail(503, 'PHP OpenSSL extension is required. Enable openssl in php.ini.');
    }
    $nonce = random_bytes(12);
    $body = openssl_encrypt($value, 'aes-256-gcm', secretKey(), OPENSSL_RAW_DATA, $nonce, $tag, $purpose);
    if ($body === false) {
        throw new RuntimeException('Cannot protect data');
    }
    return rtrim(strtr(base64_encode($nonce . $tag . $body), '+/', '-_'), '=');
}

function unseal(string $value, string $purpose): ?string
{
    if (!function_exists('openssl_decrypt')) {
        fail(503, 'PHP OpenSSL extension is required. Enable openssl in php.ini.');
    }
    $data = base64_decode(strtr($value, '-_', '+/'), true);
    if ($data === false || strlen($data) < 29) {
        return null;
    }
    $body = openssl_decrypt(substr($data, 28), 'aes-256-gcm', secretKey(), OPENSSL_RAW_DATA,
        substr($data, 0, 12), substr($data, 12, 16), $purpose);
    return $body === false ? null : $body;
}
