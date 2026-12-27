<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/Hls.php';
require_once __DIR__ . '/Dash.php';

const PLAYER_AGENT = 'User-Agent: plaYtv/7.1.3 (Linux;Android 14) ExoPlayerLib/2.11.7';
const JIO_APPKEY = 'NzNiMDhlYzQyNjJm';
const NO_ELIGIBLE_PLAN = 3012;

function setStageHeader(string $stage): void
{
    if (!headers_sent()) {
        header('X-JioTV-Stage: ' . $stage);
    }
}

function requireAccount(): array
{
    $account = account();
    if (empty($account['authToken']) || empty($account['ssoToken'])) {
        setStageHeader('account');
        fail(401, 'Sign in to watch this channel.');
    }
    return $account;
}

function programStartEpoch(string $value): ?int
{
    if (preg_match('/^\d{8}T\d{6}$/D', $value)) {
        $dt = DateTimeImmutable::createFromFormat('Ymd\THis', $value, new DateTimeZone('UTC'));
        return $dt ? $dt->getTimestamp() : null;
    }
    if (preg_match('/^\d{9,14}$/D', $value)) {
        return strlen($value) > 10 ? intdiv((int)$value, 1000) : (int)$value;
    }
    return null;
}

function playbackFields(bool $catchup): array
{
    $id = channelId(query('id'));
    $fields = ['stream_type' => $catchup ? 'Catchup' : 'Seek', 'channel_id' => $id];
    if (!$catchup) {
        return $fields;
    }
    $srno = query('srno', 64);
    $begin = query('begin', 32);
    $end = query('end', 32);
    if (!validProgram($srno, $begin, $end)) {
        setStageHeader('program');
        fail(400, 'Invalid program link.');
    }
    $startTs = programStartEpoch($begin);
    if ($startTs !== null && $startTs > time() + 60) {
        setStageHeader('future');
        fail(400, 'This program has not aired yet. Watch live instead.');
    }
    return $fields + ['programId' => $srno, 'showtime' => '000000'] + compact('srno', 'begin', 'end');
}

function widevineSource($mpd): ?array
{
    $file = is_array($mpd) ? ($mpd['result'] ?? null) : null;
    $license = is_array($mpd) ? ($mpd['key'] ?? null) : null;
    if (!is_string($file) || !mediaUrlAllowed($file)
        || !str_ends_with(strtolower((string)parse_url($file, PHP_URL_PATH)), '.mpd')
        || !is_string($license) || !widevineUrlAllowed($license)) {
        return null;
    }
    // This is a license service URL. Only the browser's CDM handles the license.
    return ['file' => $file, 'type' => 'dash', 'drm' => ['widevine' => ['url' => $license]]];
}

function playbackResult(int $status, string $body): array
{
    $response = json_decode($body, true);
    $code = (int)($response['code'] ?? 0);
    // A plan denial is final for this request, even when delivered as HTTP 403.
    if (in_array($status, [200, 403], true) && $code === NO_ELIGIBLE_PLAN) {
        return [NO_ELIGIBLE_PLAN, null, null];
    }
    if ($status !== 200 || $code !== 200) {
        error_log(sprintf('JioTV geturl failed: http=%d code=%d', $status, $code));
        return [$status === 200 ? $code : $status, null, null];
    }
    return [200, $response['result'] ?? null, widevineSource($response['mpd'] ?? null)];
}

function playbackRequest(array $fields, array $auth): array
{
    $user = $auth['sessionAttributes']['user'] ?? [];
    $crm = $user['subscriberId'] ?? '';
    $headers = [
        'Content-Type: application/x-www-form-urlencoded',
        'appkey: ' . JIO_APPKEY, 'channel_id: ' . $fields['channel_id'],
        "userid: $crm", "crmid: $crm", 'deviceId: ' . $auth['deviceId'],
        'devicetype: phone', 'isott: true', 'languageId: 6', 'lbcookie: 1',
        'os: android', 'dm: Xiaomi 22101316UP', 'osversion: 14',
        'srno: ' . ($fields['srno'] ?? '250918144000'),
        'accesstoken: ' . $auth['authToken'], "subscriberid: $crm",
        'uniqueId: ' . ($user['unique'] ?? ''),
        'usergroup: tvYR7NSNn7rymo3F', 'User-Agent: okhttp/4.12.13', 'versionCode: 452',
    ];
    [$status, $body] = requestUpstream(JIO_PLAYBACK,
        $headers, http_build_query($fields));
    return playbackResult($status, $body);
}

function mediaHeaders(array $auth, string $cookie, string $id, bool $sony, bool $catchup, ?string $srno = null): array
{
    $user = $auth['sessionAttributes']['user'] ?? [];
    $crm = $user['subscriberId'] ?? '';
    $headers = [
        PLAYER_AGENT, 'appkey: ' . JIO_APPKEY,
        "channel_id: $id", "channelid: $id", "crmid: $crm", "subscriberId: $crm",
        'deviceId: ' . $auth['deviceId'], 'devicetype: phone',
        'srno: ' . ($srno ?: '250918144000'),
        'ssotoken: ' . $auth['ssoToken'], 'uniqueId: ' . ($user['unique'] ?? ''),
        'usergroup: tvYR7NSNn7rymo3F', 'versionCode: 452',
        'accesstoken: ' . $auth['authToken'],
        'Origin: ' . JIO_PLAYER_ORIGIN,
        'Referer: ' . JIO_PLAYER_ORIGIN . '/',
    ];
    if ($cookie !== '') {
        $headers[] = 'Cookie: ' . $cookie;
    }
    if ($catchup || $sony) {
        $headers[] = 'appname: RJIL_JioTV';
    }
    return array_merge($headers, $sony ? ['x-platform: android'] : [
        'isott: true', 'languageId: 6', 'lbcookie: 1', 'os: android', 'osVersion: 14'
    ]);
}

function playChannel(bool $catchup): void
{
    $fields = playbackFields($catchup);
    $account = requireAccount();
    [$code, $url, $widevine] = playbackRequest($fields, $account);
    // One retry only (including non-3012 403), without a recursive HTTP request back into PHP.
    if ($code !== 200 && $code !== NO_ELIGIBLE_PLAN && (in_array($code, [401, 403], true)
        || (tokenExpiry($account) ?: PHP_INT_MAX) <= time()
        || (is_file(STORAGE . '/account.php') && @filemtime(STORAGE . '/account.php') < time() - 7000)) && refreshAccount($account)) {
        $account = requireAccount();
        [$code, $url, $widevine] = playbackRequest($fields, $account);
    }
    if ($code === NO_ELIGIBLE_PLAN) {
        setStageHeader('playback');
        header('X-JioTV-Error: ' . NO_ELIGIBLE_PLAN);
        fail(403, 'JioTV: No eligible plans found for this channel (3012).');
    }
    $forPlayer = query('format') === 'player';
    $hasHls = is_string($url) && mediaUrlAllowed($url)
        && !str_ends_with(strtolower((string)parse_url($url, PHP_URL_PATH)), '.mpd');
    if ($code !== 200 || (!$hasHls && (!$forPlayer || !$widevine))) {
        setStageHeader('geturl');
        header('X-JioTV-Error: ' . $code);
        error_log(sprintf('JioTV playback stage=geturl catchup=%d status=%d', (int)$catchup, $code));
        $msg = $code === 403
            ? ($catchup ? 'JioTV declined catch-up access (HTTP 403). The show may not be available for replay or your session needs re-login.' : 'JioTV declined access to this channel (HTTP 403).')
            : 'The channel is unavailable.';
        fail(in_array($code, [401,403,404,429], true) ? $code : 502, $msg);
    }
    $srno = $fields['srno'] ?? null;
    $context = $hasHls ? streamContext($url, $fields['channel_id'], $catchup, $srno) : null;
    if ($forPlayer) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: private, no-store');
        $hls = null;
        if ($hasHls && (!$widevine || !useFallbackClip($url, $context))) {
            $hls = mediaLink($url, 'master', $context, $account);
        }
        if ($widevine) {
            $manifest = $widevine['file'];
            $dashContext = streamContext($manifest, $fields['channel_id'], $catchup, $srno);
            $widevine['file'] = mediaLink($manifest, 'dash', $dashContext, $account);
        }
        $expiresAt = time() + 14400;
        echo json_encode(compact('hls', 'widevine', 'expiresAt'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        return;
    }
    serveResource($url, 'master', $context, $account);
}

function extractCdnCookies(string $query): string
{
    $tokens = [];
    if (preg_match_all('/(?:^|&)((?:__hdnea|hdntl|hdnts)[^&]*)/i', $query, $matches)) {
        foreach ($matches[1] as $token) {
            if (str_contains($token, '=')) {
                $name = strtolower(explode('=', $token, 2)[0]);
                $tokens[$name] = $token;
            }
        }
    }
    return implode('; ', array_values($tokens));
}

function streamContext(string $url, string $id, bool $catchup, ?string $srno = null): array
{
    $query = parse_url($url, PHP_URL_QUERY) ?: '';
    $cookie = extractCdnCookies($query);
    if ($cookie === '' && $query !== '' && preg_match('/(?:^|&)acl=/i', $query)) {
        $cookie = $query;
    }
    $sony = str_contains($url, '/HLS/');
    $bpk = str_contains($url, 'bpk-tv/');
    return compact('id', 'cookie', 'sony', 'catchup', 'bpk', 'srno');
}
