<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" class="space-y-6">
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
                <strong><span class="text-red-600">{{ old('organization_slug') ?? 'bellamassa' }}</span>.ebdsystem.com.br</strong>
            </p>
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
               href="{{ route('login') }}">
                Já tenho acesso empresarial
            </a>
        </div>
    </form>
</x-guest-layout>
