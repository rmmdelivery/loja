import { toMoneyBRL } from '../core/money';
import { buildScopedSessionCacheKey, readSessionCache, removeSessionCache, removeSessionCacheByPrefix, writeSessionCache } from '../core/session-cache';

export function initCartPage() {
    const root = document.querySelector('[data-cart-page]');
    if (!root) {
        return;
    }

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const updateUrlTemplate = root.getAttribute('data-update-url-template') || '';
    const initialCartState = parseJsonValue(root.getAttribute('data-cart-state') || '');
    const sharedCartCacheKey = buildScopedSessionCacheKey('welcome:cart', window.location.origin);
    const cartPageCacheKey = buildScopedSessionCacheKey('cart:page', `${window.location.origin}${window.location.pathname}`);
    const cachedCartPage = readSessionCache(cartPageCacheKey);
    const totalElements = Array.from(root.querySelectorAll('[data-cart-total]'));
    const metaElements = Array.from(root.querySelectorAll('[data-cart-meta]'));
    const mobileTotalElements = Array.from(root.querySelectorAll('[data-mobile-cart-total]'));
    const checkoutButtons = Array.from(root.querySelectorAll('[data-cart-checkout-button], [data-mobile-cart-checkout-button]'));
    const summaryPanel = root.querySelector('[data-summary-panel]');
    const homeUrl = String(root.getAttribute('data-home-url') || '/');
    const continueShoppingLinks = Array.from(root.querySelectorAll('[data-continue-shopping-link]'));
    const beverageSuggestionLinks = Array.from(root.querySelectorAll('[data-beverage-suggestion-link]'));
    let homePrefetched = false;
    let currentCartState = normalizeCartState(initialCartState || readSessionCache(sharedCartCacheKey)?.cartState);

    root.setAttribute('data-cart-state', JSON.stringify(currentCartState));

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

    function cloneCartState(cart) {
        return normalizeCartState(parseJsonValue(JSON.stringify(normalizeCartState(cart))));
    }

    function setCurrentCartState(cart) {
        currentCartState = normalizeCartState(cart);
        root.setAttribute('data-cart-state', JSON.stringify(currentCartState));

        if (Number(currentCartState.count || 0) <= 0) {
            removeSessionCache(sharedCartCacheKey);
        }

        persistCartSnapshot(false);
    }

    function persistCartSnapshot(includeScroll = true) {
        if (Number(currentCartState.count || 0) > 0) {
            writeSessionCache(sharedCartCacheKey, {
                cartState: currentCartState,
            });
        } else {
            removeSessionCache(sharedCartCacheKey);
        }

        writeSessionCache(cartPageCacheKey, {
            cartState: currentCartState,
            scrollY: includeScroll ? window.scrollY : Number(cachedCartPage?.scrollY || 0),
        });
    }

    function updateLocalCartState(itemId, qty) {
        const lineId = String(itemId || '').trim();
        if (lineId === '') {
            return;
        }

        const items = { ...(currentCartState?.items || {}) };

        if (!items[lineId]) {
            return;
        }

        if (qty <= 0) {
            delete items[lineId];
        } else {
            items[lineId] = {
                ...items[lineId],
                qty,
            };
        }

        const normalizedItems = Object.fromEntries(Object.entries(items));
        const values = Object.values(normalizedItems);
        const subtotal = values.reduce((sum, item) => sum + (Number(item?.price || 0) * Math.max(0, Number(item?.qty || 0))), 0);
        const count = values.reduce((sum, item) => sum + Math.max(0, Number(item?.qty || 0)), 0);

        setCurrentCartState({
            items: normalizedItems,
            subtotal,
            count,
        });
    }

    function readCount() {
        return Array.from(root.querySelectorAll('.qty-input')).reduce((sum, input) => {
            return sum + Math.max(0, Number(input.value || 0));
        }, 0);
    }

    function recalcSubtotal() {
        let sum = 0;

        root.querySelectorAll('.cart-row').forEach((row) => {
            const price = Number(row.dataset.price || 0);
            const qty = Number(row.querySelector('.qty-input')?.value || 0);
            sum += price * qty;
        });

        const subtotal = document.getElementById('cart-subtotal');
        if (subtotal) {
            subtotal.textContent = toMoneyBRL(sum);
        }

        totalElements.forEach((element) => {
            element.textContent = toMoneyBRL(sum);
        });

        const count = readCount();

        metaElements.forEach((element) => {
            element.textContent = `${count} ${count === 1 ? 'item' : 'itens'}`;
        });

        mobileTotalElements.forEach((element) => {
            element.textContent = toMoneyBRL(sum);
        });

        checkoutButtons.forEach((button) => {
            if (button.hasAttribute('data-mobile-cart-checkout-button')) {
                button.textContent = 'Finalizar pedido';
                return;
            }

            button.textContent = `Finalizar • ${toMoneyBRL(sum)}`;
        });
    }

    function pulseRow(row) {
        row.classList.add('scale-[1.01]', 'shadow-md', 'shadow-orange-100', 'border-orange-200');

        window.setTimeout(() => {
            row.classList.remove('scale-[1.01]', 'shadow-md', 'shadow-orange-100', 'border-orange-200');
        }, 180);
    }

    function syncSummaryShadow() {
        if (!summaryPanel) {
            return;
        }

        summaryPanel.classList.toggle('shadow-xl', window.scrollY > 12);
        summaryPanel.classList.toggle('shadow-sm', window.scrollY <= 12);
    }

    function shouldUseHistoryBack() {
        if (window.history.length <= 1) {
            return false;
        }

        const referrer = document.referrer;
        if (!referrer) {
            return false;
        }

        try {
            const currentUrl = new URL(window.location.href);
            const referrerUrl = new URL(referrer);

            if (referrerUrl.origin !== currentUrl.origin) {
                return false;
            }

            return referrerUrl.pathname !== currentUrl.pathname;
        } catch {
            return false;
        }
    }

    function shouldUseHistoryBackToHome() {
        if (window.history.length <= 1) {
            return false;
        }

        const referrer = document.referrer;
        if (!referrer) {
            return false;
        }

        try {
            const currentUrl = new URL(window.location.href);
            const referrerUrl = new URL(referrer);
            const homePath = new URL(homeUrl, window.location.href).pathname;

            if (referrerUrl.origin !== currentUrl.origin) {
                return false;
            }

            return referrerUrl.pathname === homePath;
        } catch {
            return false;
        }
    }

    function prefetchHomeIfNeeded() {
        if (homePrefetched || homeUrl === '') {
            return;
        }

        homePrefetched = true;

        const prefetch = document.createElement('link');
        prefetch.rel = 'prefetch';
        prefetch.as = 'document';
        prefetch.href = homeUrl;
        document.head.appendChild(prefetch);
    }

    function bindContinueShoppingNavigation() {
        if (continueShoppingLinks.length === 0) {
            return;
        }

        continueShoppingLinks.forEach((link) => {
            link.addEventListener('pointerenter', prefetchHomeIfNeeded, { once: true });
            link.addEventListener('focus', prefetchHomeIfNeeded, { once: true });
            link.addEventListener('touchstart', prefetchHomeIfNeeded, { once: true, passive: true });

            link.addEventListener('click', (event) => {
                persistCartSnapshot(true);

                try {
                    window.sessionStorage.setItem('welcome:initial-category', 'all');
                } catch {
                    // Ignora falha de storage e segue com navegacao normal.
                }

                if (!shouldUseHistoryBack()) {
                    return;
                }

                event.preventDefault();
                window.history.back();
            });
        });

        if ('requestIdleCallback' in window) {
            window.requestIdleCallback(prefetchHomeIfNeeded, { timeout: 1500 });
            return;
        }

        window.setTimeout(prefetchHomeIfNeeded, 500);
    }

    function bindBeverageSuggestionNavigation() {
        if (beverageSuggestionLinks.length === 0) {
            return;
        }

        beverageSuggestionLinks.forEach((link) => {
            link.addEventListener('pointerenter', prefetchHomeIfNeeded, { once: true });
            link.addEventListener('focus', prefetchHomeIfNeeded, { once: true });
            link.addEventListener('touchstart', prefetchHomeIfNeeded, { once: true, passive: true });

            link.addEventListener('click', (event) => {
                persistCartSnapshot(true);

                try {
                    window.sessionStorage.setItem('welcome:initial-category', 'bebidas');
                } catch {
                    // Ignora falha de storage e segue para o fallback de URL.
                }

                if (!shouldUseHistoryBackToHome()) {
                    return;
                }

                event.preventDefault();
                window.history.back();
            });
        });
    }

    async function updateQty(row, newQty) {
        const itemId = row.dataset.itemId;
        if (!itemId) {
            return;
        }

        const qty = Math.max(0, Number(newQty || 0));
        const previousCartState = cloneCartState(currentCartState);
        const input = row.querySelector('.qty-input');
        if (input) {
            input.value = String(qty);
        }

        const itemTotalEl = row.querySelector('.item-total');
        if (itemTotalEl) {
            const price = Number(row.dataset.price || 0);
            itemTotalEl.textContent = toMoneyBRL(price * qty);
        }

        recalcSubtotal();
        pulseRow(row);

        updateLocalCartState(itemId, qty);

        if (qty === 0) {
            const form = row.querySelector('.remove-form');
            if (!form || !token) {
                setCurrentCartState(previousCartState);
                if (form) {
                    form.submit();
                }
                return;
            }

            try {
                const response = await fetch(form.action, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    throw new Error(`Erro ao remover item do carrinho: ${response.status}`);
                }

                const payload = await response.json();
                if (payload?.cart) {
                    setCurrentCartState(payload.cart);
                }

                row.remove();
                recalcSubtotal();

                if (Number(currentCartState?.count || 0) <= 0) {
                    window.location.assign(homeUrl);
                }
            } catch (error) {
                console.error(error);
                setCurrentCartState(previousCartState);
                form.submit();
            }
            return;
        }

        if (!updateUrlTemplate || !token) {
            setCurrentCartState(previousCartState);
            return;
        }

        const updateUrl = updateUrlTemplate.replace('__ID__', itemId);

        try {
            const response = await fetch(updateUrl, {
                method: 'PATCH',
                headers: {
                    'X-CSRF-TOKEN': token,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ qty }),
            });

            if (!response.ok) {
                throw new Error(`Erro ao atualizar carrinho: ${response.status}`);
            }

            const payload = await response.json();
            if (payload?.cart) {
                setCurrentCartState(payload.cart);
            }
        } catch (error) {
            console.error(error);
            setCurrentCartState(previousCartState);
        }
    }

    document.addEventListener('click', (event) => {
        const qtyButton = event.target.closest('.qty-btn');
        if (qtyButton) {
            const row = event.target.closest('.cart-row');
            if (!row) {
                return;
            }

            const input = row.querySelector('.qty-input');
            const current = Number(input?.value || 0);
            const delta = Number(qtyButton.dataset.delta || 0);
            updateQty(row, current + delta);
            return;
        }

    });

    recalcSubtotal();
    syncSummaryShadow();
    bindContinueShoppingNavigation();
    bindBeverageSuggestionNavigation();
    persistCartSnapshot(false);

    const cachedScrollY = Number(cachedCartPage?.scrollY || 0);
    if (cachedScrollY > 0) {
        window.requestAnimationFrame(() => {
            window.scrollTo(0, cachedScrollY);
        });
    }

    window.addEventListener('pagehide', () => {
        removeSessionCache(sharedCartCacheKey);
        removeSessionCache(cartPageCacheKey);
        removeSessionCacheByPrefix(['welcome:page:']);
    });

    window.addEventListener('beforeunload', () => {
        removeSessionCache(sharedCartCacheKey);
        removeSessionCache(cartPageCacheKey);
        removeSessionCacheByPrefix(['welcome:page:']);
    });

    window.addEventListener('scroll', syncSummaryShadow, { passive: true });
}
