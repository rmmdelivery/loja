<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Gerenciar classes e subclasses</h2>
                <p class="mt-1 text-sm text-gray-500">Personalize as categorias de comida do cardápio da sua unidade.</p>
            </div>
            <a href="{{ route('adm.produtos.index') }}"
               class="inline-flex items-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                Voltar para produtos
            </a>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4"
             data-catalog-structure-page
             data-can-reorder-classes="{{ $canReorderClasses ? '1' : '0' }}"
             data-reorder-url="{{ $canReorderClasses ? route('adm.catalogo.estrutura.classes.reorder') : '' }}">
            @if (session('success') || session('status'))
                <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                    {{ session('success') ?? session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($canManageCatalog)
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div id="nova-classe" class="rounded-lg bg-white p-4 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Nova classe</h3>
                    <p class="mt-1 text-sm text-gray-500">Crie novas classes de comida como sobremesas, executivos ou combos.</p>

                    <form method="POST" action="{{ route('adm.catalogo.estrutura.classes.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="text-sm font-medium text-gray-700">Nome da classe</label>
                            <input name="name" type="text" class="mt-1 w-full rounded-md border-gray-300" placeholder="Ex.: Sobremesas" required>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-700">Usar classe</p>
                            <div class="mt-2 flex items-center gap-4">
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="radio" name="use_class" value="1" class="border-gray-300" checked>
                                    Usar
                                </label>
                                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                                    <input type="radio" name="use_class" value="0" class="border-gray-300">
                                    Nao usar
                                </label>
                            </div>
                        </div>
                        <x-primary-button>Criar classe</x-primary-button>
                    </form>
                </div>

                <div id="nova-subclasse" class="rounded-lg bg-white p-4 shadow-sm">
                    <h3 class="text-base font-semibold text-gray-900">Nova subclasse</h3>
                    <p class="mt-1 text-sm text-gray-500">Use subclasses para organizar melhor cada classe, como pizza tradicional, premium ou doce.</p>

                    <form method="POST" action="{{ route('adm.catalogo.estrutura.subclasses.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="text-sm font-medium text-gray-700">Classe</label>
                            <select name="catalog_class_id" class="mt-1 w-full rounded-md border-gray-300" required>
                                <option value="">Selecione</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-700">Nome da subclasse</label>
                            <input name="name" type="text" class="mt-1 w-full rounded-md border-gray-300" placeholder="Ex.: Doces" required>
                        </div>
                        <x-primary-button>Criar subclasse</x-primary-button>
                    </form>
                </div>
            </div>
            @endif

            <div class="rounded-lg bg-white shadow-sm overflow-hidden">
                <div class="border-b px-4 py-3">
                    <h3 class="text-base font-semibold text-gray-900">Estrutura atual do cardápio</h3>
                    @if ($canReorderClasses)
                        <p class="mt-1 text-sm text-gray-500">Arraste as classes para definir a ordem visual dos botões na welcome.</p>
                        <p class="mt-2 hidden rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800" data-reorder-feedback></p>
                    @endif
                </div>

                <div class="divide-y divide-gray-200"
                     data-class-sort-list
                     data-reorder-url="{{ $canReorderClasses ? route('adm.catalogo.estrutura.classes.reorder') : '' }}">
                    @foreach ($classes as $class)
                        <div class="px-4 py-4"
                             data-class-sort-item
                             data-class-id="{{ $class->id }}"
                             draggable="{{ $canReorderClasses ? 'true' : 'false' }}">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($canReorderClasses)
                                    <button type="button"
                                            class="inline-flex cursor-grab items-center rounded-md border border-gray-200 px-2 py-1 text-gray-400 hover:bg-gray-50 hover:text-gray-600 active:cursor-grabbing"
                                            data-class-drag-handle
                                            aria-label="Arrastar classe {{ $class->name }}"
                                            title="Arrastar classe">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                                        </svg>
                                    </button>
                                @endif
                                <h4 class="text-sm font-semibold text-gray-900">{{ $class->name }}</h4>
                                @if ($class->is_system)
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">sistema</span>
                                @else
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-xs text-sky-700">personalizada</span>
                                    @if ($canManageCatalog)
                                    <form method="POST"
                                          action="{{ route('adm.catalogo.estrutura.classes.destroy', $class->id) }}"
                                          onsubmit="return confirm('Remover a classe {{ addslashes($class->name) }} e todas as suas subclasses?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center rounded p-1 text-red-400 hover:bg-red-50 hover:text-red-600"
                                                title="Remover classe">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                    @endif
                                @endif

                                @if ($canManageCatalog)
                                    <form method="POST"
                                          action="{{ route('adm.catalogo.estrutura.classes.usage', $class->id) }}"
                                          class="ml-auto flex items-center gap-3 rounded-md border border-gray-200 px-3 py-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <label class="inline-flex items-center gap-1 text-xs text-gray-700">
                                            <input
                                                type="radio"
                                                name="use_class"
                                                value="1"
                                                class="border-gray-300"
                                                @checked($class->active)
                                                onchange="this.form.submit()"
                                            >
                                            Usar
                                        </label>
                                        <label class="inline-flex items-center gap-1 text-xs text-gray-700">
                                            <input
                                                type="radio"
                                                name="use_class"
                                                value="0"
                                                class="border-gray-300"
                                                @checked(! $class->active)
                                                onchange="this.form.submit()"
                                            >
                                            Nao usar
                                        </label>
                                    </form>
                                @endif
                            </div>

                            <div class="mt-3 space-y-3">
                                @if ($canReorderClasses && $class->subclasses->isNotEmpty())
                                    <p class="hidden rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800" data-subclass-reorder-feedback="{{ $class->id }}"></p>
                                @endif

                                <div class="flex flex-wrap gap-2"
                                     data-subclass-sort-list
                                     data-class-id="{{ $class->id }}"
                                     data-reorder-url="{{ $canReorderClasses ? route('adm.catalogo.estrutura.subclasses.reorder', $class->id) : '' }}">
                                @forelse ($class->subclasses as $subclass)
                                    <span class="inline-flex items-center gap-1 rounded-full border px-3 py-1 text-sm text-gray-700"
                                          data-subclass-sort-item
                                          data-subclass-id="{{ $subclass->id }}"
                                          draggable="{{ $canReorderClasses ? 'true' : 'false' }}">
                                        @if ($canReorderClasses)
                                            <button type="button"
                                                    class="inline-flex cursor-grab items-center rounded text-gray-300 hover:text-gray-600 active:cursor-grabbing"
                                                    data-subclass-drag-handle
                                                    aria-label="Arrastar subclasse {{ $subclass->name }}"
                                                    title="Arrastar subclasse">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                                                </svg>
                                            </button>
                                        @endif
                                        {{ $subclass->name }}
                                        @if ($subclass->is_system)
                                            <span class="text-xs text-gray-400">sistema</span>
                                        @else
                                            @if ($canManageCatalog)
                                            <form method="POST"
                                                  action="{{ route('adm.catalogo.estrutura.subclasses.destroy', $subclass->id) }}"
                                                  onsubmit="return confirm('Remover a subclasse {{ addslashes($subclass->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="ml-0.5 inline-flex items-center rounded text-red-300 hover:text-red-600"
                                                        title="Remover subclasse">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </form>
                                            @endif
                                        @endif
                                    </span>
                                @empty
                                    <span class="text-sm text-gray-500">Sem subclasses.</span>
                                @endforelse
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
