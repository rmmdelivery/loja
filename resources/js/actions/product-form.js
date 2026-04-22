export function initProductForm(rootSelector) {
    const root = document.querySelector(rootSelector);
    if (!root) {
        return null;
    }

    const classSelect = root.querySelector('#catalog_class_id');
    const subclassSelect = root.querySelector('#catalog_subclass_id');
    const pizzaSizesBox = root.querySelector('#pizza_sizes_box');
    const inputUrl = root.querySelector('#product_image_url');
    const inputFile = root.querySelector('#product_image_file');
    const preview = root.querySelector('#product_image_preview');
    const placeholder = 'https://picsum.photos/seed/placeholder/640/640';
    const initialPreviewSrc = (preview?.getAttribute('src') || '').trim();

    const normalizeUrl = (value) => {
        const raw = (value || '').trim();
        if (!raw) return '';
        if (/^www\./i.test(raw)) return `https://${raw}`;
        return raw;
    };

    const updatePreviewFromUrl = () => {
        if (!inputUrl || !preview) {
            return;
        }

        const normalized = normalizeUrl(inputUrl.value);
        if (normalized !== '' && normalized !== inputUrl.value) {
            inputUrl.value = normalized;
        }

        if (normalized === '') {
            const hasFileSelected = Boolean(inputFile?.files?.[0]);

            if (!hasFileSelected && initialPreviewSrc !== '' && initialPreviewSrc !== placeholder) {
                preview.src = initialPreviewSrc;
                return;
            }

            preview.src = placeholder;
            return;
        }

        preview.src = normalized;
    };

    if (inputUrl) {
        inputUrl.addEventListener('input', updatePreviewFromUrl);
        inputUrl.addEventListener('paste', () => setTimeout(updatePreviewFromUrl, 0));
        inputUrl.addEventListener('blur', updatePreviewFromUrl);
    }

    if (inputFile && preview) {
        inputFile.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file) return;
            preview.src = URL.createObjectURL(file);
        });
    }

    if (preview) {
        preview.addEventListener('error', () => {
            preview.src = placeholder;
        });
    }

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

        pizzaSizesBox.classList.toggle('hidden', selectedSlug === '' || selectedSlug === 'bebidas');
    };

    if (classSelect) {
        classSelect.addEventListener('change', syncCatalogControls);
        syncCatalogControls();
    }

    if (inputUrl && preview) {
        updatePreviewFromUrl();
    }

    return {
        root,
        classSelect,
        subclassSelect,
        pizzaSizesBox,
        inputUrl,
        inputFile,
        preview,
        placeholder,
        normalizeUrl,
        updatePreviewFromUrl,
        syncCatalogControls,
    };
}
