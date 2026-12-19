<?php
require_once dirname(__DIR__) . '/Core/bootstrap.php';
requirePost();
requireSettings();
locked('account', static function () {
    forgetLegacyFiles();
    if (is_file(STORAGE . '/account.php') && !unlink(STORAGE . '/account.php')) {
        throw new RuntimeException('Could not remove account');
    }
});
session_regenerate_id(true);
$_SESSION = ['notice' => 'Signed out on this server.'];
redirectTo(basePath());
