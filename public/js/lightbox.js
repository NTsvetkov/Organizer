/**
 * Shows full-size photos over the current page.
 * The links still open the photo itself when this script is missing.
 */
(() => {
    if (typeof HTMLDialogElement === 'undefined') {
        return;
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-lightbox]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        const caption = link.dataset.lightbox;

        const image = document.createElement('img');
        image.src = link.href;
        image.alt = caption;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close btn-close-white';
        close.setAttribute('aria-label', document.body.dataset.closeLabel);

        const dialog = document.createElement('dialog');
        dialog.className = 'lightbox';
        dialog.setAttribute('aria-label', caption);
        dialog.append(image, close);

        dialog.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => dialog.remove());
        // Escape closes only the photo, not the tray panel behind it.
        dialog.addEventListener('keydown', (keyEvent) => {
            if (keyEvent.key === 'Escape') {
                keyEvent.stopPropagation();
            }
        });

        // Inside the open panel, otherwise its focus trap pulls the focus away from the photo.
        (link.closest('.offcanvas') ?? document.body).append(dialog);
        dialog.showModal();
    });
})();
