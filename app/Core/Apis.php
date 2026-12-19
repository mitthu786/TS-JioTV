<?php
declare(strict_types=1);

// Trusted service locations. Keep account data and temporary playback URLs out of this file.

// JioTV account and playback
const JIO_API = 'https://jiotvapi.media.jio.com';
const JIO_OTP = JIO_API . '/userservice/apis/v1/loginotp/';
const JIO_SEND_OTP = JIO_OTP . 'send';
const JIO_VERIFY_OTP = JIO_OTP . 'verify';
const JIO_REFRESH = 'https://auth.media.jio.com/tokenservice/apis/v1/refreshtoken?langId=6';
const JIO_PLAYBACK = JIO_API . '/playback/apis/v1/geturl?langId=6';
const JIO_PLAYER_ORIGIN = 'https://www.jiocinema.com';
const JIO_LICENSE_BASE = 'https://api-jiotv.media.jio.com/key-delivery/';

// Guide, channel logos and program artwork
const JIO_CDN = 'cdn.jio.com';
const JIO_GUIDE = 'https://jiotvapi.' . JIO_CDN . '/apis/v1.3/getepg/get';
const JIO_IMAGES = 'https://jiotv.catchup.' . JIO_CDN . '/dare_images/';
const LOGOS = JIO_IMAGES . 'images/';
const JIO_CATCHUP_POSTERS = JIO_IMAGES . 'shows/';
const JIO_PROGRAM_POSTERS = 'https://jiotvimages.' . JIO_CDN . '/dare_images/shows/';

function guideUrl(string $channelId, int $offset): string
{
    $params = ['offset' => $offset, 'channel_id' => $channelId, 'langId' => 6];
    return JIO_GUIDE . '?' . http_build_query($params, '', '&');
}

function channelLogoUrl(string $logo): string
{
    if ($logo === '') {
        return '';
    }
    $suffix = preg_match('/\.(png|jpe?g|webp)$/iD', $logo) ? '' : '.png';
    return LOGOS . rawurlencode($logo) . $suffix;
}

function catchupPosterUrl(string $srno): string
{
    $date = '20' . substr($srno, 0, 2) . '-' . substr($srno, 2, 2) . '-' . substr($srno, 4, 2);
    return JIO_CATCHUP_POSTERS . rawurlencode($date) . '/' . rawurlencode($srno) . '.jpg';
}

// Legacy HLS clients. New playlists resolve relative paths against the provider's signed URL.
const JIO_MEDIA = 'https://tv.media.jio.com/';
const JIO_LIVE_KEYS = JIO_MEDIA . 'streams_live/';
const JIO_CATCHUP_KEYS = JIO_MEDIA . 'streams_catchup/';
const JIO_FALLBACK_KEYS = JIO_MEDIA . 'fallback/bpk-tv/';
const JIO_LIVE_CDN = 'https://jiotvmblive.' . JIO_CDN . '/';
const JIO_CATCHUP_CDN = 'https://jiotvmbcod.' . JIO_CDN . '/';
const JIO_CATCHUP_BPK = JIO_CATCHUP_CDN . 'bpk-tv/';
const JIO_LIVE_VARIANT = JIO_LIVE_CDN . 'bpk-tv/%s/Fallback/%s';
const JIO_CATCHUP_VARIANT = 'https://jiotvcod.' . JIO_CDN . '/bpk-tv/%s/Catchup_Fallback/%s?%s';

// Validate dynamic destinations before sending requests. Browser CSP is separate from relay access.
function mediaUrlAllowed(string $url): bool
{
    return strlen($url) <= 8192
        && !preg_match('/[\x00-\x20\x7f\\\\#"]/', $url)
        && (str_starts_with($url, JIO_MEDIA)
            || preg_match('~^https://jiotv[a-z0-9-]*\.' . preg_quote(JIO_CDN, '~') . '/~D', $url));
}

function widevineUrlAllowed(string $url): bool
{
    return strlen($url) <= 8192
        && preg_match('~^' . preg_quote(JIO_LICENSE_BASE, '~') . 'v[0-9]+/widevine(?:\?[^\s#]+)?$~D', $url);
}

// Shared auto-updated channel catalog and XMLTV guide
const M3U_FEED = 'https://mitthu786.github.io/tvepg/jiotv/jiodata.json';
const XMLTV_FEED = 'https://avkb.short.gy/jioepg.xml.gz';

// Player, fallback media and browser policy origins
const JIO_BROWSER_ORIGIN = 'https://*.jio.com';
const FALLBACK_ORIGIN = 'https://snehtv.pages.dev';
const FALLBACK_CLIP = FALLBACK_ORIGIN . '/video/tsjiotv.m3u8';
const JW_PLATFORM = 'https://content.jwplatform.com';
const JW_LIBRARY = JW_PLATFORM . '/libraries/IDzF9Zmk.js';
const JW_CDN = 'https://ssl.p.jwpcdn.com';
const JW_ENTITLEMENTS = 'https://entitlements.jwplayer.com';
