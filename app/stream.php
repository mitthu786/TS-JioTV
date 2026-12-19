<?php
require_once __DIR__ . '/Core/LegacyRelay.php';
if (isset($_GET['ticket'])) {
    relayTicket();
    return;
}
$route = query('legacy') ?: 'stream';
if (!in_array($route, ['stream', 'sony', 'auth'], true)) {
    fail(400, 'Unknown media request.');
}
relayLegacy($route, query('catchup') === '1');
