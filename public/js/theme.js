/**
 * Light or dark theme: follows the device unless this browser was told otherwise.
 */
(() => {
    const KEY = 'theme';
    const deviceIsDark = window.matchMedia('(prefers-color-scheme: dark)');

    // Storage can be blocked, and then the choice lasts until the next page.
    let choice = 'auto';
    try {
        choice = localStorage.getItem(KEY) ?? 'auto';
    } catch {}

    const apply = () => {
        const dark = choice === 'dark' || (choice !== 'light' && deviceIsDark.matches);
        document.documentElement.dataset.bsTheme = dark ? 'dark' : 'light';
    };
    apply();
    deviceIsDark.addEventListener('change', apply);

    document.addEventListener('DOMContentLoaded', () => {
        const select = document.querySelector('[data-theme-select]');
        if (!select) {
            return;
        }
        const show = () => { select.value = ['light', 'dark'].includes(choice) ? choice : 'auto'; };
        show();
        select.hidden = false;
        select.addEventListener('change', () => {
            choice = select.value;
            try {
                localStorage.setItem(KEY, choice);
            } catch {}
            apply();
        });
        // Another open tab changed it.
        window.addEventListener('storage', (event) => {
            if (event.key === KEY) {
                choice = event.newValue ?? 'auto';
                show();
                apply();
            }
        });
    });
})();
