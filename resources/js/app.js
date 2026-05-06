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
import Collapse from '@alpinejs/collapse';

Alpine.plugin(Collapse);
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

function initFrontend() {
	safeInit(() => Alpine.start());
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
