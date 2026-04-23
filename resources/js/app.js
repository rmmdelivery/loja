import './bootstrap';
import { initCatalogStructurePage } from './actions/catalog-structure';
import { initCartPage } from './actions/cart';
import { initCheckoutCustomerPage } from './actions/checkout-customer';
import { initDeliverySettingsPage } from './actions/delivery-settings';
import { initDailyPromotionEditPage } from './actions/daily-promotion-edit';
import { initPixPage } from './actions/pix';
import { initProductCreatePage } from './actions/product-create';
import { initProductEditPage } from './actions/product-edit';
import { initReportsPage } from './actions/reports';
import { initUiActions } from './actions/ui';
import { initWelcomePage } from './actions/welcome';
import { pizzaBuilderComponent } from './actions/pizza-builder';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Registra componente do pizza builder para uso via x-data="pizzaBuilder(...)"
Alpine.data('pizzaBuilder', pizzaBuilderComponent);

function safeInit(initFn) {
	try {
		return initFn();
	} catch (error) {
		console.error(error);
		return undefined;
	}
}

function normalizeTitleCaseInputValue(value) {
	return String(value || '')
		.toLowerCase()
		.replace(/\s+/g, ' ')
		.replace(/(^|\s)([a-zà-ÿ])/g, (match, prefix, letter) => `${prefix}${letter.toUpperCase()}`);
}

function initInputCapitalizationGuard() {
	document.addEventListener('input', (event) => {
		const target = event.target;

		if (!(target instanceof HTMLInputElement)) {
			return;
		}

		if (target.type !== 'text') {
			return;
		}

		if (target.hasAttribute('data-preserve-case')) {
			return;
		}

		const fieldName = String(target.name || '').toLowerCase();
		const fieldId = String(target.id || '').toLowerCase();

		if (fieldName === 'sku' || fieldId.includes('sku')) {
			return;
		}

		const normalizedValue = normalizeTitleCaseInputValue(target.value);

		if (normalizedValue === target.value) {
			return;
		}

		const cursorStart = target.selectionStart;
		target.value = normalizedValue;

		if (cursorStart !== null) {
			target.setSelectionRange(cursorStart, cursorStart);
		}
	});
}

function initFrontend() {
	safeInit(() => Alpine.start());
	safeInit(initInputCapitalizationGuard);
	safeInit(initCatalogStructurePage);
	safeInit(initCartPage);
	safeInit(initCheckoutCustomerPage);
	safeInit(initDeliverySettingsPage);
	safeInit(initDailyPromotionEditPage);
	safeInit(initPixPage);
	safeInit(initProductCreatePage);
	safeInit(initProductEditPage);
	safeInit(initReportsPage);
	safeInit(initUiActions);
	safeInit(initWelcomePage);
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initFrontend, { once: true });
} else {
	initFrontend();
}
