<?php
if (!account()) {
    startSession();
    $_SESSION['watch'] = $live ? watchUrl($id) : replayUrl($id, $srno, $begin, $end, $name);
    redirectTo(appUrl('login/'));
}
$page = 'watch';
$entry ??= channelEntry($id);
$channel = $entry ?? ['id'=>$id, 'name'=>"Channel $id", 'genre'=>'', 'lang'=>''];
$allChannels = catalog()[0];
$suggestions = recommendedChannels($allChannels, $channel);
$prevChannel = $nextChannel = null;
$totalChannels = count($allChannels);
if ($totalChannels > 1) {
    foreach ($allChannels as $idx => $item) {
        if ($item['id'] === (string)$id) {
            $prevChannel = $allChannels[($idx - 1 + $totalChannels) % $totalChannels];
            $nextChannel = $allChannels[($idx + 1) % $totalChannels];
            break;
        }
    }
}
$guideUrl = $entry ? channelUrl($id) : appUrl('details.php?data=' . bin2hex($channel['name'] . '=?=' . $id));
header('Content-Security-Policy: ' . contentPolicy(true));
require __DIR__ . '/header.php';
?>
<main class="wrap">
    <div class="player-head">
        <span class="live"><?= $live ? 'LIVE' : 'CATCH-UP' ?></span>
        <h1><?= e($title) ?></h1>
        <div class="player-nav">
            <?php if ($prevChannel): ?>
                <a class="round" href="<?= e(watchUrl($prevChannel['id'])) ?>" title="Previous: <?= e($prevChannel['name']) ?>" aria-label="Previous channel: <?= e($prevChannel['name']) ?>"><?= icon('back') ?></a>
            <?php endif ?>
            <?php if ($nextChannel): ?>
                <a class="round" href="<?= e(watchUrl($nextChannel['id'])) ?>" title="Next: <?= e($nextChannel['name']) ?>" aria-label="Next channel: <?= e($nextChannel['name']) ?>"><?= icon('next') ?></a>
            <?php endif ?>
            <button type="button" class="guide-link" id="openDrawer" title="Switch channel (C)" aria-label="Switch channel"><?= icon('playlist') ?><span>Channels</span></button>
            <a class="guide-link" href="<?= e($guideUrl) ?>" aria-label="Channel guide"><?= icon('clock') ?><span>Channel guide</span></a>
        </div>
    </div>
    <div class="watch-layout">
        <div class="watch-player">
            <div id="stage" data-source="<?= e($source) ?>" data-title="<?= e($title) ?>" data-poster="<?= e($poster) ?>"
                 data-id="<?= e($id) ?>" data-channel-name="<?= e($channel['name']) ?>"
                 data-prev-url="<?= e($prevChannel ? watchUrl($prevChannel['id']) : '') ?>"
                 data-next-url="<?= e($nextChannel ? watchUrl($nextChannel['id']) : '') ?>"
                 data-catchup="<?= (int)!$live ?>" data-prefer-drm="<?= (int)setting('prefer_drm') ?>" data-library="<?= e(JW_LIBRARY) ?>">
                <div id="myElement"></div>
                <video id="fallback" hidden controls playsinline autoplay poster="<?= e($poster) ?>" aria-label="<?= e($title) ?>"></video>
            </div>
            <div class="player-controls">
                <label hidden>Source<select id="format">
                    <option value="hls">HLS</option>
                    <option value="widevine">DASH · Widevine</option>
                </select></label>
                <label hidden>Quality<select id="quality"></select></label>
                <label hidden>Audio<select id="audio"></select></label>
                <p role="status" id="status">Loading player…</p>
                <button type="button" class="round tool-btn" id="pip" title="Picture-in-Picture (P)" aria-label="Toggle Picture-in-Picture" hidden><?= icon('pip') ?></button>
                <button type="button" class="round tool-btn" id="openShortcuts" title="Keyboard shortcuts (?)" aria-label="Keyboard shortcuts"><?= icon('keyboard') ?></button>
                <a class="button secondary" id="browse-link" href="<?= e(basePath()) ?>" hidden>Browse channels</a>
                <a class="link" id="account-link" href="<?= e(appUrl('login/')) ?>" hidden>Sign in again</a>
                <button class="link" id="retry" hidden>Retry</button>
            </div>
        </div>
        <aside class="watch-guide" data-guide-url="<?= e($guideUrl) ?>" aria-label="Live on <?= e($channel['name']) ?>">
            <?php if (!$live): ?>
                <a class="replay-live" href="<?= e(watchUrl($id)) ?>"><?= icon('live') ?>Live on <?= e($channel['name']) ?><?= icon('next') ?></a>
            <?php endif ?>
            <div class="programs"><p class="guide-status" role="status">Loading live schedule…</p></div>
        </aside>
    </div>
    <?php if ($suggestions): ?>
        <section class="recommendations" aria-labelledby="recommended-heading">
            <h2 id="recommended-heading">Recommended channels</h2>
            <div class="grid">
                <?php foreach ($suggestions as $index => $item): ?>
                    <article class="card">
                        <a href="<?= e(watchUrl($item['id'])) ?>" title="Watch <?= e($item['name']) ?>">
                            <div class="tile tone<?= $index ?>">
                                <img data-fallback loading="lazy" src="<?= e(channelLogoUrl($item['logo'])) ?>" alt="">
                                <strong><?= e($item['name']) ?></strong>
                                <?= icon('play') ?>
                            </div>
                            <h3><?= e($item['name']) ?></h3>
                            <p><?= e(implode(' · ', array_filter([$item['genre'], $item['lang']]))) ?></p>
                        </a>
                    </article>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>
</main>
<dialog id="channelDrawer" class="drawer" aria-label="Switch channel">
    <div class="drawer-head">
        <h2>Channels</h2>
        <button type="button" class="round dismiss" aria-label="Close"><?= icon('close') ?></button>
    </div>
    <input type="search" id="drawerSearch" placeholder="Search channels…" aria-label="Search channels" autocomplete="off">
    <div class="drawer-list" id="drawerList" role="list"><p class="drawer-empty">Loading channels…</p></div>
</dialog>
<dialog id="shortcutsDialog" aria-label="Keyboard shortcuts">
    <button type="button" class="round dismiss" aria-label="Close"><?= icon('close') ?></button>
    <h2>Keyboard shortcuts</h2>
    <dl class="shortcuts-list">
        <div><dt><kbd>Space</kbd> / <kbd>K</kbd></dt><dd>Play / pause</dd></div>
        <div><dt><kbd>M</kbd></dt><dd>Mute / unmute</dd></div>
        <div><dt><kbd>F</kbd></dt><dd>Toggle fullscreen</dd></div>
        <div><dt><kbd>P</kbd></dt><dd>Toggle Picture-in-Picture</dd></div>
        <div><dt><kbd>C</kbd></dt><dd>Channel switcher drawer</dd></div>
        <div><dt><kbd>↑</kbd> / <kbd>↓</kbd></dt><dd>Volume up / down</dd></div>
        <div><dt><kbd>←</kbd> / <kbd>→</kbd></dt><dd><?= $live ? 'Previous / next channel' : 'Seek −10s / +10s' ?></dd></div>
        <div><dt><kbd>R</kbd></dt><dd>Renew / reload stream</dd></div>
        <div><dt><kbd>?</kbd></dt><dd>Show / hide shortcuts</dd></div>
    </dl>
</dialog>
<script defer src="<?= $assets ?>js/player.js"></script>
<script defer src="<?= $assets ?>js/guide.js"></script>
<?php require __DIR__ . '/footer.php';
