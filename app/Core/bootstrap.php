<?php
// Copyright 2021-2026 SnehTV, Inc. • TechieSneh
declare(strict_types=1);

ini_set('display_errors', '0');
date_default_timezone_set('Asia/Kolkata');
define('ROOT', dirname(__DIR__, 2));
define('STORAGE', getenv('TSJIO_STORAGE') ?: ROOT . '/storage');

function fail(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

set_exception_handler(static function (Throwable $error): void {
    // URLs and upstream body text may contain credentials.
    error_log(sprintf('JioTV %s at %s:%d', get_class($error), basename($error->getFile()), $error->getLine()));
    fail(500, 'Unable to complete this request. Check the server log and storage permissions.');
});

require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/Apis.php';
require_once __DIR__ . '/Routes.php';

function localAddress(string $ip): bool
{
    if (in_array($ip, ['127.0.0.1', '::1'], true)) {
        return true;
    }
    return setting('allow_lan') && filter_var($ip, FILTER_VALIDATE_IP)
        && preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.|f[cd][0-9a-f]{2}:)/i', $ip);
}

function https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function origin(): string
{
    $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^(\[[a-f0-9:]+\]|[a-z0-9.-]+)(?::[0-9]{1,5})?$/D', $host, $matches)) {
        fail(400, 'Invalid host.');
    }
    $name = trim($matches[1], '[]');
    if ($name !== 'localhost' && !localAddress($name) && $name !== setting('hostname')) {
        fail(403, 'Use localhost or your configured hostname.');
    }
    return (https() ? 'https://' : 'http://') . $host;
}

// Build paths from the front controller, including installations under /TS-JioTV/.
function basePath(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $base = preg_replace('~/(?:app/(?:catchup/|login/)?)?[^/]+\.php$~i', '', $script);
    // Under an Apache Alias, internal rewrites can drop the mount prefix
    // from SCRIPT_NAME. Retain the public prefix of an app route instead.
    $request = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
    if (preg_match('~^(.*)/app/.*$~iD', $request, $match)) {
        $base = $match[1];
    }
    $base = trim(rawurldecode($base), '/');
    return $base === '' ? '/' : '/' . implode('/', array_map('rawurlencode', explode('/', $base))) . '/';
}

function appUrl(string $route = ''): string
{
    return basePath() . 'app/' . $route;
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function query(string $name, int $max = 4096): string
{
    $value = $_GET[$name] ?? '';
    if (!is_string($value) || strlen($value) > $max || preg_match('/[\x00-\x1f\x7f]/', $value)) {
        fail(400, 'Invalid request parameter.');
    }
    return $value;
}

function channelId(string $value): string
{
    if (!preg_match('/^[0-9]{1,10}$/D', $value)) {
        fail(400, 'Invalid channel.');
    }
    return $value;
}

function pageData(int $count): array
{
    $hex = query('data');
    if (!ctype_xdigit($hex) || strlen($hex) % 2) {
        fail(400, 'Invalid channel link.');
    }
    $fields = explode('=?=', hex2bin($hex));
    if (count($fields) < $count || !preg_match('/^[^\x00-\x1f]{1,300}$/uD', $fields[0])) {
        fail(400, 'Incomplete channel link.');
    }
    channelId($fields[1]);
    return $fields;
}

function redirectTo(string $path): void
{
    header('Location: ' . $path, true, 303);
    exit;
}

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (getenv('TSJIO_SESSIONS')) {
        session_save_path(getenv('TSJIO_SESSIONS'));
    }
    session_name('TSJIO' . substr(hash('sha256', ROOT), 0, 10));
    session_set_cookie_params(['httponly' => true, 'secure' => https(), 'samesite' => 'Lax', 'path' => basePath()]);
    if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1])) {
        throw new RuntimeException('Session storage unavailable');
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        fail(405, 'Use the account form.');
    }
    startSession();
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])
        || (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== origin())) {
        fail(403, 'This form has expired. Reload the page and try again.');
    }
}

function contentPolicy(bool $player = false): string
{
    $scripts = $player ? ' ' . JW_PLATFORM . ' ' . JW_CDN : '';
    $styles = $player ? " 'unsafe-inline'" : '';
    $images = JIO_BROWSER_ORIGIN . ($player ? ' data:' : '');
    $connections = $player ? ' ' . JW_ENTITLEMENTS . ' ' . JW_CDN : '';
    $media = JIO_BROWSER_ORIGIN . ' ' . FALLBACK_ORIGIN;
    return "default-src 'self'; script-src 'self'$scripts; style-src 'self'$styles; img-src 'self' $images; "
        . "media-src 'self' blob: $media; "
        . "connect-src 'self' $media$connections; "
        . "worker-src 'self' blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'";
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    // Native form POSTs need their Origin for requirePost(). Keep referrers local.
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Cache-Control: private, no-store');
    header('Content-Security-Policy: ' . contentPolicy());
    if (!localAddress($_SERVER['REMOTE_ADDR'] ?? '')) {
        fail(403, 'Local access only. Enable allow_lan on a trusted private network to use other devices.');
    }
    origin();
}

require_once __DIR__ . '/Storage.php';
require_once __DIR__ . '/SettingsLock.php';
require_once __DIR__ . '/Http.php';
require_once __DIR__ . '/Account.php';
require_once __DIR__ . '/Catalog.php';
