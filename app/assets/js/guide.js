'use strict';

(() => {
    let panel = document.querySelector('.programs');
    const guideUrl = panel.closest('[data-guide-url]')?.dataset.guideUrl || location.href;
    const clock = document.querySelector('#clock');
    const localTime = new Intl.DateTimeFormat('en-IN', {
        weekday: 'short', day: 'numeric', month: 'short', hour: 'numeric',
        minute: '2-digit', second: '2-digit', hour12: true, timeZone: 'Asia/Kolkata',
    });
    let receivedAt = Date.now();
    let refreshAt = 0;
    let loading = false;

    function duration(seconds) {
        const minutes = Math.ceil(seconds / 60);
        if (minutes < 60) return minutes + ' min';
        return Math.floor(minutes / 60) + ' hr' + (minutes % 60 ? ' ' + (minutes % 60) + ' min' : '');
    }

    function schedule() {
        const now = Number(panel.dataset.now);
        const end = Number(panel.dataset.end);
        const next = Number(panel.dataset.next);
        const delay = Math.min(end ? 300 : 60, (end || Infinity) - now, (next || Infinity) - now);
        refreshAt = receivedAt + Math.max(1, delay) * 1000;
    }

    async function refresh() {
        loading = true;
        try {
            const response = await fetch(guideUrl, {
                headers: {'X-Program-Guide': 'now-next'}, cache: 'no-store', signal: AbortSignal.timeout?.(20000),
            });
            if (!response.ok) throw new Error();
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            const updated = template.content.querySelector('.programs');
            if (!updated) throw new Error();
            const focused = panel.contains(document.activeElement);
            panel.replaceWith(updated);
            panel = updated;
            if (focused) panel.querySelector('.button')?.focus({preventScroll: true});
            receivedAt = Date.now();
            schedule();
        } catch {
            const status = panel.querySelector('.guide-status');
            if (status) status.textContent = 'Live schedule unavailable. Retrying shortly.';
            refreshAt = Date.now() + 30000;
        } finally {
            loading = false;
        }
    }

    function tick() {
        if (document.hidden) return;
        const {now, start, end, next} = panel.dataset;
        const time = Number(now) + Math.floor((Date.now() - receivedAt) / 1000);
        if (clock) clock.textContent = localTime.format(time * 1000) + ' IST';
        if (Number(end)) {
            panel.querySelector('progress').value = time - start;
            panel.querySelector('[data-remaining]').textContent = time < end ? duration(end - time) + ' left' : 'Ended';
        }
        if (Number(next)) {
            panel.querySelector('[data-next-in]').textContent = time < next ? 'Starts in ' + duration(next - time) : 'Starting now';
        }
        if (!loading && Date.now() >= refreshAt) refresh();
    }

    if (panel.dataset.now) schedule();
    tick();
    setInterval(tick, 1000);
    document.addEventListener('visibilitychange', tick);
})();
