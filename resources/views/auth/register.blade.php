<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="cpf_cnpj" :value="__('CPF')" />
            <x-text-input id="cpf_cnpj" class="block mt-1 w-full" type="text" name="cpf_cnpj" :value="old('cpf_cnpj')" required autocomplete="off" maxlength="18" inputmode="numeric" />
            <p class="text-xs text-gray-500 mt-1">Digite um CPF valido com 11 digitos.</p>
            <x-input-error :messages="$errors->get('cpf_cnpj')" class="mt-2" />
        </div>

        <!-- Organization Name -->
        <div class="mt-4">
            <x-input-label for="organization_name" :value="__('Nome da Organização')" />
            <x-text-input id="organization_name" class="block mt-1 w-full" type="text" name="organization_name" :value="old('organization_name')" required autocomplete="organization" />
            <x-input-error :messages="$errors->get('organization_name')" class="mt-2" />
        </div>

        <!-- Organization Slug -->
        <div class="mt-4">
            <x-input-label for="organization_slug" :value="__('Slug de Acesso')" />
            <x-text-input id="organization_slug" class="block mt-1 w-full" type="text" name="organization_slug" :value="old('organization_slug')" required autocomplete="off" autocapitalize="none" spellcheck="false" />
            <p class="text-xs text-gray-500 mt-1">{{ __('Apenas letras, números e hífens. Será usado na URL principal da loja e da matriz: slug.ebdsystem.com.br') }}</p>
            <x-input-error :messages="$errors->get('organization_slug')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Já cadastrado?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Cadastre-se') }}
            </x-primary-button>
        </div>
    </form>

    <script>
        (() => {
            const field = document.getElementById('cpf_cnpj');
            const slugField = document.getElementById('organization_slug');
            if (!field) return;

            const onlyDigits = (value) => value.replace(/\D+/g, '');

            const formatCpf = (digits) => digits
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d)/, '$1.$2')
                .replace(/(\d{3})(\d{1,2})$/, '$1-$2');

            const validCpf = (cpf) => {
                if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;
                for (let t = 9; t < 11; t++) {
                    let sum = 0;
                    for (let c = 0; c < t; c++) sum += Number(cpf[c]) * ((t + 1) - c);
                    const digit = ((10 * sum) % 11) % 10;
                    if (Number(cpf[t]) !== digit) return false;
                }
                return true;
            };

            const validate = () => {
                const digits = onlyDigits(field.value);
                if (digits.length === 11 && validCpf(digits)) {
                    field.setCustomValidity('');
                    return true;
                }

                field.setCustomValidity('Informe um CPF valido.');
                return false;
            };

            field.addEventListener('input', () => {
                const digits = onlyDigits(field.value).slice(0, 11);
                field.value = formatCpf(digits);
                field.setCustomValidity('');
            });

            field.form?.addEventListener('submit', (event) => {
                if (!validate()) {
                    event.preventDefault();
                    field.reportValidity();
                }
            });

            slugField?.addEventListener('input', () => {
                slugField.value = slugField.value.toLowerCase();
            });
        })();
    </script>
</x-guest-layout>
