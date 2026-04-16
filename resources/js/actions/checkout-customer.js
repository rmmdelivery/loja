export function initCheckoutCustomerPage() {
    const root = document.querySelector('[data-checkout-customer-page]');
    if (!root) {
        return;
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