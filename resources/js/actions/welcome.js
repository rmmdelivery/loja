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
  const emptyState = root.querySelector('[data-category-empty-state]');

  function setCategoryButtonState(button, isActive) {
    button.classList.toggle('bg-red-600', isActive);
    button.classList.toggle('text-white', isActive);
    button.classList.toggle('bg-gray-100', !isActive);
    button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
  }

  function updateCart(button) {
    cart += 1;

    if (cartCount) {
      cartCount.textContent = String(cart);
    }

    if (cartBar) {
      cartBar.classList.remove('hidden');
    }

    if (!button) {
      return;
    }

    button.dataset.selected = 'true';
    button.setAttribute('aria-pressed', 'true');
    button.classList.remove('bg-red-600', 'hover:bg-red-700');
    button.classList.add('bg-orange-500');
  }

  function applyCategoryFilter(categoryId) {
    const normalizedCategoryId = String(categoryId || 'all');
    const activeButton = categoryButtons.find((button) => {
      return String(button.getAttribute('data-category-filter') || 'all') === normalizedCategoryId;
    });

    categoryButtons.forEach((button) => {
      setCategoryButtonState(button, button === activeButton);
    });

    let visibleCount = 0;

    productSections.forEach((section) => {
      const sectionCategoryId = String(section.getAttribute('data-category-id') || '');
      const shouldShow = normalizedCategoryId === 'all' || sectionCategoryId === normalizedCategoryId;

      section.classList.toggle('hidden', !shouldShow);

      if (!shouldShow) {
        return;
      }

      visibleCount += section.querySelectorAll('[data-product-card]').length;
    });

    if (productSections.length === 0) {
      productCards.forEach((card) => {
        const cardCategoryId = String(card.getAttribute('data-category-id') || '');
        const shouldShow = normalizedCategoryId === 'all' || cardCategoryId === normalizedCategoryId;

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

  root.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-to-cart]');
    if (addButton) {
      event.preventDefault();
      updateCart(addButton);
      return;
    }

    const categoryButton = event.target.closest('[data-category-filter]');
    if (!categoryButton) {
      return;
    }

    event.preventDefault();
    applyCategoryFilter(categoryButton.getAttribute('data-category-filter') || 'all');
  });

  applyCategoryFilter(categoryButtons[0]?.getAttribute('data-category-filter') || 'all');
}
