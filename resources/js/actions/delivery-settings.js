export function initDeliverySettingsPage() {
    const root = document.querySelector('[data-delivery-settings-page]');
    if (!root) {
        return;
    }

    const form = root.querySelector('[data-store-address-form]');
    if (!form) {
        return;
    }

    const cepInput = form.querySelector('[data-cep-input]');
    const streetInput = form.querySelector('[data-address-street]');
    const neighborhoodInput = form.querySelector('[data-address-neighborhood]');
    const cityInput = form.querySelector('[data-address-city]');
    const stateInput = form.querySelector('[data-address-state]');
    const statusElement = form.querySelector('[data-cep-status]');

    if (!cepInput || !streetInput || !neighborhoodInput || !cityInput || !stateInput) {
        return;
    }

    let lastLookupToken = '';

    function setStatus(message, tone = 'neutral') {
        if (!statusElement) {
            return;
        }

        statusElement.textContent = message;
        statusElement.classList.remove('hidden', 'text-gray-500', 'text-red-600', 'text-emerald-600');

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
                headers: { Accept: 'application/json' },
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
        if (cepDigits.length === 8) {
            lookupCep();
        }
    });
}