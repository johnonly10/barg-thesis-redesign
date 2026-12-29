import { page } from '@/utils/page-data';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminOrdersUrl,
    name: 'orders',
    noun: 'order',
    search: '#order-search',
    status: 'order_status',
    filters: { transaction_status: 'Transaction', time_slot_range: 'Time', sort_by: 'Sort' },
});
