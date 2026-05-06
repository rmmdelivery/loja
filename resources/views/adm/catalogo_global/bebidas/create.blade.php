<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Nova bebida no catalogo global</h2>
            <a href="{{ route('adm.catalogo-global.bebidas.index') }}"
               class="inline-flex items-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                Voltar
            </a>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="rounded-lg bg-white p-4 shadow-sm sm:p-5">
                <p class="mb-4 rounded-md border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-900">
                    Cadastro global de bebidas sem valor. Marca, produto, ml, tipo e imagem.
                </p>

                <form method="POST" action="{{ route('adm.catalogo-global.bebidas.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @csrf

                    <div class="md:col-span-2">
                        <label class="text-sm font-medium text-gray-700">Codigo de barras</label>
                        <input name="barcode" type="text" value="{{ old('barcode') }}" class="mt-1 w-full rounded-md border-gray-300" placeholder="EAN/UPC (opcional)">
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700">Marca</label>
                        <input name="brand" type="text" value="{{ old('brand') }}" required class="mt-1 w-full rounded-md border-gray-300" placeholder="Ex.: Coca-Cola">
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700">Produto</label>
                        <input name="name" type="text" value="{{ old('name') }}" required class="mt-1 w-full rounded-md border-gray-300" placeholder="Ex.: Fanta Laranja">
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700">Volume (ml)</label>
                        <input name="volume_ml" type="number" min="1" max="10000" value="{{ old('volume_ml') }}" class="mt-1 w-full rounded-md border-gray-300" placeholder="Ex.: 350">
                    </div>

                    <div>
                        <label class="text-sm font-medium text-gray-700">Tipo</label>
                        <select name="package_type" class="mt-1 w-full rounded-md border-gray-300">
                            <option value="">Selecione</option>
                            <option value="lata" @selected(old('package_type') === 'lata')>Lata</option>
                            <option value="garrafa" @selected(old('package_type') === 'garrafa')>Garrafa</option>
                            <option value="long_neck" @selected(old('package_type') === 'long_neck')>Long neck</option>
                            <option value="pet" @selected(old('package_type') === 'pet')>PET</option>
                            <option value="vidro" @selected(old('package_type') === 'vidro')>Vidro</option>
                            <option value="outro" @selected(old('package_type') === 'outro')>Outro</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label class="text-sm font-medium text-gray-700">Imagem</label>
                        <input name="image" type="file" accept="image/*" class="mt-1 w-full rounded-md border-gray-300 file:mr-3 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm">
                        <p class="mt-1 text-xs text-gray-500">A imagem será salva na pasta pública específica do catálogo global de bebidas.</p>
                    </div>

                    <div class="md:col-span-2">
                        <label class="inline-flex items-center gap-2">
                            <input type="hidden" name="active" value="0">
                            <input type="checkbox" name="active" value="1" class="rounded border-gray-300" @checked(old('active', true))>
                            <span class="text-sm text-gray-700">Ativo no catálogo global</span>
                        </label>
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit" class="inline-flex items-center rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                            Cadastrar bebida global
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
