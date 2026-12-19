<?php
$page = 'login';
$title = $verify ? 'Verify OTP' : 'Sign in';
require __DIR__ . '/header.php';
?>
<main class="login-main">
    <section class="login-box">
        <h1><?= $verify ? 'Enter your code' : 'Sign in to JioTV+' ?></h1>
        <p><?= $verify ? 'Enter the six-digit code sent to +91 ••••••' . e(substr($number, -4)) . '.' : 'Use your Jio mobile number to receive a one-time password.' ?></p>
        <?php if ($message): ?><p class="error" role="alert"><?= e($message) ?></p><?php endif ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <?php if ($verify): ?>
                <label for="otp">Verification code</label>
                <input required inputmode="numeric" id="otp" name="otp" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="000000" autofocus>
            <?php else: ?>
                <label for="username">Mobile number (+91)</label>
                <input required type="tel" name="username" id="username" maxlength="10" pattern="[6-9][0-9]{9}" value="<?= e($number) ?>" autocomplete="tel-national" placeholder="10-digit number" autofocus>
            <?php endif ?>
            <button class="button primary"><?= $verify ? 'Verify and sign in' : 'Send OTP' ?><?= icon('next') ?></button>
            <?php if ($verify): ?>
                <a class="link" href="<?= appUrl('login/') ?>">Change number</a>
                <button id="resend" class="link" name="resend" value="1" formnovalidate data-wait="<?= max(0, $challenge['time'] + 30 - time()) ?>">Resend OTP</button>
            <?php endif ?>
        </form>
    </section>
</main>
<?php require __DIR__ . '/footer.php';
