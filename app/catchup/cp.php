<?php
require_once dirname(__DIR__) . '/Core/bootstrap.php';
if (query('data')) {
    [$logo, $id, $day] = pageData(3);
} else {
    $id = channelId(query('id'));
    $day = query('day');
    $logo = "Channel_$id";
}
if (!preg_match('/^(0|-[1-7])$/D', $day)) {
    fail(400, 'Choose a date within the last seven days.');
}
$offset = (int)$day;
$entry = channelEntry($id);
$catchup = $entry['catchup'] ?? true;
require ROOT . '/app/Views/channel.php';
