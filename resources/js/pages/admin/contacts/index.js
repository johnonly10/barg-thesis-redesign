import { page } from '@/utils/page-data';
import { confirmForm } from '@/components/confirm-form';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminContactsUrl,
    name: 'contacts',
    noun: 'message',
    search: '#contact-search',
    filters: { date_filter: 'Date', start_date: 'From', end_date: 'To', sort_by: 'Sort' },
    dateRange: { select: 'date_filter', from: 'start_date', to: 'end_date' },
});

confirmForm('.delete', { action: 'delete', noun: 'message' });
