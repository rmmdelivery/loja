<x-app-layout>

    <div class="py-0.5 overflow-x-hidden">
        <div class="mx-auto w-full max-w-7xl px-3 sm:px-4 lg:px-5 overflow-x-hidden">
            <div class="rounded-md border border-gray-200 bg-white">
                <div class="p-2">
                    @if ($errors->any())
                        <div class="mb-2 rounded bg-red-50 text-red-800 px-3 py-2 text-xs border border-red-200">
                            <ul class="list-disc ms-5 space-y-0.5">
                                @foreach ($errors->all() as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('adm.bebidas.store') }}" enctype="multipart/form-data" data-smart-volume-form="create-beverage" class="form-mobile">
                        @csrf

                        <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                            {{-- Marca --}}
                            <div>
                                <x-input-label value="Marca" class="mb-1 text-xs font-medium" />
                                <x-text-input
                                    name="brand"
                                    type="text"
                                    class="mt-0 block h-9 w-full px-2.5 text-sm"
                                    placeholder="Ex.: Coca-Cola"
                                    required
                                    autocorrect="off"
                                    spellcheck="false"
                                    :value="old('brand')"
                                />
                                <x-input-error :messages="$errors->get('brand')" class="mt-1 text-xs" />
                            </div>

                            {{-- Sabor/Nome --}}
                            <div>
                                <x-input-label value="Sabor/Produto" class="mb-1 text-xs font-medium" />
                                <x-text-input
                                    name="name"
                                    type="text"
                                    class="mt-0 block h-9 w-full px-2.5 text-sm"
                                    placeholder="Ex.: Fanta Laranja"
                                    required
                                    autocorrect="off"
                                    spellcheck="false"
                                    :value="old('name')"
                                />
                                <x-input-error :messages="$errors->get('name')" class="mt-1 text-xs" />
                            </div>

                            {{-- Tipo de Garrafa --}}
                            <div>
                                <x-input-label value="Tipo de embalagem (opcional)" class="mb-1 text-xs font-medium" />
                                <select name="package_type" class="mt-0 block h-9 w-full rounded border-gray-300 px-2 text-sm focus:border-gray-400 focus:ring-0" data-package-type>
                                    <option value="">Selecione</option>
                                    <option value="lata" @selected(old('package_type') === 'lata')>Lata</option>
                                    <option value="garrafa" @selected(old('package_type') === 'garrafa')>Garrafa</option>
                                    <option value="long_neck" @selected(old('package_type') === 'long_neck')>Long neck</option>
                                    <option value="pet" @selected(old('package_type') === 'pet')>Garrafa PET</option>
                                </select>
                                <x-input-error :messages="$errors->get('package_type')" class="mt-1 text-xs" />
                            </div>

                            {{-- Volume --}}
                            <div>
                                <x-input-label value="Volume (ml)" class="mb-1 text-xs font-medium" />
                                <div class="mt-0 grid grid-cols-1 gap-1.5 sm:grid-cols-[minmax(0,1fr)_104px]">
                                    <x-text-input
                                        type="number"
                                        min="0.01"
                                        step="1"
                                        inputmode="decimal"
                                        class="block h-9 w-full px-2.5 text-sm"
                                        placeholder="Ex.: 350"
                                        data-volume-value
                                    />
                                    <select class="h-9 rounded border-gray-300 px-2 text-sm focus:border-gray-400 focus:ring-0" data-volume-unit>
                                        <option value="ml">ml</option>
                                        <option value="l">litros</option>
                                    </select>
                                </div>
                                <input type="hidden" name="volume_ml" value="{{ old('volume_ml') }}" data-volume-ml>
                                <p class="mt-0.5 text-[11px] leading-tight text-gray-500" data-volume-help></p>
                                <div class="mt-1 flex flex-wrap gap-1.5" data-volume-presets></div>
                                <x-input-error :messages="$errors->get('volume_ml')" class="mt-1 text-xs" />
                            </div>

                            {{-- SKU --}}
                            <div>
                                <x-input-label value="SKU (opcional)" class="mb-1 text-xs font-medium" />
                                <x-text-input
                                    name="sku"
                                    type="text"
                                    class="mt-0 block h-9 w-full px-2.5 text-sm"
                                    placeholder="Ex.: BEB-001"
                                    :value="old('sku')"
                                />
                                <x-input-error :messages="$errors->get('sku')" class="mt-1 text-xs" />
                            </div>

                            {{-- Preço --}}
                            <div>
                                <x-input-label value="Preço de venda (R$)" class="mb-1 text-xs font-medium" />
                                <x-text-input
                                    name="price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    inputmode="decimal"
                                    class="mt-0 block h-9 w-full px-2.5 text-sm"
                                    required
                                    :value="old('price')"
                                />
                                <x-input-error :messages="$errors->get('price')" class="mt-1 text-xs" />
                            </div>

                            {{-- Descrição --}}
                            <div class="md:col-span-2">
                                <x-input-label value="Descrição" class="mb-1 text-xs font-medium" />
                                <textarea
                                    name="description"
                                    rows="3"
                                    class="mt-0 block min-h-[80px] w-full rounded border-gray-300 px-2 py-1.5 text-sm focus:border-gray-400 focus:ring-0"
                                >{{ old('description') }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-1 text-xs" />
                            </div>

                            {{-- Imagem da Garrafa/Lata --}}
                            <div class="md:col-span-2">
                                <x-input-label value="Imagem (arquivo ou URL)" class="mb-1 text-xs font-medium" />
                                <div class="mt-0 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <label class="mb-1 block text-xs font-medium text-gray-600">Arquivo</label>
                                        <input
                                            name="image"
                                            type="file"
                                            accept="image/*"
                                            id="beverage_image_file_create"
                                            class="mt-0 block w-full rounded border-gray-300 text-sm file:mr-2 file:rounded file:border file:border-gray-300 file:bg-white file:px-2.5 file:py-1.5 file:text-xs"
                                        />
                                        <p class="mt-0.5 text-[11px] leading-tight text-gray-500">
                                            A imagem será redimensionada para 1254x1254 pixels automaticamente
                                        </p>
                                    </div>
                                    <div class="space-y-2">
                                        <label class="mb-1 block text-xs font-medium text-gray-600">URL</label>
                                        <x-text-input
                                            name="image_url"
                                            type="url"
                                            class="mt-0 block h-9 w-full px-2.5 text-sm"
                                            placeholder="https://exemplo.com/imagem.jpg"
                                            :value="old('image_url')"
                                        />
                                    </div>
                                </div>
                                <x-input-error :messages="$errors->get('image')" class="mt-1 text-xs" />
                                <x-input-error :messages="$errors->get('image_url')" class="mt-1 text-xs" />
                            </div>

                            {{-- Ativo --}}
                            <div class="md:col-span-2">
                                <label class="inline-flex items-center gap-1.5">
                                    <input type="hidden" name="active" value="0">
                                    <input
                                        type="checkbox"
                                        name="active"
                                        value="1"
                                        class="rounded border-gray-300"
                                        @checked(old('active', true))
                                    >
                                    <span class="text-xs font-medium text-gray-700">Ativa no catálogo</span>
                                </label>
                            </div>
                        </div>

                        <div class="mt-2 form-actions">
                            <x-primary-button class="h-8 px-2.5 text-xs">Criar bebida</x-primary-button>
                            <a href="{{ route('adm.bebidas.index') }}"
                               class="inline-flex h-8 w-full items-center justify-center rounded border px-2.5 text-xs font-medium hover:bg-gray-50 sm:w-auto">
                                Cancelar
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
(() => {
    const form = document.querySelector('[data-smart-volume-form="create-beverage"]');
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
                'inline-flex h-6 items-center rounded-full border px-2 text-[11px] font-medium transition',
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
    const fileInput = document.getElementById('beverage_image_file_create');

    if (!fileInput) {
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
