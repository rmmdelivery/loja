<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Inativar conta
        </h2>


        <p class="mt-1 text-sm text-gray-600">
            Ao inativar sua conta, ela não será excluída. Todos os dados permanecerão armazenados.
        </p>
        <p class="mt-2 text-sm text-gray-600">
            Após 30 dias de inatividade, o seu domínio (slug) será liberado e poderá ser utilizado por outra conta.
            Após 90 dias de inatividade, todos os dados cadastrados serão permanentemente removidos.
        </p>

        <h3 class="mt-4 text-sm font-semibold text-gray-900">Importante antes de inativar</h3>
        <p class="mt-1 text-sm text-amber-700">
            Desconecte manualmente a integração com o Mercado Pago em:<br>
            Admin &gt; Mercado Pago
        </p>
        <p class="mt-1 text-sm text-amber-700">
            A inativação será bloqueada enquanto houver uma conexão ativa.
        </p>

        <h3 class="mt-4 text-sm font-semibold text-gray-900">Regras e recuperação da conta</h3>
        <p class="mt-1 text-sm text-gray-600">
            A conta só pode ser inativada se não houver conexão ativa com o Mercado Pago.
        </p>
        <p class="mt-1 text-sm text-gray-600">
            Dentro dos primeiros 30 dias, a conta pode ser reativada utilizando o mesmo domínio.
        </p>
        <p class="mt-1 text-sm text-gray-600">
            Após 30 dias, a conta ainda pode ser recuperada, porém será necessário escolher um novo domínio caso o anterior já tenha sido utilizado por outra conta.
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >Inativar conta</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                Confirmar inativacao da conta
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Esta acao inativa sua conta sem apagar dados. Para continuar, confirme a senha e declare que ja desconectou manualmente o Mercado Pago.
            </p>

            <div class="mt-4">
                <label for="confirm_mercado_pago_disconnected" class="inline-flex items-start gap-2 text-sm text-gray-700">
                    <input
                        id="confirm_mercado_pago_disconnected"
                        name="confirm_mercado_pago_disconnected"
                        type="checkbox"
                        value="1"
                        class="mt-1 rounded border-gray-300 text-red-600 shadow-sm focus:ring-red-500"
                        required
                    >
                    <span>Confirmo que desconectei manualmente todas as contas do Mercado Pago.</span>
                </label>
                <x-input-error :messages="$errors->userDeletion->get('confirm_mercado_pago_disconnected')" class="mt-2" />
                <x-input-error :messages="$errors->userDeletion->get('mercado_pago')" class="mt-2" />
            </div>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 block w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    Inativar conta
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
