import { initProductForm } from './product-form';

const TARGET_SIZE = 1254;
const QUALITY = 0.85;

function setLoading(btn, labelEl, spinnerEl, loading) {
    if (!btn) return;
    btn.disabled = loading;
    labelEl?.classList.toggle('opacity-50', loading);
    spinnerEl?.classList.toggle('hidden', !loading);
}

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

                const offsetX = (TARGET_SIZE - newWidth) / 2;
                const offsetY = (TARGET_SIZE - newHeight) / 2;

                const outputType = ['image/png', 'image/webp'].includes(file.type)
                    ? 'image/webp'
                    : 'image/jpeg';
                const outputExtension = outputType === 'image/webp' ? 'webp' : 'jpg';
                const outputName = file.name.replace(/\.[^.]+$/, '') + '.' + outputExtension;

                ctx.drawImage(img, offsetX, offsetY, newWidth, newHeight);

                canvas.toBlob(
                    (blob) => {
                        if (blob) {
                            resolve(new File([blob], outputName, { type: outputType }));
                        } else {
                            resolve(file);
                        }
                    },
                    outputType,
                    outputType === 'image/webp' ? 0.8 : QUALITY
                );
            };
            img.onerror = () => resolve(file);
            img.src = String(event.target?.result || '');
        };
        reader.onerror = () => resolve(file);
        reader.readAsDataURL(file);
    });
}

export function initProductEditPage() {
    const form = initProductForm('[data-product-edit-page]');

    const root = document.querySelector('[data-product-edit-page]');
    if (!root) {
        return;
    }

    const preview = root.querySelector('#product_image_preview');
    const fileInput = root.querySelector('#product_image_file');
    const urlInput = root.querySelector('#product_image_url');
    const sourceInput = root.querySelector('#product_image_source');
    const editForm = root.querySelector('#product-edit-form');
    const submitBtn = root.querySelector('#product-submit-btn') || root.querySelector('#product-edit-submit-btn');
    const submitLabel = root.querySelector('#product-submit-label') || root.querySelector('#product-edit-submit-label');
    const submitSpinner = root.querySelector('#product-submit-spinner') || root.querySelector('#product-edit-submit-spinner');
    const submitBtnMobile = document.querySelector('#product-submit-btn-mobile') || root.querySelector('#product-submit-btn-mobile') || root.querySelector('#product-edit-submit-btn-mobile');
    const submitLabelMobile = document.querySelector('#product-submit-label-mobile') || root.querySelector('#product-submit-label-mobile') || root.querySelector('#product-edit-submit-label-mobile');
    const submitSpinnerMobile = document.querySelector('#product-submit-spinner-mobile') || root.querySelector('#product-submit-spinner-mobile') || root.querySelector('#product-edit-submit-spinner-mobile');
    const mobileSuccessFeedback = document.querySelector('#product-edit-feedback-mobile') || root.querySelector('#product-edit-feedback-mobile');
    const placeholder = 'https://picsum.photos/seed/placeholder/640/640';

    if (mobileSuccessFeedback) {
        window.setTimeout(() => {
            mobileSuccessFeedback.classList.add('hidden');
        }, 3000);
    }

    if (editForm) {
        editForm.addEventListener('submit', () => {
            setLoading(submitBtn, submitLabel, submitSpinner, true);
            setLoading(submitBtnMobile, submitLabelMobile, submitSpinnerMobile, true);
        });
    }

    if (fileInput && sourceInput && preview) {
        fileInput.addEventListener('change', async () => {
            const [file] = fileInput.files || [];

            if (!file) {
                return;
            }

            sourceInput.value = 'upload';

            const resizedFile = await resizeImage(file);

            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(resizedFile);
            fileInput.files = dataTransfer.files;

            const reader = new FileReader();
            reader.onload = (event) => {
                preview.src = String(event.target?.result || placeholder);
            };
            reader.readAsDataURL(resizedFile);
        });
    }

    if (urlInput && sourceInput) {
        urlInput.addEventListener('input', () => {
            const value = urlInput.value.trim();

            if (value === '') {
                if (sourceInput.value === 'url' && preview) {
                    preview.src = (form?.placeholder ?? placeholder);
                }
                return;
            }

            sourceInput.value = 'url';
        });
    }
}
