<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login', absolute: false) }}" class="form-mobile">
        @csrf

        <!-- Email or CPF -->
        <div>
            <x-input-label for="email" :value="__('Email ou CPF')" />
            <x-text-input id="email" class="block mt-1 w-full" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email" />
            <p class="text-xs text-gray-500 mt-1">Voce pode entrar com email ou CPF.</p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="form-row-inline mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-primary-button class="sm:ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
    </form>

    <script>
        (() => {
            const field = document.getElementById('email');
            if (!field) return;

            const onlyDigits = (value) => value.replace(/\D+/g, '');
            const isEmail = (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim());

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

            field.form?.addEventListener('submit', (event) => {
                const raw = field.value.trim();
                const digits = onlyDigits(raw);

                if (isEmail(raw)) {
                    field.setCustomValidity('');
                    return;
                }

                if (digits.length === 11 && validCpf(digits)) {
                    field.setCustomValidity('');
                    return;
                }

                field.setCustomValidity('Informe um email valido ou CPF valido.');
                event.preventDefault();
                field.reportValidity();
            });
        })();
    </script>
</x-guest-layout>
