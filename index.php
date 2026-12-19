<?php
require_once __DIR__ . '/app/Core/bootstrap.php';
require_once ROOT . '/app/Core/Banners.php';
$title = 'Live TV';
$page = 'home';
$channels = catalog()[0];
startSession();
$slides = featuredBanners($channels, $_SESSION['openingBanner'] ?? null);
$showHero = (query('view') ?: 'live') === 'live'
    && !array_filter([query('q'), query('lang'), query('genre'), query('quality'), query('availability')], 'strlen');
if ($showHero && $slides) {
    $_SESSION['openingBanner'] = $slides[0]['id'];
}
require ROOT . '/app/Views/header.php';
?>
<main>
    <section class="hero" aria-label="Featured channels" aria-roledescription="carousel" <?= $showHero && $slides ? '' : 'hidden' ?>>
        <?php foreach ($slides as $i => $channel):
            $id = $channel['id'];
            $url = watchUrl($id);
        ?>
        <article class="slide <?= e($channel['art']) ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($slides) ?>" <?= $i ? 'hidden' : '' ?>>
            <img alt="" src="<?= $assets ?>images/<?= e($channel['art']) ?>.webp" <?= !$i && $showHero ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
            <div class="wrap intro">
                <div class="eyebrow"><span class="live">LIVE</span> Featured channel</div>
                <h1><?= e($channel['title']) ?></h1>
                <div class="meta"><?= e($channel['genre']) ?> <i></i> <?= e($channel['lang']) ?> <?php if ($channel['hd']): ?><i></i> <b>HD</b><?php endif ?></div>
                <div class="actions">
                    <a class="button primary" href="<?= $url ?>"><?= icon('play') ?>Watch Live</a>
                    <button class="button glass" data-save="<?= $id ?>" aria-pressed="false"><?= icon('plus') . icon('check') ?>My List</button>
                </div>
            </div>
        </article>
        <?php endforeach ?>
        <div class="wrap slider" <?= count($slides) < 2 ? 'hidden' : '' ?>>
            <button class="round" id="prev" aria-label="Previous channel"><?= icon('back') ?></button>
            <?php foreach ($slides as $i => $channel): ?>
                <button class="dot" title="<?= e($channel['title']) ?>" aria-label="Show <?= e($channel['title']) ?>" aria-pressed="<?= $i ? 'false' : 'true' ?>"></button>
            <?php endforeach ?>
            <button class="round" id="next" aria-label="Next channel"><?= icon('next') ?></button>
            <button class="round" id="rotation" aria-label="Pause banners"><?= icon('pause') . icon('play') ?></button>
        </div>
    </section>
    <section class="wrap catalog" aria-labelledby="heading">
        <div class="section-head">
            <h2 id="heading">Live Channels</h2><span id="count" aria-live="polite"></span>
            <label class="picker language"><?= icon('globe') ?><span>All languages</span><?= icon('down') ?>
                <select aria-label="Language" id="lang"><option value="">All languages</option></select>
            </label>
            <button class="picker" data-dialog="filters" aria-label="Filters"><?= icon('filter') ?><span>Filters</span></button>
        </div>
        <div class="genres" aria-label="Genres">
            <?php foreach (['All','Entertainment','Movies','Sports','News','Music','Kids'] as $genre): ?>
                <button data-genre="<?= $genre ?>" aria-pressed="<?= $genre === 'All' ? 'true' : 'false' ?>"><?= icon($genre) . $genre ?></button>
            <?php endforeach ?>
            <label class="picker"><span>More</span><?= icon('down') ?><select aria-label="More genres" id="other"><option value="">More</option></select></label>
        </div>
        <dialog id="filters" aria-label="Channel filters">
            <button class="round dismiss" aria-label="Close"><?= icon('close') ?></button>
            <h2>Filters</h2>
            <form method="dialog" id="filterForm">
                <label>Availability<select id="availability"><option value="">All channels</option><option value="y">With catch-up</option><option value="n">Live only</option></select></label>
                <label>Quality<select id="quality"><option value="">All qualities</option><option value="hd">HD</option><option value="sd">Standard definition</option></select></label>
                <label>Sort by<select id="sort"><option value="">Featured first</option><option value="az">Name A–Z</option><option value="za">Name Z–A</option></select></label>
                <div class="actions"><button class="button primary">Apply</button><button class="button secondary" type="button" data-reset>Reset all</button></div>
            </form>
        </dialog>
        <p id="feed" hidden>Showing saved channels. <button class="link" id="retry">Retry</button></p>
        <div id="grid" class="grid" aria-busy="true"><p>Loading channels…</p></div>
        <div id="empty" class="empty" hidden><h3></h3><p></p><button class="button secondary" data-reset>Clear filters</button></div>
        <button class="button secondary" id="more" hidden>Show more</button>
        <noscript>Enable JavaScript to search the channel catalog.</noscript>
    </section>
</main>
<template id="card">
    <article class="card">
        <a><div class="tile"><img loading="lazy" alt=""><strong hidden></strong></div>
            <h3></h3><p></p></a>
        <button class="save" aria-pressed="false"><?= icon('list') ?></button>
    </article>
</template>
<script src="<?= $assets ?>js/banner.js" defer></script>
<script src="<?= $assets ?>js/catalog.js" defer></script>
<?php require ROOT . '/app/Views/footer.php';
