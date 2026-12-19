<?php
$page = 'settings';
$title = 'Settings';
require __DIR__ . '/header.php';
?>
<?php if (!$unlocked): ?>
<main class="login-main">
    <section class="login-box">
        <div class="lock-icon"><?= icon('lock') ?></div>
        <h1>Unlock settings</h1>
        <p>Enter your settings password to manage the shared account, playback and network.</p>
        <?php if ($message): ?><p class="error" role="alert"><?= e($message) ?></p><?php endif ?>
        <form method="post">
            <input type="hidden" name="action" value="unlock">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <label for="password">Settings password</label>
            <input required type="password" name="password" id="password" autocomplete="current-password" autofocus>
            <button class="button primary">Unlock settings <?= icon('next') ?></button>
        </form>
    </section>
</main>
<?php else:
    $user = $viewer['sessionAttributes']['user'] ?? [];
    $mobile = preg_replace('/[^0-9]/', '', (string)($user['mobile'] ?? ''));
?>
<main class="wrap preferences" data-expires="<?= $_SESSION['settingsUntil'] - time() ?>">
    <div class="settings-head">
        <h1>Settings</h1>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <button class="button secondary" name="action" value="lock"><?= icon('lock') ?>Lock now</button>
        </form>
    </div>
    <div class="settings-grid">
        <div>
            <section>
                <h2><?= icon('user') ?>Account</h2>
                <?php if ($viewer): ?>
                    <strong><?= e($user['commonName'] ?? 'JioTV account') ?></strong>
                    <?php if ($mobile): ?><p>+91 ••••••<?= e(substr($mobile, -4)) ?></p><?php endif ?>
                    <?php if ($expiry = tokenExpiry($viewer)): ?><p>Session expires <?= date('d M Y, g:i A', $expiry) ?> IST</p><?php endif ?>
                    <div class="actions">
                        <button class="button secondary" data-dialog="refresh">Refresh session</button>
                        <a class="link" href="<?= appUrl('login/') ?>">Switch account</a>
                        <button class="link" data-dialog="logout">Sign out</button>
                    </div>
                <?php else: ?>
                    <p>Sign in to watch live channels and catch-up TV.</p>
                    <a class="button secondary" href="<?= appUrl('login/') ?>">Sign in</a>
                <?php endif ?>
            </section>
            <section>
                <h2><?= icon('lock') ?>Settings lock</h2>
                <p>Locks automatically 15 minutes after unlocking. To change the password, edit <code>lock_password</code> in <code>config.ini</code>.</p>
                <?php if (lockPassword() === '1234'): ?><p class="warning">The default password is active. Change it before sharing this server.</p><?php endif ?>
            </section>
        </div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="save">
            <?php if ($message): ?><p class="warning" role="alert"><?= e($message) ?></p><?php endif ?>
            <section>
                <h2><?= icon('play') ?>Playback</h2>
                <label class="setting-row">
                    <span>Prefer Widevine<small>Start with DASH when supported. Use HLS as a fallback.</small></span>
                    <input type="checkbox" role="switch" name="prefer_drm" <?= $values['prefer_drm'] ? 'checked' : '' ?>>
                </label>
                <label class="setting-row">
                    <span>Relay HLS segments<small>Keep media requests on this server. DASH always uses the relay.</small></span>
                    <input type="checkbox" role="switch" name="proxy" <?= $values['proxy'] ? 'checked' : '' ?>>
                </label>
            </section>
            <section>
                <h2><?= icon('globe') ?>Network</h2>
                <label class="setting-row">
                    <span>Allow LAN access<small>Devices on your private network can watch using the shared account.</small></span>
                    <input type="checkbox" role="switch" name="allow_lan" <?= $values['allow_lan'] ? 'checked' : '' ?>>
                </label>
                <label>Local proxy <small>Optional</small>
                    <input type="text" name="local_proxy" placeholder="http://127.0.0.1:8080" value="<?= e($values['local_proxy']) ?>" maxlength="100" spellcheck="false">
                </label>
                <label>Custom hostname <small>Optional</small>
                    <input type="text" name="hostname" placeholder="tv.home" value="<?= e($values['hostname']) ?>" maxlength="253" spellcheck="false">
                </label>
            </section>
            <div class="actions">
                <button class="button primary">Save changes</button>
                <a class="link" href="<?= settingsUrl() ?>">Discard changes</a>
            </div>
        </form>
    </div>
</main>
<script defer src="<?= $assets ?>js/settings.js"></script>
<?php endif; require __DIR__ . '/footer.php';
