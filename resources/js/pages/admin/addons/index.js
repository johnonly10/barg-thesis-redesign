import { page } from '@/utils/page-data';
import { confirmForm } from '@/components/confirm-form';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminAddonsUrl,
    name: 'addons',
    noun: 'add-on',
    search: '#addon-search',
    filters: {
        facility: 'Facility',
        price_type: 'Price Type',
        availability: 'Status',
        refundable: 'Refundable',
        billing_cycle: 'Billing',
        sort_by: 'Sort',
    },
});

confirmForm('.delete', { action: 'archive', noun: 'add-on' });
