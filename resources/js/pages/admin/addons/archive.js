import { confirmForm } from '@/components/confirm-form';
import { autoSubmitSearch } from '@/modules/auto-submit-search';

autoSubmitSearch();
confirmForm('.restore', { action: 'restore', noun: 'add-on' });
confirmForm('.force-delete', { action: 'delete', noun: 'add-on' });
