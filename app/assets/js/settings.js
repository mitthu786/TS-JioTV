'use strict';

const settingsPage = document.querySelector('.preferences');
const expiresAt = Date.now() + Number(settingsPage.dataset.expires) * 1000;
function checkLock() {
    if (Date.now() >= expiresAt) location.replace(location.pathname);
}
setTimeout(checkLock, Math.max(0, expiresAt - Date.now()) + 100);
document.addEventListener('visibilitychange', checkLock);
window.addEventListener('pagehide', () => { settingsPage.hidden = true; });
window.addEventListener('pageshow', (event) => {
    if (event.persisted) location.replace(location.pathname);
});
