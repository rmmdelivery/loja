import { toMoneyBRL } from '../core/money';

export function initCartPage() {
    const root = document.querySelector('[data-cart-page]');
    if (!root) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const updateUrlTemplate = root.getAttribute('data-update-url-template') || '';
    const totalElements = Array.from(root.querySelectorAll('[data-cart-total]'));
    const metaElements = Array.from(root.querySelectorAll('[data-cart-meta]'));
    const mobileTotalElements = Array.from(root.querySelectorAll('[data-mobile-cart-total]'));
    const checkoutButtons = Array.from(root.querySelectorAll('[data-cart-checkout-button], [data-mobile-cart-checkout-button]'));
    const summaryPanel = root.querySelector('[data-summary-panel]');

    function readCount() {
        return Array.from(root.querySelectorAll('.qty-input')).reduce((sum, input) => {
            return sum + Math.max(0, Number(input.value || 0));
        }, 0);
    }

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

        totalElements.forEach((element) => {
            element.textContent = toMoneyBRL(sum);
        });

        const count = readCount();

        metaElements.forEach((element) => {
            element.textContent = `${count} ${count === 1 ? 'item' : 'itens'}`;
        });

        mobileTotalElements.forEach((element) => {
            element.textContent = toMoneyBRL(sum);
        });

        checkoutButtons.forEach((button) => {
            if (button.hasAttribute('data-mobile-cart-checkout-button')) {
                button.textContent = 'Finalizar pedido';
                return;
            }

            button.textContent = `Finalizar • ${toMoneyBRL(sum)}`;
        });
    }

    function pulseRow(row) {
        row.classList.add('scale-[1.01]', 'shadow-md', 'shadow-orange-100', 'border-orange-200');

        window.setTimeout(() => {
            row.classList.remove('scale-[1.01]', 'shadow-md', 'shadow-orange-100', 'border-orange-200');
        }, 180);
    }

    function syncSummaryShadow() {
        if (!summaryPanel) {
            return;
        }

        summaryPanel.classList.toggle('shadow-xl', window.scrollY > 12);
        summaryPanel.classList.toggle('shadow-sm', window.scrollY <= 12);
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
        pulseRow(row);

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

    });

    recalcSubtotal();
    syncSummaryShadow();
    window.addEventListener('scroll', syncSummaryShadow, { passive: true });
}
