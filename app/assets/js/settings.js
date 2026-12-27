'use strict';

const togglePw = document.getElementById('togglePw');
const pwInput = document.getElementById('password');
if (togglePw && pwInput) {
    togglePw.addEventListener('click', () => {
        const show = pwInput.type === 'password';
        pwInput.type = show ? 'text' : 'password';
        togglePw.setAttribute('aria-pressed', String(show));
        togglePw.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        togglePw.title = show ? 'Hide password' : 'Show password';
        pwInput.focus();
    });
}

const settingsPage = document.querySelector('.preferences');
if (settingsPage) {
    const expiresAt = Date.now() + Number(settingsPage.dataset.expires) * 1000;
    const countdown = document.getElementById('lockCountdown');

    function formatRemaining(ms) {
        const total = Math.max(0, Math.ceil(ms / 1000));
        return Math.floor(total / 60) + ':' + String(total % 60).padStart(2, '0');
    }

    function checkLock() {
        const remaining = expiresAt - Date.now();
        if (countdown) countdown.textContent = formatRemaining(remaining);
        if (remaining <= 0) location.replace(location.pathname);
    }

    checkLock();
    const ticker = setInterval(checkLock, 1000);
    document.addEventListener('visibilitychange', checkLock);
    window.addEventListener('pagehide', () => {
        clearInterval(ticker);
        settingsPage.hidden = true;
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) location.replace(location.pathname);
    });

    const settingsForm = document.getElementById('settingsForm');
    const saveBar = document.getElementById('saveBar');
    const saveHint = document.getElementById('saveHint');
    if (settingsForm && saveBar && saveHint) {
        const snapshot = () => [...new FormData(settingsForm).entries()]
            .map(([k, v]) => k + '=' + v)
            .sort()
            .join('&');
        const initial = snapshot();
        const updateDirty = () => {
            const dirty = snapshot() !== initial;
            saveBar.classList.toggle('is-dirty', dirty);
            saveHint.textContent = dirty ? 'You have unsaved changes.' : 'All changes saved.';
        };
        settingsForm.addEventListener('input', updateDirty);
        settingsForm.addEventListener('change', updateDirty);
    }

    document.querySelectorAll('.maintenance-form').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button');
            if (!btn) return;
            setTimeout(() => { btn.disabled = true; }, 0);
            btn.classList.add('is-busy');
        });
    });

    const historyKey = 'jiotv:' + (document.body.dataset.root || '/') + ':history';
    const historyCount = document.getElementById('historyCount');
    const historyStatus = document.getElementById('historyStatus');
    const clearHistoryBtn = document.getElementById('clearHistory');

    function updateHistoryCount() {
        if (!historyCount) return;
        try {
            const items = JSON.parse(localStorage.getItem(historyKey) || '[]');
            const count = Array.isArray(items) ? items.length : 0;
            historyCount.textContent = count === 1 ? '1 item' : count + ' items';
        } catch {
            historyCount.textContent = 'Unavailable';
        }
    }

    updateHistoryCount();
    if (clearHistoryBtn) {
        clearHistoryBtn.addEventListener('click', () => {
            try {
                localStorage.removeItem(historyKey);
                updateHistoryCount();
                if (historyStatus) {
                    historyStatus.textContent = 'Watch history cleared from this browser.';
                    historyStatus.hidden = false;
                }
            } catch {
                if (historyStatus) {
                    historyStatus.textContent = 'Could not access browser storage.';
                    historyStatus.hidden = false;
                }
            }
        });
    }
}
