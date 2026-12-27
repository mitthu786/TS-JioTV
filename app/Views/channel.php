<?php
require_once ROOT . '/app/Core/Guide.php';
$page = 'details';
$logo = $entry['logo'] ?? $logo;
$title = $entry['name'] ?? str_replace('_', ' ', $logo);
$play = watchUrl($id);
$today = guide($id, 0);
$category = $entry['genre'] ?? $today['channel_category_name'] ?? '';
header('Vary: X-Program-Guide');
if (($_SERVER['HTTP_X_PROGRAM_GUIDE'] ?? '') === 'now-next') {
    require_once __DIR__ . '/icons.php';
    require __DIR__ . '/programs.php';
    return;
}
$guide = !$catchup || $offset === null ? [] : ($offset === 0 ? $today : guide($id, $offset));
require __DIR__ . '/header.php';
?>
<main class="wrap">
    <section class="channel-info">
        <img src="<?= e(channelLogoUrl($logo)) ?>" alt="" data-fallback>
        <div>
            <h1><?= e($title) ?></h1>
            <p><?= e(implode(' · ', array_filter([$category, $entry['lang'] ?? '', !$catchup ? 'Live only' : '']))) ?></p>
        </div>
        <div class="channel-clock"><?= icon('clock') ?><span id="clock"><?= date('D, d M · g:i:s A') ?> IST</span></div>
    </section>
    <?php require __DIR__ . '/programs.php'; ?>
    <?php if ($catchup): ?>
        <h2>Catch-up TV</h2>
        <div class="days">
            <?php for ($day = 0; $day >= -7; --$day):
                $date = strtotime("$day days");
                $url = routeUrl("guide/$id/$day", "catchup/cp.php?id=$id&day=$day");
            ?>
            <a href="<?= e($url) ?>" <?= $offset === $day ? 'aria-current="date"' : '' ?>>
                <?= $day === 0 ? 'Today' : ($day === -1 ? 'Yesterday' : date('l', $date)) ?>
                <b><?= date('d M', $date) ?></b>
            </a>
            <?php endfor ?>
        </div>
        <?php if ($offset !== null):
            $count = 0;
            $nowTs = time(); ?>
            <div class="episodes">
                <?php foreach ((array)($guide['epg'] ?? []) as $episode):
                    if (empty($episode['startEpoch']) || empty($episode['endEpoch']) || empty($episode['srno'])) {
                        continue;
                    }
                    $start = (int)($episode['startEpoch'] / 1000);
                    $end = (int)($episode['endEpoch'] / 1000);
                    $name = $episode['showname'] ?? 'Program';
                    $begin = gmdate('Ymd\THis', $start);
                    $finish = gmdate('Ymd\THis', $end);
                    if (!validProgram($episode['srno'], $begin, $finish)) {
                        continue;
                    }
                    $count++;
                    $isFuture = $start > $nowTs;
                    $isLiveNow = $start <= $nowTs && $end > $nowTs;
                    $url = $isLiveNow ? $play : replayUrl($id, $episode['srno'], $begin, $finish, $name);
                    $poster = programPoster($episode);
                ?>
                <?php if ($isFuture): ?>
                <div class="episode upcoming" aria-disabled="true">
                    <?php if ($poster): ?><img data-fallback loading="lazy" src="<?= e($poster) ?>" alt=""><?php endif ?>
                    <time><?= date('d M · g:i A', $start) ?> – <?= date('g:i A', $end) ?> IST</time>
                    <h3><?= e($name) ?></h3><p><?= e($episode['description'] ?? '') ?></p>
                    <span class="link upcoming-label"><?= icon('clock') ?> Upcoming</span>
                </div>
                <?php else: ?>
                <a class="episode" href="<?= e($url) ?>">
                    <?php if ($poster): ?><img data-fallback loading="lazy" src="<?= e($poster) ?>" alt=""><?php endif ?>
                    <time><?= date('d M · g:i A', $start) ?> – <?= date('g:i A', $end) ?> IST</time>
                    <h3><?= e($name) ?></h3><p><?= e($episode['description'] ?? '') ?></p>
                    <span class="link"><?= $isLiveNow ? icon('live') . ' Watch Live' : icon('play') . ' Watch now' ?></span>
                </a>
                <?php endif ?>
                <?php endforeach ?>
            </div>
            <?php if (!$count): ?><div class="empty"><h3>No programs available</h3><p>Try another day or reload the guide.</p><a class="link" href="">Retry</a></div><?php endif ?>
        <?php endif ?>
    <?php endif ?>
</main>
<script defer src="<?= $assets ?>js/guide.js"></script>
<?php require __DIR__ . '/footer.php';
