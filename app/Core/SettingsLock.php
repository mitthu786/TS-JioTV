<?php
declare(strict_types=1);

function lockPassword(): string
{
    $password = setting('lock_password');
    if (!is_string($password) || $password === '') {
        fail(503, 'Set a non-empty lock_password in config.ini.');
    }
    return $password;
}

function settingsSignature(): string
{
    return hash_hmac('sha256', 'settings:' . lockPassword(), secretKey());
}

function settingsUnlocked(): bool
{
    return ($_SESSION['settingsUntil'] ?? 0) > time()
        && hash_equals(settingsSignature(), $_SESSION['settingsSignature'] ?? '');
}

function requireSettings(): void
{
    startSession();
    if (!settingsUnlocked()) {
        redirectTo(settingsUrl());
    }
}

function unlockSettings(string $password): bool
{
    $valid = locked('settingsAttempts', static function () use ($password) {
        $now = time();
        $rows = json_decode(readStored('settingsAttempts'), true) ?: [];
        $rows = array_filter($rows, static fn($row) => $row['until'] > $now);
        $key = hash('sha256', $_SERVER['REMOTE_ADDR']);
        $rows[$key] ??= ['count' => 0, 'until' => $now + 600];
        if ($rows[$key]['count'] >= 5) {
            header('Retry-After: ' . ($rows[$key]['until'] - $now));
            http_response_code(429);
            return false;
        }
        $ok = hash_equals(lockPassword(), $password);
        if ($ok) {
            unset($rows[$key]);
        } else {
            $rows[$key]['count']++;
        }
        storeValue('settingsAttempts', json_encode($rows, JSON_THROW_ON_ERROR));
        return $ok;
    });
    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['settingsSignature'] = settingsSignature();
        $_SESSION['settingsUntil'] = time() + 900;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $valid;
}
