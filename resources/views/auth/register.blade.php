<x-guest-layout>
    <div class="max-w-md mx-auto w-full space-y-6">
        <x-auth-session-status class="mb-4" :status="session('status')" />

        <a href="{{ route('auth.google.redirect') }}"
           class="w-full flex items-center justify-center gap-3 border rounded-xl py-3 font-semibold hover:bg-gray-50 transition">
            <svg class="w-5 h-5" viewBox="0 0 48 48">
                <path fill="#EA4335" d="M24 9.5c3.2 0 6 1.1 8.2 3.1l6.1-6.1C34.5 2.3 29.6 0 24 0 14.6 0 6.6 5.4 2.6 13.3l7.2 5.6C11.7 13.1 17.4 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.5 24.5c0-1.7-.1-2.9-.4-4.2H24v8h12.7c-.3 2-1.8 5-5.2 7.1l7.9 6.1c4.6-4.3 7.1-10.6 7.1-17z"/>
                <path fill="#FBBC05" d="M9.8 28.9c-.5-1.3-.8-2.7-.8-4.1s.3-2.8.8-4.1l-7.2-5.6C.9 18.1 0 21 0 24s.9 5.9 2.6 8.9l7.2-4z"/>
                <path fill="#34A853" d="M24 48c6.5 0 12-2.1 16-5.8l-7.9-6.1c-2.2 1.5-5.1 2.6-8.1 2.6-6.6 0-12.3-3.6-14.3-9.4l-7.2 5.6C6.6 42.6 14.6 48 24 48z"/>
            </svg>
            Continuar com Google
        </a>

        <div class="flex items-center gap-2">
            <hr class="flex-1">
            <span class="text-xs text-gray-400">ou</span>
            <hr class="flex-1">
        </div>

        <form id="register-form" method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <x-input-label for="name" :value="'Nome'" />
                <x-text-input id="name" type="text" name="name" class="w-full" :value="old('name')" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="email" :value="'Email'" />
                <x-text-input id="email" type="email" name="email" class="w-full" :value="old('email')" required />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="'Senha'" />
                <div class="relative">
                    <x-text-input id="password" type="password" name="password" class="w-full pr-10" required />
                    <button type="button" id="toggle-password"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600"
                        aria-label="Mostrar senha">
                        <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg id="eye-off-icon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.956 9.956 0 012.293-3.95M6.938 6.938A9.956 9.956 0 0112 5c4.477 0 8.268 2.943 9.542 7a9.956 9.956 0 01-1.457 2.598M6.938 6.938L3 3m3.938 3.938l10.124 10.124M17.062 17.062L21 21" />
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <input type="hidden" id="organization_slug" name="organization_slug" value="{{ old('organization_slug') }}">

            <button id="open-register-slug-modal" type="button" class="w-full bg-red-600 text-white py-3 rounded-xl font-bold text-base">
                Criar conta
            </button>
        </form>

        <p class="text-center text-sm text-gray-600">
            Já tem acesso?
            <a href="{{ route('login') }}" class="font-semibold">Entrar</a>
        </p>
    </div>

    <div id="register-slug-modal" class="hidden fixed inset-0 z-50 bg-black/50 px-4">
        <div class="flex min-h-full items-center justify-center">
            <div class="w-full max-w-sm rounded-lg bg-white p-6 shadow-xl">
                <div class="mb-1 flex items-center gap-2">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-indigo-50">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5 text-indigo-600" aria-hidden="true">
                            <path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <h3 class="text-base font-semibold text-gray-900">Defina o endereço da sua loja</h3>
                </div>
                <p class="mb-4 text-sm text-gray-500">Este será seu link compartilhável para redes sociais e atendimento.</p>

                <div class="mb-5">
                    <label for="register-slug-input" class="block text-sm font-medium text-gray-700 mb-1">Link da loja</label>
                    <div class="flex rounded-md shadow-sm">
                        <input
                            id="register-slug-input"
                            type="text"
                            value="{{ old('organization_slug') }}"
                            class="w-full min-w-0 flex-1 rounded-l-md border-gray-300 shadow-sm text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                        >
                        <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-100 px-3 text-xs text-gray-700 select-none">.ebdsystems.com</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        <span id="register-slug-preview" class="text-gray-900 font-semibold">{{ old('organization_slug') }}</span><span class="text-gray-700">.ebdsystems.com</span>
                    </p>
                    <p id="register-slug-feedback" class="mt-1 text-xs text-red-600"></p>
                </div>

                <div class="flex items-center justify-end gap-3">
                    <button
                        id="submit-register-with-slug"
                        type="button"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >Salvar endereço e continuar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            // Toggle ver/ocultar senha
            const toggleBtn = document.getElementById('toggle-password');
            const pwdInput = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            const eyeOffIcon = document.getElementById('eye-off-icon');
            if (toggleBtn && pwdInput) {
                toggleBtn.addEventListener('click', () => {
                    const isPassword = pwdInput.type === 'password';
                    pwdInput.type = isPassword ? 'text' : 'password';
                    eyeIcon.classList.toggle('hidden', isPassword);
                    eyeOffIcon.classList.toggle('hidden', !isPassword);
                });
            }

            const form = document.getElementById('register-form');
            const openBtn = document.getElementById('open-register-slug-modal');
            const modal = document.getElementById('register-slug-modal');
            const slugInput = document.getElementById('register-slug-input');
            const slugHidden = document.getElementById('organization_slug');
            const slugPreview = document.getElementById('register-slug-preview');
            const slugFeedback = document.getElementById('register-slug-feedback');
            const submitBtn = document.getElementById('submit-register-with-slug');
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');

            if (!form || !openBtn || !modal || !slugInput || !slugHidden || !submitBtn) {
                return;
            }

            const normalizeSlug = (value) => String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[^a-z0-9-]/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '')
                .slice(0, 50);

            const suggestSlug = () => {
                const byName = normalizeSlug(nameInput ? nameInput.value : '');
                if (byName !== '') return byName;

                const byEmail = normalizeSlug((emailInput && emailInput.value.includes('@')) ? emailInput.value.split('@')[0] : '');
                if (byEmail !== '') return byEmail;

                return 'minha-loja';
            };

            const syncPreview = () => {
                const normalized = normalizeSlug(slugInput.value);
                slugInput.value = normalized;

                if (slugPreview) {
                    slugPreview.textContent = normalized;
                }

                if (slugFeedback) {
                    slugFeedback.textContent = normalized === ''
                        ? 'Informe um slug para continuar.'
                        : '';
                }
            };

            openBtn.addEventListener('click', () => {
                const base = normalizeSlug(slugHidden.value) || suggestSlug();
                slugInput.value = base;
                syncPreview();
                modal.classList.remove('hidden');
                slugInput.focus();
                slugInput.select();
            });

            slugInput.addEventListener('input', syncPreview);

            submitBtn.addEventListener('click', () => {
                const normalized = normalizeSlug(slugInput.value);
                slugInput.value = normalized;
                syncPreview();

                if (normalized === '') {
                    slugInput.focus();
                    return;
                }

                slugHidden.value = normalized;
                form.submit();
            });
        })();
    </script>

</x-guest-layout>
