import { page } from '@/utils/page-data';
import { initListPage } from '@/modules/list-page';
import { initStockForm } from '@/modules/stock-form';

initListPage({
    url: page.stockUrl,
    name: 'movements',
    noun: 'movement',
    search: '#stock-search',
    filters: { type: 'Type', product: 'Product', from: 'From', to: 'To' },
});
initStockForm();
