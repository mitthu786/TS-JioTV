'use strict';
const grid = find('#grid');
const params = new URLSearchParams(location.search);
const labels = { live: 'Live Channels', catchup: 'Catch-up TV', saved: 'My List' };
const view = Object.hasOwn(labels, params.get('view')) ? params.get('view') : 'live';
const genres = all('[data-genre]').map((button) => button.dataset.genre);
const filters = ['availability', 'quality', 'sort'];
const featured = ['1132', '144', '1984', '471', '167', '173', '476', '463', '1145', '816', '1104', '162'];
const storageKey = 'jiotv:' + root + ':favorites';
let saved = new Set();
let channels = [];
let genre = params.get('genre') || 'All';
let pageSize = 48;
try {
    saved = new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'));
} catch {
    /* Private browsing may disable storage. */
}

function updateSaved() {
    all('[data-save]').forEach((button) => {
        const selected = saved.has(button.dataset.save);
        button.setAttribute('aria-pressed', selected);
        const name = button.closest('.card, .slide').querySelector('h1,h3').textContent;
        button.setAttribute(
            'aria-label',
            (selected ? 'Remove ' : 'Add ') + name + (selected ? ' from' : ' to') + ' My List',
        );
    });
}
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-save]');
    if (!button) return;
    const id = button.dataset.save;
    if (saved.has(id)) saved.delete(id);
    else saved.add(id);
    try {
        localStorage.setItem(storageKey, JSON.stringify([...saved]));
    } catch {}
    if (view === 'saved') render();
    else updateSaved();
});

function card(item) {
    const node = find('#card').content.cloneNode(true);
    const link = node.querySelector('a');
    link.href = root + 'app/' + (document.body.dataset.routes === 'clean' ? 'channel/' : 'details.php?id=') + item.id;
    const tile = node.querySelector('.tile');
    tile.classList.add(
        'tone' + (featured.includes(item.id) ? featured.indexOf(item.id) % 6 : Number(item.id) % 6),
    );
    const img = node.querySelector('img');
    const fallback = node.querySelector('strong');
    fallback.textContent = item.name;
    const showFallback = () => {
        img.hidden = true;
        fallback.hidden = false;
    };
    img.onerror = showFallback;
    if (item.logoUrl) img.src = item.logoUrl;
    else showFallback();
    node.querySelector('h3').textContent = item.name;
    node.querySelector('p').textContent = item.genre + '  ·  ' + item.lang;
    node.querySelector('.save').dataset.save = item.id;
    if (item.catchup) {
        const icon = find('nav [data-view=catchup] svg').cloneNode(true);
        icon.setAttribute('aria-hidden', 'false');
        icon.setAttribute('aria-label', 'Catch-up available');
        tile.append(icon);
    }
    return node;
}

function render() {
    const q = search.value.trim().toLowerCase();
    const lang = find('#lang').value;
    const [availability, quality, sort] = filters.map((key) => params.get(key) || '');
    const filtered = !!(q || lang || quality || availability || genre !== 'All');
    find('.hero').hidden = view !== 'live' || filtered || !find('.slide');
    find('#heading').textContent = q ? 'Search results' : labels[view];
    find('[data-dialog=filters]').classList.toggle('active', !!(quality || availability || sort));
    all('[data-genre]').forEach((button) =>
        button.setAttribute('aria-pressed', button.dataset.genre === genre),
    );
    find('#other').value = genres.includes(genre) ? '' : genre;
    for (const picker of all('.picker select')) {
        picker.parentElement.querySelector('span').textContent = picker.selectedOptions[0]?.textContent;
        picker.parentElement.classList.toggle('active', !!picker.value);
    }
    const terms = q.split(/\s+/);
    const results = channels.filter(
        (item) =>
            (view !== 'saved' || saved.has(item.id)) &&
            (view !== 'catchup' || item.catchup) &&
            (!availability || item.catchup === (availability === 'y')) &&
            (!quality || item.hd === (quality === 'hd')) &&
            (!lang || lang === item.lang) &&
            (genre === 'All' || genre === item.genre) &&
            terms.every((term) => item.key.includes(term)),
    );
    if (sort) results.sort((a, b) => a.name.localeCompare(b.name) * (sort === 'za' ? -1 : 1));
    find('#count').textContent = results.length.toLocaleString('en-IN');
    grid.replaceChildren(...results.slice(0, pageSize).map(card));
    grid.setAttribute('aria-busy', 'false');
    find('#more').hidden = results.length <= pageSize;
    find('#empty').hidden = results.length > 0;
    const noList = view === 'saved' && !saved.size;
    find('#empty h3').textContent = noList ? 'Your list is empty' : 'No channels found';
    find('#empty p').textContent = noList
        ? 'Use the bookmark on a channel to save it here.'
        : 'Try another name, language or genre.';
    find('#empty button').textContent = noList ? 'Browse live TV' : 'Clear filters';
    updateSaved();
}

function update() {
    pageSize = 48;
    for (const [key, value] of Object.entries({
        q: search.value.trim(),
        lang: find('#lang').value,
        genre: genre === 'All' ? '' : genre,
    })) {
        if (value) params.set(key, value);
        else params.delete(key);
    }
    history.replaceState(null, '', location.pathname + (params.size ? '?' + params : ''));
    if (channels.length) render();
}
find('.search').onsubmit = (e) => {
    e.preventDefault();
    update();
};
search.oninput = update;
find('#lang').onchange = update;
all('[data-genre]').forEach(
    (button) =>
        (button.onclick = () => {
            genre = button.dataset.genre;
            update();
        }),
);
find('#other').onchange = (event) => {
    genre = event.target.value || 'All';
    update();
};
find('[data-dialog=filters]').addEventListener('click', () => {
    filters.forEach((key) => (find('#' + key).value = params.get(key) || ''));
});
find('#filterForm').onsubmit = () => {
    filters.forEach((key) => {
        const value = find('#' + key).value;
        if (value) params.set(key, value);
        else params.delete(key);
    });
    update();
};
all('[data-reset]').forEach(
    (button) =>
        (button.onclick = () => {
            if (view === 'saved' && !saved.size) return location.assign(root);
            find('#filters').close();
            filters.forEach((key) => params.delete(key));
            search.value = find('#lang').value = '';
            genre = 'All';
            update();
        }),
);
find('#more').onclick = () => {
    pageSize += 48;
    render();
};
find('[data-view=' + view + ']').setAttribute('aria-current', 'page');
find('#availability').parentElement.hidden = view === 'catchup';
if (view === 'catchup') params.delete('availability');
search.value = params.get('q') || '';
if (search.value) find('.bar').classList.add('searching');
updateSaved();

async function loadChannels() {
    find('#retry').disabled = true;
    try {
        const response = await fetch(root + 'app/channels.php');
        if (!response.ok) throw Error();
        const data = await response.json();
        channels = data.channels
            .map((item) => ({
                ...item,
                key: [item.name, item.genre, item.lang, item.id, item.logo].join(' ').toLowerCase(),
                rank: featured.includes(item.id) ? featured.indexOf(item.id) : 999,
            }))
            .sort((a, b) => a.rank - b.rank);
        const options = (key) => [...new Set(channels.map((item) => item[key]))].sort();
        const lang = find('#lang');
        lang.length = find('#other').length = 1;
        for (const name of options('lang')) lang.add(new Option(name, name));
        for (const name of options('genre'))
            if (!genres.includes(name)) find('#other').add(new Option(name, name));
        lang.value = params.get('lang') || '';
        if (lang.selectedIndex < 0) lang.selectedIndex = 0;
        if (!options('genre').includes(genre)) genre = 'All';
        find('#feed').hidden = !data.stale;
        render();
    } catch {
        find('#feed').hidden = false;
        if (!channels.length) {
            find('#feed').firstChild.textContent = 'Could not load channels. ';
            grid.replaceChildren();
            grid.setAttribute('aria-busy', 'false');
        }
    } finally {
        find('#retry').disabled = false;
    }
}
find('#retry').onclick = loadChannels;
loadChannels();
