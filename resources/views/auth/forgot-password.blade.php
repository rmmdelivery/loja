<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Informe seu email ou CPF. Se a conta estiver inativa, ela sera recuperada e enviaremos um email para voce recadastrar a senha.
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="form-mobile">
        @csrf

        <!-- Email ou CPF -->
        <div>
            <x-input-label for="identifier" value="Email ou CPF" />
            <x-text-input id="identifier" class="block mt-1 w-full" type="text" name="identifier" :value="old('identifier', old('email'))" required autofocus />
            <x-input-error :messages="$errors->get('identifier')" class="mt-2" />
        </div>

        <div class="form-actions mt-4 sm:justify-end">
            <x-primary-button>
                Enviar link para recadastrar senha
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
