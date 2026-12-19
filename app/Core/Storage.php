<?php
declare(strict_types=1);

// Guard data even on PHP hosts which ignore .htaccess.
const FILE_GUARD = "<?php exit; ?>\n";

function locked(string $name, callable $work)
{
    $lock = fopen(STORAGE . "/$name.lock", 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('Cannot lock storage');
    }
    try {
        return $work();
    } finally {
        fclose($lock);
    }
}

function readStored(string $name): string
{
    $path = STORAGE . "/$name.php";
    if (!is_file($path)) {
        return '';
    }
    $value = file_get_contents($path);
    if (!is_string($value) || !str_starts_with($value, FILE_GUARD)) {
        throw new RuntimeException('Invalid storage');
    }
    return substr($value, strlen(FILE_GUARD));
}

function storeValue(string $name, string $data): void
{
    $tmp = STORAGE . '/' . bin2hex(random_bytes(12)) . '.php';
    $value = FILE_GUARD . $data;
    if (file_put_contents($tmp, $value, LOCK_EX) !== strlen($value)
        || !rename($tmp, STORAGE . "/$name.php")) {
        if (is_file($tmp)) {
            unlink($tmp);
        }
        throw new RuntimeException('Cannot write storage');
    }
}

function secretKey(): string
{
    static $key;
    if ($key === null) {
        $provided = getenv('TSJIO_KEY');
        $hex = $provided ?: locked('secret', static function () {
            $existing = readStored('secret');
            if ($existing === '') {
                $existing = bin2hex(random_bytes(32));
                storeValue('secret', $existing);
            }
            return $existing;
        });
        if (strlen($hex) !== 64 || !ctype_xdigit($hex)) {
            throw new RuntimeException('Invalid storage key');
        }
        $key = hex2bin($hex);
    }
    return $key;
}

function seal(string $value, string $purpose): string
{
    $nonce = random_bytes(12);
    $body = openssl_encrypt($value, 'aes-256-gcm', secretKey(), OPENSSL_RAW_DATA, $nonce, $tag, $purpose);
    if ($body === false) {
        throw new RuntimeException('Cannot protect data');
    }
    return rtrim(strtr(base64_encode($nonce . $tag . $body), '+/', '-_'), '=');
}

function unseal(string $value, string $purpose): ?string
{
    $data = base64_decode(strtr($value, '-_', '+/'), true);
    if ($data === false || strlen($data) < 29) {
        return null;
    }
    $body = openssl_decrypt(substr($data, 28), 'aes-256-gcm', secretKey(), OPENSSL_RAW_DATA,
        substr($data, 0, 12), substr($data, 12, 16), $purpose);
    return $body === false ? null : $body;
}
