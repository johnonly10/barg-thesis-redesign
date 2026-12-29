import { confirmForm } from '@/components/confirm-form';
import { autoSubmitSearch } from '@/modules/auto-submit-search';

autoSubmitSearch();
confirmForm('.restore', { action: 'restore', noun: 'position' });
confirmForm('.force-delete', { action: 'delete', noun: 'position' });
