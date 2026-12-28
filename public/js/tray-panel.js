/**
 * Opens tray pages in a side panel, so the grid stays in view.
 * Every link and form also works as a normal page when this script is missing.
 */
(() => {
    const panel = document.getElementById('tray-panel');
    if (!panel || !window.bootstrap) {
        return;
    }

    const body = panel.querySelector('[data-panel-body]');
    const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(panel);
    const narrowScreen = window.matchMedia('(max-width: 767.98px)');
    const place = () => {
        panel.classList.toggle('offcanvas-bottom', narrowScreen.matches);
        panel.classList.toggle('offcanvas-end', !narrowScreen.matches);
    };
    place();
    narrowScreen.addEventListener('change', place);

    const parse = async (response) => new DOMParser().parseFromString(await response.text(), 'text/html');

    // Returns false when the page has no panel content, e.g. the login page after the session ended.
    const show = (page) => {
        const content = page.querySelector('[data-panel-content]');
        if (!content) {
            return false;
        }
        body.replaceChildren(document.importNode(content, true));
        body.scrollTop = 0;
        offcanvas.show();
        focusField();
        return true;
    };

    // A phone would raise the keyboard over the photo and the buttons, so only focus with a mouse.
    const focusField = () => {
        if (window.matchMedia('(pointer: fine)').matches) {
            body.querySelector('textarea')?.focus();
        }
    };
    panel.addEventListener('shown.bs.offcanvas', focusField);

    const replaceGrid = (page) => {
        const fresh = page.querySelectorAll('[data-grid-region]');
        const current = document.querySelectorAll('[data-grid-region]');
        if (fresh.length !== current.length) {
            window.location.reload();
            return;
        }
        current.forEach((region, index) => {
            const scrollLeft = region.querySelector('.organizer-grid')?.scrollLeft ?? 0;
            region.replaceChildren(...document.importNode(fresh[index], true).childNodes);
            const grid = region.querySelector('.organizer-grid');
            if (grid) {
                grid.scrollLeft = scrollLeft;
            }
        });
    };

    // Sent by tray-drag.js with the page that came back after a move.
    document.addEventListener('tray-grid:refresh', (event) => replaceGrid(event.detail));

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-panel-link]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        try {
            const response = await fetch(link.href);
            if (!response.ok || !show(await parse(response))) {
                window.location.assign(link.href);
            }
        } catch {
            window.location.assign(link.href);
        }
    });

    panel.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-panel-form]');
        if (!form || event.defaultPrevented) {
            return;
        }

        event.preventDefault();
        const data = new FormData(form);
        if (event.submitter?.name) {
            data.append(event.submitter.name, event.submitter.value);
        }
        const buttons = form.querySelectorAll('button');
        buttons.forEach((button) => { button.disabled = true; });
        form.querySelector('[data-panel-error]')?.remove();

        try {
            const response = await fetch(form.action, {method: 'POST', body: data});
            if (!response.ok && response.status !== 422) {
                throw new Error(`HTTP ${response.status}`);
            }

            const page = await parse(response);
            const saved = response.redirected;
            const shown = show(page);
            if (!shown && !page.querySelector('[data-grid-region]')) {
                window.location.reload();
                return;
            }
            if (!shown) {
                offcanvas.hide();
            }
            if (saved) {
                const gridIsHere = !shown && new URL(response.url).pathname === window.location.pathname;
                replaceGrid(gridIsHere ? page : await parse(await fetch(window.location.href)));
            }
        } catch {
            buttons.forEach((button) => { button.disabled = false; });
            const message = document.createElement('div');
            message.className = 'alert alert-danger';
            message.dataset.panelError = '';
            message.setAttribute('role', 'alert');
            message.textContent = panel.dataset.saveFailed;
            form.prepend(message);
        }
    });
})();
