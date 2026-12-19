<?php
require_once dirname(__DIR__) . '/Core/bootstrap.php';
requirePost();
requireSettings();
$_SESSION['notice'] = refreshAccount(account()) ? 'Session refreshed.' : 'Could not refresh. Please sign in again.';
redirectTo(settingsUrl());
