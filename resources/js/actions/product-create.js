import { initProductForm } from './product-form';

export function initProductCreatePage() {
    const form = initProductForm('[data-product-create-page]');
    if (!form) {
        return;
    }

    const { root } = form;
    const forms = Array.from(root.querySelectorAll('[data-submission-form]'));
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
                ${report.validation?.message ? `<div><span class="text-slate-400">Validação:</span><div class="mt-1 rounded bg-slate-800 px-3 py-2 text-red-300">${escapeHtml(report.validation.message)}</div></div>` : ''}
                ${pingError ? `<div><span class="text-slate-400">Erro de conexão:</span><div class="mt-1 rounded bg-slate-800 px-3 py-2 text-red-300">${escapeHtml(pingError)}</div></div>` : ''}
            </div>
        `;

        reportJson.textContent = JSON.stringify(report, null, 2);
    };

    const buildBrowserReport = (activeForm) => {
        if (!activeForm) {
            return null;
        }

        const formData = new FormData(activeForm);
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
                method: activeForm.method || 'POST',
                action: activeForm.action,
                payload,
            },
        };
    };

    const renderBrowserReport = (report) => {
        if (!report) {
            return;
        }

        localStorage.setItem(reportStorageKey, JSON.stringify(report));
        renderReport(report);
    };

    const normalizeNumericInputs = (activeForm) => {
        if (!activeForm) {
            return;
        }

        Array.from(activeForm.querySelectorAll('input[type="number"]')).forEach((input) => {
            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            const normalized = input.value.replace(/,/g, '.').trim();

            if (normalized !== input.value) {
                input.value = normalized;
            }
        });
    };

    forms.forEach((activeForm) => {
        const submitButton = activeForm.querySelector('button[type="submit"]');

        activeForm.addEventListener('invalid', (event) => {
            const target = event.target;
            const report = buildBrowserReport(activeForm);

            if (report) {
                report.status = 'validação bloqueada no navegador';
                report.validation = {
                    field: target instanceof HTMLElement ? target.getAttribute('name') : null,
                    message: target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement
                        ? target.validationMessage
                        : 'Campo inválido.',
                };
                renderBrowserReport(report);
            }
        }, true);

        activeForm.addEventListener('submit', () => {
            normalizeNumericInputs(activeForm);
            const report = buildBrowserReport(activeForm);

            if (report) {
                renderBrowserReport(report);
            }
        });

        if (submitButton) {
            submitButton.addEventListener('click', () => {
                normalizeNumericInputs(activeForm);
                const report = buildBrowserReport(activeForm);

                if (report) {
                    report.status = 'tentativa de envio iniciada no navegador';
                    renderBrowserReport(report);
                }
            });
        }
    });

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

}