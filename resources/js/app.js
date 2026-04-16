import './bootstrap';
import { initCatalogStructurePage } from './actions/catalog-structure';
import { initCartPage } from './actions/cart';
import { initCheckoutCustomerPage } from './actions/checkout-customer';
import { initDailyPromotionEditPage } from './actions/daily-promotion-edit';
import { initPixPage } from './actions/pix';
import { initProductCreatePage } from './actions/product-create';
import { initProductEditPage } from './actions/product-edit';
import { initReportsPage } from './actions/reports';
import { initUiActions } from './actions/ui';
import { initWelcomePage } from './actions/welcome';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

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
