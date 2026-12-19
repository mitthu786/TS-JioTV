<?php
declare(strict_types=1);

// The artwork is illustrative. Channel metadata and player links come from the same catalog.
function featuredBanners(array $channels, ?string $previous = null): array
{
    $artwork = [
        1984 => 'sports',
        476  => 'movies',
        463  => 'nature',
        1104 => 'orbit',
        151  => 'pursuit',
        1145 => 'concert',
        144  => 'dance',
        1132 => 'wedding',
        165  => 'palace',
        162  => 'football',
        155  => 'racing',
        471  => 'comedy',
        816  => 'cartoon',
    ];
    $slides = [];
    foreach ($channels as $channel) {
        $art = $artwork[$channel['id']] ?? null;
        if (!$art || !is_file(ROOT . "/app/assets/images/$art.webp")) {
            continue;
        }
        $channel['art'] = $art;
        $channel['title'] = preg_replace('/(?: (?:HD|' . preg_quote($channel['lang'], '/') . '))+$/i', '', $channel['name']);
        $slides[] = $channel;
    }
    shuffle($slides);
    if (count($slides) > 1 && $slides[0]['id'] === $previous) {
        $swap = random_int(1, count($slides) - 1);
        [$slides[0], $slides[$swap]] = [$slides[$swap], $slides[0]];
    }
    return $slides;
}
