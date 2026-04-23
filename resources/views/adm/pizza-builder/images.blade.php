<x-app-layout>
    <div class="mx-auto max-w-3xl px-4 py-6">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">Imagens do Pizza Builder</h1>
                <p class="mt-1 text-sm text-gray-500">Acesso exclusivo para desenvolvedor. Informe URLs ou caminhos públicos.</p>
            </div>
            <a href="{{ route('pizza-builder.index') }}" class="rounded-lg border border-gray-200 px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">
                Ver tela do cliente
            </a>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="mb-2 font-bold">Corrija os campos abaixo:</p>
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('adm.pizza-builder.images.update') }}" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf

            <div>
                <label for="plate" class="mb-1 block text-sm font-bold text-gray-800">Estado vazio (prato)</label>
                <input id="plate" name="plate" type="text" value="{{ old('plate', $images['plate']) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200" placeholder="/images/prato.png ou https://...">
            </div>

            <div>
                <label for="half" class="mb-1 block text-sm font-bold text-gray-800">2 sabores: 1 selecionado (meia)</label>
                <input id="half" name="half" type="text" value="{{ old('half', $images['half']) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200" placeholder="/images/meia.png ou https://...">
            </div>

            <div>
                <label for="one_third" class="mb-1 block text-sm font-bold text-gray-800">3 sabores: 1 selecionado (1/3)</label>
                <input id="one_third" name="one_third" type="text" value="{{ old('one_third', $images['one_third']) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200" placeholder="/images/um-terco.png ou https://...">
            </div>

            <div>
                <label for="two_thirds" class="mb-1 block text-sm font-bold text-gray-800">3 sabores: 2 selecionados (2/3)</label>
                <input id="two_thirds" name="two_thirds" type="text" value="{{ old('two_thirds', $images['two_thirds']) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200" placeholder="/images/dois-terco.png ou https://...">
            </div>

            <div>
                <label for="full" class="mb-1 block text-sm font-bold text-gray-800">Estado completo (inteira)</label>
                <input id="full" name="full" type="text" value="{{ old('full', $images['full']) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200" placeholder="/images/inteira.png ou https://...">
            </div>

            <div class="pt-2">
                <button type="submit" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-orange-600">
                    Salvar imagens
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
