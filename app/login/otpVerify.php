<?php
require_once dirname(__DIR__) . '/Core/bootstrap.php';

startSession();
if (account()) {
    requireSettings();
}
$verify = true;
$message = '';
if (empty($_SESSION['challenge'])) {
    redirectTo(appUrl('login/'));
}
$challenge = &$_SESSION['challenge'];
$number = $challenge['mobile'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    if (isset($_POST['resend'])) {
        if ($challenge['time'] > time() - 30 || !allowOtp('send')) {
            $message = 'Please wait before requesting another code.';
        } elseif (otpRequest($number)) {
            $challenge['time'] = time();
            $challenge['tries'] = 0;
            redirectTo(appUrl('login/otpVerify.php'));
        } else {
            $message = 'Could not resend the code. Try again later.';
        }
    } else {
        $code = $_POST['otp'] ?? '';
        if (!is_string($code) || !preg_match('/^\d{6}$/D', $code)) {
            $message = 'Enter all six digits.';
        } elseif ($challenge['time'] < time() - 600 || $challenge['tries'] >= 5) {
            $message = 'Request a new code to continue.';
        } elseif (!allowOtp('verify')) {
            $message = 'Too many attempts. Please try again later.';
        } else {
            $challenge['tries']++;
            if (otpRequest($number, $code)) {
                $return = $_SESSION['watch'] ?? basePath();
                session_regenerate_id(true);
                $_SESSION = ['notice' => 'Signed in successfully.'];
                redirectTo($return);
            }
            $message = 'Could not verify that code. Check it or request a new one.';
        }
    }
}
require ROOT . '/app/Views/login.php';
