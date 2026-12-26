<?php
declare(strict_types=1);

const CONFIG_DEFAULTS = [
    'prefer_drm' => true, 'proxy' => true, 'local_proxy' => '', 'allow_lan' => false, 'hostname' => ''
];

function readConfig(string $path): array
{
    // Read passwords literally, including leading zeros and dollar signs.
    $data = parse_ini_file($path, true, INI_SCANNER_RAW);
    if (!is_array($data['settings'] ?? null)) {
        throw new RuntimeException('Invalid settings section');
    }
    $values = $data['settings'];
    foreach (['proxy', 'allow_lan', 'prefer_drm'] as $key) {
        if (isset($values[$key])) {
            $values[$key] = filter_var($values[$key], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            if ($values[$key] === null) {
                throw new RuntimeException('Invalid configuration flag');
            }
        }
    }
    return $values;
}

function localConfigPath(): string
{
    $rootFile = ROOT . '/config.local.ini';
    $storageFile = defined('STORAGE') && STORAGE !== ROOT ? STORAGE . '/config.local.ini' : '';
    if ($storageFile === '' || !is_file($storageFile)) {
        return $rootFile;
    }
    if (!is_file($rootFile)) {
        return $storageFile;
    }
    return (@filemtime($storageFile) ?: 0) > (@filemtime($rootFile) ?: 0) ? $storageFile : $rootFile;
}

function setting(string $name)
{
    static $options;
    if ($options === null) {
        $options = readConfig(ROOT . '/config.ini') + CONFIG_DEFAULTS;
        $local = localConfigPath();
        if (is_file($local)) {
            $options = array_intersect_key(readConfig($local), CONFIG_DEFAULTS) + $options;
        }
    }
    return $options[$name] ?? null;
}

function configInput(array $input): array
{
    foreach (['hostname', 'local_proxy'] as $key) {
        if (!is_string($input[$key] ?? null)) {
            throw new InvalidArgumentException('Please complete the network settings.');
        }
    }
    $host = strtolower(trim($input['hostname']));
    if ($host !== '' && (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || !preg_match('/^[a-z0-9.-]+$/D', $host) || filter_var($host, FILTER_VALIDATE_IP))) {
        throw new InvalidArgumentException('Enter a hostname without a protocol, port or path.');
    }
    return [
        'prefer_drm' => isset($input['prefer_drm']),
        'proxy' => isset($input['proxy']),
        'local_proxy' => proxyAddress(trim($input['local_proxy'])),
        'allow_lan' => isset($input['allow_lan']),
        'hostname' => $host,
    ];
}

function localConfigText(string $text, array $values, array $defaults): string
{
    $lines = preg_split('/\R/', $text);
    $out = [];
    $inside = false;
    $found = false;
    foreach ($lines as $line) {
        if (preg_match('/^\s*\[([^\]]+)\]/', $line, $section)) {
            $inside = $section[1] === 'settings';
            if ($inside) {
                $found = true;
                $out[] = $line;
                foreach (CONFIG_DEFAULTS as $name => $_) {
                    if ($values[$name] !== $defaults[$name]) {
                        $value = $values[$name];
                        $out[] = "$name = " . (is_bool($value) ? ($value ? 'true' : 'false') : '"' . $value . '"');
                    }
                }
                continue;
            }
        }
        if ($inside && preg_match('/^\s*(\w+)\s*=/', $line, $m) && array_key_exists($m[1], CONFIG_DEFAULTS)) {
            continue;
        }
        $out[] = $line;
    }
    if (!$found) {
        throw new RuntimeException('Missing settings section');
    }
    return rtrim(implode("\n", $out)) . "\n";
}

function writeConfigFile(string $dir, string $file, string $new, array $values, array $defaults): bool
{
    $tmp = $dir . '/.settings-' . bin2hex(random_bytes(12)) . '.ini';
    try {
        if (@file_put_contents($tmp, $new) !== strlen($new)
            || array_diff_assoc($values, readConfig($tmp) + $defaults)) {
            return false;
        }
        if (@rename($tmp, $file)) {
            return true;
        }
        usleep(20000);
        return @rename($tmp, $file);
    } finally {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
    }
}

function saveConfig(array $values): void
{
    locked('config', static function () use ($values) {
        $file = localConfigPath();
        $defaults = readConfig(ROOT . '/config.ini') + CONFIG_DEFAULTS;
        $text = is_file($file) ? file_get_contents($file) : "[settings]\n";
        $new = localConfigText($text, $values, $defaults);
        if (writeConfigFile(ROOT, ROOT . '/config.local.ini', $new, $values, $defaults)) {
            if (defined('STORAGE') && STORAGE !== ROOT && is_file(STORAGE . '/config.local.ini')) {
                @unlink(STORAGE . '/config.local.ini');
            }
            return;
        }
        if (defined('STORAGE') && STORAGE !== ROOT
            && writeConfigFile(STORAGE, STORAGE . '/config.local.ini', $new, $values, $defaults)) {
            return;
        }
        throw new RuntimeException('Configuration write failed');
    });
}
