const progress = document.querySelector('[data-navigation-progress]');
let timer;

const start = () => {
    clearTimeout(timer);
    timer = setTimeout(() => { if (progress) progress.hidden = false; }, 120);
};
const stop = () => {
    clearTimeout(timer);
    if (progress) progress.hidden = true;
};

document.addEventListener('click', (event) => {
    const link = event.target.closest?.('a[href]');
    if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
        || event.shiftKey || event.altKey || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href, window.location.href);
    if (url.origin === location.origin && (url.pathname !== location.pathname || url.search !== location.search)) start();
});
document.addEventListener('submit', (event) => {
    if (!event.defaultPrevented && (!event.target.target || event.target.target === '_self')) start();
});
window.addEventListener('pageshow', stop);
window.addEventListener('pagehide', stop);
