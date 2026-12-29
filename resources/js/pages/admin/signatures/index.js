import { page } from '@/utils/page-data';
import { confirmForm } from '@/components/confirm-form';
import { initListPage } from '@/modules/list-page';

initListPage({
    url: page.adminSignaturesIndexUrl,
    name: 'signatures',
    noun: 'signature',
    search: '#signature-search',
    filters: { category: 'Category', report_type: 'Report', status: 'Status', sort_by: 'Sort' },
});

confirmForm('.archive', { action: 'archive', noun: 'signature' });
