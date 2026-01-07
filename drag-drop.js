// Drag and Drop para reordenar items
let draggedRow = null;
let draggedIndex = null;

function configurarDragAndDrop() {
    const tbody = document.getElementById('items-tbody');
    if (!tbody) return;

    const rows = tbody.querySelectorAll('tr.draggable-row');

    rows.forEach((row, index) => {
        // Obtener el drag handle
        const dragHandle = row.querySelector('.drag-handle');
        if (!dragHandle) return;

        // Solo hacer la fila arrastrable cuando se hace mousedown en el handle
        dragHandle.addEventListener('mousedown', function (e) {
            row.setAttribute('draggable', 'true');
        });

        // Desactivar draggable cuando se suelta el mouse
        dragHandle.addEventListener('mouseup', function (e) {
            setTimeout(() => row.setAttribute('draggable', 'false'), 100);
        });

        // También desactivar si el mouse sale del handle
        dragHandle.addEventListener('mouseleave', function (e) {
            if (!row.classList.contains('dragging')) {
                row.setAttribute('draggable', 'false');
            }
        });

        // Dragstart - cuando empieza a arrastrar
        row.addEventListener('dragstart', function (e) {
            draggedRow = this;
            draggedIndex = parseInt(this.getAttribute('data-idx'));
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/html', this.innerHTML);
        });

        // Dragend - cuando termina de arrastrar
        row.addEventListener('dragend', function (e) {
            this.classList.remove('dragging');
            this.setAttribute('draggable', 'false');
            // Remover todas las clases de drag-over
            rows.forEach(r => r.classList.remove('drag-over'));
        });

        // Dragover - cuando pasa sobre otra fila
        row.addEventListener('dragover', function (e) {
            if (e.preventDefault) {
                e.preventDefault();
            }
            e.dataTransfer.dropEffect = 'move';

            if (this !== draggedRow) {
                this.classList.add('drag-over');
            }
            return false;
        });

        // Dragleave - cuando sale de una fila
        row.addEventListener('dragleave', function (e) {
            this.classList.remove('drag-over');
        });

        // Drop - cuando suelta en una fila
        row.addEventListener('drop', function (e) {
            if (e.stopPropagation) {
                e.stopPropagation();
            }

            if (draggedRow !== this) {
                const targetIndex = parseInt(this.getAttribute('data-idx'));

                // Reordenar el array de items
                const draggedItem = items[draggedIndex];
                items.splice(draggedIndex, 1);
                items.splice(targetIndex, 0, draggedItem);

                // Actualizar la tabla
                actualizarTabla();
            }

            this.classList.remove('drag-over');
            return false;
        });
    });
}
