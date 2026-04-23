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
    cartAddUrl,
    cartUrl = '/carrinho',
    redirectToCartOnSuccess = false,
}) {
    return {
        // ---- dados do servidor ----
        templates,
        products,
        additionals,
        cartAddUrl,
        cartUrl,
        redirectToCartOnSuccess,

        // ---- estado da UI ----
        builderOpen: false,
        selectedTemplate: null,
        pizzaSlices: [],          // [{productId, productName, fullPrice, image}]
        revealedSlices: 0,
        activeSliceIndex: null,
        slotBeingSelected: null,
        flavorPickerOpen: false,
        additionalModalOpen: false,
        selectedAdditional: { id: 'none', name: '', price: 0 },
        isSubmitting: false,

        // ---- getters ----
        get allSlicesFilled() {
            return this.pizzaSlices.length > 0 &&
                this.pizzaSlices.every(s => s.productId !== null);
        },

        get totalPizzaPrice() {
            if (!this.selectedTemplate || this.pizzaSlices.length === 0) return 0;
            const N = this.selectedTemplate.flavors_allowed;
            return this.pizzaSlices.reduce((sum, s) => sum + (s.fullPrice || 0) / N, 0);
        },

        get totalFinalPrice() {
            return this.totalPizzaPrice + (this.selectedAdditional?.price || 0);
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
            this.pizzaSlices = Array.from({ length: tmpl.flavors_allowed }, () => ({
                productId: null,
                productName: '',
                fullPrice: 0,
                image: null,
            }));

            this.revealedSlices = 0;
            requestAnimationFrame(() => {
                this.revealedSlices = tmpl.flavors_allowed;
            });
        },

        resetTemplate() {
            this.selectedTemplate = null;
            this.pizzaSlices = [];
            this.revealedSlices = 0;
        },

        // ---- picker de sabor ----
        openFlavorPicker(index) {
            this.activeSliceIndex = index;
            this.slotBeingSelected = index;
            this.flavorPickerOpen = true;
        },

        closeFlavorPicker() {
            this.activeSliceIndex = null;
            this.slotBeingSelected = null;
            this.flavorPickerOpen = false;
        },

        selectFlavor(product) {
            if (this.slotBeingSelected === null) return;
            const N = this.selectedTemplate.flavors_allowed;
            const fullPrice = product.pricesByFlavors[N] ?? product.basePrice;

            // Cria novo array para garantir reatividade do Alpine
            const updated = [...this.pizzaSlices];
            updated[this.slotBeingSelected] = {
                productId: product.id,
                productName: product.name,
                fullPrice,
                image: product.image,
            };
            this.pizzaSlices = updated;
            this.closeFlavorPicker();
        },

        // ---- modal adicional ----
        openAdditionalModal() {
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
                        selected_product_ids: this.pizzaSlices.map(s => s.productId),
                        selected_additional_id:
                            this.selectedAdditional.id !== 'none' ? this.selectedAdditional.id : null,
                    }),
                });

                const data = await resp.json();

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
                    alert(data.error ?? 'Erro ao adicionar a pizza. Tente novamente.');
                }
            } catch {
                alert('Erro de rede. Verifique sua conexão e tente novamente.');
            } finally {
                this.isSubmitting = false;
            }
        },

        // ---- cálculo de caminho SVG de fatia (pizza pie chart) ----
        slicePath(index) {
            if (!this.selectedTemplate) return '';
            const N = this.selectedTemplate.flavors_allowed;
            const cx = 100, cy = 100, R = 84;
            const startAngle = (index / N) * 2 * Math.PI - Math.PI / 2;
            const endAngle = ((index + 1) / N) * 2 * Math.PI - Math.PI / 2;
            const x1 = cx + R * Math.cos(startAngle);
            const y1 = cy + R * Math.sin(startAngle);
            const x2 = cx + R * Math.cos(endAngle);
            const y2 = cy + R * Math.sin(endAngle);
            const largeArc = (endAngle - startAngle > Math.PI) ? 1 : 0;
            return `M ${cx} ${cy} L ${x1.toFixed(2)} ${y1.toFixed(2)} A ${R} ${R} 0 ${largeArc} 1 ${x2.toFixed(2)} ${y2.toFixed(2)} Z`;
        },

        sliceLabelPos(index) {
            if (!this.selectedTemplate) return { x: 100, y: 100 };
            const N = this.selectedTemplate.flavors_allowed;
            const midAngle = ((index + 0.5) / N) * 2 * Math.PI - Math.PI / 2;
            const r = 58;
            return {
                x: +(100 + r * Math.cos(midAngle)).toFixed(2),
                y: +(100 + r * Math.sin(midAngle)).toFixed(2),
            };
        },

        sliceLabel(name) {
            if (!name) return '';
            // Pega até 6 chars da primeira palavra para caber na fatia
            return name.split(' ')[0].substring(0, 6);
        },

        sliceColor(index) {
            const palette = [
                '#dc2626', '#ea580c', '#d97706',
                '#16a34a', '#2563eb', '#9333ea',
            ];
            return palette[index % palette.length];
        },

        sliceTextureOpacity(index) {
            const slice = this.pizzaSlices[index];

            if (!slice || !slice.productId) {
                return 0.45;
            }

            return 0.95;
        },

        sliceOverlayFill(index) {
            const slice = this.pizzaSlices[index];

            if (!slice || !slice.productId) {
                return 'rgba(255,255,255,0.08)';
            }

            return this.sliceColor(index) + '66';
        },

        sliceStroke(index) {
            if (this.activeSliceIndex === index) {
                return 'rgba(255,255,255,0.95)';
            }

            return 'rgba(255,255,255,0.40)';
        },

        sliceStrokeWidth(index) {
            return this.activeSliceIndex === index ? 2.2 : 1.5;
        },

        sliceClass(index) {
            if (this.activeSliceIndex === index) {
                return 'cursor-pointer transition-all duration-200 opacity-100';
            }

            return 'cursor-pointer transition-all duration-200 hover:brightness-125 hover:opacity-95';
        },

        sliceMidAngle(index) {
            if (!this.selectedTemplate) return -Math.PI / 2;
            const N = this.selectedTemplate.flavors_allowed;
            return ((index + 0.5) / N) * 2 * Math.PI - Math.PI / 2;
        },

        sliceStyle(index) {
            const isVisible = index < this.revealedSlices;
            const delayMs = index * 70;
            const angle = this.sliceMidAngle(index);
            const revealOffset = isVisible ? 0 : -10;
            const gapOffset = isVisible ? 4 : 0;   // gap permanente entre fatias
            const activeOffset = this.activeSliceIndex === index ? 7 : 0;
            const offset = revealOffset + gapOffset + activeOffset;
            const tx = +(Math.cos(angle) * offset).toFixed(2);
            const ty = +(Math.sin(angle) * offset).toFixed(2);

            return [
                'transform-origin: 100px 100px',
                'transition-property: transform, opacity, filter',
                'transition-duration: 260ms',
                'transition-timing-function: cubic-bezier(0.2, 0.8, 0.2, 1)',
                `transition-delay: ${delayMs}ms`,
                `transform: translate(${tx}px, ${ty}px) scale(${isVisible ? '1' : '0.9'})`,
                `opacity: ${isVisible ? '1' : '0.2'}`,
            ].join('; ');
        },

        // ---- formatação de preço ----
        formatCurrency(val) {
            return 'R$ ' + Number(val || 0).toFixed(2).replace('.', ',');
        },

        formatFlavorPrice(product) {
            if (!this.selectedTemplate) return '';
            const N = this.selectedTemplate.flavors_allowed;
            const full = product.pricesByFlavors[N] ?? product.basePrice;
            const frac = full / N;
            return `${this.formatCurrency(frac)} por fatia`;
        },

        formatSlicePrice(fullPrice) {
            if (!this.selectedTemplate) return '';
            const N = this.selectedTemplate.flavors_allowed;
            return this.formatCurrency(fullPrice / N);
        },
    };
}
