/**
 * Remembers the chosen language in a cookie, which LanguageListener reads on the server.
 */
(() => {
    const select = document.querySelector('[data-language-select]');
    if (!select) {
        return;
    }

    select.hidden = false;
    select.addEventListener('change', () => {
        document.cookie = `language=${select.value}; path=/; max-age=31536000; samesite=lax`;
        // Not reload(), which would offer to send a submitted form again.
        window.location.assign(window.location.href.split('#')[0]);
    });
})();
