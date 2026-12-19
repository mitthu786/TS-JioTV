<?php
declare(strict_types=1);
require_once __DIR__ . '/Core/bootstrap.php';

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
            $message = 'Could not save settings. Check write access to config.local.ini and the project directory.';
        }
    }
}
$unlocked = settingsUnlocked();
if ($unlocked && !$values) {
    foreach (CONFIG_DEFAULTS as $key => $_) {
        $values[$key] = setting($key);
    }
}
require __DIR__ . '/Views/settings.php';
