<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login', absolute: false) }}" class="form-mobile">
        @csrf

        <!-- Email or CPF -->
        <div>
            <x-input-label for="login" :value="__('Email ou CPF')" />
            <input
                class="min-h-11 rounded-lg border border-gray-400 bg-white px-3 py-2 text-base shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm block mt-1 w-full"
                id="login"
                type="text"
                name="login"
                value="{{ old('login', old('email')) }}"
                required
                autofocus
                autocomplete="username"
                inputmode="email"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                style="text-transform: lowercase;"
                placeholder="Digite seu CPF ou e-mail"
            />
            <p class="text-xs text-gray-500 mt-1">Voce pode entrar com email ou CPF.</p>
            <x-input-error :messages="array_merge($errors->get('login'), $errors->get('email'))" class="mt-2" />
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

    <div class="mt-4">
        <div class="relative flex items-center gap-3">
            <div class="flex-1 h-px bg-gray-200"></div>
            <span class="text-xs text-gray-400">ou</span>
            <div class="flex-1 h-px bg-gray-200"></div>
        </div>

        <a
            href="{{ route('auth.google.redirect', ['intent' => 'login']) }}"
            class="mt-3 flex w-full items-center justify-center gap-3 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
            </svg>
            Entrar com Google
        </a>
    </div>

    <script>
        (() => {
            const field = document.getElementById('login');
            if (!field) return;

            const forceLowercase = () => {
                const start = field.selectionStart;
                const end = field.selectionEnd;
                const lowered = field.value.toLowerCase();

                if (field.value !== lowered) {
                    field.value = lowered;
                    try {
                        field.setSelectionRange(start, end);
                    } catch (_) {
                        // Ignora browsers que nao suportam setSelectionRange neste estado
                    }
                }
            };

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

            forceLowercase();
            field.addEventListener('input', forceLowercase);
            field.addEventListener('change', forceLowercase);
            field.addEventListener('compositionend', forceLowercase);

            field.form?.addEventListener('submit', (event) => {
                forceLowercase();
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
