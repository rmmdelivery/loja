export function initPixPage() {
    const button = document.querySelector('[data-pix-copy-btn]');
    if (!button) {
        return;
    }

    const feedback = document.querySelector('[data-pix-feedback]');

    button.addEventListener(
        'click',
        async () => {
            const text = button.getAttribute('data-clipboard-text') || '';

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const textarea = document.createElement('textarea');
                    textarea.value = text;
                    textarea.style.position = 'fixed';
                    textarea.style.left = '-9999px';
                    document.body.appendChild(textarea);
                    textarea.focus();
                    textarea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textarea);
                }

                if (feedback) {
                    feedback.classList.remove('hidden');
                    feedback.textContent = 'Codigo copiado!';
                    window.setTimeout(() => feedback.classList.add('hidden'), 2500);
                }
            } catch (_) {
                if (feedback) {
                    feedback.classList.remove('hidden');
                    feedback.textContent = 'Nao foi possivel copiar. Copie manualmente.';
                    window.setTimeout(() => feedback.classList.add('hidden'), 3000);
                }
            }
        },
        { passive: true }
    );
}
