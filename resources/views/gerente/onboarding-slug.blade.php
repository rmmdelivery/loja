<x-app-layout>
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 px-4">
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

            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 border border-red-200 px-3 py-2 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('gerente.onboarding-slug.store') }}">
                @csrf

                <div class="mb-5">
                    <label for="onboarding-slug-input" class="block text-sm font-medium text-gray-700 mb-1">Link da loja</label>
                    <div class="flex rounded-md shadow-sm">
                        <input
                            id="onboarding-slug-input"
                            type="text"
                            name="unit_slug"
                            value="{{ old('unit_slug', $hqUnit->slug) }}"
                            class="w-full min-w-0 flex-1 rounded-l-md border-gray-300 shadow-sm text-sm text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
                            required
                            autocorrect="off"
                            autocapitalize="none"
                            spellcheck="false"
                            autofocus
                            oninput="
                                var v=this.value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9-]/g,'').replace(/-+/g,'-').replace(/^-|-$/g,'').slice(0,50);
                                this.value=v;
                                document.getElementById('onboarding-slug-preview').textContent=v;
                            "
                        >
                        <span class="inline-flex items-center rounded-r-md border border-l-0 border-gray-300 bg-gray-100 px-3 text-xs text-gray-700 select-none">.ebdsystems.com</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">
                        <span id="onboarding-slug-preview" class="text-gray-900 font-semibold">{{ old('unit_slug', $hqUnit->slug) }}</span><span class="text-gray-700">.ebdsystems.com</span>
                    </p>
                </div>

                <div class="flex items-center justify-end">
                    <button
                        type="submit"
                        class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >Salvar endereço e continuar</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
