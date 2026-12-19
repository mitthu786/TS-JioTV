<?php
declare(strict_types=1);

function programPoster(array $row): string
{
    $wide = $row['assets']['16:9'] ?? [];
    foreach ([$row['episodePoster'] ?? '', $wide['program'] ?? '', $wide['episode'] ?? '',
        $row['episodeThumbnail'] ?? ''] as $path) {
        if (!is_string($path) || $path === '' || str_contains($path, '..') || str_contains($path, ':')) {
            continue;
        }
        return JIO_PROGRAM_POSTERS
            . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
    }
    return '';
}

function programWindow(array $episodes, int $now): array
{
    $current = $next = null;
    foreach ($episodes as $row) {
        if (!is_array($row) || !is_numeric($row['startEpoch'] ?? null) || !is_numeric($row['endEpoch'] ?? null)) {
            continue;
        }
        $start = intdiv((int)$row['startEpoch'], 1000);
        $end = intdiv((int)$row['endEpoch'], 1000);
        if ($start <= 0 || $end <= max($now, $start)) {
            continue;
        }
        // The provider can send unsorted entries, including adjacent shows with the same title.
        if ($start <= $now && (!$current || $start > $current['start'])) {
            $current = compact('row', 'start', 'end');
        } elseif ($start > $now && (!$next || $start < $next['start'])) {
            $next = compact('row', 'start', 'end');
        }
    }
    return [$current, $next];
}

function livePrograms(string $id, array $today, int $now): array
{
    $episodes = (array)($today['epg'] ?? []);
    [$current, $next] = programWindow($episodes, $now);
    if (!$current && date('G', $now) === '0') {
        // Some channels list a show crossing midnight only on the day it started.
        $previous = guide($id, -1);
        [$current] = programWindow((array)($previous['epg'] ?? []), $now);
    }
    if (!$next && $current && $current['end'] >= strtotime('tomorrow', $now) - 60) {
        $tomorrow = guide($id, 1);
        [, $next] = programWindow((array)($tomorrow['epg'] ?? []), $now);
    }
    return [$current, $next];
}

function minutesUntil(int $target, int $now): string
{
    $minutes = (int)ceil(max(0, $target - $now) / 60);
    return $minutes < 60 ? "$minutes min"
        : intdiv($minutes, 60) . ' hr' . ($minutes % 60 ? ' ' . ($minutes % 60) . ' min' : '');
}

function programTimes(array $show, int $now): string
{
    $start = $show['start'];
    $end = $show['end'];
    $day = date('Ymd', $start) !== date('Ymd', $now) ? date('D, ', $start) : '';
    return $day . date('g:i A', $start) . ' – ' . date('g:i A', $end) . ' IST';
}
