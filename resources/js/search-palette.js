const editableTarget = (target) => target instanceof Element
    && (target.matches('input, textarea, select, [contenteditable="true"]')
        || target.closest('[contenteditable="true"]'));

export function initializeSearchPalette() {
    const palette = document.querySelector('[data-search-palette]');
    if (!(palette instanceof HTMLElement)) {
        return;
    }

    const modal = palette.closest('[data-modal-name="global-search"]');
    const form = palette.querySelector('[data-search-form]');
    const input = palette.querySelector('[data-search-input]');
    const loading = palette.querySelector('[data-search-loading]');
    const status = palette.querySelector('[data-search-status]');
    const results = palette.querySelector('[data-search-results-container] [role="listbox"]');
    if (!(modal instanceof HTMLElement) || !(form instanceof HTMLFormElement)
        || !(input instanceof HTMLInputElement) || !(loading instanceof HTMLElement)
        || !(status instanceof HTMLElement) || !(results instanceof HTMLElement)) {
        throw new Error('Global search palette is missing required elements.');
    }

    let opener = null;
    let debounceTimer = null;
    let activeRequest = null;
    let selectedIndex = -1;
    let requestSequence = 0;

    const resultLinks = () => [...results.querySelectorAll('a[role="option"]')];

    const selectResult = (index) => {
        const links = resultLinks();
        if (!links.length) {
            selectedIndex = -1;
            return;
        }

        selectedIndex = (index + links.length) % links.length;
        links.forEach((link, linkIndex) => {
            const selected = linkIndex === selectedIndex;
            link.setAttribute('aria-selected', String(selected));
            link.classList.toggle('search-result-active', selected);
        });
        links[selectedIndex].scrollIntoView({ block: 'nearest' });
    };

    const setStatus = (message) => {
        status.textContent = message;
        status.hidden = false;
    };

    const showLoading = () => {
        loading.hidden = false;
        status.hidden = true;
        results.replaceChildren();
        selectedIndex = -1;
    };

    const makeResultLink = (result) => {
        const source = result.querySelector('a.global-search-result');
        const title = source?.querySelector('.font-bold')?.textContent?.trim();
        const description = source?.querySelector('.text-muted')?.textContent?.trim();
        if (!source || !title) {
            return null;
        }

        const url = new URL(source.href, window.location.href);
        if (url.origin !== window.location.origin) {
            return null;
        }

        const link = document.createElement('a');
        link.href = url.href;
        link.className = 'global-search-result flex min-h-16 flex-col justify-center gap-1 px-4 py-3';
        link.setAttribute('role', 'option');
        link.setAttribute('aria-selected', 'false');

        const titleElement = document.createElement('span');
        titleElement.className = 'break-words font-bold';
        titleElement.textContent = title;
        link.append(titleElement);
        if (description) {
            const descriptionElement = document.createElement('span');
            descriptionElement.className = 'break-words text-sm text-muted';
            descriptionElement.textContent = description;
            link.append(descriptionElement);
        }

        return link;
    };

    const search = async (query) => {
        activeRequest?.abort();
        activeRequest = null;
        const sequence = ++requestSequence;
        if (!query) {
            loading.hidden = true;
            results.replaceChildren();
            setStatus('Ketik minimal satu karakter untuk mencari.');
            return;
        }

        activeRequest = new AbortController();
        showLoading();
        try {
            const url = new URL(palette.dataset.searchUrl, window.location.href);
            url.searchParams.set('q', query);
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                signal: activeRequest.signal,
            });
            if (!response.ok || response.redirected) {
                throw new Error(`Pencarian gagal (${response.status}).`);
            }

            const documentText = await response.text();
            const parsed = new DOMParser().parseFromString(documentText, 'text/html');
            const links = [...parsed.querySelectorAll('.global-search-result')]
                .map((result) => makeResultLink(result.closest('li') ?? result))
                .filter((link) => link instanceof HTMLAnchorElement);
            if (sequence !== requestSequence) {
                return;
            }

            loading.hidden = true;
            results.replaceChildren(...links);
            selectedIndex = -1;
            setStatus(links.length
                ? `${links.length} hasil ditemukan. Gunakan panah atas dan bawah untuk memilih.`
                : 'Belum ada hasil yang cocok.');
        } catch (error) {
            if (error.name === 'AbortError' || sequence !== requestSequence) {
                return;
            }

            console.error('Quick search request failed.', error);
            loading.hidden = true;
            results.replaceChildren();
            setStatus('Pencarian gagal dimuat. Periksa koneksi lalu coba lagi.');
        }
    };

    const openPalette = (trigger) => {
        opener = trigger instanceof HTMLElement ? trigger : null;
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'global-search' }));
    };

    const closePalette = () => {
        if (modal.style.display !== 'none') {
            return;
        }

        window.clearTimeout(debounceTimer);
        activeRequest?.abort();
        activeRequest = null;
        input.value = '';
        results.replaceChildren();
        setStatus('Ketik minimal satu karakter untuk mencari.');
        const returnTarget = opener;
        opener = null;
        if (returnTarget?.isConnected) {
            window.setTimeout(() => returnTarget.focus({ preventScroll: true }), 0);
        }
    };

    document.querySelectorAll('[data-search-open]').forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            openPalette(trigger);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (editableTarget(event.target)) {
            return;
        }

        const key = event.key.toLowerCase();
        if ((event.ctrlKey || event.metaKey) && key === 'k') {
            event.preventDefault();
            openPalette(document.activeElement);
        } else if (event.key === '/' && !event.altKey && !event.ctrlKey && !event.metaKey) {
            event.preventDefault();
            openPalette(document.activeElement);
        }
    });

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => search(input.value.trim()), 250);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            selectResult(selectedIndex + 1);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            selectResult(selectedIndex < 0 ? resultLinks().length - 1 : selectedIndex - 1);
        } else if (event.key === 'Enter' && selectedIndex >= 0) {
            event.preventDefault();
            resultLinks()[selectedIndex]?.click();
        }
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        const query = input.value.trim();
        if (!query) {
            input.focus();
            return;
        }

        const url = new URL(form.action, window.location.href);
        url.searchParams.set('q', query);
        window.location.assign(url);
    });

    const closeObserver = new MutationObserver(closePalette);
    closeObserver.observe(modal, { attributes: true, attributeFilter: ['style'] });
}
