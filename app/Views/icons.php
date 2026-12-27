<?php
function icon(string $name): string
{
    static $paths = [
        'settings' => 'M10 2h4l.6 2.6 2 .9 2.4-1.2 2.2 3.6-2 1.8v4.6l2 1.8-2.2 3.6-2.4-1.2-2 .9L14 22h-4l-.6-2.6-2-.9L5 19.7l-2.2-3.6 2-1.8V9.7l-2-1.8L5 4.3l2.4 1.2 2-.9ZM15.5 12a3.5 3.5 0 1 1-7 0 3.5 3.5 0 1 1 7 0',
        'lock' => 'M6 10h12a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2ZM8 10V7a4 4 0 0 1 8 0v3m-4 5v2',
        'live' => 'M8.5 8.5a5 5 0 0 0 0 7m7-7a5 5 0 0 1 0 7M5.2 5.2a9.6 9.6 0 0 0 0 13.6m13.6-13.6a9.6 9.6 0 0 1 0 13.6M13 12a1 1 0 1 1-2 0 1 1 0 1 1 2 0',
        'clock' => 'M3 5v5h5M3.4 10a9 9 0 1 1 1 7M12 7v5l3 2',
        'list' => 'M6 21V4q0-1 1-1h10q1 0 1 1v17l-6-4z',
        'playlist' => 'M3 5h17M3 11h10M3 17h8m5-3v7l5-3.5z',
        'user' => 'M16 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0M4 21a8 6 0 0 1 16 0',
        'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0m-2 5 6 6',
        'play' => 'M6 4q0-1 1-.5l13 8q1 .5 0 1l-13 8Q6 21 6 20z',
        'pause' => 'M7 5h3v14H7zM14 5h3v14h-3z',
        'plus' => 'M12 4v16M4 12h16', 'check' => 'M4 12l5 5L20 6',
        'close' => 'M6 6l12 12M6 18 18 6', 'back' => 'M14 5l-7 7 7 7',
        'next' => 'M10 5l7 7-7 7', 'down' => 'M6 9l6 6 6-6',
        'All' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'Entertainment' => 'M4 7h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V9q0-2 2-2M7 2l5 5 5-5',
        'Movies' => 'M3 10h18v10H3zM3 10 2 6l18-4 1 4zM7 5l4 3m2-4 4 3',
        'Sports' => 'M7 3h10v6a5 6 0 0 1-10 0zM7 5H3q0 7 5 7m9-7h4q0 7-5 7m-4 3v5m-5 1h10',
        'News' => 'M5 20h14q2 0 2-2V4H6v14a1.5 1.5 0 0 1-3 0V7M10 8h7m-7 4h7m-7 4h4',
        'Music' => 'M9 17V5l11-2v12M9 17a3 3 0 1 1-6 0 3 3 0 1 1 6 0m11-2a3 3 0 1 1-6 0 3 3 0 1 1 6 0M9 9l11-2',
        'Kids' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M9 10h.1M15 10h.1M8 14q4 5 8 0',
        'globe' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M3 12h18M12 3q-8 9 0 18 8-9 0-18',
        'filter' => 'M3 7h4m4 0h10M3 17h10m4 0h4M11 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0m6 10a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        'pip' => 'M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM11 11h7v6h-7z',
        'keyboard' => 'M3 6h18a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1zm3 4h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10',
        'health' => 'M3 12h4l3-7 4 14 3-7h4',
        'refresh' => 'M21 12a9 9 0 1 1-2.6-6.4L21 8M21 3v5h-5',
        'trash' => 'M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3',
        'wifi' => 'M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 19.5h.01M2 9a14.5 14.5 0 0 1 20 0',
        'eye' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6',
    ];
    $fill = in_array($name, ['play', 'pause'], true) ? 'currentColor' : 'none';
    return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' . $paths[$name] . '"/></svg>';
}
