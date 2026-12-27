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

const preview = document.querySelector('.preview');
const originals = [...(preview?.children ?? [])];
document.querySelector('input[multiple]')?.addEventListener('change', ({ target }) => {
    target.setCustomValidity(target.files.length > 6 ? 'Choose up to six photos.' : '');
    target.reportValidity();
    const images = [...target.files].slice(0, 6).map(file => {
        const image = new Image();
        image.onload = () => URL.revokeObjectURL(image.src);
        image.src = URL.createObjectURL(file);
        return image;
    });
    preview.replaceChildren(...(images.length ? images : originals));
});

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
