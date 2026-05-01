<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2 sm:gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">Editar combo</h2>
                <h6 class="mt-0.5 text-[10px] sm:text-xs text-gray-500">resources\views\adm\combos\edit.blade.php</h6>
            </div>
            <div class="w-full sm:w-auto">
                <a href="{{ route('adm.combos.index') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar aos combos
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    <ul class="list-disc ms-5 space-y-0.5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <form method="POST" action="{{ route('adm.combos.update', $combo) }}" class="p-4 sm:p-5" data-combo-form>
                    @csrf
                    @method('PUT')

                    @include('adm.combos.partials.form-fields', [
                        'combo' => $combo,
                        'products' => $products,
                        'beverages' => $beverages,
                    ])

                    <div class="mt-6 flex items-center gap-2">
                        <x-primary-button type="submit">Salvar combo</x-primary-button>
                        <a href="{{ route('adm.combos.index') }}"
                           class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                            Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('adm.combos.partials.combo-script')
</x-app-layout>
