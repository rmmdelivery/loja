<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap gap-2 items-center justify-between sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Novo produto
                </h2>
                <p class="mt-0.5 hidden xs:block text-[10px] sm:text-xs text-gray-500">
                    resources\views\adm\produtos\create.blade.php
                </p>
            </div>

            <div class="w-full xs:w-auto">
                @if(Route::has('adm.produtos.index'))
                    <div class="flex flex-col xs:flex-row gap-2">
                        <a href="{{ route('adm.produtos.index', absolute: false) }}"
                           class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                            Voltar ao catálogo
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            @if (($successMessage ?? session('success')))
                <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                    {{ $successMessage ?? session('success') }}
                </div>
            @endif

            @if (($errorMessage ?? session('error')))
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    {{ $errorMessage ?? session('error') }}
                </div>
            @endif

            @if (($debugError ?? session('debug_error')))
                <div class="mb-4 rounded-lg bg-amber-50 text-amber-900 px-4 py-3 border border-amber-200">
                    <p class="font-semibold">Diagnóstico do cadastro</p>
                    <pre class="mt-2 whitespace-pre-wrap text-sm font-sans">{{ $debugError ?? session('debug_error') }}</pre>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 text-red-800 px-4 py-3 border border-red-200">
                    <ul class="list-disc ms-5 space-y-0.5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div
                x-data="{
                    name: '',
                    price: 0,
                    cost: 0,
                    get margin() {
                        const p = parseFloat(this.price) || 0;
                        const c = parseFloat(this.cost) || 0;
                        if (p <= 0) return 0;
                        return Math.max(0, ((p - c) / p) * 100).toFixed(2);
                    }
                }"
                class="bg-white overflow-hidden shadow-sm sm:rounded-lg"
            >
                <div class="p-4 sm:p-5">
                    <form
                        id="product-create-form"
                        method="POST"
                        action="{{ route('adm.produtos.store', absolute: false) }}"
                        enctype="multipart/form-data"
                        class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5"
                    >
                        @csrf

                        {{-- Coluna esquerda (conteúdo principal) --}}
                        <div class="lg:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-2">
                                <x-input-label value="Nome do produto" />
                                <x-text-input
                                    id="product_name"
                                    name="name"
                                    x-model="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    required
                                    autocomplete="off"
                                    :value="old('name', request('name'))"
                                />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label value="SKU" />
                                <x-text-input
                                    id="product_sku"
                                    name="sku"
                                    type="text"
                                    class="mt-1 block w-full"
                                    maxlength="100"
                                    placeholder="Ex.: 12584"
                                    autocomplete="off"
                                    :value="old('sku', request('sku'))"
                                />
                                <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <x-input-label value="Classe" />
                                    <a href="{{ route('adm.catalogo.estrutura.index', absolute: false) }}#nova-classe"
                                       class="inline-flex items-center rounded-md border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        Cadastrar classe
                                    </a>
                                </div>
                                <select
                                    id="catalog_class_id"
                                    name="catalog_class_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                    required
                                >
                                    <option value="">Selecione</option>
                                    @foreach(($classes ?? []) as $class)
                                        <option
                                            value="{{ $class->id }}"
                                            data-slug="{{ $class->slug }}"
                                            @selected((string) old('catalog_class_id', request('catalog_class_id')) === (string) $class->id)
                                        >
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('catalog_class_id')" class="mt-2" />
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <x-input-label value="Subclasse" />
                                    <a href="{{ route('adm.catalogo.estrutura.index', absolute: false) }}#nova-subclasse"
                                       class="inline-flex items-center rounded-md border border-gray-300 px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50">
                                        Cadastrar subclasse
                                    </a>
                                </div>
                                <select
                                    id="catalog_subclass_id"
                                    name="catalog_subclass_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                >
                                    <option value="">Selecione (opcional)</option>
                                    @foreach(($classes ?? []) as $class)
                                        @foreach($class->subclasses as $subclass)
                                            <option
                                                value="{{ $subclass->id }}"
                                                data-class-id="{{ $class->id }}"
                                                @selected((string) old('catalog_subclass_id', request('catalog_subclass_id')) === (string) $subclass->id)
                                            >
                                                {{ $subclass->name }}
                                            </option>
                                        @endforeach
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('catalog_subclass_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label value="Preço de venda (R$)" />
                                <x-text-input
                                    id="product_price"
                                    name="price"
                                    x-model="price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="mt-1 block w-full"
                                    required
                                    :value="old('price', request('price'))"
                                />
                                <x-input-error :messages="$errors->get('price')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label value="Custo (R$) — não aparece na vitrine" />
                                <x-text-input
                                    id="product_cost_price"
                                    name="cost_price"
                                    x-model="cost"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="mt-1 block w-full"
                                    :value="old('cost_price', request('cost_price'))"
                                />
                                <x-input-error :messages="$errors->get('cost_price')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label value="Margem estimada" />
                                <div class="mt-1 h-10 flex items-center rounded-md border border-gray-300 px-3 text-gray-700 bg-gray-50">
                                    <span class="tabular-nums" x-text="margin + ' %'"></span>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <x-input-label value="Descrição" />
                                <textarea
                                    id="product_description"
                                    name="description"
                                    rows="5"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                >{{ old('description', request('description')) }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            </div>



                            <div id="pizza_sizes_box" class="md:col-span-2 hidden rounded-lg border border-amber-200 bg-amber-50 p-3">
                                <p class="text-sm font-medium text-amber-900">Tamanhos da pizza</p>
                                <p class="text-xs text-amber-800 mt-0.5">Preencha apenas os tamanhos que deseja vender.</p>

                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <x-input-label value="Broto (R$)" />
                                        <x-text-input
                                            name="sizes[broto]"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            inputmode="decimal"
                                            class="mt-1 block w-full"
                                            :value="old('sizes.broto', data_get(request('sizes'), 'broto'))"
                                        />
                                        <x-input-error :messages="$errors->get('sizes.broto')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label value="Normal (R$)" />
                                        <x-text-input
                                            name="sizes[normal]"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            inputmode="decimal"
                                            class="mt-1 block w-full"
                                            :value="old('sizes.normal', data_get(request('sizes'), 'normal'))"
                                        />
                                        <x-input-error :messages="$errors->get('sizes.normal')" class="mt-2" />
                                    </div>

                                    <div>
                                        <x-input-label value="Gigante (R$)" />
                                        <x-text-input
                                            name="sizes[gigante]"
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            inputmode="decimal"
                                            class="mt-1 block w-full"
                                            :value="old('sizes.gigante', data_get(request('sizes'), 'gigante'))"
                                        />
                                        <x-input-error :messages="$errors->get('sizes.gigante')" class="mt-2" />
                                    </div>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <label class="flex items-center gap-2">
                                    <input type="hidden" name="active" value="0">
                                    <x-checkbox name="active" checked />
                                    <span class="text-sm text-gray-700">Ativo (aparece na vitrine)</span>
                                </label>
                            </div>
                        </div>

                        {{-- Coluna direita (mídia / ações) --}}
                        <div class="lg:pl-2">
                            <div class="rounded-lg border border-dashed border-gray-300 p-3 lg:sticky lg:top-4">
                                <div class="aspect-square w-full overflow-hidden rounded-lg bg-gray-100">
                                    <img
                                        id="product_image_preview"
                                        src="{{ old('image_url', request('image_url')) ?: 'https://picsum.photos/seed/placeholder/640/640' }}"
                                        alt="Pré-visualização"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                        x-on:error="$event.target.src = 'https://picsum.photos/seed/placeholder/640/640'"
                                    >
                                </div>

                                <div class="mt-3">
                                    <x-input-label value="Upload de imagem" />
                                    <input
                                        id="product_image_file"
                                        type="file"
                                        name="image"
                                        accept="image/*"
                                        class="mt-1 block w-full text-sm file:mr-3 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-gray-50"
                                    >
                                    <x-input-error :messages="$errors->get('image')" class="mt-2" />
                                </div>

                                <div class="mt-3">
                                    <x-input-label value="ou URL da imagem" />
                                    <x-text-input
                                        id="product_image_url"
                                        name="image_url"
                                        type="text"
                                        class="mt-1 block w-full"
                                        placeholder="https://..."
                                        inputmode="url"
                                        autocomplete="off"
                                        :value="old('image_url', request('image_url'))"
                                    />
                                    <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
                                </div>
                            </div>

                            <div class="mt-4 flex flex-col xs:flex-row items-stretch xs:items-center gap-2">
                                <x-primary-button class="w-full xs:w-auto justify-center">Salvar produto</x-primary-button>
                                <a href="{{ route('adm.produtos.index', absolute: false) }}"
                                   class="w-full xs:w-auto inline-flex justify-center rounded-md border px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    Ver todos
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mt-4 overflow-hidden rounded-lg bg-slate-900 text-slate-100 shadow-sm sm:rounded-lg">
                <div class="border-b border-slate-700 px-4 py-3 sm:px-5">
                    <h3 class="text-base font-semibold">Relatório do envio</h3>
                    <p class="mt-1 text-sm text-slate-300">Este card mostra o retorno do cadastro para descobrir por que o produto não grava no banco.</p>
                </div>

                <div class="px-4 py-4 sm:px-5">
                    <div id="submission-report-empty" class="text-sm text-slate-300 @if(!empty($submissionReport)) hidden @endif">
                        Nenhum envio foi registrado ainda nesta tela.
                    </div>

                    <div id="submission-report-render" data-server-report='@json($submissionReport ?? null)' class="@if(empty($submissionReport)) hidden @endif space-y-3">
                        <div id="submission-report-summary" class="grid grid-cols-1 gap-4 lg:grid-cols-3"></div>

                        <div>
                            <p class="mb-2 text-sm font-medium text-slate-300">Detalhes completos</p>
                            <pre id="submission-report-json" class="overflow-x-auto rounded bg-slate-950 p-3 text-xs text-slate-100">@if(!empty($submissionReport)){{ json_encode($submissionReport, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}@endif</pre>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Dicas de toque para mobile (opcional, não exibido em telas grandes) --}}
            <p class="mt-3 text-xs text-gray-500 sm:hidden">
                Dica: toque nos campos para abrir o teclado numérico/decimal onde aplicável.
            </p>
        </div>
    </div>

    <script>
        (() => {
            const classSelect = document.getElementById('catalog_class_id');
            const subclassSelect = document.getElementById('catalog_subclass_id');
            const pizzaSizesBox = document.getElementById('pizza_sizes_box');
            const inputUrl = document.getElementById('product_image_url');
            const inputFile = document.getElementById('product_image_file');
            const preview = document.getElementById('product_image_preview');
            const form = document.getElementById('product-create-form');
            const reportEmpty = document.getElementById('submission-report-empty');
            const reportRender = document.getElementById('submission-report-render');
            const reportSummary = document.getElementById('submission-report-summary');
            const reportJson = document.getElementById('submission-report-json');
            const placeholder = 'https://picsum.photos/seed/placeholder/640/640';
            const reportStorageKey = 'adm.products.lastSubmissionReport';
            const serverReportRaw = reportRender?.dataset.serverReport ?? 'null';
            let serverReport = null;

            try {
                serverReport = JSON.parse(serverReportRaw);
            } catch (_) {
                serverReport = null;
            }

            if (!inputUrl || !preview) return;

            const normalizeUrl = (value) => {
                const raw = (value || '').trim();
                if (!raw) return '';
                if (/^www\./i.test(raw)) return `https://${raw}`;
                return raw;
            };

            const updatePreviewFromUrl = () => {
                const normalized = normalizeUrl(inputUrl.value);
                if (normalized !== '' && normalized !== inputUrl.value) {
                    inputUrl.value = normalized;
                }

                preview.src = normalized || placeholder;
            };

            inputUrl.addEventListener('input', updatePreviewFromUrl);
            inputUrl.addEventListener('paste', () => setTimeout(updatePreviewFromUrl, 0));
            inputUrl.addEventListener('blur', updatePreviewFromUrl);

            if (inputFile) {
                inputFile.addEventListener('change', (event) => {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    preview.src = URL.createObjectURL(file);
                });
            }

            preview.addEventListener('error', () => {
                preview.src = placeholder;
            });

            const syncCatalogControls = () => {
                if (!classSelect || !subclassSelect || !pizzaSizesBox) {
                    return;
                }

                const selectedClassId = classSelect.value;
                const selectedOption = classSelect.options[classSelect.selectedIndex];
                const selectedSlug = selectedOption?.dataset?.slug ?? '';

                Array.from(subclassSelect.options).forEach((option, index) => {
                    if (index === 0) {
                        option.hidden = false;
                        return;
                    }

                    const optionClassId = option.dataset.classId;
                    const visible = !!selectedClassId && optionClassId === selectedClassId;
                    option.hidden = !visible;

                    if (!visible && option.selected) {
                        subclassSelect.value = '';
                    }
                });

                pizzaSizesBox.classList.toggle('hidden', selectedSlug !== 'pizzas');
            };

            const escapeHtml = (value) => String(value ?? '-')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');

            const renderReport = (report) => {
                if (!report || !reportSummary || !reportJson || !reportEmpty || !reportRender) {
                    return;
                }

                reportEmpty.classList.add('hidden');
                reportRender.classList.remove('hidden');

                const reachable = report?.database?.status?.reachable;
                const pingError = report?.database?.status?.ping_error;

                reportSummary.innerHTML = `
                    <div class="space-y-2 text-sm">
                        <div><span class="text-slate-400">Status:</span> <strong>${escapeHtml(report.status ?? '-')}</strong></div>
                        <div><span class="text-slate-400">Data:</span> ${escapeHtml(report.timestamp ?? '-')}</div>
                        <div><span class="text-slate-400">Ambiente:</span> ${escapeHtml(report.environment ?? '-')}</div>
                        <div><span class="text-slate-400">URL:</span> ${escapeHtml(report.request?.url ?? '-')}</div>
                        <div><span class="text-slate-400">Método:</span> ${escapeHtml(report.request?.method ?? '-')}</div>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div><span class="text-slate-400">Organização:</span> ${escapeHtml(report.tenant?.organization_id ?? '-')}</div>
                        <div><span class="text-slate-400">Unidade:</span> ${escapeHtml(report.tenant?.unit_id ?? '-')}</div>
                        <div><span class="text-slate-400">Conexão:</span> ${escapeHtml(report.database?.connection ?? '-')}</div>
                        <div><span class="text-slate-400">Banco:</span> ${escapeHtml(report.database?.database ?? '-')}</div>
                        <div><span class="text-slate-400">Host:</span> ${escapeHtml(report.database?.host ?? '-')}:${escapeHtml(report.database?.port ?? '-')}</div>
                        <div><span class="text-slate-400">Banco acessível:</span> ${reachable === true ? 'sim' : reachable === false ? 'não' : '-'}</div>
                    </div>
                    <div class="space-y-2 text-sm">
                        ${report.message ? `<div><span class="text-slate-400">Mensagem:</span><div class="mt-1 rounded bg-slate-800 px-3 py-2 text-amber-200">${escapeHtml(report.message)}</div></div>` : ''}
                        ${pingError ? `<div><span class="text-slate-400">Erro de conexão:</span><div class="mt-1 rounded bg-slate-800 px-3 py-2 text-red-300">${escapeHtml(pingError)}</div></div>` : ''}
                    </div>
                `;

                reportJson.textContent = JSON.stringify(report, null, 2);
            };

            const buildBrowserReport = () => {
                if (!form) {
                    return null;
                }

                const formData = new FormData(form);
                const payload = {};

                for (const [key, value] of formData.entries()) {
                    if (key === '_token') {
                        continue;
                    }

                    if (value instanceof File) {
                        payload[key] = value.name ? {
                            name: value.name,
                            size: value.size,
                            type: value.type,
                        } : null;
                        continue;
                    }

                    payload[key] = value;
                }

                return {
                    timestamp: new Date().toLocaleString('pt-BR'),
                    status: 'enviado pelo navegador; aguardando resposta do servidor',
                    environment: 'browser',
                    request: {
                        url: window.location.href,
                        method: form.method || 'POST',
                        action: form.action,
                        payload,
                    },
                };
            };

            if (classSelect) {
                classSelect.addEventListener('change', syncCatalogControls);
                syncCatalogControls();
            }

            if (form) {
                form.addEventListener('submit', () => {
                    const report = buildBrowserReport();

                    if (report) {
                        localStorage.setItem(reportStorageKey, JSON.stringify(report));
                        renderReport(report);
                    }
                });
            }

            if (serverReport) {
                localStorage.setItem(reportStorageKey, JSON.stringify(serverReport));
                renderReport(serverReport);
            } else {
                const storedReport = localStorage.getItem(reportStorageKey);

                if (storedReport) {
                    try {
                        renderReport(JSON.parse(storedReport));
                    } catch (_) {
                        localStorage.removeItem(reportStorageKey);
                    }
                }
            }

            updatePreviewFromUrl();
        })();
    </script>
</x-app-layout>
