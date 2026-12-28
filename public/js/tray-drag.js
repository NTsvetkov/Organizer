/**
 * Moves drawers by dragging and resizes them by the corner while the grid is being edited.
 * A mouse drags at once. A finger holds first, so a swipe still scrolls the page.
 * Without this script, the position and size fields in the drawer form do the same.
 */
(() => {
    const HOLD_MS = 350;
    const MOVE_THRESHOLD = 6;
    const SCROLL_EDGE = 48;

    let drag = null;
    let suppressClick = false;

    const areaOf = (tray) => ({
        row: Number(tray.dataset.row),
        column: Number(tray.dataset.column),
        rowSpan: Number(tray.dataset.rowSpan),
        columnSpan: Number(tray.dataset.columnSpan),
    });
    const place = (element, area) => {
        element.style.gridRow = `${area.row + 1} / span ${area.rowSpan}`;
        element.style.gridColumn = `${area.column + 1} / span ${area.columnSpan}`;
    };
    const overlap = (a, b) => a.row < b.row + b.rowSpan && b.row < a.row + a.rowSpan
        && a.column < b.column + b.columnSpan && b.column < a.column + a.columnSpan;
    const same = (a, b) => Object.keys(a).every((key) => a[key] === b[key]);
    const clamp = (value, min, max) => Math.max(min, Math.min(value, max));

    // The row and column headers fill their tracks, so they tell where each cell is.
    const nearest = (headers, position, start, end) => {
        let best = 0;
        let bestDistance = Infinity;
        headers.forEach((header, index) => {
            const box = header.getBoundingClientRect();
            const distance = Math.max(box[start] - position, position - box[end], 0);
            if (distance < bestDistance) {
                best = index;
                bestDistance = distance;
            }
        });
        return best + 1;
    };
    const cellAt = (grid, x, y) => ({
        row: nearest(grid.querySelectorAll('.grid-axis-row'), y, 'top', 'bottom'),
        column: nearest(grid.querySelectorAll('.grid-axis-column'), x, 'left', 'right'),
    });

    // The same rules as TrayMover on the server, which has the last word.
    const statusOf = (target) => {
        const others = [...drag.grid.querySelectorAll('[data-tray]')].filter((tray) => tray !== drag.tray).map(areaOf);
        const covered = others.filter((area) => overlap(area, target));
        if (covered.length === 0) {
            return 'free';
        }
        if (drag.resizing || covered.length > 1) {
            return 'blocked';
        }
        const freed = {...covered[0], row: drag.origin.row, column: drag.origin.column};
        const fits = freed.row + freed.rowSpan - 1 <= drag.rows
            && freed.column + freed.columnSpan - 1 <= drag.columns
            && !overlap(freed, target)
            && !others.some((area) => area !== covered[0] && overlap(freed, area));
        return fits ? 'swap' : 'blocked';
    };

    const start = () => {
        const {grid, tray} = drag;
        clearTimeout(drag.timer);
        drag.active = true;
        drag.rows = grid.querySelectorAll('.grid-axis-row').length;
        drag.columns = grid.querySelectorAll('.grid-axis-column').length;
        drag.grabbed = cellAt(grid, drag.startX, drag.startY);
        drag.startScroll = {left: grid.scrollLeft, top: window.scrollY};
        drag.preview = document.createElement('div');
        drag.preview.className = 'tray-drop';
        grid.append(drag.preview);
        grid.classList.add('is-dragging');
        tray.classList.add(drag.resizing ? 'is-resizing' : 'is-dragged');
        try {
            tray.setPointerCapture(drag.pointerId);
        } catch {
            // The pointer was released in the meantime, and the drag ends with that event.
        }
        drag.frame = requestAnimationFrame(autoScroll);
        update();
    };

    const update = () => {
        const {grid, tray, origin} = drag;
        const cell = cellAt(grid, drag.x, drag.y);
        if (drag.resizing) {
            drag.target = {
                ...origin,
                rowSpan: Math.max(1, cell.row - origin.row + 1),
                columnSpan: Math.max(1, cell.column - origin.column + 1),
            };
        } else {
            drag.target = {
                ...origin,
                row: clamp(origin.row + cell.row - drag.grabbed.row, 1, drag.rows - origin.rowSpan + 1),
                column: clamp(origin.column + cell.column - drag.grabbed.column, 1, drag.columns - origin.columnSpan + 1),
            };
            const left = drag.x - drag.startX + grid.scrollLeft - drag.startScroll.left;
            const top = drag.y - drag.startY + window.scrollY - drag.startScroll.top;
            tray.style.transform = `translate(${left}px, ${top}px)`;
        }
        drag.status = statusOf(drag.target);
        drag.preview.dataset.status = drag.status;
        place(drag.preview, drag.target);
    };

    const autoScroll = () => {
        if (!drag?.active) {
            return;
        }
        const box = drag.grid.getBoundingClientRect();
        const step = (position, from, to) => (position < from + SCROLL_EDGE ? -8 : position > to - SCROLL_EDGE ? 8 : 0);
        const x = step(drag.x, Math.max(box.left, 0), Math.min(box.right, window.innerWidth));
        const y = step(drag.y, 0, window.innerHeight);
        const before = [drag.grid.scrollLeft, window.scrollY];
        // Only as far as the grid goes, not to the end of the page.
        if (x) {
            drag.grid.scrollLeft += x;
        }
        if ((y < 0 && box.top < SCROLL_EDGE) || (y > 0 && box.bottom > window.innerHeight - SCROLL_EDGE)) {
            window.scrollBy(0, y);
        }
        if (before[0] !== drag.grid.scrollLeft || before[1] !== window.scrollY) {
            update();
        }
        drag.frame = requestAnimationFrame(autoScroll);
    };

    const finish = (save) => {
        const {active, tray, origin, target, status, preview, grid, frame, timer} = drag;
        clearTimeout(timer);
        cancelAnimationFrame(frame);
        drag = null;
        if (!active) {
            return;
        }

        preview.remove();
        grid.classList.remove('is-dragging');
        tray.classList.remove('is-dragged', 'is-resizing');
        tray.style.transform = '';
        // The browser sends a click right after the pointer is released. It must not open the drawer.
        suppressClick = true;
        setTimeout(() => { suppressClick = false; }, 0);

        if (save && status !== 'blocked' && !same(origin, target)) {
            send(grid, tray, origin, target, status);
        }
    };

    const send = async (grid, tray, origin, target, status) => {
        if (status === 'free') {
            place(tray, target);
        }
        grid.classList.add('is-saving');
        try {
            const response = await fetch(tray.dataset.moveUrl, {
                method: 'POST',
                body: new URLSearchParams({...target, _token: grid.dataset.moveToken}),
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            document.dispatchEvent(new CustomEvent('tray-grid:refresh', {detail: page}));
        } catch {
            place(tray, origin);
            grid.classList.remove('is-saving');
            const region = grid.closest('[data-grid-region]');
            region.querySelector('[data-move-error]')?.remove();
            const message = document.createElement('div');
            message.className = 'alert alert-danger';
            message.dataset.moveError = '';
            message.setAttribute('role', 'alert');
            message.textContent = grid.dataset.moveFailed;
            region.prepend(message);
        }
    };

    document.addEventListener('pointerdown', (event) => {
        const tray = event.target.closest('.organizer-grid.is-editing:not(.is-saving) [data-tray]');
        if (drag || !tray || event.button !== 0 || !event.isPrimary || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }
        drag = {
            tray,
            grid: tray.closest('.organizer-grid'),
            origin: areaOf(tray),
            resizing: Boolean(event.target.closest('[data-tray-resize]')),
            pointerId: event.pointerId,
            holds: event.pointerType === 'touch',
            startX: event.clientX,
            startY: event.clientY,
            x: event.clientX,
            y: event.clientY,
        };
        if (drag.holds) {
            drag.timer = setTimeout(() => {
                navigator.vibrate?.(15);
                start();
            }, drag.resizing ? 0 : HOLD_MS);
        }
    });

    document.addEventListener('pointermove', (event) => {
        if (!drag || event.pointerId !== drag.pointerId) {
            return;
        }
        drag.x = event.clientX;
        drag.y = event.clientY;
        if (drag.active) {
            update();
        } else if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > MOVE_THRESHOLD) {
            if (drag.holds) {
                finish(false);
            } else {
                start();
            }
        }
    });

    document.addEventListener('pointerup', (event) => {
        if (drag && event.pointerId === drag.pointerId) {
            finish(true);
        }
    });
    document.addEventListener('pointercancel', (event) => {
        if (drag && event.pointerId === drag.pointerId) {
            finish(false);
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drag?.active) {
            finish(false);
        }
    });

    // Once a drawer is picked up, the finger moves it instead of the page.
    document.addEventListener('touchmove', (event) => {
        if (drag?.active && event.cancelable) {
            event.preventDefault();
        }
    }, {passive: false});
    document.addEventListener('contextmenu', (event) => {
        if (drag?.holds) {
            event.preventDefault();
        }
    });
    document.addEventListener('dragstart', (event) => {
        if (event.target.closest?.('[data-tray]')) {
            event.preventDefault();
        }
    });
    document.addEventListener('click', (event) => {
        if (suppressClick) {
            suppressClick = false;
            event.preventDefault();
            event.stopPropagation();
        }
    }, true);
})();
