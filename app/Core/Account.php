<?php
declare(strict_types=1);

const LEGACY_DATA = ROOT . '/app/assets/data/';

function forgetLegacyFiles(): void
{
    foreach (['creds.jtv', 'credskey.jtv', 'cookie.jtv'] as $file) {
        if (is_file(LEGACY_DATA . $file) && !unlink(LEGACY_DATA . $file)) {
            throw new RuntimeException('Cannot clear old credentials');
        }
    }
}

function saveAccount(array $account): void
{
    $json = json_encode($account, JSON_THROW_ON_ERROR);
    storeValue('account', seal($json, 'account'));
}

function account(): array
{
    $stored = readStored('account');
    if ($stored !== '') {
        return json_decode(unseal($stored, 'account') ?? '', true) ?: [];
    }
    // Read the old format only during migration. Preserve it if the import fails.
    if (!is_file(LEGACY_DATA . 'creds.jtv') || !is_file(LEGACY_DATA . 'credskey.jtv')) {
        return [];
    }
    return locked('account', static function () {
        $stored = readStored('account');
        if ($stored !== '') {
            return json_decode(unseal($stored, 'account') ?? '', true) ?: [];
        }
        $shift = (int)file_get_contents(LEGACY_DATA . 'credskey.jtv');
        $bytes = base64_decode(file_get_contents(LEGACY_DATA . 'creds.jtv'), true);
        $json = '';
        foreach (str_split($bytes ?: '') as $byte) {
            $json .= chr(ord($byte) - $shift);
        }
        $legacy = json_decode($json, true);
        if (empty($legacy['authToken']) || empty($legacy['ssoToken'])) {
            return [];
        }
        saveAccount($legacy);
        forgetLegacyFiles();
        return $legacy;
    });
}

function tokenExpiry(array $account): int
{
    $parts = explode('.', $account['authToken'] ?? '');
    $payload = base64_decode(strtr($parts[1] ?? '', '-_', '+/'), true);
    return (int)(json_decode($payload ?: '', true)['exp'] ?? 0);
}

function otpRequest(string $mobile, ?string $otp = null): bool
{
    $fields = ['number' => base64_encode('+91' . $mobile)];
    if ($otp !== null) {
        $fields['otp'] = $otp;
        $fields['deviceInfo'] = [
            'consumptionDeviceName' => 'RMX1945',
            'info' => [
                'type' => 'android',
                'platform' => ['name' => 'RMX1945'],
                'androidId' => bin2hex(random_bytes(8))
            ]
        ];
    }
    [$status, $body] = requestUpstream(
        $otp === null ? JIO_SEND_OTP : JIO_VERIFY_OTP,
        ['appname: RJIL_JioTV', 'os: android', 'devicetype: phone', 'Content-Type: application/json', 'User-Agent: okhttp/3.14.9'],
        json_encode($fields, JSON_THROW_ON_ERROR)
    );
    if ($otp === null) {
        return $status === 204;
    }
    $data = json_decode($body, true);
    if ($status !== 200 || empty($data['ssoToken']) || empty($data['authToken']) || empty($data['deviceId'])) {
        return false;
    }
    return locked('account', static function () use ($data) {
        // A different browser may have signed in while this OTP was pending.
        if (is_file(STORAGE . '/account.php') && !settingsUnlocked()) {
            return false;
        }
        saveAccount($data);
        forgetLegacyFiles();
        return true;
    });
}

// A new browser session does not reset the per-client OTP budget.
function allowOtp(string $action): bool
{
    return locked('attempts', static function () use ($action) {
        $rows = json_decode(readStored('attempts'), true) ?: [];
        $key = hash('sha256', $_SERVER['REMOTE_ADDR'] . $action);
        $now = time();
        foreach ($rows as $id => $times) {
            $rows[$id] = array_values(array_filter($times, fn($time) => $time > $now - 600));
            if (!$rows[$id]) {
                unset($rows[$id]);
            }
        }
        $recent = $rows[$key] ?? [];
        if (count($recent) >= ($action === 'send' ? 5 : 10)
            || ($action === 'send' && $recent && end($recent) > $now - 30)) {
            return false;
        }
        $rows[$key][] = $now;
        storeValue('attempts', json_encode($rows, JSON_THROW_ON_ERROR));
        return true;
    });
}

function refreshAccount(array $original): bool
{
    if (empty($original['refreshToken'])) {
        return false;
    }
    return locked('account', static function () use ($original) {
        $current = account();
        if (!$current || $current['deviceId'] !== $original['deviceId']) {
            return false;
        }
        if ($current['authToken'] !== $original['authToken']) {
            return true;
        }
        [$status, $body] = requestUpstream(
            JIO_REFRESH,
            [
                'accesstoken: ' . $current['authToken'],
                'uniqueId: ' . ($current['sessionAttributes']['user']['unique'] ?? ''),
                'devicetype: phone', 'versionCode: 331', 'os: android', 'Content-Type: application/json'
            ],
            json_encode(['appName' => 'RJIL_JioTV', 'deviceId' => $current['deviceId'],
                'refreshToken' => $current['refreshToken']], JSON_THROW_ON_ERROR)
        );
        $new = json_decode($body, true);
        if ($status !== 200 || empty($new['authToken'])) {
            return false;
        }
        foreach (['authToken', 'refreshToken', 'ssoToken'] as $key) {
            if (is_string($new[$key] ?? null) && $new[$key] !== '') {
                $current[$key] = $new[$key];
            }
        }
        saveAccount($current);
        return true;
    });
}
