<?php
declare(strict_types=1);

function m3uText(string $text): string
{
    return trim(preg_replace('/[\x00-\x1f\x7f"]+/', ' ', $text));
}

function playlistEntries(array $channels, string $base, bool $pretty, array $filters): Generator
{
    $seen = [];
    foreach ($channels as $channel) {
        $id = (string)($channel['id'] ?? '');
        $name = m3uText($channel['name'] ?? '');
        $genre = m3uText($channel['genre'] ?? '') ?: 'Other';
        $lang = m3uText($channel['lang'] ?? '') ?: 'Other';
        if (!preg_match('/^\d{1,10}$/D', $id) || isset($seen[$id]) || $name === ''
            || ($filters['lang'] !== '' && strcasecmp($filters['lang'], $lang) !== 0)
            || ($filters['genre'] !== '' && strcasecmp($filters['genre'], $genre) !== 0)
            || ($filters['catchup'] && !$channel['catchup'])) {
            continue;
        }
        $seen[$id] = true;
        $group = $filters['group'] === 'lang' ? $lang : $genre;
        $logo = channelLogoUrl($channel['logo']);
        $extra = '';
        if ($channel['catchup']) {
            $url = $base . catchupPath($id, '${catchup-id}', '${start}', '${stop}', $pretty);
            $extra = ' catchup-days="7" catchup="auto" catchup-source="' . $url . '"';
        }
        yield sprintf('#EXTINF:-1 tvg-id="%s" tvg-name="%s" tvg-type="%s" group-title="TS-JioTV %s" tvg-language="%s" tvg-logo="%s"%s,%s',
            $id, $name, $genre, $group, $lang, $logo, $extra, $name)
            . "\n" . $base . livePath($id, $pretty) . "\n";
    }
}
