export function initCatalogStructurePage() {
    const root = document.querySelector('[data-catalog-structure-page]');
    if (!root || root.dataset.canReorderClasses !== '1') {
        return;
    }

    const reorderUrl = root.getAttribute('data-reorder-url') || '';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const list = root.querySelector('[data-class-sort-list]');
    const feedback = root.querySelector('[data-reorder-feedback]');

    if (!reorderUrl || !csrfToken || !list) {
        return;
    }

    let draggedItem = null;
    let previousOrder = [];

    const getItems = () => Array.from(list.querySelectorAll('[data-class-sort-item]'));

    const getOrderedIds = () => getItems()
        .map((item) => Number(item.getAttribute('data-class-id')))
        .filter((value) => Number.isInteger(value) && value > 0);

    const setFeedback = (message, type) => {
        if (!feedback) {
            return;
        }

        feedback.textContent = message;
        feedback.classList.remove('hidden', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-red-200', 'bg-red-50', 'text-red-800');

        if (type === 'error') {
            feedback.classList.add('border-red-200', 'bg-red-50', 'text-red-800');
            return;
        }

        feedback.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
    };

    const clearFeedback = () => {
        if (!feedback) {
            return;
        }

        feedback.textContent = '';
        feedback.classList.add('hidden');
    };

    const restoreOrder = (orderedIds) => {
        const itemsById = new Map(getItems().map((item) => [Number(item.getAttribute('data-class-id')), item]));

        orderedIds.forEach((id) => {
            const item = itemsById.get(id);
            if (item) {
                list.appendChild(item);
            }
        });
    };

    const persistOrder = async () => {
        try {
            const response = await fetch(reorderUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: JSON.stringify({ ordered_ids: getOrderedIds() }),
            });

            if (!response.ok) {
                throw new Error('Falha ao salvar a nova ordem.');
            }

            setFeedback('Ordem dos botoes atualizada.', 'success');
            previousOrder = getOrderedIds();
        } catch (error) {
            restoreOrder(previousOrder);
            setFeedback(error instanceof Error ? error.message : 'Falha ao salvar a nova ordem.', 'error');
        }
    };

    list.addEventListener('dragstart', (event) => {
        const item = event.target.closest('[data-class-sort-item]');
        if (!item) {
            return;
        }

        draggedItem = item;
    previousOrder = getOrderedIds();
        clearFeedback();
        item.classList.add('opacity-50');

        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', item.getAttribute('data-class-id') || '');
        }
    });

    list.addEventListener('dragend', () => {
        if (draggedItem) {
            draggedItem.classList.remove('opacity-50');
        }

        draggedItem = null;
    });

    list.addEventListener('dragover', (event) => {
        event.preventDefault();

        if (!draggedItem) {
            return;
        }

        const targetItem = event.target.closest('[data-class-sort-item]');
        if (!targetItem || targetItem === draggedItem) {
            return;
        }

        const rect = targetItem.getBoundingClientRect();
        const shouldInsertAfter = event.clientY > rect.top + rect.height / 2;

        if (shouldInsertAfter) {
            targetItem.after(draggedItem);
            return;
        }

        targetItem.before(draggedItem);
    });

    list.addEventListener('drop', async (event) => {
        event.preventDefault();

        if (!draggedItem) {
            return;
        }

        await persistOrder();
    });
}