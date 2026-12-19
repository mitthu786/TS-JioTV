<?php
$now = time();
[$current, $next] = livePrograms($id, $today, $now);
$show = $current['row'] ?? [];
$showTitle = $show['showname'] ?? $title;
$description = trim((string)($show['description'] ?? ''));
$poster = programPoster($show);
$upcoming = $next['row'] ?? [];
$nextPoster = programPoster($upcoming);
$logoUrl = channelLogoUrl($logo);
$number = (int)($show['episode_num'] ?? 0);
$genre = $show['showGenre'] ?? [];
$meta = array_filter([
    is_array($genre) ? ($genre[0] ?? '') : $genre,
    $number > 0 ? 'Episode ' . $number : '',
    $show['pcr'] ?? '',
]);
?>
<section class="programs" aria-label="Live schedule" data-now="<?= $now ?>"
         data-start="<?= $current['start'] ?? 0 ?>" data-end="<?= $current['end'] ?? 0 ?>"
         data-next="<?= $next['start'] ?? 0 ?>">
    <article class="on-air">
        <div class="program-art">
            <img class="art-logo" src="<?= e($logoUrl) ?>" alt="" data-fallback>
            <?php if ($poster): ?>
                <img class="art-poster" src="<?= e($poster) ?>" alt="" fetchpriority="high" data-fallback>
            <?php endif ?>
        </div>
        <div class="program-copy">
            <div class="eyebrow"><span class="live">LIVE</span><?= $current ? 'Now playing' : 'Live TV' ?></div>
            <?php if ($current): ?>
                <h2><?= e($showTitle) ?></h2>
                <?php if ($meta): ?><p class="program-meta"><?= e(implode(' · ', $meta)) ?></p><?php endif ?>
                <?php if ($description !== '' && strcasecmp($description, trim($showTitle)) !== 0): ?>
                    <p class="synopsis"><?= e($description) ?></p>
                <?php endif ?>
                <div class="airtime">
                    <span><?= e(programTimes($current, $now)) ?></span>
                    <strong data-remaining><?= minutesUntil($current['end'], $now) ?> left</strong>
                </div>
                <progress aria-label="Program progress" max="<?= $current['end'] - $current['start'] ?>" value="<?= $now - $current['start'] ?>"></progress>
            <?php else: ?>
                <h2><?= e($title) ?></h2>
                <p class="synopsis">Current program details are unavailable.</p>
            <?php endif ?>
            <a class="button primary" href="<?= e($play) ?>"><?= icon('play') ?>Watch Live</a>
        </div>
    </article>
    <article class="up-next">
        <?php if ($next): ?>
            <div class="program-art">
                <img class="art-logo" src="<?= e($logoUrl) ?>" alt="" data-fallback>
                <?php if ($nextPoster): ?><img class="art-poster" src="<?= e($nextPoster) ?>" alt="" data-fallback><?php endif ?>
            </div>
            <div class="next-copy">
                <p class="eyebrow">Up next</p>
                <h3><?= e($upcoming['showname'] ?? 'Next program') ?></h3>
                <p><?= e(programTimes($next, $now)) ?></p>
            </div>
            <span class="next-in"><?= icon('clock') ?><span data-next-in>Starts in <?= minutesUntil($next['start'], $now) ?></span></span>
        <?php else: ?>
            <p class="eyebrow">Up next</p>
            <span>The next program hasn't been listed yet.</span>
        <?php endif ?>
    </article>
</section>
