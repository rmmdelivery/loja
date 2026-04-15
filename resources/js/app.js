import './bootstrap';
import { initCatalogStructurePage } from './actions/catalog-structure';
import { initCartPage } from './actions/cart';
import { initPixPage } from './actions/pix';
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
	safeInit(initPixPage);
	safeInit(initReportsPage);
	safeInit(initUiActions);
	safeInit(initWelcomePage);
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initFrontend, { once: true });
} else {
	initFrontend();
}
