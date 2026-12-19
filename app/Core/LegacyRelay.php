<?php
declare(strict_types=1);

require_once __DIR__ . '/Playback.php';

// Keep already loaded playlists working while new ones use account-bound tickets.
function relayLegacy(string $route, bool $catchup): void
{
    $ck = query('ck', 8192);
    if (!$ck || strlen($ck) % 2 || !ctype_xdigit($ck)) {
        fail(400, 'Missing media token.');
    }
    $cookie = hex2bin($ck);
    if (!preg_match('/^[^\s\x00-\x1f\x7f"\\\\]+$/D', $cookie)) {
        fail(400, 'Invalid media token.');
    }
    $sony = $route === 'sony';
    $id = '144';
    $kind = 'playlist';
    $url = '';
    if ($sony) {
        $id = channelId(query('id'));
        if (query('ts')) {
            $url = query('ts');
            $kind = 'segment';
        } elseif (query('link') && query('data')) {
            $url = query('link') . '/' . query('data');
        }
        if (!str_contains($url, '/HLS/')) {
            fail(400, 'Invalid stream path.');
        }
    } elseif ($route === 'auth') {
        if (query('key') || query('pkey')) {
            $prefix = query('pkey') ? JIO_FALLBACK_KEYS : ($catchup ? JIO_CATCHUP_KEYS : JIO_LIVE_KEYS);
            $url = $prefix . (query('pkey') ?: query('key'));
            $kind = 'key';
        } elseif ($ts = query('ts') ?: query('tss')) {
            $prefix = JIO_LIVE_CDN;
            if ($catchup) {
                $prefix = query('tss') || str_contains($ts, '?') ? JIO_CATCHUP_CDN : JIO_CATCHUP_BPK;
            }
            $url = $prefix . $ts;
            $kind = 'segment';
        }
    } elseif (!$catchup) {
        $id = channelId(query('cid'));
        $file = query('id');
        $channel = explode('-', basename($file), 2)[0];
        if ($file) {
            $url = sprintf(JIO_LIVE_VARIANT, $channel, $file);
        }
    } elseif (query('sid')) {
        $url = JIO_CATCHUP_CDN . explode('?', query('sid'))[0] . '?' . $cookie;
    } elseif (query('cid')) {
        [$file, $params] = array_pad(explode('?', query('cid'), 2), 2, '');
        $channel = explode('-', basename($file), 2)[0];
        $params = preg_replace('/^vb=([^=]+)=/', 'vbegin=$1&vend=', $params);
        $url = sprintf(JIO_CATCHUP_VARIANT, $channel, $file, $params);
    }
    if (!mediaUrlAllowed($url) || preg_match('~(?:^|/)\.\.(?:/|$)~', rawurldecode($url))) {
        fail(400, 'Invalid media URL.');
    }
    $bpk = str_contains($url, 'bpk-tv/');
    serveResource($url, $kind, compact('id', 'cookie', 'sony', 'catchup', 'bpk'), requireAccount());
}
