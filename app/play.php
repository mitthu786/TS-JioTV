<?php
require_once __DIR__ . '/Core/bootstrap.php';
if (query('data')) {
    [$logo, $id] = pageData(2);
} else {
    $id = channelId(query('id'));
}
$entry = channelEntry($id);
$logo = $entry['logo'] ?? $logo ?? "Channel_$id";
$title = $entry['name'] ?? str_replace('_', ' ', $logo);
$source = appUrl(livePath($id, cleanRoutes()));
$poster = channelLogoUrl($logo);
$live = true;
require __DIR__ . '/Views/player.php';
