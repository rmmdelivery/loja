/**
 * Alpine.js component para o Pizza Builder.
 * Registrado como window.pizzaBuilder() para uso em x-data no blade.
 *
 * Regra de preço: cada sabor contribui com (fullPrice / flavors_allowed).
 * fullPrice vem de product.pricesByFlavors[N] ?? product.basePrice.
 */
export function pizzaBuilderComponent({
    templates,
    products,
    additionals,
    progressImages = {},
    cartAddUrl,
    cartUrl = '/carrinho',
    redirectToCartOnSuccess = false,
}) {
    return {
        // ---- dados do servidor ----
        templates,
        products,
        additionals,
        progressImages,
        cartAddUrl,
        cartUrl,
        redirectToCartOnSuccess,

        // ---- estado da UI ----
        builderOpen: false,
        selectedTemplate: null,
        pizzaSlices: [],          // [{productId, productName, fullPrice, image}]
        _images: null,
        slotBeingSelected: null,
        flavorPickerOpen: false,
        additionalModalOpen: false,
        selectedAdditional: { id: 'none', name: '', price: 0 },
        isSubmitting: false,

        get filteredTemplates() {
            const sortByPriority = (a, b) => {
                const aScore = (a.slice_count === 4 ? 0 : 100) + a.id;
                const bScore = (b.slice_count === 4 ? 0 : 100) + b.id;
                return aScore - bScore;
            };

            const pickFirst = (predicate) => [...this.templates]
                .filter(predicate)
                .sort(sortByPriority)[0] ?? null;

            const mediaBase = pickFirst((template) =>
                Number(template.diameter_cm) === 25 && Number(template.flavor_count) === 2
            );

            const grandeBase = pickFirst((template) =>
                Number(template.diameter_cm) === 30 && Number(template.flavor_count) === 2
            );

            const bigBase = pickFirst((template) =>
                Number(template.diameter_cm) === 40 && [2, 3].includes(Number(template.flavor_count))
            );

            return [
                mediaBase ? {
                    ...mediaBase,
                    name: 'Media',
                    slice_count: 4,
                    diameter_cm: 25,
                    flavor_count: 2,
                    _key: `media-${mediaBase.id}`,
                } : null,
                grandeBase ? {
                    ...grandeBase,
                    name: 'Grande',
                    slice_count: 4,
                    diameter_cm: 30,
                    flavor_count: 2,
                    _key: `grande-${grandeBase.id}`,
                } : null,
                bigBase ? {
                    ...bigBase,
                    name: 'Big',
                    slice_count: 4,
                    diameter_cm: 40,
                    flavor_count: 2,
                    _key: `big-2-${bigBase.id}`,
                } : null,
                bigBase ? {
                    ...bigBase,
                    name: 'Big',
                    slice_count: 4,
                    diameter_cm: 40,
                    flavor_count: 3,
                    _key: `big-3-${bigBase.id}`,
                } : null,
            ].filter(Boolean);
        },

        init() {
            this._images = {
                plate: this.progressImages?.plate || '/images/prato.png',
                half: this.progressImages?.half || '/images/meia.png',
                oneThird: this.progressImages?.oneThird || '/images/um-terco.png',
                twoThirds: this.progressImages?.twoThirds || '/images/dois-terco.png',
                full: this.progressImages?.full || '/images/inteira.png',
            };

            // Precarrega os estados para evitar atraso na primeira troca.
            Object.values(this._images).forEach((src) => {
                if (!src) return;
                const img = new Image();
                img.decoding = 'async';
                img.src = src;
            });
        },

        // ---- getters ----
        get allSlicesFilled() {
            return this.pizzaSlices.length > 0 &&
                this.pizzaSlices.every(s => s.productId !== null);
        },

        get totalPizzaPrice() {
            if (!this.selectedTemplate || this.pizzaSlices.length === 0) return 0;
            const N = this.selectedTemplate.flavor_count;
            return this.pizzaSlices.reduce((sum, s) => sum + (s.fullPrice || 0) / N, 0);
        },

        get totalFinalPrice() {
            return this.totalPizzaPrice + (this.selectedAdditional?.price || 0);
        },

        get filteredAdditionals() {
            if (!this.allSlicesFilled) return this.additionals;

            // Coleta as subclasses únicas dos sabores selecionados (ignora null)
            const subclassIds = new Set(
                this.pizzaSlices
                    .map(s => s.catalogSubclassId)
                    .filter(id => id !== null && id !== undefined)
            );

            // Se nenhum sabor tem subclasse, mostra todos os adicionais
            if (subclassIds.size === 0) return this.additionals;

            // Mostra adicionais sem subclasse (genéricos) OU que pertençam
            // a alguma das subclasses dos sabores escolhidos
            return this.additionals.filter(add =>
                add.catalog_subclass_id === null ||
                add.catalog_subclass_id === undefined ||
                subclassIds.has(add.catalog_subclass_id)
            );
        },

        get productGroups() {
            // Agrupa produtos pela subclasse, preservando a ordem que o backend enviou
            const groups = [];
            const seen = new Map(); // subclassId (ou null) → índice no array groups

            for (const product of this.products) {
                const key = product.catalog_subclass_id ?? null;
                const label = product.catalog_subclass_name ?? 'Outros';

                if (!seen.has(key)) {
                    seen.set(key, groups.length);
                    groups.push({ subclassId: key, label, items: [] });
                }

                groups[seen.get(key)].items.push(product);
            }

            return groups;
        },

        get pizzaProgressImage() {
            const images = this._images || {
                plate: '/images/prato.png',
                half: '/images/meia.png',
                oneThird: '/images/um-terco.png',
                twoThirds: '/images/dois-terco.png',
                full: '/images/inteira.png',
            };

            if (!this.selectedTemplate) return images.plate;

            const filled = this.pizzaSlices.filter((s) => s.productId).length;
            const N = this.selectedTemplate.flavor_count;

            if (N === 2) {
                if (filled === 0) return images.plate;
                if (filled === 1) return images.half;
                return images.full;
            }

            if (N === 3) {
                if (filled === 0) return images.plate;
                if (filled === 1) return images.oneThird;
                if (filled === 2) return images.twoThirds;
                return images.full;
            }

            return images.plate;
        },

        // ---- ações principais ----
        openBuilder() {
            this.builderOpen = true;
            this.selectedTemplate = null;
            this.pizzaSlices = [];
        },

        closeBuilder() {
            this.builderOpen = false;
        },

        selectTemplate(tmpl) {
            this.selectedTemplate = tmpl;
            this.pizzaSlices = Array.from({ length: tmpl.flavor_count }, () => ({
                productId: null,
                productName: '',
                fullPrice: 0,
                image: null,
                catalogSubclassId: null,
            }));

            // Forca reatividade imediata para feedback visual assim que o tamanho e escolhido.
            this.pizzaSlices = [...this.pizzaSlices];
        },

        resetTemplate() {
            this.selectedTemplate = null;
            this.pizzaSlices = [];
        },

        // ---- picker de sabor ----
        openFlavorPicker(index) {
            this.slotBeingSelected = index;
            this.flavorPickerOpen = true;
        },

        closeFlavorPicker() {
            this.slotBeingSelected = null;
            this.flavorPickerOpen = false;
        },

        selectFlavor(product) {
            if (this.slotBeingSelected === null) return;
            const N = this.selectedTemplate.flavor_count;
            const fullPrice = product.pricesByFlavors[N] ?? product.basePrice;

            // Cria novo array para garantir reatividade do Alpine
            const updated = [...this.pizzaSlices];
            updated[this.slotBeingSelected] = {
                productId: product.id,
                productName: product.name,
                fullPrice,
                image: product.image,
                catalogSubclassId: product.catalog_subclass_id ?? null,
            };
            this.pizzaSlices = updated;
            this.closeFlavorPicker();
        },

        // ---- modal adicional ----
        openAdditionalModal() {
            // Se o adicional selecionado não está mais disponível para essa
            // subclasse de pizza, reseta para "sem adicional"
            if (
                this.selectedAdditional.id !== 'none' &&
                !this.filteredAdditionals.some(a => a.id === this.selectedAdditional.id)
            ) {
                this.selectedAdditional = { id: 'none', name: '', price: 0 };
            }
            this.additionalModalOpen = true;
        },

        closeAdditionalModal() {
            this.additionalModalOpen = false;
        },

        // ---- adicionar ao carrinho ----
        async addToCart() {
            if (!this.allSlicesFilled || this.isSubmitting) return;
            this.isSubmitting = true;

            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
                const resp = await fetch(this.cartAddUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        template_id: this.selectedTemplate.id,
                        selected_flavor_count: this.selectedTemplate.flavor_count,
                        selected_product_ids: this.pizzaSlices.map(s => s.productId),
                        selected_additional_id:
                            this.selectedAdditional.id !== 'none' ? this.selectedAdditional.id : null,
                    }),
                });

                const data = await resp.json();

                if (!resp.ok) {
                    const firstValidationError = data?.errors
                        ? Object.values(data.errors)[0]?.[0]
                        : null;
                    const message = firstValidationError || data?.error || data?.message || 'Erro ao adicionar a pizza. Tente novamente.';
                    alert(message);
                    return;
                }

                if (data.ok) {
                    // Notifica o cart bar existente
                    window.dispatchEvent(new CustomEvent('cart-updated', { detail: data.cart }));

                    if (this.redirectToCartOnSuccess) {
                        window.location.assign(this.cartUrl);
                        return;
                    }

                    this.closeAdditionalModal();
                    this.closeBuilder();
                    this.resetTemplate();
                    this.selectedAdditional = { id: 'none', name: '', price: 0 };
                } else {
                    alert(data?.error || data?.message || 'Erro ao adicionar a pizza. Tente novamente.');
                }
            } catch {
                alert('Erro de rede. Verifique sua conexão e tente novamente.');
            } finally {
                this.isSubmitting = false;
            }
        },

        sliceColor(index) {
            const palette = [
                '#dc2626', '#ea580c', '#d97706',
                '#16a34a', '#2563eb', '#9333ea',
            ];
            return palette[index % palette.length];
        },

        // ---- formatação de preço ----
        formatCurrency(val) {
            return 'R$ ' + Number(val || 0).toFixed(2).replace('.', ',');
        },

        formatFlavorPrice(product) {
            if (!this.selectedTemplate) return '';
            const N = this.selectedTemplate.flavor_count;
            const full = product.pricesByFlavors[N] ?? product.basePrice;
            const frac = full / N;
            return `${this.formatCurrency(frac)} por fatia`;
        },

        formatSlicePrice(fullPrice) {
            if (!this.selectedTemplate) return '';
            const N = this.selectedTemplate.flavor_count;
            return this.formatCurrency(fullPrice / N);
        },
    };
}
