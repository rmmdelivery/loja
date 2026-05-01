<script>
document.addEventListener('DOMContentLoaded', () => {

    // ================================
    // CONTROLE GLOBAL DE FRASES (NÃO REPETE)
    // ================================
    const usedDescriptions = new Set();

    document.querySelectorAll('[data-combo-form]').forEach((form) => {

        const compareField = form.querySelector('[data-combo-compare-price]');
        const descInput    = form.querySelector('[data-combo-description-input]');
        const descDisplay  = form.querySelector('[data-combo-description-display]');
        const nameInput    = form.querySelector('[data-combo-name-input]');
        const nameDisplay  = form.querySelector('[data-combo-name-display]');

        let ownedPhrase = '';

        // ================================
        // CONTADORES E LIMITES
        // ================================
        const PRODUCT_MIN = 2;
        const PRODUCT_MAX = 3;
        const BEVERAGE_MAX = 2;

        const productCounter  = form.querySelector('[data-product-counter]');
        const beverageCounter = form.querySelector('[data-beverage-counter]');

        const updateLimits = () => {
            const productBoxes  = [...form.querySelectorAll('[data-combo-product]')];
            const beverageBoxes = [...form.querySelectorAll('[data-combo-beverage]')];

            const checkedProducts  = productBoxes.filter(c => c.checked).length;
            const checkedBeverages = beverageBoxes.filter(c => c.checked).length;

            // contadores
            if (productCounter) {
                const ok = checkedProducts >= PRODUCT_MIN && checkedProducts <= PRODUCT_MAX;
                productCounter.textContent = `${checkedProducts}/${PRODUCT_MAX} selecionados`;
                productCounter.className = `font-medium ${ok ? 'text-green-600' : 'text-red-500'}`;
            }
            if (beverageCounter) {
                beverageCounter.textContent = `${checkedBeverages}/${BEVERAGE_MAX} selecionadas`;
                beverageCounter.className = 'font-medium text-gray-500';
            }
        };


        const formatCurrency = (value) => Number(value || 0).toLocaleString('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        // ================================
        // NORMALIZAR TEXTO
        // ================================
        const normalize = (text) => {
            return (text || '')
                .toLowerCase()
                .replace(/\s+/g, ' ')
                .replace(/\W/g, '')
                .trim();
        };

        // ================================
        // NORMALIZAR NOME
        // ================================
        const normalizeName = (name) => {
            let clean = name
                .replace(/\s+/g, ' ')
                .replace(/coca[\s-]?cola/gi, 'Coca-Cola')
                .trim();
            clean = clean.replace(/\b([\w-]+)(\s+\1\b)+/gi, '$1');
            return clean;
        };

        // ================================
        // COLETAR ITENS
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
        // FRASES (15 FIXAS)
        // ================================
        const phrases = [
            // [0-3] social / prova social
            'Esse sai o tempo todo 🔥',
            'Favorito de quem entende',
            'Campeão absoluto aqui',
            'Ninguém pede só um',
            // [4-7] compartilhar
            'Dá pra dividir sem faltar 🍔🔥',
            'Combo completo pra todo mundo 🍟🥤',
            'Rende pra galera inteira',
            'Serve o grupo sem erro',
            // [8-10] fome / saciedade
            'Fome séria? Resolve aqui 🍔',
            'Aqui ninguém levanta com fome',
            'Satisfação na primeira mordida',
            // [11-14] urgência
            'Tá saindo muito rápido 🔥',
            'Aproveita enquanto tem',
            'Não perde esse hoje',
            'Só hoje nesse preço 🔥'
        ];

        // ================================
        // GERAR NOME DO COMBO
        // ================================
        const buildName = () => {
            const items = collectSelectedItems();
            if (!items.length) return '';

            const products  = items.filter(i => i.type === 'product');
            const beverages = items.filter(i => i.type === 'beverage');

            const shortenProduct = (name, primaryPrefix = '', compact = false) => {
                const tokens = normalizeName(name).split(' ').filter(Boolean);
                if (!tokens.length) return '';

                if (compact && primaryPrefix && tokens[0].toLowerCase() === primaryPrefix.toLowerCase() && tokens.length > 1) {
                    return tokens[1];
                }

                return tokens.slice(0, 2).join(' ');
            };

            const shortenBeverage = (name) => {
                const tokens = normalizeName(name)
                    .split(' ')
                    .filter(Boolean)
                    .filter(token => !/^\d+(?:[.,]\d+)?(?:ml|l)$/i.test(token));

                return tokens.slice(0, 2).join(' ');
            };

            const parts = [];
            const primaryProductPrefix = normalizeName(products[0]?.name || '').split(' ')[0] || '';

            if (products[0]) parts.push(shortenProduct(products[0].name));
            if (products[1]) parts.push(shortenProduct(products[1].name, primaryProductPrefix, true));
            if (beverages[0]) parts.push(shortenBeverage(beverages[0].name));

            const extras =
                Math.max(0, products.length - 2) +
                Math.max(0, beverages.length - 1);

            const extrasLabel = extras > 0 ? ` +${extras} ${extras === 1 ? 'item' : 'itens'}` : '';

            return 'Combo ' + parts.join(' + ') + extrasLabel;
        };

        // ================================
        // GERAR DESCRIÇÃO INTELIGENTE
        // ================================
        const buildDescription = () => {
            const items = collectSelectedItems();

            // libera frase anterior
            if (ownedPhrase) {
                usedDescriptions.delete(ownedPhrase);
                ownedPhrase = '';
            }

            if (!items.length) return '';

            const products  = items.filter(i => i.type === 'product');
            const beverages = items.filter(i => i.type === 'beverage');
            const totalQty  = items.reduce((acc, i) => acc + i.qty, 0);

            // ================================
            // DEFINIR FAIXA DE FRASES
            // ================================
            let indexes;

            if (totalQty >= 6 || products.length >= 3) {
                indexes = [4,5,6,7]; // compartilhar
            } else if (products.length >= 2 && beverages.length >= 1) {
                indexes = [0,1,2,3]; // social
            } else if (totalQty >= 3) {
                indexes = [8,9,10]; // fome
            } else {
                indexes = [11]; // urgência
            }

            // seed estável
            const seed = items
                .map(i => `${i.type}:${normalizeName(i.name)}:${i.qty}`)
                .join('|')
                .split('')
                .reduce((acc, c) => acc + c.charCodeAt(0), 0);

            const comboNameNorm = normalize(nameInput?.value || '');

            let chosen = phrases[indexes[seed % indexes.length]];

            // evitar repetição + colisão
            for (let i = 0; i < indexes.length; i++) {
                const candidate = phrases[indexes[(seed + i) % indexes.length]];
                const candNorm  = normalize(candidate);

                const clash =
                    comboNameNorm &&
                    (candNorm.includes(comboNameNorm) ||
                     comboNameNorm.includes(candNorm));

                if (!clash && !usedDescriptions.has(candidate)) {
                    chosen = candidate;
                    break;
                }
            }

            usedDescriptions.add(chosen);
            ownedPhrase = chosen;

            return chosen;
        };

        // ================================
        // ATUALIZAR
        // ================================
        const updateAll = () => {

            const name = buildName();
            if (nameInput)   nameInput.value = name;
            if (nameDisplay) nameDisplay.textContent = name || 'Monte o combo';

            const desc = buildDescription();
            if (descInput)   descInput.value = desc;
            if (descDisplay) descDisplay.textContent = desc || 'Selecione itens';

            if (!compareField) return;

            let total = 0;
            collectSelectedItems().forEach(i => {
                total += i.price * i.qty;
            });

            compareField.value = total ? formatCurrency(total) : '';
        };

        // ================================
        // EVENTOS
        // ================================
        form.querySelectorAll('[data-combo-product], [data-combo-beverage]')
            .forEach((checkbox) => {

                const isProduct = checkbox.hasAttribute('data-combo-product');
                const qtyInput  = form.querySelector(`[data-combo-qty="${checkbox.dataset.id}"]`);

                checkbox.addEventListener('change', () => {

                    // Reverter se ultrapassar o limite ao marcar
                    if (checkbox.checked) {
                        const total = [...form.querySelectorAll(
                            isProduct ? '[data-combo-product]:checked' : '[data-combo-beverage]:checked'
                        )].length;
                        const limit = isProduct ? PRODUCT_MAX : BEVERAGE_MAX;

                        if (total > limit) {
                            checkbox.checked = false;
                            const label = checkbox.closest('label');
                            if (label) {
                                label.classList.add('ring-2', 'ring-red-400');
                                setTimeout(() => label.classList.remove('ring-2', 'ring-red-400'), 800);
                            }
                            updateLimits();
                            return;
                        }
                    }

                    if (qtyInput) {
                        qtyInput.classList.toggle('hidden', !checkbox.checked);
                        if (!checkbox.checked) qtyInput.value = '1';
                    }
                    updateLimits();
                    updateAll();
                });

                if (qtyInput) {
                    qtyInput.addEventListener('input', updateAll);
                }
            });

        updateLimits();
        updateAll();
    });
});
</script>
