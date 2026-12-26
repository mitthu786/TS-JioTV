<?php
declare(strict_types=1);

const CATALOG_CACHE = 'm3u_catalog';
const CATALOG_TTL = 600;

function channelRows(array $rows): array
{
    $channels = [];
    foreach ($rows as $row) {
        $id = $row['channel_id'] ?? null;
        $name = $row['channel_name'] ?? '';
        if ((!is_int($id) && !is_string($id)) || !preg_match('/^\d{1,10}$/D', (string)$id)
            || !is_string($name) || trim($name) === '') {
            continue;
        }
        $logo = $row['logoUrl'] ?? '';
        $file = is_string($logo) && str_starts_with($logo, LOGOS)
            ? rawurldecode(substr(explode('?', $logo, 2)[0], strlen(LOGOS))) : '';
        if (!preg_match('~^[^/\\\\\x00-\x1f]+\.(png|jpe?g|webp)$~iD', $file)) {
            $file = '';
        }
        $genre = $row['channelCategoryId'] ?? null;
        $lang = $row['channelLanguageId'] ?? null;
        $channels[$id] = [
            'id' => (string)$id, 'name' => trim($name), 'logo' => basename($file, '.png'),
            'genre' => is_string($genre) && trim($genre) !== '' ? trim($genre) : 'Other',
            'lang' => is_string($lang) && trim($lang) !== '' ? trim($lang) : 'Other',
            'catchup' => filter_var($row['isCatchupAvailable'] ?? false, FILTER_VALIDATE_BOOL),
            'hd' => isset($row['isHD']) ? filter_var($row['isHD'], FILTER_VALIDATE_BOOL)
                : (bool)preg_match('/\bHD\b/i', $name),
        ];
    }
    return array_values($channels);
}

function catalog(): array
{
    static $result;
    if ($result !== null) {
        return $result;
    }
    $path = STORAGE . '/' . CATALOG_CACHE . '.php';
    $cached = json_decode(readStored(CATALOG_CACHE), true);
    if ($cached && is_file($path) && @filemtime($path) > time() - CATALOG_TTL) {
        return $result = [$cached, false];
    }
    return $result = locked(CATALOG_CACHE, static function () use ($path, $cached) {
        // Another request may have refreshed the shared file while we waited.
        clearstatcache(true, $path);
        if (is_file($path) && @filemtime($path) > time() - CATALOG_TTL) {
            $updated = json_decode(readStored(CATALOG_CACHE), true);
            if ($updated) {
                return [$updated, false];
            }
        }
        [$status, $body] = requestUpstream(M3U_FEED, [], null, 6);
        $rows = $status === 200 ? json_decode($body, true) : null;
        $isList = is_array($rows) && (function_exists('array_is_list')
            ? array_is_list($rows)
            : ($rows === [] || array_keys($rows) === range(0, count($rows) - 1)));
        $fresh = $isList ? channelRows($rows) : [];
        if ($fresh) {
            storeValue(CATALOG_CACHE, json_encode($fresh, JSON_THROW_ON_ERROR));
            return [$fresh, false];
        }
        return [$cached ?: require __DIR__ . '/Featured.php', true];
    });
}

function channelEntry(string $id): ?array
{
    foreach (catalog()[0] as $entry) {
        if ($entry['id'] === $id) {
            return $entry;
        }
    }
    return null;
}

function recommendedChannels(array $channels, array $current, int $limit = 6): array
{
    $family = static fn(string $name) => strtolower(trim(preg_replace('/\s+(?:HD|SD)$/i', '', trim($name))));
    $currentName = $family($current['name']);
    $ranked = [];
    foreach ($channels as $item) {
        $key = $family($item['name']);
        if ($item['id'] === $current['id'] || $key === $currentName || preg_match('/\bEPG\b/i', $key)) {
            continue;
        }
        $genre = $item['genre'] === $current['genre'] && !in_array($item['genre'], ['', 'Other'], true);
        $language = $item['lang'] === $current['lang'] && !in_array($item['lang'], ['', 'Other'], true);
        $hd = $item['hd'] ?? preg_match('/\bHD$/i', $item['name']);
        $score = ($genre ? 4 : 0) + ($language ? 2 : 0) + (int)$hd;
        if (!isset($ranked[$key]) || $score > $ranked[$key]['score']) {
            $ranked[$key] = compact('score', 'item');
        }
    }
    // Equal scores keep the catalog order. No channel needs a playback request here.
    uasort($ranked, static fn($a, $b) => $b['score'] <=> $a['score']);
    return array_column(array_slice($ranked, 0, $limit), 'item');
}

function guide(string $id, int $offset): array
{
    [$status, $body] = requestUpstream(guideUrl($id, $offset), ['User-Agent: okhttp/4.12.13'], null, 7);
    $result = json_decode($body, true);
    return $status === 200 && is_array($result) ? $result : [];
}
