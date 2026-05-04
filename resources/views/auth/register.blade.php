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

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <div>
                <x-input-label for="email" :value="'Email'" />
                <x-text-input id="email" type="email" name="email" class="w-full" :value="old('email')" required />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="name" :value="'Nome'" />
                <x-text-input id="name" type="text" name="name" class="w-full" :value="old('name')" required />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="'Senha'" />
                <x-text-input id="password" type="password" name="password" class="w-full" required />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="'Confirmar senha'" />
                <x-text-input id="password_confirmation" type="password" name="password_confirmation" class="w-full" required />
            </div>

            <button class="w-full bg-red-600 text-white py-3 rounded-xl font-bold text-base">
                Criar conta
            </button>
        </form>

        <p class="text-center text-sm text-gray-600">
            Já tem acesso?
            <a href="{{ route('login') }}" class="font-semibold">Entrar</a>
        </p>
    </div>

</x-guest-layout>
