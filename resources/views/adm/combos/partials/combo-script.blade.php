<script>
document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('[data-combo-form]').forEach((form) => {

        const compareField = form.querySelector('[data-combo-compare-price]');
        const descInput    = form.querySelector('[data-combo-description-input]');
        const descDisplay  = form.querySelector('[data-combo-description-display]');

        // ================================
        // FORMATAR MOEDA
        // ================================
        const formatCurrency = (value) => Number(value || 0).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        // ================================
        // NORMALIZAR NOME
        // ================================
        const normalizeName = (name) => {
            let clean = name
                .replace(/\s+/g, ' ')
                .replace(/coca[\s-]?cola/gi, 'Coca-Cola')
                .trim();

            // Remove duplicações simples (ex: "Coca-Cola Coca-Cola")
            clean = clean.replace(/\b(\w+)(\s+\1\b)+/gi, '$1');

            return clean;
        };

        // ================================
        // CAPITALIZAR TEXTO
        // ================================
        const capitalize = (text) => {
            return text
                .toLowerCase()
                .replace(/\b\w/g, (l) => l.toUpperCase());
        };

        // ================================
        // COLETAR ITENS SELECIONADOS
        // ================================
        const collectSelectedItems = () => {
            const items = [];

            form.querySelectorAll('[data-combo-product]:checked, [data-combo-beverage]:checked')
                .forEach((checkbox) => {

                    const name     = (checkbox.dataset.name || '').trim();
                    const qtyInput = form.querySelector(`[data-combo-qty="${checkbox.dataset.id}"]`);
                    const qty      = Math.max(1, qtyInput ? parseInt(qtyInput.value || '1', 10) : 1);
                    const price    = parseFloat(checkbox.dataset.price || '0');
                    const type     = checkbox.hasAttribute('data-combo-product') ? 'product' : 'beverage';

                    if (!name) return;

                    items.push({ name, qty, price, type });
                });

            return items;
        };

        // ================================
        // FORMATAR LISTA (LIMITADA)
        // ================================
        const formatList = (list, limit = 3) => {
            if (!list.length) return '';

            const sliced = list.slice(0, limit);

            let text = sliced.map((item) => {
                const name = capitalize(normalizeName(item.name));
                return item.qty > 1 ? `${item.qty}x ${name}` : name;
            }).join(', ');

            if (list.length > limit) {
                text += ', mais itens';
            }

            return text;
        };

        // ================================
        // GERAR DESCRIÇÃO
        // ================================
        const buildDescription = () => {
            const items = collectSelectedItems();

            if (!items.length) return '';

            const products  = items.filter(i => i.type === 'product');
            const beverages = items.filter(i => i.type === 'beverage');

            const productText  = formatList(products);
            const beverageText = formatList(beverages);

            let composition = '';

            if (productText && beverageText) {
                composition = `${productText} + ${beverageText}`;
            } else if (productText) {
                composition = productText;
            } else {
                composition = beverageText;
            }

            return `Inclui: ${composition}`;
        };

        // ================================
        // ATUALIZAR TUDO
        // ================================
        const updateAll = () => {

            // DESCRIÇÃO
            const desc = buildDescription();

            if (descInput)   descInput.value = desc;
            if (descDisplay) descDisplay.textContent = desc || 'Selecione produtos e bebidas abaixo';

            // PREÇO
            if (!compareField) return;

            let total = 0;

            collectSelectedItems().forEach((item) => {
                total += item.price * item.qty;
            });

            compareField.value = total > 0 ? formatCurrency(total) : '';
        };

        // ================================
        // EVENTOS
        // ================================
        form.querySelectorAll('[data-combo-product], [data-combo-beverage]')
            .forEach((checkbox) => {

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

        // INIT
        updateAll();

    });

});
</script>
