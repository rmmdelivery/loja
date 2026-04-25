export function initUiActions() {
  bindSubmitClosestForm();
  bindConfirmActions();
  bindClipboardActions();
  bindImageFallbacks();
  bindZoomableImages();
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

function bindZoomableImages() {
  if (document.body.dataset.zoomImagesBound === '1') return;
  document.body.dataset.zoomImagesBound = '1';
  const zoomableImageSelector = 'img[data-zoomable-image]';
  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const hasCoarsePointer = window.matchMedia('(pointer: coarse)').matches;
  const enterDurationMs = 190;
  const exitDurationMs = 160;
  const holdDelayMs = 140;
  let isVisible = false;
  let openMode = '';
  let holdTimer = 0;
  let holdTriggered = false;
  let activeHoldPointerId = null;
  let activeHoldImage = null;
  let suppressNextClick = false;

  const overlay = document.createElement('div');
  overlay.className = 'fixed inset-0 z-[100] hidden items-center justify-center bg-black/80 p-4 sm:p-8';
  overlay.setAttribute('role', 'dialog');
  overlay.setAttribute('aria-label', 'Visualizacao ampliada da imagem');

  const zoomedImage = document.createElement('img');
  zoomedImage.className = 'max-h-[92vh] max-w-[92vw] rounded-2xl object-contain shadow-2xl';
  zoomedImage.alt = '';

  overlay.appendChild(zoomedImage);
  document.body.appendChild(overlay);

  document.querySelectorAll(zoomableImageSelector).forEach((image) => {
    if (!(image instanceof HTMLImageElement)) {
      return;
    }

    image.setAttribute('draggable', 'false');
    image.style.webkitTouchCallout = 'none';
    image.style.webkitUserSelect = 'none';
    image.style.userSelect = 'none';
    image.style.touchAction = 'manipulation';
  });

  function animateOpen() {
    if (prefersReducedMotion) {
      return;
    }

    overlay.animate([
      { opacity: 0 },
      { opacity: 1 },
    ], {
      duration: enterDurationMs,
      easing: 'ease-out',
    });

    zoomedImage.animate([
      { transform: 'scale(0.96)', opacity: 0 },
      { transform: 'scale(1)', opacity: 1 },
    ], {
      duration: enterDurationMs,
      easing: 'ease-out',
    });
  }

  function animateClose(onComplete) {
    if (prefersReducedMotion) {
      onComplete();
      return;
    }

    overlay.style.pointerEvents = 'none';

    const fade = overlay.animate([
      { opacity: 1 },
      { opacity: 0 },
    ], {
      duration: exitDurationMs,
      easing: 'ease-in',
      fill: 'forwards',
    });

    zoomedImage.animate([
      { transform: 'scale(1)', opacity: 1 },
      { transform: 'scale(0.97)', opacity: 0 },
    ], {
      duration: exitDurationMs,
      easing: 'ease-in',
      fill: 'forwards',
    });

    fade.addEventListener('finish', () => {
      overlay.style.pointerEvents = '';
      onComplete();
    }, { once: true });
  }

  function resetOverlayState() {
    zoomedImage.src = '';
    zoomedImage.srcset = '';
    zoomedImage.sizes = '';
    zoomedImage.alt = '';
    document.body.classList.remove('overflow-hidden');
  }

  function closeOverlay() {
    if (!isVisible) {
      return;
    }

    isVisible = false;

    animateClose(() => {
      overlay.classList.add('hidden');
      overlay.classList.remove('flex');
      openMode = '';
      resetOverlayState();
    });
  }

  function openOverlay(image, mode = 'desktop-click') {
    if (!(image instanceof HTMLImageElement)) {
      return;
    }

    const resolvedSrc = image.currentSrc || image.src || '';
    if (resolvedSrc === '') {
      return;
    }

    zoomedImage.src = resolvedSrc;
    zoomedImage.srcset = image.srcset || '';
    zoomedImage.sizes = image.srcset ? '100vw' : '';
    zoomedImage.alt = image.alt || 'Imagem ampliada';

    overlay.classList.remove('hidden');
    overlay.classList.add('flex');
    document.body.classList.add('overflow-hidden');
    isVisible = true;
    openMode = mode;
    animateOpen();
  }

  function clearHoldTimer() {
    if (holdTimer) {
      window.clearTimeout(holdTimer);
      holdTimer = 0;
    }
  }

  function releaseTouchHold() {
    clearHoldTimer();

    if (holdTriggered) {
      holdTriggered = false;
      closeOverlay();
      suppressNextClick = true;
      window.setTimeout(() => {
        suppressNextClick = false;
      }, 300);
    }

    activeHoldPointerId = null;
    activeHoldImage = null;
  }

  document.addEventListener('pointerdown', (event) => {
    const targetImage = event.target.closest(zoomableImageSelector);
    if (!(targetImage instanceof HTMLImageElement)) {
      return;
    }

    const isTouchLike = event.pointerType === 'touch' || (event.pointerType === 'pen' && hasCoarsePointer);
    if (!isTouchLike) {
      return;
    }

    event.preventDefault();

    clearHoldTimer();
    holdTriggered = false;
    activeHoldPointerId = event.pointerId;
    activeHoldImage = targetImage;

    holdTimer = window.setTimeout(() => {
      holdTriggered = true;
      openOverlay(targetImage, 'touch-hold');
    }, holdDelayMs);
  });

  document.addEventListener('pointerup', (event) => {
    if (event.pointerId !== activeHoldPointerId) {
      return;
    }

    releaseTouchHold();
  });

  document.addEventListener('pointercancel', (event) => {
    if (event.pointerId !== activeHoldPointerId) {
      return;
    }

    releaseTouchHold();
  });

  document.addEventListener('pointermove', (event) => {
    if (event.pointerId !== activeHoldPointerId || !activeHoldImage) {
      return;
    }

    const imageRect = activeHoldImage.getBoundingClientRect();
    const insideImage = event.clientX >= imageRect.left
      && event.clientX <= imageRect.right
      && event.clientY >= imageRect.top
      && event.clientY <= imageRect.bottom;

    if (!insideImage && !holdTriggered) {
      clearHoldTimer();
      activeHoldPointerId = null;
      activeHoldImage = null;
    }
  });

  document.addEventListener('click', (event) => {
    if (suppressNextClick) {
      event.preventDefault();
      event.stopPropagation();
      return;
    }

    const targetImage = event.target.closest(zoomableImageSelector);
    if (targetImage instanceof HTMLImageElement) {
      event.preventDefault();

      const isTouchLike = (event.detail === 0 && hasCoarsePointer) || hasCoarsePointer;
      if (isTouchLike) {
        return;
      }

      if (isVisible) {
        closeOverlay();
      } else {
        openOverlay(targetImage, 'desktop-click');
      }
      return;
    }

    if (event.target === overlay || event.target === zoomedImage) {
      event.preventDefault();
      closeOverlay();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && isVisible) {
      closeOverlay();
    }
  });

  document.addEventListener('contextmenu', (event) => {
    const targetImage = event.target.closest(zoomableImageSelector);
    if (targetImage || isVisible) {
      event.preventDefault();
    }
  });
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
