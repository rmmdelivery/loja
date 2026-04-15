export function initWelcomePage() {
  const root = document.querySelector('[data-welcome-page]');
  if (!root) {
    return;
  }

  let cart = 0;

  const cartBar = root.querySelector('#cartBar');
  const cartCount = root.querySelector('#cartCount');
  const categoryButtons = Array.from(root.querySelectorAll('[data-category-filter]'));
  const productCards = Array.from(root.querySelectorAll('.produto'));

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

  function applyCategoryFilter(activeButton, categoryId) {
    categoryButtons.forEach((button) => {
      button.classList.remove('bg-red-600', 'text-white');
      button.classList.add('bg-gray-100');
    });

    activeButton.classList.remove('bg-gray-100');
    activeButton.classList.add('bg-red-600', 'text-white');

    productCards.forEach((card) => {
      if (categoryId === 'all' || card.dataset.categoria === categoryId) {
        card.style.display = 'flex';
        return;
      }

      card.style.display = 'none';
    });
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
    applyCategoryFilter(categoryButton, categoryButton.getAttribute('data-category-filter') || 'all');
  });
}
