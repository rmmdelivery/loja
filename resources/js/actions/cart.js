import { toMoneyBRL } from '../core/money';

export function initCartPage() {
    const root = document.querySelector('[data-cart-page]');
    if (!root) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const updateUrlTemplate = root.getAttribute('data-update-url-template') || '';

    function recalcSubtotal() {
        let sum = 0;

        root.querySelectorAll('.cart-row').forEach((row) => {
            const price = Number(row.dataset.price || 0);
            const qty = Number(row.querySelector('.qty-input')?.value || 0);
            sum += price * qty;
        });

        const subtotal = document.getElementById('cart-subtotal');
        if (subtotal) {
            subtotal.textContent = toMoneyBRL(sum);
        }
    }

    async function updateQty(row, newQty) {
        const itemId = row.dataset.itemId;
        if (!itemId) {
            return;
        }

        const qty = Math.max(0, Number(newQty || 0));
        const input = row.querySelector('.qty-input');
        if (input) {
            input.value = String(qty);
        }

        const itemTotalEl = row.querySelector('.item-total');
        if (itemTotalEl) {
            const price = Number(row.dataset.price || 0);
            itemTotalEl.textContent = toMoneyBRL(price * qty);
        }

        recalcSubtotal();

        if (qty === 0) {
            const form = row.querySelector('.remove-form');
            if (form) {
                form.submit();
            }
            return;
        }

        if (!updateUrlTemplate || !token) {
            return;
        }

        const updateUrl = updateUrlTemplate.replace('__ID__', itemId);

        try {
            await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': token,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ qty }),
            });
        } catch (error) {
            console.error(error);
        }
    }

    document.addEventListener('click', (event) => {
        const qtyButton = event.target.closest('.qty-btn');
        if (qtyButton) {
            const row = event.target.closest('.cart-row');
            if (!row) {
                return;
            }

            const input = row.querySelector('.qty-input');
            const current = Number(input?.value || 0);
            const delta = Number(qtyButton.dataset.delta || 0);
            updateQty(row, current + delta);
            return;
        }

        const removeButton = event.target.closest('.remove-btn');
        if (!removeButton) {
            return;
        }

        if (!window.confirm('Remover este produto?')) {
            event.preventDefault();
        }
    });
}
