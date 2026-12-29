import { page } from '@/utils/page-data';
import { initBulkRestore } from '@/modules/bulk-restore';

initBulkRestore({ url: page.discountsRestoreBulkUrl, noun: 'discount' });
