import { initProductForm } from './product-form';

const TARGET_SIZE = 1254;
const QUALITY = 0.85;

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

                const outputType = ['image/png', 'image/webp'].includes(file.type) ? 'image/webp' : 'image/jpeg';
                const outputExtension = outputType === 'image/webp' ? 'webp' : 'jpg';
                const outputName = file.name.replace(/\.[^.]+$/, '') + '.' + outputExtension;

                ctx.drawImage(img, offsetX, offsetY, newWidth, newHeight);

                canvas.toBlob(
                    (blob) => resolve(blob ? new File([blob], outputName, { type: outputType }) : file),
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

function initImageHandlers(root) {
    const preview = root.querySelector('#product_image_preview');
    const fileInput = root.querySelector('#product_image_file');
    const urlInput = root.querySelector('#product_image_url');
    const sourceInput = root.querySelector('#product_image_source');
    const placeholder = 'https://picsum.photos/seed/placeholder/640/640';
    const initialPreview = (preview?.getAttribute('src') || '').trim() || placeholder;

    if (fileInput && sourceInput && preview) {
        fileInput.addEventListener('change', async () => {
            const [file] = fileInput.files || [];
            if (!file) return;

            sourceInput.value = 'upload';
            const resized = await resizeImage(file);
            const dt = new DataTransfer();
            dt.items.add(resized);
            fileInput.files = dt.files;

            const reader = new FileReader();
            reader.onload = (e) => { preview.src = String(e.target?.result || placeholder); };
            reader.readAsDataURL(resized);
        });
    }

    if (urlInput && sourceInput && preview) {
        urlInput.addEventListener('input', () => {
            const value = urlInput.value.trim();
            if (value === '') {
                if (sourceInput.value === 'url') preview.src = initialPreview;
                return;
            }
            sourceInput.value = 'url';
            preview.src = value;
        });
    }

    if (preview) {
        preview.addEventListener('error', () => { preview.src = placeholder; });
    }
}

function showFeedback(feedbackEl, type, html, options = {}) {
    if (!feedbackEl) return;
    const { scroll = true, prominent = false } = options;
    const colors = type === 'success'
        ? 'bg-green-50 text-green-800 border-green-200'
        : 'bg-red-50 text-red-800 border-red-200';
    const prominentColors = type === 'success'
        ? 'bg-green-600 text-white border-green-700 ring-2 ring-green-300/70 font-semibold'
        : 'bg-red-600 text-white border-red-700 ring-2 ring-red-300/70 font-semibold';
    feedbackEl.className = `rounded-lg px-4 py-3 border shadow-lg ${prominent ? prominentColors : colors}`;
    feedbackEl.innerHTML = html;
    feedbackEl.classList.remove('hidden');
    if (scroll) {
        feedbackEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function clearFieldErrors(form) {
    form.querySelectorAll('[data-field-error]').forEach((el) => { el.textContent = ''; });
    form.querySelectorAll('[data-field-error-generated="true"]').forEach((el) => el.remove());
}

function normalizeFieldName(field) {
    if (!field || !field.includes('.')) {
        return field;
    }

    const [first, ...rest] = field.split('.');
    return `${first}${rest.map((part) => `[${part}]`).join('')}`;
}

function findInputByName(form, name) {
    return Array.from(form.elements).find((el) => {
        return el instanceof HTMLInputElement
            || el instanceof HTMLTextAreaElement
            || el instanceof HTMLSelectElement
            ? el.name === name
            : false;
    }) || null;
}

function getOrCreateFieldErrorElement(input) {
    const wrapper = input.closest('div') || input.parentElement;
    if (!wrapper) {
        return null;
    }

    let errorEl = wrapper.querySelector('[data-field-error-generated="true"]');
    if (!errorEl) {
        errorEl = document.createElement('p');
        errorEl.className = 'mt-2 text-sm text-red-600';
        errorEl.dataset.fieldErrorGenerated = 'true';
        wrapper.appendChild(errorEl);
    }

    return errorEl;
}

function showFieldErrors(form, errors) {
    let firstInvalidInput = null;

    Object.entries(errors).forEach(([field, messages]) => {
        const message = Array.isArray(messages) ? messages[0] : messages;
        const normalizedField = normalizeFieldName(field);
        const input = findInputByName(form, field) || findInputByName(form, normalizedField);

        if (!input) {
            return;
        }

        const errorEl = getOrCreateFieldErrorElement(input);
        if (errorEl) {
            errorEl.textContent = message;
        }

        input.classList.add('border-red-500');

        if (!firstInvalidInput) {
            firstInvalidInput = input;
        }
    });

    if (firstInvalidInput) {
        firstInvalidInput.focus();
        firstInvalidInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function setLoading(btn, labelEl, spinnerEl, loading) {
    if (!btn) return;
    btn.disabled = loading;
    labelEl?.classList.toggle('opacity-50', loading);
    spinnerEl?.classList.toggle('hidden', !loading);
}

function clearFieldHighlights(form) {
    Array.from(form.elements).forEach((el) => {
        if (el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement || el instanceof HTMLSelectElement) {
            el.classList.remove('border-red-500');
        }
    });
}

export function initProductCreatePage() {
    const form = initProductForm('[data-product-create-page]');
    if (!form) return;

    const { root } = form;

    initImageHandlers(root);

    const productForm = root.querySelector('#product-create-form');
    const feedbackEl = root.querySelector('#product-ajax-feedback');
    const feedbackMobileEl = document.querySelector('#product-ajax-feedback-mobile') || root.querySelector('#product-ajax-feedback-mobile');
    const feedbackMobileWrapper = feedbackMobileEl;
    const submitBtn = root.querySelector('#product-submit-btn');
    const submitLabel = root.querySelector('#product-submit-label');
    const submitSpinner = root.querySelector('#product-submit-spinner');
    const submitBtnMobile = document.querySelector('#product-submit-btn-mobile') || root.querySelector('#product-submit-btn-mobile');
    const submitLabelMobile = document.querySelector('#product-submit-label-mobile') || root.querySelector('#product-submit-label-mobile');
    const submitSpinnerMobile = document.querySelector('#product-submit-spinner-mobile') || root.querySelector('#product-submit-spinner-mobile');
    let successFeedbackTimeoutId = null;

    // --- Relatório de submissão (dev) ---
    const reportEmpty = root.querySelector('#submission-report-empty');
    const reportRender = root.querySelector('#submission-report-render');
    const reportSummary = root.querySelector('#submission-report-summary');
    const reportJson = root.querySelector('#submission-report-json');
    const reportStorageKey = 'adm.products.lastSubmissionReport';
    const serverReportRaw = reportRender?.dataset.serverReport ?? 'null';
    let serverReport = null;

    try {
        serverReport = JSON.parse(serverReportRaw);
    } catch (_) {
        serverReport = null;
    }

    const escapeHtml = (value) => String(value ?? '-')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#039;');

    const renderReport = (report) => {
        if (!report || !reportSummary || !reportJson || !reportEmpty || !reportRender) return;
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
                ${report.validation?.message ? `<div><span class="text-slate-400">Validação:</span><div class="mt-1 rounded bg-slate-800 px-3 py-2 text-red-300">${escapeHtml(report.validation.message)}</div></div>` : ''}
                ${pingError ? `<div><span class="text-slate-400">Erro de conexão:</span><div class="mt-1 rounded bg-slate-800 px-3 py-2 text-red-300">${escapeHtml(pingError)}</div></div>` : ''}
            </div>
        `;
        reportJson.textContent = JSON.stringify(report, null, 2);
    };

    if (serverReport) {
        localStorage.setItem(reportStorageKey, JSON.stringify(serverReport));
        renderReport(serverReport);
    } else {
        const storedReport = localStorage.getItem(reportStorageKey);
        if (storedReport) {
            try { renderReport(JSON.parse(storedReport)); } catch (_) { localStorage.removeItem(reportStorageKey); }
        }
    }

    // --- AJAX submit ---
    if (!productForm) return;

    productForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (successFeedbackTimeoutId) {
            window.clearTimeout(successFeedbackTimeoutId);
            successFeedbackTimeoutId = null;
        }

        if (feedbackEl) feedbackEl.classList.add('hidden');
        if (feedbackMobileWrapper) feedbackMobileWrapper.classList.add('hidden');
        clearFieldErrors(productForm);
        clearFieldHighlights(productForm);
        setLoading(submitBtn, submitLabel, submitSpinner, true);
        setLoading(submitBtnMobile, submitLabelMobile, submitSpinnerMobile, true);

        const formData = new FormData(productForm);

        let response;
        try {
            response = await fetch(productForm.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
        } catch (_) {
            setLoading(submitBtn, submitLabel, submitSpinner, false);
            setLoading(submitBtnMobile, submitLabelMobile, submitSpinnerMobile, false);
            showFeedback(feedbackEl, 'error', 'Erro de rede. Verifique sua conexão e tente novamente.');
            return;
        }

        setLoading(submitBtn, submitLabel, submitSpinner, false);
        setLoading(submitBtnMobile, submitLabelMobile, submitSpinnerMobile, false);

        if (response.status === 422) {
            const data = await response.json().catch(() => ({}));

            if (data.errors) {
                showFieldErrors(productForm, data.errors);
            }

            return;
        }

        if (!response.ok) {
            showFeedback(feedbackEl, 'error', 'Não foi possível criar o produto. Tente novamente.');
            return;
        }

        const data = await response.json().catch(() => ({}));
        showFeedback(feedbackEl, 'success', escapeHtml(data.message || 'Produto criado com sucesso!'));
        showFeedback(feedbackMobileEl, 'success', `\u2713 ${escapeHtml(data.message || 'Produto criado com sucesso!')}`, { scroll: false, prominent: true });
        if (feedbackMobileWrapper) feedbackMobileWrapper.classList.remove('hidden');

        successFeedbackTimeoutId = window.setTimeout(() => {
            if (feedbackEl) {
                feedbackEl.classList.add('hidden');
            }
            if (feedbackMobileWrapper) {
                feedbackMobileWrapper.classList.add('hidden');
            }
            successFeedbackTimeoutId = null;
        }, 3000);

        // Limpa campos do produto mas mantém classe/subclasse selecionados
        const keepIds = ['catalog_class_id', 'catalog_subclass_id'];
        Array.from(productForm.elements).forEach((el) => {
            if (!(el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement || el instanceof HTMLSelectElement)) return;
            if (!el.name || el.name === '_token' || keepIds.includes(el.name)) return;
            if (el.type === 'file') { el.value = ''; return; }
            if (el.type === 'radio' || el.type === 'checkbox') { el.checked = false; return; }
            if (el.name.startsWith('sizes[') && el.name.endsWith('][price]')) { el.value = ''; return; }
            if (el.name.startsWith('sizes[') || el.name.startsWith('extras[')) return;
            el.value = '';
        });

        // Limpa preview da imagem
        const preview = productForm.querySelector('#product_image_preview');
        if (preview) preview.src = 'https://picsum.photos/seed/placeholder/640/640';
    });
}
