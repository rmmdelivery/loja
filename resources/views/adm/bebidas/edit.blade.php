<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap gap-2 items-center justify-between sm:gap-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold text-lg sm:text-xl text-gray-800 leading-tight">
                    Editar bebida
                </h2>
                <p class="mt-0.5 hidden xs:block text-[10px] sm:text-xs text-gray-500">
                    resources\views\adm\bebidas\edit.blade.php
                </p>
            </div>

            <div class="w-full xs:w-auto">
                <a href="{{ route('adm.bebidas.index') }}"
                   class="w-full xs:w-auto inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50">
                    Voltar ao catálogo
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="mx-auto w-full max-w-6xl px-3 sm:px-4 lg:px-6">
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-5">
                    @if (session('success') || session('status'))
                        <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3 border border-green-200">
                            {{ session('success') ?? session('status') }}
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

                    <form method="POST" action="{{ route('adm.bebidas.update', $bebida) }}" enctype="multipart/form-data" data-smart-volume-form="edit-beverage" class="form-mobile">
                        @csrf @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- Marca --}}
                            <div>
                                <x-input-label value="Marca" />
                                <x-text-input
                                    name="brand"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: Coca-Cola"
                                    required
                                    autocorrect="off"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    :value="old('brand', $bebida->brand)"
                                />
                                <x-input-error :messages="$errors->get('brand')" class="mt-2" />
                            </div>

                            {{-- Sabor/Nome --}}
                            <div>
                                <x-input-label value="Sabor/Produto" />
                                <x-text-input
                                    name="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: Fanta Laranja"
                                    required
                                    autocorrect="off"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    :value="old('name', $bebida->name)"
                                />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            {{-- Tipo de Garrafa --}}
                            <div>
                                <x-input-label value="Tipo de embalagem (opcional)" />
                                <select name="package_type" class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0" data-package-type>
                                    <option value="">Selecione</option>
                                    <option value="lata" @selected(old('package_type', $bebida->package_type) === 'lata')>Lata</option>
                                    <option value="garrafa" @selected(old('package_type', $bebida->package_type) === 'garrafa')>Garrafa</option>
                                    <option value="long_neck" @selected(old('package_type', $bebida->package_type) === 'long_neck')>Long neck</option>
                                    <option value="pet" @selected(old('package_type', $bebida->package_type) === 'pet')>Garrafa PET</option>
                                </select>
                                <x-input-error :messages="$errors->get('package_type')" class="mt-2" />
                            </div>

                            {{-- Volume --}}
                            <div>
                                <x-input-label value="Volume (ml)" />
                                <div class="mt-1 grid grid-cols-1 gap-2 sm:grid-cols-[minmax(0,1fr)_120px]">
                                    <x-text-input
                                        type="number"
                                        min="0.01"
                                        step="1"
                                        inputmode="decimal"
                                        class="block w-full"
                                        placeholder="Ex.: 350"
                                        data-volume-value
                                    />
                                    <select class="rounded-md border-gray-300 focus:border-gray-400 focus:ring-0" data-volume-unit>
                                        <option value="ml">ml</option>
                                        <option value="l">litros</option>
                                    </select>
                                </div>
                                <input type="hidden" name="volume_ml" value="{{ old('volume_ml', $bebida->volume_ml) }}" data-volume-ml>
                                <p class="mt-1 text-xs text-gray-500" data-volume-help></p>
                                <div class="mt-2 flex flex-wrap gap-2" data-volume-presets></div>
                                <x-input-error :messages="$errors->get('volume_ml')" class="mt-2" />
                            </div>

                            {{-- SKU --}}
                            <div>
                                <x-input-label value="SKU (opcional)" />
                                <x-text-input
                                    name="sku"
                                    type="text"
                                    class="mt-1 block w-full"
                                    placeholder="Ex.: BEB-001"
                                    :value="old('sku', $bebida->sku)"
                                />
                                <x-input-error :messages="$errors->get('sku')" class="mt-2" />
                            </div>

                            {{-- Preço --}}
                            <div>
                                <x-input-label value="Preço de venda (R$)" />
                                <x-text-input
                                    name="price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="mt-1 block w-full"
                                    required
                                    :value="old('price', $bebida->price)"
                                />
                                <x-input-error :messages="$errors->get('price')" class="mt-2" />
                            </div>

                            {{-- Descrição --}}
                            <div class="md:col-span-2">
                                <x-input-label value="Descrição" />
                                <textarea
                                    name="description"
                                    rows="4"
                                    class="mt-1 block w-full rounded-md border-gray-300 focus:border-gray-400 focus:ring-0"
                                >{{ old('description', $bebida->description) }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            </div>

                            {{-- Imagem Atual --}}
                            @if ($bebida->image_path || $bebida->image_url)
                                <div class="md:col-span-2">
                                    <x-input-label value="Imagem atual" />
                                    <div class="mt-2">
                                        <img src="{{ $bebida->cover_url }}" alt="" class="h-32 w-32 rounded border object-cover">
                                    </div>
                                </div>
                            @endif

                            {{-- Imagem da Garrafa/Lata --}}
                            <div class="md:col-span-2">
                                <x-input-label value="Alterar imagem (arquivo ou URL)" />
                                <div class="mt-1 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="text-sm text-gray-600">Arquivo</label>
                                        <input
                                            name="image"
                                            type="file"
                                            accept="image/*"
                                            id="beverage_image_file"
                                            class="mt-1 block w-full rounded-md border-gray-300 file:mr-3 file:rounded-md file:border file:border-gray-300 file:bg-white file:px-3 file:py-2 file:text-sm"
                                        />
                                        <p class="mt-1 text-xs text-gray-500">
                                            A imagem será redimensionada para 1254x1254 pixels automaticamente
                                        </p>
                                    </div>
                                    <div>
                                        <label class="text-sm text-gray-600">URL</label>
                                        <x-text-input
                                            name="image_url"
                                            type="url"
                                            id="beverage_image_url"
                                            class="mt-1 block w-full"
                                            placeholder="https://exemplo.com/imagem.jpg"
                                            :value="old('image_url', $bebida->image_url)"
                                        />
                                    </div>
                                </div>
                                <x-input-error :messages="$errors->get('image')" class="mt-2" />
                                <x-input-error :messages="$errors->get('image_url')" class="mt-2" />
                            </div>

                            {{-- Ativo --}}
                            <div class="md:col-span-2">
                                <label class="inline-flex items-center gap-2">
                                    <input type="hidden" name="active" value="0">
                                    <input
                                        type="checkbox"
                                        name="active"
                                        value="1"
                                        class="rounded border-gray-300"
                                        @checked(old('active', $bebida->active))
                                    >
                                    <span class="text-sm text-gray-700">Ativa no catálogo</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-6 form-actions">
                            <x-primary-button>Salvar alterações</x-primary-button>
                            <a href="{{ route('adm.bebidas.index') }}"
                               class="inline-flex min-h-11 w-full items-center justify-center rounded-md border px-3 py-2 text-sm font-medium hover:bg-gray-50 sm:w-auto">
                                Cancelar
                            </a>
                        </div>
                    </form>

                    {{-- Formulário de delete separado --}}
                    <div class="mt-6 border-t pt-6">
                        <p class="text-sm font-medium text-gray-700 mb-3">Zona de perigo</p>
                        <form method="POST" action="{{ route('adm.bebidas.destroy', $bebida) }}"
                              onsubmit="return confirm('Tem certeza que deseja REMOVER esta bebida? Esta ação não pode ser desfeita.');">
                            @csrf @method('DELETE')
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white hover:bg-red-700 sm:w-auto">
                                Remover bebida
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
(() => {
    const form = document.querySelector('[data-smart-volume-form="edit-beverage"]');
    if (!form) return;

    const packageSelect = form.querySelector('[data-package-type]');
    const valueInput = form.querySelector('[data-volume-value]');
    const unitSelect = form.querySelector('[data-volume-unit]');
    const hiddenMlInput = form.querySelector('[data-volume-ml]');
    const helpText = form.querySelector('[data-volume-help]');
    const presetsContainer = form.querySelector('[data-volume-presets]');

    if (!packageSelect || !valueInput || !unitSelect || !hiddenMlInput || !helpText || !presetsContainer) return;

    const defaultUnitByPackage = {
        lata: 'ml',
        long_neck: 'ml',
        garrafa: 'l',
        pet: 'l',
        vidro: 'ml',
        outro: 'ml',
        '': 'ml',
    };

    const hintByPackage = {
        lata: 'Para lata, normalmente usamos ml (ex.: 350 ml).',
        long_neck: 'Long neck costuma ser em ml (ex.: 355 ml).',
        garrafa: 'Para garrafa, sugerimos litros (ex.: 2 ou 1.5).',
        pet: 'Para garrafa PET, sugerimos litros (ex.: 2 ou 1.5).',
        vidro: 'Vidro costuma variar bastante, ml funciona melhor (ex.: 200 ml).',
        outro: 'Escolha a unidade que fizer mais sentido para o produto.',
        '': 'Escolha o tipo de embalagem para sugerirmos a melhor unidade.',
    };

    const presetByPackage = {
        lata: [
            { value: 269, unit: 'ml', label: '269 ml' },
            { value: 350, unit: 'ml', label: '350 ml' },
            { value: 473, unit: 'ml', label: '473 ml' },
        ],
        long_neck: [
            { value: 275, unit: 'ml', label: '275 ml' },
            { value: 330, unit: 'ml', label: '330 ml' },
            { value: 355, unit: 'ml', label: '355 ml' },
        ],
        garrafa: [
            { value: 600, unit: 'ml', label: '600 ml' },
            { value: 1, unit: 'l', label: '1L' },
            { value: 1.5, unit: 'l', label: '1.5L' },
            { value: 2, unit: 'l', label: '2L' },
        ],
        pet: [
            { value: 1, unit: 'l', label: '1L' },
            { value: 1.5, unit: 'l', label: '1.5L' },
            { value: 2, unit: 'l', label: '2L' },
            { value: 3, unit: 'l', label: '3L' },
        ],
        vidro: [
            { value: 200, unit: 'ml', label: '200 ml' },
            { value: 290, unit: 'ml', label: '290 ml' },
            { value: 600, unit: 'ml', label: '600 ml' },
            { value: 1, unit: 'l', label: '1L' },
        ],
        outro: [
            { value: 350, unit: 'ml', label: '350 ml' },
            { value: 600, unit: 'ml', label: '600 ml' },
            { value: 1, unit: 'l', label: '1L' },
            { value: 1.5, unit: 'l', label: '1.5L' },
            { value: 2, unit: 'l', label: '2L' },
        ],
        '': [
            { value: 350, unit: 'ml', label: '350 ml' },
            { value: 600, unit: 'ml', label: '600 ml' },
            { value: 1, unit: 'l', label: '1L' },
            { value: 1.5, unit: 'l', label: '1.5L' },
            { value: 2, unit: 'l', label: '2L' },
        ],
    };

    function parseNumber(value) {
        const normalized = String(value || '').replace(',', '.').trim();
        const parsed = Number(normalized);
        return Number.isFinite(parsed) ? parsed : null;
    }

    function inferUnit(packageType, volumeMl) {
        if ((packageType === 'garrafa' || packageType === 'pet') && Number(volumeMl || 0) >= 1000) {
            return 'l';
        }

        return defaultUnitByPackage[packageType] || 'ml';
    }

    function formatDisplayFromMl(volumeMl, unit) {
        if (!Number.isFinite(volumeMl) || volumeMl <= 0) {
            return '';
        }

        const converted = unit === 'l' ? volumeMl / 1000 : volumeMl;
        return Number.isInteger(converted) ? String(converted) : String(Number(converted.toFixed(2)));
    }

    function applyUnitConstraints() {
        const isLiter = unitSelect.value === 'l';
        valueInput.step = isLiter ? '0.01' : '1';
        valueInput.min = isLiter ? '0.1' : '1';
        valueInput.max = isLiter ? '10' : '10000';
        valueInput.placeholder = isLiter ? 'Ex.: 2 ou 1.5' : 'Ex.: 350';
    }

    function syncHiddenMl() {
        const displayValue = parseNumber(valueInput.value);

        if (displayValue === null || displayValue <= 0) {
            hiddenMlInput.value = '';
            return;
        }

        const mlValue = unitSelect.value === 'l'
            ? Math.round(displayValue * 1000)
            : Math.round(displayValue);

        hiddenMlInput.value = String(mlValue);
    }

    function presetToMl(preset) {
        return preset.unit === 'l'
            ? Math.round(Number(preset.value) * 1000)
            : Math.round(Number(preset.value));
    }

    function renderPresetButtons() {
        const packageType = String(packageSelect.value || '');
        const presets = presetByPackage[packageType] || presetByPackage[''];
        const currentMl = parseNumber(hiddenMlInput.value);

        presetsContainer.innerHTML = '';

        presets.forEach((preset) => {
            const btn = document.createElement('button');
            const presetMl = presetToMl(preset);
            const isActive = Number(currentMl || 0) === presetMl;

            btn.type = 'button';
            btn.textContent = preset.label;
            btn.className = [
                'rounded-full border px-2.5 py-1 text-xs font-semibold transition',
                isActive
                    ? 'border-orange-500 bg-orange-50 text-orange-700'
                    : 'border-gray-300 bg-white text-gray-700 hover:border-orange-300 hover:text-orange-700',
            ].join(' ');

            btn.addEventListener('click', () => {
                unitSelect.value = preset.unit;
                applyUnitConstraints();
                valueInput.value = String(preset.value);
                syncHiddenMl();
                renderPresetButtons();
            });

            presetsContainer.appendChild(btn);
        });
    }

    function updateHelp() {
        helpText.textContent = hintByPackage[String(packageSelect.value || '')] || hintByPackage[''];
    }

    function setUnitByPackage() {
        const currentMl = parseNumber(hiddenMlInput.value);
        const nextUnit = inferUnit(String(packageSelect.value || ''), currentMl);
        unitSelect.value = nextUnit;
        applyUnitConstraints();
        valueInput.value = formatDisplayFromMl(currentMl, nextUnit);
        renderPresetButtons();
    }

    const initialMl = parseNumber(hiddenMlInput.value);
    const initialUnit = inferUnit(String(packageSelect.value || ''), initialMl);
    unitSelect.value = initialUnit;
    applyUnitConstraints();
    valueInput.value = formatDisplayFromMl(initialMl, initialUnit);
    updateHelp();
    renderPresetButtons();

    packageSelect.addEventListener('change', () => {
        setUnitByPackage();
        updateHelp();
    });

    unitSelect.addEventListener('change', () => {
        applyUnitConstraints();
        const currentMl = parseNumber(hiddenMlInput.value);
        valueInput.value = formatDisplayFromMl(currentMl, unitSelect.value);
        syncHiddenMl();
        renderPresetButtons();
    });

    valueInput.addEventListener('input', () => {
        if (unitSelect.value === 'ml') {
            const val = parseNumber(valueInput.value);
            if (val !== null && val > 999) {
                const liters = Number((val / 1000).toFixed(3)).toString();
                unitSelect.value = 'l';
                applyUnitConstraints();
                valueInput.value = liters;
                hiddenMlInput.value = String(Math.round(val));
                renderPresetButtons();
                return;
            }
        }
        syncHiddenMl();
        renderPresetButtons();
    });

    form.addEventListener('submit', () => {
        syncHiddenMl();
    });
})();

// Image resizer script
(() => {
    const fileInput = document.getElementById('beverage_image_file');
    const urlInput = document.getElementById('beverage_image_url');

    if (!fileInput || !urlInput) {
        return;
    }

    const TARGET_SIZE = 1254;
    const QUALITY = 0.85;

    /**
     * Redimensiona uma imagem mantendo a proporção
     */
    function resizeImage(file) {
        return new Promise((resolve) => {
            const reader = new FileReader();
            reader.onload = (event) => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement('canvas');
                    const ctx = canvas.getContext('2d');

                    if (!ctx) {
                        resolve(file);
                        return;
                    }

                    // Calcula o novo tamanho mantendo proporção
                    const { width, height } = img;
                    const ratio = width / height;

                    let newWidth = TARGET_SIZE;
                    let newHeight = TARGET_SIZE;

                    if (ratio > 1) {
                        newHeight = Math.round(TARGET_SIZE / ratio);
                    } else {
                        newWidth = Math.round(TARGET_SIZE * ratio);
                    }

                    canvas.width = TARGET_SIZE;
                    canvas.height = TARGET_SIZE;

                    // Desenha imagem centralizada no canvas
                    const offsetX = (TARGET_SIZE - newWidth) / 2;
                    const offsetY = (TARGET_SIZE - newHeight) / 2;

                    const outputType = 'image/webp';
                    const outputExtension = 'webp';
                    const outputName = file.name.replace(/\.[^.]+$/, '') + '.' + outputExtension;

                    // Desenha a imagem redimensionada e centralizada
                    ctx.drawImage(img, offsetX, offsetY, newWidth, newHeight);

                    // Converte para blob
                    canvas.toBlob(
                        (blob) => {
                            if (blob) {
                                // Cria um novo arquivo com a imagem redimensionada
                                const resizedFile = new File([blob], outputName, { type: outputType });
                                resolve(resizedFile);
                            } else {
                                resolve(file);
                            }
                        },
                        outputType,
                        QUALITY
                    );
                };
                img.onerror = () => {
                    resolve(file);
                };
                img.src = String(event.target?.result || '');
            };
            reader.onerror = () => {
                resolve(file);
            };
            reader.readAsDataURL(file);
        });
    }

    fileInput.addEventListener('change', async () => {
        const [file] = fileInput.files || [];

        if (!file) {
            return;
        }

        // Redimensiona a imagem
        const resizedFile = await resizeImage(file);

        // Cria um DataTransfer para atualizar o FileList
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(resizedFile);
        fileInput.files = dataTransfer.files;
    });
})();
</script>
