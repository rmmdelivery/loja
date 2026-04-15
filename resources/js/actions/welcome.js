export function initWelcomePage() {
  const root = document.querySelector('[data-welcome-page]');
  if (!root || root.dataset.categoryFilterBound === '1') {
    return;
  }

  root.dataset.categoryFilterBound = '1';

  let cart = 0;

  const cartBar = root.querySelector('#cartBar');
  const cartCount = root.querySelector('#cartCount');
  const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
  const productSections = Array.from(root.querySelectorAll('[data-product-section]'));
  const productCards = Array.from(root.querySelectorAll('[data-product-card]'));
  const addButtons = Array.from(root.querySelectorAll('[data-add-to-cart]'));
  const searchInput = root.querySelector('[data-menu-search]');
  const emptyState = root.querySelector('[data-category-empty-state]');

  let activeCategoryId = String(categoryButtons[0]?.getAttribute('data-category-filter') || 'all');

  function normalizeText(value) {
    return String(value || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .trim();
  }

  function setCategoryButtonState(button, isActive) {
    button.classList.toggle('bg-red-600', isActive);
    button.classList.toggle('text-white', isActive);
    button.classList.toggle('bg-gray-100', !isActive);
    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
  }

  function syncCartCount() {
    cart = addButtons.reduce((sum, button) => {
      return sum + Number(button.dataset.quantity || 0);
    }, 0);

    if (cartCount) {
      cartCount.textContent = String(cart);
    }

    if (cartBar) {
      cartBar.classList.toggle('hidden', cart <= 0);
    }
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
      button.classList.remove('bg-orange-500');
      button.classList.add('bg-red-600', 'hover:bg-red-700');
      button.innerHTML = '🛒 Levar +';
      return;
    }

    button.dataset.selected = 'true';
    button.setAttribute('aria-pressed', 'true');
    button.classList.remove('bg-red-600', 'hover:bg-red-700');
    button.classList.add('bg-orange-500');
    button.innerHTML = [
      '<span class="inline-flex min-h-8 min-w-10 items-center justify-center rounded-md px-3 text-base font-black leading-none" data-cart-decrement>-</span>',
      `<span class="inline-flex min-w-10 items-center justify-center px-3 text-center text-base font-black leading-none" data-cart-quantity>${quantity}</span>`,
      '<span class="inline-flex min-h-8 min-w-10 items-center justify-center rounded-md px-3 text-base font-black leading-none" data-cart-increment>+</span>',
    ].join(' ');
  }

  function updateItemQuantity(button, nextQuantity) {
    if (!button) {
      return;
    }

    const quantity = Math.max(0, nextQuantity);
    button.dataset.quantity = String(quantity);
    renderButton(button);
    syncCartCount();
  }

  addButtons.forEach((button) => {
    button.dataset.quantity = button.dataset.quantity || '0';
    renderButton(button);
  });

  syncCartCount();

  function applyCategoryFilter(categoryId) {
    activeCategoryId = String(categoryId || 'all');
    applyFilters();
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
    searchInput.addEventListener('input', () => {
      applyFilters();
    });
  }

  root.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-to-cart]');
    if (addButton) {
      event.preventDefault();

      const currentQuantity = Number(addButton.dataset.quantity || 0);
      const incrementControl = event.target.closest('[data-cart-increment]');
      const decrementControl = event.target.closest('[data-cart-decrement]');

      if (incrementControl) {
        updateItemQuantity(addButton, currentQuantity + 1);
        return;
      }

      if (decrementControl) {
        updateItemQuantity(addButton, currentQuantity - 1);
        return;
      }

      if (currentQuantity > 0) {
        return;
      }

      updateItemQuantity(addButton, currentQuantity + 1);
      return;
    }

    const categoryButton = event.target.closest('[data-category-filter]');
    if (!categoryButton) {
      return;
    }

    event.preventDefault();
    applyCategoryFilter(categoryButton.getAttribute('data-category-filter') || 'all');
  });

  applyFilters();
}
