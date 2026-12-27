<?php
declare(strict_types=1);

function resolveMedia(string $base, string $path): string
{
    if (str_starts_with($path, '//')) {
        return 'https:' . $path;
    }
    if (preg_match('~^[A-Za-z][A-Za-z0-9+.-]*:~', $path)) {
        return $path;
    }
    $host = 'https://' . parse_url($base, PHP_URL_HOST);
    $parent = parse_url($base, PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, '?')) {
        return $host . $parent . $path;
    }
    if (!str_starts_with($path, '/')) {
        $path = substr($parent, 0, strrpos($parent, '/') + 1) . $path;
    }
    return $host . $path;
}

function ticketPurpose(array $account): string
{
    return 'relay:' . hash('sha256', $account['deviceId'] . ':' . $account['ssoToken']);
}

function hasCdnToken(string $url): bool
{
    return (bool)preg_match('~(?:[?&/])(?:__hdnea|hdntl|hdnts)[^=]*=~i', $url);
}

function appendCdnToken(string $url, string $cookie): string
{
    if ($cookie === '' || hasCdnToken($url)) {
        return $url;
    }
    $query = str_replace('; ', '&', $cookie);
    return $url . (str_contains($url, '?') ? '&' : '?') . $query;
}

function mergeCdnCookies(string $existing, array $setCookieHeaders): string
{
    $map = [];
    foreach (explode('; ', $existing) as $pair) {
        if ($pair !== '' && str_contains($pair, '=')) {
            $name = strtolower(explode('=', $pair, 2)[0]);
            $map[$name] = $pair;
        }
    }
    foreach ($setCookieHeaders as $line) {
        if (preg_match('/^((?:__hdnea|hdntl|hdnts)[^=]*=[^;]+)/i', $line, $m)) {
            $name = strtolower(explode('=', $m[1], 2)[0]);
            $map[$name] = $m[1];
        }
    }
    return implode('; ', array_values($map));
}

function mediaLink(string $url, string $kind, array $context, array $account): string
{
    if (!mediaUrlAllowed($url)) {
        fail(502, 'Unsupported media host.');
    }
    if ($kind === 'segment' && !setting('proxy') && !$context['sony']) {
        return appendCdnToken($url, $context['cookie']);
    }
    $expires = time() + 14400;
    $payload = json_encode(compact('url', 'kind', 'context', 'expires'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    return routeUrl('stream', 'stream.php') . '?ticket=' . seal($payload, ticketPurpose($account));
}

function rewriteHls(string $body, string $base, array $context, array $account): string
{
    if (!str_starts_with(ltrim($body), '#EXTM3U')) {
        fail(502, 'Invalid playlist response.');
    }
    $lines = preg_split('/\r\n|\r|\n/', $body);
    $variant = false;
    foreach ($lines as &$line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if ($line[0] === '#') {
            if (str_starts_with($line, '#EXT-X-STREAM-INF:')) {
                $variant = true;
            }
            $tag = strtok($line, ':');
            $kind = match ($tag) {
                '#EXT-X-KEY', '#EXT-X-SESSION-KEY' => 'key',
                '#EXT-X-MEDIA', '#EXT-X-I-FRAME-STREAM-INF', '#EXT-X-RENDITION-REPORT' => 'playlist',
                default => 'segment'
            };
            $line = preg_replace_callback('/\bURI="([^"]+)"/', static function ($m) use ($base, $context, $account, $kind) {
                if (str_starts_with($m[1], 'data:')) {
                    return $m[0];
                }
                $url = resolveMedia($base, $m[1]);
                return 'URI="' . mediaLink($url, $kind, $context, $account) . '"';
            }, $line);
            continue;
        }
        $kind = $variant || preg_match('/\.m3u8(?:\?|$)/i', $line) ? 'playlist' : 'segment';
        $variant = false;
        // Relative variants and chunks share the playlist's host and cookie scope.
        $url = resolveMedia($base, $line);
        $line = mediaLink($url, $kind, $context, $account);
    }
    unset($line);
    return implode("\n", $lines);
}

function useFallbackClip(string $url, array $context): bool
{
    return !$context['sony'] && !$context['bpk']
        && !str_contains($url, '.m3u8') && !str_contains($url, 'acl=');
}

function serveResource(string $url, string $kind, array $context, array $account): void
{
    if (!mediaUrlAllowed($url)) {
        fail(400, 'Invalid media request.');
    }
    if ($kind === 'master' && useFallbackClip($url, $context)) {
        // Existing fallback clip must never receive account headers or cookies.
        [$status, $clip] = requestUpstream(FALLBACK_CLIP, [PLAYER_AGENT]);
        if ($status !== 200 || !str_starts_with($clip, '#EXTM3U')) {
            fail(502, 'Unsupported stream.');
        }
        header('Content-Type: application/vnd.apple.mpegurl');
        echo $clip;
        return;
    }
    $playlist = in_array($kind, ['master','playlist','dash'], true);
    $cookie = $context['cookie'];
    $headers = [PLAYER_AGENT];
    if (!in_array($kind, ['master','dash'], true) && $cookie !== '') {
        $headers[] = 'Cookie: ' . $cookie;
    }
    if (!str_starts_with($kind, 'dash') && ($context['sony'] || $kind === 'key'
        || ($kind === 'segment' && !$context['bpk'])
        || ($context['catchup'] && in_array($kind, ['master', 'playlist', 'segment'], true)))) {
        $headers = mediaHeaders($account, $cookie, $context['id'], $context['sony'], $context['catchup'], $context['srno'] ?? null);
    }
    if ($context['catchup'] && !$context['sony'] && !$context['bpk'] && $kind === 'playlist') {
        $url = appendCdnToken($url, $cookie);
    }
    if (!$playlist && isset($_SERVER['HTTP_RANGE'])) {
        $range = $_SERVER['HTTP_RANGE'];
        if (!preg_match('/^bytes=(?:\d{1,18}-\d{0,18}|-\d{1,18})$/D', $range)) {
            fail(416, 'Invalid byte range.');
        }
        $headers[] = 'Range: ' . $range;
    }
    if (!$playlist) {
        $mime = match (strtolower(pathinfo((string)parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION))) {
            'ts' => 'video/mp2t', 'aac' => 'audio/aac', 'vtt' => 'text/vtt',
            'm4s', 'mp4', 'dash' => 'video/mp4', default => 'application/octet-stream'
        };
        streamUpstream($url, $headers, $mime, 20, 'cdn-' . $kind);
        return;
    }
    [$status, $body, $response] = requestUpstream($url, $headers, null, 20);
    if (!in_array($status, [200,206], true)) {
        setStageHeader('cdn-' . $kind);
        error_log(sprintf('JioTV CDN %s failed: http=%d catchup=%d', $kind, $status, (int)$context['catchup']));
        fail(in_array($status, [401,403,404,416,429], true) ? $status : 502, "Media request failed ($kind: HTTP $status).");
    }
    // Scope each CDN cookie (__hdnea, hdntl, hdnts) to this playlist, including rotated variant cookies.
    $context['cookie'] = mergeCdnCookies($context['cookie'], $response['set-cookie'] ?? []);
    if ($kind === 'dash') {
        header('Content-Type: application/dash+xml');
        echo rewriteDash($body, $url, $context, $account);
        return;
    }
    header('Content-Type: application/vnd.apple.mpegurl');
    echo rewriteHls($body, $url, $context, $account);
}

function relayTicket(): void
{
    $account = requireAccount();
    $data = unseal(query('ticket', 24576), ticketPurpose($account));
    $ticket = json_decode($data ?? '', true);
    if (!$ticket || $ticket['expires'] < time()) {
        setStageHeader('ticket');
        fail(403, 'Invalid or expired media link.');
    }
    $url = $ticket['url'];
    if ($ticket['kind'] === 'dash-segment') {
        $url = expandDashTemplate($url, $ticket['context']['ids'], $_GET);
        if (!$url) {
            fail(400, 'Invalid DASH segment.');
        }
    }
    serveResource($url, $ticket['kind'], $ticket['context'], $account);
}
