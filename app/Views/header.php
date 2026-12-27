<?php
require_once __DIR__ . '/icons.php';
startSession();
$viewer = account();
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$csrf = $_SESSION['csrf'];
session_write_close();
$home = basePath();
$assets = appUrl('assets/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#090b11">
    <meta name="author" content="Techie Sneh (SnehTV)">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <link rel="manifest" href="<?= e($home) ?>manifest.json">
    <title><?= e($title) ?> · JioTV+</title>
    <link rel="icon" href="<?= $assets ?>images/mark.svg">
    <link rel="preload" as="font" type="font/woff2" href="<?= $assets ?>vendor/manrope.woff2" crossorigin>
    <link rel="stylesheet" href="<?= $assets ?>css/app.css">
    <?php if ($page === 'watch'): ?>
        <link rel="stylesheet" href="<?= $assets ?>css/player.css">
        <link rel="stylesheet" href="<?= $assets ?>css/watch.css">
    <?php endif ?>
    <script src="<?= $assets ?>js/app.js" defer></script>
</head>
<body data-root="<?= e($home) ?>" data-routes="<?= cleanRoutes() ? 'clean' : 'php' ?>" class="<?= e($page) ?>">
<header class="top"><div class="wrap bar">
    <a class="brand" href="<?= $home ?>" aria-label="JioTV Plus home"><img width="38" height="38" src="<?= $assets ?>images/mark.svg" alt="">JioTV<span>+</span></a>
    <nav aria-label="Browse">
        <?php foreach (['live' => ['live','Live TV'], 'catchup' => ['clock','Catch-up'], 'saved' => ['list','My List']] as $key => [$symbol,$label]): ?>
            <a href="<?= $home ?>?view=<?= $key ?>" data-view="<?= $key ?>"><?= icon($symbol) . $label ?></a>
        <?php endforeach ?>
    </nav>
    <div class="tools">
        <form class="search" action="<?= $home ?>" role="search">
            <?= icon('search') ?><input name="q" type="search" id="search" maxlength="100" placeholder="Search channels" aria-label="Search channels"><kbd>/</kbd>
        </form>
        <button class="round mobile-search" aria-label="Search channels"><?= icon('search') ?></button>
        <button class="round" data-dialog="playlist" aria-label="M3U playlist" title="M3U playlist"><?= icon('playlist') ?></button>
        <a class="round settings-link" href="<?= settingsUrl() ?>" title="Settings" aria-label="Settings" <?= $page === 'settings' ? 'aria-current="page"' : '' ?>><?= icon('settings') ?></a>
        <?php if (!$viewer): ?>
            <a class="button secondary" href="<?= appUrl('login/') ?>"><?= icon('user') ?>Sign in</a>
        <?php endif ?>
    </div>
</div></header>
<?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif ?>
<dialog id="playlist" aria-label="M3U playlist">
    <button class="round dismiss" aria-label="Close"><?= icon('close') ?></button>
    <h2>M3U playlist</h2>
    <p>Paste this URL into your IPTV player. Use the server’s LAN address for other devices on a trusted network.</p>
    <label>Include<select id="playlistScope"><option value="">All channels</option><option value="1">Channels with catch-up</option></select></label>
    <label>Group by<select id="playlistGroup"><option value="">Genre</option><option value="lang">Language</option></select></label>
    <label>Link format<select id="playlistFormat"><option value="">Automatic</option><option value="1">Portable (.php links)</option></select></label>
    <label for="playlistUrl">Playlist URL</label>
    <input id="playlistUrl" readonly value="<?= e(origin() . playlistUrl()) ?>">
    <div class="actions"><button class="button primary" id="copy">Copy URL</button><a class="button secondary" download="TS-JioTV.m3u" href="<?= playlistUrl() ?>">Download</a></div>
</dialog>
<?php if ($page === 'settings' && $unlocked && $viewer): ?>
<?php foreach (['logout' => ['Sign out', 'This signs out all devices using this server.', 'logout'], 'refresh' => ['Refresh session', 'Request a new session token from JioTV.', 'refreshLogin']] as $id => [$label,$description,$route]): ?>
<dialog id="<?= $id ?>" aria-label="<?= $label ?>">
    <h2><?= $label ?>?</h2><p><?= $description ?></p>
    <form method="post" action="<?= appUrl('login/' . $route . '.php') ?>" class="actions">
        <input name="csrf" type="hidden" value="<?= $csrf ?>">
        <button class="button primary"><?= $label ?></button>
        <button type="button" class="button secondary dismiss">Cancel</button>
    </form>
</dialog>
<?php endforeach; endif ?>
