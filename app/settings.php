<?php
declare(strict_types=1);
require_once __DIR__ . '/Core/bootstrap.php';
require_once __DIR__ . '/Core/Health.php';

startSession();
$message = '';
$values = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    $action = $_POST['action'] ?? '';
    if ($action === 'unlock') {
        $password = $_POST['password'] ?? '';
        if (unlockSettings(is_string($password) ? $password : '')) {
            redirectTo(settingsUrl());
        }
        $message = http_response_code() === 429
            ? 'Too many attempts. Try again in ten minutes.' : 'Incorrect settings password. Try again.';
    } else {
        requireSettings();
        if ($action === 'lock') {
            unset($_SESSION['settingsUntil'], $_SESSION['settingsSignature'], $_SESSION['challenge']);
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirectTo(settingsUrl());
        }
        if ($action === 'refresh_catalog') {
            [$channels, $stale] = refreshCatalog();
            $_SESSION['notice'] = $stale
                ? 'Could not refresh catalog from upstream. Keeping saved/fallback channels (' . count($channels) . ').'
                : 'Catalog refreshed (' . count($channels) . ' channels).';
            redirectTo(settingsUrl());
        }
        if ($action === 'clear_epg') {
            $removed = clearEpgCache();
            $_SESSION['notice'] = 'Cleared ' . $removed . ' cached guide ' . ($removed === 1 ? 'file.' : 'files.');
            redirectTo(settingsUrl());
        }
        if ($action === 'test_upstream') {
            $_SESSION['upstreamResults'] = testUpstreamConnectivity();
            redirectTo(settingsUrl());
        }
        if ($action !== 'save') {
            fail(400, 'Unknown settings action.');
        }
        try {
            $values = configInput($_POST);
            saveConfig($values);
            $_SESSION['notice'] = 'Settings saved. Reopen active streams to apply playback changes.';
            redirectTo(settingsUrl());
        } catch (InvalidArgumentException $error) {
            $message = $error->getMessage();
        } catch (RuntimeException $error) {
            $message = 'Could not save settings. Check write access to config.local.ini, the project directory, or storage.';
        }
    }
}
$unlocked = settingsUnlocked();
$health = [];
$upstreamResults = [];
if ($unlocked) {
    if (!$values) {
        foreach (CONFIG_DEFAULTS as $key => $_) {
            $values[$key] = setting($key);
        }
    }
    $health = healthSnapshot();
    $upstreamResults = $_SESSION['upstreamResults'] ?? [];
    unset($_SESSION['upstreamResults']);
}
require __DIR__ . '/Views/settings.php';
