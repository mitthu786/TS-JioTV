<?php
require_once dirname(__DIR__) . '/Core/bootstrap.php';

startSession();
if (account()) {
    requireSettings();
}
$verify = false;
$message = '';
$number = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    $number = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    if (!preg_match('/^[6-9]\d{9}$/D', $number)) {
        $message = 'Enter a valid 10-digit Indian mobile number.';
    } elseif (!allowOtp('send')) {
        $message = 'Please wait before requesting another code.';
    } elseif (!otpRequest($number)) {
        $message = 'Could not send a code. Check your number and try again.';
    } else {
        $_SESSION['challenge'] = ['mobile' => $number, 'time' => time(), 'tries' => 0];
        redirectTo(appUrl('login/otpVerify.php'));
    }
}
require ROOT . '/app/Views/login.php';
