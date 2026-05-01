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

            const collectSelectedItems = () => {
                const items = [];

                form.querySelectorAll('[data-combo-product]:checked, [data-combo-beverage]:checked').forEach((checkbox) => {
                    const name     = (checkbox.dataset.name || '').trim();
                    const qtyInput = form.querySelector(`[data-combo-qty="${checkbox.dataset.id}"]`);
                    const qty      = Math.max(1, qtyInput ? parseInt(qtyInput.value || '1', 10) : 1);
                    const price    = parseFloat(checkbox.dataset.price || '0');
                    const type     = checkbox.hasAttribute('data-combo-product') ? 'product' : 'beverage';

                    if (name === '') {
                        return;
                    }

                    items.push({ name, qty, price, type });
                });

                return items;
            };

            const formatItemList = (items, maxItems = 4) => {
                if (!items.length) {
                    return '';
                }

                const listed = items.slice(0, maxItems).map((item) => {
                    return item.qty > 1 ? `${item.qty}x ${item.name}` : item.name;
                });

                if (items.length > maxItems) {
                    listed.push('mais itens');
                }

                return listed.join(' + ');
            };

            const buildDescription = () => {
                const items = collectSelectedItems();

                if (!items.length) {
                    return '';
                }

                const products = items.filter((item) => item.type === 'product');
                const beverages = items.filter((item) => item.type === 'beverage');
                const totalQty = items.reduce((acc, item) => acc + item.qty, 0);

                const productText = formatItemList(products);
                const beverageText = formatItemList(beverages);

                let composition = '';

                if (productText && beverageText) {
                    composition = `${productText} + ${beverageText}`;
                } else if (productText) {
                    composition = productText;
                } else {
                    composition = beverageText;
                }

                const moodPool = [
                    'peca agora e economize no combo',
                    'aproveite hoje: combo campeao de pedidos',
                    'mais sabor pagando menos, por tempo limitado',
                    'oferta forte para fechar seu pedido agora',
                ];

                const mood = moodPool[totalQty % moodPool.length];

                if (products.length && beverages.length) {
                    return `Combo completo: ${composition}. ${mood}.`;
                }

                if (products.length) {
                    return `Combo de produtos: ${composition}. ${mood}.`;
                }

                return `Combo de bebidas: ${composition}. ${mood}.`;
            };

            const updateAll = () => {
                // Descricao auto-gerada
                const desc = buildDescription();
                if (descInput)   descInput.value       = desc;
                if (descDisplay) descDisplay.textContent = desc || 'Selecione produtos e bebidas abaixo';

                // Preco de referencia
                if (!compareField) return;
                let total = 0;
                collectSelectedItems().forEach((item) => {
                    total += item.price * item.qty;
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
