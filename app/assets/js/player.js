'use strict';

const stage = find('#stage');
const video = find('#fallback');
const format = find('#format');
const quality = find('#quality');
const audio = find('#audio');
const statusLine = find('#status');
const pipBtn = find('#pip');
const channelDrawer = find('#channelDrawer');
const drawerSearch = find('#drawerSearch');
const drawerList = find('#drawerList');
const shortcutsDialog = find('#shortcutsDialog');
const jwLibrary = stage.dataset.library;
const isCatchup = stage.dataset.catchup === '1';
const prefsKey = 'jiotv:playerPrefs';
const historyKey = 'jiotv:' + root + ':history';

let sources;
let player;
let fallback;
let generation = 0;
let renewTimer;
let autoRetries = 0;
let drawerChannels = null;
let drawerLoading = false;
let noticeTimer;

function readPrefs() {
    try {
        return JSON.parse(localStorage.getItem(prefsKey) || '{}') || {};
    } catch {
        return {};
    }
}

function savePrefs(patch) {
    try {
        localStorage.setItem(prefsKey, JSON.stringify({ ...readPrefs(), ...patch }));
    } catch {}
}

function recordWatchHistory() {
    try {
        const items = JSON.parse(localStorage.getItem(historyKey) || '[]');
        const list = Array.isArray(items) ? items : [];
        const entry = {
            id: stage.dataset.id,
            name: stage.dataset.channelName || stage.dataset.title,
            title: stage.dataset.title,
            url: location.pathname + location.search,
            live: !isCatchup,
            at: Date.now(),
        };
        const next = [entry, ...list.filter((item) => !(item.id === entry.id && item.url === entry.url))].slice(0, 20);
        localStorage.setItem(historyKey, JSON.stringify(next));
    } catch {}
}

function showNotice(text, timeout = 3500) {
    clearTimeout(noticeTimer);
    statusLine.textContent = text;
    if (timeout > 0) {
        noticeTimer = setTimeout(() => {
            if (statusLine.textContent === text) statusLine.textContent = '';
        }, timeout);
    }
}

function activeVideo() {
    return !video.hidden ? video : stage.querySelector('#myElement video');
}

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

function unavailable(status, reason, message, stageName = '') {
    clearTimeout(renewTimer);
    const denied = reason === '3012';
    const messages = {
        401: 'Your JioTV session has expired. Sign in again to continue.',
        403: 'JioTV declined access to this stream.',
        404: 'This stream is no longer available.',
        429: 'Too many playback requests. Please wait before trying again.',
        502: 'The server could not load the stream from JioTV.',
    };
    const codePart = reason && reason !== '3012' ? 'code ' + reason : '';
    const suffix = stageName || codePart
        ? ' [' + [stageName, codePart].filter(Boolean).join(', ') + ']'
        : '';
    statusLine.textContent = denied
        ? 'JioTV found no eligible plan for this channel (3012). Check access in the official JioTV app using the same number.'
        : (message || messages[status] || 'Playback failed. Check your connection and try again.') + suffix;
    stage.hidden = true;
    find('.player-controls').classList.add('playback-error');
    format.parentElement.hidden = quality.parentElement.hidden = audio.parentElement.hidden = true;
    if (pipBtn) pipBtn.hidden = true;
    find('#account-link').hidden = !denied && status !== 401 && status !== 403;
    find('#account-link').textContent = denied ? 'Switch account' : 'Sign in again';
    find('#browse-link').hidden = false;
    find('#retry').hidden = false;
}

function removePlayer() {
    generation++;
    clearTimeout(renewTimer);
    player?.remove();
    player = null;
    fallback?.destroy();
    fallback = null;
}

function syncPipButton() {
    if (!pipBtn) return;
    pipBtn.hidden = !document.pictureInPictureEnabled || stage.hidden;
}

function applyPreferredQualityFallback() {
    const pref = readPrefs().quality;
    if (!pref || !fallback) return;
    if (pref === 'Auto') {
        fallback.currentLevel = -1;
        quality.value = '-1';
        return;
    }
    const index = fallback.levels.findIndex((level) => {
        const label = level.height ? level.height + 'p' : Math.round(level.bitrate / 1000) + ' kbps';
        return label === pref;
    });
    if (index >= 0) {
        fallback.currentLevel = index;
        quality.value = String(index);
    }
}

function applyPreferredAudioFallback() {
    const pref = readPrefs().audio;
    if (!pref || !fallback) return;
    const index = fallback.audioTracks.findIndex((track) => (track.name || track.lang) === pref);
    if (index >= 0) {
        fallback.audioTrack = index;
        audio.value = String(index);
    }
}

async function useFallback(resumeAt = 0) {
    removePlayer();
    if (!sources.hls) {
        unavailable(0, null, 'JW Player is required for this Widevine stream.', 'player');
        return;
    }
    const prefs = readPrefs();
    format.parentElement.hidden = true;
    const container = find('#myElement');
    if (container) container.hidden = true;
    video.hidden = false;
    video.muted = !!prefs.muted;
    if (typeof prefs.volume === 'number') video.volume = Math.max(0, Math.min(1, prefs.volume / 100));
    video.onvolumechange = () => savePrefs({ muted: video.muted, volume: Math.round(video.volume * 100) });
    statusLine.textContent = 'Using the backup HLS player.';
    syncPipButton();
    if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.onerror = () => unavailable(0, null, null, 'native-hls');
        video.src = sources.hls;
        if (resumeAt > 0 && isCatchup) {
            video.addEventListener('loadedmetadata', () => { video.currentTime = resumeAt; }, { once: true });
        }
        scheduleRenewal();
        return;
    }
    try {
        await loadScript(root + 'app/assets/vendor/hls.min.js');
        if (!window.Hls?.isSupported()) throw new Error('HLS unsupported');
        fallback = new Hls({ enableWorker: true });
        fallback.on(Hls.Events.ERROR, (_, data) => {
            if (!data.fatal) return;
            const code = data.response?.code || data.networkDetails?.status;
            const stageHeader = data.response?.headers?.['x-jiotv-stage'] || data.networkDetails?.getResponseHeader?.('X-JioTV-Stage') || '';
            if ((code === 401 || code === 403) && stageHeader === 'ticket' && autoRetries < 2) {
                autoRetries++;
                startPlayer(true);
                return;
            }
            const detailMsg = typeof data.response?.text === 'string' && data.response.text.length < 180
                ? data.response.text.trim() : '';
            removePlayer();
            unavailable(code, null, detailMsg, stageHeader);
        });
        fallback.on(Hls.Events.MANIFEST_PARSED, () => {
            quality.replaceChildren(new Option('Auto', '-1'));
            fallback.levels.forEach((level, index) => {
                const label = level.height ? level.height + 'p' : Math.round(level.bitrate / 1000) + ' kbps';
                quality.add(new Option(label, index));
            });
            quality.parentElement.hidden = fallback.levels.length < 2;
            applyPreferredQualityFallback();
            if (resumeAt > 0 && isCatchup) video.currentTime = resumeAt;
            video.play().catch(() => {});
            syncPipButton();
            scheduleRenewal();
        });
        fallback.on(Hls.Events.AUDIO_TRACKS_UPDATED, () => {
            audio.replaceChildren(...fallback.audioTracks.map((track, i) => new Option(track.name || track.lang, i)));
            audio.parentElement.hidden = audio.length < 2;
            applyPreferredAudioFallback();
        });
        fallback.on(Hls.Events.AUDIO_TRACK_SWITCHED, (_, track) => audio.value = track.id);
        quality.onchange = () => {
            fallback.currentLevel = Number(quality.value);
            savePrefs({ quality: quality.selectedOptions[0]?.textContent || 'Auto' });
        };
        audio.onchange = () => {
            fallback.audioTrack = Number(audio.value);
            savePrefs({ audio: audio.selectedOptions[0]?.textContent || '' });
        };
        fallback.loadSource(sources.hls);
        fallback.attachMedia(video);
    } catch {
        unavailable(0, null, 'The player could not load. Check your connection or try another browser.', 'hlsjs');
    }
}

function setupJW(mode, notice = '', resumeAt = null) {
    const prefs = readPrefs();
    const position = resumeAt !== null ? resumeAt : player?.getPosition?.();
    const muted = player?.getMute?.() ?? !!prefs.muted;
    const volume = player?.getVolume?.() ?? (typeof prefs.volume === 'number' ? prefs.volume : 100);
    removePlayer();
    const current = generation;
    const protectedStream = mode === 'widevine';
    const source = protectedStream ? sources.widevine : { file: sources.hls, type: 'hls' };
    format.value = mode;
    statusLine.textContent = notice;
    function handleFailure() {
        if (generation !== current) return;
        if (protectedStream && sources.hls) {
            setupJW('hls', 'Widevine could not start. Playing the available HLS stream.', position);
        } else if (protectedStream) {
            removePlayer();
            unavailable(0, null, 'Widevine playback failed. Check browser support and license access.', 'widevine');
        } else {
            useFallback(position || 0);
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
            volume: Math.max(0, Math.min(100, volume)),
            autostart: true,
            controls: true,
            captions: { color: '#fff', fontSize: 16, backgroundOpacity: 0 },
        });
        player.on('setupError', handleFailure);
        player.on('error', handleFailure);
        player.on('mute', (ev) => savePrefs({ muted: !!ev.mute }));
        player.on('volume', (ev) => savePrefs({ volume: Math.round(ev.volume) }));
        player.on('visualQuality', (ev) => {
            if (ev.mode?.selected !== undefined && ev.level?.label) {
                savePrefs({ quality: ev.mode.selected === 'auto' ? 'Auto' : ev.level.label });
            }
        });
        player.on('audioTrackChanged', (ev) => {
            const track = player.getAudioTracks?.()?.[ev.currentTrack];
            if (track?.name) savePrefs({ audio: track.name });
        });
        player.on('levels', (ev) => {
            const pref = readPrefs().quality;
            if (!pref || pref === 'Auto' || !Array.isArray(ev.levels)) return;
            const idx = ev.levels.findIndex((lvl) => lvl.label === pref || (lvl.height && lvl.height + 'p' === pref));
            if (idx >= 0) player.setCurrentQuality?.(idx);
        });
        player.on('audioTracks', (ev) => {
            const pref = readPrefs().audio;
            if (!pref || !Array.isArray(ev.tracks)) return;
            const idx = ev.tracks.findIndex((track) => track.name === pref || track.language === pref);
            if (idx >= 0) player.setCurrentAudioTrack?.(idx);
        });
        player.once('ready', () => {
            if (generation !== current) return;
            syncPipButton();
            scheduleRenewal();
        });
        if (position > 0 && isCatchup) {
            player.once('firstFrame', () => {
                if (generation === current) player.seek(position);
            });
        }
    } catch {
        handleFailure();
    }
}

async function selectSource(notice = '', resumeAt = null) {
    const mode = format.value;
    if (mode === 'widevine') {
        const current = generation;
        format.disabled = true;
        try {
            await navigator.requestMediaKeySystemAccess('com.widevine.alpha', [{
                initDataTypes: ['cenc'],
                videoCapabilities: [{ contentType: 'video/mp4; codecs="avc1.42E01E"' }],
            }]);
        } catch {
            if (generation === current) {
                if (!sources.hls) {
                    unavailable(0, null, 'Enable protected content in a Widevine-compatible browser to watch this channel.', 'widevine');
                } else if (!player) {
                    setupJW('hls', '', resumeAt);
                } else {
                    format.value = 'hls';
                    showNotice('Widevine is unavailable in this browser. Enable protected content to use DASH.');
                }
            }
            return;
        } finally {
            format.disabled = false;
        }
        if (generation !== current) return;
    }
    setupJW(mode, notice, resumeAt);
}

function scheduleRenewal() {
    clearTimeout(renewTimer);
    if (!sources?.expiresAt) return;
    // Renew 10 minutes before the 4-hour relay expiry.
    const msUntilRenew = Math.max(30000, (sources.expiresAt - 600) * 1000 - Date.now());
    const delay = Math.min(msUntilRenew, 2147483647);
    renewTimer = setTimeout(() => {
        if (delay === 2147483647 && (sources.expiresAt - 600) * 1000 - Date.now() > 60000) {
            scheduleRenewal();
            return;
        }
        startPlayer(true);
    }, delay);
}

async function fetchSources() {
    const endpoint = new URL(stage.dataset.source, location.href);
    endpoint.searchParams.set('format', 'player');
    const response = await fetch(endpoint, { cache: 'no-store' });
    if (!response.ok) {
        const message = (await response.text().catch(() => '')).trim().slice(0, 180);
        return {
            ok: false,
            status: response.status,
            reason: response.headers.get('X-JioTV-Error'),
            stage: response.headers.get('X-JioTV-Stage') || '',
            message,
        };
    }
    return { ok: true, data: await response.json() };
}

async function startPlayer(isRenewal = false) {
    const resumeAt = isRenewal ? (player?.getPosition?.() ?? (!video.hidden ? video.currentTime : 0)) : null;
    if (isRenewal) {
        showNotice('Renewing stream…', 0);
    }
    stage.hidden = false;
    find('.player-controls').classList.remove('playback-error');
    find('#browse-link').hidden = find('#account-link').hidden = find('#retry').hidden = true;
    let result;
    try {
        result = await fetchSources();
    } catch {
        if (isRenewal) {
            showNotice('Stream renewal failed. Retrying in 30s…');
            clearTimeout(renewTimer);
            renewTimer = setTimeout(() => startPlayer(true), 30000);
            return;
        }
        unavailable(0, null, null, 'network');
        return;
    }
    if (!result.ok) {
        if (isRenewal && autoRetries < 2 && result.status !== 401 && result.reason !== '3012') {
            autoRetries++;
            showNotice('Reconnecting…', 0);
            clearTimeout(renewTimer);
            renewTimer = setTimeout(() => startPlayer(true), 2500 * autoRetries);
            return;
        }
        unavailable(result.status, result.reason, result.message, result.stage);
        return;
    }
    autoRetries = 0;
    sources = result.data;
    const canUseDrm = window.isSecureContext && !!navigator.requestMediaKeySystemAccess;
    if (!sources.hls && (!sources.widevine || !canUseDrm)) {
        unavailable(0, null, 'This channel requires a Widevine-compatible browser and a secure connection.', 'drm');
        return;
    }
    if (!window.jwplayer) {
        try {
            await loadScript(jwLibrary, 5000);
            if (!window.jwplayer) throw new Error('JW Player unavailable');
        } catch {
            await useFallback(resumeAt || 0);
            if (!isRenewal) recordWatchHistory();
            return;
        }
    }
    const drmAvailable = canUseDrm && !!sources.widevine;
    const previousMode = format.value;
    format.parentElement.hidden = !(drmAvailable && sources.hls);
    format.onchange = () => selectSource();
    if (isRenewal && ((previousMode === 'widevine' && drmAvailable) || (previousMode === 'hls' && sources.hls))) {
        format.value = previousMode;
    } else {
        format.value = drmAvailable && (stage.dataset.preferDrm === '1' || !sources.hls) ? 'widevine' : 'hls';
    }
    await selectSource(isRenewal ? 'Stream renewed.' : '', resumeAt);
    if (isRenewal) {
        showNotice('Stream renewed.');
    } else {
        recordWatchHistory();
    }
}

async function togglePip() {
    if (!document.pictureInPictureEnabled) return;
    try {
        if (document.pictureInPictureElement) {
            await document.exitPictureInPicture();
        } else {
            const target = activeVideo();
            if (target) await target.requestPictureInPicture();
        }
    } catch {
        showNotice('Picture-in-Picture is unavailable right now.');
    }
}

function togglePlay() {
    if (player?.getState) {
        const state = player.getState();
        if (state === 'playing' || state === 'buffering') player.pause();
        else player.play();
        return;
    }
    const target = activeVideo();
    if (!target) return;
    if (target.paused) target.play().catch(() => {});
    else target.pause();
}

function toggleMute() {
    if (player?.getMute) {
        const next = !player.getMute();
        player.setMute(next);
        savePrefs({ muted: next });
        return;
    }
    const target = activeVideo();
    if (target) {
        target.muted = !target.muted;
        savePrefs({ muted: target.muted });
    }
}

function changeVolume(delta) {
    if (player?.getVolume) {
        const next = Math.max(0, Math.min(100, Math.round(player.getVolume() + delta)));
        player.setVolume(next);
        if (next > 0 && player.getMute?.()) player.setMute(false);
        savePrefs({ volume: next, muted: next === 0 ? true : false });
        showNotice('Volume ' + next + '%', 1500);
        return;
    }
    const target = activeVideo();
    if (!target) return;
    const next = Math.max(0, Math.min(1, target.volume + delta / 100));
    target.volume = next;
    if (next > 0 && target.muted) target.muted = false;
    const pct = Math.round(next * 100);
    savePrefs({ volume: pct, muted: pct === 0 });
    showNotice('Volume ' + pct + '%', 1500);
}

function toggleFullscreen() {
    if (player?.getFullscreen) {
        player.setFullscreen(!player.getFullscreen());
        return;
    }
    if (document.fullscreenElement) {
        document.exitFullscreen().catch(() => {});
    } else {
        (activeVideo() || stage).requestFullscreen?.().catch(() => {});
    }
}

function seekBy(seconds) {
    if (player?.getPosition) {
        const next = Math.max(0, player.getPosition() + seconds);
        player.seek(next);
        return;
    }
    const target = activeVideo();
    if (target) target.currentTime = Math.max(0, target.currentTime + seconds);
}

function renderDrawer() {
    if (!drawerChannels) return;
    const q = drawerSearch.value.trim().toLowerCase();
    const terms = q ? q.split(/\s+/) : [];
    const currentId = stage.dataset.id;
    const clean = document.body.dataset.routes === 'clean';
    const matches = drawerChannels.filter((item) =>
        terms.every((term) => item.key.includes(term)),
    ).slice(0, 80);
    if (!matches.length) {
        drawerList.innerHTML = '<p class="drawer-empty">No matching channels.</p>';
        return;
    }
    const nodes = matches.map((item) => {
        const a = document.createElement('a');
        a.className = 'drawer-item' + (item.id === currentId ? ' active' : '');
        a.href = root + 'app/' + (clean ? 'watch/' : 'play.php?id=') + item.id;
        a.setAttribute('role', 'listitem');
        const name = document.createElement('strong');
        name.textContent = item.name;
        const meta = document.createElement('span');
        meta.textContent = item.genre + ' · ' + item.lang;
        a.append(name, meta);
        return a;
    });
    drawerList.replaceChildren(...nodes);
}

async function openChannelDrawer() {
    if (!channelDrawer) return;
    if (channelDrawer.open) {
        channelDrawer.close();
        return;
    }
    channelDrawer.showModal();
    drawerSearch.focus();
    if (drawerChannels || drawerLoading) return;
    drawerLoading = true;
    try {
        const response = await fetch(root + 'app/channels.php');
        if (!response.ok) throw new Error();
        const data = await response.json();
        drawerChannels = (data.channels || []).map((item) => ({
            ...item,
            key: [item.name, item.genre, item.lang, item.id].join(' ').toLowerCase(),
        }));
        renderDrawer();
    } catch {
        drawerList.innerHTML = '<p class="drawer-empty">Could not load channels.</p>';
    } finally {
        drawerLoading = false;
    }
}

function toggleShortcuts() {
    if (!shortcutsDialog) return;
    if (shortcutsDialog.open) shortcutsDialog.close();
    else shortcutsDialog.showModal();
}

find('#retry').onclick = () => startPlayer(false);
find('#openDrawer')?.addEventListener('click', openChannelDrawer);
find('#openShortcuts')?.addEventListener('click', toggleShortcuts);
pipBtn?.addEventListener('click', togglePip);
drawerSearch?.addEventListener('input', renderDrawer);
drawerSearch?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        const first = drawerList.querySelector('a.drawer-item');
        if (first) location.assign(first.href);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.ctrlKey || event.metaKey || event.altKey) return;
    const target = event.target;
    if (target.matches?.('input, select, textarea')) return;
    const key = event.key.toLowerCase();
    if (key === 'c') {
        event.preventDefault();
        openChannelDrawer();
        return;
    }
    if (event.key === '?') {
        event.preventDefault();
        toggleShortcuts();
        return;
    }
    if (find('dialog[open]')) return;
    if (event.key === ' ' || key === 'k') {
        event.preventDefault();
        togglePlay();
    } else if (key === 'm') {
        toggleMute();
    } else if (key === 'f') {
        toggleFullscreen();
    } else if (key === 'p') {
        togglePip();
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        changeVolume(10);
    } else if (event.key === 'ArrowDown') {
        event.preventDefault();
        changeVolume(-10);
    } else if (event.key === 'ArrowLeft') {
        event.preventDefault();
        if (isCatchup) seekBy(-10);
        else if (stage.dataset.prevUrl) location.assign(stage.dataset.prevUrl);
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        if (isCatchup) seekBy(10);
        else if (stage.dataset.nextUrl) location.assign(stage.dataset.nextUrl);
    } else if (key === 'r') {
        event.preventDefault();
        startPlayer(true);
    }
});

window.addEventListener('pagehide', (event) => { if (!event.persisted) removePlayer(); });
startPlayer(false);
