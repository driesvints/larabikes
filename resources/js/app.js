const filters = document.querySelector('.filters');
const gallery = document.querySelector('#gallery');

if (filters) {
    const search = filters.querySelector('input');
    const categories = filters.querySelectorAll('button');
    let category = filters.querySelector('[aria-pressed=true]').value;
    let pending, debounce;

    const observer = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting && !pending && entry.target.isConnected) {
            load(entry.target.href, entry.target);
        }
    }, { rootMargin: '160px' });

    function observeNext() {
        const next = gallery.querySelector('.next');
        if (next) observer.observe(next);
    }

    async function load(url, next = null) {
        observer.disconnect();
        pending?.abort();
        const controller = pending = new AbortController();
        gallery.setAttribute('aria-busy', 'true');
        if (next) next.textContent = 'Loading…';
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal,
            });
            if (!response.ok || response.redirected) throw new Error();
            const html = await response.text();
            if (controller.signal.aborted) return;
            if (next) next.remove();
            else gallery.replaceChildren();
            gallery.insertAdjacentHTML('beforeend', html);
            observeNext();
        } catch {
            if (controller.signal.aborted) return;
            if (next) next.textContent = 'Retry loading bikes';
            else location.assign(url);
        } finally {
            if (pending === controller) {
                pending = null;
                gallery.removeAttribute('aria-busy');
            }
        }
    }

    function refresh() {
        clearTimeout(debounce);
        const url = new URL(filters.action);
        if (category) url.searchParams.set('category', category);
        if (search.value.trim()) url.searchParams.set('search', search.value.trim());
        history.replaceState(null, '', url);
        url.searchParams.set('seed', filters.dataset.seed);
        load(url);
    }

    filters.addEventListener('submit', event => {
        event.preventDefault();
        if (event.submitter) category = event.submitter.value;
        categories.forEach(button => button.setAttribute('aria-pressed', button.value === category));
        refresh();
    });
    search.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            refresh();
        }
    });
    search.addEventListener('input', () => {
        clearTimeout(debounce);
        debounce = setTimeout(refresh, 250);
    });
    gallery.addEventListener('click', event => {
        if (event.target.matches('.next')) {
            event.preventDefault();
            if (!pending) load(event.target.href, event.target);
        }
    });
    observeNext();
}

const thumbs = document.querySelectorAll('.thumbs a');
thumbs.forEach(thumb => thumb.addEventListener('click', event => {
    event.preventDefault();
    document.querySelector('#featured').src = thumb.href;
    thumbs.forEach(link => link.setAttribute('aria-current', link === thumb));
}));

const editor = document.querySelector('.photo-editor');
if (editor) {
    const picker = editor.querySelector('input');
    const grid = editor.querySelector('.photo-grid');
    const zone = editor.querySelector('.drop-zone');
    const error = editor.querySelector('[role=alert]');
    const submit = picker.form.querySelector('.primary');
    const photos = [...grid.children].map(image => ({ src: image.src, path: image.dataset.path }));
    const limit = 6;

    function render() {
        grid.replaceChildren();
        photos.forEach(({ src, checking, failed }, index) => {
            const tile = editor.querySelector('template').content.firstElementChild.cloneNode(true);
            const image = tile.querySelector('img');
            image.src = src;
            image.alt = `Photo ${index + 1}`;
            tile.querySelector('.checking').hidden = !checking;
            tile.querySelector('[data-action=retry]').hidden = !failed;
            const cover = tile.querySelector('[data-action=cover]');
            cover.disabled = index === 0;
            if (cover.disabled) cover.querySelector('span').textContent = 'Cover';
            tile.querySelector('[data-action=earlier]').disabled = index === 0;
            tile.querySelector('[data-action=later]').disabled = index === photos.length - 1;
            tile.querySelectorAll('button').forEach(button => {
                button.setAttribute('aria-label', `${button.title || button.textContent.trim()}, photo ${index + 1}`);
            });
            grid.append(tile);
        });
        const pending = photos.filter(photo => photo.checking).length;
        const failed = photos.some(photo => photo.failed);
        const status = pending ? ` · Checking ${pending}` : failed ? ' · Retry or remove failed photos' : '';
        editor.querySelector('[role=status]').textContent = `${photos.length} of ${limit}${status}`;
        submit.disabled = pending > 0 || failed;
        zone.hidden = photos.length === limit;
        picker.required = photos.length === 0;
    }

    async function checkPhoto(photo) {
        photo.checking = new AbortController();
        photo.failed = false;
        const data = new FormData();
        data.append('_token', picker.form.elements._token.value);
        data.append('photo', photo.file);
        try {
            const response = await fetch(editor.dataset.checkUrl, {
                method: 'POST', body: data, headers: { Accept: 'application/json' }, signal: photo.checking.signal,
            });
            if (response.ok && response.headers.get('Content-Type') === 'image/webp') {
                photo.file = new File([await response.blob()], 'bike.webp', { type: 'image/webp' });
            } else if (response.status === 422) {
                const message = Object.values((await response.json()).errors).flat()[0];
                if (!photos.includes(photo)) return;
                photos.splice(photos.indexOf(photo), 1);
                URL.revokeObjectURL(photo.src);
                error.textContent += ` ${photo.file.name} removed. ${message}`;
            } else {
                photo.failed = true;
                if ([401, 419].includes(response.status)) {
                    error.textContent = 'Your session expired. Sign in again and reload the page.';
                } else if (response.status === 429) {
                    error.textContent = 'Too many photo checks. Try again in a minute.';
                } else {
                    error.textContent = 'Couldn’t check your photo. Please retry.';
                }
            }
        } catch {
            if (photo.checking.signal.aborted) return;
            photo.failed = true;
            error.textContent = 'Couldn’t check your photo. Please retry.';
        }
        photo.checking = null;
        render();
    }

    function add(files) {
        error.textContent = '';
        for (const file of files) {
            if (photos.length === limit) {
                error.textContent = 'Only six photos fit. Remove one to add another.';
                break;
            }
            if (!picker.accept.split(',').includes(file.type) || file.size > 8 * 1024 * 1024) {
                error.textContent = `Couldn’t add ${file.name}. Choose a JPG, PNG or WebP up to 8 MB.`;
                continue;
            }
            const photo = { src: URL.createObjectURL(file), file };
            photos.push(photo);
            checkPhoto(photo);
        }
        picker.value = '';
        render();
    }

    picker.addEventListener('change', () => add(picker.files));
    zone.addEventListener('dragover', event => {
        event.preventDefault();
        zone.classList.add('dragging');
    });
    zone.addEventListener('dragleave', () => zone.classList.remove('dragging'));
    zone.addEventListener('drop', event => {
        event.preventDefault();
        zone.classList.remove('dragging');
        add(event.dataTransfer.files);
    });
    grid.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) return;
        const index = [...grid.children].indexOf(button.closest('.photo-tile'));
        const action = button.dataset.action;
        error.textContent = '';
        if (action === 'retry') {
            checkPhoto(photos[index]);
            render();
            return;
        }
        const [photo] = photos.splice(index, 1);
        const target = { earlier: index - 1, later: index + 1, cover: 0, remove: index }[action];
        if (action !== 'remove') photos.splice(target, 0, photo);
        else if (photo.file) {
            photo.checking?.abort();
            URL.revokeObjectURL(photo.src);
        }
        render();
        const tile = grid.children[target] ?? grid.lastElementChild;
        (tile?.querySelector(`[data-action=${action}]:enabled`) ?? tile?.querySelector('.photo-actions button:enabled') ?? picker).focus();
    });

    picker.form.addEventListener('submit', async event => {
        event.preventDefault();
        if (submit.disabled) return;
        const form = picker.form;
        const formData = new FormData(form);
        formData.delete('photos[]');
        for (const photo of photos) {
            formData.append('photo_order[]', photo.path ?? 'new');
            if (photo.file) formData.append('photos[]', photo.file);
        }

        const label = submit.textContent;
        form.inert = true;
        submit.textContent = 'Saving…';
        error.textContent = '';
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: formData, headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                location.assign((await response.json()).url);
                return;
            }
            if ([422, 503].includes(response.status)) {
                error.textContent = Object.values((await response.json()).errors).flat().join(' ');
            } else if ([401, 419].includes(response.status)) {
                error.textContent = 'Your session expired. Sign in again and reload the page.';
            } else {
                error.textContent = 'Couldn’t save this bike. Please try again shortly.';
            }
        } catch {
            error.textContent = 'Couldn’t confirm the save. Check your connection and your bikes before retrying.';
        } finally {
            submit.textContent = label;
            form.inert = false;
        }
        error.scrollIntoView({ block: 'nearest' });
    });
    render();
}

const copy = document.querySelector('.endpoint button');
const copyLabel = copy?.querySelector('span').textContent;
copy?.addEventListener('click', async () => {
    const value = document.querySelector('.endpoint code');
    const label = copy.querySelector('span');
    try {
        await navigator.clipboard.writeText(value.textContent);
        label.textContent = 'Copied!';
        copy.classList.add('copied');
    } catch {
        window.getSelection().selectAllChildren(value);
        label.textContent = 'Selected';
    }
    setTimeout(() => {
        label.textContent = copyLabel;
        copy.classList.remove('copied');
    }, 2000);
});

document.querySelectorAll('.token-row').forEach(form => form.addEventListener('submit', event => {
    if (!confirm('Revoke this token? Scripts using it will lose access immediately.')) event.preventDefault();
}));

document.querySelector('.delete')?.addEventListener('submit', event => {
    if (!confirm('Permanently delete this bike and its photos?')) event.preventDefault();
});
const menu = document.querySelector('.account');
if (menu) {
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') menu.open = false;
    });
}
