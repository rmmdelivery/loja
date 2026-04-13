export function initUiActions() {
  bindSubmitClosestForm();
  bindConfirmActions();
  bindClipboardActions();
  bindImageFallbacks();
  bindAlertActions();
}

function bindSubmitClosestForm() {
  document.addEventListener('click', (event) => {
    const target = event.target.closest('[data-submit-closest-form]');
    if (!target) return;

    event.preventDefault();
    const form = target.closest('form');
    if (form) form.submit();
  });
}

function bindConfirmActions() {
  document.addEventListener(
    'click',
    (event) => {
      const target = event.target.closest('[data-confirm-message]');
      if (!target) return;

      const message = target.getAttribute('data-confirm-message') || 'Confirmar ação?';
      const confirmed = window.confirm(message);
      if (!confirmed) {
        event.preventDefault();
        event.stopPropagation();
      }
    },
    true,
  );
}

function bindClipboardActions() {
  document.addEventListener('click', async (event) => {
    const target = event.target.closest('[data-copy-text]');
    if (!target) return;

    event.preventDefault();

    const text = target.getAttribute('data-copy-text');
    if (!text) return;

    const defaultText = target.getAttribute('data-copy-default-text') || target.textContent?.trim() || 'Copiar';
    const successText = target.getAttribute('data-copy-success-text') || 'Copiado!';
    const errorText = target.getAttribute('data-copy-error-text') || 'Falha ao copiar';

    try {
      await navigator.clipboard.writeText(text);
      target.textContent = successText;
      window.setTimeout(() => {
        target.textContent = defaultText;
      }, 2000);
    } catch {
      target.textContent = errorText;
      window.setTimeout(() => {
        target.textContent = defaultText;
      }, 2000);
    }
  });
}

function bindImageFallbacks() {
  document.addEventListener(
    'error',
    (event) => {
      const img = event.target;
      if (!(img instanceof HTMLImageElement)) return;
      if (!img.dataset.fallbackSrc) return;
      if (img.dataset.fallbackApplied === '1') return;

      img.dataset.fallbackApplied = '1';
      img.src = img.dataset.fallbackSrc;

      if (img.dataset.fallbackAlt) {
        img.alt = img.dataset.fallbackAlt;
      }
    },
    true,
  );
}

function bindAlertActions() {
  document.addEventListener('click', (event) => {
    const target = event.target.closest('[data-alert-message]');
    if (!target) return;

    event.preventDefault();
    const message = target.getAttribute('data-alert-message');
    if (message) window.alert(message);
  });
}
