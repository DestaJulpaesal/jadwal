export const initializeThemePreview = () => {
    const select = document.querySelector('[data-theme-preview]');
    const root = document.documentElement;
    const form = select?.closest('form');

    if (!(select instanceof HTMLSelectElement) || !form) {
        return;
    }

    const savedTheme = root.dataset.theme || 'light';
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)');
    const status = document.querySelector('[data-theme-preview-status]');

    const applyTheme = (theme) => {
        root.dataset.theme = theme;
        root.dataset.colorScheme = theme === 'system'
            ? (prefersDark.matches ? 'dark' : 'light')
            : theme;

        if (status) {
            status.textContent = `Pratinjau tema ${theme === 'system' ? 'sesuai perangkat' : theme === 'dark' ? 'gelap' : 'terang'}. Belum disimpan.`;
        }
    };

    select.addEventListener('change', () => applyTheme(select.value));
    form.addEventListener('reset', () => window.requestAnimationFrame(() => applyTheme(savedTheme)));
    applyTheme(select.value);
};
