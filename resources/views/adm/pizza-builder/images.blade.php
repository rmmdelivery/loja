<x-app-layout>
    <div class="mx-auto max-w-3xl px-4 py-6">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">Imagens do Pizza Builder</h1>
                <p class="mt-1 text-sm text-gray-500">Acesso exclusivo para desenvolvedor. Envie os arquivos e o sistema salva apenas o caminho no banco.</p>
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

        <form method="POST" action="{{ route('adm.pizza-builder.images.update') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf

            @php
                $fields = [
                    'plate' => 'Estado vazio (prato)',
                    'half' => '2 sabores: 1 selecionado (meia)',
                    'one_third' => '3 sabores: 1 selecionado (1/3)',
                    'two_thirds' => '3 sabores: 2 selecionados (2/3)',
                    'full' => 'Estado completo (inteira)',
                ];
            @endphp

            @foreach ($fields as $field => $label)
                <div class="rounded-2xl border border-gray-200 p-4">
                    <label for="{{ $field }}" class="mb-3 block text-sm font-bold text-gray-800">{{ $label }}</label>

                    @if (! empty($images[$field]['url']))
                        <div class="mb-3 flex items-center gap-4 rounded-xl bg-gray-50 p-3">
                            <img src="{{ $images[$field]['url'] }}" alt="Preview {{ $label }}" class="h-24 w-24 rounded-xl object-contain bg-white">
                            <div class="min-w-0 text-sm text-gray-500">
                                <p class="font-semibold text-gray-700">Imagem atual</p>
                                <p class="truncate">{{ $images[$field]['path'] }}</p>
                            </div>
                        </div>
                    @endif

                    <input id="{{ $field }}" name="{{ $field }}" type="file" accept="image/*" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-orange-100 file:px-3 file:py-2 file:font-semibold file:text-orange-700 hover:file:bg-orange-200 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200">
                    <p class="mt-2 text-xs text-gray-500">Envie uma nova imagem para substituir a atual. Formatos comuns aceitos, ate 5 MB.</p>
                </div>
            @endforeach

            <div class="pt-2">
                <button type="submit" class="rounded-xl bg-orange-500 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-orange-600">
                    Salvar imagens
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
