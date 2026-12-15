import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';

import { registerStores } from './stores';
import pos from './pos';
import productsPage from './products';
import inventoryPage from './inventory';
import { salesTrendChart } from './charts';

Alpine.plugin([focus, collapse, persist]);

registerStores(Alpine);

Alpine.data('pos', pos);
Alpine.data('productsPage', productsPage);
Alpine.data('inventoryPage', inventoryPage);
Alpine.data('salesTrendChart', salesTrendChart);

window.Alpine = Alpine;
Alpine.start();
