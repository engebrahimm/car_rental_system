(() => {
    const root = document.documentElement;
    const getTheme = () => root.dataset.theme === 'dark' ? 'dark' : 'light';
    const updateButtons = () => document.querySelectorAll('[data-theme-toggle]').forEach(button => {
        const dark = getTheme() === 'dark';
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? (button.dataset.lightLabel || 'Light mode') : (button.dataset.darkLabel || 'Dark mode'));
        button.title = button.getAttribute('aria-label');
    });
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-theme-toggle]');
        if (!button) return;
        const next = getTheme() === 'dark' ? 'light' : 'dark';
        root.dataset.theme = next;
        localStorage.setItem('masarcom-theme', next);
        updateButtons();
    });
    updateButtons();
})();
