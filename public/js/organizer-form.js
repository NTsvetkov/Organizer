/**
 * Shows only the fields for the chosen kind: rows and columns, or the content of a box.
 */
(() => {
    const form = document.querySelector('[data-organizer-form]');
    const kinds = form?.querySelectorAll('input[name="organizer[container]"]');
    if (!kinds?.length) {
        return;
    }

    const update = () => {
        const kind = form.querySelector('input[name="organizer[container]"]:checked')?.value === '1' ? 'container' : 'grid';
        form.querySelectorAll('[data-only-for]').forEach((group) => {
            group.hidden = group.dataset.onlyFor !== kind;
        });
    };
    kinds.forEach((input) => input.addEventListener('change', update));
    update();
})();
