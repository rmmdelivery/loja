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
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const addUrlTemplate = String(root.getAttribute('data-cart-add-url-template') || '');
  const updateUrlTemplate = String(root.getAttribute('data-cart-update-url-template') || '');
  const removeUrlTemplate = String(root.getAttribute('data-cart-remove-url-template') || '');
  const addPromoComboUrl = String(root.getAttribute('data-cart-add-promo-combo-url') || '');
  const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
  const productsList = root.querySelector('[data-products-list]');
  const combosList = root.querySelector('[data-combos-list]');
  const welcomePageCacheKey = buildScopedSessionCacheKey('welcome:page', `${window.location.origin}${window.location.pathname}`);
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
  let isLoadingSections = false;
  let isLoadingCombos = false;
  let loadAllSectionsPromise = null;
  let feedObserver = null;
  let combosObserver = null;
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

  async function sendCartRequest(url, method, payload = null) {
    if (!url || !csrfToken) {
      return null;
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

  async function persistRemove(button) {
    const routeKey = getButtonRouteKey(button);
    if (!routeKey || !removeUrlTemplate) {
      return null;
    }

    const response = await sendCartRequest(buildRouteUrl(removeUrlTemplate, routeKey), 'DELETE');

    if (response?.cart) {
      setCurrentCartState(response.cart);
    }

    return response;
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

    syncPromoComboButtonsState();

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
    button.classList.toggle('bg-red-600', isActive);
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
      button.classList.remove('bg-orange-500');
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

    button.classList.remove('bg-red-600', 'hover:bg-red-700');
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

    modalSizeOptions.innerHTML = modalState.config.sizes
      .map((option) => renderChoiceOption('welcome-product-size', option, String(option.id) === String(modalState.sizeId)))
      .join('');

    modalAdditionalOptions.innerHTML = getModalAdditionalOptions()
      .map((option) => renderChoiceOption('welcome-product-additional', option, String(option.id) === String(modalState.additionalId)))
      .join('');

    const additionalSection = modalRoot?.querySelector('[data-modal-additional-section]') || null;
    if (additionalSection) {
      additionalSection.classList.toggle('hidden', getModalAdditionalOptions().length === 0);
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
    const additionalLabel = modalState.additionalId === ''
      ? 'Selecione um adicional'
      : (selectedAdditional?.id === 'none' ? 'Sem adicional' : `+ ${selectedAdditional?.name ?? ''}`);
    const selectionText = `${sizeLabel} • ${additionalLabel}`;

    modalTotalPrice.textContent = formatCurrency(total);
    modalSelectionSummary.textContent = selectionText;
    modalConfirm.disabled = !selectedSize;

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
    const additionalIds = getModalAdditionalOptions().map((option) => String(option.id));

    modalState.button = button;
    modalState.config = config;
    modalState.mode = mode;
    modalState.sizeId = selection && sizeIds.includes(String(selection.sizeId))
      ? String(selection.sizeId)
      : getDefaultSizeId(config);
    modalState.additionalId = selection && additionalIds.includes(String(selection.additionalId || 'none'))
      ? String(selection.additionalId || 'none')
      : '';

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

        if (modalState.additionalId === '') {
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

  root.addEventListener('click', async (event) => {
    const promoComboButton = event.target.closest('[data-add-promo-combo]');
    if (promoComboButton) {
      event.preventDefault();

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

        if (currentQuantity <= 0) {
          return;
        }

        setButtonPending(addButton, true);
        applyOptimisticCountDelta(-1);
        updateItemQuantity(addButton, nextQuantity);

        try {
          if (nextQuantity <= 0) {
            await persistRemove(addButton);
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
}
