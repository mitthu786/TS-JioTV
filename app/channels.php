<?php
require_once __DIR__ . '/Core/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
[$channels, $stale] = catalog();
foreach ($channels as $index => $channel) {
    $channels[$index]['logoUrl'] = channelLogoUrl($channel['logo']);
}
echo json_encode(compact('channels', 'stale'), JSON_THROW_ON_ERROR);
