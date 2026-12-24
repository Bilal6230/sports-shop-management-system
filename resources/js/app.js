import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';

import { registerStores } from './stores';
import pos from './pos';
import productsPage from './products';
import inventoryPage from './inventory';
import purchasesPage from './purchases';
import salesPage from './sales';
import expensesPage from './expenses';
import cashPage from './cash';
import reportsPage from './reports';
import staffPage from './staff';
import settingsPage from './settings';
import rowMenu from './row-menu';
import { salesTrendChart } from './charts';

Alpine.plugin([focus, collapse, persist]);

registerStores(Alpine);

Alpine.data('pos', pos);
Alpine.data('productsPage', productsPage);
Alpine.data('inventoryPage', inventoryPage);
Alpine.data('purchasesPage', purchasesPage);
Alpine.data('salesPage', salesPage);
Alpine.data('expensesPage', expensesPage);
Alpine.data('cashPage', cashPage);
Alpine.data('reportsPage', reportsPage);
Alpine.data('staffPage', staffPage);
Alpine.data('settingsPage', settingsPage);
Alpine.data('rowMenu', rowMenu);
Alpine.data('salesTrendChart', salesTrendChart);

window.Alpine = Alpine;
Alpine.start();
