<?php
declare(strict_types=1);

function cleanRoutes(): bool
{
    return isset($_SERVER['TSJIO_REWRITE']) || isset($_SERVER['REDIRECT_TSJIO_REWRITE']);
}

function routeUrl(string $route, string $fallback): string
{
    return appUrl(cleanRoutes() ? $route : $fallback);
}

function settingsUrl(): string
{
    return routeUrl('settings', 'settings.php');
}

function playlistUrl(): string
{
    return routeUrl('playlist.m3u', 'playlist.php');
}

function watchUrl(string $id): string
{
    return routeUrl("watch/$id", "play.php?id=$id");
}

function channelUrl(string $id): string
{
    return routeUrl("channel/$id", "details.php?id=$id");
}

function validProgram(string $srno, string $begin, string $end): bool
{
    $datePattern = '/^(?:\d{8}T\d{6}|\d{9,14})$/D';
    return preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $srno)
        && preg_match($datePattern, $begin) && preg_match($datePattern, $end);
}

function replayUrl(string $id, string $srno, string $begin, string $end, string $name): string
{
    $query = http_build_query(compact('id', 'srno', 'begin', 'end', 'name'));
    return routeUrl("replay/$id/$srno/$begin/$end?name=" . rawurlencode($name), 'catchup/cplay.php?' . $query);
}

function livePath(string $id, bool $pretty): string
{
    return $pretty ? "live/$id.m3u8" : "live.php?id=$id&e=.m3u8";
}

function catchupPath(string $id, string $srno, string $begin, string $end, bool $pretty): string
{
    return $pretty ? "catchup/$id/$srno/$begin/$end.m3u8"
        : "catchup/cpapi.php?id=$id&srno=$srno&begin=$begin&end=$end&e=.m3u8";
}
