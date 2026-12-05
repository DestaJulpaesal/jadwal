/**
 * Pratinjau ikon di form kebiasaan: ikon di judul halaman berubah saat judul diketik atau ikon dipilih.
 * Aturan kata kunci berasal dari server (App\Support\ItemIcon::rules) sehingga hasilnya sama persis.
 */
function compile(rules) {
    const escape = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

    return Object.entries(rules).map(([icon, keywords]) => [
        icon,
        new RegExp(keywords.map((keyword) => (keyword.length <= 3
            ? `(?<![a-z0-9])${escape(keyword)}(?![a-z0-9])`
            : `(?<![a-z0-9])[a-z]{0,4}${escape(keyword)}`)).join('|')),
    ]);
}

function match(patterns, text, fallback) {
    const normalized = text.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    if (!normalized) {
        return fallback;
    }

    return patterns.find(([, pattern]) => pattern.test(normalized))?.[0] ?? fallback;
}

function setIcon(svg, name) {
    svg?.querySelector('use')?.setAttribute('href', `#${name}`);
}

export function initializeIconPreview() {
    const holder = document.querySelector('[data-icon-rules]');
    const form = document.querySelector('form[data-icon-preview-form]');
    const title = form?.querySelector('input[name="title"]');
    const preview = document.querySelector('[data-icon-preview]');
    if (!holder || !form || !title || !preview) {
        return;
    }

    let patterns;
    try {
        patterns = compile(JSON.parse(holder.getAttribute('data-icon-rules') ?? '{}'));
    } catch {
        return;
    }

    const autoTile = form.querySelector('[data-icon-auto]');
    const update = () => {
        const auto = match(patterns, title.value, 'hb');
        setIcon(autoTile, auto);
        const chosen = form.querySelector('input[name="icon"]:checked')?.value;
        setIcon(preview, chosen || auto);
    };

    title.addEventListener('input', update);
    form.addEventListener('change', (event) => {
        if (event.target instanceof HTMLInputElement && event.target.name === 'icon') {
            update();
        }
    });
    update();
}
