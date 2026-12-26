'use strict';

const stage = find('#stage');
const video = find('#fallback');
const format = find('#format');
const quality = find('#quality');
const audio = find('#audio');
const statusLine = find('#status');
const jwLibrary = stage.dataset.library;
let sources;
let player;
let fallback;
let generation = 0;

function loadScript(url, timeoutMs = 10000) {
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        const timer = setTimeout(() => reject(new Error('Player load timed out')), timeoutMs);
        script.src = url;
        script.referrerPolicy = 'no-referrer';
        script.onload = () => {
            clearTimeout(timer);
            resolve();
        };
        script.onerror = () => {
            clearTimeout(timer);
            reject(new Error('Player could not load'));
        };
        document.head.append(script);
    });
}

function unavailable(status, reason, message) {
    const denied = reason === '3012';
    const messages = {
        401: 'Your JioTV session has expired. Sign in again to continue.',
        403: 'JioTV declined access to this stream.',
        404: 'This stream is no longer available.',
        429: 'Too many playback requests. Please wait before trying again.',
        502: 'The server could not load the stream from JioTV.',
    };
    statusLine.textContent = denied
        ? 'JioTV found no eligible plan for this channel (3012). Check access in the official JioTV app using the same number.'
        : messages[status] || message || 'Playback failed. Check your connection and try again.';
    stage.hidden = true;
    find('.player-controls').classList.add('playback-error');
    format.parentElement.hidden = quality.parentElement.hidden = audio.parentElement.hidden = true;
    find('#account-link').hidden = !denied && status !== 401;
    find('#account-link').textContent = denied ? 'Switch account' : 'Sign in again';
    find('#browse-link').hidden = false;
    find('#retry').hidden = false;
}

function removePlayer() {
    generation++;
    player?.remove();
    player = null;
    fallback?.destroy();
    fallback = null;
}

async function useFallback() {
    removePlayer();
    if (!sources.hls) {
        unavailable(0, null, 'JW Player is required for this Widevine stream.');
        return;
    }
    format.parentElement.hidden = true;
    const container = find('#myElement');
    if (container) container.hidden = true;
    video.hidden = false;
    statusLine.textContent = 'Using the backup HLS player.';
    if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.onerror = () => unavailable();
        video.src = sources.hls;
        return;
    }
    try {
        await loadScript(root + 'app/assets/vendor/hls.min.js');
        if (!window.Hls?.isSupported()) throw new Error('HLS unsupported');
        fallback = new Hls({ enableWorker: true });
        fallback.on(Hls.Events.ERROR, (_, data) => {
            if (!data.fatal) return;
            removePlayer();
            unavailable(data.response?.code || data.networkDetails?.status);
        });
        fallback.on(Hls.Events.MANIFEST_PARSED, () => {
            quality.replaceChildren(new Option('Auto', '-1'));
            fallback.levels.forEach((level, index) => {
                const label = level.height ? level.height + 'p' : Math.round(level.bitrate / 1000) + ' kbps';
                quality.add(new Option(label, index));
            });
            quality.parentElement.hidden = fallback.levels.length < 2;
            video.play().catch(() => {});
        });
        fallback.on(Hls.Events.AUDIO_TRACKS_UPDATED, () => {
            audio.replaceChildren(...fallback.audioTracks.map((track, i) => new Option(track.name || track.lang, i)));
            audio.parentElement.hidden = audio.length < 2;
        });
        fallback.on(Hls.Events.AUDIO_TRACK_SWITCHED, (_, track) => audio.value = track.id);
        quality.onchange = () => fallback.currentLevel = Number(quality.value);
        audio.onchange = () => fallback.audioTrack = Number(audio.value);
        fallback.loadSource(sources.hls);
        fallback.attachMedia(video);
    } catch {
        unavailable(0, null, 'The player could not load. Check your connection or try another browser.');
    }
}

function setupJW(mode, notice = '') {
    const position = player?.getPosition?.();
    const muted = player?.getMute?.() ?? false;
    removePlayer();
    const current = generation;
    const protectedStream = mode === 'widevine';
    const source = protectedStream ? sources.widevine : {file: sources.hls, type: 'hls'};
    format.value = mode;
    statusLine.textContent = notice;
    function handleFailure() {
        if (generation !== current) return;
        if (protectedStream && sources.hls) {
            setupJW('hls', 'Widevine could not start. Playing the available HLS stream.');
        } else if (protectedStream) {
            removePlayer();
            unavailable(0, null, 'Widevine playback failed. Check browser support and license access.');
        } else {
            useFallback();
        }
    }
    try {
        player = jwplayer('myElement').setup({
            playlist: [{
                title: stage.dataset.title.replace(/[<>]/g, ''),
                description: 'SnehTV',
                image: stage.dataset.poster,
                sources: [source],
            }],
            skin: { name: 'netflix' },
            aspectratio: '16:9',
            width: '100%',
            mute: muted,
            autostart: true,
            controls: true,
            captions: {color: '#fff', fontSize: 16, backgroundOpacity: 0},
        });
        player.on('setupError', handleFailure);
        player.on('error', handleFailure);
        if (position > 0 && stage.dataset.catchup === '1') {
            player.once('firstFrame', () => {
                if (generation === current) player.seek(position);
            });
        }
    } catch {
        handleFailure();
    }
}

async function selectSource() {
    const mode = format.value;
    if (mode === 'widevine') {
        const current = generation;
        format.disabled = true;
        try {
            await navigator.requestMediaKeySystemAccess('com.widevine.alpha', [{
                initDataTypes: ['cenc'],
                videoCapabilities: [{contentType: 'video/mp4; codecs="avc1.42E01E"'}],
            }]);
        } catch {
            if (generation === current) {
                if (!sources.hls) {
                    unavailable(0, null, 'Enable protected content in a Widevine-compatible browser to watch this channel.');
                } else if (!player) {
                    setupJW('hls');
                } else {
                    format.value = 'hls';
                    statusLine.textContent = 'Widevine is unavailable in this browser. Enable protected content to use DASH.';
                }
            }
            return;
        } finally {
            format.disabled = false;
        }
        if (generation !== current) return;
    }
    setupJW(mode);
}

async function startPlayer() {
    const endpoint = new URL(stage.dataset.source, location.href);
    endpoint.searchParams.set('format', 'player');
    try {
        const response = await fetch(endpoint, {cache: 'no-store'});
        if (!response.ok) {
            unavailable(response.status, response.headers.get('X-JioTV-Error'));
            return;
        }
        sources = await response.json();
    } catch {
        unavailable();
        return;
    }
    const canUseDrm = window.isSecureContext && !!navigator.requestMediaKeySystemAccess;
    if (!sources.hls && (!sources.widevine || !canUseDrm)) {
        unavailable(0, null, 'This channel requires a Widevine-compatible browser and a secure connection.');
        return;
    }
    try {
        await loadScript(jwLibrary, 5000);
        if (!window.jwplayer) throw new Error('JW Player unavailable');
    } catch {
        await useFallback();
        return;
    }
    const drmAvailable = canUseDrm && !!sources.widevine;
    format.parentElement.hidden = !(drmAvailable && sources.hls);
    format.onchange = selectSource;
    format.value = drmAvailable && (stage.dataset.preferDrm === '1' || !sources.hls) ? 'widevine' : 'hls';
    await selectSource();
}

find('#retry').onclick = () => location.reload();
window.addEventListener('pagehide', event => { if (!event.persisted) removePlayer(); });
startPlayer();
