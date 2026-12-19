<?php
declare(strict_types=1);
require_once __DIR__ . '/Core/bootstrap.php';
require_once __DIR__ . '/Core/Playlist.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    fail(405, 'Use GET or HEAD.');
}
$filters = [
    'lang' => trim(query('lang', 64)),
    'genre' => trim(query('genre', 64)),
    'catchup' => query('catchup') === '1',
    'group' => query('group', 16),
];
$base = origin() . appUrl();
$pretty = cleanRoutes() && query('portable') !== '1';
header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');
header('Content-Disposition: inline; filename="TS-JioTV.m3u"');
if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    exit;
}

[$channels, $stale] = catalog();
header('X-Catalog-Source: ' . ($stale ? 'fallback' : 'playlist'));
echo '#EXTM3U x-tvg-url="', XMLTV_FEED, '"', "\n";
foreach (playlistEntries($channels, $base, $pretty, $filters) as $entry) {
    echo $entry;
}
