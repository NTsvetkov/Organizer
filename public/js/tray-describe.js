/**
 * Keeps the hands free: after a photo comes the text, or the next drawer when only photos are needed.
 */
(() => {
    const form = document.querySelector('[data-describe-form]');
    if (!form) {
        return;
    }

    const input = form.querySelector('input[type="file"]');
    const button = form.querySelector('button');

    input.addEventListener('change', () => {
        if (input.files.length) {
            form.querySelector('textarea')?.focus();
        }
    });
    input.addEventListener('photo:ready', () => {
        if ('photosOnly' in form.dataset) {
            form.requestSubmit(button);
        }
    });

    form.addEventListener('submit', () => {
        button.disabled = true;
        button.textContent = form.dataset.saving;
    });
    // The Back button can bring this page as it was left.
    const label = button.textContent;
    window.addEventListener('pageshow', () => {
        button.disabled = false;
        button.textContent = label;
    });
})();
