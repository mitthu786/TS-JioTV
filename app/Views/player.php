<?php
if (!account()) {
    startSession();
    $_SESSION['watch'] = $live ? watchUrl($id) : replayUrl($id, $srno, $begin, $end, $name);
    redirectTo(appUrl('login/'));
}
$page = 'watch';
$entry ??= channelEntry($id);
$channel = $entry ?? ['id'=>$id, 'name'=>"Channel $id", 'genre'=>'', 'lang'=>''];
$suggestions = recommendedChannels(catalog()[0], $channel);
$guideUrl = $entry ? channelUrl($id) : appUrl('details.php?data=' . bin2hex($channel['name'] . '=?=' . $id));
header('Content-Security-Policy: ' . contentPolicy(true));
require __DIR__ . '/header.php';
?>
<main class="wrap">
    <div class="player-head">
        <span class="live"><?= $live ? 'LIVE' : 'CATCH-UP' ?></span>
        <h1><?= e($title) ?></h1>
        <a class="guide-link" href="<?= e($guideUrl) ?>" aria-label="Channel guide"><?= icon('clock') ?><span>Channel guide</span></a>
    </div>
    <div class="watch-layout">
        <div class="watch-player">
            <div id="stage" data-source="<?= e($source) ?>" data-title="<?= e($title) ?>" data-poster="<?= e($poster) ?>"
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
<script defer src="<?= $assets ?>js/player.js"></script>
<script defer src="<?= $assets ?>js/guide.js"></script>
<?php require __DIR__ . '/footer.php';
