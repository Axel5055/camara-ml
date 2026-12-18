/**
 * Editor del plano de una cámara: se dibuja una sección arrastrando sobre celdas libres, se mueve arrastrándola y se
 * cambia de tamaño desde su esquina. Aquí solo se arma la vista previa; el servidor valida y guarda.
 */
const overlaps = (a, b) =>
    a.column < b.column + b.w && b.column < a.column + a.w && a.row < b.row + b.h && b.row < a.row + a.h;

const rectangleOf = (element) => ({
    column: Number(element.dataset.column),
    row: Number(element.dataset.row),
    w: Number(element.dataset.w),
    h: Number(element.dataset.h),
});

const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

document.addEventListener('alpine:init', () => {
    window.Alpine.data('planEditor', () => ({
        preview: null,
        action: null,

        cellAt(event) {
            const grid = this.$refs.grid;
            const bounds = grid.getBoundingClientRect();
            const columns = Number(grid.dataset.columns);
            const rows = Number(grid.dataset.rows);

            return {
                column: clamp(Math.floor(((event.clientX - bounds.left) / bounds.width) * columns) + 1, 1, columns),
                row: clamp(Math.floor(((event.clientY - bounds.top) / bounds.height) * rows) + 1, 1, rows),
                columns,
                rows,
            };
        },

        start(event) {
            if (event.button !== 0) {
                return;
            }

            const section = event.target.closest('[data-section]');
            const start = this.cellAt(event);
            const mode = !section ? 'draw' : event.target.closest('[data-resize]') ? 'resize' : 'move';

            this.action = { mode, section, start, original: section ? rectangleOf(section) : null, moved: false };
            this.preview = mode === 'draw' ? { column: start.column, row: start.row, w: 1, h: 1, free: true } : null;
            this.$refs.grid.setPointerCapture(event.pointerId);
        },

        move(event) {
            if (!this.action) {
                return;
            }

            const { mode, section, start, original } = this.action;
            const cell = this.cellAt(event);
            let next;

            if (mode === 'draw') {
                next = {
                    column: Math.min(start.column, cell.column),
                    row: Math.min(start.row, cell.row),
                    w: Math.abs(cell.column - start.column) + 1,
                    h: Math.abs(cell.row - start.row) + 1,
                };
            } else if (mode === 'resize') {
                next = {
                    ...original,
                    w: Math.max(1, cell.column - original.column + 1),
                    h: Math.max(1, cell.row - original.row + 1),
                };
            } else {
                next = {
                    ...original,
                    column: clamp(original.column + cell.column - start.column, 1, cell.columns - original.w + 1),
                    row: clamp(original.row + cell.row - start.row, 1, cell.rows - original.h + 1),
                };
            }

            this.action.moved ||= cell.column !== start.column || cell.row !== start.row;

            if (mode !== 'draw' && !this.action.moved) {
                return;
            }

            const others = [...this.$refs.grid.querySelectorAll('[data-section]')].filter((other) => other !== section);
            this.preview = { ...next, free: !others.some((other) => overlaps(next, rectangleOf(other))) };
        },

        end() {
            const { action, preview } = this;
            this.cancel();

            if (!action) {
                return;
            }

            if (action.mode !== 'draw' && !action.moved) {
                this.$wire.edit(Number(action.section.dataset.section));

                return;
            }

            if (!preview?.free) {
                return;
            }

            const place = [preview.column, preview.row, preview.w, preview.h];

            if (action.mode === 'draw') {
                this.$wire.drawSection(...place);
            } else {
                action.section.style.gridColumn = `${preview.column} / span ${preview.w}`;
                action.section.style.gridRow = `${preview.row} / span ${preview.h}`;
                this.$wire.placeSection(Number(action.section.dataset.section), ...place);
            }
        },

        cancel() {
            this.action = null;
            this.preview = null;
        },
    }));
});
