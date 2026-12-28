/**
 * Shows the new photo of any upload field before it is saved, in place of the current one.
 * Also lets a phone take that photo, and makes it smaller so it uploads quickly. Chosen files are sent as they are.
 */
(() => {
    const LONGEST_SIDE = 2000;

    const shrink = async (file) => {
        const photo = await createImageBitmap(file, {imageOrientation: 'from-image'});
        const scale = LONGEST_SIDE / Math.max(photo.width, photo.height);
        if (scale >= 1) {
            return file;
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(photo.width * scale);
        canvas.height = Math.round(photo.height * scale);
        const context = canvas.getContext('2d');
        // JPEG has no transparency, and an empty canvas would turn it black.
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(photo, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => { canvas.toBlob(resolve, 'image/jpeg', 0.85); });

        return blob ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', {type: 'image/jpeg'}) : file;
    };

    const previewOf = (input) => {
        const area = input.closest('[data-panel-content], main');
        let image = area.querySelector('[data-photo-preview]');
        if (!image) {
            image = document.createElement('img');
            image.alt = '';
            image.className = 'tray-photo mb-2';
            image.dataset.photoPreview = '';
            image.hidden = true;
            input.before(image);
        }
        // What was there before, for when the new photo is taken away again.
        image.dataset.savedSrc ??= image.getAttribute('src') ?? '';

        return image;
    };

    const showPhoto = (input) => {
        const image = previewOf(input);
        const link = image.closest('a[data-lightbox]');
        if (link) {
            link.dataset.savedHref ??= link.href;
        }
        const showSaved = () => {
            image.onerror = null;
            image.hidden = !image.dataset.savedSrc;
            image.src = image.dataset.savedSrc;
            if (link) {
                link.href = link.dataset.savedHref;
            }
        };

        if (image.src.startsWith('blob:')) {
            URL.revokeObjectURL(image.src);
        }
        if (!input.files.length) {
            showSaved();
            return;
        }

        const url = URL.createObjectURL(input.files[0]);
        // Not a photo at all: the server explains that after saving.
        image.onerror = showSaved;
        image.src = url;
        image.hidden = false;
        if (link) {
            link.href = url;
        }
    };

    // The same field opens the camera from the button, and the saved photos when it is tapped itself.
    document.addEventListener('click', (event) => {
        const input = document.getElementById(event.target.closest('[data-take-photo]')?.dataset.takePhoto);
        if (input) {
            input.setAttribute('capture', 'environment');
            input.click();
            return;
        }
        if (event.isTrusted && event.target.matches('input[type="file"]:not([data-camera-only])')) {
            event.target.removeAttribute('capture');
        }
    });

    document.addEventListener('change', async (event) => {
        const input = event.target;
        if (!input.matches('input[type="file"]')) {
            return;
        }

        showPhoto(input);
        if (!input.hasAttribute('capture') || !input.files.length) {
            return;
        }

        const buttons = input.form.querySelectorAll('button:not([type="button"])');
        buttons.forEach((button) => { button.disabled = true; });
        try {
            const files = new DataTransfer();
            files.items.add(await shrink(input.files[0]));
            input.files = files.files;
        } catch {
            // The original photo stays chosen, it only takes longer to send.
        }
        buttons.forEach((button) => { button.disabled = false; });
        input.dispatchEvent(new CustomEvent('photo:ready', {bubbles: true}));
    });
})();
