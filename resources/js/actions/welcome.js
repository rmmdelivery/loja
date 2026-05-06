import { buildScopedSessionCacheKey, readSessionCache, removeSessionCache, removeSessionCacheByPrefix, writeSessionCache } from '../core/session-cache';

export function initWelcomePage() {
  const root = document.querySelector('[data-welcome-page]');
  if (!root || root.dataset.categoryFilterBound === '1') {
    return;
  }

  root.dataset.categoryFilterBound = '1';

  let cart = 0;

  const cartBar = root.querySelector('#cartBar');
  const cartCount = root.querySelector('#cartCount');
  const cartButton = root.querySelector('[data-cart-button]');
  const cartButtonLabel = root.querySelector('[data-cart-button-label]');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    || decodeURIComponent((document.cookie.split('; ').find((row) => row.startsWith('XSRF-TOKEN=')) || '').split('=')[1] || '');
  const addUrlTemplate = String(root.getAttribute('data-cart-add-url-template') || '');
  const updateUrlTemplate = String(root.getAttribute('data-cart-update-url-template') || '');
  const removeUrlTemplate = String(root.getAttribute('data-cart-remove-url-template') || '');
  const addPromoComboUrl = String(root.getAttribute('data-cart-add-promo-combo-url') || '');
  const isStoreClosed = root.getAttribute('data-store-closed') === '1';
  const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
  const productsList = root.querySelector('[data-products-list]');
  const combosList = root.querySelector('[data-combos-list]');
  const welcomePageCacheKey = buildScopedSessionCacheKey('welcome:page:v2', `${window.location.origin}${window.location.pathname}`);
  const sharedCartCacheKey = buildScopedSessionCacheKey('welcome:cart', window.location.origin);
  const cachedWelcomeView = readSessionCache(welcomePageCacheKey);
  const cachedSharedCart = readSessionCache(sharedCartCacheKey);

  if (productsList && typeof cachedWelcomeView?.productsHtml === 'string' && cachedWelcomeView.productsHtml.trim() !== '') {
    productsList.innerHTML = cachedWelcomeView.productsHtml;

    if (Number.isFinite(Number(cachedWelcomeView.nextSectionsOffset))) {
      root.dataset.nextSectionsOffset = String(Math.max(0, Number(cachedWelcomeView.nextSectionsOffset)));
    }

    if (typeof cachedWelcomeView.hasMoreSections === 'boolean') {
      root.dataset.hasMoreSections = cachedWelcomeView.hasMoreSections ? '1' : '0';
    }
  }

  if (combosList && typeof cachedWelcomeView?.combosHtml === 'string' && cachedWelcomeView.combosHtml.trim() !== '') {
    combosList.innerHTML = cachedWelcomeView.combosHtml;

    if (Number.isFinite(Number(cachedWelcomeView.nextCombosOffset))) {
      root.dataset.nextCombosOffset = String(Math.max(0, Number(cachedWelcomeView.nextCombosOffset)));
    }

    if (typeof cachedWelcomeView.hasMoreCombos === 'boolean') {
      root.dataset.hasMoreCombos = cachedWelcomeView.hasMoreCombos ? '1' : '0';
    }

    window.requestAnimationFrame(() => initCombosCarousel());
  }

  const feedLoader = root.querySelector('[data-feed-loader]');
  const feedEnd = root.querySelector('[data-feed-end]');
  const feedSentinel = root.querySelector('[data-feed-sentinel]');
  const combosLoader = root.querySelector('[data-combos-loader]');
  const combosEnd = root.querySelector('[data-combos-end]');
  const combosEmpty = root.querySelector('[data-combos-empty]');
  const combosSentinel = root.querySelector('[data-combos-sentinel]');
  const sectionsUrl = String(root.dataset.sectionsUrl || '').trim();
  const combosUrl = String(root.dataset.combosUrl || '').trim();
  let nextSectionsOffset = Number(root.dataset.nextSectionsOffset || 0);
  let nextCombosOffset = Number(root.dataset.nextCombosOffset || 0);
  let hasMoreSections = root.dataset.hasMoreSections === '1';
  let hasMoreCombos = root.dataset.hasMoreCombos === '1';
  const sectionBatchSize = Math.max(1, Number(root.dataset.sectionBatchSize || 4));
  const comboBatchSize = Math.max(1, Number(root.dataset.comboBatchSize || 4));
  let productSections = Array.from(root.querySelectorAll('[data-product-section]'));
  let productCards = Array.from(root.querySelectorAll('[data-product-card]'));
  let addButtons = Array.from(root.querySelectorAll('[data-add-to-cart]'));
  const searchInput = root.querySelector('[data-menu-search]');
  const emptyState = root.querySelector('[data-category-empty-state]');
  const modalRoot = root.querySelector('[data-product-modal]');
  const modalBackdrop = modalRoot?.querySelector('[data-modal-backdrop]') || null;
  const modalImage = modalRoot?.querySelector('[data-modal-product-image]') || null;
  const modalName = modalRoot?.querySelector('[data-modal-product-name]') || null;
  const modalDescription = modalRoot?.querySelector('[data-modal-product-description]') || null;
  const modalSizeOptions = modalRoot?.querySelector('[data-modal-size-options]') || null;
  const modalAdditionalOptions = modalRoot?.querySelector('[data-modal-additional-options]') || null;
  const modalTotalPrice = modalRoot?.querySelector('[data-modal-total-price]') || null;
  const modalSelectionSummary = modalRoot?.querySelector('[data-modal-selection-summary]') || null;
  const modalConfirm = modalRoot?.querySelector('[data-modal-confirm]') || null;
  const modalHint = modalRoot?.querySelector('[data-modal-hint]') || null;

  const combosCarousel = root.querySelector('[data-combos-carousel]') || null;
  const carouselControls = root.querySelector('[data-carousel-controls]') || null;
  const carouselPrevBtn = root.querySelector('[data-carousel-prev]') || null;
  const carouselNextBtn = root.querySelector('[data-carousel-next]') || null;
  const carouselDotsContainer = root.querySelector('[data-carousel-dots]') || null;

  const comboModalRoot = document.querySelector('[data-combo-modal]') || null;
  const comboModalBackdrop = comboModalRoot?.querySelector('[data-combo-modal-backdrop]') || null;
  const comboModalImage = comboModalRoot?.querySelector('[data-combo-modal-image]') || null;
  const comboModalName = comboModalRoot?.querySelector('[data-combo-modal-name]') || null;
  const comboModalSummary = comboModalRoot?.querySelector('[data-combo-modal-summary]') || null;
  const comboModalItemsEl = comboModalRoot?.querySelector('[data-combo-modal-items]') || null;
  const comboModalTotal = comboModalRoot?.querySelector('[data-combo-modal-total]') || null;
  const comboModalConfirm = comboModalRoot?.querySelector('[data-combo-modal-confirm]') || null;

  const serverCartState = parseJsonValue(root.getAttribute('data-cart-state') || '');
  const restoredCartState = normalizeCartState(serverCartState || cachedSharedCart?.cartState || cachedWelcomeView?.cartState);

  let activeCategoryId = String(categoryButtons[0]?.getAttribute('data-category-filter') || 'all');
  let currentCartState = restoredCartState;
  const currencyFormatter = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
  });
  const modalState = {
    button: null,
    config: null,
    sizeId: '',
    additionalId: '',
    mode: 'create',
  };

  const comboModalState = {
    comboId: null,
    comboName: '',
    comboPrice: 0,
    comboImage: '',
    comboSummary: '',
    items: [],
    itemBaseQuantities: [],
    itemQuantities: [],
  };
  let isLoadingSections = false;
  let isLoadingCombos = false;
  let loadAllSectionsPromise = null;
  let feedObserver = null;
  let combosObserver = null;
  let carouselIndex = 0;
  let carouselTotal = 0;
  let carouselVisibleCount = 1;
  let carouselPageCount = 0;
  let carouselStepPx = 0;
  let carouselAutoplayTimer = null;
  let carouselPaused = false;
  let carouselTouchStartX = 0;
  let snapshotTimer = 0;

  root.setAttribute('data-cart-state', JSON.stringify(currentCartState));

  if (Number(currentCartState.count || 0) <= 0) {
    removeSessionCache(sharedCartCacheKey);
  }

  function normalizeText(value) {
    return String(value || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .trim();
  }

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function formatCurrency(value) {
    return currencyFormatter.format(Number(value || 0));
  }

  function roundPrice(value) {
    return Math.round(Number(value || 0) * 100) / 100;
  }

  function toNumber(value) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    const normalized = String(value ?? '')
      .replace(/\s/g, '')
      .replace(/\./g, '')
      .replace(',', '.');

    const parsed = Number.parseFloat(normalized);
    return Number.isFinite(parsed) ? parsed : 0;
  }

  function parseJsonValue(value) {
    if (!value) {
      return null;
    }

    try {
      const parsed = JSON.parse(value);
      return parsed && typeof parsed === 'object' ? parsed : null;
    } catch {
      return null;
    }
  }

  function normalizeCartState(cart) {
    const items = cart && typeof cart.items === 'object' && cart.items !== null
      ? cart.items
      : {};

    return {
      items,
      subtotal: Math.max(0, Number(cart?.subtotal || 0)),
      count: Math.max(0, Number(cart?.count || 0)),
    };
  }

  function buildRouteUrl(template, value) {
    return template.replace('__ID__', encodeURIComponent(String(value || '')));
  }

  function refreshDynamicCollections() {
    productSections = Array.from(root.querySelectorAll('[data-product-section]'));
    productCards = Array.from(root.querySelectorAll('[data-product-card]'));
    addButtons = Array.from(root.querySelectorAll('[data-add-to-cart]'));
  }

  function persistSharedCartState() {
    writeSessionCache(sharedCartCacheKey, {
      cartState: currentCartState,
    });
  }

  function persistWelcomeSnapshot(includeScroll = true) {
    if (!productsList) {
      persistSharedCartState();
      return;
    }

    writeSessionCache(welcomePageCacheKey, {
      productsHtml: productsList.innerHTML,
      combosHtml: combosList ? combosList.innerHTML : '',
      nextSectionsOffset,
      nextCombosOffset,
      hasMoreSections,
      hasMoreCombos,
      sectionBatchSize,
      comboBatchSize,
      activeCategoryId,
      searchValue: String(searchInput?.value || ''),
      cartState: currentCartState,
      scrollY: includeScroll ? window.scrollY : Number(cachedWelcomeView?.scrollY || 0),
    });

    persistSharedCartState();
  }

  function scheduleWelcomeSnapshot(includeScroll = false) {
    window.clearTimeout(snapshotTimer);
    snapshotTimer = window.setTimeout(() => {
      persistWelcomeSnapshot(includeScroll);
    }, includeScroll ? 0 : 120);
  }

  function restoreCachedViewState() {
    if (typeof cachedWelcomeView?.activeCategoryId === 'string' && cachedWelcomeView.activeCategoryId !== '') {
      activeCategoryId = cachedWelcomeView.activeCategoryId;
    }

    if (searchInput && typeof cachedWelcomeView?.searchValue === 'string' && cachedWelcomeView.searchValue !== '') {
      searchInput.value = cachedWelcomeView.searchValue;
    }

    const cachedScrollY = Number(cachedWelcomeView?.scrollY || 0);
    if (cachedScrollY > 0) {
      window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
          window.scrollTo(0, cachedScrollY);
        });
      });
    }
  }

  function syncFeedUiState() {
    if (feedLoader) {
      feedLoader.classList.toggle('hidden', !isLoadingSections);
    }

    if (feedEnd) {
      feedEnd.classList.toggle('hidden', hasMoreSections || isLoadingSections || productSections.length === 0);
    }

    if (feedSentinel) {
      feedSentinel.classList.toggle('hidden', !hasMoreSections);
    }
  }

  function syncCombosUiState() {
    if (combosLoader) {
      combosLoader.classList.toggle('hidden', !isLoadingCombos);
    }

    const hasAnyCombo = Number(combosList?.children.length || 0) > 0;

    if (combosEnd) {
      combosEnd.classList.toggle('hidden', hasMoreCombos || isLoadingCombos || !hasAnyCombo);
    }

    if (combosEmpty) {
      combosEmpty.classList.toggle('hidden', hasAnyCombo || isLoadingCombos || hasMoreCombos);
    }

    if (combosSentinel) {
      combosSentinel.classList.toggle('hidden', !hasMoreCombos);
    }
  }

  async function fetchMoreSections() {
    if (!sectionsUrl || !hasMoreSections || isLoadingSections) {
      return false;
    }

    isLoadingSections = true;
    syncFeedUiState();

    try {
      const url = new URL(sectionsUrl, window.location.origin);
      url.searchParams.set('offset', String(nextSectionsOffset));
      url.searchParams.set('limit', String(sectionBatchSize));

      const response = await fetch(url.toString(), {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error(`Erro ao carregar mais itens: ${response.status}`);
      }

      const payload = await response.json();
      const html = String(payload?.html || '').trim();

      if (html !== '' && productsList) {
        feedLoader?.insertAdjacentHTML('beforebegin', html);
      }

      nextSectionsOffset = Number(payload?.nextOffset || nextSectionsOffset);
      hasMoreSections = Boolean(payload?.hasMore);
      root.dataset.nextSectionsOffset = String(nextSectionsOffset);
      root.dataset.hasMoreSections = hasMoreSections ? '1' : '0';

      refreshDynamicCollections();
      hydrateButtonsFromCart();
      applyFilters();
      scheduleWelcomeSnapshot();

      return html !== '';
    } catch (error) {
      console.error(error);
      return false;
    } finally {
      isLoadingSections = false;
      syncFeedUiState();
    }
  }

  async function fetchMoreCombos() {
    if (!combosUrl || !hasMoreCombos || isLoadingCombos || !combosList) {
      return false;
    }

    isLoadingCombos = true;
    syncCombosUiState();

    try {
      const url = new URL(combosUrl, window.location.origin);
      url.searchParams.set('offset', String(nextCombosOffset));
      url.searchParams.set('limit', String(comboBatchSize));

      const response = await fetch(url.toString(), {
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });

      if (!response.ok) {
        throw new Error(`Erro ao carregar combos: ${response.status}`);
      }

      const payload = await response.json();
      const html = String(payload?.html || '').trim();

      if (html !== '') {
        combosList.insertAdjacentHTML('beforeend', html);
        initCombosCarousel();
        syncCatalogComboButtonsState();
      }

      nextCombosOffset = Number(payload?.nextOffset || nextCombosOffset);
      hasMoreCombos = Boolean(payload?.hasMore);
      root.dataset.nextCombosOffset = String(nextCombosOffset);
      root.dataset.hasMoreCombos = hasMoreCombos ? '1' : '0';
      scheduleWelcomeSnapshot();

      return html !== '';
    } catch (error) {
      console.error(error);
      return false;
    } finally {
      isLoadingCombos = false;
      syncCombosUiState();
    }
  }

  async function loadAllRemainingSections() {
    if (!hasMoreSections) {
      return;
    }

    if (loadAllSectionsPromise) {
      await loadAllSectionsPromise;
      return;
    }

    loadAllSectionsPromise = (async () => {
      while (hasMoreSections) {
        const appended = await fetchMoreSections();

        if (!appended && hasMoreSections) {
          break;
        }
      }
    })();

    try {
      await loadAllSectionsPromise;
    } finally {
      loadAllSectionsPromise = null;
    }
  }

  function initializeFeedObserver() {
    if (!feedSentinel || !sectionsUrl || !hasMoreSections || typeof IntersectionObserver !== 'function') {
      syncFeedUiState();
      return;
    }

    feedObserver?.disconnect();
    feedObserver = new IntersectionObserver((entries) => {
      const isVisible = entries.some((entry) => entry.isIntersecting);
      const hasActiveSearch = normalizeText(searchInput?.value || '') !== '';

      if (!isVisible || hasActiveSearch || activeCategoryId !== 'all') {
        return;
      }

      void fetchMoreSections();
    }, {
      rootMargin: '600px 0px',
    });

    feedObserver.observe(feedSentinel);
    syncFeedUiState();
  }

  function initializeCombosObserver() {
    if (!combosSentinel || !combosUrl || !hasMoreCombos || typeof IntersectionObserver !== 'function') {
      syncCombosUiState();
      return;
    }

    combosObserver?.disconnect();
    combosObserver = new IntersectionObserver((entries) => {
      const isVisible = entries.some((entry) => entry.isIntersecting);

      if (!isVisible) {
        return;
      }

      void fetchMoreCombos();
    }, {
      rootMargin: '500px 0px',
    });

    combosObserver.observe(combosSentinel);
    syncCombosUiState();
  }

  // ─── Carrossel de combos ──────────────────────────────────────────────────

  function getCarouselGapPx() {
    if (!combosList) return 0;
    const styles = window.getComputedStyle(combosList);
    const gap = Number.parseFloat(styles.columnGap || styles.gap || '0');
    return Number.isFinite(gap) ? gap : 0;
  }

  function syncCarouselMetrics() {
    if (!combosList || !combosCarousel) {
      carouselVisibleCount = 1;
      carouselPageCount = Math.max(0, carouselTotal);
      carouselStepPx = 0;
      return;
    }

    const firstCard = combosList.querySelector('[data-combo-card]');
    if (!firstCard) {
      carouselVisibleCount = 1;
      carouselPageCount = Math.max(0, carouselTotal);
      carouselStepPx = 0;
      return;
    }

    const cardWidth = firstCard.getBoundingClientRect().width;
    const gap = getCarouselGapPx();
    const containerWidth = combosCarousel.getBoundingClientRect().width;
    const step = cardWidth + gap;

    carouselStepPx = step;
    carouselVisibleCount = Math.max(1, Math.floor((containerWidth + gap) / Math.max(1, step)));
    carouselPageCount = Math.max(1, carouselTotal - carouselVisibleCount + 1);
  }

  function goToSlide(index) {
    if (!combosList) return;

    if (carouselPageCount <= 0) {
      carouselIndex = 0;
      combosList.style.transform = 'translateX(0px)';
      return;
    }

    carouselIndex = ((index % carouselPageCount) + carouselPageCount) % carouselPageCount;
    combosList.style.transform = `translateX(-${carouselIndex * carouselStepPx}px)`;
    renderCarouselDots();
  }

  function renderCarouselDots() {
    if (!carouselDotsContainer) return;
    carouselDotsContainer.innerHTML = '';
    for (let i = 0; i < carouselPageCount; i++) {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = `h-2 rounded-full transition-all duration-300 ${i === carouselIndex ? 'w-5 bg-red-600' : 'w-2 bg-gray-300'}`;
      dot.setAttribute('aria-label', `Ir para slide ${i + 1}`);
      dot.addEventListener('click', () => {
        pauseCarousel();
        goToSlide(i);
      });
      carouselDotsContainer.appendChild(dot);
    }
  }

  function startCarouselAutoplay() {
    stopCarouselAutoplay();
    if (carouselPageCount <= 1) return;
    carouselAutoplayTimer = window.setInterval(() => {
      if (!carouselPaused) {
        goToSlide(carouselIndex + 1);
      }
    }, 4000);
  }

  function stopCarouselAutoplay() {
    if (carouselAutoplayTimer) {
      window.clearInterval(carouselAutoplayTimer);
      carouselAutoplayTimer = null;
    }
  }

  function pauseCarousel() {
    carouselPaused = true;
    window.setTimeout(() => {
      carouselPaused = false;
    }, 6000);
  }

  function initCombosCarousel() {
    if (!combosList || !combosCarousel) return;
    const cards = Array.from(combosList.querySelectorAll('[data-combo-card]'));
    carouselTotal = cards.length;
    if (carouselTotal === 0) {
      stopCarouselAutoplay();
      return;
    }

    syncCarouselMetrics();

    if (carouselIndex >= carouselPageCount) {
      carouselIndex = 0;
    }

    combosList.style.transform = `translateX(-${carouselIndex * carouselStepPx}px)`;

    if (carouselControls) {
      carouselControls.classList.toggle('hidden', carouselPageCount <= 1);
      carouselControls.classList.toggle('flex', carouselPageCount > 1);
    }

    renderCarouselDots();
    startCarouselAutoplay();

    if (combosCarousel.dataset.carouselBound !== '1') {
      combosCarousel.dataset.carouselBound = '1';

      combosCarousel.addEventListener('touchstart', (e) => {
        carouselTouchStartX = e.touches[0].clientX;
      }, { passive: true });

      combosCarousel.addEventListener('touchend', (e) => {
        const dx = e.changedTouches[0].clientX - carouselTouchStartX;
        if (Math.abs(dx) < 40) return;
        pauseCarousel();
        goToSlide(dx < 0 ? carouselIndex + 1 : carouselIndex - 1);
      }, { passive: true });

      let resizeTimer = 0;
      window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
          syncCarouselMetrics();
          goToSlide(carouselIndex);
          startCarouselAutoplay();
        }, 120);
      });
    }
  }

  // ─── Modal de combo ───────────────────────────────────────────────────────

  function getComboItemBaseQty(item) {
    return Math.max(1, Math.trunc(toNumber(item?.included_quantity || item?.quantity || 1)));
  }

  function getComboItemExtraUnitPrice(item) {
    return Math.max(0, toNumber(item?.extra_unit_price || 0));
  }

  function getComboItemExtraTotal(index) {
    const item = comboModalState.items[index] || null;
    if (!item) {
      return 0;
    }

    const baseQty = comboModalState.itemBaseQuantities[index] ?? getComboItemBaseQty(item);
    const currentQty = comboModalState.itemQuantities[index] ?? baseQty;
    const extraQty = Math.max(0, currentQty - baseQty);
    const extraUnitPrice = getComboItemExtraUnitPrice(item);

    return roundPrice(extraQty * extraUnitPrice);
  }

  function getComboModalExtraTotal() {
    return roundPrice(comboModalState.items.reduce((sum, _, index) => sum + getComboItemExtraTotal(index), 0));
  }

  function getComboModalTotalPrice() {
    return roundPrice(toNumber(comboModalState.comboPrice || 0) + getComboModalExtraTotal());
  }

  function updateComboModalTotalLabel() {
    if (!comboModalTotal) {
      return;
    }

    comboModalTotal.textContent = formatCurrency(getComboModalTotalPrice());
  }

  function buildComboItemHtml(item, index, qty) {
    const imgSrc = escapeHtml(String(item.image_url || ''));
    const fallback = item.type === 'beverage' ? 'bebidas' : 'todos';
    const itemName = item.type === 'beverage'
      ? String(item.display_name || item.name || '')
      : String(item.name || '');
    const baseQty = comboModalState.itemBaseQuantities[index] ?? getComboItemBaseQty(item);
    const extraTotal = getComboItemExtraTotal(index);
    return [
      `<div class="flex items-center gap-3 py-3" data-combo-item-row>`,
      `<img src="${imgSrc}" alt="${escapeHtml(itemName)}"`,
      ` class="h-11 w-11 flex-shrink-0 rounded-xl object-cover border border-gray-100"`,
      ` loading="lazy" onerror="this.onerror=null;this.src='/images/${fallback}.png';">`,
      `<div class="flex-1 min-w-0">`,
      `<p class="text-sm font-bold text-gray-900 leading-tight">${escapeHtml(itemName)}</p>`,
      `<p class="text-xs text-gray-400">${item.type === 'beverage' ? 'Bebida' : 'Lanche'} • inclui ${baseQty}</p>`,
      `</div>`,
      `<div class="flex flex-col items-end gap-1 flex-shrink-0">`,
      `<div class="flex items-center gap-1">`,
      `<span class="text-[11px] font-semibold text-green-600 whitespace-nowrap ${extraTotal > 0 ? '' : 'hidden'}" data-combo-item-extra-left="${index}">${extraTotal > 0 ? `+ ${formatCurrency(extraTotal)}` : ''}</span>`,
      `<button type="button"`,
      ` class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-lg font-black text-gray-600 hover:bg-gray-50 disabled:opacity-30 disabled:cursor-not-allowed transition"`,
      ` data-combo-item-decrement="${index}"${qty <= baseQty ? ' disabled' : ''}>−</button>`,
      `<span class="inline-flex min-w-[2rem] items-center justify-center text-base font-black text-gray-900" data-combo-item-qty="${index}">${qty}</span>`,
      `<button type="button"`,
      ` class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-lg font-black text-gray-600 hover:bg-gray-50 transition"`,
      ` data-combo-item-increment="${index}">+</button>`,
      `</div>`,
      `</div></div>`,
    ].join('');
  }

  function renderComboModalItems() {
    if (!comboModalItemsEl) return;
    comboModalItemsEl.innerHTML = comboModalState.items
      .map((item, i) => buildComboItemHtml(item, i, comboModalState.itemQuantities[i] ?? 1))
      .join('');
  }

  function updateComboItemQty(index, delta) {
    const currentQty = comboModalState.itemQuantities[index] ?? 1;
    const minQty = comboModalState.itemBaseQuantities[index]
      ?? getComboItemBaseQty(comboModalState.items[index] || null);
    const nextQty = Math.max(minQty, currentQty + delta);
    comboModalState.itemQuantities[index] = nextQty;

    const qtyEl = comboModalItemsEl?.querySelector(`[data-combo-item-qty="${index}"]`);
    const decrementBtn = comboModalItemsEl?.querySelector(`[data-combo-item-decrement="${index}"]`);
    const extraLeftEl = comboModalItemsEl?.querySelector(`[data-combo-item-extra-left="${index}"]`);
    const extraTotal = getComboItemExtraTotal(index);

    if (qtyEl) qtyEl.textContent = String(nextQty);
    if (decrementBtn) decrementBtn.disabled = nextQty <= minQty;

    if (extraLeftEl) {
      if (extraTotal > 0) {
        extraLeftEl.textContent = `+ ${formatCurrency(extraTotal)}`;
        extraLeftEl.classList.remove('hidden');
      } else {
        extraLeftEl.textContent = '';
        extraLeftEl.classList.add('hidden');
      }
    }

    updateComboModalTotalLabel();
  }

  function openComboModal(card) {
    const comboId = String(card.dataset.comboId || '');
    if (!comboId || !comboModalRoot) return;

    const rawItems = parseJsonValue(card.dataset.comboItems || '');
    const allItems = Array.isArray(rawItems) ? rawItems : [];
    const sorted = [
      ...allItems.filter((i) => i.type === 'product'),
      ...allItems.filter((i) => i.type === 'beverage'),
    ];

    comboModalState.comboId = comboId;
    comboModalState.comboName = String(card.dataset.comboName || '');
    comboModalState.comboPrice = toNumber(card.dataset.comboPrice || 0);
    comboModalState.comboImage = String(card.dataset.comboImage || '');
    comboModalState.comboSummary = String(card.dataset.comboSummary || '');
    comboModalState.items = sorted;
    comboModalState.itemBaseQuantities = sorted.map((item) => getComboItemBaseQty(item));
    comboModalState.itemQuantities = comboModalState.itemBaseQuantities.map((qty) => qty);

    if (comboModalImage) {
      comboModalImage.src = comboModalState.comboImage || '/images/todos.png';
      comboModalImage.alt = comboModalState.comboName;
    }
    if (comboModalName) comboModalName.textContent = comboModalState.comboName;
    if (comboModalSummary) comboModalSummary.textContent = comboModalState.comboSummary;

    renderComboModalItems();
    updateComboModalTotalLabel();

    comboModalRoot.classList.remove('hidden');
    comboModalRoot.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
  }

  function closeComboModal() {
    if (!comboModalRoot) return;
    comboModalRoot.classList.add('hidden');
    comboModalRoot.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
    comboModalState.comboId = null;
    comboModalState.itemBaseQuantities = [];
    comboModalState.itemQuantities = [];
  }

  async function confirmComboModal() {
    if (isStoreClosed) {
      return;
    }

    if (!comboModalState.comboId) {
      closeComboModal();
      return;
    }

    const addCatalogComboUrlTemplate = String(root.getAttribute('data-cart-add-catalog-combo-url-template') || '');
    const url = buildRouteUrl(addCatalogComboUrlTemplate, comboModalState.comboId);
    const comboItemQuantities = comboModalState.items
      .map((item, index) => ({
        combo_item_id: Number(item?.combo_item_id || 0),
        quantity: Math.max(comboModalState.itemBaseQuantities[index] ?? 1, Number(comboModalState.itemQuantities[index] || 1)),
      }))
      .filter((row) => Number.isFinite(row.combo_item_id) && row.combo_item_id > 0);

    if (comboModalConfirm) {
      comboModalConfirm.disabled = true;
      comboModalConfirm.textContent = 'Adicionando...';
    }

    try {
      const response = await sendCartRequest(url, 'POST', {
        qty: 1,
        combo_item_quantities: comboItemQuantities,
      });
      if (response?.cart) {
        setCurrentCartState(response.cart);
      }
      closeComboModal();
    } catch (error) {
      console.error(error);
      // fallback: form POST
      const form = document.createElement('form');
      form.method = 'POST';
      form.action = url;
      const csrfInput = document.createElement('input');
      csrfInput.type = 'hidden';
      csrfInput.name = '_token';
      csrfInput.value = csrfToken;
      form.appendChild(csrfInput);

      const rootQtyInput = document.createElement('input');
      rootQtyInput.type = 'hidden';
      rootQtyInput.name = 'qty';
      rootQtyInput.value = '1';
      form.appendChild(rootQtyInput);

      comboItemQuantities.forEach((row, index) => {
        const itemIdInput = document.createElement('input');
        itemIdInput.type = 'hidden';
        itemIdInput.name = `combo_item_quantities[${index}][combo_item_id]`;
        itemIdInput.value = String(row.combo_item_id);
        form.appendChild(itemIdInput);

        const qtyInput = document.createElement('input');
        qtyInput.type = 'hidden';
        qtyInput.name = `combo_item_quantities[${index}][quantity]`;
        qtyInput.value = String(row.quantity);
        form.appendChild(qtyInput);
      });

      document.body.appendChild(form);
      form.submit();
    } finally {
      if (comboModalConfirm) {
        comboModalConfirm.disabled = false;
        comboModalConfirm.textContent = '⚡ Adicionar combo';
      }
    }
  }

  async function sendCartRequest(url, method, payload = null) {
    if (!url) {
      throw new Error('URL do carrinho não configurada.');
    }

    if (!csrfToken) {
      throw new Error('CSRF token ausente para requisição do carrinho.');
    }

    const response = await fetch(url, {
      method,
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(payload ? { 'Content-Type': 'application/json' } : {}),
      },
      body: payload ? JSON.stringify(payload) : undefined,
    });

    if (!response.ok) {
      throw new Error(`Erro ao sincronizar carrinho: ${response.status}`);
    }

    return response.json();
  }

  function getButtonRouteKey(button) {
    return String(button?.dataset.cartKey || button?.dataset.itemId || '').trim();
  }

  async function persistAdd(button, qty, extraPayload = {}) {
    const itemId = String(button?.dataset.itemId || '').trim();
    if (!itemId || !addUrlTemplate) {
      return null;
    }

    const response = await sendCartRequest(buildRouteUrl(addUrlTemplate, itemId), 'POST', {
      qty,
      item_kind: String(button?.dataset.itemKind || '').trim(),
      ...extraPayload,
    });

    if (response?.lineKey) {
      button.dataset.cartKey = String(response.lineKey);
    }

    if (response?.cart) {
      setCurrentCartState(response.cart);
    }

    return response;
  }

  async function persistUpdate(button, qty) {
    const routeKey = getButtonRouteKey(button);
    if (!routeKey || !updateUrlTemplate) {
      return null;
    }

    const response = await sendCartRequest(buildRouteUrl(updateUrlTemplate, routeKey), 'PATCH', { qty });

    if (response?.cart) {
      setCurrentCartState(response.cart);
    }

    return response;
  }

  async function persistRemove(button, routeKeyOverride = '') {
    const routeKey = String(routeKeyOverride || getButtonRouteKey(button) || '').trim();
    if (!routeKey || !removeUrlTemplate) {
      return null;
    }

    const response = await sendCartRequest(buildRouteUrl(removeUrlTemplate, routeKey), 'DELETE');

    if (response?.cart) {
      setCurrentCartState(response.cart);
    }

    return response;
  }

  function getCartLinesForButton(button) {
    const itemId = String(button?.dataset.itemId || '').trim();
    const itemKind = String(button?.dataset.itemKind || '').trim();

    if (!itemId) {
      return [];
    }

    const cartItems = currentCartState && typeof currentCartState.items === 'object' && currentCartState.items !== null
      ? Object.values(currentCartState.items)
      : [];

    if (itemKind === 'beverage') {
      return cartItems.filter((item) => String(item?.type || '') === 'beverage' && String(item?.id ?? '') === itemId);
    }

    return cartItems.filter((item) => {
      const type = String(item?.type || '');
      return String(item?.id ?? '') === itemId && (type === 'product' || type === 'configured_product');
    });
  }

  async function persistRemoveAllForButton(button) {
    const relatedLines = getCartLinesForButton(button);

    if (relatedLines.length <= 1) {
      const fallbackRouteKey = String(relatedLines[0]?.key ?? relatedLines[0]?.id ?? '').trim();
      return persistRemove(button, fallbackRouteKey);
    }

    if (!removeUrlTemplate) {
      return null;
    }

    let lastResponse = null;

    for (const line of relatedLines) {
      const routeKey = String(line?.key ?? line?.id ?? '').trim();
      if (!routeKey) {
        continue;
      }

      const response = await sendCartRequest(buildRouteUrl(removeUrlTemplate, routeKey), 'DELETE');

      if (response?.cart) {
        setCurrentCartState(response.cart);
      }

      lastResponse = response;
    }

    return lastResponse;
  }

  async function persistPromotionComboAdd(qty = 1) {
    if (!addPromoComboUrl) {
      return null;
    }

    const response = await sendCartRequest(addPromoComboUrl, 'POST', { qty });

    if (response?.cart) {
      setCurrentCartState(response.cart);
    }

    return response;
  }

  function setCurrentCartState(cart) {
    currentCartState = normalizeCartState(cart);

    root.setAttribute('data-cart-state', JSON.stringify(currentCartState));
    if (Number(currentCartState.count || 0) <= 0) {
      removeSessionCache(sharedCartCacheKey);
      hydrateButtonsFromCart();
    } else {
      persistSharedCartState();
    }

    syncCartCount();
    syncPromoComboButtonsState();
    syncCatalogComboButtonsState();

    scheduleWelcomeSnapshot();
  }

  function findCartLineForButton(button, cartItems) {
    const itemId = String(button?.dataset.itemId || '').trim();
    if (!itemId) {
      return null;
    }

    if (button.dataset.itemKind === 'product') {
      return cartItems.find((item) => {
        return String(item?.id ?? '') === itemId && String(item?.type || '') === 'configured_product';
      }) || cartItems.find((item) => {
        return String(item?.id ?? '') === itemId && String(item?.type || '') === 'product';
      }) || null;
    }

    return cartItems.find((item) => {
      return String(item?.id ?? '') === itemId && String(item?.type || '') === 'beverage';
    }) || null;
  }

  function hydrateButtonsFromCart() {
    const cartItems = currentCartState && typeof currentCartState.items === 'object' && currentCartState.items !== null
      ? Object.values(currentCartState.items)
      : [];

    addButtons.forEach((button) => {
      const line = findCartLineForButton(button, cartItems);

      if (!line) {
        button.dataset.quantity = '0';
        delete button.dataset.cartKey;
        delete button.dataset.selection;
        renderButton(button);
        syncSelectionSummary(button);
        syncPriceDisplay(button);
        return;
      }

      button.dataset.quantity = String(Math.max(0, Number(line.qty || 0)));
      button.dataset.cartKey = String(line.key ?? line.id ?? '');

      if (String(line.type || '') === 'configured_product') {
        button.dataset.selection = JSON.stringify({
          sizeId: String(line.size_id || ''),
          sizeName: String(line.size_name || ''),
          sizePrice: Number(line.size_price || 0),
          additionalId: String(line.additional_id || 'none'),
          additionalName: String(line.additional_name || 'Sem adicional'),
          additionalPrice: Number(line.additional_price || 0),
          unitPrice: Number(line.price || 0),
        });
      } else {
        delete button.dataset.selection;
      }

      renderButton(button);
      syncSelectionSummary(button);
      syncPriceDisplay(button);
    });

    syncCartCount();
    syncPromoComboButtonsState();
  }

  function normalizeOption(option) {
    if (!option || typeof option !== 'object') {
      return null;
    }

    return {
      id: String(option.id ?? ''),
      name: String(option.name ?? ''),
      sliceCount: option.sliceCount === null || option.sliceCount === undefined || option.sliceCount === '' ? null : Number(option.sliceCount),
      diameterCm: option.diameterCm === null || option.diameterCm === undefined || option.diameterCm === '' ? null : Number(option.diameterCm),
      flavorsAllowed: option.flavorsAllowed === null || option.flavorsAllowed === undefined || option.flavorsAllowed === '' ? null : Number(option.flavorsAllowed),
      price: Number(option.price ?? 0),
    };
  }

  function getSizeMetadata(option) {
    if (!option || typeof option !== 'object') {
      return '';
    }

    return [
      option.sliceCount ? `${option.sliceCount} fatias` : '',
      option.diameterCm ? `${option.diameterCm} cm` : '',
    ].filter(Boolean).join(' • ');
  }

  function getSizeDisplayName(option) {
    if (!option || typeof option !== 'object') {
      return '';
    }

    const metadata = getSizeMetadata(option);
    return metadata === '' ? String(option.name || '') : `${option.name} • ${metadata}`;
  }

  function readButtonSelection(button) {
    return parseJsonValue(button?.dataset.selection || '');
  }

  function getNoneAdditionalOption() {
    return {
      id: 'none',
      name: 'Sem adicional',
      price: 0,
    };
  }

  function readProductConfig(button) {
    const parsed = parseJsonValue(button?.dataset.productConfig || '');

    if (!parsed) {
      return null;
    }

    const basePrice = Number(parsed.basePrice ?? parsed.defaultDisplayPrice ?? 0);
    const sizes = Array.isArray(parsed.sizes)
      ? parsed.sizes
        .map((option) => normalizeOption(option))
        .filter((option) => option && Number(option.price || 0) > 0)
      : [];
    const normalizedSizes = sizes.length > 0
      ? sizes
      : basePrice > 0
        ? [{
          id: 'base',
          name: 'Tamanho padrao',
          sliceCount: null,
          diameterCm: null,
          flavorsAllowed: null,
          price: basePrice,
        }]
        : [];

    if (normalizedSizes.length === 0) {
      return null;
    }

    return {
      id: String(parsed.id ?? ''),
      name: String(parsed.name ?? 'Produto'),
      description: String(parsed.description ?? ''),
      classSlug: String(parsed.classSlug ?? ''),
      image: String(parsed.image ?? ''),
      imageSrcset: String(parsed.imageSrcset ?? ''),
      hasConfiguredSizes: sizes.length > 0,
      basePrice,
      defaultDisplayPrice: Number(parsed.defaultDisplayPrice ?? basePrice),
      sizes: normalizedSizes,
      additionals: Array.isArray(parsed.additionals)
        ? parsed.additionals.map((option) => normalizeOption(option)).filter(Boolean)
        : [],
    };
  }

  function findOptionById(options, optionId) {
    return options.find((option) => String(option.id) === String(optionId)) || null;
  }

  function shouldAddDirectly(config) {
    if (!config) {
      return false;
    }

    if (String(config.classSlug || '') === 'pizzas') {
      return false;
    }

    return Array.isArray(config.sizes)
      && config.sizes.length === 1
      && Array.isArray(config.additionals)
      && config.additionals.length === 0;
  }

  async function addProductDirectly(button) {
    const config = readProductConfig(button);

    if (!config) {
      return false;
    }

    const selectedSize = config.sizes[0] || null;
    if (!selectedSize) {
      return false;
    }

    const currentQuantity = Number(button.dataset.quantity || 0);
    const nextQuantity = currentQuantity + 1;
    const payload = config.hasConfiguredSizes
      ? {
        selected_size_id: Number(selectedSize.id),
        selected_additional_id: 'none',
      }
      : {};

    setButtonPending(button, true);
    applyOptimisticCountDelta(1);
    updateItemQuantity(button, nextQuantity);

    try {
      await persistAdd(button, 1, payload);

      if (config.hasConfiguredSizes) {
        storeButtonSelection(button, {
          sizeId: String(selectedSize.id),
          sizeName: getSizeDisplayName(selectedSize),
          sizePrice: Number(selectedSize.price || 0),
          additionalId: 'none',
          additionalName: 'Sem adicional',
          additionalPrice: 0,
          unitPrice: Number(selectedSize.price || 0),
        });
      } else {
        clearButtonSelection(button);
      }
    } catch (error) {
      console.error(error);
      applyOptimisticCountDelta(-1);
      updateItemQuantity(button, currentQuantity);
      return false;
    } finally {
      syncCartCount();
      setButtonPending(button, false);
    }

    return true;
  }

  function getSelectionLabel(selection) {
    if (!selection) {
      return '';
    }

    const parts = [];

    if (selection.sizeName) {
      parts.push(selection.sizeName);
    }

    if (selection.additionalName) {
      parts.push(selection.additionalName === 'Sem adicional' ? selection.additionalName : `+ ${selection.additionalName}`);
    } else {
      parts.push('Sem adicional');
    }

    return parts.join(' • ');
  }

  function syncSelectionSummary(button) {
    const summary = button?.closest('[data-product-card]')?.querySelector('[data-selected-summary]');

    if (!summary) {
      return;
    }

    const quantity = Number(button.dataset.quantity || 0);
    const selection = readButtonSelection(button);
    const label = quantity > 0 ? getSelectionLabel(selection) : '';

    summary.innerHTML = label === ''
      ? ''
      : `${escapeHtml(label)} <span class="text-orange-500/80 underline underline-offset-2">Editar</span>`;
    summary.classList.toggle('hidden', label === '');
  }

  function syncPriceDisplay(button) {
    const priceDisplay = button?.closest('[data-product-card]')?.querySelector('[data-price-display]');

    if (!priceDisplay) {
      return;
    }

    const quantity = Number(button.dataset.quantity || 0);
    const selection = readButtonSelection(button);
    const defaultLabel = String(priceDisplay.getAttribute('data-default-price-label') || priceDisplay.textContent || '').trim();

    if (quantity <= 0 || !selection || Number(selection.unitPrice || 0) <= 0) {
      priceDisplay.textContent = defaultLabel;
      return;
    }

    priceDisplay.textContent = formatCurrency(selection.unitPrice);
  }

  function storeButtonSelection(button, selection) {
    if (!button) {
      return;
    }

    button.dataset.selection = JSON.stringify(selection);
    syncSelectionSummary(button);
    syncPriceDisplay(button);
  }

  function clearButtonSelection(button) {
    if (!button) {
      return;
    }

    delete button.dataset.selection;
    delete button.dataset.cartKey;
    syncSelectionSummary(button);
    syncPriceDisplay(button);
  }

  function setCategoryButtonState(button, isActive) {
    button.classList.toggle('bg-green-600', isActive);
    button.classList.toggle('text-white', isActive);
    button.classList.toggle('bg-gray-100', !isActive);
    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
  }

  function syncCartCount() {
    cart = Math.max(0, Number(currentCartState?.count || 0));

    if (cartCount) {
      cartCount.textContent = String(cart);
    }

    if (cartButtonLabel) {
      cartButtonLabel.textContent = `Fechar pedido (${cart})`;
    }

    if (cartBar) {
      cartBar.classList.toggle('hidden', cart <= 0);
    }
  }

  function hasPromotionComboInCart() {
    const cartItems = currentCartState && typeof currentCartState.items === 'object' && currentCartState.items !== null
      ? Object.values(currentCartState.items)
      : [];

    return cartItems.some((item) => {
      return String(item?.type || '') === 'promotion_combo' && Number(item?.qty || 0) > 0;
    });
  }

  function renderPromoComboButtonState(button, hasComboInCart) {
    if (!button) {
      return;
    }

    button.classList.toggle('bg-orange-500', hasComboInCart);
    button.classList.toggle('hover:bg-orange-400', hasComboInCart);
    button.classList.toggle('shadow-orange-500/30', hasComboInCart);
    button.classList.toggle('text-white', hasComboInCart);

    button.classList.toggle('bg-yellow-400', !hasComboInCart);
    button.classList.toggle('hover:bg-yellow-300', !hasComboInCart);
    button.classList.toggle('shadow-yellow-500/30', !hasComboInCart);
    button.classList.toggle('text-gray-900', !hasComboInCart);

    button.setAttribute('aria-pressed', hasComboInCart ? 'true' : 'false');
  }

  function syncPromoComboButtonsState() {
    const hasComboInCart = hasPromotionComboInCart();
    const promoComboButtons = Array.from(root.querySelectorAll('[data-add-promo-combo]'));

    promoComboButtons.forEach((button) => {
      renderPromoComboButtonState(button, hasComboInCart);
    });
  }

  function hasCatalogComboInCart(comboId) {
    const normalizedComboId = String(comboId || '').trim();

    if (!normalizedComboId) {
      return false;
    }

    const prefix = `combo-catalog-${normalizedComboId}`;
    const cartItems = currentCartState && typeof currentCartState.items === 'object' && currentCartState.items !== null
      ? Object.values(currentCartState.items)
      : [];

    return cartItems.some((item) => {
      if (String(item?.type || '') !== 'catalog_combo' || Number(item?.qty || 0) <= 0) {
        return false;
      }

      const key = String(item?.key ?? item?.id ?? '');
      return key === prefix || key.startsWith(`${prefix}-`);
    });
  }

  function renderCatalogComboOrderButtonState(button, inCart) {
    if (!button) {
      return;
    }

    button.classList.toggle('bg-orange-500', inCart);
    button.classList.toggle('hover:bg-orange-400', inCart);
    button.classList.toggle('shadow-lg', inCart);
    button.classList.toggle('shadow-orange-500/30', inCart);

    button.classList.toggle('bg-orange-500', !inCart);
    button.classList.toggle('hover:bg-orange-600', !inCart);
    button.classList.toggle('shadow-lg', inCart);
    button.classList.toggle('shadow-orange-500/30', inCart);

    button.setAttribute('aria-pressed', inCart ? 'true' : 'false');
  }

  function syncCatalogComboButtonsState() {
    const comboCards = Array.from(root.querySelectorAll('[data-combo-card]'));

    comboCards.forEach((card) => {
      const comboId = String(card?.dataset?.comboId || '').trim();
      const orderButton = card.querySelector('[data-combo-order]');
      renderCatalogComboOrderButtonState(orderButton, hasCatalogComboInCart(comboId));
    });
  }

  function applyOptimisticCountDelta(delta) {
    const nextCount = Math.max(0, Number(currentCartState?.count || 0) + Number(delta || 0));

    setCurrentCartState({
      ...(currentCartState || {}),
      count: nextCount,
    });

    syncCartCount();
  }

  function renderButton(button) {
    if (!button) {
      return;
    }

    const quantity = Number(button.dataset.quantity || 0);

    if (quantity <= 0) {
      button.dataset.quantity = '0';
      button.dataset.selected = 'false';
      button.setAttribute('aria-pressed', 'false');
      delete button.dataset.fixedWidth;
      button.style.width = '';
      button.classList.remove('bg-orange-500', 'hover:bg-orange-600', 'bg-red-600', 'hover:bg-red-700');
      button.classList.add('bg-red-600', 'hover:bg-red-700');
      button.innerHTML = '🛒 Levar +';
      return;
    }

    button.dataset.selected = 'true';
    button.setAttribute('aria-pressed', 'true');
    if (!button.dataset.fixedWidth) {
      button.dataset.fixedWidth = String(button.getBoundingClientRect().width || 0);
    }

    if (Number(button.dataset.fixedWidth || 0) > 0) {
      button.style.width = `${button.dataset.fixedWidth}px`;
    }

    button.classList.remove('bg-red-600', 'hover:bg-red-700', 'hover:bg-orange-600');
    button.classList.add('bg-orange-500');
    button.innerHTML = [
      '<span class="inline-flex min-h-8 min-w-8 items-center justify-center rounded-md px-2 text-lg font-black leading-none" data-cart-decrement>-</span>',
      `<span class="inline-flex min-w-8 items-center justify-center px-2 text-center text-lg font-black leading-none" data-cart-quantity>${quantity}</span>`,
      '<span class="inline-flex min-h-8 min-w-8 items-center justify-center rounded-md px-2 text-lg font-black leading-none" data-cart-increment>+</span>',
    ].join(' ');
  }

  function updateItemQuantity(button, nextQuantity) {
    if (!button) {
      return;
    }

    const quantity = Math.max(0, nextQuantity);

    if (quantity === 0) {
      clearButtonSelection(button);
    }

    button.dataset.quantity = String(quantity);
    renderButton(button);
    syncCartCount();
    syncSelectionSummary(button);
    syncPriceDisplay(button);
  }

  function setButtonPending(button, pending) {
    if (!button) {
      return;
    }

    button.dataset.pending = pending ? '1' : '0';
    button.classList.toggle('opacity-80', pending);
    button.classList.toggle('cursor-wait', pending);
  }

  function getModalAdditionalOptions() {
    return [getNoneAdditionalOption(), ...(modalState.config?.additionals || [])];
  }

  function hasRealAdditionals(config = modalState.config) {
    return Array.isArray(config?.additionals) && config.additionals.length > 0;
  }

  function renderChoiceOption(groupName, option, checked) {
    const price = Number(option.price || 0);
    const metadata = groupName === 'welcome-product-size' ? getSizeMetadata(option) : '';
    const priceLabel = price > 0 ? formatCurrency(price) : option.id === 'none' ? 'padrao' : 'sem custo';
    const priceClass = price > 0 ? 'text-orange-600' : option.id === 'none' ? 'text-gray-400/70 text-[10px]' : 'text-gray-400';

    return [
      `<button type="button" data-choice-option data-choice-group="${groupName}" data-choice-value="${escapeHtml(option.id)}" class="flex w-full items-center justify-between gap-3 rounded-xl border px-3 py-2 text-left transition `,
      checked ? 'border-orange-500 bg-orange-50' : 'border-gray-200 bg-white hover:border-orange-200 hover:bg-orange-50/40',
      `" aria-pressed="${checked ? 'true' : 'false'}">`,
      `<span class="flex min-w-0 items-center gap-2.5"><span class="inline-flex h-4 w-4 items-center justify-center rounded-full border ${checked ? 'border-orange-500 bg-orange-500' : 'border-gray-300 bg-white'}"><span class="h-1.5 w-1.5 rounded-full bg-white ${checked ? '' : 'hidden'}"></span></span><span class="min-w-0"><span class="block text-sm font-bold leading-tight text-gray-900">${escapeHtml(option.name)}</span>${metadata === '' ? '' : `<span class="mt-0.5 block text-xs text-gray-500">${escapeHtml(metadata)}</span>`}</span></span>`,
      `<span class="whitespace-nowrap font-extrabold ${priceClass}">${escapeHtml(priceLabel)}</span>`,
      '</button>',
    ].join('');
  }

  function renderModalOptions() {
    if (!modalState.config || !modalSizeOptions || !modalAdditionalOptions) {
      return;
    }

    const hasAdditionals = hasRealAdditionals(modalState.config);

    modalSizeOptions.innerHTML = modalState.config.sizes
      .map((option) => renderChoiceOption('welcome-product-size', option, String(option.id) === String(modalState.sizeId)))
      .join('');

    modalAdditionalOptions.innerHTML = hasAdditionals
      ? getModalAdditionalOptions()
        .map((option) => renderChoiceOption('welcome-product-additional', option, String(option.id) === String(modalState.additionalId)))
        .join('')
      : '';

    const additionalSection = modalRoot?.querySelector('[data-modal-additional-section]') || null;
    if (additionalSection) {
      additionalSection.classList.toggle('hidden', !hasAdditionals);
    }
  }

  function updateModalSummary() {
    if (!modalState.config || !modalTotalPrice || !modalSelectionSummary || !modalConfirm) {
      return;
    }

    const selectedSize = findOptionById(modalState.config.sizes, modalState.sizeId) || null;
    const selectedAdditional = modalState.additionalId !== '' ? (findOptionById(getModalAdditionalOptions(), modalState.additionalId) || null) : null;
    const total = Number(selectedSize?.price || 0) + Number(selectedAdditional?.price || 0);
    const sizeLabel = getSizeDisplayName(selectedSize) || 'Selecione um tamanho';
    const additionalLabel = modalState.additionalId === '' && hasRealAdditionals(modalState.config)
      ? 'Selecione um adicional'
      : (selectedAdditional?.id === 'none' ? 'Sem adicional' : `+ ${selectedAdditional?.name ?? ''}`);
    const selectionText = `${sizeLabel} • ${additionalLabel}`;

    modalTotalPrice.textContent = formatCurrency(total);
    modalSelectionSummary.textContent = selectionText;
    modalConfirm.disabled = !selectedSize || (hasRealAdditionals(modalState.config) && modalState.additionalId === '');

    const hint = !selectedSize
      ? 'Selecione um tamanho para continuar'
      : '';

    if (modalHint) {
      modalHint.textContent = hint;
      modalHint.classList.toggle('hidden', hint === '');
    }
    modalConfirm.textContent = `Adicionar • ${formatCurrency(total)}`;
  }

  function getDefaultSizeId(config) {
    return String((config.sizes[0] || {}).id || '');
  }

  function openProductModal(button, mode = 'create') {
    const config = readProductConfig(button);

    if (!config || !modalRoot) {
      updateItemQuantity(button, Number(button.dataset.quantity || 0) + 1);
      return;
    }

    const selection = readButtonSelection(button);
    const sizeIds = config.sizes.map((option) => String(option.id));
    const additionalIds = [getNoneAdditionalOption(), ...(config.additionals || [])].map((option) => String(option.id));

    modalState.button = button;
    modalState.config = config;
    modalState.mode = mode;
    modalState.sizeId = selection && sizeIds.includes(String(selection.sizeId))
      ? String(selection.sizeId)
      : getDefaultSizeId(config);
    modalState.additionalId = selection && additionalIds.includes(String(selection.additionalId || 'none'))
      ? String(selection.additionalId || 'none')
      : (hasRealAdditionals(config) ? '' : 'none');

    if (modalImage) {
      modalImage.src = config.image || '/images/todos.png';
      modalImage.srcset = config.imageSrcset || '';
      modalImage.alt = config.name;
    }

    if (modalName) {
      modalName.textContent = config.name;
    }

    if (modalDescription) {
      const descriptionText = config.description || '';
      modalDescription.textContent = descriptionText;
      modalDescription.classList.toggle('hidden', descriptionText === '');
    }

    renderModalOptions();
    updateModalSummary();

    modalRoot.classList.remove('hidden');
    modalRoot.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
  }

  function closeProductModal() {
    if (!modalRoot) {
      return;
    }

    modalRoot.classList.add('hidden');
    modalRoot.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
    modalState.button = null;
    modalState.config = null;
    modalState.sizeId = '';
    modalState.additionalId = '';
    modalState.mode = 'create';
  }

  async function confirmProductModal() {
    if (!modalState.button || !modalState.config) {
      closeProductModal();
      return;
    }

    const selectedSize = findOptionById(modalState.config.sizes, modalState.sizeId) || modalState.config.sizes[0] || null;
    const selectedAdditional = findOptionById(getModalAdditionalOptions(), modalState.additionalId) || getNoneAdditionalOption();

    if (!selectedSize) {
      return;
    }

    const currentQuantity = Number(modalState.button.dataset.quantity || 0);
    const nextQuantity = modalState.mode === 'edit' ? currentQuantity : currentQuantity + 1;
    const unitPrice = Number(selectedSize.price || 0) + Number(selectedAdditional?.price || 0);

    try {
      if (modalState.mode === 'edit' && currentQuantity > 0) {
        await persistRemove(modalState.button);
      }

      await persistAdd(modalState.button, nextQuantity, {
        selected_size_id: Number(selectedSize.id),
        selected_additional_id: String(selectedAdditional?.id || 'none'),
      });
    } catch (error) {
      console.error(error);
      return;
    }

    storeButtonSelection(modalState.button, {
      sizeId: String(selectedSize.id),
      sizeName: getSizeDisplayName(selectedSize),
      sizePrice: Number(selectedSize.price || 0),
      additionalId: String(selectedAdditional?.id || 'none'),
      additionalName: String(selectedAdditional?.name || 'Sem adicional'),
      additionalPrice: Number(selectedAdditional?.price || 0),
      unitPrice,
    });

    updateItemQuantity(modalState.button, nextQuantity);
    closeProductModal();
  }

  hydrateButtonsFromCart();

  function applyCategoryFilter(categoryId) {
    activeCategoryId = String(categoryId || 'all');
    applyFilters();
    scheduleWelcomeSnapshot();
  }

  async function applyCategoryFilterFromUrl() {
    let requestedCategory = '';
    let requestedFromSession = false;

    try {
      requestedCategory = String(window.sessionStorage.getItem('welcome:initial-category') || '').trim();
      if (requestedCategory !== '') {
        requestedFromSession = true;
        window.sessionStorage.removeItem('welcome:initial-category');
      }
    } catch {
      requestedCategory = '';
      requestedFromSession = false;
    }

    if (requestedCategory === '') {
      const searchParams = new URLSearchParams(window.location.search || '');
      requestedCategory = String(searchParams.get('categoria') || searchParams.get('category') || '').trim();
    }

    if (requestedCategory === '') {
      return;
    }

    const hasRequestedButton = categoryButtons.some((button) => {
      return String(button.getAttribute('data-category-filter') || '').trim() === requestedCategory;
    });

    if (!hasRequestedButton) {
      return;
    }

    if (requestedFromSession && requestedCategory === 'all') {
      const nextUrl = new URL(window.location.href);
      nextUrl.searchParams.delete('categoria');
      nextUrl.searchParams.delete('category');

      const normalized = nextUrl.pathname + (nextUrl.search ? nextUrl.search : '') + nextUrl.hash;
      const current = window.location.pathname + window.location.search + window.location.hash;

      if (normalized !== current) {
        window.history.replaceState(window.history.state, '', normalized);
      }
    }

    if (requestedCategory !== 'all' && hasMoreSections) {
      await loadAllRemainingSections();
    }

    applyCategoryFilter(requestedCategory);
  }

  function applyFilters() {
    const normalizedCategoryId = activeCategoryId;
    const normalizedSearch = normalizeText(searchInput?.value || '');
    const activeButton = categoryButtons.find((button) => {
      return String(button.getAttribute('data-category-filter') || 'all') === normalizedCategoryId;
    });

    categoryButtons.forEach((button) => {
      setCategoryButtonState(button, button === activeButton);
    });

    let visibleCount = 0;

    productSections.forEach((section) => {
      const sectionCategoryId = String(section.getAttribute('data-category-id') || '');
      const cards = Array.from(section.querySelectorAll('[data-product-card]'));
      let sectionVisibleCount = 0;

      cards.forEach((card) => {
        const cardCategoryId = String(card.getAttribute('data-category-id') || '');
        const matchesCategory = normalizedSearch !== ''
          ? true
          : normalizedCategoryId === 'all' || cardCategoryId === normalizedCategoryId || sectionCategoryId === normalizedCategoryId;
        const searchableText = normalizeText(card.getAttribute('data-search-text') || card.textContent || '');
        const matchesSearch = normalizedSearch === '' || searchableText.includes(normalizedSearch);
        const shouldShowCard = matchesCategory && matchesSearch;

        card.classList.toggle('hidden', !shouldShowCard);

        if (shouldShowCard) {
          sectionVisibleCount += 1;
        }
      });

      section.classList.toggle('hidden', sectionVisibleCount === 0);
      visibleCount += sectionVisibleCount;
    });

    if (productSections.length === 0) {
      productCards.forEach((card) => {
        const cardCategoryId = String(card.getAttribute('data-category-id') || '');
        const matchesCategory = normalizedSearch !== ''
          ? true
          : normalizedCategoryId === 'all' || cardCategoryId === normalizedCategoryId;
        const searchableText = normalizeText(card.getAttribute('data-search-text') || card.textContent || '');
        const matchesSearch = normalizedSearch === '' || searchableText.includes(normalizedSearch);
        const shouldShow = matchesCategory && matchesSearch;

        card.classList.toggle('hidden', !shouldShow);

        if (shouldShow) {
          visibleCount += 1;
        }
      });
    }

    if (emptyState) {
      emptyState.classList.toggle('hidden', visibleCount > 0);
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', async () => {
      if (normalizeText(searchInput.value || '') !== '' && hasMoreSections) {
        await loadAllRemainingSections();
      }

      applyFilters();
      scheduleWelcomeSnapshot();
    });
  }

  window.addEventListener('pageshow', async () => {
    await applyCategoryFilterFromUrl();
    hydrateButtonsFromCart();
    applyFilters();
  });

  if (cartButton) {
    cartButton.addEventListener('click', () => {
      const cartUrl = String(cartButton.getAttribute('data-cart-url') || '').trim();

      if (cartUrl !== '') {
        persistWelcomeSnapshot(true);
        window.location.href = cartUrl;
      }
    });
  }

  function clearWelcomeNavigationCaches() {
    removeSessionCache(welcomePageCacheKey);
    removeSessionCache(sharedCartCacheKey);
    removeSessionCacheByPrefix(['welcome:page:']);
  }

  window.addEventListener('beforeunload', clearWelcomeNavigationCaches);
  window.addEventListener('pagehide', clearWelcomeNavigationCaches);

  if (modalRoot) {
    modalRoot.addEventListener('click', async (event) => {
      const choiceOption = event.target.closest('[data-choice-option]');
      if (choiceOption) {
        event.preventDefault();

        const group = String(choiceOption.getAttribute('data-choice-group') || '');
        const value = String(choiceOption.getAttribute('data-choice-value') || '');

        if (group === 'welcome-product-size') {
          modalState.sizeId = value;
          renderModalOptions();
          updateModalSummary();
          return;
        }

        if (group === 'welcome-product-additional') {
          modalState.additionalId = modalState.additionalId === value ? 'none' : value;
          renderModalOptions();
          updateModalSummary();
          return;
        }
      }

      const closeTrigger = event.target.closest('[data-modal-close]');

      if (closeTrigger || event.target === modalBackdrop) {
        event.preventDefault();
        closeProductModal();
        return;
      }

      if (event.target.closest('[data-modal-confirm]')) {
        event.preventDefault();

        if (modalState.additionalId === '' && hasRealAdditionals(modalState.config)) {
          const section = modalRoot.querySelector('[data-modal-additional-section]');

          if (section) {
            section.classList.add('ring-2', 'ring-orange-500');

            section.animate([
              { transform: 'translateX(0)' },
              { transform: 'translateX(-4px)' },
              { transform: 'translateX(4px)' },
              { transform: 'translateX(0)' },
            ], {
              duration: 300,
              iterations: 1,
            });

            window.setTimeout(() => {
              section.classList.remove('ring-2', 'ring-orange-500');
            }, 600);
          }

          if (modalHint) {
            modalHint.textContent = '';
            modalHint.classList.add('hidden');
          }

          return;
        }

        await confirmProductModal();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && modalState.button) {
        closeProductModal();
      }
    });
  }

  if (comboModalRoot) {
    comboModalRoot.addEventListener('click', async (event) => {
      const decrementBtn = event.target.closest('[data-combo-item-decrement]');
      if (decrementBtn) {
        event.preventDefault();
        updateComboItemQty(Number(decrementBtn.getAttribute('data-combo-item-decrement')), -1);
        return;
      }

      const incrementBtn = event.target.closest('[data-combo-item-increment]');
      if (incrementBtn) {
        event.preventDefault();
        updateComboItemQty(Number(incrementBtn.getAttribute('data-combo-item-increment')), 1);
        return;
      }

      const closeTrigger = event.target.closest('[data-combo-modal-close]');
      if (closeTrigger || event.target === comboModalBackdrop) {
        event.preventDefault();
        closeComboModal();
        return;
      }

      if (event.target.closest('[data-combo-modal-confirm]')) {
        event.preventDefault();
        await confirmComboModal();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && comboModalState.comboId) {
        closeComboModal();
      }
    });
  }

  root.addEventListener('click', async (event) => {
    const carouselPrev = event.target.closest('[data-carousel-prev]');
    if (carouselPrev) {
      event.preventDefault();
      pauseCarousel();
      goToSlide(carouselIndex - 1);
      return;
    }

    const carouselNext = event.target.closest('[data-carousel-next]');
    if (carouselNext) {
      event.preventDefault();
      pauseCarousel();
      goToSlide(carouselIndex + 1);
      return;
    }

    const comboOrderBtn = event.target.closest('[data-combo-order]');
    if (comboOrderBtn) {
      event.preventDefault();

      if (isStoreClosed) {
        return;
      }

      pauseCarousel();
      const card = comboOrderBtn.closest('[data-combo-card]');
      if (card) openComboModal(card);
      return;
    }

    const promoComboButton = event.target.closest('[data-add-promo-combo]');
    if (promoComboButton) {
      event.preventDefault();

      if (isStoreClosed) {
        return;
      }

      if (promoComboButton.dataset.pending === '1') {
        return;
      }

      setButtonPending(promoComboButton, true);

      try {
        await persistPromotionComboAdd(1);
        hydrateButtonsFromCart();
        syncCartCount();
      } catch (error) {
        console.error(error);

        const fallbackForm = promoComboButton.closest('form');
        if (fallbackForm) {
          fallbackForm.submit();
        }
      } finally {
        setButtonPending(promoComboButton, false);
      }

      return;
    }

    const addButton = event.target.closest('[data-add-to-cart]');
    if (addButton) {
      event.preventDefault();

      const currentQuantity = Number(addButton.dataset.quantity || 0);
      const incrementControl = event.target.closest('[data-cart-increment]');
      const decrementControl = event.target.closest('[data-cart-decrement]');

      if (incrementControl) {
        if (addButton.dataset.pending === '1') {
          return;
        }

        const nextQuantity = currentQuantity + 1;
        setButtonPending(addButton, true);
        applyOptimisticCountDelta(1);
        updateItemQuantity(addButton, nextQuantity);

        try {
          await persistUpdate(addButton, nextQuantity);
        } catch (error) {
          console.error(error);
          applyOptimisticCountDelta(-1);
          updateItemQuantity(addButton, currentQuantity);
        } finally {
          syncCartCount();
          setButtonPending(addButton, false);
        }
        return;
      }

      if (decrementControl) {
        if (addButton.dataset.pending === '1') {
          return;
        }

        const nextQuantity = Math.max(0, currentQuantity - 1);
        const currentRouteKey = String(addButton.dataset.cartKey || '').trim();

        if (currentQuantity <= 0) {
          return;
        }

        setButtonPending(addButton, true);
        applyOptimisticCountDelta(-1);
        updateItemQuantity(addButton, nextQuantity);

        try {
          if (nextQuantity <= 0) {
            if (currentRouteKey !== '') {
              await persistRemove(addButton, currentRouteKey);
            } else {
              await persistRemoveAllForButton(addButton);
            }
          } else {
            await persistUpdate(addButton, nextQuantity);
          }
        } catch (error) {
          console.error(error);
          applyOptimisticCountDelta(1);
          updateItemQuantity(addButton, currentQuantity);
        } finally {
          syncCartCount();
          setButtonPending(addButton, false);
        }
        return;
      }

      if (currentQuantity > 0) {
        return;
      }

      if (addButton.dataset.itemKind === 'product') {
        const config = readProductConfig(addButton);

        if (shouldAddDirectly(config)) {
          await addProductDirectly(addButton);
          return;
        }

        openProductModal(addButton, 'create');
        return;
      }

      try {
        await persistAdd(addButton, currentQuantity + 1);
        updateItemQuantity(addButton, currentQuantity + 1);
      } catch (error) {
        console.error(error);
      }
      return;
    }

    const selectedSummary = event.target.closest('[data-selected-summary]');
    if (selectedSummary) {
      event.preventDefault();

      const relatedButton = selectedSummary.closest('[data-product-card]')?.querySelector('[data-add-to-cart][data-item-kind="product"]');
      if (relatedButton) {
        openProductModal(relatedButton, 'edit');
      }

      return;
    }

    const categoryButton = event.target.closest('[data-category-filter]');
    if (!categoryButton) {
      return;
    }

    event.preventDefault();
    const requestedCategoryId = String(categoryButton.getAttribute('data-category-filter') || 'all');

    if (requestedCategoryId !== 'all' && hasMoreSections) {
      await loadAllRemainingSections();
    }

    applyCategoryFilter(requestedCategoryId);
  });

  restoreCachedViewState();
  initializeFeedObserver();
  initializeCombosObserver();
  if (!cachedWelcomeView?.combosHtml && hasMoreCombos) {
    void fetchMoreCombos();
  } else {
    syncCombosUiState();
  }
  void applyCategoryFilterFromUrl().then(() => {
    applyFilters();
    scheduleWelcomeSnapshot(true);
  });
  applyFilters();
  syncPromoComboButtonsState();
  syncCatalogComboButtonsState();
}
