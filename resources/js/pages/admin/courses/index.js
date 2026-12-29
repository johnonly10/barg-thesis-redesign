import { confirmForm } from '@/components/confirm-form';
import { autoSubmitSearch } from '@/modules/auto-submit-search';

autoSubmitSearch();
confirmForm('.archive-btn', { action: 'archive', noun: 'course' });
