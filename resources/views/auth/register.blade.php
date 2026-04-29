<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" class="form-mobile space-y-6">
        @csrf

        <!-- ALERTA FORTE -->
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 text-sm">
            <strong>Atenção:</strong> este cadastro é exclusivo para empresas.<br>
            Clientes não precisam criar conta para realizar pedidos.
        </div>

        <!-- Header -->
        <div class="text-center">
            <div class="inline-block bg-gray-100 text-gray-700 text-xs px-3 py-1 rounded-full mb-2">
                SOMENTE EMPRESAS
            </div>

            <h1 class="text-xl font-semibold text-gray-800">
                Cadastro da sua empresa
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Crie sua loja e comece a receber pedidos online.
            </p>
        </div>

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="'Responsável pela empresa'" />
            <x-text-input id="name" class="block mt-1 w-full"
                type="text"
                name="name"
                :value="old('name')"
                required
                autofocus
                placeholder="Ex: João Silva" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email -->
        <div>
            <x-input-label for="email" :value="'Email da empresa'" />
            <x-text-input id="email" class="block mt-1 w-full"
                type="email"
                name="email"
                :value="old('email')"
                required
                placeholder="Ex: contato@suaempresa.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- CPF -->
        <div>
            <x-input-label for="cpf_cnpj" :value="'CPF do responsável legal'" />
            <x-text-input id="cpf_cnpj" class="block mt-1 w-full"
                type="text"
                name="cpf_cnpj"
                :value="old('cpf_cnpj')"
                required
                maxlength="18"
                placeholder="000.000.000-00" />
            <p class="text-xs text-gray-500 mt-1">
                Usado apenas para validação da empresa.
            </p>
            <x-input-error :messages="$errors->get('cpf_cnpj')" class="mt-2" />
        </div>

        <!-- Empresa -->
        <div>
            <x-input-label for="organization_name" :value="'Nome da empresa'" />
            <x-text-input id="organization_name" class="block mt-1 w-full"
                type="text"
                name="organization_name"
                :value="old('organization_name')"
                required
                placeholder="Ex: Pizzaria Bella Massa" />
            <x-input-error :messages="$errors->get('organization_name')" class="mt-2" />
        </div>

        <!-- Slug -->
        <div>
            <x-input-label for="organization_slug" :value="'Link da sua loja'" />
            <x-text-input id="organization_slug" class="block mt-1 w-full"
                type="text"
                name="organization_slug"
                :value="old('organization_slug')"
                required
                placeholder="Ex: bellamassa" />
            <p class="text-xs text-gray-500 mt-1">
                Sua loja ficará em:<br>
                <strong><span id="organization_slug_preview" class="text-red-600">{{ old('organization_slug') ?? 'bellamassa' }}</span>.ebdsystems.com</strong>
            </p>
            <p id="organization_slug_status" class="text-xs mt-1 hidden" aria-live="polite"></p>
            <x-input-error :messages="$errors->get('organization_slug')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="'Senha'" />
            <x-text-input id="password" class="block mt-1 w-full"
                type="password"
                name="password"
                required />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm -->
        <div>
            <x-input-label for="password_confirmation" :value="'Confirmar senha'" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                type="password"
                name="password_confirmation"
                required />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- CTA -->
        <div class="flex flex-col gap-3 pt-2">
            <x-primary-button class="w-full justify-center text-base py-3">
                Criar conta da empresa
            </x-primary-button>

            <p class="text-xs text-gray-500 text-center">
                Este acesso é destinado exclusivamente a lojistas e empresas.
            </p>

            <a class="text-center text-sm text-gray-600 hover:text-gray-900"
               href="{{ route('login', absolute: false) }}">
                Já tenho acesso empresarial
            </a>
        </div>
    </form>

    <script>
        (() => {
            const input = document.getElementById('organization_slug');
            const preview = document.getElementById('organization_slug_preview');
            const status = document.getElementById('organization_slug_status');
            const defaultSlug = 'bellamassa';
            const checkUrl = @json(route('register.slug-availability'));
            let controller = null;

            if (!input || !preview || !status) {
                return;
            }

            const normalizeSlug = (value) => {
                return String(value || '')
                    .toLowerCase()
                    .trim()
                    .replace(/\s+/g, '-')
                    .replace(/[^a-z0-9-]/g, '-')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
            };

            const showStatus = (message, type) => {
                status.classList.remove('hidden', 'text-green-600', 'text-red-600', 'text-gray-500');
                status.textContent = message;

                if (type === 'ok') {
                    status.classList.add('text-green-600');
                    return;
                }

                if (type === 'error') {
                    status.classList.add('text-red-600');
                    return;
                }

                status.classList.add('text-gray-500');
            };

            const clearStatus = () => {
                status.classList.add('hidden');
                status.textContent = '';
                status.classList.remove('text-green-600', 'text-red-600', 'text-gray-500');
            };

            const updatePreview = () => {
                const normalized = normalizeSlug(input.value);
                preview.textContent = normalized || defaultSlug;
            };

            input.addEventListener('input', () => {
                updatePreview();
                clearStatus();
            });

            input.addEventListener('blur', async () => {
                const normalized = normalizeSlug(input.value);
                input.value = normalized;
                updatePreview();

                if (!normalized) {
                    showStatus('Informe um slug para verificar.', 'neutral');
                    return;
                }

                if (controller) {
                    controller.abort();
                }

                controller = new AbortController();
                showStatus('Verificando disponibilidade...', 'neutral');

                try {
                    const response = await fetch(`${checkUrl}?organization_slug=${encodeURIComponent(normalized)}`, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json',
                        },
                        signal: controller.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Falha ao validar slug.');
                    }

                    const data = await response.json();
                    if (data.available) {
                        showStatus(data.message || 'Slug disponível.', 'ok');
                    } else {
                        showStatus(data.message || 'Este slug já está em uso.', 'error');
                    }
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }

                    showStatus('Não foi possível validar agora. Tente novamente.', 'error');
                }
            });

            updatePreview();
        })();
    </script>
</x-guest-layout>
