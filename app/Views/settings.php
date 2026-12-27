<?php
$page = 'settings';
$title = 'Settings';
require __DIR__ . '/header.php';
?>
<?php if (!$unlocked): ?>
<main class="login-main">
    <section class="login-box unlock-card">
        <div class="lock-icon"><?= icon('lock') ?></div>
        <h1>Unlock settings</h1>
        <p>Enter your settings password to manage the shared account, playback, network and server health.</p>
        <?php if ($message): ?><p class="error" role="alert"><?= e($message) ?></p><?php endif ?>
        <form method="post">
            <input type="hidden" name="action" value="unlock">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <label for="password">Settings password</label>
            <div class="password-field">
                <input required type="password" name="password" id="password" autocomplete="current-password" autofocus>
                <button type="button" class="round pw-toggle" id="togglePw" aria-label="Show password" aria-pressed="false" title="Show password"><?= icon('eye') ?></button>
            </div>
            <button class="button primary">Unlock settings <?= icon('next') ?></button>
        </form>
        <p class="unlock-hint">Change <code>lock_password</code> inside <code>config.ini</code> to update this password.</p>
    </section>
</main>
<script defer src="<?= $assets ?>js/settings.js"></script>
<?php else:
    $user = $viewer['sessionAttributes']['user'] ?? [];
    $mobile = preg_replace('/[^0-9]/', '', (string)($user['mobile'] ?? ''));
    $displayName = trim((string)($user['commonName'] ?? '')) ?: 'JioTV account';
    $initial = strtoupper(substr($displayName, 0, 1));
    $expiry = $viewer ? tokenExpiry($viewer) : 0;
    $sessionExpired = $expiry > 0 && $expiry <= time();
    $lockSeconds = max(0, (int)($_SESSION['settingsUntil'] - time()));
    $isDefaultPw = lockPassword() === '1234';
    $catalogAgeMin = $health['catalog']['age'] !== null ? intdiv($health['catalog']['age'], 60) : null;
    $allExtOk = !in_array(false, $health['extensions'], true);
?>
<main class="wrap preferences" data-expires="<?= $lockSeconds ?>">
    <div class="settings-head">
        <div>
            <h1>Settings</h1>
            <p class="settings-sub">Manage your shared account, playback, network and server health.</p>
        </div>
        <div class="settings-head-actions">
            <span class="lock-timer" title="Time remaining before settings lock automatically"><?= icon('clock') ?><span id="lockCountdown"><?= sprintf('%d:%02d', intdiv($lockSeconds, 60), $lockSeconds % 60) ?></span></span>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button class="button secondary" name="action" value="lock"><?= icon('lock') ?>Lock now</button>
            </form>
        </div>
    </div>

    <?php if ($isDefaultPw): ?>
        <div class="settings-alert" role="alert">
            <?= icon('lock') ?>
            <div>
                <strong>Default password is active.</strong>
                <span>Edit <code>lock_password</code> in <code>config.ini</code> before sharing this server on a network.</span>
            </div>
        </div>
    <?php endif ?>

    <div class="settings-grid">
        <div class="settings-col">
            <section class="settings-card">
                <h2><?= icon('user') ?>Account</h2>
                <?php if ($viewer): ?>
                    <div class="account-profile">
                        <div class="account-avatar" aria-hidden="true"><?= e($initial) ?></div>
                        <div class="account-meta">
                            <strong><?= e($displayName) ?></strong>
                            <?php if ($mobile): ?><span>+91 ••••••<?= e(substr($mobile, -4)) ?></span><?php endif ?>
                        </div>
                        <?php if ($expiry): ?>
                            <span class="badge <?= $sessionExpired ? 'bad' : 'ok' ?>"><?= $sessionExpired ? 'Expired' : 'Active' ?></span>
                        <?php endif ?>
                    </div>
                    <?php if ($expiry): ?>
                        <p class="account-expiry"><?= icon('clock') ?>Session <?= $sessionExpired ? 'expired' : 'expires' ?> <?= date('d M Y, g:i A', $expiry) ?> IST</p>
                    <?php endif ?>
                    <div class="actions account-actions">
                        <button type="button" class="button secondary" data-dialog="refresh"><?= icon('refresh') ?>Refresh session</button>
                        <a class="link" href="<?= appUrl('login/') ?>">Switch account</a>
                        <button type="button" class="link danger-link" data-dialog="logout">Sign out</button>
                    </div>
                <?php else: ?>
                    <div class="account-empty">
                        <p>No JioTV account is signed in yet. Sign in to watch live TV and catch-up.</p>
                        <a class="button primary" href="<?= appUrl('login/') ?>"><?= icon('user') ?>Sign in</a>
                    </div>
                <?php endif ?>
            </section>
            <section class="settings-card">
                <h2><?= icon('lock') ?>Security &amp; lock</h2>
                <p>Settings lock automatically after 15 minutes of unlocking and reject clients after 5 failed password attempts in a 10-minute window.</p>
                <p class="settings-note">To change the password, edit <code>lock_password</code> in <code>config.ini</code>. Settings overrides are saved to <code><?= e($health['configTarget']) ?></code>.</p>
            </section>
        </div>

        <form method="post" id="settingsForm" class="settings-form">
            <input type="hidden" name="csrf" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="save">
            <?php if ($message): ?><p class="settings-alert compact" role="alert"><?= e($message) ?></p><?php endif ?>
            <section class="settings-card">
                <h2><?= icon('play') ?>Playback</h2>
                <div class="setting-rows">
                    <label class="setting-row">
                        <span>Prefer Widevine<small>Start with DASH when supported by the browser. Use HLS as a fallback.</small></span>
                        <input type="checkbox" role="switch" name="prefer_drm" <?= $values['prefer_drm'] ? 'checked' : '' ?>>
                    </label>
                    <label class="setting-row">
                        <span>Relay HLS segments<small>Keep media requests on this server. DASH always uses the relay.</small></span>
                        <input type="checkbox" role="switch" name="proxy" <?= $values['proxy'] ? 'checked' : '' ?>>
                    </label>
                </div>
            </section>
            <section class="settings-card">
                <h2><?= icon('globe') ?>Network</h2>
                <div class="setting-rows">
                    <label class="setting-row">
                        <span>Allow LAN access<small>Devices on your private network can watch using the shared account.</small></span>
                        <input type="checkbox" role="switch" name="allow_lan" <?= $values['allow_lan'] ? 'checked' : '' ?>>
                    </label>
                </div>
                <div class="field-grid">
                    <label>Local proxy <small>Optional</small>
                        <input type="text" name="local_proxy" placeholder="http://127.0.0.1:8080" value="<?= e($values['local_proxy']) ?>" maxlength="100" spellcheck="false">
                    </label>
                    <label>Custom hostname <small>Optional</small>
                        <input type="text" name="hostname" placeholder="tv.home" value="<?= e($values['hostname']) ?>" maxlength="253" spellcheck="false">
                    </label>
                </div>
            </section>
            <div class="save-bar" id="saveBar">
                <span class="save-hint" id="saveHint">All changes saved.</span>
                <div class="actions">
                    <a class="link" href="<?= settingsUrl() ?>">Discard</a>
                    <button class="button primary" id="saveBtn">Save changes</button>
                </div>
            </div>
        </form>
    </div>

    <section class="health-panel" aria-labelledby="health-heading">
        <div class="health-head">
            <h2 id="health-heading"><?= icon('health') ?>System health &amp; cache</h2>
            <span class="badge <?= ($health['phpOk'] && $health['storageWritable'] && $allExtOk) ? 'ok' : 'bad' ?>">
                <?= ($health['phpOk'] && $health['storageWritable'] && $allExtOk) ? 'Healthy' : 'Attention needed' ?>
            </span>
        </div>

        <div class="health-stats">
            <div class="stat-tile">
                <span class="stat-label">PHP runtime</span>
                <strong class="stat-value"><?= e($health['phpVersion']) ?></strong>
                <span class="stat-meta"><?= e($health['phpSapi']) ?></span>
            </div>
            <div class="stat-tile">
                <span class="stat-label">Storage</span>
                <strong class="stat-value <?= $health['storageWritable'] ? 'is-ok' : 'is-bad' ?>"><?= $health['storageWritable'] ? 'Writable' : 'Read-only' ?></strong>
                <span class="stat-meta"><?= e($health['lockMode']) ?></span>
            </div>
            <div class="stat-tile">
                <span class="stat-label">Catalog cache</span>
                <strong class="stat-value"><?= $health['catalog']['exists'] ? number_format($health['catalog']['channels']) . ' ch' : 'Empty' ?></strong>
                <span class="stat-meta"><?= $health['catalog']['exists'] ? e(formatBytes($health['catalog']['size'])) . ($catalogAgeMin !== null ? ' · ' . $catalogAgeMin . 'm old' : '') : 'Not fetched yet' ?></span>
            </div>
            <div class="stat-tile">
                <span class="stat-label">EPG cache</span>
                <strong class="stat-value"><?= $health['epg']['files'] ?> <?= $health['epg']['files'] === 1 ? 'file' : 'files' ?></strong>
                <span class="stat-meta"><?= e(formatBytes($health['epg']['size'])) ?></span>
            </div>
        </div>

        <div class="health-grid">
            <div class="health-card">
                <h3>Environment</h3>
                <dl class="health-list">
                    <div><dt>Storage mode</dt><dd><?= e($health['storageSource']) ?></dd></div>
                    <div><dt>Sessions writable</dt><dd><span class="badge <?= $health['sessionWritable'] ? 'ok' : 'bad' ?>"><?= $health['sessionWritable'] ? 'Yes' : 'No' ?></span></dd></div>
                    <div><dt>Config target</dt><dd><code><?= e($health['configTarget']) ?></code></dd></div>
                    <div><dt>Watch history</dt><dd id="historyCount">—</dd></div>
                </dl>
            </div>
            <div class="health-card">
                <h3>PHP extensions</h3>
                <div class="ext-list">
                    <?php foreach ($health['extensions'] as $ext => $loaded): ?>
                        <span class="badge <?= $loaded ? 'ok' : 'bad' ?>"><?= e($ext) ?>: <?= $loaded ? 'OK' : 'Missing' ?></span>
                    <?php endforeach ?>
                </div>
            </div>
        </div>

        <div class="health-actions">
            <form method="post" class="maintenance-form">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button class="button secondary" name="action" value="refresh_catalog"><?= icon('refresh') ?>Refresh catalog</button>
            </form>
            <form method="post" class="maintenance-form">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button class="button secondary" name="action" value="clear_epg"><?= icon('trash') ?>Clear EPG cache</button>
            </form>
            <form method="post" class="maintenance-form">
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <button class="button secondary" name="action" value="test_upstream"><?= icon('wifi') ?>Test connectivity</button>
            </form>
            <button type="button" class="button secondary" id="clearHistory"><?= icon('clock') ?>Clear watch history</button>
        </div>

        <p class="health-status" id="historyStatus" role="status" hidden></p>

        <?php if ($upstreamResults): ?>
            <div class="probe-results" role="status">
                <?php foreach ($upstreamResults as $probe): ?>
                    <div class="probe-row">
                        <span class="badge <?= $probe['ok'] ? 'ok' : 'bad' ?>"><?= $probe['ok'] ? 'OK' : 'Fail' ?></span>
                        <strong><?= e($probe['name']) ?></strong>
                        <span class="probe-note"><?= e($probe['note']) ?></span>
                        <span class="probe-ms"><?= $probe['ms'] ?> ms</span>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
</main>
<script defer src="<?= $assets ?>js/settings.js"></script>
<?php endif; require __DIR__ . '/footer.php';
