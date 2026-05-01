<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-combo-form]').forEach((form) => {
            const compareField   = form.querySelector('[data-combo-compare-price]');
            const descInput      = form.querySelector('[data-combo-description-input]');
            const descDisplay    = form.querySelector('[data-combo-description-display]');

            const formatCurrency = (value) => Number(value || 0).toLocaleString('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });

            const buildDescription = () => {
                const parts = [];

                form.querySelectorAll('[data-combo-product]:checked, [data-combo-beverage]:checked').forEach((checkbox) => {
                    const name     = checkbox.dataset.name || '';
                    const qtyInput = form.querySelector(`[data-combo-qty="${checkbox.dataset.id}"]`);
                    const qty      = qtyInput ? parseInt(qtyInput.value || '1', 10) : 1;

                    parts.push(qty > 1 ? `${qty}x ${name}` : name);
                });

                return parts.join(' + ');
            };

            const updateAll = () => {
                // Descricao auto-gerada
                const desc = buildDescription();
                if (descInput)   descInput.value       = desc;
                if (descDisplay) descDisplay.textContent = desc || 'Selecione produtos e bebidas abaixo';

                // Preco de referencia
                if (!compareField) return;
                let total = 0;
                form.querySelectorAll('[data-combo-product]:checked, [data-combo-beverage]:checked').forEach((checkbox) => {
                    const price    = parseFloat(checkbox.dataset.price || '0');
                    const qtyInput = form.querySelector(`[data-combo-qty="${checkbox.dataset.id}"]`);
                    const qty      = qtyInput ? parseInt(qtyInput.value || '1', 10) : 1;
                    total += price * qty;
                });
                compareField.value = total > 0 ? formatCurrency(total) : '';
            };

            // Checkbox: mostrar/ocultar campo qty
            form.querySelectorAll('[data-combo-product], [data-combo-beverage]').forEach((checkbox) => {
                const qtyInput = form.querySelector(`[data-combo-qty="${checkbox.dataset.id}"]`);

                checkbox.addEventListener('change', () => {
                    if (qtyInput) {
                        qtyInput.classList.toggle('hidden', !checkbox.checked);
                        if (!checkbox.checked) qtyInput.value = '1';
                    }
                    updateAll();
                });

                if (qtyInput) {
                    qtyInput.addEventListener('input', updateAll);
                }
            });

            updateAll();
        });
    });
</script>
