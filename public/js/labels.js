/**
 * Counts the chosen labels and selects all drawers of an organizer at once.
 */
(() => {
    const form = document.querySelector('[data-label-form]');
    if (!form) {
        return;
    }

    const texts = form.dataset;
    const count = form.querySelector('[data-label-count]');
    const sheet = form.querySelector('[name="sheet"]');
    const skip = form.querySelector('[name="skip"]');
    const groups = [...form.querySelectorAll('[data-label-group]')].flatMap((group) => {
        const button = group.querySelector('[data-label-all]');
        return button ? [{button, boxes: [...group.querySelectorAll('[name="trays[]"]')]}] : [];
    });

    const update = () => {
        const perPage = Number(sheet.selectedOptions[0].dataset.perPage);
        skip.max = perPage - 1;
        const labels = form.querySelectorAll('input[type="checkbox"]:checked').length;
        const pages = Math.ceil((labels + Math.min(Number(skip.value), perPage - 1)) / perPage);
        count.textContent = labels === 0
            ? texts.textNone
            : [
                labels === 1 ? texts.textLabel : texts.textLabels.replace('#', labels),
                pages === 1 ? texts.textSheet : texts.textSheets.replace('#', pages),
            ].join(', ');
        groups.forEach(({button, boxes}) => {
            button.textContent = boxes.every((box) => box.checked) ? texts.textClear : texts.textSelect;
        });
    };

    groups.forEach(({button, boxes}) => {
        button.hidden = false;
        button.addEventListener('click', () => {
            const checked = !boxes.every((box) => box.checked);
            boxes.forEach((box) => { box.checked = checked; });
            update();
        });
    });
    form.addEventListener('input', update);
    // The browser restores the choices after the back button only once the page is shown.
    window.addEventListener('pageshow', update);
    update();
})();
