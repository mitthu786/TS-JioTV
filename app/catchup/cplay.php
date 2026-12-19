<?php
require_once dirname(__DIR__) . '/Core/bootstrap.php';
if (query('data')) {
    [$name, $id, $showtime, $srno, $begin, $end] = pageData(6);
} else {
    $id = channelId(query('id'));
    $name = query('name') ?: 'Catch-up TV';
    $srno = query('srno');
    $begin = query('begin');
    $end = query('end');
}
if (!validProgram($srno, $begin, $end)) {
    fail(400, 'Invalid program link.');
}
$title = str_replace('_', ' ', $name);
$source = appUrl(catchupPath($id, $srno, $begin, $end, cleanRoutes()));
$poster = catchupPosterUrl($srno);
$live = false;
require ROOT . '/app/Views/player.php';
