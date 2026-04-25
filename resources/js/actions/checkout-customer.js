import { buildScopedSessionCacheKey, removeSessionCache, removeSessionCacheByPrefix } from '../core/session-cache';

export function initCheckoutCustomerPage() {
    const root = document.querySelector('[data-checkout-customer-page]');
    if (!root) {
        return;
    }

    const checkoutAddressCacheKey = buildScopedSessionCacheKey('checkout:address', `${window.location.origin}${window.location.pathname}`);
    const checkoutPageCacheKey = buildScopedSessionCacheKey('checkout:page', `${window.location.origin}${window.location.pathname}`);

    const clearCheckoutAddressCaches = () => {
        removeSessionCache(checkoutAddressCacheKey);
        removeSessionCache(checkoutPageCacheKey);
        removeSessionCacheByPrefix(['checkout:address:', 'checkout:page:']);
    };

    window.addEventListener('beforeunload', clearCheckoutAddressCaches);
    window.addEventListener('pagehide', clearCheckoutAddressCaches);

    const fulfillmentForm = root.querySelector('[data-fulfillment-form]');
    if (fulfillmentForm) {
        const modeInputs = fulfillmentForm.querySelectorAll('input[name="fulfillment_mode"]');
        const pickupMessage = fulfillmentForm.querySelector('[data-pickup-message]');
        const deliveryAvailableBox = fulfillmentForm.querySelector('[data-delivery-available-box]');
        const deliveryUnavailableBox = fulfillmentForm.querySelector('[data-delivery-unavailable-box]');
        const confirmExisting = fulfillmentForm.querySelector('[data-confirm-existing]');
        const addressBox = fulfillmentForm.querySelector('[data-address-box]');
        const editAddressAction = fulfillmentForm.querySelector('[data-edit-address-action]');
        const submitButton = fulfillmentForm.querySelector('[data-submit-button]');
        const summaryModeLabel = root.querySelector('[data-summary-mode-label]');
        const summaryModeValue = root.querySelector('[data-summary-mode-value]');
        const summaryTotal = root.querySelector('[data-summary-total]');
        const cartSubtotal = Number.parseFloat(fulfillmentForm.dataset.cartSubtotal || '0');
        const deliveryFee = Number.parseFloat(fulfillmentForm.dataset.deliveryFee || '0');

        const formatCurrency = (value) => `R$ ${Number(value || 0).toFixed(2).replace('.', ',')}`;

        const syncFulfillmentMode = () => {
            const selectedMode = Array.from(modeInputs).find((input) => input.checked)?.value || 'delivery';
            const isPickup = selectedMode === 'pickup';

            if (pickupMessage) {
                pickupMessage.classList.toggle('hidden', !isPickup);
            }

            if (deliveryAvailableBox) {
                deliveryAvailableBox.classList.toggle('hidden', isPickup);
            }

            if (deliveryUnavailableBox) {
                deliveryUnavailableBox.classList.toggle('hidden', isPickup);
            }

            if (confirmExisting) {
                confirmExisting.classList.toggle('hidden', isPickup);
            }

            if (addressBox) {
                addressBox.classList.toggle('hidden', isPickup);
            }

            if (editAddressAction) {
                editAddressAction.classList.toggle('hidden', isPickup);
            }

            if (summaryModeLabel) {
                summaryModeLabel.textContent = isPickup ? 'Retirada' : 'Entrega';
            }

            if (summaryModeValue) {
                summaryModeValue.textContent = isPickup ? 'Sem taxa' : formatCurrency(deliveryFee);
                summaryModeValue.classList.toggle('text-emerald-600', isPickup);
                summaryModeValue.classList.remove('text-red-600', 'text-gray-500');
            }

            if (summaryTotal) {
                summaryTotal.textContent = formatCurrency(isPickup ? cartSubtotal : cartSubtotal + deliveryFee);
            }

            if (submitButton) {
                submitButton.textContent = isPickup
                    ? 'Confirmar retirada e pagar com Pix'
                    : 'Confirmar destino e pagar com Pix';
            }
        };

        modeInputs.forEach((input) => input.addEventListener('change', syncFulfillmentMode));
        syncFulfillmentMode();
    }

    const addressForm = root.querySelector('[data-checkout-address-form]');
    if (!addressForm) {
        return;
    }

    const cepInput = addressForm.querySelector('[data-cep-input]');
    const streetInput = addressForm.querySelector('[data-address-street]');
    const neighborhoodInput = addressForm.querySelector('[data-address-neighborhood]');
    const cityInput = addressForm.querySelector('[data-address-city]');
    const stateInput = addressForm.querySelector('[data-address-state]');
    const statusElement = addressForm.querySelector('[data-cep-status]');

    if (!cepInput || !streetInput || !neighborhoodInput || !cityInput || !stateInput) {
        return;
    }

    let lastLookupToken = '';

    function setStatus(message, tone = 'neutral') {
        if (!statusElement) {
            return;
        }

        statusElement.textContent = message;
        statusElement.classList.remove('text-gray-500', 'text-red-600', 'text-emerald-600');

        if (tone === 'error') {
            statusElement.classList.add('text-red-600');
            return;
        }

        if (tone === 'success') {
            statusElement.classList.add('text-emerald-600');
            return;
        }

        statusElement.classList.add('text-gray-500');
    }

    function clearAddressFields() {
        streetInput.value = '';
        neighborhoodInput.value = '';
        cityInput.value = '';
        stateInput.value = '';
    }

    async function lookupCep() {
        const cepDigits = String(cepInput.value || '').replace(/\D+/g, '');

        if (cepDigits.length < 8) {
            clearAddressFields();
            setStatus('Digite um CEP valido para preencher o endereco automaticamente.');
            return;
        }

        if (cepDigits.length !== 8) {
            clearAddressFields();
            setStatus('CEP invalido.', 'error');
            return;
        }

        const lookupToken = cepDigits;
        lastLookupToken = lookupToken;
        setStatus('Buscando endereco pelo CEP...');

        try {
            const response = await fetch(`https://viacep.com.br/ws/${cepDigits}/json/`, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Falha ao consultar CEP.');
            }

            const payload = await response.json();

            if (lastLookupToken !== lookupToken) {
                return;
            }

            if (payload.erro) {
                clearAddressFields();
                setStatus('CEP nao encontrado.', 'error');
                return;
            }

            streetInput.value = payload.logradouro || '';
            neighborhoodInput.value = payload.bairro || '';
            cityInput.value = payload.localidade || '';
            stateInput.value = payload.uf || '';

            setStatus('Endereco preenchido automaticamente.', 'success');
        } catch (error) {
            clearAddressFields();
            setStatus('Nao foi possivel consultar o CEP agora.', 'error');
            console.error(error);
        }
    }

    cepInput.addEventListener('blur', lookupCep);
    cepInput.addEventListener('input', () => {
        const cepDigits = String(cepInput.value || '').replace(/\D+/g, '');
        if (cepDigits.length < 8) {
            setStatus('Digite um CEP valido para preencher o endereco automaticamente.');
        }
    });

    if (String(cepInput.value || '').replace(/\D+/g, '').length === 8 && !streetInput.value && !neighborhoodInput.value && !cityInput.value) {
        lookupCep();
    }
}
