import './bootstrap';
import { initCartPage } from './actions/cart';
import { initPixPage } from './actions/pix';
import { initReportsPage } from './actions/reports';
import { initUiActions } from './actions/ui';
import { initWelcomePage } from './actions/welcome';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

initCartPage();
initPixPage();
initReportsPage();
initUiActions();
initWelcomePage();
