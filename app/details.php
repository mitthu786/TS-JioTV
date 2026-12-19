<?php
require_once __DIR__ . '/Core/bootstrap.php';
if (query('data')) {
    $fields = pageData(2);
    [$logo, $id] = $fields;
    $entry = channelEntry($id);
    $catchup = $entry['catchup'] ?? filter_var($fields[2] ?? '', FILTER_VALIDATE_BOOL);
} else {
    $id = channelId(query('id'));
    $entry = channelEntry($id);
    if (!$entry) {
        fail(404, 'Channel unavailable.');
    }
    $logo = $entry['logo'];
    $catchup = $entry['catchup'];
}
$offset = null;
require __DIR__ . '/Views/channel.php';
